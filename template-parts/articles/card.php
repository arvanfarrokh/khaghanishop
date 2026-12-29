<?php
defined('ABSPATH')||exit;
$title=khaghani_article_title();
$category=khaghani_article_category();
$category_url=$category?get_category_link($category):'';
$show_image=has_post_thumbnail()&&!post_password_required();
$excerpt=post_password_required()?'':wp_trim_words(wp_strip_all_tags(get_the_excerpt(),true),26,'…');
$heading=!empty($args['related'])?'h3':'h2';
?>
<article <?php post_class('kh-article-card'); ?>>
    <div class="kh-article-card__media">
        <?php if($show_image): ?>
            <?php get_template_part('template-parts/articles/image',null,['priority'=>!empty($args['priority']),'related'=>!empty($args['related'])]); ?>
        <?php else: ?>
            <svg aria-hidden="true" viewBox="0 0 48 48" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M13 6h15l8 8v28H13zM28 6v9h8M18 22h13m-13 6h13m-13 6h9"/>
            </svg>
        <?php endif; ?>
        <?php if($category_url&&!is_wp_error($category_url)): ?>
            <a class="kh-article-card__category" href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category->name); ?></a>
        <?php endif; ?>
    </div>
    <div class="kh-article-card__body">
        <?php get_template_part('template-parts/articles/meta'); ?>
        <<?php echo esc_attr($heading); ?>><a href="<?php the_permalink(); ?>"><bdi><?php echo esc_html($title); ?></bdi></a></<?php echo esc_attr($heading); ?>>
        <?php if($excerpt!==''): ?><p><?php echo esc_html($excerpt); ?></p><?php endif; ?>
        <a class="kh-article-card__more" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(sprintf(__('ادامه مطالعه: %s','khaghani-shop'),$title)); ?>"><?php esc_html_e('ادامه مطالعه','khaghani-shop'); ?> <span aria-hidden="true">←</span></a>
    </div>
</article>
