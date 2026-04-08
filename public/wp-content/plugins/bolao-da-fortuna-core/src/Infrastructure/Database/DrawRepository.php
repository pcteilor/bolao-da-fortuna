<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class DrawRepository {
	public function exists( int $contest_number ): bool {
		global $wpdb;

		$tables = Tables::all();
		$count  = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$tables['draws']} WHERE contest_number = %d",
				$contest_number
			)
		);

		return (int) $count > 0;
	}

	public function save_from_caixa_payload( array $payload ): ?int {
		global $wpdb;

		$tables         = Tables::all();
		$contest_number = $this->extract_contest_number( $payload );
		$numbers        = $this->extract_numbers( $payload );

		if ( $contest_number <= 0 || count( $numbers ) !== 6 ) {
			return null;
		}

		$data = array(
			'contest_number'       => $contest_number,
			'draw_date'            => $this->extract_draw_date( $payload ),
			'drawn_numbers_json'   => wp_json_encode( $numbers ),
			'accumulated'          => $this->extract_accumulated( $payload ) ? 1 : 0,
			'prize_breakdown_json' => wp_json_encode( $payload['listaRateioPremio'] ?? array() ),
			'raw_payload'          => wp_json_encode( $payload ),
			'processed_at'         => current_time( 'mysql' ),
		);

		$wpdb->replace( $tables['draws'], $data );

		return (int) $wpdb->insert_id;
	}

	public function latest( int $limit = 10 ): array {
		global $wpdb;

		$tables = Tables::all();
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['draws']} ORDER BY contest_number DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return array_map( array( $this, 'map_row' ), $rows );
	}

	public function find_by_contest_number( int $contest_number ): ?array {
		global $wpdb;

		$tables = Tables::all();
		$row    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['draws']} WHERE contest_number = %d LIMIT 1",
				$contest_number
			),
			ARRAY_A
		);

		return $row ? $this->map_row( $row ) : null;
	}

	private function map_row( array $row ): array {
		$row['drawn_numbers']   = json_decode( $row['drawn_numbers_json'] ?? '[]', true ) ?: array();
		$row['prize_breakdown'] = json_decode( $row['prize_breakdown_json'] ?? '[]', true ) ?: array();

		unset( $row['drawn_numbers_json'], $row['prize_breakdown_json'] );

		return $row;
	}

	private function extract_contest_number( array $payload ): int {
		return (int) ( $payload['numero'] ?? $payload['numeroConcurso'] ?? 0 );
	}

	private function extract_numbers( array $payload ): array {
		$candidates = $payload['listaDezenas'] ?? $payload['dezenas'] ?? $payload['dezenasSorteadasOrdemSorteio'] ?? array();
		$numbers    = array_map( 'intval', $candidates );
		$numbers    = array_values( array_unique( $numbers ) );
		sort( $numbers );

		return $numbers;
	}

	private function extract_draw_date( array $payload ): ?string {
		$date = $payload['dataApuracao'] ?? $payload['dataSorteio'] ?? '';

		if ( ! is_string( $date ) || $date === '' ) {
			return null;
		}

		$timestamp = strtotime( str_replace( '/', '-', $date ) );

		return $timestamp ? gmdate( 'Y-m-d H:i:s', $timestamp ) : null;
	}

	private function extract_accumulated( array $payload ): bool {
		return (bool) ( $payload['acumulou'] ?? $payload['valorAcumuladoProximoConcurso'] ?? false );
	}
}
