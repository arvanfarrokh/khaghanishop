<?php
defined('ABSPATH')||exit;

function khaghani_enqueue_mini_cart_assets(){
if(!function_exists('WC'))return;
$dir=get_template_directory();
$uri=get_template_directory_uri();
$script='/assets/js/mini-cart.js';
$style='/assets/css/mini-cart.css';
wp_enqueue_style('khaghani-mini-cart-style',$uri.$style,['khaghani-storefront'],file_exists($dir.$style)?filemtime($dir.$style):wp_get_theme()->get('Version'));
wp_enqueue_script('khaghani-mini-cart',$uri.$script,['jquery'],file_exists($dir.$script)?filemtime($dir.$script):wp_get_theme()->get('Version'),true);
if(wp_script_is('wc-cart-fragments','registered'))wp_enqueue_script('wc-cart-fragments');
wp_localize_script('khaghani-mini-cart','KhaghaniMiniCart',[
'ajaxUrl'=>class_exists('WC_AJAX')?WC_AJAX::get_endpoint('khaghani_update_mini_cart_item'):'',
'nonce'=>wp_create_nonce('khaghani_mini_cart'),
'errorMessage'=>khaghani_copy('shared','cart_update_error'),
'loadingMessage'=>khaghani_copy('shared','cart_update_loading'),
'successMessage'=>khaghani_copy('shared','cart_update_success'),
]);
}
add_action('wp_enqueue_scripts','khaghani_enqueue_mini_cart_assets',30);

function khaghani_cart_count_html(){
$count=function_exists('WC')&&WC()->cart?WC()->cart->get_cart_contents_count():0;
$count_text=esc_html(number_format_i18n($count));
return sprintf('<span class="kh-cart-count%s" aria-live="polite" aria-label="%s">%s</span>',$count?'':' is-empty',$count_text,$count_text);
}

function khaghani_cart_drawer_discount_total(){
if(!function_exists('WC')||!WC()->cart)return 0;
$cart=WC()->cart;
$discount=(float)$cart->get_discount_total();
if(method_exists($cart,'display_prices_including_tax')&&$cart->display_prices_including_tax())$discount+=(float)$cart->get_discount_tax();
foreach($cart->get_cart() as $cart_item){
$product=$cart_item['data']??null;
if(!$product instanceof WC_Product||!$product->is_on_sale())continue;
$regular_price=$product->get_regular_price();
$sale_price=$product->get_price();
if(''===$regular_price||''===$sale_price||!is_numeric($regular_price)||!is_numeric($sale_price)||(float)$regular_price<=(float)$sale_price)continue;
$regular_display=wc_get_price_to_display($product,['price'=>(float)$regular_price]);
$sale_display=wc_get_price_to_display($product,['price'=>(float)$sale_price]);
$discount+=max(0,$regular_display-$sale_display)*(float)($cart_item['quantity']??0);
}
return max(0,$discount);
}

function khaghani_cart_drawer_content_html(){
$cart=function_exists('WC')?WC()->cart:null;
$shop_url=function_exists('wc_get_page_permalink')?wc_get_page_permalink('shop'):home_url('/');
$visible_items=[];
if($cart&&!$cart->is_empty()){
foreach($cart->get_cart() as $cart_item_key=>$cart_item){
$product=apply_filters('woocommerce_cart_item_product',$cart_item['data']??null,$cart_item,$cart_item_key);
$visible=apply_filters('woocommerce_widget_cart_item_visible',true,$cart_item,$cart_item_key);
if($product instanceof WC_Product&&$product->exists()&&(float)($cart_item['quantity']??0)>0&&$visible)$visible_items[$cart_item_key]=[$cart_item,$product];
}
}
ob_start();
?>
<div class="kh-cart-drawer__content" data-kh-cart-content>
<?php do_action('woocommerce_before_mini_cart'); ?>
<?php if($visible_items): ?>
<div class="kh-cart-drawer__notice">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3.5 14.4 9l5.9.6-4.4 4 1.3 5.8-5.2-3-5.2 3 1.3-5.8-4.4-4L9.6 9 12 3.5Z"/><path d="m9.5 12.4 1.7 1.7 3.5-3.8"/></svg>
<span><?php echo esc_html(khaghani_copy('shared','cart_price_note')); ?></span>
</div>
<ul class="woocommerce-mini-cart cart_list product_list_widget kh-cart-drawer__items">
<?php
do_action('woocommerce_before_mini_cart_contents');
foreach($visible_items as $cart_item_key=>$item_data):
[$cart_item,$product]=$item_data;
$product_id=apply_filters('woocommerce_cart_item_product_id',$cart_item['product_id']??$product->get_id(),$cart_item,$cart_item_key);
$quantity=(float)$cart_item['quantity'];
$quantity_text=number_format_i18n($quantity);
$product_name=apply_filters('woocommerce_cart_item_name',$cart->get_item_product_name($cart_item,$product),$cart_item,$cart_item_key);
$thumbnail=apply_filters('woocommerce_cart_item_thumbnail',$product->get_image('woocommerce_thumbnail',['loading'=>'lazy','decoding'=>'async']),$cart_item,$cart_item_key);
$product_permalink=apply_filters('woocommerce_cart_item_permalink',$product->is_visible()?$product->get_permalink($cart_item):'',$cart_item,$cart_item_key);
$item_price=apply_filters('woocommerce_cart_item_price',$cart->get_product_price($product),$cart_item,$cart_item_key);
$line_subtotal=apply_filters('woocommerce_cart_item_subtotal',$cart->get_product_subtotal($product,$quantity),$cart_item,$cart_item_key);
$item_meta=wc_get_formatted_cart_item_data($cart_item,false,$product_name);
$regular_price=$product->get_regular_price();
$current_price=$product->get_price();
$has_sale_price=$product->is_on_sale()&&''!==$regular_price&&''!==$current_price&&is_numeric($regular_price)&&is_numeric($current_price)&&(float)$regular_price>(float)$current_price;
$regular_price_html=$has_sale_price?wc_price(wc_get_price_to_display($product,['price'=>(float)$regular_price])):'';
$minimum=max(1,(float)$product->get_min_purchase_quantity());
$maximum=(float)$product->get_max_purchase_quantity();
$remove_link=sprintf(
'<a role="button" href="%s" class="remove remove_from_cart_button kh-cart-drawer__remove" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" data-product_sku="%s" data-success_message="%s" data-kh-cart-remove><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m3 4v5m6-5v5"/></svg></a>',
esc_url(wc_get_cart_remove_url($cart_item_key)),
esc_attr(sprintf('حذف %s از سبد خرید',wp_strip_all_tags($product_name))),
esc_attr($product_id),
esc_attr($cart_item_key),
esc_attr($product->get_sku()),
esc_attr(sprintf('«%s» از سبد خرید حذف شد',wp_strip_all_tags($product_name)))
);
$remove_link=apply_filters('woocommerce_cart_item_remove_link',$remove_link,$cart_item_key);
?>
<li class="woocommerce-mini-cart-item mini_cart_item kh-cart-drawer__item" data-kh-cart-item data-kh-cart-item-key="<?php echo esc_attr($cart_item_key); ?>" data-min-quantity="<?php echo esc_attr(wc_format_decimal($minimum)); ?>" data-max-quantity="<?php echo $maximum>0?esc_attr(wc_format_decimal($maximum)):''; ?>">
<a class="kh-cart-drawer__image"<?php echo $product_permalink?' href="'.esc_url($product_permalink).'"':''; ?> aria-label="<?php echo esc_attr(wp_strip_all_tags($product_name)); ?>"><?php echo wp_kses_post($thumbnail); ?></a>
<div class="kh-cart-drawer__product">
<div class="kh-cart-drawer__product-heading">
<div class="kh-cart-drawer__name"><?php if($product_permalink): ?><a href="<?php echo esc_url($product_permalink); ?>"><?php echo wp_kses_post($product_name); ?></a><?php else: ?><span><?php echo wp_kses_post($product_name); ?></span><?php endif; ?></div>
<?php echo $remove_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php if($item_meta): ?><div class="kh-cart-drawer__meta"><?php echo wp_kses_post($item_meta); ?></div><?php endif; ?>
<div class="kh-cart-drawer__price-line">
<?php if($has_sale_price): ?><del class="kh-cart-drawer__regular-price" aria-label="قیمت پیش از تخفیف"><?php echo wp_kses_post($regular_price_html); ?></del><?php endif; ?>
<span class="kh-cart-drawer__unit-price"><?php echo wp_kses_post($item_price); ?></span>
</div>
<div class="kh-cart-drawer__product-bottom">
<div class="kh-cart-drawer__quantity" role="group" aria-label="<?php echo esc_attr(sprintf('تعداد %s',wp_strip_all_tags($product_name))); ?>">
<button type="button" data-kh-cart-quantity-action="increase" aria-label="<?php echo esc_attr(sprintf('افزایش تعداد %s',wp_strip_all_tags($product_name))); ?>" <?php disabled($maximum>0&&$quantity>=$maximum); ?>>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
</button>
<span class="kh-cart-drawer__quantity-value" data-kh-cart-quantity-value data-quantity="<?php echo esc_attr(wc_format_decimal($quantity)); ?>" aria-live="polite"><?php echo esc_html($quantity_text); ?></span>
<button type="button" data-kh-cart-quantity-action="decrease" aria-label="<?php echo esc_attr(sprintf('کاهش تعداد %s',wp_strip_all_tags($product_name))); ?>" <?php disabled($quantity<=$minimum); ?>>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
</button>
</div>
<div class="kh-cart-drawer__line-total"><span>جمع محصول</span><strong><?php echo wp_kses_post($line_subtotal); ?></strong></div>
</div>
</div>
</li>
<?php endforeach; ?>
<?php do_action('woocommerce_mini_cart_contents'); ?>
</ul>
<?php else: ?>
<div class="kh-cart-drawer__empty">
<span class="kh-cart-drawer__empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="10" cy="19" r="1"/><circle cx="18" cy="19" r="1"/></svg></span>
<strong><?php echo esc_html(khaghani_copy('shared','cart_empty_title')); ?></strong>
<span><?php echo esc_html(khaghani_copy('shared','cart_empty_tip')); ?></span>
<a href="<?php echo esc_url($shop_url?:home_url('/')); ?>" class="kh-cart-drawer__shop-link"><?php echo esc_html(khaghani_copy('shared','cart_browse')?:__('مشاهده محصولات','khaghani-shop')); ?></a>
</div>
<?php endif; ?>
<?php do_action('woocommerce_after_mini_cart'); ?>
</div>
<?php
return ob_get_clean();
}

function khaghani_cart_drawer_footer_html(){
$cart=function_exists('WC')?WC()->cart:null;
$has_items=$cart&&!$cart->is_empty();
$cart_url=function_exists('wc_get_cart_url')?wc_get_cart_url():home_url('/');
$checkout_url=function_exists('wc_get_checkout_url')?wc_get_checkout_url():$cart_url;
ob_start();
?>
<footer class="kh-cart-drawer__footer" data-kh-cart-drawer-footer<?php echo $has_items?'':' hidden'; ?>>
<?php if($has_items): ?>
<div class="kh-cart-drawer__summary" data-kh-cart-summary aria-label="جمع‌بندی سبد خرید">
<div class="kh-cart-drawer__summary-row"><span>جمع جزء</span><strong><?php echo wp_kses_post($cart->get_cart_subtotal()); ?></strong></div>
<div class="kh-cart-drawer__summary-row kh-cart-drawer__summary-row--discount"><span>جمع تخفیف</span><strong><bdi dir="ltr">−<?php echo wp_kses_post(wc_price(khaghani_cart_drawer_discount_total())); ?></bdi></strong></div>
<div class="kh-cart-drawer__summary-row kh-cart-drawer__summary-row--total"><span>مبلغ نهایی</span><strong><?php echo wp_kses_post($cart->get_total()); ?></strong></div>
</div>
<a class="kh-cart-drawer__checkout-link" href="<?php echo esc_url($checkout_url); ?>">
<span>سبد خرید و پرداخت</span>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg>
</a>
<?php endif; ?>
</footer>
<?php
return ob_get_clean();
}

function khaghani_cart_fragments($fragments){
if(!function_exists('WC')||!WC()->cart)return $fragments;
$fragments['.kh-cart-count']=khaghani_cart_count_html();
$fragments['[data-kh-cart-content]']=khaghani_cart_drawer_content_html();
$fragments['[data-kh-cart-drawer-footer]']=khaghani_cart_drawer_footer_html();
return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments','khaghani_cart_fragments');

function khaghani_ajax_update_mini_cart_item(){
check_ajax_referer('khaghani_mini_cart','security');
if(!function_exists('WC')||!WC()->cart||!class_exists('WC_AJAX'))wp_send_json_error(['message'=>'سبد خرید در دسترس نیست.'],400);
$cart_item_key=isset($_POST['cart_item_key'])?wc_clean(wp_unslash($_POST['cart_item_key'])):'';
$raw_quantity=isset($_POST['quantity'])?wp_unslash($_POST['quantity']):'';
if(!$cart_item_key||!is_numeric($raw_quantity))wp_send_json_error(['message'=>'اطلاعات تعداد معتبر نیست.'],400);
$cart=WC()->cart;
$cart_item=$cart->get_cart_item($cart_item_key);
if(!$cart_item||empty($cart_item['data'])||!$cart_item['data'] instanceof WC_Product)wp_send_json_error(['message'=>'این محصول در سبد خرید پیدا نشد.'],404);
$product=$cart_item['data'];
$quantity=(float)wc_stock_amount($raw_quantity);
$minimum=max(1,(float)$product->get_min_purchase_quantity());
$maximum=(float)$product->get_max_purchase_quantity();
if($quantity<$minimum||($maximum>0&&$quantity>$maximum))wp_send_json_error(['message'=>'تعداد انتخاب‌شده برای این محصول مجاز نیست.'],400);
if($product->managing_stock()&&!$product->has_enough_stock($quantity))wp_send_json_error(['message'=>'موجودی کافی برای این تعداد وجود ندارد.'],400);
$passed_validation=apply_filters('woocommerce_update_cart_validation',true,$cart_item_key,$cart_item,$quantity);
if(!$passed_validation)wp_send_json_error(['message'=>'این تعداد با شرایط خرید محصول سازگار نیست.'],400);
if(!$cart->set_quantity($cart_item_key,$quantity,true))wp_send_json_error(['message'=>'تعداد محصول به‌روزرسانی نشد.'],400);
WC_AJAX::get_refreshed_fragments();
}
add_action('wc_ajax_khaghani_update_mini_cart_item','khaghani_ajax_update_mini_cart_item');

function khaghani_render_cart_drawer(){
if(!function_exists('WC'))return;
?>
<div class="kh-cart-drawer-layer" data-kh-cart-layer hidden>
<button type="button" class="kh-cart-backdrop" data-kh-close-cart aria-label="بستن سبد خرید"></button>
<aside class="kh-cart-drawer" id="khaghani-cart-drawer" role="dialog" aria-modal="true" aria-labelledby="kh-cart-title" aria-hidden="true" tabindex="-1">
<header class="kh-cart-drawer__header">
<div class="kh-cart-drawer__heading">
<span class="kh-cart-drawer__heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 3h2l2.3 11.2a2 2 0 0 0 2 1.6h9.3a2 2 0 0 0 2-1.6L21 7H5"/></svg></span>
<h2 id="kh-cart-title"><?php echo esc_html(khaghani_copy('shared','cart_title')?:__('محصولات در سبد خرید شما','khaghani-shop')); ?></h2>
</div>
<button type="button" data-kh-close-cart class="kh-cart-drawer__close" aria-label="بستن سبد خرید"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
</header>
<p class="kh-cart-drawer__live" data-kh-cart-live aria-live="polite" aria-atomic="true"></p>
<?php echo khaghani_cart_drawer_content_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php echo khaghani_cart_drawer_footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</aside>
</div>
<?php
}
add_action('wp_footer','khaghani_render_cart_drawer',5);
