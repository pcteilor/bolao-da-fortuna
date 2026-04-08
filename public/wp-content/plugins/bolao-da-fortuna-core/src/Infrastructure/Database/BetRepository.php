<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class BetRepository {
	public function persist_generated_bets( ?int $pool_id, array $bets, ?int $contest_number = null ): array {
		global $wpdb;

		$tables   = Tables::all();
		$inserted = array();

		foreach ( $bets as $bet ) {
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$tables['bets']} WHERE numbers_hash = %s LIMIT 1",
					$bet['hash']
				)
			);

			if ( $exists ) {
				continue;
			}

			$wpdb->insert(
				$tables['bets'],
				array(
					'pool_id'        => $pool_id,
					'type'           => $bet['type'],
					'numbers_json'   => wp_json_encode( $bet['numbers'] ),
					'numbers_hash'   => $bet['hash'],
					'cost'           => $bet['cost'],
					'contest_number' => $contest_number,
					'source'         => 'generated',
				)
			);

			$bet['id']  = (int) $wpdb->insert_id;
			$inserted[] = $bet;
		}

		return $inserted;
	}

	public function list_by_pool( int $pool_id, ?int $contest_number = null ): array {
		global $wpdb;

		$tables = Tables::all();
		$sql    = "SELECT * FROM {$tables['bets']} WHERE pool_id = %d";
		$args   = array( $pool_id );

		if ( null !== $contest_number ) {
			$sql   .= ' AND contest_number = %d';
			$args[] = $contest_number;
		}

		$sql   .= ' ORDER BY created_at DESC, id DESC';
		$query  = $wpdb->prepare( $sql, ...$args );
		$rows   = $wpdb->get_results( $query, ARRAY_A );

		return array_map( array( $this, 'map_row' ), $rows );
	}

	private function map_row( array $row ): array {
		$row['id']             = (int) $row['id'];
		$row['pool_id']        = isset( $row['pool_id'] ) ? (int) $row['pool_id'] : null;
		$row['type']           = (int) $row['type'];
		$row['contest_number'] = isset( $row['contest_number'] ) ? (int) $row['contest_number'] : null;
		$row['cost']           = (float) $row['cost'];
		$row['numbers']        = json_decode( $row['numbers_json'] ?? '[]', true ) ?: array();

		unset( $row['numbers_json'] );

		return $row;
	}
}
