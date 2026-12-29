<?php defined( 'ABSPATH' ) || exit; ?>
<?php $o=khaghani_about_get_options()['contact']; $url=$o['button_url']?:khaghani_contact_page_url(); ?>
<section class="kh-about-section">
<div class="kh-about-container">
<div class="kh-about-contact">
<?php if($o['title']!==''): ?><h2><?php echo esc_html($o['title']); ?></h2><?php endif; ?>
<?php if($o['description']!==''): ?><div><?php echo khaghani_editorial_html($o['description']); ?></div><?php endif; ?>
<?php if($url&&$o['button_text']!==''): ?><a class="kh-about-button kh-about-button-light" href="<?php echo esc_url($url); ?>"><?php echo esc_html($o['button_text']); ?></a><?php endif; ?>
</div>
</div>
</section>
