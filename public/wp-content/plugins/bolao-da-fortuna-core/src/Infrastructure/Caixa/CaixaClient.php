<?php

namespace BolaoDaFortuna\Core\Infrastructure\Caixa;

defined( 'ABSPATH' ) || exit;

class CaixaClient {
	public function is_configured(): bool {
		$settings = $this->settings();

		return ! empty( $settings['caixa_api_base_url'] );
	}

	public function fetch_latest_draws(): array {
		$settings = $this->settings();

		return $this->request_json( $settings['caixa_latest_endpoint'] ?? '/api/megasena' );
	}

	public function fetch_contest( int $contest_number ): array {
		$settings = $this->settings();
		$path     = str_replace(
			'{contest}',
			(string) $contest_number,
			$settings['caixa_contest_endpoint'] ?? '/api/megasena/{contest}'
		);

		return $this->request_json( $path );
	}

	private function request_json( string $path ): array {
		$settings = $this->settings();
		$base_url = rtrim( $settings['caixa_api_base_url'] ?? '', '/' );
		$url      = $base_url . '/' . ltrim( $path, '/' );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 15,
				'sslverify' => isset( $settings['caixa_verify_ssl'] )
					? ( (int) $settings['caixa_verify_ssl'] === 1 )
					: wp_get_environment_type() !== 'local',
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new \RuntimeException( $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			throw new \RuntimeException( 'CAIXA request failed with status ' . $code );
		}

		$payload = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $payload ) ) {
			throw new \RuntimeException( 'CAIXA payload is not valid JSON.' );
		}

		return $payload;
	}

	private function settings(): array {
		$settings = get_option( 'bolao_da_fortuna_settings', array() );

		if ( empty( $settings ) ) {
			$settings = get_option( 'bolao_lira_settings', array() );
		}

		return $settings;
	}
}
