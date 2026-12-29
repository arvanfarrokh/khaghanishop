<?php defined('ABSPATH')||exit; ?>
<form class="kh-articles__search" role="search" aria-label="<?php esc_attr_e('جستجوی مقالات','khaghani-shop'); ?>" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <input type="search" name="s" required value="<?php echo esc_attr(is_search()?get_search_query(false):''); ?>" placeholder="<?php esc_attr_e('جستجو در مقالات…','khaghani-shop'); ?>" aria-label="<?php esc_attr_e('عبارت جستجوی مقالات','khaghani-shop'); ?>">
    <input type="hidden" name="post_type" value="post">
    <?php foreach($args['fields']??[] as $name=>$value): ?>
        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
    <?php endforeach; ?>
    <button type="submit">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span><?php esc_html_e('جستجو','khaghani-shop'); ?></span>
    </button>
</form>
