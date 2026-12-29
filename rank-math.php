<?php
defined('ABSPATH')||exit;
add_action('after_setup_theme',static function(){
    if(!function_exists('khaghani_articles_url'))return;
    add_filter('rank_math/frontend/canonical','khaghani_rank_math_article_canonical');
    add_filter('rank_math/frontend/disable_adjacent_rel_links','khaghani_rank_math_article_adjacent_links');
    add_filter('rank_math/frontend/breadcrumb/items','khaghani_rank_math_article_breadcrumbs');
});

function khaghani_rank_math_article_search(){
    return function_exists('khaghani_is_article_search')?khaghani_is_article_search():(is_search()&&'post'===get_query_var('post_type'));
}

function khaghani_rank_math_article_index(){
    return khaghani_is_article_index_request()&&!khaghani_articles_page_id();
}

function khaghani_rank_math_paged_url($url,$front=false){
    global $wp_rewrite;
    $page=(int)get_query_var('paged');
    if($page<2)return $url;
    if(!$wp_rewrite->using_permalinks())return add_query_arg('paged',$page,$front?trailingslashit($url):$url);
    if($front&&$wp_rewrite->using_index_permalinks())$url=trailingslashit($url).$wp_rewrite->index;
    return user_trailingslashit(trailingslashit($url).$wp_rewrite->pagination_base.'/'.$page,'paged');
}

function khaghani_rank_math_article_canonical($canonical){
    if(!is_string($canonical)||$canonical==='')return $canonical;
    if(khaghani_rank_math_article_index()){
        $base=is_front_page()?user_trailingslashit(home_url()):home_url();
        $default=khaghani_rank_math_paged_url($base,true);
        if(untrailingslashit($canonical)===untrailingslashit($default)){
            return add_query_arg('post_type','post',$default);
        }
    }elseif(khaghani_rank_math_article_search()){
        $default=khaghani_rank_math_paged_url(get_search_link());
        if($canonical===$default){
            $fields=['post_type'=>'post'];
            foreach(['cat','category_name','tag','tag_id','author','author_name','m','year','monthnum','day','sentence','exact'] as $key){
                $value=get_query_var($key);
                if(is_scalar($value)&&!empty($value))$fields[$key]=rawurlencode(rawurldecode((string)$value));
            }
            return add_query_arg($fields,$canonical);
        }
    }
    return $canonical;
}

function khaghani_rank_math_article_adjacent_links($disabled){
    return $disabled||khaghani_rank_math_article_index()||khaghani_rank_math_article_search();
}

function khaghani_rank_math_article_breadcrumbs($crumbs){
    $index=khaghani_rank_math_article_index();
    $posts_page=khaghani_articles_page_id();
    if($posts_page&&is_home()&&!is_front_page()){
        $url=get_permalink($posts_page);
        foreach($crumbs as $crumb){
            if(($crumb[1]??'')===$url)return $crumbs;
        }
        $position=is_paged()?max(0,count($crumbs)-1):count($crumbs);
        array_splice($crumbs,$position,0,[[get_the_title($posts_page),$url,'hide_in_schema'=>false]]);
        return $crumbs;
    }
    if(khaghani_articles_page_id()||(!$index&&!is_singular('post')&&!khaghani_is_article_archive()&&!khaghani_rank_math_article_search()))return $crumbs;
    if(!$index&&class_exists('\RankMath\Helper')&&!\RankMath\Helper::get_settings('general.breadcrumbs_blog_page'))return $crumbs;

    $url=khaghani_articles_url();
    foreach($crumbs as $crumb){
        if(($crumb[1]??'')===$url)return $crumbs;
    }
    if($index){
        $crumbs=array_values(array_filter($crumbs,static function($crumb){
            return !empty($crumb[0]);
        }));
    }
    $first_url=$crumbs[0][1]??'';
    $home_links=[untrailingslashit(home_url())];
    if(class_exists('\RankMath\Helper')){
        $home_links[]=untrailingslashit(\RankMath\Helper::get_settings('general.breadcrumbs_home_link',home_url()));
    }
    $position=$first_url!==''&&in_array(untrailingslashit($first_url),$home_links,true)?1:0;
    array_splice($crumbs,$position,0,[[khaghani_articles_label(),$url,'hide_in_schema'=>false]]);
    return $crumbs;
}
