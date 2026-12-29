<?php
defined('ABSPATH')||exit;
if(post_password_required())return;
?>
<section id="comments" class="kh-article__comments" aria-labelledby="kh-comments-title">
    <h2 id="kh-comments-title"><?php esc_html_e('دیدگاه‌ها','khaghani-shop'); ?></h2>
    <?php if(have_comments()): ?>
        <ol class="comment-list"><?php wp_list_comments(['style'=>'ol','short_ping'=>true,'avatar_size'=>0]); ?></ol>
        <?php the_comments_pagination(); ?>
    <?php endif; ?>
    <?php comment_form(); ?>
</section>
