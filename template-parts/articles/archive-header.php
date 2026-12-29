<?php defined('ABSPATH')||exit; ?>
<header class="kh-articles__intro">
    <?php if(!empty($args['eyebrow'])): ?><p class="kh-articles__eyebrow"><?php echo esc_html($args['eyebrow']); ?></p><?php endif; ?>
    <h1><?php echo esc_html($args['title']); ?></h1>
    <?php if(!empty($args['intro'])): ?><p class="kh-articles__description"><?php echo esc_html($args['intro']); ?></p><?php endif; ?>
    <?php if(trim((string)$args['description'])!==''): ?>
        <div class="kh-articles__description"><?php echo wp_kses_post($args['description']); ?></div>
    <?php endif; ?>
</header>
