<?php
defined('ABSPATH')||exit;

function khaghani_archive_csv_values($value){
if(is_array($value))$values=$value;
elseif(is_scalar($value))$values=preg_split('/[\s,]+/',(string)$value,-1,PREG_SPLIT_NO_EMPTY);
else $values=[];
return array_values(array_unique(array_filter(array_map(static function($item){return is_scalar($item)?sanitize_text_field((string)$item):'';},$values))));
}

function khaghani_parse_archive_filters($source=null){
$source=null===$source?$_GET:(array)$source;
$ids=static function($value){return array_values(array_unique(array_filter(array_map('absint',khaghani_archive_csv_values($value)))));};
$attributes=[];
if(is_array($source['f_attr']??null)){
foreach($source['f_attr'] as $taxonomy=>$values){
$taxonomy=sanitize_key($taxonomy);
if(strpos($taxonomy,'pa_')!==0||!taxonomy_exists($taxonomy)||!is_object_in_taxonomy('product',$taxonomy))continue;
$slugs=array_values(array_filter(array_map('sanitize_title',khaghani_archive_csv_values($values))));
if($slugs)$attributes[$taxonomy]=$slugs;
}
}
$orderby=isset($source['orderby'])?sanitize_key((string)$source['orderby']):'menu_order';
$allowed=['menu_order','date','popularity','rating','price','price-desc'];
$vehicle=isset($source['vehicle'])?absint($source['vehicle']):0;
if(!khaghani_is_vehicle_term($vehicle))$vehicle=0;
$search=isset($source['s'])&&is_scalar($source['s'])?sanitize_text_field((string)$source['s']):'';
return [
'categories'=>$ids($source['f_cat']??[]),
'attributes'=>$attributes,
'stock'=>array_values(array_intersect(['instock','outofstock'],khaghani_archive_csv_values($source['f_stock']??[]))),
'sale'=>!empty($source['f_sale']),
'min_price'=>isset($source['min_price'])&&is_numeric($source['min_price'])?max(0,(float)$source['min_price']):null,
'max_price'=>isset($source['max_price'])&&is_numeric($source['max_price'])?max(0,(float)$source['max_price']):null,
'orderby'=>in_array($orderby,$allowed,true)?$orderby:'menu_order',
'paged'=>max(1,absint($source['paged']??$source['product-page']??1)),
'vehicle'=>$vehicle,
'search'=>$search,
];
}

function khaghani_archive_tax_query($filters,$base_taxonomy='',$base_term_id=0,$skip_vehicle=false){
$clauses=[];
if($base_taxonomy&&$base_term_id&&in_array($base_taxonomy,['product_cat','product_tag','product_brand'],true)&&taxonomy_exists($base_taxonomy)){
$clauses[]=['taxonomy'=>$base_taxonomy,'field'=>'term_id','terms'=>[absint($base_term_id)],'include_children'=>is_taxonomy_hierarchical($base_taxonomy)];
}
if(!empty($filters['categories'])){
$valid=[];
foreach($filters['categories'] as $id){$term=get_term($id,'product_cat');if($term&&!is_wp_error($term))$valid[]=(int)$id;}
if($valid)$clauses[]=['taxonomy'=>'product_cat','field'=>'term_id','terms'=>$valid,'operator'=>'IN','include_children'=>true];
}
if(!$skip_vehicle&&!empty($filters['vehicle'])&&'product_brand'!==$base_taxonomy){
$vehicle_query=khaghani_vehicle_tax_query($filters['vehicle']);
if($vehicle_query)$clauses[]=$vehicle_query;
}
foreach((array)($filters['attributes']??[]) as $taxonomy=>$slugs){
if(!taxonomy_exists($taxonomy)||!is_object_in_taxonomy('product',$taxonomy)||!$slugs)continue;
$clauses[]=['taxonomy'=>$taxonomy,'field'=>'slug','terms'=>$slugs,'operator'=>'IN','include_children'=>false];
}
if(!$clauses)return [];
if(count($clauses)===1)return $clauses[0];
return array_merge(['relation'=>'AND'],$clauses);
}

function khaghani_archive_meta_query($filters){
$clauses=[];
if(null!==$filters['min_price'])$clauses[]=['key'=>'_price','value'=>$filters['min_price'],'compare'=>'>=','type'=>'DECIMAL'];
if(null!==$filters['max_price'])$clauses[]=['key'=>'_price','value'=>$filters['max_price'],'compare'=>'<=','type'=>'DECIMAL'];
if(!empty($filters['stock']))$clauses[]=['key'=>'_stock_status','value'=>$filters['stock'],'compare'=>'IN'];
if(!$clauses)return [];
return count($clauses)>1?array_merge(['relation'=>'AND'],$clauses):$clauses[0];
}

function khaghani_archive_order_query($query,$orderby){
switch($orderby){
case 'date':$query->set('orderby','date');$query->set('order','DESC');break;
case 'popularity':$query->set('meta_key','_total_sales');$query->set('orderby','meta_value_num');$query->set('order','DESC');break;
case 'rating':$query->set('meta_key','_wc_average_rating');$query->set('orderby','meta_value_num');$query->set('order','DESC');break;
case 'price':$query->set('meta_key','_price');$query->set('orderby','meta_value_num');$query->set('order','ASC');break;
case 'price-desc':$query->set('meta_key','_price');$query->set('orderby','meta_value_num');$query->set('order','DESC');break;
default:$query->set('orderby',['menu_order'=>'ASC','title'=>'ASC']);
}
}

function khaghani_is_product_catalog_query($query){
if(!$query instanceof WP_Query||!$query->is_main_query()||is_admin())return false;
$is_archive=$query->is_post_type_archive('product')||$query->is_tax(['product_cat','product_tag','product_brand']);
$post_type=$query->get('post_type');
$is_product_search=$query->is_search()&&in_array('product',(array)$post_type,true);
return $is_archive||$is_product_search;
}

function khaghani_filter_main_product_query($query){
if(!khaghani_is_product_catalog_query($query))return;
$filters=khaghani_parse_archive_filters($_GET);
$taxonomy=$query->is_tax(['product_cat','product_tag','product_brand'])?(string)$query->get('taxonomy'):'';
$base_term_id=0;
if($taxonomy){
$term=$query->get_queried_object();
if($term instanceof WP_Term)$base_term_id=(int)$term->term_id;
}
$skip_vehicle='product_brand'===$taxonomy;
$extra_tax=khaghani_archive_tax_query($filters,'',$base_term_id,$skip_vehicle);
if($extra_tax){
$tax_query=$query->get('tax_query');
$tax_query=is_array($tax_query)?$tax_query:[];
if(empty($tax_query))$tax_query=$extra_tax;
else{
$tax_query['relation']='AND';
$tax_query[]=$extra_tax;
}
$query->set('tax_query',$tax_query);
}
$extra_meta=khaghani_archive_meta_query($filters);
if($extra_meta){
$meta_query=$query->get('meta_query');
$meta_query=is_array($meta_query)?$meta_query:[];
if(empty($meta_query))$meta_query=$extra_meta;
else{$meta_query['relation']='AND';$meta_query[]=$extra_meta;}
$query->set('meta_query',$meta_query);
}
if($filters['sale']){
$sale_ids=function_exists('wc_get_product_ids_on_sale')?array_map('absint',wc_get_product_ids_on_sale()):[];
$query->set('post__in',$sale_ids?:[0]);
}
$query->set('post_status','publish');
$query->set('posts_per_page',max(1,(int)apply_filters('loop_shop_per_page',12)));
$query->set('paged',max(1,absint($query->get('paged')),$filters['paged']));
khaghani_archive_order_query($query,$filters['orderby']);
}
add_action('pre_get_posts','khaghani_filter_main_product_query',99);

function khaghani_archive_visibility_tax_query($tax_query){
if(!function_exists('wc_get_product_visibility_term_ids'))return $tax_query;
$visibility=wc_get_product_visibility_term_ids();
if(!empty($visibility['exclude-from-catalog']))$tax_query[]=['taxonomy'=>'product_visibility','field'=>'term_taxonomy_id','terms'=>[(int)$visibility['exclude-from-catalog']],'operator'=>'NOT IN'];
if('yes'===get_option('woocommerce_hide_out_of_stock_items')&&!empty($visibility['outofstock']))$tax_query[]=['taxonomy'=>'product_visibility','field'=>'term_taxonomy_id','terms'=>[(int)$visibility['outofstock']],'operator'=>'NOT IN'];
return $tax_query;
}

function khaghani_archive_query_args($filters,$base_taxonomy='',$base_term_id=0){
$per_page=max(1,(int)apply_filters('loop_shop_per_page',12));
$args=['post_type'=>'product','post_status'=>'publish','posts_per_page'=>$per_page,'paged'=>max(1,(int)$filters['paged']),'ignore_sticky_posts'=>true,'no_found_rows'=>false];
if($filters['search']!==''){$args['s']=$filters['search'];$args['khaghani_catalog_search']=true;}
$tax_query=khaghani_archive_tax_query($filters,$base_taxonomy,$base_term_id,'product_brand'===$base_taxonomy);
$tax_query=is_array($tax_query)&&$tax_query?[$tax_query]:[];
$tax_query=khaghani_archive_visibility_tax_query($tax_query);
if($tax_query){if(count($tax_query)>1)$tax_query=array_merge(['relation'=>'AND'],$tax_query);$args['tax_query']=$tax_query;}
$meta=khaghani_archive_meta_query($filters);
if($meta)$args['meta_query']=count($meta)>1&&isset($meta['relation'])?$meta:[$meta];
if($filters['sale'])$args['post__in']=function_exists('wc_get_product_ids_on_sale')?(wc_get_product_ids_on_sale()?:[0]):[0];
$order_query=new WP_Query();khaghani_archive_order_query($order_query,$filters['orderby']);
foreach(['orderby','order','meta_key'] as $key){$value=$order_query->get($key);if(null!==$value&&''!==$value)$args[$key]=$value;}
return $args;
}

function khaghani_get_archive_base(){
$term=get_queried_object();
if($term instanceof WP_Term&&in_array($term->taxonomy,['product_cat','product_tag','product_brand'],true)){
$url=get_term_link($term);
return ['taxonomy'=>$term->taxonomy,'term_id'=>(int)$term->term_id,'url'=>is_wp_error($url)?khaghani_vehicle_archive_url():$url];
}
if(is_search())return ['taxonomy'=>'','term_id'=>0,'url'=>home_url('/')];
return ['taxonomy'=>'','term_id'=>0,'url'=>khaghani_vehicle_archive_url()];
}

function khaghani_archive_filter_count($filters){
$count=count($filters['categories'])+count($filters['stock'])+count($filters['attributes']);
if($filters['sale'])$count++;
if(null!==$filters['min_price'])$count++;
if(null!==$filters['max_price'])$count++;
if($filters['vehicle'])$count++;
return $count;
}

function khaghani_get_archive_filter_chips($filters){
$chips=[];
foreach($filters['categories'] as $id){$term=get_term($id,'product_cat');if($term&&!is_wp_error($term))$chips[]=['key'=>'f_cat','value'=>(string)$id,'label'=>$term->name,'group'=>'دسته‌بندی'];}
foreach($filters['stock'] as $status)$chips[]=['key'=>'f_stock','value'=>$status,'label'=>'instock'===$status?'موجود':'ناموجود','group'=>'موجودی'];
if($filters['sale'])$chips[]=['key'=>'f_sale','value'=>'1','label'=>'فقط تخفیف‌دارها','group'=>'قیمت'];
if(null!==$filters['min_price'])$chips[]=['key'=>'min_price','value'=>'','label'=>'از '.number_format_i18n($filters['min_price']),'group'=>'قیمت'];
if(null!==$filters['max_price'])$chips[]=['key'=>'max_price','value'=>'','label'=>'تا '.number_format_i18n($filters['max_price']),'group'=>'قیمت'];
foreach($filters['attributes'] as $taxonomy=>$slugs){foreach($slugs as $slug){$term=get_term_by('slug',$slug,$taxonomy);$chips[]=['key'=>'f_attr','taxonomy'=>$taxonomy,'value'=>$slug,'label'=>$term instanceof WP_Term?$term->name:$slug,'group'=>wc_attribute_label($taxonomy)];}}
if($filters['vehicle']){$term=khaghani_is_vehicle_term($filters['vehicle']);if($term)$chips[]=['key'=>'vehicle','value'=>(string)$filters['vehicle'],'label'=>$term->name,'group'=>'خودرو'];}
return $chips;
}

function khaghani_archive_filter_chips_html($filters){
$chips=khaghani_get_archive_filter_chips($filters);
if(!$chips)return '';
ob_start(); ?>
<div class="kh-archive-active-filters" role="region" aria-label="فیلترهای فعال">
<?php foreach($chips as $chip): ?><button type="button" class="kh-archive-chip" data-filter-key="<?php echo esc_attr($chip['key']); ?>" data-filter-value="<?php echo esc_attr($chip['value']); ?>"<?php if(!empty($chip['taxonomy'])): ?> data-filter-taxonomy="<?php echo esc_attr($chip['taxonomy']); ?>"<?php endif; ?>><span><?php echo esc_html($chip['group']); ?>:</span> <?php echo esc_html($chip['label']); ?> <b aria-hidden="true">×</b></button><?php endforeach; ?>
<button type="button" class="kh-archive-clear-all" data-kh-clear-filters>پاک کردن فیلترها</button>
</div>
<?php return ob_get_clean();
}

function khaghani_archive_result_count_html($query,$per_page){
$total=(int)$query->found_posts;
$page=max(1,(int)$query->get('paged'));
$start=$total&&$query->post_count?($page-1)*$per_page+1:0;
$end=min($total,$page*$per_page);
return '<p class="kh-archive-result-count" role="status">'.esc_html(sprintf('نمایش %1$s تا %2$s از %3$s محصول',number_format_i18n($start),number_format_i18n($end),number_format_i18n($total))).'</p>';
}

function khaghani_archive_filter_url_args($filters){
$base_args=[];
if($filters['search']!=='')$base_args['s']=$filters['search'];
if($filters['search']!=='')$base_args['post_type']='product';
if($filters['vehicle'])$base_args['vehicle']=$filters['vehicle'];
if($filters['categories'])$base_args['f_cat']=implode(',',$filters['categories']);
if($filters['stock'])$base_args['f_stock']=implode(',',$filters['stock']);
if($filters['sale'])$base_args['f_sale']=1;
if(null!==$filters['min_price'])$base_args['min_price']=$filters['min_price'];
if(null!==$filters['max_price'])$base_args['max_price']=$filters['max_price'];
if('menu_order'!==$filters['orderby'])$base_args['orderby']=$filters['orderby'];
foreach($filters['attributes'] as $taxonomy=>$slugs)$base_args['f_attr'][$taxonomy]=implode(',',$slugs);
return $base_args;
}

function khaghani_archive_page_url($base_url,$filters,$page){
global $wp_rewrite;
$args=urlencode_deep(khaghani_archive_filter_url_args($filters));
if($page>1){
if($wp_rewrite->using_permalinks()&&$filters['search']===''&&!wp_parse_url($base_url,PHP_URL_QUERY)){
$base_url=user_trailingslashit(trailingslashit($base_url).$wp_rewrite->pagination_base.'/'.$page,'paged');
}else $args['paged']=$page;
}
return add_query_arg($args,$base_url);
}

function khaghani_archive_pagination_html($query,$base_url,$filters){
$total=(int)$query->max_num_pages;
if($total<2)return '';
$current=max(1,(int)$query->get('paged'));
$html='<nav class="kh-archive-pagination" aria-label="صفحه‌بندی محصولات">';
for($page=max(1,$current-2);$page<=min($total,$current+2);$page++){
$url=khaghani_archive_page_url($base_url,$filters,$page);
if($page===$current)$html.='<span class="page-numbers current" aria-current="page">'.esc_html(number_format_i18n($page)).'</span>';
else $html.='<a class="page-numbers" data-kh-page="'.esc_attr($page).'" href="'.esc_url($url).'">'.esc_html(number_format_i18n($page)).'</a>';
}
$html.='</nav>';
return $html;
}

function khaghani_ajax_filter_product_archive(){
check_ajax_referer('khaghani_product_archive','nonce');
$filters=khaghani_parse_archive_filters($_POST);
$base_taxonomy=isset($_POST['base_taxonomy'])?sanitize_key(wp_unslash($_POST['base_taxonomy'])):'';
$base_term_id=absint($_POST['base_term_id']??0);
if(!in_array($base_taxonomy,['','product_cat','product_tag','product_brand'],true)){$base_taxonomy='';$base_term_id=0;}
$term=$base_term_id&&taxonomy_exists($base_taxonomy)?get_term($base_term_id,$base_taxonomy):null;
if(!$term instanceof WP_Term){$base_taxonomy='';$base_term_id=0;}
$base_url=$term instanceof WP_Term?get_term_link($term):($filters['search']!==''?home_url('/'):khaghani_vehicle_archive_url());
if(is_wp_error($base_url))$base_url=khaghani_vehicle_archive_url();
$query=new WP_Query(khaghani_archive_query_args($filters,$base_taxonomy,$base_term_id));
$page=max(1,(int)$query->get('paged'));
if($page>1&&$page>(int)$query->max_num_pages)wp_send_json_error(['message'=>__('این صفحه از محصولات وجود ندارد.','khaghani-shop')],404);
$per_page=max(1,(int)$query->get('posts_per_page'));
ob_start();
if($query->have_posts())khaghani_render_product_cards(array_map('wc_get_product',$query->posts),'archive');
else echo khaghani_catalog_empty_html();
$products_html=ob_get_clean();
wp_send_json_success([
'products_html'=>$products_html,
'filters_html'=>khaghani_archive_filter_chips_html($filters),
'result_count_html'=>khaghani_archive_result_count_html($query,$per_page),
'pagination_html'=>khaghani_archive_pagination_html($query,$base_url,$filters),
'active_count'=>khaghani_archive_filter_count($filters),
'current_page'=>$page,
'page_url'=>khaghani_archive_page_url($base_url,$filters,$page),
]);
}
add_action('wp_ajax_khaghani_filter_product_archive','khaghani_ajax_filter_product_archive');
add_action('wp_ajax_nopriv_khaghani_filter_product_archive','khaghani_ajax_filter_product_archive');

function khaghani_enqueue_product_archive_assets(){
$is_archive=(function_exists('is_shop')&&is_shop())||(function_exists('is_product_taxonomy')&&is_product_taxonomy());
$is_product_search=is_search()&&in_array('product',(array)get_query_var('post_type'),true);
if(!$is_archive&&!$is_product_search)return;
$theme_dir=get_template_directory();$theme_uri=get_template_directory_uri();
$css='/assets/css/woocommerce-archive.css';$js='/assets/js/woocommerce-archive.js';
wp_enqueue_style('khaghani-woocommerce-archive',$theme_uri.$css, ['khaghani-main'],file_exists($theme_dir.$css)?filemtime($theme_dir.$css):wp_get_theme()->get('Version'));
wp_enqueue_script('khaghani-woocommerce-archive',$theme_uri.$js,['jquery'],file_exists($theme_dir.$js)?filemtime($theme_dir.$js):wp_get_theme()->get('Version'),true);
wp_localize_script('khaghani-woocommerce-archive','KhaghaniArchive',[
'ajaxUrl'=>admin_url('admin-ajax.php'),
'nonce'=>wp_create_nonce('khaghani_product_archive'),
'baseUrl'=>khaghani_get_archive_base()['url'],
'baseTaxonomy'=>khaghani_get_archive_base()['taxonomy'],
'baseTermId'=>khaghani_get_archive_base()['term_id'],
'initialPage'=>max(1,(int)get_query_var('paged')),
'vehicleTermsUrl'=>rest_url('khaghani/v1/vehicle-terms'),
'perPage'=>max(1,(int)apply_filters('loop_shop_per_page',12)),
'defaultOrder'=>'menu_order',
'error'=>khaghani_copy('shared','filter_error'),
'vehicleLoading'=>khaghani_copy('shared','vehicle_loading'),
'vehicleError'=>khaghani_copy('shared','vehicle_error'),
'vehicleEmpty'=>khaghani_copy('shared','vehicle_empty'),
'vehicleModel'=>khaghani_copy('shared','vehicle_choose_model')?:__('انتخاب مدل','khaghani-shop'),
'vehicleGenerations'=>khaghani_copy('shared','vehicle_all_generations')?:__('همه نسل‌های مدل','khaghani-shop'),
]);
if(function_exists('wp_script_is')&&wp_script_is('wc-add-to-cart','registered'))wp_enqueue_script('wc-add-to-cart');
}
add_action('wp_enqueue_scripts','khaghani_enqueue_product_archive_assets',30);
