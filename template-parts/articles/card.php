<?php
defined('ABSPATH')||exit;
$title=khaghani_article_title();
$permalink=get_permalink();
$category=khaghani_article_category();
$category_url=$category?get_category_link($category):'';
$show_image=has_post_thumbnail()&&!post_password_required();
$excerpt=khaghani_article_excerpt(0,28);
$heading=!empty($args['related'])?'h3':'h2';
?>
<article <?php post_class('kh-article-card'); ?>>
    <div class="kh-article-card__media">
        <a class="kh-article-card__media-link" href="<?php echo esc_url($permalink); ?>" tabindex="-1" aria-hidden="true">
            <?php if($show_image): ?>
                <?php get_template_part('template-parts/articles/image',null,['priority'=>!empty($args['priority']),'related'=>!empty($args['related']),'decorative'=>true]); ?>
            <?php else: ?>
                <span class="kh-article-card__placeholder">
                    <svg aria-hidden="true" viewBox="0 0 48 48" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 6h15l8 8v28H13zM28 6v9h8M18 22h13m-13 6h13m-13 6h9"/>
                    </svg>
                </span>
            <?php endif; ?>
        </a>
        <?php if($category_url&&!is_wp_error($category_url)): ?>
            <a class="kh-article-card__category" href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category->name); ?></a>
        <?php endif; ?>
    </div>
    <div class="kh-article-card__body">
        <?php get_template_part('template-parts/articles/meta'); ?>
        <<?php echo esc_attr($heading); ?> class="kh-article-card__title"><a href="<?php echo esc_url($permalink); ?>"><bdi><?php echo esc_html($title); ?></bdi></a></<?php echo esc_attr($heading); ?>>
        <?php if($excerpt!==''): ?><p class="kh-article-card__excerpt"><?php echo esc_html($excerpt); ?></p><?php endif; ?>
        <a class="kh-article-card__more" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr(sprintf(__('ادامه مطالعه: %s','khaghani-shop'),$title)); ?>"><?php esc_html_e('ادامه مطالعه','khaghani-shop'); ?> <span aria-hidden="true">←</span></a>
    </div>
</article>
