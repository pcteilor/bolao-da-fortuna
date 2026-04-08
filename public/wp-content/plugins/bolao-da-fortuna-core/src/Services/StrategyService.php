<?php

namespace BolaoDaFortuna\Core\Services;

defined( 'ABSPATH' ) || exit;

class StrategyService {
	private const COST_TABLE = array(
		6  => 6.00,
		7  => 42.00,
		8  => 168.00,
		9  => 504.00,
		10 => 1260.00,
		11 => 2772.00,
		12 => 5544.00,
		13 => 10296.00,
		14 => 18018.00,
		15 => 30030.00,
		16 => 48048.00,
		17 => 74256.00,
		18 => 111384.00,
		19 => 162792.00,
		20 => 232560.00,
	);

	public function calculate( float $budget ): array {
		$budget = round( $budget, 2 );

		if ( $budget < self::COST_TABLE[6] ) {
			return array(
				'budget'    => $budget,
				'strategy'  => array(),
				'coverage'  => 0,
				'totalCost' => 0,
				'remainder' => $budget,
			);
		}

		$best  = null;
		$types = array_keys( self::COST_TABLE );

		foreach ( $types as $primary_type ) {
			$primary_cost = self::COST_TABLE[ $primary_type ];
			$max_primary  = (int) floor( $budget / $primary_cost );

			for ( $primary_count = 1; $primary_count <= $max_primary; $primary_count++ ) {
				$single = $this->evaluate_distribution(
					$budget,
					array(
						$primary_type => $primary_count,
					)
				);

				$best = $this->pick_best( $best, $single );

				$leftover = $budget - $single['totalCost'];

				foreach ( $types as $secondary_type ) {
					if ( $secondary_type === $primary_type ) {
						continue;
					}

					$secondary_cost = self::COST_TABLE[ $secondary_type ];
					$max_secondary  = (int) floor( $leftover / $secondary_cost );

					for ( $secondary_count = 1; $secondary_count <= $max_secondary; $secondary_count++ ) {
						$candidate = $this->evaluate_distribution(
							$budget,
							array(
								$primary_type   => $primary_count,
								$secondary_type => $secondary_count,
							)
						);

						$best = $this->pick_best( $best, $candidate );
					}
				}
			}
		}

		unset( $best['score'] );

		return $best ?? array(
			'budget'    => $budget,
			'strategy'  => array(),
			'coverage'  => 0,
			'totalCost' => 0,
			'remainder' => $budget,
		);
	}

	public function cost_table(): array {
		return self::COST_TABLE;
	}

	private function evaluate_distribution( float $budget, array $distribution ): array {
		$total_cost = 0.0;
		$coverage   = 0;
		$strategy   = array();

		ksort( $distribution );

		foreach ( $distribution as $type => $quantity ) {
			$cost         = self::COST_TABLE[ $type ] * $quantity;
			$total_cost  += $cost;
			$coverage    += $quantity * $this->combination_count( (int) $type, 6 );
			$strategy[]   = array(
				'type'     => (int) $type,
				'quantity' => (int) $quantity,
				'cost'     => round( $cost, 2 ),
			);
		}

		$remainder = round( $budget - $total_cost, 2 );
		$score     = ( $coverage * 1000 ) - ( $remainder * 10 ) - ( count( $strategy ) * 50 );

		return array(
			'budget'    => $budget,
			'strategy'  => $strategy,
			'coverage'  => $coverage,
			'totalCost' => round( $total_cost, 2 ),
			'remainder' => $remainder,
			'score'     => $score,
		);
	}

	private function pick_best( ?array $best, array $candidate ): array {
		if ( null === $best ) {
			return $candidate;
		}

		if ( $candidate['score'] > $best['score'] ) {
			return $candidate;
		}

		if ( $candidate['score'] === $best['score'] && $candidate['totalCost'] > $best['totalCost'] ) {
			return $candidate;
		}

		return $best;
	}

	private function combination_count( int $n, int $k ): int {
		if ( $k > $n ) {
			return 0;
		}

		$result = 1;

		for ( $i = 1; $i <= $k; $i++ ) {
			$result = (int) round( $result * ( $n - $k + $i ) / $i );
		}

		return $result;
	}
}
