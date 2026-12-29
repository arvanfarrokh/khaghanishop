<?php
defined('ABSPATH')||exit;

const KHAGHANI_VEHICLE_TAXONOMY='product_brand';
const KHAGHANI_VEHICLE_COOKIE='khaghani_vehicle';

function khaghani_is_vehicle_term($term_id){
$term_id=absint($term_id);
if(!$term_id||!taxonomy_exists(KHAGHANI_VEHICLE_TAXONOMY))return false;
$term=get_term($term_id,KHAGHANI_VEHICLE_TAXONOMY);
return $term&&!is_wp_error($term)?$term:false;
}

if(!function_exists('khaghani_get_vehicle_children')){
function khaghani_get_vehicle_children($parent_id=0){
if(!taxonomy_exists(KHAGHANI_VEHICLE_TAXONOMY))return [];
$terms=get_terms(['taxonomy'=>KHAGHANI_VEHICLE_TAXONOMY,'hide_empty'=>false,'parent'=>absint($parent_id),'orderby'=>'name','order'=>'ASC']);
return is_wp_error($terms)?[]:$terms;
}
}

function khaghani_get_vehicle_path_ids($term_id){
$term=khaghani_is_vehicle_term($term_id);
if(!$term)return [];
$ancestors=array_reverse(get_ancestors($term->term_id,KHAGHANI_VEHICLE_TAXONOMY,'taxonomy'));
return array_values(array_map('absint',array_merge($ancestors,[(int)$term->term_id])));
}

function khaghani_get_vehicle_path($term_id){
$path=[];
foreach(khaghani_get_vehicle_path_ids($term_id) as $id){
$term=khaghani_is_vehicle_term($id);
if($term)$path[]=$term;
}
return $path;
}

/** Explicit URL selection wins; stage forms temporarily clear the previous vehicle cookie. */
function khaghani_current_vehicle_id(){
if(isset($_GET['vehicle'])){
$id=absint(wp_unslash($_GET['vehicle']));
return khaghani_is_vehicle_term($id)?$id:0;
}
if(isset($_GET['vehicle_step'])||isset($_GET['vehicle_brand'])||isset($_GET['vehicle_model'])||isset($_GET['vehicle_generation']))return 0;
if(function_exists('is_tax')&&is_tax(KHAGHANI_VEHICLE_TAXONOMY)){
$queried=get_queried_object();
if($queried instanceof WP_Term&&KHAGHANI_VEHICLE_TAXONOMY===$queried->taxonomy)return (int)$queried->term_id;
}
$cookie=isset($_COOKIE[KHAGHANI_VEHICLE_COOKIE])?absint(wp_unslash($_COOKIE[KHAGHANI_VEHICLE_COOKIE])):0;
return khaghani_is_vehicle_term($cookie)?$cookie:0;
}

function khaghani_update_vehicle_cookie($term_id){
$term_id=absint($term_id);
$valid=$term_id&&khaghani_is_vehicle_term($term_id)?$term_id:0;
if(!headers_sent()){
$expires=$valid?time()+60*DAY_IN_SECONDS:time()-HOUR_IN_SECONDS;
setcookie(KHAGHANI_VEHICLE_COOKIE,(string)$valid,[
'expires'=>$expires,
'path'=>'/',
'secure'=>is_ssl(),
'httponly'=>true,
'samesite'=>'Lax',
]);
}
if($valid)$_COOKIE[KHAGHANI_VEHICLE_COOKIE]=(string)$valid;
else unset($_COOKIE[KHAGHANI_VEHICLE_COOKIE]);
}

function khaghani_persist_vehicle_selection(){
if(isset($_GET['vehicle'])){
$id=absint(wp_unslash($_GET['vehicle']));
khaghani_update_vehicle_cookie($id);
}elseif(isset($_GET['vehicle_step'])||isset($_GET['vehicle_brand'])||isset($_GET['vehicle_model'])||isset($_GET['vehicle_generation'])){
khaghani_update_vehicle_cookie(0);
}elseif(function_exists('is_tax')&&is_tax(KHAGHANI_VEHICLE_TAXONOMY)){
$term=get_queried_object();
if($term instanceof WP_Term)khaghani_update_vehicle_cookie($term->term_id);
}
}
add_action('template_redirect','khaghani_persist_vehicle_selection',1);

/** A selected model includes products assigned to itself or its generations; a selected generation also includes its ancestors. */
function khaghani_vehicle_tax_query($term_id){
$path=khaghani_get_vehicle_path_ids($term_id);
if(!$path)return [];
$selected=(int)end($path);
$clauses=[];
if(count($path)===1){
$clauses[]=['taxonomy'=>KHAGHANI_VEHICLE_TAXONOMY,'field'=>'term_id','terms'=>[$selected],'include_children'=>true];
}else{
$clauses[]=['taxonomy'=>KHAGHANI_VEHICLE_TAXONOMY,'field'=>'term_id','terms'=>[$selected],'include_children'=>true];
foreach(array_slice($path,0,-1) as $ancestor_id){
$clauses[]=['taxonomy'=>KHAGHANI_VEHICLE_TAXONOMY,'field'=>'term_id','terms'=>[(int)$ancestor_id],'include_children'=>false];
}
}
return count($clauses)>1?array_merge(['relation'=>'OR'],$clauses):$clauses[0];
}

function khaghani_register_vehicle_rest_route(){
register_rest_route('khaghani/v1','/vehicle-terms',[
'methods'=>WP_REST_Server::READABLE,
'permission_callback'=>'__return_true',
'args'=>['parent'=>['type'=>'integer','required'=>false,'default'=>0,'sanitize_callback'=>'absint']],
'callback'=>'khaghani_vehicle_terms_rest_callback',
]);
}
add_action('rest_api_init','khaghani_register_vehicle_rest_route');

function khaghani_vehicle_terms_rest_callback(WP_REST_Request $request){
if(!taxonomy_exists(KHAGHANI_VEHICLE_TAXONOMY))return rest_ensure_response([]);
$parent_id=absint($request->get_param('parent'));
if($parent_id&&!khaghani_is_vehicle_term($parent_id))return new WP_Error('khaghani_invalid_vehicle_parent','خودروی انتخاب‌شده پیدا نشد.',['status'=>404]);
$items=[];
foreach(khaghani_get_vehicle_children($parent_id) as $term){
$items[]=['id'=>(int)$term->term_id,'name'=>$term->name,'parent'=>(int)$term->parent,'has_children'=>!empty(khaghani_get_vehicle_children($term->term_id))];
}
return rest_ensure_response($items);
}

function khaghani_vehicle_archive_url(){
$url=function_exists('wc_get_page_permalink')?wc_get_page_permalink('shop'):'';
return $url?:home_url('/');
}

/** Render the progressive selector used on the home page. */
function khaghani_render_vehicle_selector($args=[]){
if(!taxonomy_exists(KHAGHANI_VEHICLE_TAXONOMY))return;
$current_id=khaghani_current_vehicle_id();
$path=khaghani_get_vehicle_path_ids($current_id);
$brand_id=isset($_GET['vehicle_brand'])?absint(wp_unslash($_GET['vehicle_brand'])):(int)($path[0]??0);
$brand=khaghani_is_vehicle_term($brand_id);
if(!$brand||$brand->parent)$brand_id=0;
$models=$brand_id?khaghani_get_vehicle_children($brand_id):[];
$model_id=isset($_GET['vehicle_model'])?absint(wp_unslash($_GET['vehicle_model'])):(int)($path[1]??0);
$model=khaghani_is_vehicle_term($model_id);
if(!$model||!$brand_id||(int)$model->parent!==$brand_id)$model_id=0;
$generations=$model_id?khaghani_get_vehicle_children($model_id):[];
$generation_id=isset($_GET['vehicle_generation'])?absint(wp_unslash($_GET['vehicle_generation'])):(int)($path[2]??0);
$generation=khaghani_is_vehicle_term($generation_id);
if(!$generation||!$model_id||(int)$generation->parent!==$model_id)$generation_id=0;
$final_id=$generation_id?:$model_id;
$brands=khaghani_get_vehicle_children(0);
$shop_url=khaghani_vehicle_archive_url();
$selected_categories=[];
if(isset($_GET['f_cat'])){
$raw=wp_unslash($_GET['f_cat']);
$selected_categories=array_values(array_filter(array_map('absint',is_array($raw)?$raw:explode(',',(string)$raw))));
}
if(function_exists('is_product_category')&&is_product_category()){
$term=get_queried_object();
if($term instanceof WP_Term)$selected_categories[]=(int)$term->term_id;
}
$search_term=is_search()?get_search_query(false):'';
$step=isset($_GET['vehicle_step']);
?>
<form class="kh-vehicle-selector" data-kh-vehicle-selector method="get" action="<?php echo esc_url($shop_url); ?>">
<?php if($search_term!==''): ?><input type="hidden" name="s" value="<?php echo esc_attr($search_term); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
<?php foreach(array_unique($selected_categories) as $category_id): ?><input type="hidden" name="f_cat[]" value="<?php echo esc_attr($category_id); ?>"><?php endforeach; ?>
<?php if(isset($_GET['f_stock'])): foreach(khaghani_archive_csv_values(wp_unslash($_GET['f_stock'])) as $stock): if(in_array($stock,['instock','outofstock'],true)): ?><input type="hidden" name="f_stock[]" value="<?php echo esc_attr($stock); ?>"><?php endif; endforeach; endif; ?>
<?php if(!empty($_GET['f_sale'])): ?><input type="hidden" name="f_sale" value="1"><?php endif; ?>
<?php foreach(['min_price','max_price','orderby'] as $key): if(isset($_GET[$key])&&is_scalar($_GET[$key])): ?><input type="hidden" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr(sanitize_text_field(wp_unslash($_GET[$key]))); ?>"><?php endif; endforeach; ?>
<?php if(is_array($_GET['f_attr']??null)): foreach(wp_unslash($_GET['f_attr']) as $taxonomy=>$values): $taxonomy=sanitize_key($taxonomy); if(strpos($taxonomy,'pa_')!==0)continue; foreach(khaghani_archive_csv_values($values) as $value): ?><input type="hidden" name="f_attr[<?php echo esc_attr($taxonomy); ?>][]" value="<?php echo esc_attr(sanitize_title($value)); ?>"><?php endforeach; endforeach; endif; ?>
<label class="kh-vehicle-field"><span>برند خودرو</span><select name="vehicle_brand" data-kh-vehicle-brand><option value="">انتخاب برند</option><?php foreach($brands as $term): ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($brand_id,(int)$term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<label class="kh-vehicle-field"><span>مدل خودرو</span><select name="vehicle_model" data-kh-vehicle-model <?php disabled(!$brand_id); ?>><option value="">انتخاب مدل</option><?php foreach($models as $term): ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($model_id,(int)$term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<label class="kh-vehicle-field" data-kh-generation-wrap <?php echo $generations?'':'hidden'; ?>><span>نسل خودرو (اختیاری)</span><select name="vehicle_generation" data-kh-vehicle-generation <?php disabled(!$generations); ?>><option value="">همه نسل‌های مدل</option><?php foreach($generations as $term): ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($generation_id,(int)$term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<div class="kh-vehicle-selector__actions">
<button type="submit" class="kh-vehicle-step" name="vehicle_step" value="<?php echo $brand_id?($model_id?'generation':'model'):'brand'; ?>" data-kh-vehicle-step><?php echo $brand_id?($model_id?'بارگذاری نسل‌ها':'نمایش مدل‌ها'):'ادامه انتخاب خودرو'; ?></button>
<button type="submit" class="kh-vehicle-submit" name="vehicle" value="<?php echo esc_attr($final_id); ?>" data-kh-vehicle-submit <?php disabled(!$final_id); ?>>مشاهده قطعات</button>
</div>
<?php if($current_id): ?><a class="kh-vehicle-clear" href="<?php echo esc_url(add_query_arg('vehicle',0,$shop_url)); ?>">حذف خودروی انتخاب‌شده</a><?php endif; ?>
<p class="kh-vehicle-status" data-kh-vehicle-status aria-live="polite"></p>
</form>
<?php
}
