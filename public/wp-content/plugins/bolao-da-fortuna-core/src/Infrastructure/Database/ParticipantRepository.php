<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class ParticipantRepository {
	public function list_by_pool( int $pool_id ): array {
		global $wpdb;

		$tables = Tables::all();
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['participants']} WHERE pool_id = %d ORDER BY role DESC, id ASC",
				$pool_id
			),
			ARRAY_A
		);

		return array_map( array( $this, 'map_row' ), $rows );
	}

	public function find_membership( int $pool_id, int $user_id ): ?array {
		global $wpdb;

		$tables = Tables::all();
		$row    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['participants']} WHERE pool_id = %d AND user_id = %d LIMIT 1",
				$pool_id,
				$user_id
			),
			ARRAY_A
		);

		return $row ? $this->map_row( $row ) : null;
	}

	public function is_user_participant( int $pool_id, int $user_id ): bool {
		return null !== $this->find_membership( $pool_id, $user_id );
	}

	public function upsert( int $pool_id, int $user_id, int $shares = 1, string $role = 'participant' ): ?array {
		global $wpdb;

		$tables = Tables::all();
		$role   = in_array( $role, array( 'manager', 'participant' ), true ) ? $role : 'participant';
		$shares = max( 1, $shares );

		$current = $this->find_membership( $pool_id, $user_id );

		if ( $current ) {
			$wpdb->update(
				$tables['participants'],
				array(
					'shares' => $shares,
					'role'   => $role,
				),
				array(
					'id' => $current['id'],
				)
			);

			return $this->find_membership( $pool_id, $user_id );
		}

		$insert = $wpdb->insert(
			$tables['participants'],
			array(
				'pool_id' => $pool_id,
				'user_id' => $user_id,
				'shares'  => $shares,
				'role'    => $role,
			)
		);

		if ( false === $insert ) {
			return null;
		}

		return $this->find_membership( $pool_id, $user_id );
	}

	public function summarize_pool( int $pool_id ): array {
		$participants = $this->list_by_pool( $pool_id );
		$summary      = array(
			'total_shares'       => 0,
			'total_participants' => count( $participants ),
			'total_managers'     => 0,
		);

		foreach ( $participants as $participant ) {
			$summary['total_shares'] += (int) $participant['shares'];

			if ( 'manager' === ( $participant['role'] ?? 'participant' ) ) {
				$summary['total_managers']++;
			}
		}

		return $summary;
	}

	private function map_row( array $row ): array {
		$user = get_user_by( 'id', (int) $row['user_id'] );

		$row['shares'] = (int) $row['shares'];
		$row['user']   = $user instanceof \WP_User ? array(
			'id'    => $user->ID,
			'name'  => $user->display_name,
			'email' => $user->user_email,
		) : null;

		return $row;
	}
}
