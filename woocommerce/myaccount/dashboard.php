<?php
/** @version 4.4.0 */
defined('ABSPATH')||exit;

$kh_account_menu=wc_get_account_menu_items();
$kh_orders_url=isset($kh_account_menu['orders'])?wc_get_account_endpoint_url('orders'):'';
$kh_recent_orders=$kh_orders_url&&$current_user->ID?wc_get_orders([
    'customer_id'=>$current_user->ID,
    'limit'=>3,
    'orderby'=>'date',
    'order'=>'DESC',
    'status'=>array_keys(wc_get_order_statuses()),
]):[];
$kh_shortcuts=array_intersect_key($kh_account_menu,array_flip(['edit-account','edit-address','downloads','payment-methods']));
?>
<div class="kh-account-dashboard">
    <div class="kh-account-welcome">
        <h3><?php printf(esc_html__('خوش آمدید، %s','khaghani-shop'),'<bdi>'.esc_html($current_user->display_name).'</bdi>'); ?></h3>
        <p><?php esc_html_e('سفارش‌ها، نشانی‌ها و اطلاعات حساب خود را از اینجا مدیریت کنید.','khaghani-shop'); ?></p>
    </div>
    <?php if($kh_orders_url): ?>
        <section class="kh-account-card" aria-labelledby="kh-account-recent">
            <div class="kh-account-card__head">
                <h3 id="kh-account-recent"><?php esc_html_e('سفارش‌های اخیر','khaghani-shop'); ?></h3>
                <a href="<?php echo esc_url($kh_orders_url); ?>"><?php esc_html_e('همه سفارش‌ها','khaghani-shop'); ?></a>
            </div>
            <?php if($kh_recent_orders): ?>
                <ul class="kh-account-orders">
                    <?php foreach($kh_recent_orders as $kh_order): $kh_date=$kh_order->get_date_created(); ?>
                        <li>
                            <div class="kh-account-orders__reference">
                                <a href="<?php echo esc_url($kh_order->get_view_order_url()); ?>">
                                    <?php printf(esc_html__('سفارش %s','khaghani-shop'),'<bdi>#'.esc_html($kh_order->get_order_number()).'</bdi>'); ?>
                                </a>
                                <?php if($kh_date): ?>
                                    <time datetime="<?php echo esc_attr($kh_date->date('c')); ?>"><?php echo esc_html(wc_format_datetime($kh_date)); ?></time>
                                <?php endif; ?>
                            </div>
                            <span class="kh-account-status kh-account-status--<?php echo esc_attr(khaghani_account_order_tone($kh_order->get_status())); ?>"><?php echo esc_html(wc_get_order_status_name($kh_order->get_status())); ?></span>
                            <strong><?php echo wp_kses_post($kh_order->get_formatted_order_total()); ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="kh-account-empty">
                    <?php echo khaghani_account_icon('orders'); ?>
                    <strong><?php esc_html_e('هنوز سفارشی ثبت نکرده‌اید.','khaghani-shop'); ?></strong>
                    <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php esc_html_e('مشاهده محصولات','khaghani-shop'); ?></a>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if($kh_shortcuts): ?>
        <section class="kh-account-card" aria-labelledby="kh-account-shortcuts">
            <div class="kh-account-card__head"><h3 id="kh-account-shortcuts"><?php esc_html_e('دسترسی سریع','khaghani-shop'); ?></h3></div>
            <ul class="kh-account-shortcuts">
                <?php foreach($kh_shortcuts as $kh_endpoint=>$kh_label): ?>
                    <li><a href="<?php echo esc_url(wc_get_account_endpoint_url($kh_endpoint)); ?>">
                        <?php echo khaghani_account_icon($kh_endpoint); ?>
                        <span><?php echo esc_html($kh_label); ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
<?php
do_action('woocommerce_account_dashboard');
do_action('woocommerce_before_my_account');
do_action('woocommerce_after_my_account');
