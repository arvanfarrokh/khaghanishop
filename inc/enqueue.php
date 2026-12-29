<?php
defined('ABSPATH')||exit;

function khaghani_enqueue(){
$uri=get_template_directory_uri();
$dir=get_template_directory();
$is_storefront_home=is_front_page()&&!khaghani_is_article_index_request();

$styles=[
'khaghani-reset'=>'/assets/css/reset.css',
'khaghani-variables'=>'/assets/css/variables.css',
'khaghani-base'=>'/assets/css/base.css',
'khaghani-main'=>'/assets/css/main.css',
'khaghani-header-1'=>'/template-parts/components/header-1/header-1.css',
'khaghani-theme'=>'/style.css',
'khaghani-header-navigation'=>'/assets/css/header-navigation.css',
'khaghani-storefront'=>'/assets/css/woocommerce-storefront.css',
'khaghani-woocommerce-notices'=>'/assets/css/woocommerce-notices.css',
];

$deps=[];
foreach($styles as $handle=>$file){
wp_enqueue_style($handle,$uri.$file,$deps,file_exists($dir.$file)?filemtime($dir.$file):wp_get_theme()->get('Version'));
$deps=[$handle];
}

wp_register_style('khaghani-brand-catalog',$uri.'/assets/css/brand-catalog.css',['khaghani-main'],filemtime($dir.'/assets/css/brand-catalog.css'));
if($is_storefront_home){
wp_enqueue_style('khaghani-brand-catalog');
wp_enqueue_style('khaghani-hero',$uri.'/template-parts/components/hero/hero.css',['khaghani-header-navigation'],filemtime($dir.'/template-parts/components/hero/hero.css'));
wp_enqueue_style('khaghani-search',$uri.'/template-parts/components/search/search.css',['khaghani-hero'],filemtime($dir.'/template-parts/components/search/search.css'));
$home_css='/assets/css/home.css';
wp_enqueue_style('khaghani-home',$uri.$home_css,['khaghani-storefront','khaghani-search','khaghani-brand-catalog'],filemtime($dir.$home_css));
}

if(khaghani_is_article_blog_view()){
    $article_css='/assets/css/articles.css';
    wp_enqueue_style('khaghani-articles',$uri.$article_css,['khaghani-theme'],file_exists($dir.$article_css)?filemtime($dir.$article_css):wp_get_theme()->get('Version'));
}

if(is_singular('post')&&comments_open()&&get_option('thread_comments')){
    wp_enqueue_script('comment-reply');
}

wp_enqueue_script('khaghani-main',$uri.'/assets/js/main.js',[],filemtime($dir.'/assets/js/main.js'),true);
wp_enqueue_script('khaghani-header-1',$uri.'/template-parts/components/header-1/header-1.js',[],filemtime($dir.'/template-parts/components/header-1/header-1.js'),true);
wp_localize_script('khaghani-header-1','KhaghaniHeaderText',[
    'chosen'=>khaghani_copy('shared','nav_location_chosen')?:__('نشانی انتخاب‌شده','khaghani-shop'),
    'choose'=>khaghani_copy('shared','nav_location_choose')?:__('انتخاب این نشانی','khaghani-shop'),
]);
wp_enqueue_script('khaghani-search',$uri.'/assets/js/search.js',[],filemtime($dir.'/assets/js/search.js'),true);
wp_localize_script('khaghani-search','KhaghaniSearch',[
    'url'=>rest_url('khaghani/v1/product-search'),
    'error'=>khaghani_copy('shared','search_error'),
    'empty'=>khaghani_copy('shared','search_empty'),
    'loading'=>khaghani_copy('shared','search_loading'),
    'sku'=>khaghani_copy('shared','search_sku'),
]);

if(function_exists('is_product')&&is_product()){
$product_component='/template-parts/components/product-single';
wp_enqueue_style('khaghani-product-single',$uri.$product_component.'/product-single.css',['khaghani-storefront'],filemtime($dir.$product_component.'/product-single.css'));
wp_enqueue_script('khaghani-product-single',$uri.$product_component.'/product-single.js',['jquery'],filemtime($dir.$product_component.'/product-single.js'),true);
}

if(is_page_template('templates/page-about.php')){
$about_css='/assets/css/about.css';
wp_enqueue_style('khaghani-about',$uri.$about_css,['khaghani-theme'],file_exists($dir.$about_css)?filemtime($dir.$about_css):wp_get_theme()->get('Version'));
}

if(is_page_template('templates/page-contact.php')){
$contact_css='/assets/css/contact.css';
wp_enqueue_style('khaghani-contact',$uri.$contact_css,['khaghani-theme'],file_exists($dir.$contact_css)?filemtime($dir.$contact_css):wp_get_theme()->get('Version'));
}

if(function_exists('is_cart')&&is_cart()){
$cart_css='/assets/css/woocommerce-cart.css';
wp_enqueue_style('khaghani-woocommerce-cart',$uri.$cart_css,['khaghani-woocommerce-notices'],file_exists($dir.$cart_css)?filemtime($dir.$cart_css):wp_get_theme()->get('Version'));
}

}

add_action('wp_enqueue_scripts','khaghani_enqueue');
