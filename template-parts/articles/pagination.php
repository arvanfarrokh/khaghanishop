<?php
defined('ABSPATH')||exit;
the_posts_pagination([
    'mid_size'=>1,
    'end_size'=>1,
    'prev_text'=>'<span aria-hidden="true">→</span> '.esc_html__('قبلی','khaghani-shop'),
    'next_text'=>esc_html__('بعدی','khaghani-shop').' <span aria-hidden="true">←</span>',
    'screen_reader_text'=>esc_html__('صفحه‌بندی مقالات','khaghani-shop'),
    'aria_label'=>__('صفحه‌بندی مقالات','khaghani-shop'),
]);
