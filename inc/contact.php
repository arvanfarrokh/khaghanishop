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

/**
 * Return a standardized 24x24 outline SVG icon for the Contact Us page.
 * All icons share uniform stroke geometry and decorative accessibility attributes.
 */
function khaghani_contact_icon($name){
$icons=[
'phone'=>'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z"/>',
'whatsapp'=>'<path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21Z"/><path d="M9.5 9.2c.2-.4.5-.5.8-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2.1.5-.1.7l-.5.6c-.1.2-.2.4-.1.6.5 1 1.4 1.9 2.4 2.4.2.1.4.1.6-.1l.6-.5c.2-.2.5-.2.7-.1l1.6.7c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.8-.6.4-1.5.5-2.4.2-2.2-.7-4.5-3-5.2-5.2-.3-.9-.2-1.8.2-2.4Z"/>',
'instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5" ry="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
'location'=>'<path d="M20 10c0 5.5-8 12-8 12s-8-6.5-8-12a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
'email'=>'<rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
'clock'=>'<circle cx="12" cy="12" r="9.5"/><path d="M12 7v5l3.5 2"/>',
'arrow-left'=>'<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
'shield-check'=>'<path d="M12 2.5 4.5 5.8v5.4c0 4.9 3.3 9.2 7.5 10.3 4.2-1.1 7.5-5.4 7.5-10.3V5.8L12 2.5Z"/><path d="m9 12.2 2.1 2.1 4.2-4.4"/>',
'help-circle'=>'<circle cx="12" cy="12" r="9.5"/><path d="M9.4 9.5a2.7 2.7 0 0 1 5.1.9c0 1.7-2.5 2.3-2.5 3.6"/><path d="M12 17.2h.01"/>',
];
if(!isset($icons[$name]))return '';
$slug=sanitize_html_class((string)$name);
return '<svg class="contact-icon contact-icon--'.esc_attr($slug).'" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$icons[$name].'</svg>';
}
