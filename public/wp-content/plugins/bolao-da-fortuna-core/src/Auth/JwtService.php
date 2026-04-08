<?php

namespace BolaoDaFortuna\Core\Auth;

defined( 'ABSPATH' ) || exit;

class JwtService {
	public function issue_token( \WP_User $user ): array {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
		$ttl_hours = max( 1, (int) ( $settings['jwt_ttl_hours'] ?? 12 ) );
		$issued_at = time();
		$expires_at = $issued_at + ( $ttl_hours * HOUR_IN_SECONDS );

		$payload = array(
			'iss'   => home_url(),
			'iat'   => $issued_at,
			'exp'   => $expires_at,
			'sub'   => $user->ID,
			'roles' => array_values( $user->roles ),
		);

		return array(
			'token'      => $this->encode( $payload ),
			'expires_at' => $expires_at,
			'user'       => $this->map_user( $user ),
		);
	}

	public function validate_token( string $token ): ?array {
		$parts = explode( '.', $token );

		if ( count( $parts ) !== 3 ) {
			return null;
		}

		[$encoded_header, $encoded_payload, $signature] = $parts;
		$expected_signature = $this->base64url_encode(
			hash_hmac( 'sha256', $encoded_header . '.' . $encoded_payload, $this->secret(), true )
		);

		if ( ! hash_equals( $expected_signature, $signature ) ) {
			return null;
		}

		$payload = json_decode( $this->base64url_decode( $encoded_payload ), true );

		if ( ! is_array( $payload ) || empty( $payload['sub'] ) || empty( $payload['exp'] ) ) {
			return null;
		}

		if ( time() >= (int) $payload['exp'] ) {
			return null;
		}

		return $payload;
	}

	public function authenticate( string $login, string $password ): ?array {
		$user = wp_authenticate( $login, $password );

		if ( is_wp_error( $user ) || ! ( $user instanceof \WP_User ) ) {
			if ( is_email( $login ) ) {
				$user_obj = get_user_by( 'email', $login );

				if ( $user_obj instanceof \WP_User ) {
					$user = wp_authenticate( $user_obj->user_login, $password );
				}
			}
		}

		if ( is_wp_error( $user ) || ! ( $user instanceof \WP_User ) ) {
			return null;
		}

		return $this->issue_token( $user );
	}

	public function map_user( \WP_User $user ): array {
		$can_manage_all = user_can( $user, 'manage_bolao_da_fortuna' ) || user_can( $user, 'manage_options' );

		return array(
			'id'             => $user->ID,
			'name'           => $user->display_name,
			'email'          => $user->user_email,
			'roles'          => array_values( $user->roles ),
			'access_level'   => $can_manage_all ? 'manager' : 'participant',
			'can_manage'     => $can_manage_all,
			'can_manage_all' => $can_manage_all,
		);
	}

	private function encode( array $payload ): string {
		$header = array(
			'alg' => 'HS256',
			'typ' => 'JWT',
		);

		$encoded_header  = $this->base64url_encode( wp_json_encode( $header ) );
		$encoded_payload = $this->base64url_encode( wp_json_encode( $payload ) );
		$signature       = $this->base64url_encode(
			hash_hmac( 'sha256', $encoded_header . '.' . $encoded_payload, $this->secret(), true )
		);

		return $encoded_header . '.' . $encoded_payload . '.' . $signature;
	}

	private function secret(): string {
		return (string) wp_salt( 'auth' );
	}

	private function base64url_encode( string $value ): string {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}

	private function base64url_decode( string $value ): string {
		return base64_decode( strtr( $value, '-_', '+/' ) );
	}
}
