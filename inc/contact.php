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
return array_merge(khaghani_contact_defaults(),$saved);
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
