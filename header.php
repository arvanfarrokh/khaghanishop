<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php $skip_target=!is_404()&&((function_exists('is_woocommerce')&&is_woocommerce())||(is_search()&&in_array('product',(array)get_query_var('post_type'),true)))?'main':'primary'; ?>
<a class="kh-skip-link" href="#<?php echo esc_attr($skip_target); ?>"><?php esc_html_e('رفتن به محتوای اصلی','khaghani-shop'); ?></a>
<?php wp_body_open(); ?>
<?php if ( khaghani_license_is_valid() ) : ?>
	<div class="kh-header-notice-stack">
		<?php get_template_part('template-parts/header/'.khaghani_get_current_header()); ?>
		<?php khaghani_render_global_woocommerce_notices(); ?>
	</div>
<?php else : ?>
	<header><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></header>
	<?php wp_nav_menu( array( 'fallback_cb' => 'wp_page_menu' ) ); ?>
<?php endif; ?>
