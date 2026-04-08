<?php
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="hub-main">
	<div class="hub-shell">
		<article class="hub-card">
			<h1><?php bloginfo( 'name' ); ?></h1>
			<p><?php bloginfo( 'description' ); ?></p>
		</article>
	</div>
</main>
<?php
get_footer();
