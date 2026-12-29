<?php
defined('ABSPATH')||exit;
if(function_exists('rank_math_the_breadcrumbs')){
    ob_start();
    rank_math_the_breadcrumbs();
    $breadcrumbs=ob_get_clean();
    if(trim($breadcrumbs)!==''){
        echo $breadcrumbs;
        return;
    }
}
if(function_exists('yoast_breadcrumb')&&($breadcrumbs=yoast_breadcrumb('','',false))){
    echo $breadcrumbs;
    return;
}
$term=$args['term']??null;
$items=[[khaghani_copy('shared','crumb_home')?:__('خانه','khaghani-shop'),home_url('/')]];
if(!is_home()){
    $items[]=[khaghani_articles_label(),khaghani_articles_url()];
}
if($term instanceof WP_Term){
    $terms=array_reverse(get_ancestors($term->term_id,$term->taxonomy,'taxonomy'));
    if(is_singular('post'))$terms[]=$term->term_id;
    foreach($terms as $term_id){
        $ancestor=get_term($term_id,$term->taxonomy);
        if(!$ancestor||is_wp_error($ancestor))continue;
        $url=get_term_link($ancestor);
        if(!is_wp_error($url))$items[]=[$ancestor->name,$url];
    }
}
?>
<nav class="kh-articles__breadcrumbs" aria-label="<?php esc_attr_e('مسیر راه‌یابی','khaghani-shop'); ?>">
    <ol>
        <?php foreach($items as [$label,$url]): ?><li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></li><?php endforeach; ?>
        <li<?php if(!is_paged())echo ' aria-current="page"'; ?>><bdi><?php echo esc_html($args['title']); ?></bdi></li>
        <?php if(is_paged()): ?><li aria-current="page"><?php echo esc_html(sprintf(__('صفحه %s','khaghani-shop'),number_format_i18n(get_query_var('paged')))); ?></li><?php endif; ?>
    </ol>
</nav>
