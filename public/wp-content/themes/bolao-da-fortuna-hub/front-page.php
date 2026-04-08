<?php
defined( 'ABSPATH' ) || exit;

$settings        = get_option( 'bolao_da_fortuna_settings', get_option( 'bolao_lira_settings', array() ) );
$frontend_url    = $settings['frontend_url'] ?? 'http://localhost:3000';
$healthcheck_url = trailingslashit( home_url( '/wp-json/bolao-da-fortuna/v1/health' ) );

get_header();
?>
<main class="hub-main">
	<div class="hub-shell">
		<section class="hub-hero">
			<article class="hub-card">
				<span class="hub-pill">Operacao centralizada</span>
				<h1>Bolao da Fortuna com WordPress como motor e Next.js como cockpit.</h1>
				<p>
					Este tema existe para manter o WordPress organizado, acessivel e pronto para
					administracao local e em producao, enquanto o frontend headless evolui de forma separada.
				</p>
				<div class="hub-actions">
					<a class="hub-button hub-button-primary" href="<?php echo esc_url( $frontend_url ); ?>">Abrir frontend</a>
					<a class="hub-button hub-button-secondary" href="<?php echo esc_url( $healthcheck_url ); ?>">Ver API healthcheck</a>
				</div>
			</article>

			<aside class="hub-card">
				<h2>Estado atual</h2>
				<ul class="hub-list">
					<li>Plugin customizado para o backend headless</li>
					<li>Estrutura de tabelas dedicada para pools, bets, draws e results</li>
					<li>Rotas REST iniciais para estrategia, geracao e conferencia</li>
					<li>Configuracao separada para ambientes local e producao</li>
				</ul>
			</aside>
		</section>

		<section class="hub-grid">
			<article class="hub-card">
				<h2>Backend WordPress</h2>
				<p>Responsavel por persistencia, cron jobs, integracao com a Caixa e regras criticas do bolao.</p>
			</article>
			<article class="hub-card">
				<h2>Frontend Next.js</h2>
				<p>Camada de gestao, dashboard e operacao do produto, consumindo a API customizada do WordPress.</p>
			</article>
			<article class="hub-card">
				<h2>Deploy Reproduzivel</h2>
				<p>Plugin, tema, envs e documentacao foram separados para replicar os ajustes com menor risco na Hostinger.</p>
			</article>
		</section>
	</div>
</main>
<?php
get_footer();
