<?php defined( 'ABSPATH' ) || exit; ?>
<?php $o=khaghani_about_get_options()['advantages']; ?>
<section class="kh-about-section">
<div class="kh-about-container">
<div class="kh-about-heading"><?php if($o['title']!==''): ?><h2 class="kh-about-title"><?php echo esc_html($o['title']); ?></h2><?php endif; ?><?php if($o['description']!==''): ?><div><?php echo khaghani_editorial_html($o['description']); ?></div><?php endif; ?></div>
<?php if(!empty($o['items'])): ?><div class="kh-about-grid kh-about-grid-3">
<?php foreach($o['items'] as $item): ?>
<article class="kh-about-card kh-about-advantage">
<?php if(!empty($item['icon'])): ?><span class="kh-about-card-icon" aria-hidden="true"><?php echo esc_html($item['icon']); ?></span><?php endif; ?>
<?php if(!empty($item['title'])): ?><h3><?php echo esc_html($item['title']??''); ?></h3><?php endif; ?><p><?php echo esc_html($item['description']??''); ?></p>
</article>
<?php endforeach; ?>
</div><?php endif; ?>
</div>
</section>
