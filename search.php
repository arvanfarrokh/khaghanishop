<?php
defined( 'ABSPATH' ) || exit;
get_header();
if(is_search()&&'post'===get_query_var('post_type')){
    get_template_part('template-parts/articles/archive');
    get_footer();
    return;
}
?>
<main id="primary" class="site-main" tabindex="-1">
<?php if(class_exists('WooCommerce')&&in_array('product',(array)get_query_var('post_type'),true)): ?>
<?php get_template_part('template-parts/woocommerce/product-archive'); ?>
<?php else: ?>
<div class="container">
<h1><?php printf(esc_html__('نتایج جستجو برای: %s','khaghani-shop'),esc_html(get_search_query())); ?></h1>
<?php if(have_posts()):while(have_posts()):the_post(); ?>
<article <?php post_class(); ?>><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
<?php endwhile;the_posts_pagination();else: ?><p><?php esc_html_e('نتیجه‌ای یافت نشد.','khaghani-shop'); ?></p><?php endif; ?>
</div>
<?php endif; ?>
</main>
<?php get_footer(); ?>
