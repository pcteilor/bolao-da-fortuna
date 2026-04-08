<?php

namespace BolaoDaFortuna\Core\Activation;

use BolaoDaFortuna\Core\Cron\CronManager;
use BolaoDaFortuna\Core\Infrastructure\Database\SchemaManager;

defined( 'ABSPATH' ) || exit;

class Activator {
	public static function activate(): void {
		SchemaManager::run();
		self::sync_roles();
		self::seed_default_settings();
		CronManager::ensure_schedule();
	}

	public static function deactivate(): void {
		CronManager::clear_schedule();
	}
	public static function sync_roles(): void {
		add_role(
			'bolao_da_fortuna_manager',
			__( 'Gestor do Bolao da Fortuna', 'bolao-da-fortuna-core' ),
			array(
				'read'                    => true,
				'manage_bolao_da_fortuna' => true,
			)
		);

		add_role(
			'bolao_da_fortuna_participant',
			__( 'Participante do Bolao da Fortuna', 'bolao-da-fortuna-core' ),
			array(
				'read' => true,
			)
		);

		$admin = get_role( 'administrator' );
		$editor = get_role( 'editor' );

		if ( $admin ) {
			$admin->add_cap( 'manage_bolao_da_fortuna' );
		}

		if ( $editor ) {
			$editor->add_cap( 'manage_bolao_da_fortuna' );
		}
	}

	private static function seed_default_settings(): void {
		$defaults = array(
			'frontend_url'            => 'http://localhost:3000',
			'caixa_api_base_url'      => '',
			'caixa_latest_endpoint'   => '/api/megasena',
			'caixa_contest_endpoint'  => '/api/megasena/{contest}',
			'caixa_home_endpoint'     => '/api/home/ultimos-resultados',
			'caixa_verify_ssl'        => wp_get_environment_type() === 'local' ? 0 : 1,
			'jwt_token_endpoint'      => '/wp-json/bolao-da-fortuna/v1/auth/login',
			'last_sync_status'        => 'idle',
			'last_sync_attempt_at'    => '',
			'last_sync_success_at'    => '',
			'last_sync_error_message' => '',
		);

		$current = get_option( 'bolao_da_fortuna_settings', array() );

		if ( empty( $current ) ) {
			$current = get_option( 'bolao_lira_settings', array() );
		}

		update_option(
			'bolao_da_fortuna_settings',
			wp_parse_args( $current, $defaults )
		);
	}
}
