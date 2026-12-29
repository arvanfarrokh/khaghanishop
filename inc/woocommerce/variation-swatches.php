<?php
defined('ABSPATH')||exit;

function khaghani_is_color_attribute($taxonomy){
$attribute=str_replace('pa_','',(string)$taxonomy);
$label=function_exists('wc_attribute_label')?wc_attribute_label($taxonomy):$attribute;
return (bool)preg_match('/color|colour|rang|رنگ/iu',$attribute.' '.$label);
}

function khaghani_render_variation_swatches($html,$args){
if(!khaghani_license_is_valid())return $html;
if(!is_array($args)||empty($args['options'])||empty($args['attribute']))return $html;
$attribute=sanitize_title((string)$args['attribute']);
$is_color=khaghani_is_color_attribute($attribute);
$options=(array)$args['options'];
if(!$options)return $html;
$taxonomy=taxonomy_exists($attribute)?$attribute:'';
$selected=isset($args['selected'])?(string)$args['selected']:'';
$swatches='';
foreach($options as $option){
$value=(string)$option;
$term=$taxonomy?get_term_by('slug',$value,$taxonomy):false;
$label=$term instanceof WP_Term?$term->name:$value;
$hex=$term instanceof WP_Term?(string)get_term_meta($term->term_id,'_khaghani_swatch_hex',true):'';
$style=$is_color&&$hex?' style="--kh-swatch-color:'.esc_attr($hex).'"':'';
$class='kh-variation-swatch'.($is_color?' kh-variation-swatch--color':'');
$swatches.='<button type="button" class="'.esc_attr($class).'" data-kh-swatch data-value="'.esc_attr($value).'" aria-pressed="'.($selected===$value?'true':'false').'" aria-label="'.esc_attr($label).'"'.$style.'><span class="kh-variation-swatch__visual" aria-hidden="true"></span><span class="kh-variation-swatch__label">'.esc_html($label).'</span></button>';
}
if(!$swatches)return $html;
$label=function_exists('wc_attribute_label')?wc_attribute_label($attribute):$attribute;
return '<div class="kh-variation-control" data-kh-variation-control data-kh-attribute="'.esc_attr($attribute).'" data-kh-color="'.($is_color?'1':'0').'"><span class="kh-variation-control__label">'.esc_html($label).'</span><div class="kh-variation-swatches" role="group" aria-label="'.esc_attr($label).'">'.$swatches.'</div><div class="kh-variation-native-select">'.$html.'</div></div>';
}
add_filter('woocommerce_dropdown_variation_attribute_options_html','khaghani_render_variation_swatches',20,2);

function khaghani_register_color_attribute_term_fields(){
if(!function_exists('wc_get_attribute_taxonomies'))return;
foreach((array)wc_get_attribute_taxonomies() as $attribute){
$name=(string)($attribute->attribute_name??'');
if(!$name)continue;
$taxonomy=wc_attribute_taxonomy_name($name);
if(!taxonomy_exists($taxonomy)||!khaghani_is_color_attribute($taxonomy))continue;
add_action($taxonomy.'_add_form_fields',static function()use($taxonomy){
$tax=get_taxonomy($taxonomy);
if(!$tax||!current_user_can($tax->cap->edit_terms))return;
wp_nonce_field('khaghani_save_swatch','khaghani_swatch_nonce');
?>
<div class="form-field term-khaghani-swatch-wrap"><label for="khaghani-swatch-hex">رنگ نمونه</label><input type="color" id="khaghani-swatch-hex" name="khaghani_swatch_hex" value="#777777"><p>رنگی که برای این گزینه در انتخاب تنوع محصول نمایش داده می‌شود.</p></div>
<?php
});
add_action($taxonomy.'_edit_form_fields',static function($term)use($taxonomy){
$tax=get_taxonomy($taxonomy);
if(!$tax||!current_user_can($tax->cap->edit_terms))return;
$hex=sanitize_hex_color(get_term_meta($term->term_id,'_khaghani_swatch_hex',true))?:'#777777';
?>
<tr class="form-field term-khaghani-swatch-wrap"><th scope="row"><label for="khaghani-swatch-hex">رنگ نمونه</label></th><td><?php wp_nonce_field('khaghani_save_swatch','khaghani_swatch_nonce'); ?><input type="color" id="khaghani-swatch-hex" name="khaghani_swatch_hex" value="<?php echo esc_attr($hex); ?>"><p class="description">رنگی که برای این گزینه در انتخاب تنوع محصول نمایش داده می‌شود.</p></td></tr>
<?php
});
$save=static function($term_id)use($taxonomy){
$tax=get_taxonomy($taxonomy);
if(!$tax||!current_user_can($tax->cap->edit_terms)||!isset($_POST['khaghani_swatch_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['khaghani_swatch_nonce'])),'khaghani_save_swatch'))return;
$hex=isset($_POST['khaghani_swatch_hex'])?sanitize_hex_color(wp_unslash($_POST['khaghani_swatch_hex'])):'';
if($hex)update_term_meta($term_id,'_khaghani_swatch_hex',$hex);
else delete_term_meta($term_id,'_khaghani_swatch_hex');
};
add_action('created_'.$taxonomy,$save);
add_action('edited_'.$taxonomy,$save);
}
}
add_action('init','khaghani_register_color_attribute_term_fields',30);

function khaghani_enqueue_variation_swatches(){
if(!khaghani_license_is_valid())return;
if(!function_exists('is_product')||!is_product())return;
$product=wc_get_product(get_queried_object_id());
if(!$product||!$product->is_type('variable'))return;
$dir=get_template_directory();$uri=get_template_directory_uri();
$file='/assets/js/variation-swatches.js';
wp_enqueue_script('khaghani-variation-swatches',$uri.$file,['jquery','wc-add-to-cart-variation'],file_exists($dir.$file)?filemtime($dir.$file):wp_get_theme()->get('Version'),true);
}
add_action('wp_enqueue_scripts','khaghani_enqueue_variation_swatches',35);
