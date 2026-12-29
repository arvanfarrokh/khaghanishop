<?php
defined('ABSPATH')||exit;

/**
 * Detect active supported SEO plugins so the theme never duplicates metadata,
 * canonical URLs, social cards, or JSON-LD structured data.
 */
function khaghani_has_seo_plugin(){
    return defined('RANK_MATH_VERSION')
        ||class_exists('RankMath',false)
        ||defined('WPSEO_VERSION')
        ||class_exists('WPSEO_Options',false)
        ||defined('AIOSEO_VERSION')
        ||function_exists('aioseo')
        ||defined('SEOPRESS_VERSION')
        ||function_exists('seopress_init')
        ||defined('THE_SEO_FRAMEWORK_VERSION')
        ||function_exists('the_seo_framework');
}

function khaghani_seo_fallback_active(){
    if(is_admin()||is_feed()||is_preview()||is_404())return false;
    if(khaghani_has_seo_plugin())return false;
    return function_exists('khaghani_is_article_blog_view')&&khaghani_is_article_blog_view();
}

function khaghani_seo_paged_url($base_url){
    $page=max(1,absint(get_query_var('paged')));
    if($page<2)return $base_url;
    global $wp_rewrite;
    $query=wp_parse_url($base_url,PHP_URL_QUERY);
    if(!$wp_rewrite||!$wp_rewrite->using_permalinks()||!empty($query)){
        return add_query_arg('paged',$page,$base_url);
    }
    return user_trailingslashit(trailingslashit($base_url).$wp_rewrite->pagination_base.'/'.$page,'paged');
}

function khaghani_seo_canonical_url(){
    if(is_singular('post')){
        $canonical=wp_get_canonical_url(get_queried_object_id());
        return is_string($canonical)?$canonical:(string)get_permalink();
    }
    if(khaghani_is_article_search()){
        return '';
    }
    $base=khaghani_article_archive_page_one_url();
    if(!$base)return '';
    return khaghani_seo_paged_url($base);
}

function khaghani_seo_plain_excerpt($text,$limit=160){
    $plain=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes((string)$text),true)));
    if($plain==='')return '';
    if(function_exists('mb_strlen')&&mb_strlen($plain,'UTF-8')>$limit){
        $cut=mb_substr($plain,0,$limit,'UTF-8');
        $last_space=mb_strrpos($cut,' ',0,'UTF-8');
        if($last_space!==false&&$last_space>($limit-30)){
            $cut=mb_substr($cut,0,$last_space,'UTF-8');
        }
        return rtrim($cut,'،.,؛:- ').'…';
    }
    return $plain;
}

function khaghani_seo_meta_description(){
    if(khaghani_is_article_search())return '';
    if(is_singular('post')){
        $post_id=get_queried_object_id();
        if(!$post_id||post_password_required($post_id))return '';
        if(has_excerpt($post_id)){
            return khaghani_seo_plain_excerpt(get_the_excerpt($post_id),160);
        }
        return khaghani_seo_plain_excerpt(get_post_field('post_content',$post_id),160);
    }
    if(is_home()){
        $page_id=khaghani_articles_page_id();
        if($page_id&&!post_password_required($page_id)){
            if(has_excerpt($page_id)){
                return khaghani_seo_plain_excerpt(get_the_excerpt($page_id),160);
            }
            $body=khaghani_seo_plain_excerpt(get_post_field('post_content',$page_id),160);
            if($body!=='')return $body;
        }
        return khaghani_seo_plain_excerpt(get_bloginfo('description','display'),160);
    }
    $object=get_queried_object();
    if($object instanceof WP_Term){
        $desc=khaghani_seo_plain_excerpt(term_description($object),160);
        if($desc!=='')return $desc;
    }
    if(is_author()&&$object instanceof WP_User){
        $bio=khaghani_seo_plain_excerpt(get_the_author_meta('description',$object->ID),160);
        if($bio!=='')return $bio;
    }
    return '';
}

function khaghani_seo_image_data($attachment_id){
    $attachment_id=absint($attachment_id);
    if(!$attachment_id||!wp_attachment_is_image($attachment_id))return null;
    $src=wp_get_attachment_image_src($attachment_id,'full');
    if(!is_array($src)||empty($src[0]))return null;
    $data=[
        'url'=>esc_url_raw($src[0]),
        'width'=>!empty($src[1])?(int)$src[1]:0,
        'height'=>!empty($src[2])?(int)$src[2]:0,
        'alt'=>trim((string)get_post_meta($attachment_id,'_wp_attachment_image_alt',true)),
    ];
    return $data['url']!==''?$data:null;
}

function khaghani_seo_publisher_schema(){
    $site_name=trim((string)get_bloginfo('name','display'));
    if($site_name==='')return null;
    $publisher=[
        '@type'=>'Organization',
        'name'=>$site_name,
        'url'=>home_url('/'),
    ];
    $logo=khaghani_seo_image_data(get_theme_mod('custom_logo'));
    if($logo){
        $logo_schema=[
            '@type'=>'ImageObject',
            'url'=>$logo['url'],
        ];
        if($logo['width']>0)$logo_schema['width']=$logo['width'];
        if($logo['height']>0)$logo_schema['height']=$logo['height'];
        $publisher['logo']=$logo_schema;
    }
    return $publisher;
}

function khaghani_seo_breadcrumb_schema($items){
    if(count($items)<2)return null;
    $list=[];
    $position=1;
    foreach($items as $item){
        $name=trim((string)($item['label']??''));
        if($name==='')continue;
        $entry=[
            '@type'=>'ListItem',
            'position'=>$position++,
            'name'=>$name,
        ];
        if(!empty($item['url'])){
            $entry['item']=esc_url_raw($item['url']);
        }
        $list[]=$entry;
    }
    if(count($list)<2)return null;
    return [
        '@type'=>'BreadcrumbList',
        'itemListElement'=>$list,
    ];
}

function khaghani_seo_json_ld_graph($canonical,$description){
    $graph=[];
    $locale=str_replace('_','-',get_bloginfo('language')?:get_locale());

    if(is_singular('post')){
        $post_id=get_queried_object_id();
        if(!$post_id||post_password_required($post_id)||'publish'!==get_post_status($post_id)){
            return [];
        }
        $title=khaghani_article_title($post_id);
        $category=khaghani_article_category($post_id);
        $article=[
            '@type'=>'BlogPosting',
            '@id'=>$canonical.'#article',
            'mainEntityOfPage'=>[
                '@type'=>'WebPage',
                '@id'=>$canonical,
            ],
            'url'=>$canonical,
            'headline'=>$title,
            'inLanguage'=>$locale,
            'datePublished'=>get_the_date(DATE_W3C,$post_id),
            'dateModified'=>get_the_modified_date(DATE_W3C,$post_id),
        ];
        if($description!==''){
            $article['description']=$description;
        }
        $author_id=(int)get_post_field('post_author',$post_id);
        $author_name=$author_id?trim((string)get_the_author_meta('display_name',$author_id)):'';
        if($author_id&&$author_name!==''){
            $article['author']=[
                '@type'=>'Person',
                'name'=>$author_name,
                'url'=>get_author_posts_url($author_id),
            ];
        }
        $publisher=khaghani_seo_publisher_schema();
        if($publisher){
            $article['publisher']=$publisher;
        }
        $thumb_id=get_post_thumbnail_id($post_id);
        $image=$thumb_id?khaghani_seo_image_data($thumb_id):null;
        if($image){
            $image_schema=[
                '@type'=>'ImageObject',
                'url'=>$image['url'],
            ];
            if($image['width']>0)$image_schema['width']=$image['width'];
            if($image['height']>0)$image_schema['height']=$image['height'];
            $article['image']=$image_schema;
        }
        if($category instanceof WP_Term){
            $article['articleSection']=$category->name;
        }
        $tags=get_the_tags($post_id);
        if(is_array($tags)&&$tags){
            $tag_names=array_values(array_filter(array_map(static function($tag){
                return $tag instanceof WP_Term?trim($tag->name):'';
            },$tags)));
            if($tag_names)$article['keywords']=implode(', ',$tag_names);
        }
        $word_count=khaghani_article_word_count($post_id);
        if($word_count>0){
            $article['wordCount']=$word_count;
        }
        $graph[]=$article;

        $crumbs=khaghani_seo_breadcrumb_schema(khaghani_article_breadcrumb_items($title,$category));
        if($crumbs)$graph[]=$crumbs;
        return $graph;
    }

    if(khaghani_is_article_search()){
        return [];
    }

    $context=khaghani_article_archive_context();
    $archive=[
        '@type'=>is_home()?'Blog':'CollectionPage',
        '@id'=>$canonical.'#collection',
        'url'=>$canonical,
        'name'=>$context['title'],
        'inLanguage'=>$locale,
    ];
    if($description!==''){
        $archive['description']=$description;
    }
    $publisher=khaghani_seo_publisher_schema();
    if($publisher){
        $archive['publisher']=$publisher;
    }
    global $wp_query;
    if($wp_query instanceof WP_Query&&!empty($wp_query->posts)){
        $item_list=[];
        $pos=1;
        foreach($wp_query->posts as $listed_post){
            if(!$listed_post instanceof WP_Post||'publish'!==$listed_post->post_status||post_password_required($listed_post))continue;
            $item_url=get_permalink($listed_post);
            if(!$item_url)continue;
            $item_list[]=[
                '@type'=>'ListItem',
                'position'=>$pos++,
                'url'=>$item_url,
                'name'=>khaghani_article_title($listed_post->ID),
            ];
        }
        if($item_list){
            $archive['mainEntity']=[
                '@type'=>'ItemList',
                'itemListElement'=>$item_list,
            ];
        }
    }
    $graph[]=$archive;

    $crumbs=khaghani_seo_breadcrumb_schema(khaghani_article_breadcrumb_items($context['title'],$context['term']));
    if($crumbs)$graph[]=$crumbs;

    return $graph;
}

function khaghani_seo_document_title_parts($parts){
    if(!khaghani_seo_fallback_active())return $parts;
    if(is_date()){
        $date_label=khaghani_article_date_label();
        if($date_label!==''){
            $parts['title']=sprintf(__('آرشیو مقالات %s','khaghani-shop'),$date_label);
        }
    }elseif(khaghani_is_article_search()){
        $parts['title']=sprintf(__('جستجوی مقالات: %s','khaghani-shop'),get_search_query(false));
    }
    $page=max(1,absint(get_query_var('paged')));
    if($page>1){
        $parts['page']=sprintf(__('صفحه %s','khaghani-shop'),number_format_i18n($page));
    }
    return $parts;
}
add_filter('document_title_parts','khaghani_seo_document_title_parts',20);

function khaghani_seo_robots_fallback($robots){
    if(!khaghani_seo_fallback_active())return $robots;
    if(khaghani_is_article_search()){
        unset($robots['index']);
        $robots['noindex']=true;
        $robots['follow']=true;
    }
    return $robots;
}
add_filter('wp_robots','khaghani_seo_robots_fallback',20);

function khaghani_seo_head_fallback(){
    if(!khaghani_seo_fallback_active())return;

    $canonical=khaghani_seo_canonical_url();
    $description=khaghani_seo_meta_description();
    $doc_title=wp_get_document_title();
    $site_name=trim((string)get_bloginfo('name','display'));
    $og_locale=str_replace('-','_',get_locale()?:'fa_IR');

    if($description!==''){
        echo '<meta name="description" content="'.esc_attr($description)."\">\n";
    }

    /* WordPress core emits rel="canonical" for singular posts via rel_canonical().
       Only output canonical for non-singular indexable blog archives to avoid duplication. */
    if(!is_singular()&&$canonical!==''){
        echo '<link rel="canonical" href="'.esc_url($canonical)."\">\n";
    }

    if(!khaghani_is_article_search()){
        $og_type=is_singular('post')?'article':'website';
        echo '<meta property="og:locale" content="'.esc_attr($og_locale)."\">\n";
        echo '<meta property="og:type" content="'.esc_attr($og_type)."\">\n";
        if($site_name!==''){
            echo '<meta property="og:site_name" content="'.esc_attr($site_name)."\">\n";
        }
        if($doc_title!==''){
            echo '<meta property="og:title" content="'.esc_attr($doc_title)."\">\n";
        }
        if($description!==''){
            echo '<meta property="og:description" content="'.esc_attr($description)."\">\n";
        }
        if($canonical!==''){
            echo '<meta property="og:url" content="'.esc_url($canonical)."\">\n";
        }

        $image=null;
        if(is_singular('post')){
            $post_id=get_queried_object_id();
            if($post_id&&!post_password_required($post_id)){
                $image=khaghani_seo_image_data(get_post_thumbnail_id($post_id));
                echo '<meta property="article:published_time" content="'.esc_attr(get_the_date(DATE_W3C,$post_id))."\">\n";
                echo '<meta property="article:modified_time" content="'.esc_attr(get_the_modified_date(DATE_W3C,$post_id))."\">\n";
                $category=khaghani_article_category($post_id);
                if($category instanceof WP_Term){
                    echo '<meta property="article:section" content="'.esc_attr($category->name)."\">\n";
                }
                $tags=get_the_tags($post_id);
                if(is_array($tags)){
                    foreach($tags as $tag){
                        if($tag instanceof WP_Term){
                            echo '<meta property="article:tag" content="'.esc_attr($tag->name)."\">\n";
                        }
                    }
                }
            }
        }else{
            $page_id=is_home()?khaghani_articles_page_id():0;
            if($page_id&&has_post_thumbnail($page_id)){
                $image=khaghani_seo_image_data(get_post_thumbnail_id($page_id));
            }
            if(!$image){
                $image=khaghani_seo_image_data(get_theme_mod('custom_logo'));
            }
        }

        if($image){
            echo '<meta property="og:image" content="'.esc_url($image['url'])."\">\n";
            if($image['width']>0)echo '<meta property="og:image:width" content="'.esc_attr((string)$image['width'])."\">\n";
            if($image['height']>0)echo '<meta property="og:image:height" content="'.esc_attr((string)$image['height'])."\">\n";
            if($image['alt']!=='')echo '<meta property="og:image:alt" content="'.esc_attr($image['alt'])."\">\n";
        }

        echo '<meta name="twitter:card" content="'.esc_attr($image?'summary_large_image':'summary')."\">\n";
        if($doc_title!==''){
            echo '<meta name="twitter:title" content="'.esc_attr($doc_title)."\">\n";
        }
        if($description!==''){
            echo '<meta name="twitter:description" content="'.esc_attr($description)."\">\n";
        }
        if($image){
            echo '<meta name="twitter:image" content="'.esc_url($image['url'])."\">\n";
        }

        if($canonical!==''){
            $graph=khaghani_seo_json_ld_graph($canonical,$description);
            if($graph){
                $json=wp_json_encode(
                    [
                        '@context'=>'https://schema.org',
                        '@graph'=>$graph,
                    ],
                    JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP
                );
                if(is_string($json)&&$json!==''){
                    echo '<script type="application/ld+json">'.$json."</script>\n";
                }
            }
        }
    }
}
add_action('wp_head','khaghani_seo_head_fallback',5);
