<?php

namespace BolaoDaFortuna\Core\Services;

defined( 'ABSPATH' ) || exit;

class BetGeneratorService {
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

	public function generate( int $type, int $quantity ): array {
		if ( $type < 6 || $type > 20 || $quantity < 1 ) {
			return array();
		}

		$generated = array();
		$seen      = array();
		$attempts  = 0;

		while ( count( $generated ) < $quantity && $attempts < ( $quantity * 40 ) ) {
			$attempts++;
			$numbers = $this->generate_numbers( $type );
			$hash    = sha1( implode( '-', $numbers ) );

			if ( isset( $seen[ $hash ] ) ) {
				continue;
			}

			$seen[ $hash ] = true;
			$generated[]   = array(
				'type'    => $type,
				'numbers' => $numbers,
				'hash'    => $hash,
				'cost'    => self::COST_TABLE[ $type ] ?? 0,
			);
		}

		return $generated;
	}

	private function generate_numbers( int $type ): array {
		$numbers = array();
		$ranges  = array(
			range( 1, 20 ),
			range( 21, 40 ),
			range( 41, 60 ),
		);
		$target_per_range = (int) floor( $type / count( $ranges ) );

		foreach ( $ranges as $range ) {
			while ( count( $numbers ) < min( $type, count( $numbers ) + $target_per_range ) ) {
				$numbers[] = $range[ array_rand( $range ) ];
				$numbers   = array_values( array_unique( $numbers ) );
			}
		}

		while ( count( $numbers ) < $type ) {
			$numbers[] = random_int( 1, 60 );
			$numbers   = array_values( array_unique( $numbers ) );
		}

		sort( $numbers );

		if ( $this->looks_too_sequential( $numbers ) || $this->is_odd_even_unbalanced( $numbers ) ) {
			return $this->generate_numbers( $type );
		}

		return $numbers;
	}

	private function looks_too_sequential( array $numbers ): bool {
		$streak = 1;

		for ( $i = 1, $count = count( $numbers ); $i < $count; $i++ ) {
			if ( $numbers[ $i ] === $numbers[ $i - 1 ] + 1 ) {
				$streak++;

				if ( $streak >= 4 ) {
					return true;
				}
			} else {
				$streak = 1;
			}
		}

		return false;
	}

	private function is_odd_even_unbalanced( array $numbers ): bool {
		$odd = 0;

		foreach ( $numbers as $number ) {
			if ( $number % 2 !== 0 ) {
				$odd++;
			}
		}

		$even = count( $numbers ) - $odd;

		return abs( $odd - $even ) > 3;
	}
}
