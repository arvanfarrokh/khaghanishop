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
if(function_exists('yoast_breadcrumb')&&($breadcrumbs=yoast_breadcrumb('<nav class="kh-articles__breadcrumbs kh-articles__breadcrumbs--plugin" aria-label="'.esc_attr__('مسیر راه‌یابی','khaghani-shop').'">','</nav>',false))){
    echo $breadcrumbs;
    return;
}
if(function_exists('aioseo_breadcrumbs')){
    ob_start();
    aioseo_breadcrumbs();
    $breadcrumbs=ob_get_clean();
    if(trim($breadcrumbs)!==''){
        echo $breadcrumbs;
        return;
    }
}
if(function_exists('seopress_display_breadcrumbs')){
    ob_start();
    seopress_display_breadcrumbs();
    $breadcrumbs=ob_get_clean();
    if(trim($breadcrumbs)!==''){
        echo $breadcrumbs;
        return;
    }
}
$items=khaghani_article_breadcrumb_items($args['title']??'',$args['term']??null);
if(!$items)return;
?>
<nav class="kh-articles__breadcrumbs" aria-label="<?php esc_attr_e('مسیر راه‌یابی','khaghani-shop'); ?>">
    <ol>
        <?php foreach($items as $item):
            $is_current=!empty($item['current']);
            $url=(string)($item['url']??'');
            ?>
            <li<?php if($is_current)echo ' aria-current="page"'; ?>>
                <?php if(!$is_current&&$url!==''): ?>
                    <a href="<?php echo esc_url($url); ?>"><bdi><?php echo esc_html($item['label']); ?></bdi></a>
                <?php else: ?>
                    <bdi><?php echo esc_html($item['label']); ?></bdi>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
