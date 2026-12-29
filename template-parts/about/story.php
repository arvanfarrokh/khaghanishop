<?php
defined( 'ABSPATH' ) || exit;
$o=khaghani_about_get_options()['story'];
$image=absint($o['image']??0);
?>
<section class="kh-about-section" id="kh-about-story">
<div class="kh-about-container kh-about-story">
<div class="kh-about-story-content">
<?php if(!empty($o['subtitle'])): ?><span class="kh-about-eyebrow"><?php echo esc_html($o['subtitle']); ?></span><?php endif; ?>
<?php if($o['title']!==''): ?><h2 class="kh-about-title"><?php echo esc_html($o['title']); ?></h2><?php endif; ?>
<?php $body=khaghani_native_page_content(get_queried_object_id()); if($body!==''): ?><div class="kh-about-richtext"><?php echo $body; ?></div><?php endif; ?>
</div>
<?php if($image): ?><div class="kh-about-story-image"><?php echo wp_get_attachment_image($image,'large',false,['loading'=>'lazy']); ?></div><?php endif; ?>
</div>
</section>
