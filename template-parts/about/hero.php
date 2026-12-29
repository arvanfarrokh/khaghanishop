<?php
defined( 'ABSPATH' ) || exit;
$o=khaghani_about_get_options()['hero'];
$button_url=$o['button_url']?:(khaghani_about_section_enabled('story')?'#kh-about-story':'');
$id=get_queried_object_id();
$image_html=get_the_post_thumbnail($id,'large',['fetchpriority'=>'high','loading'=>'eager']);
$description=khaghani_page_excerpt($id);
?>
<section class="kh-about-hero">
<div class="kh-about-container kh-about-hero-inner">
<div class="kh-about-hero-content">
<?php if(!empty($o['eyebrow'])): ?><span class="kh-about-eyebrow"><?php echo esc_html($o['eyebrow']); ?></span><?php endif; ?>
<h1><?php echo esc_html(khaghani_page_title($id)); ?></h1>
<?php if($description!==''): ?><p><?php echo esc_html($description); ?></p><?php endif; ?>
<?php if($button_url&&$o['button_text']!==''): ?><a class="kh-about-button" href="<?php echo esc_url($button_url); ?>"><?php echo esc_html($o['button_text']); ?></a><?php endif; ?>
</div>
<?php if($image_html): ?><div class="kh-about-hero-image"><?php echo $image_html; ?></div><?php endif; ?>
</div>
</section>
