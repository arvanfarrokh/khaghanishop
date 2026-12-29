<?php
defined('ABSPATH')||exit;
$title=khaghani_copy('home','intro_title');
$body=khaghani_native_page_content(khaghani_copy_page_id('home'));
if($body==='')return;
?>

<div class="home-introduction container">
    <?php khaghani_copy_line('home','intro_kicker','p',' class="home-section-kicker"'); ?>
    <?php if($title!==''): ?><h2><?php echo esc_html($title); ?></h2><?php endif; ?>
    <?php echo $body; ?>
</div>
