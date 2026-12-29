<?php

defined( 'ABSPATH' ) || exit;

$elementskey_is_block_theme = wp_is_block_theme();
if ( $elementskey_is_block_theme ) {
	ob_start();
	block_header_area();
	$elementskey_header = elementskey_strip_embeds( ob_get_clean() );

	ob_start();
	block_footer_area();
	$elementskey_footer = elementskey_strip_embeds( ob_get_clean() );
}

ob_start();
do_action( $elementskey_content_action );
$elementskey_results = elementskey_strip_embeds( ob_get_clean() );

if ( $elementskey_is_block_theme ) :
	?>
	<!doctype html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="wp-site-blocks">
		<header class="site-header"><?php echo wp_kses( $elementskey_header, elementskey_get_allowed_html() ); ?></header>
	<?php
else :
	get_header( $elementskey_chrome ?? null );
endif;
?>
	<main class="<?php echo esc_attr( $elementskey_content_class ); ?>"><?php echo wp_kses( $elementskey_results, elementskey_get_allowed_html() ); ?></main>
<?php
if ( $elementskey_is_block_theme ) :
	?>
		<footer class="site-footer"><?php echo wp_kses( $elementskey_footer, elementskey_get_allowed_html() ); ?></footer>
	</div>
	<?php wp_footer(); ?>
	</body>
	</html>
	<?php
else :
	get_footer( $elementskey_chrome ?? null );
endif;
