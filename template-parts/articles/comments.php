<?php
defined('ABSPATH')||exit;
if(post_password_required())return;
$comments_count=(int)get_comments_number();
?>
<section id="comments" class="kh-article__comments" aria-labelledby="kh-comments-title">
    <h2 id="kh-comments-title" class="kh-article__section-title">
        <?php esc_html_e('دیدگاه‌ها','khaghani-shop'); ?>
        <?php if($comments_count>0): ?>
            <span class="kh-article__comments-count">(<?php echo esc_html(number_format_i18n($comments_count)); ?>)</span>
        <?php endif; ?>
    </h2>
    <?php if(have_comments()): ?>
        <ol class="comment-list"><?php wp_list_comments(['style'=>'ol','short_ping'=>true,'avatar_size'=>0]); ?></ol>
        <?php the_comments_pagination([
            'prev_text'=>'<span aria-hidden="true">→</span> '.esc_html__('دیدگاه‌های قبلی','khaghani-shop'),
            'next_text'=>esc_html__('دیدگاه‌های بعدی','khaghani-shop').' <span aria-hidden="true">←</span>',
        ]); ?>
    <?php endif; ?>
    <?php if(!comments_open()&&$comments_count>0): ?>
        <p class="no-comments"><?php esc_html_e('ثبت دیدگاه جدید برای این مقاله بسته شده است.','khaghani-shop'); ?></p>
    <?php endif; ?>
    <?php comment_form(); ?>
</section>
