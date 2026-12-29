<?php
defined('ABSPATH')||exit;

function khaghani_add_header_metabox(){
foreach(['page','post','product'] as $type){
add_meta_box(
'khaghani_page_header',
'تنظیمات هدر',
'khaghani_header_metabox_callback',
$type,
'side',
'default'
);
}
}
add_action('add_meta_boxes','khaghani_add_header_metabox');

function khaghani_header_metabox_callback($post){
wp_nonce_field('khaghani_save_header','khaghani_header_nonce');
$value=get_post_meta($post->ID,'_khaghani_header',true)?:'header-1';
?>
<select name="khaghani_header" style="width:100%">
<option value="header-1" <?php selected($value,'header-1'); ?>>هدر شماره ۱</option>
</select>
<?php
}

function khaghani_save_header_metabox($post_id){
if(!isset($_POST['khaghani_header_nonce']))return;
if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['khaghani_header_nonce'])),'khaghani_save_header'))return;
if(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;
if(wp_is_post_revision($post_id))return;
if(!current_user_can('edit_post',$post_id))return;
if(!isset($_POST['khaghani_header']))return;

$header=sanitize_key(wp_unslash($_POST['khaghani_header']));
if(!in_array($header,['header-1'],true))$header='header-1';

update_post_meta($post_id,'_khaghani_header',$header);
}
add_action('save_post','khaghani_save_header_metabox');