<?php
defined('ABSPATH')||exit;
$search=!empty($args['search']);
?>
<section class="kh-articles__empty">
    <h2><?php echo esc_html($search?__('مقاله‌ای پیدا نشد','khaghani-shop'):__('مقاله‌ای برای نمایش وجود ندارد','khaghani-shop')); ?></h2>
    <?php if($search)khaghani_copy_line('shared','article_search_tip'); ?>
    <?php if(!is_home()): ?><a href="<?php echo esc_url(khaghani_articles_url()); ?>"><?php esc_html_e('مشاهده همه مقالات','khaghani-shop'); ?></a><?php endif; ?>
</section>
