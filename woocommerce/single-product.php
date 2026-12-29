<?php
defined('ABSPATH')||exit;

get_header('shop');
do_action('woocommerce_before_main_content');

while(have_posts()):
the_post();
global $product;
$product=wc_get_product(get_the_ID());
if(!$product)continue;
do_action('woocommerce_before_single_product');
if(post_password_required()){
echo get_the_password_form();
continue;
}
get_template_part('template-parts/components/product-single/product-single');
do_action('woocommerce_after_single_product');
endwhile;

do_action('woocommerce_after_main_content');
get_footer('shop');
