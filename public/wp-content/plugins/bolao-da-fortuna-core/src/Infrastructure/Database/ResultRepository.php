<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class ResultRepository {
	public function persist_checked_results( int $draw_id, array $results ): array {
		global $wpdb;

		$tables   = Tables::all();
		$inserted = array();

		foreach ( $results as $result ) {
			if ( empty( $result['bet_id'] ) ) {
				continue;
			}

			$wpdb->replace(
				$tables['results'],
				array(
					'bet_id'       => $result['bet_id'],
					'draw_id'      => $draw_id,
					'matches'      => $result['matches'],
					'prize_tier'   => $result['tier'],
					'prize_amount' => $result['prize_amount'] ?? 0,
				)
			);

			$inserted[] = $result;
		}

		return $inserted;
	}

	public function list_by_pool( int $pool_id, ?int $contest_number = null ): array {
		global $wpdb;

		$tables = Tables::all();
		$sql    = "SELECT
				results.*,
				bets.pool_id,
				bets.type AS bet_type,
				bets.numbers_json,
				bets.numbers_hash,
				bets.contest_number,
				draws.contest_number AS draw_contest_number,
				draws.draw_date,
				draws.drawn_numbers_json
			FROM {$tables['results']} results
			INNER JOIN {$tables['bets']} bets ON bets.id = results.bet_id
			INNER JOIN {$tables['draws']} draws ON draws.id = results.draw_id
			WHERE bets.pool_id = %d";
		$args   = array( $pool_id );

		if ( null !== $contest_number ) {
			$sql   .= ' AND draws.contest_number = %d';
			$args[] = $contest_number;
		}

		$sql   .= ' ORDER BY draws.contest_number DESC, results.matches DESC, results.id DESC';
		$query  = $wpdb->prepare( $sql, ...$args );
		$rows   = $wpdb->get_results( $query, ARRAY_A );

		return array_map( array( $this, 'map_row' ), $rows );
	}

	private function map_row( array $row ): array {
		$row['id']                  = (int) $row['id'];
		$row['bet_id']              = (int) $row['bet_id'];
		$row['draw_id']             = (int) $row['draw_id'];
		$row['matches']             = (int) $row['matches'];
		$row['prize_amount']        = (float) $row['prize_amount'];
		$row['bet_type']            = (int) $row['bet_type'];
		$row['contest_number']      = isset( $row['contest_number'] ) ? (int) $row['contest_number'] : null;
		$row['draw_contest_number'] = isset( $row['draw_contest_number'] ) ? (int) $row['draw_contest_number'] : null;
		$row['numbers']             = json_decode( $row['numbers_json'] ?? '[]', true ) ?: array();
		$row['drawn_numbers']       = json_decode( $row['drawn_numbers_json'] ?? '[]', true ) ?: array();
		$row['tier']                = $row['prize_tier'] ?? null;
		$row['hash']                = $row['numbers_hash'] ?? null;

		unset( $row['numbers_json'], $row['drawn_numbers_json'], $row['prize_tier'], $row['numbers_hash'] );

		return $row;
	}
}
