<?php
defined('ABSPATH')||exit;

function khaghani_register_header_1_settings(){
add_settings_field(
'khaghani_header_1_phone',
'شماره تلفن دکمه تماس',
'khaghani_header_1_phone_field',
'khaghani-settings',
'khaghani_header_1',
['label_for'=>'khaghani_header_1_phone']
);
add_settings_field(
'khaghani_header_1_phone_menu',
'منوی شماره‌های تماس',
'khaghani_header_1_phone_menu_field',
'khaghani-settings',
'khaghani_header_1',
['label_for'=>'khaghani_header_1_phone_menu']
);
add_settings_field('khaghani_header_1_address','نشانی فروشگاه','khaghani_header_1_address_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_address']);
add_settings_field('khaghani_header_1_locations','نشانی شعبه‌ها','khaghani_header_1_locations_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_locations']);
add_settings_field('khaghani_header_1_map_url','پیوند معتبر نقشه (اختیاری)','khaghani_header_1_map_url_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_map_url']);
add_settings_field('khaghani_header_1_email','ایمیل فروشگاه','khaghani_header_1_email_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_email']);
add_settings_field('khaghani_header_1_hours','ساعات پاسخ‌گویی','khaghani_header_1_hours_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_hours']);
add_settings_field('khaghani_header_1_instagram','پیوند اینستاگرام (اختیاری)','khaghani_header_1_instagram_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_instagram']);
add_settings_field('khaghani_header_1_whatsapp','پیوند واتساپ (اختیاری)','khaghani_header_1_whatsapp_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_whatsapp']);
}

function khaghani_header_1_phone_field(){
$contact=khaghani_get_contact_info();
$value=$contact['phone']??'';
?>
<input type="tel" id="khaghani_header_1_phone" name="khaghani_options[header_1][phone]" value="<?php echo esc_attr($value); ?>" class="regular-text" dir="ltr" placeholder="09127095231">
<p class="description">این شماره در هدر، دکمه تماس سریع موبایل و به‌عنوان شماره جایگزین (در صورت انتخاب نشدن منوی تلفن) در فوتر و صفحه تماس استفاده می‌شود.</p>
<?php
}

function khaghani_header_1_phone_menu_field(){
$selected=khaghani_get_phone_menu_id();
$menus=wp_get_nav_menus(['orderby'=>'name']);
if(!is_array($menus))$menus=[];
$menus_url=admin_url('nav-menus.php');
$valid_items=$selected?khaghani_get_telephone_menu_items(false):[];
?>
<select id="khaghani_header_1_phone_menu" name="khaghani_options[header_1][phone_menu]" class="regular-text">
    <option value="0"<?php selected($selected,0); ?>><?php esc_html_e('— انتخاب نشده (استفاده از شماره تلفن پیش‌فرض) —','khaghani-shop'); ?></option>
    <?php foreach($menus as $menu): if(!$menu instanceof WP_Term)continue; ?>
        <option value="<?php echo esc_attr((string)$menu->term_id); ?>"<?php selected($selected,(int)$menu->term_id); ?>><?php echo esc_html($menu->name); ?></option>
    <?php endforeach; ?>
</select>
<p class="description">
    <?php esc_html_e('یک فهرست وردپرس با پیوندهای دلخواه از نوع','khaghani-shop'); ?>
    <code dir="ltr">tel:031XXXXXXXX</code>
    <?php esc_html_e('و عنوان‌های دلخواه (مانند دفتر مرکزی، مدیر فروش، پشتیبانی) در','khaghani-shop'); ?>
    <a href="<?php echo esc_url($menus_url); ?>"><?php esc_html_e('نمایش ← فهرست‌ها','khaghani-shop'); ?></a>
    <?php esc_html_e('بسازید و اینجا انتخاب کنید تا به‌صورت هماهنگ در فوتر و صفحه تماس نمایش داده شود. فقط پیوندهای معتبر tel: نمایش داده می‌شوند.','khaghani-shop'); ?>
</p>
<?php if($selected>0&&!$valid_items): ?>
    <p class="description"><?php esc_html_e('هشدار: فهرست انتخاب‌شده در حال حاضر هیچ پیوند معتبر tel: ندارد؛ تا زمان افزودن شماره معتبر، شماره تلفن پیش‌فرض نمایش داده می‌شود.','khaghani-shop'); ?></p>
<?php endif; ?>
<?php
}

function khaghani_header_1_address_field(){
$contact=khaghani_get_contact_info();
?><textarea id="khaghani_header_1_address" name="khaghani_options[header_1][address]" rows="3" class="large-text"><?php echo esc_textarea($contact['address']??''); ?></textarea><?php
}
function khaghani_header_1_locations_field(){
$contact=khaghani_get_contact_info();
?><textarea id="khaghani_header_1_locations" name="khaghani_options[header_1][locations]" rows="5" class="large-text" dir="rtl"><?php echo esc_textarea($contact['locations']??''); ?></textarea><p class="description">هر شعبه را در یک خط وارد کنید: نام شعبه | نشانی | پیوند نقشه (پیوند اختیاری و فقط http/https). اگر خالی باشد، نشانی فروشگاه بالا نمایش داده می‌شود.</p><?php
}
function khaghani_header_1_map_url_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_map_url" name="khaghani_options[header_1][map_url]" value="<?php echo esc_attr($contact['map_url']??''); ?>" class="large-text" dir="ltr" placeholder="https://maps.google.com/..."><p class="description">فقط در صورت وارد کردن پیوند معتبر، نشانی به نقشه متصل می‌شود.</p><?php
}
function khaghani_header_1_email_field(){
$contact=khaghani_get_contact_info();
?><input type="email" id="khaghani_header_1_email" name="khaghani_options[header_1][email]" value="<?php echo esc_attr($contact['email']??''); ?>" class="regular-text" dir="ltr"><?php
}
function khaghani_header_1_hours_field(){
$contact=khaghani_get_contact_info();
?><input type="text" id="khaghani_header_1_hours" name="khaghani_options[header_1][hours]" value="<?php echo esc_attr($contact['hours']??''); ?>" class="large-text"><?php
}
function khaghani_header_1_instagram_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_instagram" name="khaghani_options[header_1][instagram_url]" value="<?php echo esc_attr($contact['instagram_url']??''); ?>" class="large-text" dir="ltr"><?php
}
function khaghani_header_1_whatsapp_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_whatsapp" name="khaghani_options[header_1][whatsapp_url]" value="<?php echo esc_attr($contact['whatsapp_url']??''); ?>" class="large-text" dir="ltr"><?php
}
