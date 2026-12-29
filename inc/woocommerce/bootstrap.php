<?php
defined('ABSPATH')||exit;

require_once __DIR__.'/vehicles.php';
require_once __DIR__.'/brand-taxonomy.php';
require_once __DIR__.'/brand-widget.php';
require_once __DIR__.'/storefront.php';
require_once __DIR__.'/product-archive.php';
require_once __DIR__.'/mini-cart.php';
require_once __DIR__.'/variation-swatches.php';
require_once __DIR__.'/notices.php';
require_once __DIR__.'/checkout.php';
require_once __DIR__.'/account.php';

function khaghani_woocommerce_breadcrumb(){
    $breadcrumb=function_exists('rank_math_get_breadcrumbs')?rank_math_get_breadcrumbs():'';
    if($breadcrumb!==''){
        echo '<div class="kh-shop-breadcrumb">'.wp_kses_post($breadcrumb).'</div>';
        return;
    }
    woocommerce_breadcrumb();
}

add_action('wp',static function(){
    if(false===has_action('woocommerce_before_main_content','woocommerce_breadcrumb'))return;
    remove_action('woocommerce_before_main_content','woocommerce_breadcrumb',20);
    add_action('woocommerce_before_main_content','khaghani_woocommerce_breadcrumb',20);
});
