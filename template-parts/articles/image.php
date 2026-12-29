<?php
defined('ABSPATH')||exit;
$attributes=['decoding'=>'async'];
if(!empty($args['priority'])){
    $attributes['loading']='eager';
    $attributes['fetchpriority']='high';
}else{
    $attributes['loading']='lazy';
}
if(empty($args['featured'])){
    $attributes['sizes']=!empty($args['related'])
        ?'(max-width: 580px) calc(100vw - 32px), (max-width: 900px) calc(50vw - 28px), 285px'
        :'(max-width: 580px) calc(100vw - 32px), (max-width: 900px) calc(50vw - 28px), (max-width: 1280px) calc(33vw - 26px), 400px';
}
the_post_thumbnail('large',$attributes);
