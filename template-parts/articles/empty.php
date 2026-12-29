<?php
defined('ABSPATH')||exit;
$search=!empty($args['search']);
?>
<section class="kh-articles__empty" role="status">
    <span class="kh-articles__empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    </span>
    <h2><?php echo esc_html($search?__('مقاله‌ای پیدا نشد','khaghani-shop'):__('مقاله‌ای برای نمایش وجود ندارد','khaghani-shop')); ?></h2>
    <?php if($search): ?>
        <?php khaghani_copy_line('shared','article_search_tip'); ?>
    <?php else: ?>
        <p><?php esc_html_e('به‌زودی مقالات جدید در این بخش منتشر می‌شوند.','khaghani-shop'); ?></p>
    <?php endif; ?>
    <?php if(!is_home()): ?>
        <a class="kh-articles__empty-cta" href="<?php echo esc_url(khaghani_articles_url()); ?>"><?php esc_html_e('مشاهده همه مقالات','khaghani-shop'); ?></a>
    <?php endif; ?>
</section>
