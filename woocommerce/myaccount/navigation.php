<?php
/** @version 9.3.0 */
defined('ABSPATH')||exit;

$kh_account_user=wp_get_current_user();
$kh_account_phone=get_user_meta($kh_account_user->ID,'billing_phone',true);
$kh_account_menu=wc_get_account_menu_items();

do_action('woocommerce_before_account_navigation');
?>
<div class="kh-account-profile">
    <span class="kh-account-profile__icon"><?php echo khaghani_account_icon('edit-account'); ?></span>
    <div class="kh-account-profile__details">
        <strong><bdi><?php echo esc_html($kh_account_user->display_name); ?></bdi></strong>
        <span dir="ltr"><?php echo esc_html($kh_account_phone?:$kh_account_user->user_email); ?></span>
        <?php if(isset($kh_account_menu['edit-account'])): ?>
            <a href="<?php echo esc_url(wc_get_account_endpoint_url('edit-account')); ?>"><?php esc_html_e('ویرایش حساب','khaghani-shop'); ?></a>
        <?php endif; ?>
    </div>
</div>
<nav class="woocommerce-MyAccount-navigation kh-account-nav" aria-label="<?php esc_attr_e('صفحه‌های حساب کاربری','khaghani-shop'); ?>">
    <ul>
        <?php foreach($kh_account_menu as $kh_endpoint=>$kh_label): ?>
            <li class="<?php echo esc_attr(wc_get_account_menu_item_classes($kh_endpoint)); ?>">
                <a href="<?php echo esc_url(wc_get_account_endpoint_url($kh_endpoint)); ?>" <?php echo wc_is_current_account_menu_item($kh_endpoint)?'aria-current="page"':''; ?>>
                    <?php echo khaghani_account_icon($kh_endpoint); ?>
                    <span><?php echo esc_html($kh_label); ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
<?php do_action('woocommerce_after_account_navigation'); ?>
