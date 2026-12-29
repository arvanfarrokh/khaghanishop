<?php
defined('ABSPATH')||exit;
$filters=isset($args['filters'])&&is_array($args['filters'])?$args['filters']:khaghani_parse_archive_filters();
$base=isset($args['base'])&&is_array($args['base'])?$args['base']:khaghani_get_archive_base();
$default_category=absint(get_option('default_product_cat'));
$categories=get_terms(['taxonomy'=>'product_cat','hide_empty'=>true,'exclude'=>$default_category?[$default_category]:[],'orderby'=>'name','order'=>'ASC']);
$children=[];
if(!is_wp_error($categories))foreach($categories as $category)$children[(int)$category->parent][]=$category;
$render_categories=function($parent_id,$depth=0)use(&$render_categories,$children,$filters){
foreach($children[(int)$parent_id]??[] as $category){
$id=(int)$category->term_id;
?><li class="kh-filter-category-item kh-filter-category-item--depth-<?php echo esc_attr(min(3,$depth)); ?>"><label><input type="checkbox" name="f_cat[]" value="<?php echo esc_attr($id); ?>" <?php checked(in_array($id,$filters['categories'],true)); ?>><span><?php echo esc_html($category->name); ?></span><small><?php echo esc_html(number_format_i18n($category->count)); ?></small></label><?php if(!empty($children[$id])):?><ul><?php $render_categories($id,$depth+1); ?></ul><?php endif; ?></li><?php
}
};
$manufacturer_taxonomies=khaghani_manufacturer_attribute_taxonomies();
$all_attributes=function_exists('wc_get_attribute_taxonomies')?(array)wc_get_attribute_taxonomies():[];
$attribute_groups=[];
foreach($all_attributes as $attribute){
$taxonomy=wc_attribute_taxonomy_name((string)($attribute->attribute_name??''));
if(!$taxonomy||!taxonomy_exists($taxonomy)||!is_object_in_taxonomy('product',$taxonomy))continue;
if(preg_match('/vehicle|car|model|generation|fitment|خودرو|مدل|نسل|سازگار/iu',$taxonomy.' '.($attribute->attribute_label??'')))continue;
$terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>true,'number'=>12,'orderby'=>'name','order'=>'ASC']);
if(!is_wp_error($terms)&&$terms)$attribute_groups[$taxonomy]=['label'=>wc_attribute_label($taxonomy),'terms'=>$terms];
}
?>
<button type="button" class="kh-shop-filter-backdrop" data-kh-close-filters aria-label="بستن فیلترها" hidden></button>
<aside class="kh-shop-filter-sidebar" id="kh-shop-filter-sidebar" aria-labelledby="kh-shop-filter-title" data-kh-filter-sidebar>
<div class="kh-shop-filter-sidebar__header"><h2 id="kh-shop-filter-title"><?php echo esc_html(khaghani_copy('shared','filter_title')?:__('فیلتر محصولات','khaghani-shop')); ?></h2><button type="button" class="kh-shop-filter-close" data-kh-close-filters aria-label="بستن فیلترها">×</button></div>
<?php get_template_part('template-parts/woocommerce/vehicle-tree', null, ['filters' => $filters, 'base' => $base]); ?>
<form id="kh-shop-filter-form" class="kh-shop-filter-form" method="get" action="<?php echo esc_url($base['url']); ?>">
<?php if($filters['search']!==''): ?><input type="hidden" name="s" value="<?php echo esc_attr($filters['search']); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
<?php if($filters['vehicle']): ?><input type="hidden" name="vehicle" value="<?php echo esc_attr($filters['vehicle']); ?>"><?php endif; ?>
<details class="kh-filter-group" open><summary>دسته‌بندی قطعات</summary><?php if(!is_wp_error($categories)&&$categories): ?><ul class="kh-filter-category-tree"><?php $render_categories(0); ?></ul><?php else: ?><p class="kh-filter-empty"><?php echo esc_html(khaghani_copy('shared','filter_no_categories')); ?></p><?php endif; ?></details>
<details class="kh-filter-group" open><summary>محدوده قیمت</summary><div class="kh-filter-price-fields"><label><span>از</span><input type="number" name="min_price" min="0" value="<?php echo null!==$filters['min_price']?esc_attr((string)$filters['min_price']):''; ?>" placeholder="حداقل قیمت"></label><label><span>تا</span><input type="number" name="max_price" min="0" value="<?php echo null!==$filters['max_price']?esc_attr((string)$filters['max_price']):''; ?>" placeholder="حداکثر قیمت"></label></div></details>
<details class="kh-filter-group" open><summary>وضعیت موجودی</summary><ul class="kh-filter-options">
<li><label><input type="checkbox" name="f_stock[]" value="instock" <?php checked(in_array('instock',$filters['stock'],true)); ?>><span>موجود</span></label></li>
<li><label><input type="checkbox" name="f_stock[]" value="outofstock" <?php checked(in_array('outofstock',$filters['stock'],true)); ?>><span>ناموجود</span></label></li>
<li><label><input type="checkbox" name="f_sale[]" value="1" <?php checked($filters['sale']); ?>><span>فقط کالاهای تخفیف‌دار</span></label></li>
</ul></details>
<?php if($manufacturer_taxonomies): ?><details class="kh-filter-group" open><summary>برند سازنده قطعه</summary><?php foreach($manufacturer_taxonomies as $taxonomy): $terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>true,'number'=>30,'orderby'=>'name','order'=>'ASC']); if(is_wp_error($terms)||!$terms)continue; ?><ul class="kh-filter-options"><?php foreach($terms as $term): ?><li><label><input type="checkbox" name="f_attr[<?php echo esc_attr($taxonomy); ?>][]" value="<?php echo esc_attr($term->slug); ?>" <?php checked(in_array($term->slug,$filters['attributes'][$taxonomy]??[],true)); ?>><span><?php echo esc_html($term->name); ?></span><small><?php echo esc_html(number_format_i18n($term->count)); ?></small></label></li><?php endforeach; ?></ul><?php endforeach; ?></details><?php endif; ?>
<?php foreach($attribute_groups as $taxonomy=>$group): if(in_array($taxonomy,$manufacturer_taxonomies,true))continue; ?><details class="kh-filter-group"><summary><?php echo esc_html($group['label']); ?></summary><ul class="kh-filter-options"><?php foreach($group['terms'] as $term): ?><li><label><input type="checkbox" name="f_attr[<?php echo esc_attr($taxonomy); ?>][]" value="<?php echo esc_attr($term->slug); ?>" <?php checked(in_array($term->slug,$filters['attributes'][$taxonomy]??[],true)); ?>><span><?php echo esc_html($term->name); ?></span></label></li><?php endforeach; ?></ul></details><?php endforeach; ?>
<div class="kh-shop-filter-actions"><button type="submit" class="kh-shop-filter-apply"><?php echo esc_html(khaghani_copy('shared','filter_apply')?:__('اعمال فیلترها','khaghani-shop')); ?></button><button type="button" class="kh-shop-filter-reset" data-kh-clear-filters><?php echo esc_html(khaghani_copy('shared','filter_clear')?:__('پاک کردن فیلترها','khaghani-shop')); ?></button></div>
</form>
</aside>
