<?php

namespace BolaoDaFortuna\Core\Admin;

use BolaoDaFortuna\Core\Cron\CronManager;
use BolaoDaFortuna\Core\Infrastructure\Database\SyncLogRepository;

defined( 'ABSPATH' ) || exit;

class SettingsPage {
	private array $field_config = array();

	public function __construct(
		private CronManager $cron_manager,
		private SyncLogRepository $sync_log_repository
	) {
		$this->field_config = array(
			'frontend_url' => array( 'label' => 'Frontend URL', 'type' => 'text' ),
			'caixa_api_base_url' => array( 'label' => 'CAIXA API Base URL', 'type' => 'text' ),
			'caixa_latest_endpoint' => array( 'label' => 'CAIXA latest endpoint', 'type' => 'text' ),
			'caixa_contest_endpoint' => array( 'label' => 'CAIXA contest endpoint', 'type' => 'text' ),
			'caixa_home_endpoint' => array( 'label' => 'CAIXA home endpoint', 'type' => 'text' ),
			'caixa_verify_ssl' => array(
				'label'   => 'Validar SSL da CAIXA',
				'type'    => 'select',
				'options' => array(
					'1' => 'Sim',
					'0' => 'Não (somente local)',
				),
			),
			'jwt_token_endpoint' => array( 'label' => 'JWT token endpoint', 'type' => 'text' ),
			'sync_mode' => array(
				'label'   => 'Modo de sincronizacao',
				'type'    => 'select',
				'options' => array(
					'smart'        => 'Inteligente (padrao)',
					'daily'        => '1 vez por dia',
					'twice_daily'  => '2 vezes por dia',
					'every_six_hours' => 'A cada 6 horas',
					'manual'       => 'Somente manual',
				),
			),
			'smart_sync_offset_minutes' => array( 'label' => 'Offset do modo inteligente (minutos)', 'type' => 'number' ),
			'jwt_ttl_hours' => array( 'label' => 'TTL do JWT (horas)', 'type' => 'number' ),
		);
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_bolao_da_fortuna_run_sync', array( $this, 'handle_manual_sync' ) );
	}

	public function add_page(): void {
		add_menu_page(
			__( 'Bolão da Fortuna', 'bolao-da-fortuna-core' ),
			__( 'Bolão da Fortuna', 'bolao-da-fortuna-core' ),
			'manage_options',
			'bolao-da-fortuna',
			array( $this, 'render' ),
			'dashicons-tickets-alt',
			3
		);
		add_submenu_page(
			'bolao-da-fortuna',
			__( 'Configurações', 'bolao-da-fortuna-core' ),
			__( 'Configurações', 'bolao-da-fortuna-core' ),
			'manage_options',
			'bolao-da-fortuna'
		);
	}

	public function register_settings(): void {
		register_setting(
			'bolao_da_fortuna_settings_group',
			'bolao_da_fortuna_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'bolao_da_fortuna_api_section',
			__( 'Integracoes e Ambientes', 'bolao-da-fortuna-core' ),
			'__return_false',
			'bolao-da-fortuna'
		);

		foreach ( $this->field_config as $field => $config ) {
			$this->add_field( $field, $config['label'] );
		}
	}

	public function sanitize( array $value ): array {
		$current = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );

		return array(
			'frontend_url'            => esc_url_raw( $value['frontend_url'] ?? $current['frontend_url'] ?? '' ),
			'caixa_api_base_url'      => esc_url_raw( $value['caixa_api_base_url'] ?? $current['caixa_api_base_url'] ?? '' ),
			'caixa_latest_endpoint'   => sanitize_text_field( $value['caixa_latest_endpoint'] ?? $current['caixa_latest_endpoint'] ?? '' ),
			'caixa_contest_endpoint'  => sanitize_text_field( $value['caixa_contest_endpoint'] ?? $current['caixa_contest_endpoint'] ?? '' ),
			'caixa_home_endpoint'     => sanitize_text_field( $value['caixa_home_endpoint'] ?? $current['caixa_home_endpoint'] ?? '' ),
			'caixa_verify_ssl'        => isset( $value['caixa_verify_ssl'] ) ? (int) $value['caixa_verify_ssl'] : (int) ( $current['caixa_verify_ssl'] ?? 1 ),
			'jwt_token_endpoint'      => sanitize_text_field( $value['jwt_token_endpoint'] ?? $current['jwt_token_endpoint'] ?? '' ),
			'sync_mode'               => sanitize_text_field( $value['sync_mode'] ?? $current['sync_mode'] ?? 'smart' ),
			'smart_sync_offset_minutes' => max( 0, (int) ( $value['smart_sync_offset_minutes'] ?? $current['smart_sync_offset_minutes'] ?? 90 ) ),
			'jwt_ttl_hours'           => max( 1, (int) ( $value['jwt_ttl_hours'] ?? $current['jwt_ttl_hours'] ?? 12 ) ),
			'last_sync_status'        => $current['last_sync_status'] ?? 'idle',
			'last_sync_attempt_at'    => $current['last_sync_attempt_at'] ?? '',
			'last_sync_success_at'    => $current['last_sync_success_at'] ?? '',
			'last_sync_error_message' => $current['last_sync_error_message'] ?? '',
			'last_sync_imported'      => $current['last_sync_imported'] ?? 0,
		);
	}

	public function render(): void {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$next_run = CronManager::next_scheduled_timestamp();
		$logs     = $this->sync_log_repository->latest( 12 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Bolão da Fortuna', 'bolao-da-fortuna-core' ); ?></h1>
			<p><?php esc_html_e( 'Configure os endpoints externos e os caminhos do frontend para manter o ambiente reproduzível entre local e produção.', 'bolao-da-fortuna-core' ); ?></p>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'bolao_da_fortuna_settings_group' );
				do_settings_sections( 'bolao-da-fortuna' );
				submit_button( __( 'Salvar configurações', 'bolao-da-fortuna-core' ) );
				?>
			</form>

			<h2><?php esc_html_e( 'Status da sincronização', 'bolao-da-fortuna-core' ); ?></h2>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bolao_da_fortuna_run_sync' ), 'bolao_da_fortuna_run_sync' ) ); ?>">
					<?php esc_html_e( 'Rodar sincronização agora', 'bolao-da-fortuna-core' ); ?>
				</a>
			</p>
			<table class="widefat striped" style="max-width: 860px;">
				<tbody>
					<tr>
						<td><strong><?php esc_html_e( 'Modo de sincronização', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $settings['sync_mode'] ?? 'smart' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Hook do cron', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><code><?php echo esc_html( CronManager::event_hook() ); ?></code></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Próxima execução agendada', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $next_run ? wp_date( 'Y-m-d H:i:s', $next_run ) : 'Não agendado' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Último status', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $settings['last_sync_status'] ?? 'idle' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Última tentativa', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $settings['last_sync_attempt_at'] ?? '-' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Último sucesso', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $settings['last_sync_success_at'] ?? '-' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Último erro', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( $settings['last_sync_error_message'] ?? '-' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Últimos concursos importados', 'bolao-da-fortuna-core' ); ?></strong></td>
						<td><?php echo esc_html( (string) ( $settings['last_sync_imported'] ?? 0 ) ); ?></td>
					</tr>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Histórico das sincronizações', 'bolao-da-fortuna-core' ); ?></h2>
			<table class="widefat striped" style="max-width: 1100px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ID', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Origem', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Importados', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Início', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Fim', 'bolao-da-fortuna-core' ); ?></th>
						<th><?php esc_html_e( 'Mensagem', 'bolao-da-fortuna-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $logs ) ) : ?>
						<tr>
							<td colspan="7"><?php esc_html_e( 'Nenhuma execução registrada ainda.', 'bolao-da-fortuna-core' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $logs as $log ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $log['id'] ); ?></td>
								<td><?php echo esc_html( $log['trigger_source'] ); ?></td>
								<td><?php echo esc_html( $log['status'] ); ?></td>
								<td><?php echo esc_html( (string) $log['imported_count'] ); ?></td>
								<td><?php echo esc_html( $log['started_at'] ); ?></td>
								<td><?php echo esc_html( $log['completed_at'] ?? '-' ); ?></td>
								<td><?php echo esc_html( $log['message'] ?: '-' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function handle_manual_sync(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Você não tem permissão para rodar a sincronização.', 'bolao-da-fortuna-core' ) );
		}

		check_admin_referer( 'bolao_da_fortuna_run_sync' );

		$this->cron_manager->run_manual_sync();

		wp_safe_redirect( admin_url( 'admin.php?page=bolao-da-fortuna' ) );
		exit;
	}

	private function add_field( string $field, string $label ): void {
		add_settings_field(
			$field,
			$label,
			array( $this, 'render_field' ),
			'bolao-da-fortuna',
			'bolao_da_fortuna_api_section',
			array(
				'field' => $field,
			)
		);
	}

	public function render_field( array $args ): void {
		$field    = $args['field'];
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$value    = $settings[ $field ] ?? '';
		$config   = $this->field_config[ $field ] ?? array( 'type' => 'text' );

		if ( ( $config['type'] ?? 'text' ) === 'select' ) {
			?>
			<select name="bolao_da_fortuna_settings[<?php echo esc_attr( $field ); ?>]">
				<?php foreach ( $config['options'] as $option_value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
						<?php echo esc_html( $option_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php

			return;
		}
		?>
		<input
			type="<?php echo esc_attr( $config['type'] ?? 'text' ); ?>"
			name="bolao_da_fortuna_settings[<?php echo esc_attr( $field ); ?>]"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
		/>
		<?php
	}
}
