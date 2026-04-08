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
}
