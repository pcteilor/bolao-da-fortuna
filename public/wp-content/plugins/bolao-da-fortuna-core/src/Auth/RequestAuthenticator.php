<?php

namespace BolaoDaFortuna\Core\Auth;

defined( 'ABSPATH' ) || exit;

class RequestAuthenticator {
	public function __construct(
		private JwtService $jwt_service
	) {}

	public function register(): void {
		add_filter( 'determine_current_user', array( $this, 'determine_current_user' ), 20 );
	}

	public function determine_current_user( int|false $user_id ): int|false {
		if ( $user_id ) {
			return $user_id;
		}

		$header = $this->authorization_header();

		if ( ! $header || stripos( $header, 'Bearer ' ) !== 0 ) {
			return $user_id;
		}

		$token   = trim( substr( $header, 7 ) );
		$payload = $this->jwt_service->validate_token( $token );

		if ( empty( $payload['sub'] ) ) {
			return false;
		}

		return (int) $payload['sub'];
	}

	private function authorization_header(): ?string {
		$candidates = array(
			$_SERVER['HTTP_AUTHORIZATION'] ?? null,
			$_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null,
		);

		foreach ( $candidates as $candidate ) {
			if ( is_string( $candidate ) && $candidate !== '' ) {
				return $candidate;
			}
		}

		return null;
	}
}
