<?php

namespace BolaoDaFortuna\Core\Admin;

use BolaoDaFortuna\Core\Cron\CronManager;
use BolaoDaFortuna\Core\Infrastructure\Database\DrawRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\PoolRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\SyncLogRepository;

defined( 'ABSPATH' ) || exit;

class DashboardWidget {
	public function __construct(
		private PoolRepository $pool_repository,
		private DrawRepository $draw_repository,
		private SyncLogRepository $sync_log_repository
	) {}

	public function register(): void {
		add_action( 'wp_dashboard_setup', array( $this, 'add_widget' ) );
	}

	public function add_widget(): void {
		wp_add_dashboard_widget(
			'bolao_da_fortuna_dashboard_widget',
			__( 'Bolao da Fortuna', 'bolao-da-fortuna-core' ),
			array( $this, 'render' )
		);
	}

	public function render(): void {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$latest_logs = $this->sync_log_repository->latest( 5 );
		?>
		<p><?php esc_html_e( 'Resumo rapido da operacao do plugin.', 'bolao-da-fortuna-core' ); ?></p>
		<ul>
			<li><?php echo esc_html( sprintf( 'Boloes cadastrados: %d', count( $this->pool_repository->all() ) ) ); ?></li>
			<li><?php echo esc_html( sprintf( 'Concursos locais salvos: %d', count( $this->draw_repository->latest( 50 ) ) ) ); ?></li>
			<li><?php echo esc_html( sprintf( 'Ultimo status: %s', $settings['last_sync_status'] ?? 'idle' ) ); ?></li>
			<li><?php echo esc_html( sprintf( 'Proxima execucao: %s', CronManager::next_scheduled_timestamp() ? wp_date( 'Y-m-d H:i:s', CronManager::next_scheduled_timestamp() ) : 'Nao agendado' ) ); ?></li>
		</ul>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=bolao-da-fortuna' ) ); ?>">
				<?php esc_html_e( 'Abrir painel do plugin', 'bolao-da-fortuna-core' ); ?>
			</a>
		</p>
		<?php if ( ! empty( $latest_logs ) ) : ?>
			<p><strong><?php esc_html_e( 'Ultimas sincronizacoes', 'bolao-da-fortuna-core' ); ?></strong></p>
			<ul>
				<?php foreach ( $latest_logs as $log ) : ?>
					<li><?php echo esc_html( sprintf( '#%d %s - %s', $log['id'], $log['status'], $log['message'] ?: '-' ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php
	}
}
