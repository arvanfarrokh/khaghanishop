<?php
/** @version 3.5.0 */
defined('ABSPATH')||exit;

$kh_account_query=WC()->query;
$kh_account_endpoint=$kh_account_query?$kh_account_query->get_current_endpoint():'';
$kh_account_title=$kh_account_endpoint?$kh_account_query->get_endpoint_title($kh_account_endpoint):'';
if(!$kh_account_title){
    $kh_account_menu=wc_get_account_menu_items();
    $kh_account_title=$kh_account_menu[$kh_account_endpoint]??$kh_account_menu['dashboard']??__('حساب کاربری','khaghani-shop');
}
?>
<div class="kh-account" data-kh-account>
    <button class="kh-account__toggle" type="button" aria-expanded="true" aria-controls="kh-account-sidebar" hidden>
        <?php echo khaghani_account_icon('menu'); ?>
        <span><?php esc_html_e('منوی حساب کاربری','khaghani-shop'); ?></span>
    </button>
    <aside class="kh-account__sidebar kh-account-card" id="kh-account-sidebar">
        <?php do_action('woocommerce_account_navigation'); ?>
    </aside>
    <section class="kh-account__content woocommerce-MyAccount-content" aria-labelledby="kh-account-title">
        <header class="kh-account__heading">
            <p><?php esc_html_e('حساب کاربری','khaghani-shop'); ?></p>
            <h2 id="kh-account-title"><?php echo esc_html($kh_account_title); ?></h2>
        </header>
        <?php do_action('woocommerce_account_content'); ?>
    </section>
</div>
