<?php

namespace BolaoDaFortuna\Core;

defined( 'ABSPATH' ) || exit;

class Autoloader {
	private string $base_path;

	public function __construct( string $base_path ) {
		$this->base_path = rtrim( $base_path, '/\\' ) . DIRECTORY_SEPARATOR;
	}

	public function register(): void {
		spl_autoload_register( array( $this, 'autoload' ) );
	}

	private function autoload( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';

		if ( strpos( $class_name, $prefix ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class_name, strlen( $prefix ) );
		$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
		$file_path      = $this->base_path . $relative_path;

		if ( file_exists( $file_path ) ) {
			require_once $file_path;
		}
	}
}
