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
}
