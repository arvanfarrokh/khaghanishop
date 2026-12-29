<?php
defined('ABSPATH')||exit;
$contact=khaghani_get_contact_info();
$contact_phone=trim((string)($contact['phone']??''));
$contact_phone_link=khaghani_get_phone_link($contact_phone);
global $product;
if(!$product||!is_a($product,'WC_Product'))return;

$product_id=$product->get_id();
$price_html=$product->get_price_html();
$categories=wc_get_product_category_list($product_id,'، ');
$vehicle=khaghani_get_product_vehicle_label($product_id);
$manufacturer=khaghani_get_product_manufacturer($product);
$sku=$product->get_sku();
$availability=$product->get_availability();
$stock_status=$product->get_stock_status();
$stock_class=['instock'=>'in-stock','onbackorder'=>'on-backorder','outofstock'=>'out-of-stock'][$stock_status]??'';
$stock_label=trim(wp_strip_all_tags($availability['availability']??''));
if(!$stock_label){
$stock_labels=['instock'=>__('موجود در انبار','khaghani-shop'),'onbackorder'=>__('قابل سفارش','khaghani-shop'),'outofstock'=>__('ناموجود','khaghani-shop')];
$stock_label=$stock_labels[$stock_status]??__('وضعیت موجودی ثبت نشده','khaghani-shop');
}
$short_description=apply_filters('woocommerce_short_description',$product->get_short_description());
$long_description=apply_filters('the_content',get_post_field('post_content',$product_id));
$attribute_rows=[];
$compatibility_rows=[];
foreach($product->get_attributes() as $attribute){
if(!is_object($attribute)||!method_exists($attribute,'get_name'))continue;
if(method_exists($attribute,'get_visible')&&!$attribute->get_visible())continue;
$name=$attribute->get_name();
$value=$product->get_attribute($name);
if($value==='')continue;
$label=wc_attribute_label($name,$product);
$row=['label'=>$label,'value'=>$value];
$attribute_rows[]=$row;
if(preg_match('/سازگار|خودرو|مدل|سال|fit|vehicle|compat|model|year/iu',$name.' '.$label))$compatibility_rows[]=$row;
}
if($vehicle)$compatibility_rows[]=['label'=>__('خودروی سازگار','khaghani-shop'),'value'=>$vehicle];
$spec_rows=[];
if($sku)$spec_rows[]=['label'=>__('کد محصول','khaghani-shop'),'value'=>$sku];
if($manufacturer)$spec_rows[]=['label'=>__('برند سازنده قطعه','khaghani-shop'),'value'=>$manufacturer];
if($vehicle)$spec_rows[]=['label'=>__('خودروی سازگار','khaghani-shop'),'value'=>$vehicle];
if($categories)$spec_rows[]=['label'=>__('دسته‌بندی','khaghani-shop'),'value'=>wp_strip_all_tags($categories)];
$spec_rows[]=['label'=>__('وضعیت موجودی','khaghani-shop'),'value'=>$stock_label];
foreach($attribute_rows as $row)$spec_rows[]=$row;
$reviews_enabled=function_exists('wc_review_ratings_enabled')&&wc_review_ratings_enabled()&&(comments_open($product_id)||$product->get_review_count()>0);
$tabs=['description'=>__('توضیحات محصول','khaghani-shop'),'specs'=>__('مشخصات محصول','khaghani-shop')];
if($compatibility_rows)$tabs['compatibility']=__('سازگاری خودرو','khaghani-shop');
if($reviews_enabled)$tabs['reviews']=sprintf(__('دیدگاه‌ها (%s)','khaghani-shop'),number_format_i18n($product->get_review_count()));
$active_tab=array_key_first($tabs);
$related_products=[];
if(function_exists('wc_get_related_products')){
foreach(wc_get_related_products($product_id,4,[$product_id]) as $related_id){
$related_product=wc_get_product($related_id);
if($related_product&&$related_product->is_visible())$related_products[]=$related_product;
}
}
$shop_url=wc_get_page_permalink('shop');
?>
<div class="kh-page">
<div class="kh-container">
<div id="product-<?php echo esc_attr($product_id); ?>" <?php wc_product_class('kh-product',$product); ?>>
<section class="kh-product-layout" aria-labelledby="kh-product-title">
<div class="kh-gallery">
<?php do_action('woocommerce_before_single_product_summary'); ?>
</div>
<div class="kh-product-info">
<?php if($categories): ?><div class="kh-categories"><?php echo wp_kses_post($categories); ?></div><?php endif; ?>
<h1 class="kh-title" id="kh-product-title"><?php echo esc_html($product->get_name()); ?></h1>
<div class="kh-meta">
<?php if($sku): ?><span><?php esc_html_e('کد محصول:','khaghani-shop'); ?> <strong><?php echo esc_html($sku); ?></strong></span><?php endif; ?>
<?php if($manufacturer): ?><span class="kh-brand"><?php esc_html_e('سازنده قطعه:','khaghani-shop'); ?> <strong><?php echo esc_html($manufacturer); ?></strong></span><?php endif; ?>
<?php if($vehicle): ?><span><?php esc_html_e('خودروی سازگار:','khaghani-shop'); ?> <strong><?php echo esc_html($vehicle); ?></strong></span><?php endif; ?>
<?php if($product->get_review_count()): ?><span class="kh-rating"><?php echo wp_kses_post(wc_get_rating_html($product->get_average_rating(),$product->get_rating_count())); ?><a href="#kh-reviews"><?php echo esc_html(sprintf(_n('%s دیدگاه','%s دیدگاه',$product->get_review_count(),'khaghani-shop'),number_format_i18n($product->get_review_count()))); ?></a></span><?php endif; ?>
</div>
<div class="kh-stock <?php echo esc_attr($stock_class); ?>"><span class="kh-stock-dot" aria-hidden="true"></span><span><?php echo esc_html($stock_label); ?></span></div>
<?php if($price_html): ?>
<div class="kh-price-box">
<div class="kh-price-label"><?php esc_html_e('قیمت محصول','khaghani-shop'); ?></div>
<div class="kh-price"><?php echo wp_kses_post($price_html); ?></div>
<?php if($product->is_on_sale()): ?><div class="price-note"><?php esc_html_e('قیمت فروش ویژه','khaghani-shop'); ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if($short_description): ?><div class="kh-description"><?php echo wp_kses_post($short_description); ?></div><?php endif; ?>
<?php if($attribute_rows): ?><div class="kh-features">
<?php foreach(array_slice($attribute_rows,0,3) as $row): ?>
<div class="kh-feature"><div class="kh-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg></div><div class="kh-feature-title"><?php echo esc_html($row['label']); ?></div><div class="kh-feature-desc"><?php echo esc_html($row['value']); ?></div></div>
<?php endforeach; ?>
</div><?php endif; ?>
<div class="kh-buy-area" id="khBuyArea">
<?php woocommerce_template_single_add_to_cart(); ?>
<?php if($contact_phone_link): ?><a class="kh-consult" href="<?php echo esc_url('tel:'.$contact_phone_link); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16.5v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 3.7 2 2 0 0 1 3.1 1.5h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L7 9.5a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2.1Z"/></svg><?php echo esc_html(khaghani_copy('shared','product_call')?:__('مشاوره و استعلام تلفنی','khaghani-shop')); ?></a><?php endif; ?>
</div>
<div class="kh-shipping"><div class="kh-shipping-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7 12 2l9 5v10l-9 5-9-5V7Z"/><path d="m3 7 9 5 9-5M12 12v10M7.5 4.5l9 5"/></svg></div><div><strong><?php echo esc_html(khaghani_copy('shared','product_shipping_title')); ?></strong><p><?php echo esc_html(khaghani_copy('shared','product_shipping_text')); ?></p></div></div>
<div class="kh-trust"><strong><?php echo esc_html(khaghani_copy('shared','product_guide_title')); ?></strong><p><?php echo esc_html(khaghani_copy('shared','product_guide_text')); ?></p></div>
<?php
$default_summary_callbacks=['woocommerce_template_single_title'=>5,'woocommerce_template_single_rating'=>10,'woocommerce_template_single_price'=>10,'woocommerce_template_single_excerpt'=>20,'woocommerce_template_single_add_to_cart'=>30,'woocommerce_template_single_meta'=>40,'woocommerce_template_single_sharing'=>50];
foreach($default_summary_callbacks as $callback=>$priority)remove_action('woocommerce_single_product_summary',$callback,$priority);
do_action('woocommerce_single_product_summary');
?>
</div>
</section>

<section class="kh-section" aria-labelledby="kh-product-details-title">
<h2 class="kh-section-title" id="kh-product-details-title"><?php echo esc_html(khaghani_copy('shared','product_details')?:__('اطلاعات محصول','khaghani-shop')); ?></h2>
<div class="kh-tabs" role="tablist" aria-label="<?php echo esc_attr(khaghani_copy('shared','product_details')?:__('اطلاعات محصول','khaghani-shop')); ?>">
<?php foreach($tabs as $tab_id=>$tab_label): ?><button class="kh-tab<?php echo $tab_id===$active_tab?' active':''; ?>" id="kh-tab-<?php echo esc_attr($tab_id); ?>" type="button" role="tab" aria-selected="<?php echo $tab_id===$active_tab?'true':'false'; ?>" aria-controls="kh-panel-<?php echo esc_attr($tab_id); ?>" tabindex="<?php echo $tab_id===$active_tab?'0':'-1'; ?>"><?php echo esc_html($tab_label); ?></button><?php endforeach; ?>
</div>
<div class="kh-tab-panel active" id="kh-panel-description" role="tabpanel" aria-labelledby="kh-tab-description">
<?php if($long_description): echo wp_kses_post($long_description); elseif($short_description): echo wp_kses_post($short_description); else: ?><p><?php echo esc_html(khaghani_copy('shared','product_missing_description')); ?></p><?php endif; ?>
</div>
<div class="kh-tab-panel" id="kh-panel-specs" role="tabpanel" aria-labelledby="kh-tab-specs" hidden><table class="kh-spec-table"><tbody>
<?php foreach($spec_rows as $row): ?><tr><td><?php echo esc_html($row['label']); ?></td><td><?php echo esc_html($row['value']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if($compatibility_rows): ?><div class="kh-tab-panel" id="kh-panel-compatibility" role="tabpanel" aria-labelledby="kh-tab-compatibility" hidden><table class="kh-spec-table"><tbody>
<?php foreach($compatibility_rows as $row): ?><tr><td><?php echo esc_html($row['label']); ?></td><td><?php echo esc_html($row['value']); ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php if($reviews_enabled): ?><div class="kh-tab-panel" id="kh-panel-reviews" role="tabpanel" aria-labelledby="kh-tab-reviews" hidden><?php echo '<span id="kh-reviews"></span>'; comments_template(); ?></div><?php endif; ?>
</section>

<?php if($related_products): ?><section class="kh-section" aria-labelledby="kh-related-title">
<h2 class="kh-section-title" id="kh-related-title"><?php echo esc_html(khaghani_copy('shared','product_related')?:__('محصولات مرتبط','khaghani-shop')); ?></h2>
<div class="kh-related-grid">
<?php foreach($related_products as $related_product): $related_id=$related_product->get_id(); ?>
<a href="<?php echo esc_url(get_permalink($related_id)); ?>" class="kh-related-card">
<div class="kh-related-image"><?php echo $related_product->get_image('woocommerce_thumbnail',['loading'=>'lazy','decoding'=>'async']); ?></div>
<div class="kh-related-title"><?php echo esc_html($related_product->get_name()); ?></div>
<div class="kh-related-price"><?php echo wp_kses_post($related_product->get_price_html()); ?></div>
</a>
<?php endforeach; ?>
</div>
<?php if($shop_url): ?><a href="<?php echo esc_url($shop_url); ?>" class="kh-view-all"><?php echo esc_html(khaghani_copy('shared','product_view_all')?:__('دیدن همه محصولات','khaghani-shop')); ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg></a><?php endif; ?>
</section><?php endif; ?>
<?php
remove_action('woocommerce_after_single_product_summary','woocommerce_output_product_data_tabs',10);
remove_action('woocommerce_after_single_product_summary','woocommerce_upsell_display',15);
remove_action('woocommerce_after_single_product_summary','woocommerce_output_related_products',20);
do_action('woocommerce_after_single_product_summary');
?>
</div>
</div>
<?php if($price_html): ?><div class="kh-mobile-buy"><div class="kh-mobile-price"><?php echo wp_kses_post($price_html); ?></div><button type="button" id="khMobileBuy"><?php esc_html_e('خرید محصول','khaghani-shop'); ?></button></div><?php endif; ?>
</div>
