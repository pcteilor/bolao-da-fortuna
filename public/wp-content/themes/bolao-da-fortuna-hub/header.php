<?php
defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="hub-header">
	<div class="hub-shell">
		<div class="hub-brand">
			<div>
				<strong><?php bloginfo( 'name' ); ?></strong>
				<span>WordPress base do projeto Bolao da Fortuna</span>
			</div>
			<span class="hub-pill">Headless Ready</span>
		</div>
	</div>
</header>
