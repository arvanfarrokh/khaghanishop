<?php

defined( 'ABSPATH' ) || exit;

function khaghani_fallback_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'woocommerce' );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar' );
}
add_action( 'after_setup_theme', 'khaghani_fallback_setup' );

function khaghani_fallback_template( $template ) {
	$parent = trailingslashit( wp_normalize_path( get_template_directory() ) );
	$child  = trailingslashit( wp_normalize_path( get_stylesheet_directory() ) );
	$path   = wp_normalize_path( $template );
	if ( 0 !== strpos( $path, $parent ) && 0 !== strpos( $path, $child ) ) {
		return $template;
	}
	if ( function_exists( 'WC' ) && function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$file = is_singular( 'product' ) ? 'single-product.php' : 'archive-product.php';
		$core = WC()->plugin_path() . '/templates/' . $file;
		if ( is_readable( $core ) ) {
			return $core;
		}
	}
	return __DIR__ . '/license-fallback-page.php';
}
add_filter( 'template_include', 'khaghani_fallback_template', PHP_INT_MAX );

function khaghani_fallback_wc_path() {
	return 'khaghani-native-templates/';
}
add_filter( 'woocommerce_template_path', 'khaghani_fallback_wc_path' );

function khaghani_fallback_wc_component( $template, $name, $args, $path, $default ) {
	$theme = trailingslashit( wp_normalize_path( get_template_directory() ) );
	$child = trailingslashit( wp_normalize_path( get_stylesheet_directory() ) );
	$file  = wp_normalize_path( $template );
	if ( 0 !== strpos( $file, $theme ) && 0 !== strpos( $file, $child ) ) {
		return $template;
	}
	$core = trailingslashit( $default ? $default : WC()->plugin_path() . '/templates' ) . $name;
	return is_readable( $core ) ? $core : $template;
}
add_filter( 'wc_get_template', 'khaghani_fallback_wc_component', PHP_INT_MAX, 5 );

add_shortcode( 'khaghani_brand_widget', '__return_empty_string' );
add_shortcode( 'khaghani_brand_cards', '__return_empty_string' );
