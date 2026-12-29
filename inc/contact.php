<?php
defined('ABSPATH')||exit;

function khaghani_contact_defaults(){
return [
'phone'=>'',
'address'=>'',
'map_url'=>'',
'locations'=>'',
'email'=>'',
'hours'=>'',
'instagram_url'=>'',
'whatsapp_url'=>'',
];
}

function khaghani_get_contact_info(){
$options=get_option('khaghani_options',[]);
$saved=is_array($options['header_1']??null)?$options['header_1']:[];
$info=array_merge(khaghani_contact_defaults(),$saved);
$info['phone_menu']=absint($saved['phone_menu']??0);
return $info;
}

/** Normalize Persian and Arabic numerals for telephone links. */
function khaghani_get_phone_link($phone=null){
$contact=khaghani_get_contact_info();
$phone=null===$phone?(string)($contact['phone']??''):(string)$phone;
$phone=strtr($phone,[
'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
]);
return preg_replace('/[^0-9+]/','',$phone);
}

/** Sanitize and verify that a selected telephone navigation menu exists. */
function khaghani_sanitize_phone_menu_id($menu_id){
$id=absint($menu_id);
if($id<1||!function_exists('wp_get_nav_menu_object'))return 0;
$menu=wp_get_nav_menu_object($id);
return $menu instanceof WP_Term&&'nav_menu'===$menu->taxonomy?(int)$menu->term_id:0;
}

/** Return the validated centralized telephone menu ID, or 0 if unset/deleted. */
function khaghani_get_phone_menu_id(){
$contact=khaghani_get_contact_info();
return khaghani_sanitize_phone_menu_id($contact['phone_menu']??0);
}

/** Resolve an exported/imported telephone menu reference safely across sites. */
function khaghani_resolve_imported_phone_menu($menu_id=0,$menu_slug=''){
$id=absint($menu_id);
$slug=sanitize_title((string)$menu_slug);
if(!function_exists('wp_get_nav_menu_object'))return 0;
if($id>0){
$by_id=wp_get_nav_menu_object($id);
if($by_id instanceof WP_Term&&'nav_menu'===$by_id->taxonomy&&($slug===''||$by_id->slug===$slug)){
return (int)$by_id->term_id;
}
}
if($slug!==''){
$by_slug=wp_get_nav_menu_object($slug);
if($by_slug instanceof WP_Term&&'nav_menu'===$by_slug->taxonomy){
return (int)$by_slug->term_id;
}
}
return 0;
}

/**
 * Strictly validate a tel: URL and return normalized href, dialable digits, and display number.
 * Rejects non-tel schemes (javascript:, data:, http:, https:, mailto:, etc.) and malformed values.
 */
function khaghani_parse_tel_url($raw_url){
if(!is_string($raw_url))return null;
$raw=trim($raw_url);
if($raw===''||preg_match('/[\x00-\x1F\x7F]/',$raw))return null;
if(!preg_match('/^tel:(.+)$/iu',$raw,$matches))return null;
$scheme=wp_parse_url($raw,PHP_URL_SCHEME);
if(!is_string($scheme)||'tel'!==strtolower($scheme))return null;

$raw_number=trim($matches[1]);
if($raw_number==='')return null;
$normalized=strtr($raw_number,[
'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
]);
if(!preg_match('/^\+?[\d\s().-]+$/',$normalized))return null;

$dial=preg_replace('/[\s().-]+/','',$normalized);
$digits=preg_replace('/\D/','',$dial);
$digit_count=strlen((string)$digits);
if($digit_count<3||$digit_count>20)return null;

$href=esc_url_raw('tel:'.$dial,['tel']);
if(!is_string($href)||0!==stripos($href,'tel:'))return null;

$display=sanitize_text_field($raw_number);
if($display==='')$display=$dial;

return [
'href'=>$href,
'dial'=>$dial,
'display'=>$display,
];
}

/**
 * Retrieve validated telephone items from the centralized WordPress menu.
 * Falls back to the legacy single contact phone when no valid menu items exist.
 */
function khaghani_get_telephone_menu_items($include_fallback=true){
$items=[];
$seen=[];
$menu_id=khaghani_get_phone_menu_id();

if($menu_id>0&&function_exists('wp_get_nav_menu_items')){
$menu_items=wp_get_nav_menu_items($menu_id,['update_post_term_cache'=>false]);
if(is_array($menu_items)){
foreach($menu_items as $menu_item){
if(!is_object($menu_item)||!isset($menu_item->url))continue;
if(isset($menu_item->post_status)&&'publish'!==$menu_item->post_status)continue;
$parsed=khaghani_parse_tel_url((string)$menu_item->url);
if(!$parsed)continue;

$label=trim(wp_strip_all_tags((string)($menu_item->title??'')));
if($label!==''&&!preg_match('/[\p{L}]/u',$label)&&khaghani_get_phone_link($label)===$parsed['dial']){
$label='';
}

$dedupe_key=(function_exists('mb_strtolower')?mb_strtolower($label,'UTF-8'):strtolower($label)).'|'.$parsed['dial'];
if(isset($seen[$dedupe_key]))continue;
$seen[$dedupe_key]=true;

$items[]=[
'label'=>$label,
'number'=>$parsed['display'],
'dial'=>$parsed['dial'],
'href'=>$parsed['href'],
'source'=>'menu',
];
}
}
}

if(!$items&&$include_fallback){
$contact=khaghani_get_contact_info();
$legacy_phone=trim((string)($contact['phone']??''));
$parsed=$legacy_phone!==''?khaghani_parse_tel_url('tel:'.$legacy_phone):null;
if($parsed){
$items[]=[
'label'=>'',
'number'=>$legacy_phone,
'dial'=>$parsed['dial'],
'href'=>$parsed['href'],
'source'=>'legacy',
];
}
}

return $items;
}

/** Return the primary validated phone entry (centralized menu first, legacy fallback second). */
function khaghani_get_primary_phone(){
$items=khaghani_get_telephone_menu_items(true);
return $items[0]??null;
}

/** Return an optional, validated map URL. */
function khaghani_get_map_url(){
$contact=khaghani_get_contact_info();
$url=isset($contact['map_url'])?esc_url_raw((string)$contact['map_url']):'';
return in_array(wp_parse_url($url,PHP_URL_SCHEME),['http','https'],true)?$url:'';
}

/** Return the configured shop addresses, retaining the original single-address settings as a fallback. */
function khaghani_get_store_locations(){
$contact=khaghani_get_contact_info();
$raw=trim((string)($contact['locations']??''));
$locations=[];
if($raw!==''){
foreach(preg_split('/\r\n|\r|\n/',$raw) as $line){
$parts=array_map('trim',explode('|',$line,3));
if(count($parts)<2)continue;
$name=sanitize_text_field($parts[0]);
$address=sanitize_text_field($parts[1]);
$map=isset($parts[2])?esc_url_raw($parts[2]):'';
if($address==='')continue;
if(!in_array(wp_parse_url($map,PHP_URL_SCHEME),['http','https'],true))$map='';
$locations[]=['name'=>$name?:get_bloginfo('name'),'address'=>$address,'map_url'=>$map];
}
}
if(!$locations){
$address=trim((string)($contact['address']??''));
if($address!=='')$locations[]=['name'=>get_bloginfo('name'),'address'=>$address,'map_url'=>khaghani_get_map_url()];
}
return $locations;
}
