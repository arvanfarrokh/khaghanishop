<?php
defined('ABSPATH')||exit;

function khaghani_about_defaults(){
return [
'hero'=>['enabled'=>1,'eyebrow'=>'','button_text'=>'','button_url'=>''],
'story'=>['enabled'=>1,'title'=>'','subtitle'=>'','image'=>0],
'values'=>['enabled'=>1,'title'=>'ارزش‌های ما','description'=>'','items'=>[]],
'advantages'=>['enabled'=>1,'title'=>'چرا خاقانی شاپ؟','description'=>'','items'=>[]],
'brands'=>['enabled'=>1,'title'=>'تخصص در برندهای معتبر','description'=>'','items'=>[]],
'trust'=>['enabled'=>1,'title'=>'اعتماد و تخصص','description'=>'','items'=>[]],
'faq'=>['enabled'=>1,'title'=>'سؤالات متداول','items'=>[]],
'contact'=>['enabled'=>1,'title'=>'برای انتخابی مطمئن کنار شما هستیم','description'=>'برای دریافت راهنمایی با ما در ارتباط باشید.','button_text'=>'تماس با ما','button_url'=>'']
];
}

function khaghani_about_get_options($id=0){
$id=$id?:get_queried_object_id();
$legacy=(array)get_option('khaghani_about_options',[]);
$saved=$id&&metadata_exists('post',$id,'_khaghani_about')?(array)get_post_meta($id,'_khaghani_about',true):$legacy;
foreach(khaghani_about_defaults() as $section=>$defaults){
    foreach($defaults as $key=>$value){
        if(is_string($value)&&$key!=='button_url')$defaults[$key]='';
    }
    $saved[$section]=array_replace($defaults,array_intersect_key((array)($saved[$section]??[]),$defaults));
}
return $saved;
}

function khaghani_about_sanitize_options($input){
$defaults=khaghani_about_defaults();
$input=is_array($input)?$input:[];
$out=[];
foreach($defaults as $section=>$default){
$data=is_array($input[$section]??null)?$input[$section]:[];
$out[$section]=['enabled'=>empty($data['enabled'])?0:1];
foreach($default as $key=>$value){
if($key==='enabled')continue;
if($key!=='items'&&!is_scalar($data[$key]??''))continue;
if($key==='items'){
$out[$section][$key]=[];
foreach(array_slice((array)($data[$key]??[]),0,30) as $item){
if(!is_array($item))continue;
$row=[];
foreach($item as $field=>$field_value){
$field=sanitize_key($field);
$allowed=$section==='faq'?['question','answer']:($section==='brands'?['title','description','image']:['title','description','icon']);
if(!in_array($field,$allowed,true)||!is_scalar($field_value))continue;
if(in_array($field,['image','attachment_id'],true))$row[$field]=wp_attachment_is_image(absint($field_value))?absint($field_value):0;
elseif(in_array($field,['url','link'],true))$row[$field]=esc_url_raw($field_value);
elseif(in_array($field,['content','answer','description'],true))$row[$field]=sanitize_textarea_field($field_value);
else $row[$field]=sanitize_text_field($field_value);
}
if($section==='faq'?(($row['question']??'')!==''&&($row['answer']??'')!==''):(!empty($row['title'])||!empty($row['description'])||!empty($row['image'])))$out[$section][$key][]=$row;
}
}elseif(in_array($key,['image'],true)){
$out[$section][$key]=wp_attachment_is_image(absint($data[$key]??0))?absint($data[$key]):0;
}elseif(in_array($key,['button_url'],true)){
$out[$section][$key]=esc_url_raw($data[$key]??'');
}elseif(in_array($key,['content','description'],true)){
$out[$section][$key]=wp_kses_post($data[$key]??'');
}else{
$out[$section][$key]=sanitize_text_field($data[$key]??'');
}
}
}
return $out;
}


function khaghani_about_admin_assets($hook){
if(!in_array($hook,['post.php','post-new.php'],true)||!get_current_screen()||get_current_screen()->post_type!=='page')return;
$post=get_post();
if(!$post||get_page_template_slug($post)!=='templates/page-about.php')return;
wp_enqueue_media();
wp_enqueue_script('jquery');
$js=<<<'JS'
jQuery(function($){
$(document).on('click','.kh-about-media-select',function(e){
e.preventDefault();
var button=$(this),field=button.closest('.kh-about-media'),frame=wp.media({title:'انتخاب تصویر',button:{text:'استفاده از تصویر'},multiple:false,library:{type:'image'}});
frame.on('select',function(){
var a=frame.state().get('selection').first().toJSON();
field.find('input').val(a.id);
field.find('.kh-about-media-preview').empty().append($('<img>',{src:a.url,alt:'',css:{maxWidth:'180px',height:'auto'}}));
});
frame.open();
});
$(document).on('click','.kh-about-media-remove',function(e){
e.preventDefault();
var field=$(this).closest('.kh-about-media');
field.find('input').val('0');
field.find('.kh-about-media-preview').empty();
});
$(document).on('click','.kh-about-add',function(){
var box=$(this).closest('.kh-about-repeater'),template=box.find('template').html(),index=Number(box.data('next-index')||box.find('.kh-about-row').length);
box.data('next-index',index+1);
box.find('.kh-about-rows').append(template.replace(/__INDEX__/g,index));
});
$(document).on('click','.kh-about-up,.kh-about-down',function(){
var row=$(this).closest('.kh-about-row'),up=$(this).hasClass('kh-about-up'),neighbor=up?row.prev('.kh-about-row'):row.next('.kh-about-row');
if(neighbor.length){if(up)row.insertBefore(neighbor);else row.insertAfter(neighbor);this.focus();}
});
$(document).on('click','.kh-about-remove',function(){
$(this).closest('.kh-about-row').remove();
});
});
JS;
wp_add_inline_script('jquery-core',$js);
}
add_action('admin_enqueue_scripts','khaghani_about_admin_assets');

function khaghani_about_render_row($section,$index,$item,$fields){
    echo '<fieldset class="kh-about-row"><legend>آیتم</legend>';
    foreach($fields as $field=>$label){
        $id="kh-about-$section-$index-$field";
        $name="khaghani_about[$section][items][$index][$field]";
        $value=$item[$field]??'';
        echo '<p><label for="'.esc_attr($id).'">'.esc_html($label).'</label><br>';
        if($field==='image'){
            echo '<span class="kh-about-media"><input type="hidden" name="'.esc_attr($name).'" value="'.esc_attr($value).'"><span class="kh-about-media-preview">'.wp_get_attachment_image(absint($value),'thumbnail').'</span><button id="'.esc_attr($id).'" type="button" class="button kh-about-media-select">انتخاب تصویر</button> <button type="button" class="button kh-about-media-remove">حذف تصویر</button></span>';
        }elseif(in_array($field,['description','answer'],true)){
            echo '<textarea class="large-text" id="'.esc_attr($id).'" name="'.esc_attr($name).'" rows="3">'.esc_textarea($value).'</textarea>';
        }else{
            echo '<input type="text" class="regular-text" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($value).'">';
        }
        echo '</p>';
    }
    echo '<button type="button" class="button kh-about-up">انتقال به بالا</button> <button type="button" class="button kh-about-down">انتقال به پایین</button> <button type="button" class="button kh-about-remove">حذف آیتم</button></fieldset>';
}

function khaghani_about_admin_page($post){
$o=khaghani_about_get_options($post->ID);
$sections=[
'hero'=>'بخش اصلی (Hero)',
'story'=>'داستان ما',
'values'=>'ارزش‌های ما',
'advantages'=>'مزیت‌های ما',
'brands'=>'برندها',
'trust'=>'اعتماد و تخصص',
'faq'=>'سؤالات متداول',
'contact'=>'دعوت به ارتباط'
];
?>
<p>عنوان و متن اصلی صفحه از ویرایشگر برگه قابل تغییر است. برای نمایش یا پنهان کردن سکشن‌های اضافی از این بخش استفاده کنید.</p>
<?php wp_nonce_field('khaghani_save_about_'.$post->ID,'khaghani_about_nonce'); ?>
<?php foreach($sections as $key=>$label): $s=$o[$key]; ?>
<div style="background:#fff;border:1px solid #dcdcde;padding:20px;margin:18px 0;max-width:1000px">
<h2><?php echo esc_html($label); ?></h2>
<label style="display:block;margin:12px 0"><input type="checkbox" name="khaghani_about[<?php echo esc_attr($key); ?>][enabled]" value="1" <?php checked(!empty($s['enabled'])); ?>> نمایش این بخش</label>
<?php
$fields=[
'hero'=>['eyebrow'=>'متن بالای عنوان','button_text'=>'متن دکمه','button_url'=>'لینک دکمه'],
'story'=>['title'=>'عنوان سکشن داستان','subtitle'=>'متن بالای عنوان داستان','image'=>'تصویر دوم برای سکشن داستان'],
'values'=>['title'=>'عنوان بخش','description'=>'توضیحات'],
'advantages'=>['title'=>'عنوان بخش','description'=>'توضیحات'],
'brands'=>['title'=>'عنوان بخش','description'=>'توضیحات'],
'trust'=>['title'=>'عنوان بخش','description'=>'توضیحات'],
'faq'=>['title'=>'عنوان بخش'],
'contact'=>['title'=>'عنوان','description'=>'توضیحات','button_text'=>'متن دکمه','button_url'=>'لینک دکمه']
];
foreach($fields[$key] as $field=>$title){
$value=$s[$field]??'';
echo '<p><label style="display:block;font-weight:600;margin-bottom:5px">'.esc_html($title).'</label>';
if($field==='image'){
$id=absint($value);$url=$id?wp_get_attachment_image_url($id,'medium'):'';
echo '<div class="kh-about-media"><input type="hidden" name="khaghani_about['.esc_attr($key).'][image]" value="'.esc_attr($id).'"><div class="kh-about-media-preview">'.($url?'<img src="'.esc_url($url).'" style="max-width:180px;height:auto">':'').'</div><button type="button" class="button kh-about-media-select">انتخاب تصویر</button> <button type="button" class="button kh-about-media-remove">حذف تصویر</button></div>';
}elseif(in_array($field,['description','content'],true)){
echo '<textarea class="large-text" rows="5" name="khaghani_about['.esc_attr($key).']['.esc_attr($field).']">'.esc_textarea($value).'</textarea>';
}else{
echo '<input class="large-text" type="text" name="khaghani_about['.esc_attr($key).']['.esc_attr($field).']" value="'.esc_attr($value).'">';
}
echo '</p>';
}
if(in_array($key,['values','advantages','brands','trust','faq'],true)):
$schemas=[
'values'=>['title'=>'عنوان','description'=>'توضیح','icon'=>'نام آیکون یا کلاس'],
'advantages'=>['title'=>'عنوان','description'=>'توضیح','icon'=>'نام آیکون یا کلاس'],
'brands'=>['title'=>'نام برند','description'=>'توضیح کوتاه','image'=>'تصویر کارت برند'],
'trust'=>['title'=>'عنوان','description'=>'توضیح','icon'=>'نام آیکون یا کلاس'],
'faq'=>['question'=>'سؤال','answer'=>'پاسخ']
];
?>
<div class="kh-about-repeater">
<h3>آیتم‌ها</h3>
<div class="kh-about-rows">
<?php foreach(array_values((array)($s['items']??[])) as $index=>$item)khaghani_about_render_row($key,$index,$item,$schemas[$key]); ?>
</div>
<template><?php khaghani_about_render_row($key,'__INDEX__',[],$schemas[$key]); ?></template>
<button type="button" class="button kh-about-add">افزودن آیتم</button>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>
 
<?php
}

add_action('add_meta_boxes_page',static function($post){
    if(get_page_template_slug($post)==='templates/page-about.php'){
        add_meta_box('khaghani-about-copy','بخش‌های برگه درباره ما','khaghani_about_admin_page','page','normal','default');
    }
});

add_action('save_post_page',static function($id,$post){
    $nonce=$_POST['khaghani_about_nonce']??null;
    $data=$_POST['khaghani_about']??null;
    if(get_page_template_slug($post)!=='templates/page-about.php'||!is_string($nonce)||!is_array($data)||!wp_verify_nonce(wp_unslash($nonce),'khaghani_save_about_'.$id)||!current_user_can('edit_post',$id)||wp_is_post_autosave($id)||wp_is_post_revision($id))return;
    $clean=khaghani_about_sanitize_options(wp_unslash($data));
    $old=(array)get_post_meta($id,'_khaghani_about',true);
    foreach($clean as $section=>$values)$clean[$section]=array_replace((array)($old[$section]??[]),$values);
    update_post_meta($id,'_khaghani_about',wp_slash($clean));
},10,2);

function khaghani_about_section_enabled($section){
$o=khaghani_about_get_options();
if(empty($o[$section]['enabled']))return false;
if($section==='hero')return true;
$fields=$o[$section];
unset($fields['enabled']);
return (bool)array_filter($fields);
}
