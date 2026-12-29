<?php
defined('ABSPATH')||exit;

if(!class_exists('Khaghani_Shop_Product_Brand_Taxonomy',false)){
final class Khaghani_Shop_Product_Brand_Taxonomy{
const TAXONOMY='product_brand';
private static $owns_taxonomy=false;

public static function init(){
add_filter('register_taxonomy_args',[__CLASS__,'make_hierarchical'],99,3);
add_action('registered_taxonomy',[__CLASS__,'ensure_hierarchical'],100,3);
add_action('init',[__CLASS__,'register_fallback_taxonomy'],99);
add_action(self::TAXONOMY.'_add_form_fields',[__CLASS__,'add_image_field']);
add_action(self::TAXONOMY.'_edit_form_fields',[__CLASS__,'edit_image_field'],10,2);
add_action('created_'.self::TAXONOMY,[__CLASS__,'save_image_field']);
add_action('edited_'.self::TAXONOMY,[__CLASS__,'save_image_field']);
	add_action(self::TAXONOMY.'_add_form_fields',[__CLASS__,'add_banner_fields'],20);
	add_action(self::TAXONOMY.'_edit_form_fields',[__CLASS__,'edit_banner_fields'],20,2);
	add_action('created_'.self::TAXONOMY,[__CLASS__,'save_banner_fields']);
	add_action('edited_'.self::TAXONOMY,[__CLASS__,'save_banner_fields']);
add_action('admin_enqueue_scripts',[__CLASS__,'enqueue_admin_assets']);
}

public static function make_hierarchical($args,$taxonomy,$object_type){
if(self::TAXONOMY===$taxonomy&&in_array('product',(array)$object_type,true))$args['hierarchical']=true;
return $args;
}

public static function ensure_hierarchical($taxonomy,$object_type=[],$args=null){
if(self::TAXONOMY!==$taxonomy)return;
global $wp_taxonomies;
if(!isset($wp_taxonomies[self::TAXONOMY]))return;
$wp_taxonomies[self::TAXONOMY]->hierarchical=true;
if(post_type_exists('product')&&!is_object_in_taxonomy('product',self::TAXONOMY))register_taxonomy_for_object_type(self::TAXONOMY,'product');
}

public static function register_fallback_taxonomy(){
if(taxonomy_exists(self::TAXONOMY)){
self::ensure_hierarchical(self::TAXONOMY,['product']);
return;
}
if(!post_type_exists('product'))return;

$labels=[
'name'=>'برندهای خودرو',
'singular_name'=>'برند خودرو',
'menu_name'=>'برندهای خودرو',
'all_items'=>'همه برندها و خودروها',
'parent_item'=>'برند والد',
'parent_item_colon'=>'برند والد:',
'new_item_name'=>'نام جدید',
'add_new_item'=>'افزودن برند یا خودرو',
'edit_item'=>'ویرایش برند یا خودرو',
'update_item'=>'به‌روزرسانی',
'view_item'=>'نمایش',
'search_items'=>'جستجوی برندها و خودروها',
'not_found'=>'موردی پیدا نشد.',
'no_terms'=>'موردی ثبت نشده است.',
'items_list_navigation'=>'پیمایش فهرست',
'items_list'=>'فهرست برندها و خودروها',
];

$taxonomy=register_taxonomy(self::TAXONOMY,['product'],[
'hierarchical'=>true,
'labels'=>$labels,
'public'=>true,
'show_ui'=>true,
'show_admin_column'=>true,
'show_in_rest'=>true,
'query_var'=>true,
'rewrite'=>['slug'=>'product-brand','with_front'=>false],
]);
self::$owns_taxonomy=$taxonomy instanceof WP_Taxonomy;
}

private static function owns_taxonomy(){
return self::$owns_taxonomy;
}

private static function render_image_field($term_id=0){
if(!self::owns_taxonomy())return;
$image_id=$term_id?absint(get_term_meta($term_id,'thumbnail_id',true)):0;
$image_url=$image_id?wp_get_attachment_image_url($image_id,'thumbnail'):'';
?>
<div class="khaghani-brand-image-field">
<input type="hidden" id="khaghani_brand_thumbnail_id" name="khaghani_brand_thumbnail_id" value="<?php echo esc_attr($image_id); ?>">
<div class="khaghani-brand-image-preview" data-khaghani-brand-image-preview>
<?php if($image_url): ?><img src="<?php echo esc_url($image_url); ?>" alt=""><?php else: ?><span>تصویری انتخاب نشده</span><?php endif; ?>
</div>
<button type="button" class="button" data-khaghani-select-brand-image>انتخاب تصویر</button>
<button type="button" class="button-link-delete" data-khaghani-remove-brand-image>حذف تصویر</button>
</div>
<?php
}

public static function add_image_field(){
if(!self::owns_taxonomy())return;
?>
<div class="form-field khaghani-brand-image-form-field">
<label>تصویر برند یا خودرو</label>
<?php wp_nonce_field('khaghani_save_brand_thumbnail','khaghani_brand_thumbnail_nonce',false); ?>
<?php self::render_image_field(); ?>
<p class="description">تصویر در کارت‌های برند و مدل خودرو نمایش داده می‌شود.</p>
</div>
<?php
}

public static function edit_image_field($term,$taxonomy){
if(!self::owns_taxonomy())return;
?>
<tr class="form-field"><th scope="row" colspan="2"><?php wp_nonce_field('khaghani_save_brand_thumbnail','khaghani_brand_thumbnail_nonce',false); ?></th></tr>
<tr class="form-field khaghani-brand-image-form-field">
<th scope="row"><label for="khaghani_brand_thumbnail_id">تصویر برند یا خودرو</label></th>
<td>
<?php self::render_image_field($term->term_id); ?>
<p class="description">تصویر در کارت‌های برند و مدل خودرو نمایش داده می‌شود.</p>
</td>
</tr>
<?php
}

public static function save_image_field($term_id){
if(!self::owns_taxonomy()||!isset($_POST['khaghani_brand_thumbnail_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['khaghani_brand_thumbnail_nonce'])),'khaghani_save_brand_thumbnail'))return;
if(!current_user_can('edit_term',$term_id))return;
$image_id=isset($_POST['khaghani_brand_thumbnail_id'])?absint(wp_unslash($_POST['khaghani_brand_thumbnail_id'])):0;
if($image_id&&wp_attachment_is_image($image_id))update_term_meta($term_id,'thumbnail_id',$image_id);
else delete_term_meta($term_id,'thumbnail_id');
}

	private static function render_banner_image_picker($field_name,$label,$image_id){
	$image_id=absint($image_id);
	$image_url=$image_id?wp_get_attachment_image_url($image_id,'medium'):'';
	$field_id=sanitize_html_class($field_name);
	?>
	<div class="khaghani-brand-image-field">
		<label for="<?php echo esc_attr($field_id); ?>"><?php echo esc_html($label); ?></label>
		<input type="hidden" id="<?php echo esc_attr($field_id); ?>" name="<?php echo esc_attr($field_name); ?>" value="<?php echo esc_attr($image_id); ?>">
		<div class="khaghani-brand-image-preview" data-khaghani-brand-image-preview>
			<?php if($image_url): ?><img src="<?php echo esc_url($image_url); ?>" alt=""><?php else: ?><span>تصویری انتخاب نشده</span><?php endif; ?>
		</div>
		<button type="button" class="button" data-khaghani-select-brand-image>انتخاب تصویر</button>
		<button type="button" class="button-link-delete" data-khaghani-remove-brand-image>حذف تصویر</button>
	</div>
	<?php
	}

	private static function render_banner_fields($term_id=0){
	$has_current_image=$term_id&&metadata_exists('term',$term_id,'khaghani_brand_banner_image');
	$image_id=$has_current_image?absint(get_term_meta($term_id,'khaghani_brand_banner_image',true)):0;
	if(!$has_current_image&&$term_id){
		foreach(['khaghani_brand_banner_image_1','khaghani_brand_banner_image_2'] as $legacy_meta_key){
			$legacy_image_id=absint(get_term_meta($term_id,$legacy_meta_key,true));
			if($legacy_image_id&&wp_attachment_is_image($legacy_image_id)){$image_id=$legacy_image_id;break;}
		}
	}
	?>
	<div class="khaghani-brand-banner-picker">
		<?php self::render_banner_image_picker('khaghani_brand_banner_image','تصویر بنر برند',$image_id); ?>
	</div>
	<?php
	}

	public static function add_banner_fields(){
	?>
	<div class="form-field khaghani-brand-banner-form-field">
		<label>تصویر بنر برند</label>
		<?php wp_nonce_field('khaghani_save_brand_banner','khaghani_brand_banner_nonce',false); ?>
		<?php self::render_banner_fields(); ?>
		<p class="description">این تصویر به‌عنوان بنر برند در صفحهٔ اصلی نمایش داده می‌شود.</p>
	</div>
	<?php
	}

	public static function edit_banner_fields($term,$taxonomy){
	?>
	<tr class="form-field"><th scope="row" colspan="2"><?php wp_nonce_field('khaghani_save_brand_banner','khaghani_brand_banner_nonce',false); ?></th></tr>
	<tr class="form-field khaghani-brand-banner-form-field">
		<th scope="row"><label>تصویر بنر برند</label></th>
		<td>
			<?php self::render_banner_fields($term->term_id); ?>
			<p class="description">این تصویر به‌عنوان بنر برند در صفحهٔ اصلی نمایش داده می‌شود.</p>
		</td>
	</tr>
	<?php
	}

	public static function save_banner_fields($term_id){
	if(!isset($_POST['khaghani_brand_banner_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['khaghani_brand_banner_nonce'])),'khaghani_save_brand_banner'))return;
	if(!current_user_can('edit_term',$term_id))return;
	$meta_key='khaghani_brand_banner_image';
	$image_id=isset($_POST[$meta_key])?absint(wp_unslash($_POST[$meta_key])):0;
	if(!$image_id||!wp_attachment_is_image($image_id))$image_id=0;
	update_term_meta($term_id,$meta_key,$image_id);
	}

public static function enqueue_admin_assets($hook){
$screen=function_exists('get_current_screen')?get_current_screen():null;
if(!$screen||!in_array($screen->base,['edit-tags','term'],true)||self::TAXONOMY!==($screen->taxonomy??''))return;
wp_enqueue_media();
$path=get_template_directory().'/assets/js/brand-term-image.js';
wp_enqueue_script('khaghani-brand-term-image',get_template_directory_uri().'/assets/js/brand-term-image.js',['jquery'],file_exists($path)?filemtime($path):wp_get_theme()->get('Version'),true);
$style_path=get_template_directory().'/assets/css/brand-term-image.css';
wp_enqueue_style('khaghani-brand-term-image',get_template_directory_uri().'/assets/css/brand-term-image.css',[],file_exists($style_path)?filemtime($style_path):wp_get_theme()->get('Version'));
}
}

Khaghani_Shop_Product_Brand_Taxonomy::init();
}
