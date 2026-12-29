<?php
/* Template Name: قالب درباره ما */
defined('ABSPATH')||exit;
get_header();
?>
<main id="primary" class="kh-about-page" dir="rtl" tabindex="-1">
<?php
$sections=['hero','story','values','advantages','brands','trust','faq','contact'];
if(!khaghani_about_section_enabled('hero'))echo '<h1 class="kh-about-container">'.esc_html(khaghani_page_title(get_queried_object_id())).'</h1>';
foreach($sections as $section){
if(khaghani_about_section_enabled($section)){
get_template_part('template-parts/about/'.$section);
}
if($section==='hero'&&!khaghani_about_section_enabled('story')){
    $content=khaghani_native_page_content(get_queried_object_id());
    if($content!=='')echo '<div class="kh-about-container">'.$content.'</div>';
}
}
?>
</main>
<?php get_footer(); ?>
