<?php
defined('ABSPATH')||exit;

function khaghani_normalize_search_text($value){
$value=is_scalar($value)?sanitize_text_field((string)$value):'';
$value=strtr($value,[
'ي'=>'ی','ى'=>'ی','ك'=>'ک','ۀ'=>'ه','ة'=>'ه','‌'=>' ','ـ'=>'',
'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
]);
$value=preg_replace('/\s+/u',' ',trim($value));
return is_string($value)?$value:'';
}

function khaghani_normalize_search_sql($column){
return "REPLACE(REPLACE(REPLACE({$column},'ي','ی'),'ى','ی'),'ك','ک')";
}

/** Return readable plain text for values rendered by the live-search interface. */
function khaghani_search_plain_text($value){
if(!is_scalar($value))return '';
$text=wp_strip_all_tags((string)$value,true);
$charset=get_bloginfo('charset')?:'UTF-8';
for($pass=0;$pass<2;$pass++){
$decoded=html_entity_decode($text,ENT_QUOTES|ENT_HTML5,$charset);
if($decoded===$text)break;
$text=wp_strip_all_tags($decoded,true);
}
$text=wp_check_invalid_utf8($text,true);
$text=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',' ',$text);
$text=preg_replace('/[\s\p{Z}]+/u',' ',(string)$text);
return trim((string)$text);
}

/** Return only the shopper-facing price for a live-search result. */
function khaghani_search_price_text($value){
if(!is_scalar($value))return '';
$html=(string)$value;
$html=preg_replace('~<del\b[^>]*>.*?</del>~is',' ',$html);
$html=preg_replace('~<span\b(?=[^>]*\bclass\s*=\s*(["\'])[^"\']*\bscreen-reader-text\b[^"\']*\1)[^>]*>.*?</span>~is',' ',$html);
return khaghani_search_plain_text($html);
}

/** Extend product search with SKU and product-maker attributes without treating vehicle terms as part brands. */
function khaghani_product_search_where($search,$query){
if((is_admin()&&(!function_exists('wp_doing_ajax')||!wp_doing_ajax()))||!$query instanceof WP_Query)return $search;
$post_type=$query->get('post_type');
$catalog_search=!empty($query->get('khaghani_catalog_search'))||($query->is_main_query()&&$query->is_search()&&in_array('product',(array)$post_type,true));
if(!$catalog_search||!in_array('product',(array)$post_type,true))return $search;
$raw=khaghani_normalize_search_text($query->get('s'));
if(''===$raw)return $search;
$terms=$query->get('search_terms');
$terms=is_array($terms)&&$terms?$terms:preg_split('/\s+/u',$raw,-1,PREG_SPLIT_NO_EMPTY);
$terms=array_values(array_filter(array_map('khaghani_normalize_search_text',$terms)));
if(!$terms)return $search;
global $wpdb;
$maker_taxonomies=function_exists('khaghani_manufacturer_attribute_taxonomies')?khaghani_manufacturer_attribute_taxonomies():[];
$term_taxonomy_sql='';
if($maker_taxonomies){
$placeholders=implode(',',array_fill(0,count($maker_taxonomies),'%s'));
$term_taxonomy_sql=$wpdb->prepare("SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ({$placeholders})",$maker_taxonomies);
}
$groups=[];
foreach($terms as $term){
$like='%'.$wpdb->esc_like($term).'%';
$parts=[];
$parts[]=$wpdb->prepare(khaghani_normalize_search_sql("{$wpdb->posts}.post_title").' LIKE %s',$like);
$parts[]=$wpdb->prepare(khaghani_normalize_search_sql("{$wpdb->posts}.post_excerpt").' LIKE %s',$like);
$parts[]=$wpdb->prepare(khaghani_normalize_search_sql("{$wpdb->posts}.post_content").' LIKE %s',$like);
$parts[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->postmeta} kh_sku WHERE kh_sku.post_id={$wpdb->posts}.ID AND kh_sku.meta_key='_sku' AND kh_sku.meta_value LIKE %s)",$like);
$parts[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->postmeta} kh_local_attrs WHERE kh_local_attrs.post_id={$wpdb->posts}.ID AND kh_local_attrs.meta_key='_product_attributes' AND kh_local_attrs.meta_value LIKE %s)",$like);
if($term_taxonomy_sql){
$parts[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->term_relationships} kh_tr INNER JOIN {$wpdb->term_taxonomy} kh_tt ON kh_tt.term_taxonomy_id=kh_tr.term_taxonomy_id INNER JOIN {$wpdb->terms} kh_t ON kh_t.term_id=kh_tt.term_id WHERE kh_tr.object_id={$wpdb->posts}.ID AND kh_tt.term_taxonomy_id IN ({$term_taxonomy_sql}) AND ".khaghani_normalize_search_sql('kh_t.name')." LIKE %s)",$like);
}
$groups[]='('.implode(' OR ',$parts).')';
}
return ' AND ('.implode(' AND ',$groups).')';
}
add_filter('posts_search','khaghani_product_search_where',20,2);

function khaghani_product_search_results($query,$limit=8){
$query=khaghani_normalize_search_text($query);
$chars=preg_split('//u',$query,-1,PREG_SPLIT_NO_EMPTY);
if(!$query||count($chars)<3||!function_exists('wc_get_product'))return [];
$vehicle_id=khaghani_current_vehicle_id();
$currency=function_exists('get_woocommerce_currency')?get_woocommerce_currency():'';
$cache_key='khaghani_live_search_v3_'.md5($query.'|'.$vehicle_id.'|'.$currency);
$cached=get_transient($cache_key);
if(is_array($cached))return $cached;
$args=[
'post_type'=>'product','post_status'=>'publish','posts_per_page'=>min(12,max(1,absint($limit))),
's'=>$query,'fields'=>'ids','no_found_rows'=>true,'ignore_sticky_posts'=>true,
'orderby'=>'relevance','khaghani_catalog_search'=>true,
];
if($vehicle_id){$tax=khaghani_vehicle_tax_query($vehicle_id);if($tax)$args['tax_query']=[$tax];}
$posts=new WP_Query($args);
$results=[];
foreach($posts->posts as $product_id){
$product=wc_get_product($product_id);
if(!$product||!$product->is_visible())continue;
$image_id=$product->get_image_id();
$image_url=$image_id?wp_get_attachment_image_url($image_id,'woocommerce_thumbnail'):'';
$permalink=get_permalink($product_id);
$results[]=[
'title'=>khaghani_search_plain_text($product->get_name()),
'url'=>$permalink?esc_url_raw($permalink):'',
'image'=>$image_url?esc_url_raw($image_url):'',
'price'=>khaghani_search_price_text($product->get_price_html()),
'sku'=>khaghani_search_plain_text($product->get_sku()),
'vehicle'=>khaghani_search_plain_text(khaghani_get_product_vehicle_label($product_id)),
];
}
set_transient($cache_key,$results,30);
return $results;
}

function khaghani_product_live_search(WP_REST_Request $request){
$query=$request->get_param('q');
return rest_ensure_response(khaghani_product_search_results($query,8));
}

function khaghani_register_search_api(){
register_rest_route('khaghani/v1','/product-search',[
'methods'=>WP_REST_Server::READABLE,
'callback'=>'khaghani_product_live_search',
'permission_callback'=>'__return_true',
'args'=>['q'=>['type'=>'string','required'=>true,'maxLength'=>100,'sanitize_callback'=>'sanitize_text_field']],
]);
}
add_action('rest_api_init','khaghani_register_search_api');
