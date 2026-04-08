<?php

namespace BolaoDaFortuna\Core\Services;

defined( 'ABSPATH' ) || exit;

class ResultCheckerService {
	public function check( array $bets, array $draw_numbers ): array {
		$draw_numbers = array_map( 'intval', $draw_numbers );
		sort( $draw_numbers );

		$results = array();

		foreach ( $bets as $bet ) {
			$numbers = array_map( 'intval', $bet['numbers'] ?? array() );
			sort( $numbers );

			$matches = count( array_intersect( $numbers, $draw_numbers ) );
			$tier    = $this->classify( $matches );

			$results[] = array(
				'bet_id'       => isset( $bet['id'] ) ? (int) $bet['id'] : null,
				'hash'         => $bet['hash'] ?? sha1( implode( '-', $numbers ) ),
				'numbers'      => $numbers,
				'matches'      => $matches,
				'tier'         => $tier,
				'prize_amount' => 0,
			);
		}

		return $results;
	}

	private function classify( int $matches ): ?string {
		return match ( $matches ) {
			4       => 'quadra',
			5       => 'quina',
			6       => 'sena',
			default => null,
		};
	}
}
