<?php
defined('ABSPATH')||exit;
$single=!empty($args['single']);
$author_id=(int)get_the_author_meta('ID');
$author_name=get_the_author();
$reading_time=khaghani_article_reading_time();
$show_modified=$single&&get_post_modified_time('U',true)>get_post_time('U',true)&&get_the_modified_date()!==get_the_date();
?>
<div class="kh-article-meta<?php echo $single?' kh-article-meta--single':''; ?>">
    <?php if($single&&$author_id&&$author_name): ?>
        <span class="kh-article-meta__item">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
            <span><?php esc_html_e('نویسنده:','khaghani-shop'); ?> <a rel="author" href="<?php echo esc_url(get_author_posts_url($author_id)); ?>"><?php echo esc_html($author_name); ?></a></span>
        </span>
    <?php endif; ?>
    <span class="kh-article-meta__item">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
        <span><?php if($single)echo esc_html__('انتشار:','khaghani-shop').' '; ?><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time></span>
    </span>
    <?php if($show_modified): ?>
        <span class="kh-article-meta__item">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
            <span><?php esc_html_e('به‌روزرسانی:','khaghani-shop'); ?> <time datetime="<?php echo esc_attr(get_the_modified_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></span>
        </span>
    <?php endif; ?>
    <?php if($reading_time>0): ?>
        <span class="kh-article-meta__item">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            <span><?php echo esc_html(sprintf(__('%s دقیقه مطالعه','khaghani-shop'),number_format_i18n($reading_time))); ?></span>
        </span>
    <?php endif; ?>
</div>
