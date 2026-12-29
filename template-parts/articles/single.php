<?php
defined('ABSPATH')||exit;
$protected=post_password_required();
$title=khaghani_article_title();
$category=khaghani_article_category();
$author_id=(int)get_the_author_meta('ID');
$author_name=get_the_author();
$author_bio=trim((string)get_the_author_meta('description'));
$author_url=$author_id?get_author_posts_url($author_id):'';
$tags_list=!$protected?get_the_tag_list('<div class="kh-article__tags"><h2 class="kh-article__section-title">'.esc_html__('برچسب‌ها','khaghani-shop').'</h2><ul class="kh-articles__pills"><li>','</li><li>','</li></ul></div>'):'';
if(!is_string($tags_list))$tags_list='';
$has_footer=!$protected&&($tags_list!==''||$author_bio!=='');
?>
<div class="kh-article">
    <?php get_template_part('template-parts/articles/breadcrumbs',null,['title'=>$title,'term'=>$category]); ?>
    <article id="post-<?php the_ID(); ?>" <?php post_class('kh-article__entry'); ?>>
        <?php get_template_part('template-parts/articles/header',null,['title'=>$title,'category'=>$category]); ?>
        <div class="kh-article__content entry-content">
            <?php
            the_content();
            wp_link_pages([
                'before'=>'<nav class="page-links" aria-label="'.esc_attr__('صفحه‌های مقاله','khaghani-shop').'">',
                'after'=>'</nav>',
            ]);
            ?>
        </div>
        <?php if($has_footer): ?>
            <footer class="kh-article__footer">
                <?php if($tags_list!=='')echo $tags_list; ?>
                <?php if($author_bio!==''): ?>
                    <aside class="kh-article__author" aria-label="<?php esc_attr_e('درباره نویسنده','khaghani-shop'); ?>">
                        <div class="kh-article__author-head">
                            <p class="kh-article__author-label"><?php esc_html_e('درباره نویسنده','khaghani-shop'); ?></p>
                            <h2>
                                <?php if($author_url): ?>
                                    <a href="<?php echo esc_url($author_url); ?>" rel="author"><?php echo esc_html($author_name); ?></a>
                                <?php else: ?>
                                    <?php echo esc_html($author_name); ?>
                                <?php endif; ?>
                            </h2>
                        </div>
                        <p class="kh-article__author-bio"><?php echo esc_html($author_bio); ?></p>
                        <?php if($author_url): ?>
                            <a class="kh-article__author-link" href="<?php echo esc_url($author_url); ?>"><?php esc_html_e('مشاهده همه مقالات این نویسنده','khaghani-shop'); ?> <span aria-hidden="true">←</span></a>
                        <?php endif; ?>
                    </aside>
                <?php endif; ?>
            </footer>
        <?php endif; ?>
    </article>
    <?php if(!$protected): ?>
        <?php
        the_post_navigation([
            'prev_text'=>'<span class="kh-article__nav-label"><span aria-hidden="true">→</span> '.esc_html__('مقاله قبلی','khaghani-shop').'</span><span class="kh-article__nav-title">%title</span>',
            'next_text'=>'<span class="kh-article__nav-label">'.esc_html__('مقاله بعدی','khaghani-shop').' <span aria-hidden="true">←</span></span><span class="kh-article__nav-title">%title</span>',
            'screen_reader_text'=>esc_html__('پیمایش بین مقالات','khaghani-shop'),
            'aria_label'=>__('پیمایش بین مقالات','khaghani-shop'),
        ]);
        get_template_part('template-parts/articles/related');
        if(comments_open()||get_comments_number()){
            comments_template('/template-parts/articles/comments.php');
        }
        ?>
    <?php endif; ?>
</div>
