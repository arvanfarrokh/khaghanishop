<?php
defined('ABSPATH')||exit;
$protected=post_password_required();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('kh-article'); ?>>
    <?php get_template_part('template-parts/articles/header'); ?>
    <div class="kh-article__content entry-content">
        <?php
        the_content();
        wp_link_pages([
            'before'=>'<nav class="page-links" aria-label="'.esc_attr__('صفحه‌های مقاله','khaghani-shop').'">',
            'after'=>'</nav>'
        ]);
        ?>
    </div>
    <?php if(!$protected): ?>
        <?php the_tags('<div class="kh-article__tags"><h2>'.esc_html__('برچسب‌ها','khaghani-shop').'</h2><ul class="kh-articles__pills"><li>','</li><li>','</li></ul></div>'); ?>
        <?php if($author_bio=trim(get_the_author_meta('description'))): ?>
            <aside class="kh-article__author" aria-label="<?php esc_attr_e('درباره نویسنده','khaghani-shop'); ?>">
                <h2><?php echo esc_html(get_the_author()); ?></h2>
                <p><?php echo esc_html($author_bio); ?></p>
            </aside>
        <?php endif; ?>
        <?php
        the_post_navigation([
            'prev_text'=>'<span>'.esc_html__('مقاله قبلی','khaghani-shop').'</span> %title',
            'next_text'=>'<span>'.esc_html__('مقاله بعدی','khaghani-shop').'</span> %title',
            'screen_reader_text'=>esc_html__('پیمایش بین مقالات','khaghani-shop'),
            'aria_label'=>__('پیمایش بین مقالات','khaghani-shop')
        ]);
        get_template_part('template-parts/articles/related');
        if(comments_open()||get_comments_number())comments_template('/template-parts/articles/comments.php');
        ?>
    <?php endif; ?>
</article>
