<?php
defined('ABSPATH')||exit;
$single=!empty($args['single']);
$author_id=(int)get_the_author_meta('ID');
$author_name=get_the_author();
?>
<div class="kh-article-meta">
    <?php if($single&&$author_id&&$author_name): ?>
        <span><?php esc_html_e('نویسنده:','khaghani-shop'); ?> <a rel="author" href="<?php echo esc_url(get_author_posts_url($author_id)); ?>"><?php echo esc_html($author_name); ?></a></span>
    <?php endif; ?>
    <span><?php if($single)esc_html_e('انتشار:','khaghani-shop'); ?> <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time></span>
    <?php if($single&&get_post_modified_time('U',true)>get_post_time('U',true)&&get_the_modified_date()!==get_the_date()): ?>
        <span><?php esc_html_e('به‌روزرسانی:','khaghani-shop'); ?> <time datetime="<?php echo esc_attr(get_the_modified_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></span>
    <?php endif; ?>
</div>
