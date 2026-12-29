<?php
defined('ABSPATH')||exit;

function khaghani_copy_fields($scope){
    static $cache=[];
    if(isset($cache[$scope]))return $cache[$scope];
    $fields=[
        'archive'=>[
            'eyebrow'=>['متن بالای عنوان','text'],
            'bottom'=>['محتوای تکمیلی پایین آرشیو','rich'],
        ],
        'term'=>[
            'eyebrow'=>['متن بالای عنوان','text'],
            'bottom'=>['راهنمای انتخاب یا محتوای پایین آرشیو','rich'],
        ],
        'home'=>[
            'hero_badge'=>['بنر اصلی: متن بالای عنوان','text'],
        ],
        'contact'=>[],
        'shared'=>[
            'crumb_home'=>['مسیر راه‌یابی: خانه','text','خانه'],
            'crumb_blog'=>['مسیر راه‌یابی: وبلاگ جایگزین','text','وبلاگ و مقالات'],
            'search_error'=>['جستجوی پویا: پیام خطا','text','خطا در دریافت نتایج. دوباره تلاش کنید.'],
            'search_empty'=>['جستجوی پویا: پیام بدون نتیجه','text','محصولی با این عنوان پیدا نشد.'],
            'search_loading'=>['جستجوی پویا: پیام انتظار','text','در حال جستجو…'],
            'search_sku'=>['جستجوی پویا: برچسب شماره فنی','text','کد فنی:'],
            'catalog_empty_title'=>['فروشگاه: عنوان بدون نتیجه','text','محصولی برای نمایش پیدا نشد.'],
            'catalog_empty_text'=>['فروشگاه: راهنمای بدون نتیجه','text','خودرو یا فیلترهای انتخاب‌شده را تغییر دهید.'],
            'article_related_title'=>['مقاله: عنوان مطالب پیشنهادی','text','مقالات مرتبط'],
            'article_search_tip'=>['مقاله: راهنمای جستجوی بدون نتیجه','text','عبارت کوتاه‌تر یا واژه دیگری را جستجو کنید.'],
            'search_placeholder'=>['جستجوی محصول: متن راهنما در کادر','text','نام قطعه یا کد فنی را جستجو کنید'],
            'search_suggestions_label'=>['جستجوی محصول: عنوان پیشنهادها','text','پیشنهادات پرجستجو:'],
            'filter_error'=>['آرشیو فروشگاه: خطای دریافت محصولات','text','دریافت محصولات با مشکل روبه‌رو شد. دوباره تلاش کنید.'],
            'vehicle_loading'=>['انتخاب خودرو: پیام انتظار','text','در حال دریافت گزینه‌ها…'],
            'vehicle_error'=>['انتخاب خودرو: خطای دریافت','text','گزینه‌های خودرو دریافت نشد.'],
            'vehicle_empty'=>['انتخاب خودرو: پیام بدون گزینه','text','گزینه‌ای برای این انتخاب ثبت نشده است.'],
            'vehicle_choose_model'=>['انتخاب خودرو: برچسب مدل','text','انتخاب مدل'],
            'vehicle_all_generations'=>['انتخاب خودرو: برچسب همه نسل‌ها','text','همه نسل‌های مدل'],
            'cart_update_error'=>['سبد خرید: خطای به‌روزرسانی','text','به‌روزرسانی سبد خرید انجام نشد. دوباره تلاش کنید.'],
            'cart_update_loading'=>['سبد خرید: پیام انتظار','text','در حال به‌روزرسانی تعداد محصول…'],
            'cart_update_success'=>['سبد خرید: پیام موفقیت','text','تعداد محصول به‌روزرسانی شد.'],
        'nav_location_title'=>['هدر: نشانی فروشگاه','text','نشانی فروشگاه'],
        'nav_location_tip'=>['هدر: برای ذخیره‌کردن نشانی دلخواه، آن را انتخاب کنید.','text','برای ذخیره‌کردن نشانی دلخواه، آن را انتخاب کنید.'],
        'nav_location_chosen'=>['هدر: نشانی انتخاب‌شده','text','نشانی انتخاب‌شده'],
        'nav_location_choose'=>['هدر: انتخاب این نشانی','text','انتخاب این نشانی'],
        'nav_panel_title'=>['هدر: دسته‌بندی‌ها و دسترسی سریع','text','دسته‌بندی‌ها و دسترسی سریع'],
        'cart_price_note'=>['سبد خرید: قیمت محصولات و تخفیف‌های قابل اعمال در مبلغ نهایی محاسبه می‌شوند.','text','قیمت محصولات و تخفیف‌های قابل اعمال در مبلغ نهایی محاسبه می‌شوند.'],
        'cart_empty_title'=>['سبد خرید: سبد خرید شما خالی است','text','سبد خرید شما خالی است'],
        'cart_empty_tip'=>['سبد خرید: محصولات موردنیازتان را به سبد اضافه کنید.','text','محصولات موردنیازتان را به سبد اضافه کنید.'],
        'cart_browse'=>['سبد خرید: مشاهده محصولات','text','مشاهده محصولات'],
        'cart_title'=>['سبد خرید: محصولات در سبد خرید شما','text','محصولات در سبد خرید شما'],
        'product_call'=>['محصول: مشاوره و استعلام تلفنی','text','مشاوره و استعلام تلفنی'],
        'product_details'=>['محصول: اطلاعات محصول','text','اطلاعات محصول'],
        'product_missing_description'=>['محصول: توضیحی برای این محصول ثبت نشده است.','text','توضیحی برای این محصول ثبت نشده است.'],
        'product_related'=>['محصول: محصولات مرتبط','text','محصولات مرتبط'],
        'product_view_all'=>['محصول: دیدن همه محصولات','text','دیدن همه محصولات'],
        'filter_related'=>['آرشیو فروشگاه: دسته‌بندی‌های مرتبط','text','دسته‌بندی‌های مرتبط'],
        'filter_category_tip'=>['آرشیو فروشگاه: محصولات این دسته را ببینید.','text','محصولات این دسته را ببینید.'],
        'filter_category_link'=>['آرشیو فروشگاه: مشاهده محصولات','text','مشاهده محصولات'],
        'filter_vehicle'=>['آرشیو فروشگاه: خودروی انتخاب‌شده','text','خودروی انتخاب‌شده'],
        'filter_loading'=>['آرشیو فروشگاه: در حال به‌روزرسانی محصولات…','text','در حال به‌روزرسانی محصولات…'],
        'filter_title'=>['آرشیو فروشگاه: فیلتر محصولات','text','فیلتر محصولات'],
        'filter_no_categories'=>['آرشیو فروشگاه: دسته‌بندی‌ای ثبت نشده است.','text','دسته‌بندی‌ای ثبت نشده است.'],
        'filter_apply'=>['آرشیو فروشگاه: اعمال فیلترها','text','اعمال فیلترها'],
        'filter_clear'=>['آرشیو فروشگاه: پاک کردن فیلترها','text','پاک کردن فیلترها'],
        ],
    ];
    $groups=require __DIR__.'/content-fields.php';
    foreach(($groups[$scope]??[]) as $key=>$definition){
        $fields[$scope][$key]=[$definition[0],$definition[1]??'text',$definition[2]??''];
    }
    return $cache[$scope]=$fields[$scope]??[];
}

function khaghani_copy_sanitize($scope,$input){
    $clean=[];
    foreach(khaghani_copy_fields($scope) as $key=>[, $type]){
        if(!isset($input[$key])||!is_scalar($input[$key]))continue;
        $value=(string)$input[$key];
        if($type==='image'){
            $id=absint($value);
            $clean[$key]=$id&&wp_attachment_is_image($id)?$id:0;
        }else{
            $clean[$key]=$type==='rich'?trim(wp_kses_post($value)):sanitize_text_field($value);
        }
    }
    return $clean;
}

function khaghani_copy_page_id($scope){
    if($scope==='home')return 'page'===get_option('show_on_front')?absint(get_option('page_on_front')):0;
    if($scope==='shop'&&function_exists('wc_get_page_id'))return max(0,(int)wc_get_page_id('shop'));
    if($scope==='blog'&&function_exists('khaghani_articles_page_id'))return khaghani_articles_page_id();
    return is_page()?get_queried_object_id():0;
}

function khaghani_copy_values($scope,$id=0){
    if($scope==='shared')return (array)get_option('khaghani_shared_copy',[]);
    $id=$id?:khaghani_copy_page_id($scope);
    return $id?(array)get_post_meta($id,'_khaghani_copy_'.$scope,true):[];
}

function khaghani_copy($scope,$key,$default=null,$id=0){
    $values=khaghani_copy_values($scope,$id);
    if(array_key_exists($key,$values))return $values[$key];
    return $default??(khaghani_copy_fields($scope)[$key][2]??'');
}

function khaghani_editorial_html($html){
    return wp_kses_post(wpautop($html));
}

function khaghani_archive_copy($scope,$native_title,$native_description='',$term=null){
    $id=khaghani_copy_page_id($scope);
    $values=$term instanceof WP_Term?(array)get_term_meta($term->term_id,'_khaghani_archive_copy',true):($id?(array)get_post_meta($id,'_khaghani_copy_archive',true):[]);
    $intro=$term?'':khaghani_page_excerpt($id);
    return [
        'title'=>trim(wp_strip_all_tags($native_title))?:__('آرشیو','khaghani-shop'),
        'eyebrow'=>$values['eyebrow']??'',
        'intro'=>is_paged()?'':$intro,
        'description'=>is_paged()?'':$native_description,
        'bottom'=>is_paged()?'':($values['bottom']??''),
    ];
}

function khaghani_page_excerpt($id){
    return $id&&!post_password_required($id)&&has_excerpt($id)?trim(wp_strip_all_tags(get_the_excerpt($id))):'';
}

function khaghani_page_title($id=0){
    $title=$id?trim(wp_strip_all_tags(get_the_title($id))):'';
    return $title!==''?$title:(get_bloginfo('name')?:__('برگه','khaghani-shop'));
}

function khaghani_native_page_content($id){
    if(!$id||post_password_required($id))return '';
    $body=get_post_field('post_content',$id);
    return is_string($body)&&trim($body)!==''?apply_filters('the_content',$body):'';
}

function khaghani_contact_page_url(){
    $pages=get_posts([
        'post_type'=>'page',
        'post_status'=>'publish',
        'posts_per_page'=>1,
        'fields'=>'ids',
        'orderby'=>'ID',
        'order'=>'ASC',
        'meta_key'=>'_wp_page_template',
        'meta_value'=>'templates/page-contact.php',
    ]);
    return $pages?get_permalink($pages[0]):'';
}

function khaghani_copy_line($scope,$key,$tag='p',$attributes=''){
    $value=khaghani_copy($scope,$key);
    if($value==='')return;
    printf('<%1$s%2$s>%3$s</%1$s>', $tag,$attributes,esc_html($value));
}

function khaghani_catalog_empty_html(){
    $title=khaghani_copy('shared','catalog_empty_title');
    $text=khaghani_copy('shared','catalog_empty_text');
    if($title===''&&$text==='')return '';
    return '<div class="kh-archive-empty" role="status">'.($title!==''?'<strong>'.esc_html($title).'</strong>':'').($text!==''?'<p>'.esc_html($text).'</p>':'').'</div>';
}
