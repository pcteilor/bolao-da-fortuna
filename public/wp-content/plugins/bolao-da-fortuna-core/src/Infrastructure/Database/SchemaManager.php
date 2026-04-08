<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class SchemaManager {
	private const VERSION_OPTION = 'bolao_da_fortuna_core_db_version';

	public static function run(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		self::migrate_legacy_tables( $wpdb->prefix );

		$charset_collate = $wpdb->get_charset_collate();
		$tables          = Schema::definitions( $charset_collate );

		foreach ( $tables as $sql ) {
			dbDelta( $sql );
		}

		update_option( self::VERSION_OPTION, BOLAO_DA_FORTUNA_CORE_VERSION );
	}

	public static function maybe_upgrade(): void {
		$current_version = (string) get_option( self::VERSION_OPTION, get_option( 'bolao_lira_core_db_version', '' ) );

		if ( version_compare( $current_version, BOLAO_DA_FORTUNA_CORE_VERSION, '<' ) ) {
			self::run();
		}
	}

	private static function migrate_legacy_tables( string $prefix ): void {
		global $wpdb;

		$legacy    = Tables::legacy( $prefix );
		$canonical = Tables::canonical( $prefix );

		foreach ( $legacy as $key => $legacy_table ) {
			$new_table = $canonical[ $key ];

			if ( ! self::table_exists( $legacy_table ) || self::table_exists( $new_table ) ) {
				continue;
			}

			$wpdb->query( "RENAME TABLE {$legacy_table} TO {$new_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared
		}
	}

	private static function table_exists( string $table_name ): bool {
		global $wpdb;

		$result = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
		);

		return $result === $table_name;
	}
}
