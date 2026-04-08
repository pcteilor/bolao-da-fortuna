<?php
/**
 * Plugin Name: Bolao da Fortuna Core
 * Plugin URI: https://bolao-da-fortuna.local
 * Description: Backend headless para gestao de boloes da Mega-Sena.
 * Version: 0.1.2
 * Author: Eezee Web
 * Text Domain: bolao-da-fortuna-core
 */

defined( 'ABSPATH' ) || exit;

define( 'BOLAO_DA_FORTUNA_CORE_VERSION', '0.1.2' );
define( 'BOLAO_DA_FORTUNA_CORE_FILE', __FILE__ );
define( 'BOLAO_DA_FORTUNA_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'BOLAO_DA_FORTUNA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once BOLAO_DA_FORTUNA_CORE_PATH . 'src/Autoloader.php';

$fortune_autoloader = new \BolaoDaFortuna\Core\Autoloader( BOLAO_DA_FORTUNA_CORE_PATH . 'src' );
$fortune_autoloader->register();

register_activation_hook(
	BOLAO_DA_FORTUNA_CORE_FILE,
	array( \BolaoDaFortuna\Core\Activation\Activator::class, 'activate' )
);

register_deactivation_hook(
	BOLAO_DA_FORTUNA_CORE_FILE,
	array( \BolaoDaFortuna\Core\Activation\Activator::class, 'deactivate' )
);

add_action(
	'plugins_loaded',
	static function (): void {
		\BolaoDaFortuna\Core\Plugin::boot();
	}
);
