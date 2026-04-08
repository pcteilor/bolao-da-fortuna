<?php

namespace BolaoDaFortuna\Core;

use BolaoDaFortuna\Core\Admin\SettingsPage;
use BolaoDaFortuna\Core\Admin\DashboardWidget;
use BolaoDaFortuna\Core\Activation\Activator;
use BolaoDaFortuna\Core\Api\CorsManager;
use BolaoDaFortuna\Core\Api\RestController;
use BolaoDaFortuna\Core\Auth\AuthController;
use BolaoDaFortuna\Core\Auth\JwtService;
use BolaoDaFortuna\Core\Auth\RequestAuthenticator;
use BolaoDaFortuna\Core\Cron\CronManager;
use BolaoDaFortuna\Core\Infrastructure\Caixa\CaixaClient;
use BolaoDaFortuna\Core\Infrastructure\Database\BetRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\DrawRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\ParticipantRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\PoolRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\ResultRepository;
use BolaoDaFortuna\Core\Infrastructure\Database\SchemaManager;
use BolaoDaFortuna\Core\Infrastructure\Database\SyncLogRepository;
use BolaoDaFortuna\Core\Services\BetGeneratorService;
use BolaoDaFortuna\Core\Services\ResultCheckerService;
use BolaoDaFortuna\Core\Services\StrategyService;

defined( 'ABSPATH' ) || exit;

class Plugin {
	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		SchemaManager::maybe_upgrade();
		Activator::sync_roles();

		$draw_repository   = new DrawRepository();
		$pool_repository   = new PoolRepository();
		$participant_repository = new ParticipantRepository();
		$bet_repository    = new BetRepository();
		$result_repository = new ResultRepository();
		$sync_log_repository = new SyncLogRepository();
		$strategy_service  = new StrategyService();
		$bet_service       = new BetGeneratorService();
		$result_service    = new ResultCheckerService();
		$caixa_client      = new CaixaClient();
		$cron_manager      = new CronManager( $caixa_client, $draw_repository, $sync_log_repository );
		$jwt_service       = new JwtService();

		( new SettingsPage( $cron_manager, $sync_log_repository ) )->register();
		( new DashboardWidget( $pool_repository, $draw_repository, $sync_log_repository ) )->register();
		( new CorsManager() )->register();
		( new RequestAuthenticator( $jwt_service ) )->register();
		( new AuthController( $jwt_service ) )->register();
		$cron_manager->register();
		(
			new RestController(
				$strategy_service,
				$bet_service,
				$result_service,
				$draw_repository,
				$pool_repository,
				$participant_repository,
				$bet_repository,
				$result_repository,
				$cron_manager
			)
		)->register();
	}
}
