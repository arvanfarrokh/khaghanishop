<?php
defined('ABSPATH')||exit;

function khaghani_content_admin_fields($scope,$values,$prefix){
    foreach(khaghani_copy_fields($scope) as $key=>[$label,$type]){
        $name=$prefix.'['.$key.']';
        $id=sanitize_html_class(str_replace(['[',']'],['_',''],$name));
        $value=$values[$key]??'';
        echo '<p><label for="'.esc_attr($id).'"><strong>'.esc_html($label).'</strong></label><br>';
        if($type==='rich'){
            echo '<textarea class="large-text" rows="5" id="'.esc_attr($id).'" name="'.esc_attr($name).'">'.esc_textarea($value).'</textarea><br><small>متن ساده، پیوند و HTML استاندارد مجاز است.</small>';
        }else{
            echo '<input type="text" class="large-text" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($value).'">';
        }
        echo '</p>';
    }
}

function khaghani_page_copy_scopes($post){
    $scopes=[];
    foreach(['home','shop','blog'] as $scope){
        if((int)$post->ID===khaghani_copy_page_id($scope))$scopes[$scope==='home'?'home':'archive']=$scope;
    }
    if(get_page_template_slug($post)==='templates/page-contact.php')$scopes['contact']='contact';
    return $scopes;
}

add_action('add_meta_boxes_page',static function($post){
    if(!khaghani_page_copy_scopes($post))return;
    add_meta_box('khaghani-page-copy','محتوای نمایشی اختصاصی قالب',static function($post){
        wp_nonce_field('khaghani_page_copy_'.$post->ID,'khaghani_page_copy_nonce');
        echo '<p>عنوان، خلاصه، متن اصلی و تصویر شاخص در بخش‌های استاندارد ویرایشگر قرار دارند. فیلدهای زیر فقط برای بخش‌های اختصاصی قالب‌اند.</p>';
        foreach(khaghani_page_copy_scopes($post) as $key=>$context){
            $values=(array)get_post_meta($post->ID,'_khaghani_copy_'.$key,true);
            if(!$values){
                foreach(khaghani_copy_fields($key) as $field=>[,,$default])$values[$field]=$default;
                if($context==='home')$values['hero_badge']=khaghani_copy('home','hero_badge',get_option('khaghani_options',[])['hero']['badge']??'',$post->ID);
            }
            echo '<details open><summary>'.esc_html(['home'=>'صفحه نخست','shop'=>'آرشیو فروشگاه','blog'=>'آرشیو وبلاگ','contact'=>'تماس با ما'][$context]).'</summary>';
            khaghani_content_admin_fields($key,$values,'khaghani_copy['.$key.']');
            echo '</details>';
        }
    },'page','normal','default');
});

add_action('save_post_page',static function($id,$post){
    $nonce=$_POST['khaghani_page_copy_nonce']??null;
    if(!is_string($nonce)||!wp_verify_nonce(wp_unslash($nonce),'khaghani_page_copy_'.$id)||!current_user_can('edit_post',$id)||wp_is_post_autosave($id)||wp_is_post_revision($id))return;
    $data=wp_unslash($_POST['khaghani_copy']??[]);
    if(!is_array($data))return;
    foreach(khaghani_page_copy_scopes($post) as $scope=>$context){
        if(isset($data[$scope])&&is_array($data[$scope])){
            $old=(array)get_post_meta($id,'_khaghani_copy_'.$scope,true);
            update_post_meta($id,'_khaghani_copy_'.$scope,wp_slash(array_replace($old,khaghani_copy_sanitize($scope,$data[$scope]))));
        }
    }
},10,2);

add_action('admin_init',static function(){
    foreach(['product_cat','product_tag','product_brand','category','post_tag'] as $taxonomy){
        if(!taxonomy_exists($taxonomy))continue;
        add_action($taxonomy.'_add_form_fields',static function(){
            wp_nonce_field('khaghani_term_copy_new','khaghani_term_copy_nonce');
            khaghani_content_admin_fields('term',[],'khaghani_term_copy');
        });
        add_action($taxonomy.'_edit_form_fields',static function($term){
            echo '<tr class="form-field"><th scope="row">محتوای نمایشی آرشیو</th><td>';
            wp_nonce_field('khaghani_term_copy_'.$term->term_id,'khaghani_term_copy_nonce');
            khaghani_content_admin_fields('term',(array)get_term_meta($term->term_id,'_khaghani_archive_copy',true),'khaghani_term_copy');
            echo '</td></tr>';
        });
        foreach(['created','edited'] as $event)add_action($event.'_'.$taxonomy,static function($id)use($event,$taxonomy){
            $nonce=$_POST['khaghani_term_copy_nonce']??null;
            $data=$_POST['khaghani_term_copy']??null;
            if(!is_string($nonce)||!is_array($data)||!wp_verify_nonce(wp_unslash($nonce),'khaghani_term_copy_'.($event==='created'?'new':$id))||!current_user_can('edit_term',$id))return;
            $term=get_term($id,$taxonomy);
            if(!$term instanceof WP_Term)return;
            $old=(array)get_term_meta($id,'_khaghani_archive_copy',true);
            update_term_meta($id,'_khaghani_archive_copy',wp_slash(array_replace($old,khaghani_copy_sanitize('term',wp_unslash($data)))));
        });
    }
    register_setting('khaghani_shared_copy','khaghani_shared_copy',[
        'type'=>'array',
        'sanitize_callback'=>static fn($value)=>khaghani_copy_sanitize('shared',is_array($value)?$value:[]),
    ]);
});

function khaghani_content_export(){
    $options=(array)get_option('khaghani_options',[]);
    $brands=[];
    foreach((array)($options['hero']['brands']??[]) as $id){
        $brand=get_term((int)$id,'product_brand');
        if($brand instanceof WP_Term&&!$brand->parent)$brands[]=$brand->slug;
    }
    $contact=array_intersect_key((array)($options['header_1']??[]),khaghani_contact_defaults());
    $phone_menu_id=khaghani_sanitize_phone_menu_id($options['header_1']['phone_menu']??0);
    $phone_menu=$phone_menu_id?wp_get_nav_menu_object($phone_menu_id):false;
    $contact['phone_menu']=$phone_menu instanceof WP_Term?(string)$phone_menu->term_id:'';
    $contact['phone_menu_slug']=$phone_menu instanceof WP_Term?(string)$phone_menu->slug:'';
    $has_social_managed=!empty($options['header_1']['social_networks_managed'])||(isset($options['header_1']['social_networks'])&&is_array($options['header_1']['social_networks']));
    if($has_social_managed){
        $contact['social_networks_managed']='1';
        $contact['social_networks']=khaghani_sanitize_social_networks($options['header_1']['social_networks']??[]);
    }
    return [
        'version'=>1,
        'shared'=>(array)get_option('khaghani_shared_copy',[]),
        'contact'=>$contact,
        'search'=>['suggestions'=>(string)($options['search']['suggestions']??'')],
        'brands'=>$brands,
    ];
}

function khaghani_content_import($json){
    if(!is_string($json)||strlen($json)>300000)return new WP_Error('size');
    $data=json_decode($json,true,16);
    if(!is_array($data)||($data['version']??null)!==1)return new WP_Error('format');
    foreach(['shared','contact','search','brands'] as $key){
        if(!isset($data[$key])||!is_array($data[$key]))return new WP_Error('format');
        foreach($data[$key] as $field=>$value){
            if($key==='contact'&&$field==='phone_menu'&&((is_int($value)&&$value>=0)||(is_string($value)&&($value===''||ctype_digit($value)))))continue;
            if($key==='contact'&&$field==='social_networks_managed'&&($value==='0'||$value==='1'||$value===0||$value===1||is_bool($value)))continue;
            if($key==='contact'&&$field==='social_networks'){
                if(!is_array($value)||count($value)>50)return new WP_Error('format');
                foreach($value as $item){
                    if(!is_array($item))return new WP_Error('format');
                    foreach($item as $item_val){
                        if(!is_string($item_val)&&!is_int($item_val)&&!is_bool($item_val))return new WP_Error('format');
                    }
                }
                continue;
            }
            if(!is_string($value))return new WP_Error('format');
        }
    }
    $brand_ids=[];
    foreach(array_unique($data['brands']) as $slug){
        $brand=taxonomy_exists('product_brand')?get_term_by('slug',$slug,'product_brand'):false;
        if(!$brand instanceof WP_Term||$brand->parent)return new WP_Error('brand');
        $brand_ids[]=$brand->term_id;
    }
    $contact=$data['contact'];
    $contact['phone_menu']=khaghani_resolve_imported_phone_menu($contact['phone_menu']??0,$contact['phone_menu_slug']??'');
    $options=khaghani_sanitize_options([
        'header_1'=>$contact,
        'search'=>$data['search'],
        'hero'=>['brands'=>$brand_ids],
    ]);
    return ['shared'=>khaghani_copy_sanitize('shared',$data['shared']),'options'=>$options];
}

function khaghani_content_transfer_notice(){
    $result=$_GET['khaghani_transfer']??'';
    $messages=[
        'ok'=>'تنظیمات مشترک درون‌ریزی شد.',
        'brand'=>'حداقل یک نامک برند در مقصد پیدا نشد؛ ابتدا برندها را وارد کنید. تنظیمات تغییر نکرد.',
        'invalid'=>'ساختار یا اندازه JSON معتبر نیست. تنظیمات تغییر نکرد.',
    ];
    if(!is_string($result)||!isset($messages[$result]))return;
    $success=$result==='ok';
    printf('<p class="kh-settings__message %s" role="%s">%s</p>',$success?'is-success':'is-error',$success?'status':'alert',esc_html($messages[$result]));
}

function khaghani_content_transfer_controls(){
    ?>
    <p class="kh-settings__help">این فایل شامل متن‌های مشترک، اطلاعات تماس، پیشنهادهای جستجو و نامک برندهای بنر است. برای انتقال برگه‌ها، دسته‌ها و رسانه‌ها از ابزار انتقال وردپرس استفاده کنید.</p>
    <div class="kh-settings__transfer">
        <div>
            <label for="kh-copy-export">برون‌بری JSON</label>
            <p class="description" id="kh-copy-export-hint">این کد را کپی و در محل امن نگه‌داری کنید.</p>
            <textarea id="kh-copy-export" class="large-text code" rows="8" dir="ltr" aria-describedby="kh-copy-export-hint" readonly><?php echo esc_textarea(wp_json_encode(khaghani_content_export(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); ?></textarea>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="khaghani_import_content">
            <?php wp_nonce_field('khaghani_import_content'); ?>
            <label for="kh-copy-import">درون‌ریزی JSON</label>
            <p class="description" id="kh-copy-import-hint">با درون‌ریزی، تنظیمات مشترک فعلی جایگزین می‌شوند.</p>
            <textarea id="kh-copy-import" name="payload" class="large-text code" rows="8" dir="ltr" aria-describedby="kh-copy-import-hint" required></textarea>
            <div class="kh-settings__actions">
                <button type="submit" class="button button-primary">درون‌ریزی تنظیمات مشترک</button>
            </div>
        </form>
    </div>
    <?php
}

add_action('admin_post_khaghani_import_content',static function(){
    if(!current_user_can('manage_options'))wp_die('دسترسی غیرمجاز',403);
    check_admin_referer('khaghani_import_content');
    $payload=$_POST['payload']??null;
    $import=khaghani_content_import(is_string($payload)?wp_unslash($payload):null);
    if(!is_wp_error($import)){
        update_option('khaghani_options',$import['options']);
        update_option('khaghani_shared_copy',$import['shared']);
    }
    $status=is_wp_error($import)?($import->get_error_code()==='brand'?'brand':'invalid'):'ok';
    wp_safe_redirect(add_query_arg('khaghani_transfer',$status,khaghani_settings_url('transfer')));
    exit;
});
