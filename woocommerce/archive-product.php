<?php
defined('ABSPATH')||exit;
get_header('shop');
do_action('woocommerce_before_main_content');
get_template_part('template-parts/woocommerce/product-archive');
do_action('woocommerce_after_main_content');
get_footer('shop');
