<?php

namespace BolaoDaFortuna\Core\Infrastructure\Database;

defined( 'ABSPATH' ) || exit;

class Tables {
	public static function all(): array {
		global $wpdb;

		$canonical = self::canonical( $wpdb->prefix );
		$legacy    = self::legacy( $wpdb->prefix );

		foreach ( $canonical as $key => $table_name ) {
			if ( self::table_exists( $table_name ) ) {
				continue;
			}

			if ( self::table_exists( $legacy[ $key ] ) ) {
				$canonical[ $key ] = $legacy[ $key ];
			}
		}

		return $canonical;
	}

	public static function canonical( string $prefix ): array {
		return array(
			'pools'        => $prefix . 'bolao_da_fortuna_pools',
			'participants' => $prefix . 'bolao_da_fortuna_participants',
			'bets'         => $prefix . 'bolao_da_fortuna_bets',
			'draws'        => $prefix . 'bolao_da_fortuna_draws',
			'results'      => $prefix . 'bolao_da_fortuna_results',
			'sync_logs'    => $prefix . 'bolao_da_fortuna_sync_logs',
		);
	}

	public static function legacy( string $prefix ): array {
		return array(
			'pools'        => $prefix . 'bolao_lira_pools',
			'participants' => $prefix . 'bolao_lira_participants',
			'bets'         => $prefix . 'bolao_lira_bets',
			'draws'        => $prefix . 'bolao_lira_draws',
			'results'      => $prefix . 'bolao_lira_results',
			'sync_logs'    => $prefix . 'bolao_lira_sync_logs',
		);
	}

	private static function table_exists( string $table_name ): bool {
		global $wpdb;

		$result = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
		);

		return $result === $table_name;
	}
}
