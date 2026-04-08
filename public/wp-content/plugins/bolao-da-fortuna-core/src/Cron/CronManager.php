<?php

namespace BolaoDaFortuna\Core\Cron;

use BolaoDaFortuna\Core\Infrastructure\Caixa\CaixaClient;
use BolaoDaFortuna\Core\Infrastructure\Database\DrawRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\SyncLogRepository;

defined( 'ABSPATH' ) || exit;

class CronManager {
	private const EVENT_HOOK = 'bolao_da_fortuna_sync_draws';
	private const LEGACY_EVENT_HOOK = 'bolao_lira_sync_draws';
	private const SMART_SYNC_FALLBACK_INTERVAL = 'every_six_hours';

	public function __construct(
		private CaixaClient $caixa_client,
		private DrawRepository $draw_repository,
		private SyncLogRepository $sync_log_repository
	) {}

	public function register(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_interval' ) );
		add_action( self::EVENT_HOOK, array( $this, 'sync_draws' ) );
		add_action( 'init', array( $this, 'sync_schedule_from_settings' ) );
	}

	public static function register_interval( array $schedules ): array {
		$schedules['every_six_hours'] = array(
			'interval' => 6 * HOUR_IN_SECONDS,
			'display'  => __( 'Every six hours', 'bolao-da-fortuna-core' ),
		);
		$schedules['every_twelve_hours'] = array(
			'interval' => 12 * HOUR_IN_SECONDS,
			'display'  => __( 'Every twelve hours', 'bolao-da-fortuna-core' ),
		);

		return $schedules;
	}

	public static function ensure_schedule(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_interval' ) );

		if ( ! wp_next_scheduled( self::EVENT_HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'every_six_hours', self::EVENT_HOOK );
		}

		$legacy_timestamp = wp_next_scheduled( self::LEGACY_EVENT_HOOK );

		if ( $legacy_timestamp ) {
			wp_unschedule_event( $legacy_timestamp, self::LEGACY_EVENT_HOOK );
		}
	}

	public static function clear_schedule(): void {
		$hooks = array( self::EVENT_HOOK, self::LEGACY_EVENT_HOOK );

		foreach ( $hooks as $hook ) {
			$timestamp = wp_next_scheduled( $hook );

			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
			}
		}
	}

	public static function event_hook(): string {
		return self::EVENT_HOOK;
	}

	public static function next_scheduled_timestamp(): int|false {
		return wp_next_scheduled( self::EVENT_HOOK );
	}

	public function sync_schedule_from_settings(): void {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$mode     = $settings['sync_mode'] ?? 'smart';
		$event    = wp_get_scheduled_event( self::EVENT_HOOK );

		if ( 'manual' === $mode ) {
			if ( $event ) {
				self::clear_schedule();
			}

			return;
		}

		if ( 'smart' === $mode ) {
			if ( $event && empty( $event->schedule ) ) {
				return;
			}

			self::clear_schedule();
			$this->ensure_smart_schedule( $settings );

			return;
		}

		$recurrence = match ( $mode ) {
			'daily'      => 'daily',
			'twice_daily' => 'every_twelve_hours',
			default      => self::SMART_SYNC_FALLBACK_INTERVAL,
		};

		if ( $event && $event->schedule === $recurrence ) {
			return;
		}

		self::clear_schedule();
		wp_schedule_event( time() + MINUTE_IN_SECONDS, $recurrence, self::EVENT_HOOK );
	}

	public function sync_draws(): void {
		$this->run_sync( 'cron' );
	}

	public function run_manual_sync(): void {
		$this->run_sync( 'manual' );
	}

	private function run_sync( string $trigger_source ): void {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$settings['last_sync_attempt_at'] = current_time( 'mysql' );
		$log_id = $this->sync_log_repository->create( $trigger_source, 'started', 'Sincronizacao iniciada.' );

		if ( ! $this->caixa_client->is_configured() ) {
			$settings['last_sync_status']        = 'skipped';
			$settings['last_sync_error_message'] = 'Configure a URL base da API da Caixa antes de sincronizar.';
			update_option( 'bolao_da_fortuna_settings', $settings );
			$this->sync_log_repository->update( $log_id, 'skipped', $settings['last_sync_error_message'] );

			return;
		}

		try {
			$list_payload = $this->caixa_client->fetch_latest_draws();
			$contest_ids  = $this->extract_contest_numbers( $list_payload );
			$new_items    = 0;

			foreach ( $contest_ids as $contest_number ) {
				if ( $this->draw_repository->exists( $contest_number ) ) {
					continue;
				}

				$contest_payload = $this->caixa_client->fetch_contest( $contest_number );
				$this->draw_repository->save_from_caixa_payload( $contest_payload );
				$new_items++;
			}

			$settings['last_sync_status']        = 'success';
			$settings['last_sync_success_at']    = current_time( 'mysql' );
			$settings['last_sync_error_message'] = '';
			$settings['last_sync_imported']      = $new_items;

			update_option( 'bolao_da_fortuna_settings', $settings );
			$this->sync_log_repository->update(
				$log_id,
				'success',
				sprintf( 'Sincronizacao concluida com %d concursos importados.', $new_items ),
				$new_items,
				array(
					'contest_ids' => $contest_ids,
				)
			);
			$this->reschedule_after_run( $settings, $list_payload );
		} catch ( \Throwable $exception ) {
			$settings['last_sync_status']        = 'error';
			$settings['last_sync_error_message'] = $exception->getMessage();

			update_option( 'bolao_da_fortuna_settings', $settings );
			$this->sync_log_repository->update( $log_id, 'error', $exception->getMessage() );
			error_log( '[BolaoDaFortuna] Sync failed: ' . $exception->getMessage() );
		}
	}

	private function ensure_smart_schedule( array $settings ): void {
		if ( wp_next_scheduled( self::EVENT_HOOK ) ) {
			return;
		}

		try {
			$payload = $this->caixa_client->fetch_latest_draws();
			$timestamp = $this->smart_timestamp_from_payload( $payload, (int) ( $settings['smart_sync_offset_minutes'] ?? 90 ) );

			if ( $timestamp ) {
				wp_schedule_single_event( $timestamp, self::EVENT_HOOK );

				return;
			}
		} catch ( \Throwable $exception ) {
			error_log( '[BolaoDaFortuna] Smart schedule fallback: ' . $exception->getMessage() );
		}

		wp_schedule_event( time() + MINUTE_IN_SECONDS, self::SMART_SYNC_FALLBACK_INTERVAL, self::EVENT_HOOK );
	}

	private function reschedule_after_run( array $settings, array $payload ): void {
		if ( ( $settings['sync_mode'] ?? 'smart' ) !== 'smart' ) {
			return;
		}

		self::clear_schedule();

		$timestamp = $this->smart_timestamp_from_payload( $payload, (int) ( $settings['smart_sync_offset_minutes'] ?? 90 ) );

		if ( $timestamp ) {
			wp_schedule_single_event( $timestamp, self::EVENT_HOOK );

			return;
		}

		wp_schedule_event( time() + MINUTE_IN_SECONDS, self::SMART_SYNC_FALLBACK_INTERVAL, self::EVENT_HOOK );
	}

	private function smart_timestamp_from_payload( array $payload, int $offset_minutes ): ?int {
		$next_date = $payload['dataProximoConcurso'] ?? '';

		if ( ! is_string( $next_date ) || '' === $next_date ) {
			return null;
		}

		$date = \DateTimeImmutable::createFromFormat(
			'd/m/Y H:i',
			$next_date . ' 21:00',
			wp_timezone()
		);

		if ( ! $date ) {
			return null;
		}

		return $date->modify( '+' . max( 0, $offset_minutes ) . ' minutes' )->getTimestamp();
	}

	private function extract_contest_numbers( array $payload ): array {
		$contest_ids = array();

		if ( isset( $payload['numero'] ) || isset( $payload['numeroConcurso'] ) ) {
			$contest_ids[] = (int) ( $payload['numero'] ?? $payload['numeroConcurso'] );
		}

		$collections = array(
			$payload['concursos'] ?? array(),
			$payload['listaConcursos'] ?? array(),
			$payload['content'] ?? array(),
		);

		foreach ( $collections as $collection ) {
			if ( ! is_array( $collection ) ) {
				continue;
			}

			foreach ( $collection as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$contest_ids[] = (int) ( $item['numero'] ?? $item['numeroConcurso'] ?? 0 );
			}
		}

		$contest_ids = array_filter( array_unique( $contest_ids ) );
		rsort( $contest_ids );

		return array_values( $contest_ids );
	}
}
