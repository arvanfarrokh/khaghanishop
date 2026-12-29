<?php
defined('ABSPATH')||exit;
function khaghani_setup(){
load_theme_textdomain('khaghani-shop',get_template_directory().'/languages');
add_theme_support('title-tag');
add_theme_support('post-thumbnails');
add_post_type_support('page','excerpt');
add_theme_support('automatic-feed-links');
add_theme_support('custom-logo',['height'=>80,'width'=>240,'flex-height'=>true,'flex-width'=>true]);
add_theme_support('html5',['search-form','comment-form','comment-list','gallery','caption','style','script']);
add_theme_support('woocommerce');
add_theme_support('wc-product-gallery-zoom');
add_theme_support('wc-product-gallery-lightbox');
add_theme_support('wc-product-gallery-slider');
register_nav_menus([
'primary'=>__('منوی اصلی هدر','khaghani-shop'),
'footer'=>__('منوی فوتر','khaghani-shop')
]);
}
add_action('after_setup_theme','khaghani_setup');
function khaghani_disable_woocommerce_sidebar(){remove_all_actions('woocommerce_sidebar');}
add_action('wp','khaghani_disable_woocommerce_sidebar',0);
