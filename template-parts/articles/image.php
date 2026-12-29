<?php
defined('ABSPATH')||exit;
$featured=!empty($args['featured']);
$attributes=['decoding'=>'async'];
if(!empty($args['priority'])){
    $attributes['loading']='eager';
    $attributes['fetchpriority']='high';
}else{
    $attributes['loading']='lazy';
}
if($featured){
    $attributes['sizes']='(max-width: 960px) calc(100vw - 32px), 920px';
    $thumb_id=get_post_thumbnail_id();
    $alt=$thumb_id?trim((string)get_post_meta($thumb_id,'_wp_attachment_image_alt',true)):'';
    if($alt===''){
        $attributes['alt']=khaghani_article_title();
    }
}else{
    $attributes['sizes']=!empty($args['related'])
        ?'(max-width: 580px) calc(100vw - 32px), (max-width: 900px) calc(50vw - 28px), 290px'
        :'(max-width: 580px) calc(100vw - 32px), (max-width: 900px) calc(50vw - 28px), (max-width: 1280px) calc(33vw - 26px), 380px';
    if(!empty($args['decorative'])){
        $attributes['alt']='';
    }
}
the_post_thumbnail($featured?'large':'medium_large',$attributes);
