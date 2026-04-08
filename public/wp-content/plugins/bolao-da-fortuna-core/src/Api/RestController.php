<?php

namespace BolaoDaFortuna\Core\Api;

use BolaoDaFortuna\Core\Cron\CronManager;
use BolaoDaFortuna\Core\Infrastructure\Database\BetRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\DrawRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\ParticipantRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\PoolRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\ResultRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\Tables;
use BolaoDaFortuna\Core\Services\BetGeneratorService;
use BolaoDaFortuna\Core\Services\ResultCheckerService;
use BolaoDaFortuna\Core\Services\StrategyService;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

class RestController {
	private const ROUTE_NAMESPACE = 'bolao-da-fortuna/v1';

	public function __construct(
		private StrategyService $strategy_service,
		private BetGeneratorService $bet_generator_service,
		private ResultCheckerService $result_checker_service,
		private DrawRepository $draw_repository,
		private PoolRepository $pool_repository,
		private ParticipantRepository $participant_repository,
		private BetRepository $bet_repository,
		private ResultRepository $result_repository,
		private CronManager $cron_manager
	) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$routes = array(
			'/health' => array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'health' ),
				'permission_callback' => '__return_true',
			),
			'/pools' => array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_pools' ),
					'permission_callback' => array( $this, 'can_read' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create_pool' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			),
			'/pools/(?P<id>\d+)' => array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_pool' ),
					'permission_callback' => array( $this, 'can_read_pool' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_pool' ),
					'permission_callback' => array( $this, 'can_manage_pool' ),
				),
			),
			'/pools/(?P<id>\d+)/participants' => array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_pool_participants' ),
					'permission_callback' => array( $this, 'can_read_pool' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upsert_pool_participant' ),
					'permission_callback' => array( $this, 'can_manage_pool' ),
				),
			),
			'/pools/(?P<id>\d+)/strategy' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'calculate_pool_strategy' ),
				'permission_callback' => array( $this, 'can_manage_pool' ),
			),
			'/pools/(?P<id>\d+)/bets' => array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_pool_bets' ),
				'permission_callback' => array( $this, 'can_read_pool' ),
			),
			'/pools/(?P<id>\d+)/bets/generate' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'generate_pool_bets' ),
				'permission_callback' => array( $this, 'can_manage_pool' ),
			),
			'/pools/(?P<id>\d+)/results' => array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_pool_results' ),
				'permission_callback' => array( $this, 'can_read_pool' ),
			),
			'/pools/(?P<id>\d+)/results/check' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'check_pool_results' ),
				'permission_callback' => array( $this, 'can_manage_pool' ),
			),
			'/results' => array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'results' ),
				'permission_callback' => array( $this, 'can_read' ),
			),
			'/users/search' => array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'search_users' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			'/strategy' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'strategy' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			'/generate-bets' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'generate_bets' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			'/check-results' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'check_results' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
			'/sync-draws' => array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'sync_draws' ),
				'permission_callback' => array( $this, 'can_manage' ),
			),
		);

		foreach ( $routes as $route => $args ) {
			register_rest_route( self::ROUTE_NAMESPACE, $route, $args );
		}
	}

	public function health(): WP_REST_Response {
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );

		return new WP_REST_Response(
			array(
				'name'        => 'Bolao da Fortuna Core',
				'version'     => BOLAO_DA_FORTUNA_CORE_VERSION,
				'environment' => wp_get_environment_type(),
				'frontend'    => $settings['frontend_url'] ?? null,
				'cronStatus'  => $settings['last_sync_status'] ?? 'idle',
				'tables'      => array_keys( Tables::all() ),
			)
		);
	}

	public function results( WP_REST_Request $request ): WP_REST_Response {
		$limit    = max( 1, min( 50, (int) $request->get_param( 'limit' ) ?: 10 ) );
		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );

		return new WP_REST_Response(
			array(
				'items' => $this->draw_repository->latest( $limit ),
				'sync'  => array(
					'status'       => $settings['last_sync_status'] ?? 'idle',
					'last_attempt' => $settings['last_sync_attempt_at'] ?? null,
					'last_success' => $settings['last_sync_success_at'] ?? null,
					'last_error'   => $settings['last_sync_error_message'] ?? '',
					'imported'     => (int) ( $settings['last_sync_imported'] ?? 0 ),
				),
			)
		);
	}

	public function search_users( WP_REST_Request $request ): WP_REST_Response {
		$query = sanitize_text_field( (string) $request->get_param( 'q' ) );

		if ( '' === $query || strlen( $query ) < 2 ) {
			return new WP_REST_Response(
				array(
					'items' => array(),
				)
			);
		}

		$users = get_users(
			array(
				'search'         => '*' . esc_attr( $query ) . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
				'number'         => 8,
			)
		);

		return new WP_REST_Response(
			array(
				'items' => array_map(
					static fn( \WP_User $user ): array => array(
						'id'    => $user->ID,
						'name'  => $user->display_name,
						'email' => $user->user_email,
						'roles' => array_values( $user->roles ),
					),
					$users
				),
			)
		);
	}

	public function list_pools(): WP_REST_Response {
		$user_id = get_current_user_id();

		return new WP_REST_Response(
			array(
				'items' => $this->pool_repository->all_for_user( $user_id, $this->user_can_manage_all( $user_id ) ),
			)
		);
	}

	public function get_pool( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();
		$pool    = $this->pool_repository->find_accessible(
			(int) $request->get_param( 'id' ),
			$user_id,
			$this->user_can_manage_all( $user_id )
		);

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$pool = $this->hydrate_pool( $pool );

		return new WP_REST_Response( array( 'item' => $pool ) );
	}

	public function create_pool( WP_REST_Request $request ): WP_REST_Response {
		$data = $this->sanitize_pool_payload( $request );

		if ( '' === $data['name'] ) {
			return new WP_REST_Response( array( 'message' => 'O nome do bolão é obrigatório.' ), 400 );
		}

		$data['owner_user_id'] = get_current_user_id();
		$pool                  = $this->pool_repository->create( $data );

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Não foi possível criar o bolão.' ), 500 );
		}

		$this->participant_repository->upsert( (int) $pool['id'], get_current_user_id(), 1, 'manager' );
		$pool = $this->hydrate_pool( $pool );

		return new WP_REST_Response( $pool, 201 );
	}

	public function update_pool( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->update(
			(int) $request->get_param( 'id' ),
			$this->sanitize_pool_payload( $request, false )
		);

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$pool = $this->hydrate_pool( $pool );

		return new WP_REST_Response( $pool );
	}

	public function list_pool_participants( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find_accessible(
			(int) $request->get_param( 'id' ),
			get_current_user_id(),
			$this->user_can_manage_all()
		);

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		return new WP_REST_Response(
			array(
				'items'   => $this->participant_repository->list_by_pool( (int) $pool['id'] ),
				'summary' => $this->participant_repository->summarize_pool( (int) $pool['id'] ),
			)
		);
	}

	public function upsert_pool_participant( WP_REST_Request $request ): WP_REST_Response {
		$pool_id = (int) $request->get_param( 'id' );
		$pool    = $this->pool_repository->find( $pool_id );

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$user_id = (int) $request->get_param( 'user_id' );
		$user    = get_user_by( 'id', $user_id );

		if ( ! $user instanceof \WP_User ) {
			return new WP_REST_Response( array( 'message' => 'Usuário não encontrado.' ), 404 );
		}

		$participant = $this->participant_repository->upsert(
			$pool_id,
			$user_id,
			(int) ( $request->get_param( 'shares' ) ?: 1 ),
			sanitize_text_field( (string) ( $request->get_param( 'role' ) ?: 'participant' ) )
		);

		if ( ! $participant ) {
			return new WP_REST_Response( array( 'message' => 'Não foi possível registrar a participação.' ), 500 );
		}

		return new WP_REST_Response(
			array(
				'item'    => $participant,
				'items'   => $this->participant_repository->list_by_pool( $pool_id ),
				'summary' => $this->participant_repository->summarize_pool( $pool_id ),
			)
		);
	}

	public function calculate_pool_strategy( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find( (int) $request->get_param( 'id' ) );

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$budget   = null !== $request->get_param( 'budget' ) ? (float) $request->get_param( 'budget' ) : (float) $pool['total_budget'];
		$strategy = $this->strategy_service->calculate( $budget );
		$persist  = null === $request->get_param( 'persist' ) ? true : rest_sanitize_boolean( $request->get_param( 'persist' ) );

		if ( $persist ) {
			$pool = $this->pool_repository->update(
				(int) $pool['id'],
				array(
					'total_budget' => $budget,
					'strategy'     => $strategy['strategy'],
				)
			);
		}

		return new WP_REST_Response(
			array(
				'item'     => $pool ? $this->hydrate_pool( $pool ) : null,
				'strategy' => $strategy,
			)
		);
	}

	public function list_pool_bets( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find_accessible(
			(int) $request->get_param( 'id' ),
			get_current_user_id(),
			$this->user_can_manage_all()
		);

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$contest_number = null !== $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : null;
		$items          = $this->bet_repository->list_by_pool( (int) $pool['id'], $contest_number );

		return new WP_REST_Response(
			array(
				'items'   => $items,
				'summary' => array(
					'total_bets' => count( $items ),
					'total_cost' => round( array_sum( array_map( static fn( array $bet ): float => (float) $bet['cost'], $items ) ), 2 ),
				),
			)
		);
	}

	public function generate_pool_bets( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find( (int) $request->get_param( 'id' ) );

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$contest_number = null !== $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : ( ! empty( $pool['target_contest'] ) ? (int) $pool['target_contest'] : null );
		$persist        = null === $request->get_param( 'persist' ) ? true : rest_sanitize_boolean( $request->get_param( 'persist' ) );
		$strategy       = $request->get_param( 'strategy' );

		if ( ! is_array( $strategy ) || empty( $strategy ) ) {
			$strategy = $pool['strategy'] ?? array();
		}

		if ( ! is_array( $strategy ) || empty( $strategy ) ) {
			$type     = (int) $request->get_param( 'type' );
			$quantity = (int) $request->get_param( 'quantity' );

			if ( $type >= 6 && $quantity > 0 ) {
				$strategy = array(
					array(
						'type'     => $type,
						'quantity' => $quantity,
					),
				);
			}
		}

		if ( ! is_array( $strategy ) || empty( $strategy ) ) {
			return new WP_REST_Response( array( 'message' => 'Defina uma estratégia ou informe tipo e quantidade.' ), 400 );
		}

		$generated = array();

		foreach ( $strategy as $entry ) {
			$type     = isset( $entry['type'] ) ? (int) $entry['type'] : 0;
			$quantity = isset( $entry['quantity'] ) ? (int) $entry['quantity'] : 0;

			if ( $type < 6 || $quantity < 1 ) {
				continue;
			}

			$bets = $this->bet_generator_service->generate( $type, $quantity );

			if ( $persist ) {
				$bets = $this->bet_repository->persist_generated_bets( (int) $pool['id'], $bets, $contest_number );
			}

			$generated = array_merge( $generated, $bets );
		}

		return new WP_REST_Response(
			array(
				'items'   => $generated,
				'summary' => array(
					'total_generated' => count( $generated ),
					'total_cost'      => round( array_sum( array_map( static fn( array $bet ): float => (float) $bet['cost'], $generated ) ), 2 ),
					'contest_number'  => $contest_number,
				),
			)
		);
	}

	public function list_pool_results( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find_accessible(
			(int) $request->get_param( 'id' ),
			get_current_user_id(),
			$this->user_can_manage_all()
		);

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$contest_number = null !== $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : null;
		$items          = $this->result_repository->list_by_pool( (int) $pool['id'], $contest_number );

		return new WP_REST_Response(
			array(
				'items'   => $items,
				'summary' => array(
					'total_results' => count( $items ),
					'total_prizes'  => round( array_sum( array_map( static fn( array $result ): float => (float) $result['prize_amount'], $items ) ), 2 ),
					'total_hits'    => count( array_filter( $items, static fn( array $result ): bool => ! empty( $result['tier'] ) ) ),
				),
			)
		);
	}

	public function check_pool_results( WP_REST_Request $request ): WP_REST_Response {
		$pool = $this->pool_repository->find( (int) $request->get_param( 'id' ) );

		if ( ! $pool ) {
			return new WP_REST_Response( array( 'message' => 'Bolão não encontrado.' ), 404 );
		}

		$contest_number = null !== $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : ( ! empty( $pool['target_contest'] ) ? (int) $pool['target_contest'] : null );

		if ( ! $contest_number ) {
			return new WP_REST_Response( array( 'message' => 'Defina um concurso alvo para conferir os jogos.' ), 400 );
		}

		$draw = $this->draw_repository->find_by_contest_number( $contest_number );

		if ( ! $draw ) {
			return new WP_REST_Response( array( 'message' => 'Concurso ainda não sincronizado localmente.' ), 404 );
		}

		$bets = $this->bet_repository->list_by_pool( (int) $pool['id'], $contest_number );

		if ( empty( $bets ) ) {
			return new WP_REST_Response( array( 'message' => 'Nenhum jogo encontrado para este bolão e concurso.' ), 404 );
		}

		$results = $this->result_checker_service->check( $bets, $draw['drawn_numbers'] );
		$this->result_repository->persist_checked_results( (int) $draw['id'], $results );
		$items = $this->result_repository->list_by_pool( (int) $pool['id'], $contest_number );

		return new WP_REST_Response(
			array(
				'draw'    => $draw,
				'items'   => $items,
				'summary' => array(
					'total_results' => count( $items ),
					'total_hits'    => count( array_filter( $items, static fn( array $result ): bool => ! empty( $result['tier'] ) ) ),
				),
			)
		);
	}

	public function strategy( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( $this->strategy_service->calculate( (float) $request->get_param( 'budget' ) ) );
	}

	public function generate_bets( WP_REST_Request $request ): WP_REST_Response {
		$type           = (int) $request->get_param( 'type' );
		$quantity       = (int) $request->get_param( 'quantity' );
		$pool_id        = $request->get_param( 'pool_id' ) ? (int) $request->get_param( 'pool_id' ) : null;
		$contest_number = $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : null;
		$persist        = rest_sanitize_boolean( $request->get_param( 'persist' ) );
		$bets           = $this->bet_generator_service->generate( $type, $quantity );

		if ( $persist ) {
			$bets = $this->bet_repository->persist_generated_bets( $pool_id, $bets, $contest_number );
		}

		return new WP_REST_Response( array( 'items' => $bets ) );
	}

	public function check_results( WP_REST_Request $request ): WP_REST_Response {
		$draw_numbers   = $request->get_param( 'draw_numbers' );
		$contest_number = $request->get_param( 'contest_number' ) ? (int) $request->get_param( 'contest_number' ) : null;
		$bets           = $request->get_param( 'bets' );
		$persist        = rest_sanitize_boolean( $request->get_param( 'persist' ) );
		$draw           = null;

		if ( empty( $draw_numbers ) && $contest_number ) {
			$draw = $this->draw_repository->find_by_contest_number( $contest_number );

			if ( $draw ) {
				$draw_numbers = $draw['drawn_numbers'];
			}
		}

		if ( ! is_array( $bets ) || ! is_array( $draw_numbers ) ) {
			return new WP_REST_Response(
				array( 'message' => 'Forneça bets e draw_numbers ou informe um contest_number salvo localmente.' ),
				400
			);
		}

		$results = $this->result_checker_service->check( $bets, $draw_numbers );

		if ( $persist && $draw && ! empty( $draw['id'] ) ) {
			$this->result_repository->persist_checked_results( (int) $draw['id'], $results );
		}

		return new WP_REST_Response( array( 'draw_numbers' => $draw_numbers, 'items' => $results ) );
	}

	public function sync_draws(): WP_REST_Response {
		$this->cron_manager->run_manual_sync();

		$settings = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );

		return new WP_REST_Response(
			array(
				'status'      => $settings['last_sync_status'] ?? 'idle',
				'imported'    => (int) ( $settings['last_sync_imported'] ?? 0 ),
				'lastAttempt' => $settings['last_sync_attempt_at'] ?? null,
				'lastSuccess' => $settings['last_sync_success_at'] ?? null,
				'lastError'   => $settings['last_sync_error_message'] ?? '',
			)
		);
	}

	public function can_manage(): bool {
		return $this->user_can_manage_all();
	}

	public function can_read(): bool {
		return is_user_logged_in() && current_user_can( 'read' );
	}

	public function can_read_pool( WP_REST_Request $request ): bool {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		return null !== $this->pool_repository->find_accessible(
			(int) $request->get_param( 'id' ),
			$user_id,
			$this->user_can_manage_all( $user_id )
		);
	}

	public function can_manage_pool( WP_REST_Request $request ): bool {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		if ( $this->user_can_manage_all( $user_id ) ) {
			return true;
		}

		$pool_id = (int) $request->get_param( 'id' );
		$pool    = $this->pool_repository->find( $pool_id );

		if ( ! $pool ) {
			return false;
		}

		if ( (int) $pool['owner_user_id'] === $user_id ) {
			return true;
		}

		$membership = $this->participant_repository->find_membership( $pool_id, $user_id );

		return is_array( $membership ) && ( $membership['role'] ?? 'participant' ) === 'manager';
	}

	private function sanitize_pool_payload( WP_REST_Request $request, bool $strict = true ): array {
		$status         = sanitize_text_field( (string) $request->get_param( 'status' ) );
		$valid_statuses = array( 'planning', 'active', 'finished' );

		if ( ! in_array( $status, $valid_statuses, true ) ) {
			$status = $strict ? 'planning' : null;
		}

		$strategy = $request->get_param( 'strategy' );

		return array(
			'name'           => sanitize_text_field( (string) $request->get_param( 'name' ) ),
			'total_budget'   => null !== $request->get_param( 'total_budget' ) ? round( (float) $request->get_param( 'total_budget' ), 2 ) : null,
			'share_value'    => null !== $request->get_param( 'share_value' ) ? round( (float) $request->get_param( 'share_value' ), 2 ) : null,
			'target_contest' => null !== $request->get_param( 'target_contest' ) ? (int) $request->get_param( 'target_contest' ) : null,
			'strategy'       => is_array( $strategy ) ? $strategy : null,
			'status'         => $status,
		);
	}

	private function hydrate_pool( array $pool ): array {
		$pool['participants']        = $this->participant_repository->list_by_pool( (int) $pool['id'] );
		$pool['participant_summary'] = $this->participant_repository->summarize_pool( (int) $pool['id'] );

		return $pool;
	}

	private function user_can_manage_all( ?int $user_id = null ): bool {
		$user_id = $user_id ?: get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		return user_can( $user_id, 'manage_options' ) || user_can( $user_id, 'manage_bolao_da_fortuna' );
	}
}
