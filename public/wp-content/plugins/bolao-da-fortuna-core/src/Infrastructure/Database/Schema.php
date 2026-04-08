<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class Schema {
	public static function definitions( string $charset_collate ): array {
		global $wpdb;

		$tables = Tables::canonical( $wpdb->prefix );

		return array(
			"CREATE TABLE {$tables['pools']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(191) NOT NULL,
				owner_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
				total_budget DECIMAL(12,2) NOT NULL DEFAULT 0.00,
				share_value DECIMAL(12,2) NOT NULL DEFAULT 0.00,
				target_contest BIGINT UNSIGNED NULL,
				strategy_json LONGTEXT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'planning',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY owner_user_id (owner_user_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['participants']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				pool_id BIGINT UNSIGNED NOT NULL,
				user_id BIGINT UNSIGNED NOT NULL,
				shares INT UNSIGNED NOT NULL DEFAULT 1,
				role VARCHAR(20) NOT NULL DEFAULT 'participant',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY pool_user (pool_id, user_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['bets']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				pool_id BIGINT UNSIGNED NULL,
				type TINYINT UNSIGNED NOT NULL,
				numbers_json VARCHAR(255) NOT NULL,
				numbers_hash CHAR(40) NOT NULL,
				cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
				contest_number BIGINT UNSIGNED NULL,
				source VARCHAR(20) NOT NULL DEFAULT 'generated',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY numbers_hash (numbers_hash)
			) {$charset_collate};",
			"CREATE TABLE {$tables['draws']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				contest_number BIGINT UNSIGNED NOT NULL,
				draw_date DATETIME NULL,
				drawn_numbers_json VARCHAR(255) NOT NULL,
				accumulated TINYINT(1) NOT NULL DEFAULT 0,
				prize_breakdown_json LONGTEXT NULL,
				raw_payload LONGTEXT NOT NULL,
				processed_at DATETIME NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY contest_number (contest_number)
			) {$charset_collate};",
			"CREATE TABLE {$tables['results']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				bet_id BIGINT UNSIGNED NOT NULL,
				draw_id BIGINT UNSIGNED NOT NULL,
				matches TINYINT UNSIGNED NOT NULL DEFAULT 0,
				prize_tier VARCHAR(20) NULL,
				prize_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY bet_draw (bet_id, draw_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['sync_logs']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				trigger_source VARCHAR(20) NOT NULL DEFAULT 'cron',
				status VARCHAR(20) NOT NULL DEFAULT 'started',
				imported_count INT UNSIGNED NOT NULL DEFAULT 0,
				message TEXT NULL,
				context_json LONGTEXT NULL,
				started_at DATETIME NOT NULL,
				completed_at DATETIME NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY status (status),
				KEY started_at (started_at)
			) {$charset_collate};",
		);
	}
}
