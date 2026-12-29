<?php
defined('ABSPATH')||exit;

function khaghani_articles_page_id(){
    $page_id=(int)get_option('page_for_posts');
    if(!$page_id||'page'!==get_option('show_on_front'))return 0;
    $page=get_post($page_id);
    return $page&&'page'===$page->post_type&&'publish'===$page->post_status?$page_id:0;
}

function khaghani_articles_url(){
    $page_id=khaghani_articles_page_id();
    return $page_id?get_permalink($page_id):add_query_arg('post_type','post',home_url('/'));
}

function khaghani_articles_label(){
    $id=khaghani_articles_page_id();
    return ($id?get_the_title($id):khaghani_copy('shared','crumb_blog'))?:__('وبلاگ','khaghani-shop');
}

function khaghani_is_article_index_request(){
    return is_home()&&'post'===get_query_var('post_type');
}

function khaghani_is_article_archive(){
    $post_type=get_query_var('post_type');
    return (empty($post_type)||'post'===$post_type)&&(is_category()||is_tag()||is_author()||is_date());
}

function khaghani_redirect_article_index(){
    if(is_preview()||is_search()||'post'!==get_query_var('post_type'))return;
    $page_id=khaghani_articles_page_id();
    if(!$page_id||get_queried_object_id()===$page_id)return;
    global $wp,$wp_rewrite;
    if($wp->request!==''&&!preg_match('~^'.preg_quote($wp_rewrite->pagination_base,'~').'/[0-9]+$~D',$wp->request))return;
    $url=get_permalink($page_id);
    $page=max(1,absint(get_query_var('paged')),absint(get_query_var('page')));
    if($page>1)$url=$wp_rewrite->using_permalinks()?user_trailingslashit(trailingslashit($url).$wp_rewrite->pagination_base.'/'.$page,'paged'):add_query_arg('paged',$page,$url);
    if(wp_safe_redirect($url,301,'KhaghaniShop'))exit;
}
add_action('template_redirect','khaghani_redirect_article_index',9);

function khaghani_article_index_document_title($parts){
    if(!khaghani_is_article_index_request()||!is_front_page())return $parts;
    $parts['title']=__('وبلاگ و مقالات','khaghani-shop');
    unset($parts['tagline']);
    $parts['site']=get_bloginfo('name','display');
    return $parts;
}
add_filter('document_title_parts','khaghani_article_index_document_title');

function khaghani_article_title(){
    $title=wp_strip_all_tags(get_the_title());
    return ''!==trim($title)?$title:__('بدون عنوان','khaghani-shop');
}

function khaghani_article_category(){
    $categories=get_the_category();
    $primary=(int)get_post_meta(get_the_ID(),'rank_math_primary_category',true);
    foreach($categories as $category){
        if((int)$category->term_id===$primary)return $category;
    }
    return $categories[0]??null;
}

function khaghani_article_archive_context(){
    $object=get_queried_object();
    $search_fields=[];
    $description='';
    $copy=[];
    if(is_search()){
        $title=sprintf(__('نتایج جستجوی مقالات برای: %s','khaghani-shop'),get_search_query(false));
        foreach(['cat','author','year','monthnum','day'] as $key){
            $value=(int)get_query_var($key);
            if($value>0)$search_fields[$key]=$value;
        }
        $tag=get_query_var('tag');
        if(is_string($tag)&&''!==$tag)$search_fields['tag']=$tag;
    }elseif(is_home()){
        $page_id=khaghani_articles_page_id();
        $title=khaghani_articles_label();
        $copy=khaghani_archive_copy('blog',$title,khaghani_native_page_content($page_id));
    }elseif($object instanceof WP_Term){
        $title=$object->name;
        $description=get_the_archive_description();
        $copy=khaghani_archive_copy('blog',$title,$description,$object);
        $search_fields=is_category()?['cat'=>(int)$object->term_id]:['tag'=>$object->slug];
    }elseif(is_author()&&$object instanceof WP_User){
        $title=sprintf(__('مقالات %s','khaghani-shop'),$object->display_name);
        $description=get_the_archive_description();
        $search_fields['author']=$object->ID;
    }else{
        $title=get_the_archive_title();
        $description=get_the_archive_description();
        foreach(['year','monthnum','day'] as $key){
            $value=absint(get_query_var($key));
            if($value)$search_fields[$key]=$value;
        }
        $date=get_query_var('m');
        if(is_scalar($date)&&preg_match('/^\d{4,8}$/D',(string)$date)){
            foreach(['year'=>[0,4],'monthnum'=>[4,2],'day'=>[6,2]] as $key=>$segment){
                $value=(int)substr((string)$date,$segment[0],$segment[1]);
                if($value&&!isset($search_fields[$key]))$search_fields[$key]=$value;
            }
        }
    }
    return $copy+[
        'title'=>trim(wp_strip_all_tags($title))?:__('مقالات','khaghani-shop'),
        'description'=>$description,
        'term'=>!is_search()&&$object instanceof WP_Term?$object:null,
        'search_fields'=>$search_fields
    ];
}
