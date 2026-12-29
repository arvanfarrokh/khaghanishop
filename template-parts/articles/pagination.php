<?php
defined('ABSPATH')||exit;
the_posts_pagination([
    'mid_size'=>1,
    'prev_text'=>esc_html__('قبلی','khaghani-shop'),
    'next_text'=>esc_html__('بعدی','khaghani-shop'),
    'screen_reader_text'=>esc_html__('صفحه‌بندی مقالات','khaghani-shop'),
    'aria_label'=>__('صفحه‌بندی مقالات','khaghani-shop')
]);
