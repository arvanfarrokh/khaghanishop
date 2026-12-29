<?php
defined('ABSPATH')||exit;
$contact=khaghani_get_contact_info();
$phone=$contact['phone']??'';
$tel=khaghani_get_phone_link($phone);
$locations=khaghani_get_store_locations();
$logo_id=get_theme_mod('custom_logo');
$site_name=trim((string)get_bloginfo('name'));
$cart_url=function_exists('wc_get_cart_url')?wc_get_cart_url():home_url('/');
$cart_count=function_exists('WC')&&WC()->cart?WC()->cart->get_cart_contents_count():0;
$has_primary_menu=has_nav_menu('primary');
?>
<header class="site-header site-header-1">
<div class="container">
<div class="header-top">
<a href="<?php echo esc_url(home_url('/')); ?>" class="brand-logo" aria-label="<?php echo esc_attr($site_name?:'خاقانی شاپ'); ?>">
<?php if($logo_id&&wp_attachment_is_image($logo_id)): ?>
<?php echo wp_get_attachment_image($logo_id,'full',false,['class'=>'custom-logo','loading'=>'eager','fetchpriority'=>'high','decoding'=>'async']); ?>
<?php else: ?>
<span class="brand-logo-fallback" aria-hidden="true"><?php echo esc_html($site_name?:'خاقانی شاپ'); ?></span>
<?php endif; ?>
</a>
<div class="header-search khaghani-live-search">
<form class="header-search-form" id="khaghani-header-search-form" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
<input type="search" id="topSearchInput" name="s" autocomplete="off" placeholder="<?php echo esc_attr(khaghani_copy('shared','search_placeholder')); ?>" aria-label="جستجوی محصولات" aria-controls="khaghani-header-search-results" aria-expanded="false">
<input type="hidden" name="post_type" value="product">
<?php $vehicle_id=khaghani_current_vehicle_id(); if($vehicle_id): ?><input type="hidden" name="vehicle" value="<?php echo esc_attr($vehicle_id); ?>"><?php endif; ?>
<button type="submit" class="search-btn" aria-label="جستجو">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
</button>
</form>
<div class="header-search-results" id="khaghani-header-search-results" aria-hidden="true">
<div class="header-search-results-inner" aria-live="polite"></div>
</div>
</div>
<div class="header-actions">
<button type="button" class="kh-nav-toggle" data-kh-nav-toggle aria-controls="khaghani-site-nav" aria-expanded="false" aria-label="باز کردن منوی اصلی">
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
</button>
<?php if($locations): ?>
<button type="button" class="kh-location-trigger" data-kh-location-open aria-controls="kh-location-dialog" aria-expanded="false" aria-label="نمایش نشانی فروشگاه">
<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
</button>
<?php endif; ?>
<?php if($phone&&$tel): ?>
<a href="<?php echo esc_url('tel:'.$tel); ?>" class="call-btn" aria-label="<?php esc_attr_e('تماس با فروشگاه','khaghani-shop'); ?>">
<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
<span><?php echo esc_html($phone); ?></span>
</a>
<?php endif; ?>
<div class="kh-header-shop-actions" data-kh-header-shop-actions>
<?php if(function_exists('wc_get_page_id')&&wc_get_page_id('myaccount')>0): ?>
<a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" class="kh-account-link" aria-label="<?php esc_attr_e('حساب کاربری','khaghani-shop'); ?>">
<?php echo khaghani_account_icon('edit-account'); ?>
<span class="kh-header-shop-label"><?php esc_html_e('حساب کاربری','khaghani-shop'); ?></span>
</a>
<?php endif; ?>
<a href="<?php echo esc_url($cart_url); ?>" class="cart-btn" data-kh-open-cart aria-controls="khaghani-cart-drawer" aria-expanded="false" aria-label="سبد خرید">
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
<span class="kh-header-shop-label"><?php esc_html_e('سبد خرید','khaghani-shop'); ?></span>
<span class="cart-badge kh-cart-count<?php echo $cart_count?'':' is-empty'; ?>" aria-live="polite" aria-label="<?php echo esc_attr(number_format_i18n($cart_count)); ?>"><?php echo esc_html(number_format_i18n($cart_count)); ?></span>
</a>
</div>
</div>
</div>
</div>
<?php if($locations): ?>
<dialog class="kh-location-dialog" id="kh-location-dialog" aria-labelledby="kh-location-title" data-kh-location-dialog>
<div class="kh-location-dialog__panel">
<button type="button" class="kh-location-dialog__close" data-kh-location-close aria-label="بستن پنجره">×</button>
<p class="kh-location-dialog__eyebrow"><?php echo esc_html($site_name); ?></p>
<h2 id="kh-location-title"><?php echo esc_html(khaghani_copy('shared','nav_location_title')?:__('نشانی فروشگاه','khaghani-shop')); ?></h2>
<p class="kh-location-dialog__status" data-kh-location-status aria-live="polite"><?php echo esc_html(khaghani_copy('shared','nav_location_tip')); ?></p>
<ul class="kh-location-list">
<?php foreach($locations as $location): $location_id=substr(md5($location['name'].'|'.$location['address']),0,12); ?>
<li class="kh-location-list__item" data-kh-location-item data-location-id="<?php echo esc_attr($location_id); ?>" data-location-name="<?php echo esc_attr($location['name']); ?>">
<strong><?php echo esc_html($location['name']); ?></strong>
<p><?php echo esc_html($location['address']); ?></p>
<span class="kh-location-list__selected" data-kh-location-selected hidden><?php echo esc_html(khaghani_copy('shared','nav_location_chosen')); ?></span>
<div class="kh-location-list__actions">
<?php if($location['map_url']): ?><a href="<?php echo esc_url($location['map_url']); ?>" target="_blank" rel="noopener noreferrer">مشاهده روی نقشه <span aria-hidden="true">↗</span></a><?php endif; ?>
<button type="button" data-kh-location-select aria-pressed="false"><?php echo esc_html(khaghani_copy('shared','nav_location_choose')?:__('انتخاب این نشانی','khaghani-shop')); ?></button>
</div>
</li>
<?php endforeach; ?>
</ul>
</div>
</dialog>
<?php endif; ?>
<nav class="site-nav<?php echo $has_primary_menu?'':' site-nav--mobile-only'; ?>" id="khaghani-site-nav" data-kh-site-nav aria-label="<?php esc_attr_e('منوی اصلی','khaghani-shop'); ?>" aria-hidden="true" inert>
<div class="kh-nav-panel container">
<div class="kh-nav-panel__header">
<div><span class="kh-nav-panel__eyebrow"><?php echo esc_html($site_name); ?></span><strong><?php echo esc_html(khaghani_copy('shared','nav_panel_title')?:__('دسته‌بندی‌ها و دسترسی سریع','khaghani-shop')); ?></strong></div>
<button type="button" class="kh-nav-panel__close" data-kh-nav-close aria-label="بستن منوی اصلی"><span aria-hidden="true">×</span></button>
</div>
<div class="kh-nav-panel__actions" data-kh-nav-actions-slot></div>
<?php if($has_primary_menu): ?>
<?php
wp_nav_menu([
'theme_location'=>'primary',
'container'=>false,
'menu_id'=>'khaghani-primary-menu',
'menu_class'=>'nav-list kh-mega-menu',
'fallback_cb'=>false,
'depth'=>0
]);
?>
<?php khaghani_mega_menu_render_panels(); ?>
<?php endif; ?>
</div>
</nav>
</header>
