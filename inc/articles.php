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
    $post_type=get_query_var('post_type');
    $is_post='post'===$post_type||(is_array($post_type)&&['post']===array_values($post_type));
    return is_home()&&$is_post;
}

function khaghani_is_article_search(){
    if(!is_search())return false;
    $post_type=get_query_var('post_type');
    return 'post'===$post_type||(is_array($post_type)&&['post']===array_values($post_type));
}

function khaghani_is_article_archive(){
    $post_type=get_query_var('post_type');
    $is_post=empty($post_type)||'post'===$post_type||(is_array($post_type)&&['post']===array_values($post_type));
    return $is_post&&(is_category()||is_tag()||is_author()||is_date());
}

function khaghani_is_article_blog_view(){
    return (is_home()&&(!is_front_page()||khaghani_is_article_index_request()))
        ||is_singular('post')
        ||khaghani_is_article_archive()
        ||khaghani_is_article_search();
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
    $parts['title']=khaghani_articles_label();
    unset($parts['tagline']);
    $parts['site']=get_bloginfo('name','display');
    return $parts;
}
add_filter('document_title_parts','khaghani_article_index_document_title');

function khaghani_article_title($post_id=0){
    $title=wp_strip_all_tags($post_id?get_the_title($post_id):get_the_title());
    return ''!==trim($title)?$title:__('بدون عنوان','khaghani-shop');
}

function khaghani_article_excerpt($post_id=0,$words=26){
    $post_id=$post_id?absint($post_id):get_the_ID();
    if(!$post_id||post_password_required($post_id))return '';
    $raw=get_the_excerpt($post_id);
    $plain=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes((string)$raw),true)));
    if($plain==='')return '';
    return wp_trim_words($plain,max(10,absint($words)),'…');
}

function khaghani_article_word_count($post_id=0){
    static $cache=[];
    $post_id=$post_id?absint($post_id):get_the_ID();
    if(!$post_id||post_password_required($post_id))return 0;
    if(isset($cache[$post_id]))return $cache[$post_id];
    $content=(string)get_post_field('post_content',$post_id);
    $text=trim(wp_strip_all_tags(strip_shortcodes($content),true));
    if($text===''){
        return $cache[$post_id]=0;
    }
    $words=preg_split('/[\s\p{P}\p{Z}]+/u',$text,-1,PREG_SPLIT_NO_EMPTY);
    return $cache[$post_id]=is_array($words)?count($words):0;
}

function khaghani_article_reading_time($post_id=0){
    $words=khaghani_article_word_count($post_id);
    if($words<1)return 0;
    return max(1,(int)ceil($words/200));
}

function khaghani_article_category($post_id=0){
    $post_id=$post_id?absint($post_id):get_the_ID();
    $categories=get_the_category($post_id);
    if(!$categories||is_wp_error($categories))return null;
    $primary=(int)get_post_meta($post_id,'rank_math_primary_category',true);
    if(!$primary)$primary=(int)get_post_meta($post_id,'_yoast_wpseo_primary_category',true);
    foreach($categories as $category){
        if((int)$category->term_id===$primary)return $category;
    }
    return $categories[0]??null;
}

function khaghani_article_query_date_parts(){
    $parts=[];
    foreach(['year','monthnum','day'] as $key){
        $value=absint(get_query_var($key));
        if($value)$parts[$key]=$value;
    }
    $date=get_query_var('m');
    if(is_scalar($date)&&preg_match('/^\d{4,8}$/D',(string)$date)){
        foreach(['year'=>[0,4],'monthnum'=>[4,2],'day'=>[6,2]] as $key=>$segment){
            $value=(int)substr((string)$date,$segment[0],$segment[1]);
            if($value&&!isset($parts[$key]))$parts[$key]=$value;
        }
    }
    return $parts;
}

function khaghani_article_date_label(){
    if(is_day()){
        $label=(string)get_the_date();
        if($label!=='')return $label;
    }elseif(is_month()){
        $label=(string)get_the_date(_x('F Y','monthly archives date format','khaghani-shop'));
        if($label!=='')return $label;
    }elseif(is_year()){
        $label=(string)get_the_date(_x('Y','yearly archives date format','khaghani-shop'));
        if($label!=='')return $label;
    }
    $parts=khaghani_article_query_date_parts();
    if(!empty($parts['year'])){
        $bits=[number_format_i18n($parts['year'])];
        if(!empty($parts['monthnum']))$bits[]=number_format_i18n($parts['monthnum']);
        if(!empty($parts['day']))$bits[]=number_format_i18n($parts['day']);
        return implode('/',$bits);
    }
    return trim(wp_strip_all_tags(get_the_archive_title()));
}

function khaghani_article_archive_page_one_url(){
    if(is_home())return khaghani_articles_url();
    $object=get_queried_object();
    if($object instanceof WP_Term){
        $url=get_term_link($object);
        if(!is_wp_error($url))return $url;
    }
    if(is_author()&&$object instanceof WP_User){
        return get_author_posts_url($object->ID);
    }
    $date_parts=khaghani_article_query_date_parts();
    if(is_day())return get_day_link($date_parts['year']??0,$date_parts['monthnum']??0,$date_parts['day']??0);
    if(is_month())return get_month_link($date_parts['year']??0,$date_parts['monthnum']??0);
    if(is_year())return get_year_link($date_parts['year']??0);
    return khaghani_articles_url();
}

function khaghani_article_archive_context(){
    $object=get_queried_object();
    $search_fields=[];
    $description='';
    $editorial='';
    $scope_label='';
    $reset_url='';
    $copy=[];
    $paged=is_paged();

    if(is_search()){
        $query=get_search_query(false);
        $title=sprintf(__('نتایج جستجوی مقالات برای: %s','khaghani-shop'),$query);
        foreach(['cat','author'] as $key){
            $value=(int)get_query_var($key);
            if($value>0)$search_fields[$key]=$value;
        }
        $date_parts=khaghani_article_query_date_parts();
        foreach($date_parts as $key=>$value){
            $search_fields[$key]=$value;
        }
        $tag=get_query_var('tag');
        if(is_string($tag)&&''!==$tag)$search_fields['tag']=$tag;
        if(!empty($search_fields)){
            $scope_parts=[];
            if(!empty($search_fields['cat'])){
                $cat_term=get_category($search_fields['cat']);
                if($cat_term instanceof WP_Term)$scope_parts[]=sprintf(__('دسته «%s»','khaghani-shop'),$cat_term->name);
            }
            if(!empty($search_fields['tag'])){
                $tag_term=get_term_by('slug',$search_fields['tag'],'post_tag');
                if($tag_term instanceof WP_Term)$scope_parts[]=sprintf(__('برچسب «%s»','khaghani-shop'),$tag_term->name);
            }
            if(!empty($search_fields['author'])){
                $author_user=get_userdata($search_fields['author']);
                if($author_user instanceof WP_User)$scope_parts[]=sprintf(__('نویسنده «%s»','khaghani-shop'),$author_user->display_name);
            }
            if(!empty($search_fields['year'])){
                $date_bits=[number_format_i18n($search_fields['year'])];
                if(!empty($search_fields['monthnum']))$date_bits[]=number_format_i18n($search_fields['monthnum']);
                if(!empty($search_fields['day']))$date_bits[]=number_format_i18n($search_fields['day']);
                $scope_parts[]=sprintf(__('تاریخ %s','khaghani-shop'),implode('/',$date_bits));
            }
            $scope_label=implode('، ',$scope_parts);
            $reset_url=add_query_arg(['s'=>$query,'post_type'=>'post'],home_url('/'));
        }
    }elseif(is_home()){
        $page_id=khaghani_articles_page_id();
        $title=khaghani_articles_label();
        $copy=khaghani_archive_copy('blog',$title,'');
        if($page_id&&!$paged){
            $editorial=khaghani_native_page_content($page_id);
        }
    }elseif($object instanceof WP_Term){
        $title=$object->name;
        $description=$paged?'':get_the_archive_description();
        $copy=khaghani_archive_copy('blog',$title,$description,$object);
        $search_fields=is_category()?['cat'=>(int)$object->term_id]:['tag'=>$object->slug];
    }elseif(is_author()&&$object instanceof WP_User){
        $title=sprintf(__('مقالات %s','khaghani-shop'),$object->display_name);
        $description=$paged?'':get_the_archive_description();
        $search_fields['author']=$object->ID;
    }else{
        $date_label=khaghani_article_date_label();
        $title=$date_label!==''?sprintf(__('آرشیو مقالات %s','khaghani-shop'),$date_label):__('آرشیو مقالات','khaghani-shop');
        $description=$paged?'':get_the_archive_description();
        $search_fields=khaghani_article_query_date_parts();
    }

    $result=$copy+[
        'title'=>trim(wp_strip_all_tags($title))?:__('مقالات','khaghani-shop'),
        'eyebrow'=>'',
        'intro'=>'',
        'description'=>$description,
        'bottom'=>'',
        'editorial'=>$editorial,
        'scope_label'=>$scope_label,
        'reset_url'=>$reset_url,
        'term'=>!is_search()&&$object instanceof WP_Term?$object:null,
        'search_fields'=>$search_fields,
    ];
    if($editorial!==''&&$result['editorial']==='')$result['editorial']=$editorial;
    return $result;
}

function khaghani_article_breadcrumb_items($title,$term=null){
    $items=[
        [
            'label'=>khaghani_copy('shared','crumb_home')?:__('خانه','khaghani-shop'),
            'url'=>home_url('/'),
        ],
    ];
    if(!is_home()){
        $items[]=[
            'label'=>khaghani_articles_label(),
            'url'=>khaghani_articles_url(),
        ];
    }
    if($term instanceof WP_Term){
        $term_ids=array_reverse(get_ancestors($term->term_id,$term->taxonomy,'taxonomy'));
        if(is_singular('post'))$term_ids[]=$term->term_id;
        foreach($term_ids as $term_id){
            $ancestor=get_term($term_id,$term->taxonomy);
            if(!$ancestor||is_wp_error($ancestor))continue;
            $url=get_term_link($ancestor);
            if(!is_wp_error($url)){
                $items[]=[
                    'label'=>$ancestor->name,
                    'url'=>$url,
                ];
            }
        }
    }
    $clean_title=trim(wp_strip_all_tags((string)$title));
    if($clean_title!==''){
        $current_url='';
        if(is_paged()){
            $current_url=is_search()?get_pagenum_link(1):khaghani_article_archive_page_one_url();
        }elseif(is_singular('post')){
            $current_url=(string)get_permalink();
        }else{
            $current_url=is_search()?'':khaghani_article_archive_page_one_url();
        }
        $items[]=[
            'label'=>$clean_title,
            'url'=>$current_url,
            'current'=>!is_paged(),
        ];
    }
    if(is_paged()){
        $page_num=max(2,absint(get_query_var('paged')));
        $items[]=[
            'label'=>sprintf(__('صفحه %s','khaghani-shop'),number_format_i18n($page_num)),
            'url'=>get_pagenum_link($page_num),
            'current'=>true,
        ];
    }
    return $items;
}

function khaghani_related_articles($post_id=0,$limit=3){
    $post_id=$post_id?absint($post_id):get_the_ID();
    $limit=max(1,min(6,absint($limit)));
    if(!$post_id)return [];

    $exclude=[$post_id];
    $collected=[];
    $base=[
        'post_type'=>'post',
        'post_status'=>'publish',
        'has_password'=>false,
        'ignore_sticky_posts'=>true,
        'no_found_rows'=>true,
        'update_post_meta_cache'=>true,
        'update_post_term_cache'=>true,
    ];

    $categories=wp_get_post_categories($post_id,['fields'=>'ids']);
    if(is_array($categories)&&$categories){
        $query=new WP_Query($base+[
            'category__in'=>$categories,
            'post__not_in'=>$exclude,
            'posts_per_page'=>$limit,
        ]);
        foreach($query->posts as $related_post){
            $collected[]=$related_post;
            $exclude[]=(int)$related_post->ID;
        }
    }

    if(count($collected)<$limit){
        $tags=wp_get_post_tags($post_id,['fields'=>'ids']);
        if(is_array($tags)&&$tags){
            $query=new WP_Query($base+[
                'tag__in'=>$tags,
                'post__not_in'=>$exclude,
                'posts_per_page'=>$limit-count($collected),
            ]);
            foreach($query->posts as $related_post){
                $collected[]=$related_post;
                $exclude[]=(int)$related_post->ID;
            }
        }
    }

    if(count($collected)<$limit){
        $query=new WP_Query($base+[
            'post__not_in'=>$exclude,
            'posts_per_page'=>$limit-count($collected),
        ]);
        foreach($query->posts as $related_post){
            $collected[]=$related_post;
            $exclude[]=(int)$related_post->ID;
        }
    }

    return $collected;
}
