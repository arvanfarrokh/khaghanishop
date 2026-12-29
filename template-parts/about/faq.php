<?php defined( 'ABSPATH' ) || exit; ?>
<?php $o=khaghani_about_get_options()['faq']; ?>
<section class="kh-about-section kh-about-soft">
<div class="kh-about-container kh-about-faq">
<div class="kh-about-heading"><?php if($o['title']!==''): ?><h2 class="kh-about-title"><?php echo esc_html($o['title']); ?></h2><?php endif; ?></div>
<?php if(!empty($o['items'])): ?><div class="kh-about-faq-list">
<?php foreach($o['items'] as $item): ?>
<details class="kh-about-faq-item">
<summary><?php echo esc_html($item['question']??''); ?></summary>
<div class="kh-about-faq-answer"><?php echo wp_kses_post(wpautop($item['answer']??'')); ?></div>
</details>
<?php endforeach; ?>
</div><?php endif; ?>
</div>
</section>
