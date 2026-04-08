<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class SyncLogRepository {
	public function create( string $trigger_source, string $status, string $message = '', int $imported_count = 0, array $context = array() ): int {
		global $wpdb;

		$tables = Tables::all();

		$wpdb->insert(
			$tables['sync_logs'],
			array(
				'trigger_source' => $trigger_source,
				'status'         => $status,
				'imported_count' => $imported_count,
				'message'        => $message,
				'context_json'   => wp_json_encode( $context ),
				'started_at'     => current_time( 'mysql' ),
				'completed_at'   => in_array( $status, array( 'success', 'error', 'skipped' ), true ) ? current_time( 'mysql' ) : null,
			)
		);

		return (int) $wpdb->insert_id;
	}

	public function update( int $id, string $status, string $message = '', int $imported_count = 0, array $context = array() ): void {
		global $wpdb;

		$tables = Tables::all();

		$wpdb->update(
			$tables['sync_logs'],
			array(
				'status'         => $status,
				'imported_count' => $imported_count,
				'message'        => $message,
				'context_json'   => wp_json_encode( $context ),
				'completed_at'   => current_time( 'mysql' ),
			),
			array(
				'id' => $id,
			)
		);
	}

	public function latest( int $limit = 10 ): array {
		global $wpdb;

		$tables = Tables::all();
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['sync_logs']} ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);

		return array_map(
			static function ( array $row ): array {
				$row['context'] = json_decode( $row['context_json'] ?? '[]', true ) ?: array();
				unset( $row['context_json'] );

				return $row;
			},
			$rows
		);
	}
}
