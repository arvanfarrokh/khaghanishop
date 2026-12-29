<?php
defined('ABSPATH')||exit;
$title=!empty($args['title'])?(string)$args['title']:khaghani_article_title();
$category=isset($args['category'])&&$args['category'] instanceof WP_Term?$args['category']:khaghani_article_category();
$category_url=$category?get_category_link($category):'';
$unlocked=!post_password_required();
$lead_excerpt=$unlocked&&has_excerpt()?trim(wp_strip_all_tags(get_the_excerpt(),true)):'';
?>
<header class="kh-article__header">
    <?php if($category_url&&!is_wp_error($category_url)): ?>
        <a class="kh-article__category" href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category->name); ?></a>
    <?php endif; ?>
    <h1><bdi><?php echo esc_html($title); ?></bdi></h1>
    <?php get_template_part('template-parts/articles/meta',null,['single'=>true]); ?>
    <?php if($lead_excerpt!==''): ?>
        <p class="kh-article__excerpt"><?php echo esc_html($lead_excerpt); ?></p>
    <?php endif; ?>
    <?php if($unlocked&&has_post_thumbnail()): ?>
        <figure class="kh-article__featured">
            <?php get_template_part('template-parts/articles/image',null,['featured'=>true,'priority'=>true]); ?>
            <?php if($caption=get_the_post_thumbnail_caption()): ?><figcaption><?php echo wp_kses_post($caption); ?></figcaption><?php endif; ?>
        </figure>
    <?php endif; ?>
</header>
