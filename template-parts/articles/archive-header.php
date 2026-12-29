<?php
defined('ABSPATH')||exit;
$page_num=is_paged()?max(2,absint(get_query_var('paged'))):0;
?>
<header class="kh-articles__intro">
    <?php if(!empty($args['eyebrow'])): ?><p class="kh-articles__eyebrow"><?php echo esc_html($args['eyebrow']); ?></p><?php endif; ?>
    <h1><bdi><?php echo esc_html($args['title']); ?></bdi></h1>
    <?php if($page_num): ?><p class="kh-articles__page-badge"><?php echo esc_html(sprintf(__('صفحه %s','khaghani-shop'),number_format_i18n($page_num))); ?></p><?php endif; ?>
    <?php if(!empty($args['intro'])): ?><p class="kh-articles__description"><?php echo esc_html($args['intro']); ?></p><?php endif; ?>
    <?php if(trim((string)($args['description']??''))!==''): ?>
        <div class="kh-articles__description"><?php echo wp_kses_post($args['description']); ?></div>
    <?php endif; ?>
</header>
