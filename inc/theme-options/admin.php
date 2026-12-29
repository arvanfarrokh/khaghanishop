<?php
defined('ABSPATH')||exit;

require_once __DIR__.'/sections/header-1.php';
require_once __DIR__.'/sections/hero.php';
require_once __DIR__.'/sections/search.php';

function khaghani_admin_menu(){
    add_menu_page('تنظیمات قالب خاقانی‌شاپ','تنظیمات قالب','manage_options','khaghani-settings','khaghani_settings_page','dashicons-admin-customizer',61);
    $legacy=add_submenu_page('khaghani-settings','متن‌های مشترک قالب','متن‌های مشترک','manage_options','khaghani-shared-copy','khaghani_settings_page');
    if($legacy)add_action('load-'.$legacy,static function(){
        wp_safe_redirect(khaghani_settings_url('shared'));
        exit;
    });
}
add_action('admin_menu','khaghani_admin_menu');

function khaghani_settings_url($section='contact'){
    return add_query_arg(['page'=>'khaghani-settings','section'=>$section],admin_url('admin.php'));
}

function khaghani_register_settings(){
register_setting('khaghani_settings','khaghani_options',['sanitize_callback'=>'khaghani_sanitize_options']);

khaghani_register_search_settings();
khaghani_register_header_1_settings();
khaghani_register_hero_settings();
}
add_action('admin_init','khaghani_register_settings');

function khaghani_sanitize_options($input){
$input=is_array($input)?$input:[];
$hero=is_array($input['hero']??null)?$input['hero']:[];
$old_options=(array)get_option('khaghani_options',[]);
$old_hero=(array)($old_options['hero']??[]);
$old_header=(array)($old_options['header_1']??[]);
$defaults=khaghani_contact_defaults();
$header=is_array($input['header_1']??null)?$input['header_1']:[];
$brands=[];

foreach((array)($hero['brands']??[]) as $id){
$id=absint($id);
$term=$id?get_term($id,'product_brand'):null;
if($term&&!is_wp_error($term)&&!$term->parent)$brands[]=$id;
}

$search=is_array($input['search']??null)?$input['search']:[];
$legacy_search=is_array($hero['search']??null)?$hero['search']:[];
$suggestions=array_filter(array_map('sanitize_text_field',array_map('trim',explode(',',(string)($search['suggestions']??$legacy_search['suggestions']??'')))));

$clean_header=[
'phone'=>sanitize_text_field($header['phone']??$defaults['phone']),
'phone_menu'=>khaghani_sanitize_phone_menu_id($header['phone_menu']??0),
'address'=>sanitize_textarea_field($header['address']??$defaults['address']),
'map_url'=>khaghani_sanitize_social_url((string)($header['map_url']??$defaults['map_url'])),
'locations'=>sanitize_textarea_field($header['locations']??$defaults['locations']),
'email'=>sanitize_email($header['email']??$defaults['email']),
'hours'=>sanitize_text_field($header['hours']??$defaults['hours']),
'instagram_url'=>khaghani_sanitize_social_url((string)($header['instagram_url']??$defaults['instagram_url'])),
'whatsapp_url'=>khaghani_sanitize_social_url((string)($header['whatsapp_url']??$defaults['whatsapp_url'])),
];

if(array_key_exists('social_networks_managed',$header)||array_key_exists('social_networks',$header)){
$clean_header['social_networks_managed']=!empty($header['social_networks_managed'])?1:0;
$clean_header['social_networks']=khaghani_sanitize_social_networks($header['social_networks']??[]);
}elseif(!empty($old_header['social_networks_managed'])||isset($old_header['social_networks'])){
$clean_header['social_networks_managed']=!empty($old_header['social_networks_managed'])?1:0;
$clean_header['social_networks']=khaghani_sanitize_social_networks($old_header['social_networks']??[]);
}

return [
'header_1'=>$clean_header,
'hero'=>array_replace($old_hero,['brands'=>array_values(array_unique($brands))]),
'search'=>[
'suggestions'=>implode(',',$suggestions)
]
];
}

function khaghani_settings_page(){
    if(!current_user_can('manage_options'))return;
    $sections=[
        'contact'=>['اطلاعات تماس','شماره تماس، نشانی و پیوند شبکه‌های اجتماعی را برای سربرگ و صفحه تماس فروشگاه تنظیم کنید.','phone','khaghani_header_1'],
        'home'=>['بنر صفحه نخست','برندهایی را که در بنر صفحه نخست نمایش داده می‌شوند انتخاب و مرتب کنید.','admin-home','khaghani_hero'],
        'search'=>['جستجوی فروشگاه','عبارت‌هایی را مشخص کنید که پیش از جستجو به مشتری پیشنهاد می‌شوند.','search','khaghani_search'],
        'shared'=>['متن‌های مشترک','عبارت‌هایی را ویرایش کنید که در بخش‌های مختلف فروشگاه نمایش داده می‌شوند.','editor-alignright',null],
        'transfer'=>['انتقال تنظیمات','از تنظیمات مشترک خروجی بگیرید یا آن‌ها را از یک فروشگاه دیگر منتقل کنید.','download',null],
        'creator'=>['درباره سازنده','معرفی تیم سازنده و راه ارتباط با پشتیبانی.','info-outline',null],
    ];
    $section=$_GET['section']??'';
    $active=is_string($section)&&isset($sections[$section])?$section:'contact';
    $options_url=admin_url('options.php');
    ?>
    <div class="wrap kh-settings" lang="fa" dir="rtl" data-section="<?php echo esc_attr($active); ?>">
        <header class="kh-settings__hero">
            <span class="kh-settings__logo dashicons dashicons-store" aria-hidden="true"></span>
            <div>
                <span class="kh-settings__eyebrow">پنل مدیریت فروشگاه</span>
                <h1>تنظیمات قالب خاقانی‌شاپ</h1>
                <p>راه‌های ارتباطی، صفحه نخست، جستجو و متن‌های فروشگاه را یکجا مدیریت کنید.</p>
            </div>
        </header>
        <div class="kh-settings__notices"><?php settings_errors(); khaghani_content_transfer_notice(); ?></div>
        <div class="kh-settings__layout">
            <nav class="kh-settings__nav" aria-label="بخش‌های تنظیمات قالب">
                <span class="kh-settings__nav-title">بخش‌های پنل</span>
                <?php foreach($sections as $key=>[$title,,$icon]): ?>
                    <a href="#kh-settings-<?php echo esc_attr($key); ?>" data-settings-tab="<?php echo esc_attr($key); ?>">
                        <span class="dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                        <?php echo esc_html($title); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="kh-settings__content">
                <form method="post" action="<?php echo esc_url($options_url); ?>">
                    <?php settings_fields('khaghani_settings'); ?>
                    <?php foreach($sections as $key=>[$title,$description,$icon,$field_section]): if(!$field_section)continue; ?>
                        <?php khaghani_settings_panel_start($key,$title,$description,$icon); ?>
                            <?php if($key==='home'):
                                $home=khaghani_copy_page_id('home');
                                $edit=$home?get_edit_post_link($home,'raw'):'';
                                if($edit): ?>
                                    <div class="kh-settings__help">
                                        <span>عنوان، توضیح و تصویر بنر در ویرایشگر برگه نخست قرار دارند.</span>
                                        <a href="<?php echo esc_url($edit); ?>">ویرایش برگه نخست</a>
                                    </div>
                                <?php endif;
                            endif; ?>
                            <table class="form-table" role="presentation"><tbody>
                                <?php do_settings_fields('khaghani-settings',$field_section); ?>
                            </tbody></table>
                            <?php if($key==='contact'&&function_exists('khaghani_render_contact_social_section'))khaghani_render_contact_social_section(); ?>
                            <div class="kh-settings__actions">
                                <span>این دکمه تغییرات تماس، صفحه نخست و جستجو را با هم ذخیره می‌کند.</span>
                                <button type="submit" class="button button-primary">ذخیره تنظیمات قالب</button>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </form>
                <?php khaghani_settings_panel_start('shared',...array_slice($sections['shared'],0,3)); ?>
                    <form method="post" action="<?php echo esc_url($options_url); ?>">
                        <?php
                        settings_fields('khaghani_shared_copy');
                        $values=[];
                        foreach(khaghani_copy_fields('shared') as $key=>$field)$values[$key]=khaghani_copy('shared',$key);
                        echo '<div class="kh-settings__copy-fields">';
                        khaghani_content_admin_fields('shared',$values,'khaghani_shared_copy');
                        echo '</div>';
                        ?>
                        <div class="kh-settings__actions">
                            <button type="submit" class="button button-primary">ذخیره متن‌های مشترک</button>
                        </div>
                    </form>
                </section>
                <?php khaghani_settings_panel_start('transfer',...array_slice($sections['transfer'],0,3)); ?>
                    <?php khaghani_content_transfer_controls(); ?>
                </section>
                <?php khaghani_settings_panel_start('creator',...array_slice($sections['creator'],0,3)); ?>
                    <div class="kh-settings__creator">
                        <div class="kh-settings__creator-card">
                            <h3>ساخته‌شده با عشق و تخصص توسط تیم یکه‌تو</h3>
                            <p>ایده‌پردازی، طراحی، توسعه و اجرای این محصول با افتخار توسط تیم یکه‌تو انجام شده است.</p>
                            <p>برای دریافت پشتیبانی، مشاهده خدمات و ارتباط با تیم ما به وب‌سایت زیر مراجعه کنید:</p>
                            <a class="kh-settings__creator-link" href="https://yeketo.com" target="_blank" rel="noopener noreferrer">
                                <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
                                <bdi dir="ltr">yeketo.com</bdi>
                                <span class="screen-reader-text"> (در زبانه جدید باز می‌شود)</span>
                            </a>
                        </div>
                        <div class="kh-settings__creator-card kh-settings__creator-card--thanks">
                            <h3>از شما سپاسگزارم</h3>
                            <p><strong>از اینکه ما را انتخاب کردید، صمیمانه سپاسگزاریم.</strong> اعتماد شما ارزشمندترین سرمایه ماست. امیدواریم تجربه‌ای رضایت‌بخش و فراتر از انتظاراتتان برای شما رقم بزنیم.</p>
                            <div class="kh-settings__creator-signature">
                                <strong>محمد فرخوند</strong>
                                <span>یکه‌تو؛ همراه شما در مسیر تجربه‌های بهتر.</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <?php
}

function khaghani_settings_panel_start($key,$title,$description,$icon){
    ?>
    <section class="kh-settings__panel" id="kh-settings-<?php echo esc_attr($key); ?>" data-settings-panel="<?php echo esc_attr($key); ?>" aria-labelledby="kh-settings-title-<?php echo esc_attr($key); ?>">
        <header class="kh-settings__panel-head">
            <span class="dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
            <div>
                <h2 id="kh-settings-title-<?php echo esc_attr($key); ?>"><?php echo esc_html($title); ?></h2>
                <p><?php echo esc_html($description); ?></p>
            </div>
        </header>
    <?php
}

function khaghani_admin_assets($hook){
if($hook!=='toplevel_page_khaghani-settings')return;
$uri=get_template_directory_uri();
$dir=get_template_directory();
wp_enqueue_media();
$ver=wp_get_theme()->get('Version');
$asset_ver=static function($rel) use ($dir,$ver){
$path=$dir.$rel;
return file_exists($path)?filemtime($path):$ver;
};
wp_enqueue_style('khaghani-admin-settings',$uri.'/assets/css/admin-settings.css',[],$asset_ver('/assets/css/admin-settings.css'));
wp_enqueue_script('khaghani-admin-settings',$uri.'/assets/js/admin-settings.js',[],$asset_ver('/assets/js/admin-settings.js'),true);
wp_enqueue_script('khaghani-admin-hero',$uri.'/assets/js/admin-hero.js',['jquery'],$asset_ver('/assets/js/admin-hero.js'),true);
wp_enqueue_script('khaghani-admin-social-networks',$uri.'/assets/js/admin-social-networks.js',[],$asset_ver('/assets/js/admin-social-networks.js'),true);

$previews=[];
foreach(array_keys(khaghani_social_builtin_icons()) as $icon_key){
$previews[$icon_key]=khaghani_social_icon_svg($icon_key,false);
}
wp_localize_script('khaghani-admin-social-networks','khaghaniSocialAdmin',[
'ajaxUrl'=>admin_url('admin-ajax.php'),
'nonce'=>wp_create_nonce('khaghani_social_admin'),
'builtinPreviews'=>$previews,
'i18n'=>[
'defaultTitle'=>'شبکه اجتماعی جدید',
'mediaTitle'=>'انتخاب آیکون یا تصویر شبکه اجتماعی',
'mediaButton'=>'استفاده از این تصویر',
'noSvg'=>'فایلی انتخاب نشده',
'noMedia'=>'تصویری انتخاب نشده',
'uploading'=>'در حال بررسی امنیتی و بارگذاری SVG...',
'uploadSuccess'=>'آیکون SVG پس از پاک‌سازی امنیتی ذخیره شد.',
'uploadError'=>'بارگذاری فایل SVG ناموفق بود.',
'svgOnly'=>'فقط فایل با پسوند .svg مجاز است.',
'svgTooLarge'=>'حجم فایل SVG باید کمتر از ۱۲۸ کیلوبایت باشد.',
'mediaUnavailable'=>'کتابخانه رسانه وردپرس در دسترس نیست.',
],
]);
}
add_action('admin_enqueue_scripts','khaghani_admin_assets');
