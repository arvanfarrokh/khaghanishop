<?php
defined('ABSPATH')||exit;

/** Render any remaining WooCommerce notices on every front-end page. */
function khaghani_render_global_woocommerce_notices(){
if(is_admin()||!function_exists('wc_notice_count')||!function_exists('wc_print_notices'))return;
if(!wc_notice_count())return;
echo '<div class="kh-woocommerce-notice-region" aria-live="polite" aria-atomic="false">';
wc_print_notices();
echo '</div>';
}
