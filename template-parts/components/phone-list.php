<?php
/**
 * Reusable centralized telephone list component.
 *
 * Accepts optional $args:
 * - items      (array)  Pre-validated items from khaghani_get_telephone_menu_items().
 * - fallback   (bool)   Fall back to legacy contact phone when menu is empty. Default true.
 * - context    (string) Presentation context: 'default', 'footer', 'contact'.
 * - aria_label (string) Accessible list label.
 * - class      (string) Optional extra CSS class(es).
 */
defined('ABSPATH')||exit;

$fallback=!isset($args['fallback'])||(bool)$args['fallback'];
$raw_items=isset($args['items'])&&is_array($args['items'])?$args['items']:khaghani_get_telephone_menu_items($fallback);
if(!$raw_items)return;

$valid_items=[];
foreach($raw_items as $item){
    if(!is_array($item))continue;
    $parsed=khaghani_parse_tel_url((string)($item['href']??''));
    if(!$parsed)continue;
    $href=esc_url($parsed['href'],['tel']);
    $number=isset($item['number'])&&trim((string)$item['number'])!==''?trim((string)$item['number']):$parsed['display'];
    $label=isset($item['label'])?trim(wp_strip_all_tags((string)$item['label'])):'';
    if($href===''||$number==='')continue;
    $valid_items[]=[
        'href'=>$href,
        'number'=>$number,
        'label'=>$label,
    ];
}
if(!$valid_items)return;

$allowed_contexts=['default','footer','contact'];
$context=isset($args['context'])&&in_array($args['context'],$allowed_contexts,true)?$args['context']:'default';
$aria_label=!empty($args['aria_label'])?(string)$args['aria_label']:__('شماره‌های تماس','khaghani-shop');

$classes=['kh-phone-list'];
if('default'!==$context)$classes[]='kh-phone-list--'.$context;
if(count($valid_items)===1&&''===$valid_items[0]['label'])$classes[]='kh-phone-list--single';
if(!empty($args['class'])){
    foreach(preg_split('/\s+/',trim((string)$args['class'])) as $extra){
        $clean=sanitize_html_class($extra);
        if($clean!=='')$classes[]=$clean;
    }
}
?>
<ul class="<?php echo esc_attr(implode(' ',$classes)); ?>" aria-label="<?php echo esc_attr($aria_label); ?>">
    <?php foreach($valid_items as $item):
        $link_aria=$item['label']!==''
            ?sprintf(__('تماس با %1$s، شماره %2$s','khaghani-shop'),$item['label'],$item['number'])
            :sprintf(__('تماس با شماره %s','khaghani-shop'),$item['number']);
        ?>
        <li class="kh-phone-list__item">
            <a class="kh-phone-list__link" href="<?php echo esc_url($item['href'],['tel']); ?>" aria-label="<?php echo esc_attr($link_aria); ?>">
                <?php if($item['label']!==''): ?>
                    <span class="kh-phone-list__label"><?php echo esc_html($item['label']); ?></span>
                <?php endif; ?>
                <bdi class="kh-phone-list__number" dir="ltr"><?php echo esc_html($item['number']); ?></bdi>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
