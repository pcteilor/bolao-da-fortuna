<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class PoolRepository {
	public function all_for_user( int $user_id, bool $can_manage_all = false ): array {
		global $wpdb;

		$tables = Tables::all();

		if ( $can_manage_all ) {
			$rows = $wpdb->get_results(
				"SELECT * FROM {$tables['pools']} ORDER BY id DESC",
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT pools.*
					FROM {$tables['pools']} pools
					LEFT JOIN {$tables['participants']} participants ON participants.pool_id = pools.id
					WHERE pools.owner_user_id = %d OR participants.user_id = %d
					ORDER BY pools.id DESC",
					$user_id,
					$user_id
				),
				ARRAY_A
			);
		}

		return array_map( array( $this, 'map_row' ), $rows );
	}

	public function find( int $id ): ?array {
		global $wpdb;

		$tables = Tables::all();
		$row    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['pools']} WHERE id = %d LIMIT 1",
				$id
			),
			ARRAY_A
		);

		return $row ? $this->map_row( $row ) : null;
	}

	public function find_accessible( int $id, int $user_id, bool $can_manage_all = false ): ?array {
		$pool = $this->find( $id );

		if ( ! $pool ) {
			return null;
		}

		if ( $can_manage_all || (int) $pool['owner_user_id'] === $user_id ) {
			return $pool;
		}

		global $wpdb;

		$tables = Tables::all();
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['participants']} WHERE pool_id = %d AND user_id = %d LIMIT 1",
				$id,
				$user_id
			)
		);

		return $exists ? $pool : null;
	}

	public function create( array $data ): ?array {
		global $wpdb;

		$tables = Tables::all();
		$insert = $wpdb->insert(
			$tables['pools'],
			array(
				'name'           => $data['name'],
				'owner_user_id'  => (int) ( $data['owner_user_id'] ?? 0 ),
				'total_budget'   => $data['total_budget'],
				'share_value'    => $data['share_value'],
				'target_contest' => $data['target_contest'] ?: null,
				'strategy_json'  => wp_json_encode( $data['strategy'] ?? array() ),
				'status'         => $data['status'],
				'updated_at'     => current_time( 'mysql' ),
			)
		);

		if ( false === $insert ) {
			return null;
		}

		return $this->find( (int) $wpdb->insert_id );
	}

	public function update( int $id, array $data ): ?array {
		global $wpdb;

		$tables  = Tables::all();
		$current = $this->find( $id );

		if ( ! $current ) {
			return null;
		}

		$wpdb->update(
			$tables['pools'],
			array(
				'name'           => $data['name'] ?? $current['name'],
				'total_budget'   => $data['total_budget'] ?? $current['total_budget'],
				'share_value'    => $data['share_value'] ?? $current['share_value'],
				'target_contest' => array_key_exists( 'target_contest', $data ) ? $data['target_contest'] : $current['target_contest'],
				'strategy_json'  => wp_json_encode( $data['strategy'] ?? $current['strategy'] ?? array() ),
				'status'         => $data['status'] ?? $current['status'],
				'updated_at'     => current_time( 'mysql' ),
			),
			array(
				'id' => $id,
			)
		);

		return $this->find( $id );
	}

	private function map_row( array $row ): array {
		$owner = get_user_by( 'id', (int) ( $row['owner_user_id'] ?? 0 ) );

		$row['owner_user_id'] = (int) ( $row['owner_user_id'] ?? 0 );
		$row['owner']         = $owner instanceof \WP_User ? array(
			'id'    => $owner->ID,
			'name'  => $owner->display_name,
			'email' => $owner->user_email,
		) : null;
		$row['strategy'] = json_decode( $row['strategy_json'] ?? '[]', true ) ?: array();
		unset( $row['strategy_json'] );

		return $row;
	}
}
