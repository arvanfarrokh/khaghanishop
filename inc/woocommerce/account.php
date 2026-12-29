<?php
defined('ABSPATH')||exit;

function khaghani_enqueue_account_assets(){
    if(!function_exists('is_account_page')||!is_account_page())return;

    $dir=get_template_directory();
    $uri=get_template_directory_uri();
    $css='/assets/css/woocommerce-account.css';
    $js='/assets/js/woocommerce-account.js';

    wp_enqueue_style('khaghani-woocommerce-account',$uri.$css,['khaghani-woocommerce-notices'],filemtime($dir.$css));
    wp_enqueue_script('khaghani-woocommerce-account',$uri.$js,[],filemtime($dir.$js),true);
}
add_action('wp_enqueue_scripts','khaghani_enqueue_account_assets',20);

function khaghani_account_icon($name){
    $paths=[
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'orders'=>'<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18m-5 4a4 4 0 0 1-8 0"/>',
        'edit-address'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'edit-account'=>'<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'downloads'=>'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4m4-5 5 5 5-5m-5 5V3"/>',
        'payment-methods'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h3"/>',
        'customer-logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 4 5 5-5 5m5-5H9"/>',
        'menu'=>'<path d="M3 6h18M3 12h18M3 18h18"/>',
    ];
    $path=$paths[$name]??'<circle cx="12" cy="12" r="9"/><path d="M8 12h8m-4-4v8"/>';

    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$path.'</svg>';
}

function khaghani_account_order_tone($status) {
    switch($status){
        case 'completed':
            return 'success';
        case 'processing':
            return 'info';
        case 'pending':
        case 'on-hold':
            return 'warning';
        case 'cancelled':
        case 'refunded':
        case 'failed':
            return 'danger';
        default:
            return 'neutral';
    }
}
