<?php

namespace BolaoDaFortuna\Core\Auth;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

class AuthController {
	private const ROUTE_NAMESPACE = 'bolao-da-fortuna/v1';

	public function __construct(
		private JwtService $jwt_service
	) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/auth/login',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'login' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/auth/me',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'me' ),
				'permission_callback' => static fn() => is_user_logged_in(),
			)
		);
	}

	public function login( WP_REST_Request $request ): WP_REST_Response {
		$login    = sanitize_text_field( (string) $request->get_param( 'login' ) );
		$password = (string) $request->get_param( 'password' );
		$result   = $this->jwt_service->authenticate( $login, $password );

		if ( ! $result ) {
			return new WP_REST_Response(
				array(
					'message' => 'Credenciais inválidas.',
				),
				401
			);
		}

		return new WP_REST_Response( $result );
	}

	public function me(): WP_REST_Response {
		$user = wp_get_current_user();

		return new WP_REST_Response(
			array(
				'user' => $this->jwt_service->map_user( $user ),
			)
		);
	}
}
