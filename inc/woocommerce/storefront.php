<?php
defined('ABSPATH')||exit;

/** Return registered global product attributes used for the part manufacturer. */
function khaghani_manufacturer_attribute_taxonomies(){
static $taxonomies=null;
if(null!==$taxonomies)return $taxonomies;
$taxonomies=[];
if(function_exists('wc_get_attribute_taxonomies')){
foreach((array)wc_get_attribute_taxonomies() as $attribute){
$name=(string)($attribute->attribute_name??'');
$label=(string)($attribute->attribute_label??'');
if($name&&preg_match('/brand|maker|manufacturer|برند|سازنده/iu',$name.' '.$label)){
$taxonomy=wc_attribute_taxonomy_name($name);
if(taxonomy_exists($taxonomy))$taxonomies[]=$taxonomy;
}
}
}
foreach(['pa_brand','pa_maker','pa_manufacturer'] as $taxonomy){if(taxonomy_exists($taxonomy))$taxonomies[]=$taxonomy;}
$taxonomies=array_values(array_unique($taxonomies));
return $taxonomies;
}

function khaghani_get_product_manufacturer($product){
if(!$product instanceof WC_Product)return '';
foreach(khaghani_manufacturer_attribute_taxonomies() as $taxonomy){
$value=$product->get_attribute($taxonomy);
if($value!=='')return $value;
}
foreach($product->get_attributes() as $attribute){
if(!is_object($attribute)||!method_exists($attribute,'get_name'))continue;
$name=$attribute->get_name();
if(preg_match('/brand|maker|manufacturer|برند|سازنده/iu',$name.' '.wc_attribute_label($name,$product))){
$value=$product->get_attribute($name);
if($value!=='')return $value;
}
}
return '';
}

function khaghani_get_product_vehicle_label($product_id){
if(!taxonomy_exists(KHAGHANI_VEHICLE_TAXONOMY))return '';
$terms=get_the_terms($product_id,KHAGHANI_VEHICLE_TAXONOMY);
if(!$terms||is_wp_error($terms))return '';
$has_children=[];
foreach($terms as $term){
foreach(khaghani_get_vehicle_path_ids($term->term_id) as $ancestor){if((int)$ancestor!==(int)$term->term_id)$has_children[(int)$ancestor]=true;}
}
$leaves=array_values(array_filter($terms,static function($term)use($has_children){return empty($has_children[(int)$term->term_id]);}));
$labels=[];
foreach($leaves?:$terms as $term){
$path=khaghani_get_vehicle_path($term->term_id);
$labels[]=implode(' ← ',wp_list_pluck($path,'name'));
}
return implode('، ',array_slice(array_values(array_unique(array_filter($labels))),0,2));
}

function khaghani_home_product_cart_link($product){
ob_start();
woocommerce_template_loop_add_to_cart();
$html=ob_get_clean();
$id='woocommerce_loop_add_to_cart_link_describedby_'.$product->get_id();
echo str_replace($id,wp_unique_id('kh-home-cart-description-'),$html);
}

function khaghani_render_product_card($product,$context='archive'){
if(!$product instanceof WC_Product||!$product->is_visible())return;
$product_id=$product->get_id();
$url=get_permalink($product_id);
$image=$product->get_image('woocommerce_thumbnail',['loading'=>'lazy','decoding'=>'async']);
$vehicle=khaghani_get_product_vehicle_label($product_id);
$manufacturer=khaghani_get_product_manufacturer($product);
$sku=$product->get_sku();
$stock_status=$product->get_stock_status();
$stock_labels=['instock'=>__('موجود','khaghani-shop'),'onbackorder'=>__('قابل سفارش','khaghani-shop'),'outofstock'=>__('ناموجود','khaghani-shop')];
$stock_label=$stock_labels[$stock_status]??__('وضعیت موجودی ثبت نشده','khaghani-shop');
$was_on_sale=$product->is_on_sale();
$previous_product=isset($GLOBALS['product'])?$GLOBALS['product']:null;
$GLOBALS['product']=$product;
if('home'===$context): ?>
<article class="product-card">
<div class="product-media"><a class="product-media-link" href="<?php echo esc_url($url); ?>"><?php echo wp_kses_post($image); ?></a><?php if($manufacturer): ?><span class="product-genuine-stamp"><?php echo esc_html($manufacturer); ?></span><?php endif; ?><?php if($was_on_sale): ?><span class="kh-product-sale-badge"><?php esc_html_e('تخفیف','khaghani-shop'); ?></span><?php endif; ?></div>
<div class="product-body"><div><?php if($vehicle): ?><span class="product-car-tag"><?php echo esc_html($vehicle); ?></span><?php endif; ?><h3 class="product-title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($product->get_name()); ?></a></h3><?php if($sku): ?><div class="product-oem" dir="ltr"><?php echo esc_html($sku); ?></div><?php endif; ?><div class="kh-product-stock kh-product-stock--<?php echo esc_attr($stock_status); ?>"><?php echo esc_html($stock_label); ?></div></div>
<div class="product-footer kh-product-card__footer"><div class="product-price kh-product-card__price"><?php echo wp_kses_post($product->get_price_html()); ?></div><div class="kh-product-card__action"><?php khaghani_home_product_cart_link($product); ?></div></div></div>
</article>
<?php else: ?>
<article class="kh-product-card">
<a class="kh-product-card__media" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($product->get_name()); ?>">
<?php echo wp_kses_post($image); ?>
<?php if($was_on_sale): ?><span class="kh-product-card__sale"><?php esc_html_e('تخفیف','khaghani-shop'); ?></span><?php endif; ?>
<span class="kh-product-card__stock kh-product-card__stock--<?php echo esc_attr($stock_status); ?>"><?php echo esc_html($stock_label); ?></span>
</a>
<div class="kh-product-card__body">
<?php if($vehicle): ?><span class="kh-product-card__fitment"><?php echo esc_html($vehicle); ?></span><?php endif; ?>
<h2 class="kh-product-card__title"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($product->get_name()); ?></a></h2>
<?php if($manufacturer): ?><p class="kh-product-card__maker"><span><?php esc_html_e('سازنده قطعه:','khaghani-shop'); ?></span> <?php echo esc_html($manufacturer); ?></p><?php endif; ?>
<?php if($sku): ?><p class="kh-product-card__sku" dir="ltr"><span><?php esc_html_e('کد فنی:','khaghani-shop'); ?></span> <?php echo esc_html($sku); ?></p><?php endif; ?>
<div class="product-footer kh-product-card__footer"><div class="product-price kh-product-card__price"><?php echo wp_kses_post($product->get_price_html()); ?></div><div class="kh-product-card__action"><?php woocommerce_template_loop_add_to_cart(); ?></div></div>
</div>
</article>
<?php endif;
if(null===$previous_product)unset($GLOBALS['product']);else $GLOBALS['product']=$previous_product;
}

function khaghani_render_product_cards($products,$context='archive'){
foreach($products as $product)khaghani_render_product_card($product,$context);
}

function khaghani_get_home_product_category_terms($limit=8){
if(!taxonomy_exists('product_cat'))return [];
$default_category=absint(get_option('default_product_cat'));
$terms=get_terms(['taxonomy'=>'product_cat','hide_empty'=>true,'parent'=>0,'exclude'=>$default_category?[$default_category]:[],'number'=>max(1,absint($limit)),'orderby'=>'name','order'=>'ASC']);
return is_wp_error($terms)?[]:$terms;
}

function khaghani_consistent_add_to_cart_text($text,$product){
if(in_array($text,['افزودن به سبد خرید','Add to cart'],true))return __('سفارش','khaghani-shop');
if(!$product instanceof WC_Product||!$product->is_purchasable()||!$product->is_in_stock())return $text;
if(!$product->is_type(['simple','variation']))return $text;
return __('سفارش','khaghani-shop');
}
add_filter('woocommerce_product_add_to_cart_text','khaghani_consistent_add_to_cart_text',20,2);
add_filter('woocommerce_product_single_add_to_cart_text','khaghani_consistent_add_to_cart_text',20,2);
