<?php
defined('ABSPATH')||exit;
require_once get_template_directory().'/inc/license.php';
if ( ! khaghani_license_is_valid() ) {
	require_once get_template_directory() . '/inc/license-fallback.php';
	return;
}

require_once get_template_directory().'/inc/setup.php';
require_once get_template_directory().'/inc/enqueue.php';
require_once get_template_directory().'/inc/contact.php';
require_once get_template_directory().'/inc/social-networks.php';
require_once get_template_directory().'/inc/content.php';
if(is_admin())require_once get_template_directory().'/inc/content-admin.php';
require_once get_template_directory().'/inc/theme-options/admin.php';
require_once get_template_directory().'/inc/metaboxes/page-header.php';
require_once get_template_directory().'/inc/template-functions.php';
require_once get_template_directory().'/inc/articles.php';
require_once get_template_directory().'/inc/seo-fallback.php';
require_once get_template_directory().'/inc/search.php';
require_once get_template_directory().'/inc/navigation/mega-menu.php';
require_once get_template_directory().'/inc/woocommerce/bootstrap.php';
require_once get_template_directory().'/inc/about/settings.php';

function khaghani_remap_legacy_vin_menu_link($items,$args){
foreach((array)$items as $item){
if(!is_object($item)||!isset($item->url))continue;
$fragment=(string)wp_parse_url((string)$item->url,PHP_URL_FRAGMENT);
if('vin'!==$fragment)continue;
$item->url=khaghani_vehicle_archive_url();
$item->classes=(array)($item->classes??[]);
$item->classes[]='khaghani-vehicle-menu-link';
}
return $items;
}
add_filter('wp_nav_menu_objects','khaghani_remap_legacy_vin_menu_link',20,2);

