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
<p class="description">این شماره در هدر، صفحه تماس و دکمه تماس سریع موبایل استفاده می‌شود.</p>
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
