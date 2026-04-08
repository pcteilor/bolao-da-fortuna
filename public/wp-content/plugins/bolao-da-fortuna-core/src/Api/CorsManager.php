<?php

namespace BolaoDaFortuna\Core\Api;

defined( 'ABSPATH' ) || exit;

class CorsManager {
	public function register(): void {
		add_filter( 'rest_pre_serve_request', array( $this, 'send_headers' ), 10, 4 );
		add_filter( 'rest_allowed_cors_headers', array( $this, 'allow_authorization_header' ) );
	}

	public function send_headers( bool $served, $result, \WP_REST_Request $request, \WP_REST_Server $server ): bool {
		$origin = get_http_origin();

		if ( ! $origin || ! $this->is_allowed_origin( $origin ) ) {
			return $served;
		}

		header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
		header( 'Access-Control-Allow-Credentials: true' );
		header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
		header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
		header( 'Vary: Origin', false );

		if ( 'OPTIONS' === $request->get_method() ) {
			status_header( 200 );
			return true;
		}

		return $served;
	}

	public function allow_authorization_header( array $headers ): array {
		$headers[] = 'Authorization';

		return array_values( array_unique( $headers ) );
	}

	private function is_allowed_origin( string $origin ): bool {
		$settings       = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$allowed_origin = rtrim( (string) ( $settings['frontend_url'] ?? '' ), '/' );

		if ( '' === $allowed_origin ) {
			return false;
		}

		return strtolower( $allowed_origin ) === strtolower( rtrim( $origin, '/' ) );
	}
}
