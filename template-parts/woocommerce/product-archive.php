<?php
defined('ABSPATH')||exit;

$base=khaghani_get_archive_base();
$filters=khaghani_parse_archive_filters();
$current_vehicle=is_tax('product_brand')?get_queried_object_id():$filters['vehicle'];
$vehicle_path=khaghani_get_vehicle_path($current_vehicle);
$is_product_search=is_search()&&in_array('product',(array)get_query_var('post_type'),true);
$term=get_queried_object();
$title=$is_product_search?sprintf('نتایج جستجو برای «%s»',get_search_query()):woocommerce_page_title(false);

$copy=['title'=>$title,'eyebrow'=>'','intro'=>'','description'=>'','bottom'=>''];

if($term instanceof WP_Term&&in_array($term->taxonomy,['product_cat','product_brand','product_tag'],true)){
    $copy=khaghani_archive_copy('shop',$title,term_description($term),$term);
}elseif(!$is_product_search&&is_shop()){
    $copy=khaghani_archive_copy('shop',$title,khaghani_native_page_content(khaghani_copy_page_id('shop')));
}

$child_categories=[];

if($term instanceof WP_Term&&'product_cat'===$term->taxonomy){
    $child_categories=woocommerce_get_product_subcategories($term->term_id);
}elseif(function_exists('is_shop')&&is_shop()){
    $child_categories=woocommerce_get_product_subcategories(0);
}

$default_category=absint(get_option('default_product_cat'));

if($default_category&&$child_categories){
    $child_categories=array_values(array_filter($child_categories,static function($category)use($default_category){
        return (int)$category->term_id!==$default_category;
    }));
}

$category_cards=[];

if($child_categories){
    foreach($child_categories as $category){
        if(!$category instanceof WP_Term)continue;

        $category_url=get_term_link($category);

        if(is_wp_error($category_url))continue;

        $thumbnail_id=absint(get_term_meta($category->term_id,'thumbnail_id',true));

        $image_html=$thumbnail_id?wp_get_attachment_image($thumbnail_id,'woocommerce_thumbnail',false,['class'=>'kh-shop-category-card__image','loading'=>'lazy','decoding'=>'async','alt'=>$category->name]):'';

        $category_description=trim(wp_strip_all_tags(term_description($category->term_id,'product_cat')));

        $category_cards[]=[
            'term'=>$category,
            'url'=>$category_url,
            'image'=>$image_html,
            'description'=>$category_description
        ];
    }
}

$query=isset($GLOBALS['wp_query'])&&$GLOBALS['wp_query'] instanceof WP_Query?$GLOBALS['wp_query']:new WP_Query();

$per_page=max(1,(int)$query->get('posts_per_page'));
$active_count=khaghani_archive_filter_count($filters);
?>

<div class="kh-shop-page">
<div class="kh-shop-container">

<header class="kh-shop-header">

<?php if($vehicle_path): ?>
<div class="kh-shop-vehicle-current">
<span><?php echo esc_html(khaghani_copy('shared','filter_vehicle')); ?></span>
<strong><?php echo esc_html(implode(' ← ',wp_list_pluck($vehicle_path,'name'))); ?></strong>
</div>
<?php endif; ?>

</header>

<div class="kh-shop-search">

<form class="kh-shop-search-form khaghani-live-search" id="kh-archive-search-form" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">

<label class="screen-reader-text" for="khArchiveSearchInput">جست‌وجوی محصولات</label>

<input type="search" id="khArchiveSearchInput" name="s" value="<?php echo esc_attr($is_product_search?get_search_query():''); ?>" placeholder="نام قطعه، کد فنی یا برند سازنده قطعه" autocomplete="off" aria-controls="kh-archive-search-results" aria-expanded="false">

<input type="hidden" name="post_type" value="product">

<?php if($current_vehicle): ?>
<input type="hidden" name="vehicle" value="<?php echo esc_attr($current_vehicle); ?>">
<?php endif; ?>

<button type="submit">جست‌وجو</button>

<div class="kh-archive-search-results" id="kh-archive-search-results" aria-hidden="true">
<div aria-live="polite"></div>
</div>

</form>

</div>

<?php if($category_cards): ?>

<section class="kh-shop-categories" aria-labelledby="kh-shop-categories-title">

<header class="kh-shop-categories__header">

<h2 id="kh-shop-categories-title"><?php echo esc_html(khaghani_copy('shared','filter_related')?:__('دسته‌بندی‌های مرتبط','khaghani-shop')); ?></h2>

<span><?php echo esc_html(number_format_i18n(count($category_cards))); ?> دسته</span>

</header>

<div class="kh-shop-category-grid">

<?php foreach($category_cards as $card): $category=$card['term']; ?>

<article class="kh-shop-category-card">

<a class="kh-shop-category-card__media" href="<?php echo esc_url($card['url']); ?>" aria-label="<?php echo esc_attr(sprintf('مشاهده دسته‌بندی %s',$category->name)); ?>">

<?php if($card['image']): ?>

<?php echo wp_kses_post($card['image']); ?>

<?php else: ?>

<span class="kh-shop-category-card__placeholder" aria-hidden="true">

<svg viewBox="0 0 48 48" fill="none">

<path d="M7 12.5A3.5 3.5 0 0 1 10.5 9h27a3.5 3.5 0 0 1 3.5 3.5v23a3.5 3.5 0 0 1-3.5 3.5h-27A3.5 3.5 0 0 1 7 35.5v-23Z" stroke="currentColor" stroke-width="2"/>

<path d="m11 32 8-8 6 6 5-5 8 8M17 17h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>

</svg>

</span>

<?php endif; ?>

</a>

<div class="kh-shop-category-card__body">

<div class="kh-shop-category-card__heading">

<h3><a href="<?php echo esc_url($card['url']); ?>"><?php echo esc_html($category->name); ?></a></h3>

<span><?php echo esc_html(number_format_i18n((int)$category->count)); ?> محصول</span>

</div>

<?php if($card['description']): ?>

<p><?php echo esc_html($card['description']); ?></p>

<?php else: ?>

<p class="kh-shop-category-card__empty-copy"><?php echo esc_html(khaghani_copy('shared','filter_category_tip')); ?></p>

<?php endif; ?>

<a class="kh-shop-category-card__link" href="<?php echo esc_url($card['url']); ?>"><?php echo esc_html(khaghani_copy('shared','filter_category_link')?:__('مشاهده محصولات','khaghani-shop')); ?> <span aria-hidden="true">←</span></a>

</div>

</article>

<?php endforeach; ?>

</div>

</section>

<?php endif; ?>

<div class="kh-shop-catalog-layout">

<?php get_template_part('template-parts/woocommerce/archive-filter-sidebar',null,['filters'=>$filters,'base'=>$base]); ?>

<section class="kh-shop-catalog" aria-label="فهرست محصولات">

<div class="kh-shop-toolbar">

<button type="button" class="kh-shop-toolbar__filters" data-kh-open-filters aria-controls="kh-shop-filter-sidebar" aria-expanded="false">

فیلترها

<span data-kh-filter-count <?php echo $active_count?'':'hidden'; ?>><?php echo esc_html(number_format_i18n($active_count)); ?></span>

</button>

<button type="button" class="kh-shop-toolbar__vehicle" data-kh-open-vehicles aria-controls="kh-shop-filter-sidebar">تغییر خودرو</button>

<?php echo khaghani_archive_result_count_html($query,$per_page); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

<label class="kh-shop-order">

<span>مرتب‌سازی:</span>

<select name="orderby" form="kh-shop-filter-form" aria-label="مرتب‌سازی محصولات">

<?php

$orders=[
    'menu_order'=>'پیش‌فرض',
    'date'=>'جدیدترین',
    'popularity'=>'پرفروش‌ترین',
    'rating'=>'محبوب‌ترین',
    'price'=>'ارزان‌ترین',
    'price-desc'=>'گران‌ترین'
];

foreach($orders as $value=>$label):

?>

<option value="<?php echo esc_attr($value); ?>" <?php selected($filters['orderby'],$value); ?>><?php echo esc_html($label); ?></option>

<?php endforeach; ?>

</select>

</label>

</div>

<div id="kh-archive-active-filters">

<?php echo khaghani_archive_filter_chips_html($filters); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

</div>

<div class="kh-shop-products-region" id="kh-archive-products-region" aria-busy="false">

<div class="kh-shop-loading" aria-hidden="true">

<span></span>

<?php echo esc_html(khaghani_copy('shared','filter_loading')); ?>

</div>

<div class="kh-shop-products" id="kh-archive-products">

<?php if($query->have_posts()): ?>

<?php foreach($query->posts as $post): ?>

<?php

$product=wc_get_product($post);

khaghani_render_product_card($product,'archive');

?>

<?php endforeach; ?>

<?php else: ?>

<?php echo khaghani_catalog_empty_html(); ?>

<?php endif; ?>

</div>

<div id="kh-archive-pagination">

<?php echo khaghani_archive_pagination_html($query,$base['url'],$filters); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

</div>

</div>

</section>

</div>

<?php
/*
 * محتوای متنی آرشیو پس از بخش محصولات و فیلترها نمایش داده می‌شود.
 */
?>

<section class="kh-shop-header kh-shop-header--bottom">

<div class="kh-shop-header__copy">

<?php if($copy['eyebrow']!==''): ?>

<p class="kh-shop-eyebrow"><?php echo esc_html($copy['eyebrow']); ?></p>

<?php endif; ?>

<h1><?php echo esc_html($copy['title']); ?></h1>

<?php if($copy['intro']!==''): ?>

<p class="kh-shop-description"><?php echo esc_html($copy['intro']); ?></p>

<?php endif; ?>

<?php if($copy['description']!==''): ?>

<div class="kh-shop-description"><?php echo wp_kses_post($copy['description']); ?></div>

<?php endif; ?>

</div>

</section>

<?php if($copy['bottom']!==''): ?>

<div class="kh-shop-description kh-shop-description--bottom">

<?php echo khaghani_editorial_html($copy['bottom']); ?>

</div>

<?php endif; ?>

<button type="button" class="kh-shop-filter-floating" data-kh-open-filters aria-controls="kh-shop-filter-sidebar" aria-expanded="false" aria-label="جستجو و فیلتر">

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">

<path d="M4 5h16M7 12h10m-7 7h4"/>

<circle cx="18" cy="18" r="4"/>

<path d="m21 21-1.8-1.8"/>

</svg>

<span>جستجو و فیلتر</span>

<span class="kh-shop-filter-floating__count" data-kh-filter-count <?php echo $active_count?'':'hidden'; ?>>

<?php echo esc_html(number_format_i18n($active_count)); ?>

</span>

</button>

</div>
</div>