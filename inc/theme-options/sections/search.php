<?php
defined('ABSPATH')||exit;

function khaghani_register_search_settings(){
add_settings_field('khaghani_search_suggestions','عبارت‌های پیشنهادی','khaghani_search_suggestions_field','khaghani-settings','khaghani_search',['label_for'=>'khaghani_search_suggestions']);
}

function khaghani_search_suggestions_field(){
$options=get_option('khaghani_options',[]);
$value=$options['search']['suggestions']??$options['hero']['search']['suggestions']??'';
?>
<input type="text" id="khaghani_search_suggestions" name="khaghani_options[search][suggestions]" value="<?php echo esc_attr($value); ?>" class="large-text" dir="rtl" placeholder="لنت ترمز سانتافه, کمک فنر اسپورتیج, چراغ جلو توسان">
<p class="description">عبارت‌ها را با کاما انگلیسی (,) از هم جدا کنید. ترتیب واردشده، ترتیب نمایش در سایت خواهد بود.</p>
<?php
}
