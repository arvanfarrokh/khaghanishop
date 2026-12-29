<?php
defined('ABSPATH')||exit;

/**
 * Built-in social network icon definitions (24x24 viewBox).
 * WhatsApp and Instagram delegate to khaghani_contact_icon() as the single source of truth.
 */
function khaghani_social_builtin_icons(){
	return [
		'whatsapp'=>[
			'label'=>'واتساپ',
			'delegate'=>'whatsapp',
		],
		'instagram'=>[
			'label'=>'اینستاگرام',
			'delegate'=>'instagram',
		],
		'telegram'=>[
			'label'=>'تلگرام',
			'paths'=>'<path d="M21 5 2.5 12.2l6.8 2.4L19 7.5l-7.2 8.2v4.8l3.5-3.4 4.1 2.7L21 5Z"/>',
		],
		'linkedin'=>[
			'label'=>'لینکدین',
			'paths'=>'<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6Z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>',
		],
		'youtube'=>[
			'label'=>'یوتیوب',
			'paths'=>'<rect x="2.5" y="5" width="19" height="14" rx="4"/><polygon points="10,9.2 15.5,12 10,14.8"/>',
		],
		'x'=>[
			'label'=>'ایکس (توییتر)',
			'paths'=>'<path d="M4 4h4.2l11.8 16h-4.2L4 4Z"/><path d="M19.5 4 13 11.2"/><path d="M11 13.4 4.5 20"/>',
		],
		'aparat'=>[
			'label'=>'آپارات / ویدئو',
			'paths'=>'<circle cx="12" cy="12" r="9.5"/><polygon points="10,8.5 16,12 10,15.5"/>',
		],
		'messenger'=>[
			'label'=>'پیام‌رسان (بله / ایتا / روبیکا)',
			'paths'=>'<path d="M21 11.5a8.4 8.4 0 0 1-12.5 7.3L3 20.5l1.7-4.8A8.4 8.4 0 1 1 21 11.5Z"/><path d="M8.5 11.5h.01"/><path d="M12 11.5h.01"/><path d="M15.5 11.5h.01"/>',
		],
		'globe'=>[
			'label'=>'وب‌سایت / شبکه دیگر',
			'paths'=>'<circle cx="12" cy="12" r="9.5"/><path d="M2.5 12h19"/><path d="M12 2.5a14 14 0 0 1 0 19"/><path d="M12 2.5a14 14 0 0 0 0 19"/>',
		],
	];
}

/** Return built-in social SVG markup by key, falling back cleanly when requested. */
function khaghani_social_icon_svg($key,$fallback=true){
	$icons=khaghani_social_builtin_icons();
	$key=sanitize_key((string)$key);
	if(!isset($icons[$key])){
		if(!$fallback)return '';
		$key='globe';
	}
	$entry=$icons[$key];
	if(!empty($entry['delegate'])&&function_exists('khaghani_contact_icon')){
		return khaghani_contact_icon($entry['delegate']);
	}
	$slug=sanitize_html_class($key);
	return '<svg class="contact-icon contact-icon--'.esc_attr($slug).'" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$entry['paths'].'</svg>';
}

/**
 * Strictly validate and sanitize SVG XML using a DOMDocument allowlist.
 * Rejects DOCTYPE/ENTITY (XXE), scripts, event handlers, embedded HTML/foreignObject,
 * external resources, styles, and unsafe references. Re-serializes only safe SVG nodes.
 *
 * @param string $raw_svg
 * @param string $svg_class
 * @param string $id_prefix Optional unique prefix for internal clipPath IDs.
 * @return string|WP_Error
 */
function khaghani_sanitize_svg_markup($raw_svg,$svg_class='contact-social-svg',$id_prefix=''){
	if(!is_string($raw_svg))return new WP_Error('svg_invalid','محتوای فایل SVG معتبر نیست.');
	$svg=preg_replace('/^\xEF\xBB\xBF/','',$raw_svg);
	$svg=trim((string)$svg);
	$len=strlen($svg);
	if($len<20||$len>131072){
		return new WP_Error('svg_size','اندازه فایل SVG باید کمتر از ۱۲۸ کیلوبایت باشد.');
	}
	if(false!==strpos($svg,"\0")||!preg_match('//u',$svg)){
		return new WP_Error('svg_encoding','رمزگذاری فایل SVG معتبر نیست.');
	}
	if(preg_match('/<!\s*(DOCTYPE|ENTITY)\b|<\?\s*xml-stylesheet\b/i',$svg)){
		return new WP_Error('svg_dtd','فایل SVG شامل ساختار XML غیرمجاز (DOCTYPE/ENTITY) است و رد شد.');
	}
	if(!class_exists('DOMDocument')){
		return new WP_Error('svg_dom_missing','افزونه DOM PHP برای بررسی امنیتی SVG در سرور فعال نیست.');
	}

	$prev_errors=libxml_use_internal_errors(true);
	$prev_entity=null;
	if(PHP_VERSION_ID<80000&&function_exists('libxml_disable_entity_loader')){
		$prev_entity=libxml_disable_entity_loader(true);
	}

	$dom=new DOMDocument('1.0','UTF-8');
	$dom->resolveExternals=false;
	$dom->substituteEntities=false;
	$loaded=$dom->loadXML($svg,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);

	libxml_clear_errors();
	libxml_use_internal_errors($prev_errors);
	if(null!==$prev_entity&&PHP_VERSION_ID<80000&&function_exists('libxml_disable_entity_loader')){
		libxml_disable_entity_loader($prev_entity);
	}

	if(!$loaded||!$dom->documentElement){
		return new WP_Error('svg_parse','ساختار XML فایل SVG معتبر نیست.');
	}

	$root=$dom->documentElement;
	if('svg'!==strtolower((string)$root->localName)){
		return new WP_Error('svg_root','عنصر ریشه فایل باید تگ svg باشد.');
	}
	if($root->namespaceURI&&'http://www.w3.org/2000/svg'!==$root->namespaceURI){
		return new WP_Error('svg_ns','فضای نام (namespace) فایل SVG معتبر نیست.');
	}

	$allowed_tags=[
		'svg'=>true,'g'=>true,'path'=>true,'circle'=>true,'ellipse'=>true,
		'rect'=>true,'line'=>true,'polyline'=>true,'polygon'=>true,
		'defs'=>true,'clippath'=>true,'title'=>true,'desc'=>true,
	];
	$drawable_tags=[
		'path'=>true,'circle'=>true,'ellipse'=>true,'rect'=>true,
		'line'=>true,'polyline'=>true,'polygon'=>true,
	];
	$allowed_attrs=[
		'viewbox'=>true,'width'=>true,'height'=>true,'preserveaspectratio'=>true,
		'fill'=>true,'fill-rule'=>true,'fill-opacity'=>true,
		'stroke'=>true,'stroke-width'=>true,'stroke-linecap'=>true,'stroke-linejoin'=>true,
		'stroke-miterlimit'=>true,'stroke-dasharray'=>true,'stroke-dashoffset'=>true,'stroke-opacity'=>true,
		'opacity'=>true,'d'=>true,'cx'=>true,'cy'=>true,'r'=>true,'rx'=>true,'ry'=>true,
		'x'=>true,'y'=>true,'x1'=>true,'y1'=>true,'x2'=>true,'y2'=>true,
		'points'=>true,'transform'=>true,'clip-path'=>true,'clip-rule'=>true,'id'=>true,
	];

	$out_dom=new DOMDocument('1.0','UTF-8');
	$drawable_count=0;
	$prefix=preg_replace('/[^A-Za-z0-9_-]/','',(string)$id_prefix);

	$sanitize_node=static function($src_node,$target_parent) use (&$sanitize_node,$out_dom,$allowed_tags,$drawable_tags,$allowed_attrs,&$drawable_count,$prefix){
		foreach(iterator_to_array($src_node->childNodes) as $child){
			if($child->nodeType===XML_COMMENT_NODE||$child->nodeType===XML_PI_NODE){
				continue;
			}
			if($child->nodeType===XML_TEXT_NODE||$child->nodeType===XML_CDATA_SECTION_NODE){
				$parent_tag=strtolower((string)$src_node->localName);
				if($parent_tag==='title'||$parent_tag==='desc'){
					$text=trim((string)$child->nodeValue);
					if($text!==''){
						$target_parent->appendChild($out_dom->createTextNode($text));
					}
				}
				continue;
			}
			if($child->nodeType!==XML_ELEMENT_NODE){
				return new WP_Error('svg_node','گره XML غیرمجاز در فایل SVG یافت شد.');
			}

			$tag=strtolower((string)$child->localName);
			if(!isset($allowed_tags[$tag])||$tag==='svg'){
				return new WP_Error('svg_tag',sprintf('تگ غیرمجاز <%s> در فایل SVG مجاز نیست.',$tag));
			}
			if($child->namespaceURI&&'http://www.w3.org/2000/svg'!==$child->namespaceURI){
				return new WP_Error('svg_foreign_ns','محتوای غیرSVG یا HTML تعبیه‌شده در فایل SVG مجاز نیست.');
			}
			if(isset($drawable_tags[$tag])){
				$drawable_count++;
			}

			$canonical_tag=$tag==='clippath'?'clipPath':$tag;
			$new_el=$out_dom->createElement($canonical_tag);

			if($child->hasAttributes()){
				foreach($child->attributes as $attr){
					$name=strtolower((string)$attr->nodeName);
					$local=strtolower((string)$attr->localName);
					$val=trim((string)$attr->nodeValue);
					if(0===strpos($name,'on')||0===strpos($local,'on')){
						return new WP_Error('svg_event','رویدادهای جاوااسکریپت در فایل SVG مجاز نیستند.');
					}
					if(in_array($name,['href','xlink:href','src','style','action','formaction'],true)||in_array($local,['href','src','style','action','formaction'],true)){
						return new WP_Error('svg_unsafe_attr',sprintf('ویژگی غیرمجاز %s در فایل SVG مجاز نیست.',$name));
					}
					if(!isset($allowed_attrs[$name])){
						continue;
					}
					if(preg_match('/javascript\s*:|vbscript\s*:|data\s*:|expression\s*\(|@import|https?:\/\/|\/\//i',$val)){
						return new WP_Error('svg_unsafe_val','مقدار ناامن یا منبع خارجی در فایل SVG یافت شد.');
					}
					if(false!==stripos($val,'url(')){
						if($name==='clip-path'&&preg_match('/^url\(\s*#([A-Za-z_][A-Za-z0-9_:-]*)\s*\)$/',$val,$m)){
							$val='url(#'.$prefix.$m[1].')';
						}else{
							return new WP_Error('svg_url_ref','ارجاع خارجی یا url() ناامن در فایل SVG مجاز نیست.');
						}
					}
					if($name==='id'){
						if(!preg_match('/^[A-Za-z_][A-Za-z0-9_:-]*$/',$val))continue;
						$val=$prefix.$val;
					}
					if($name==='transform'&&!preg_match('/^[A-Za-z0-9\s.,()+-]+$/',$val)){
						return new WP_Error('svg_transform','مقدار ویژگی transform در فایل SVG معتبر نیست.');
					}
					$new_el->setAttribute($name,$val);
				}
			}

			$res=$sanitize_node($child,$new_el);
			if(is_wp_error($res))return $res;
			$target_parent->appendChild($new_el);
		}
		return true;
	};

	// Validate root <svg> attributes before processing children.
	$viewbox='';
	$root_width=0.0;
	$root_height=0.0;
	$root_fill='';
	$root_stroke='';
	$root_stroke_width='';
	$root_stroke_linecap='';
	$root_stroke_linejoin='';
	$root_fill_rule='';

	if($root->hasAttributes()){
		foreach($root->attributes as $attr){
			$name=strtolower((string)$attr->nodeName);
			$local=strtolower((string)$attr->localName);
			$val=trim((string)$attr->nodeValue);
			if($name==='xmlns'||0===strpos($name,'xmlns:')){
				continue;
			}
			if(0===strpos($name,'on')||0===strpos($local,'on')){
				return new WP_Error('svg_event','رویدادهای جاوااسکریپت در فایل SVG مجاز نیستند.');
			}
			if(in_array($name,['href','xlink:href','src','style','action','formaction'],true)||in_array($local,['href','src','style','action','formaction'],true)){
				return new WP_Error('svg_unsafe_attr',sprintf('ویژگی غیرمجاز %s در فایل SVG مجاز نیست.',$name));
			}
			if(preg_match('/javascript\s*:|vbscript\s*:|data\s*:|expression\s*\(|@import|https?:\/\/|\/\//i',$val)){
				return new WP_Error('svg_unsafe_val','مقدار ناامن یا منبع خارجی در فایل SVG یافت شد.');
			}
			if($name==='viewbox'&&preg_match('/^-?\d+(?:\.\d+)?[\s,]+-?\d+(?:\.\d+)?[\s,]+\d+(?:\.\d+)?[\s,]+\d+(?:\.\d+)?$/',$val)){
				$viewbox=preg_replace('/[\s,]+/',' ',$val);
			}elseif($name==='width'&&preg_match('/^(\d+(?:\.\d+)?)(?:px)?$/i',$val,$m)){
				$root_width=(float)$m[1];
			}elseif($name==='height'&&preg_match('/^(\d+(?:\.\d+)?)(?:px)?$/i',$val,$m)){
				$root_height=(float)$m[1];
			}elseif($name==='fill'&&false===stripos($val,'url(')){
				$root_fill=$val;
			}elseif($name==='stroke'&&false===stripos($val,'url(')){
				$root_stroke=$val;
			}elseif($name==='stroke-width'&&preg_match('/^\d+(?:\.\d+)?$/',$val)){
				$root_stroke_width=$val;
			}elseif($name==='stroke-linecap'&&in_array($val,['butt','round','square'],true)){
				$root_stroke_linecap=$val;
			}elseif($name==='stroke-linejoin'&&in_array($val,['miter','round','bevel'],true)){
				$root_stroke_linejoin=$val;
			}elseif($name==='fill-rule'&&in_array($val,['nonzero','evenodd'],true)){
				$root_fill_rule=$val;
			}
		}
	}

	if($viewbox===''&&$root_width>0&&$root_height>0){
		$viewbox='0 0 '.$root_width.' '.$root_height;
	}
	if($viewbox===''){
		return new WP_Error('svg_viewbox','فایل SVG باید دارای ویژگی معتبر viewBox یا ابعاد عددی width/height باشد.');
	}

	$new_root=$out_dom->createElement('svg');
	$new_root->setAttribute('xmlns','http://www.w3.org/2000/svg');
	$clean_class=trim(implode(' ',array_filter(array_map('sanitize_html_class',preg_split('/\s+/',(string)$svg_class)))));
	if($clean_class!==''){
		$new_root->setAttribute('class',$clean_class);
	}
	$new_root->setAttribute('width','24');
	$new_root->setAttribute('height','24');
	$new_root->setAttribute('viewBox',$viewbox);
	if($root_fill!=='')$new_root->setAttribute('fill',$root_fill);
	else $new_root->setAttribute('fill','currentColor');
	if($root_stroke!=='')$new_root->setAttribute('stroke',$root_stroke);
	if($root_stroke_width!=='')$new_root->setAttribute('stroke-width',$root_stroke_width);
	if($root_stroke_linecap!=='')$new_root->setAttribute('stroke-linecap',$root_stroke_linecap);
	if($root_stroke_linejoin!=='')$new_root->setAttribute('stroke-linejoin',$root_stroke_linejoin);
	if($root_fill_rule!=='')$new_root->setAttribute('fill-rule',$root_fill_rule);
	$new_root->setAttribute('aria-hidden','true');
	$new_root->setAttribute('focusable','false');
	$out_dom->appendChild($new_root);

	$result=$sanitize_node($root,$new_root);
	if(is_wp_error($result))return $result;
	if($drawable_count<1){
		return new WP_Error('svg_empty','فایل SVG هیچ شکل برداری معتبری ندارد.');
	}

	$serialized=$out_dom->saveXML($new_root);
	if(!is_string($serialized)||$serialized===''){
		return new WP_Error('svg_serialize','تولید خروجی امن SVG با خطا مواجه شد.');
	}
	return $serialized;
}

/**
 * Safely read and re-sanitize an SVG Media Library attachment before inline rendering.
 * Enforces uploads-directory path confinement, MIME verification, and size limits.
 */
function khaghani_render_sanitized_svg_attachment($attachment_id,$svg_class='contact-social-svg'){
	static $cache=[];
	static $render_seq=0;
	$id=absint($attachment_id);
	if($id<1)return '';
	$cache_key=$id.'|'.$svg_class;
	if(!isset($cache[$cache_key])){
		if('attachment'!==get_post_type($id)||'image/svg+xml'!==get_post_mime_type($id)){
			$cache[$cache_key]='';
		}else{
			$file=get_attached_file($id);
			$uploads=wp_upload_dir();
			$real_base=isset($uploads['basedir'])?realpath((string)$uploads['basedir']):false;
			$real_file=is_string($file)&&$file!==''?realpath($file):false;
			if(!$real_base||!$real_file||0!==strpos($real_file,$real_base.DIRECTORY_SEPARATOR)||!is_file($real_file)||!is_readable($real_file)){
				$cache[$cache_key]='';
			}else{
				$size=filesize($real_file);
				$raw=(false!==$size&&$size>=20&&$size<=131072)?file_get_contents($real_file):false;
				if(!is_string($raw)||$raw===''){
					$cache[$cache_key]='';
				}else{
					$sanitized=khaghani_sanitize_svg_markup($raw,$svg_class,'khsvg-'.$id.'-__SEQ__-');
					$cache[$cache_key]=is_wp_error($sanitized)?'':$sanitized;
				}
			}
		}
	}
	if($cache[$cache_key]==='')return '';
	$render_seq++;
	return str_replace('__SEQ__',(string)$render_seq,$cache[$cache_key]);
}

/** Validate an attachment ID for social network icon usage. */
function khaghani_validate_social_icon_attachment($attachment_id,$icon_type){
	$id=absint($attachment_id);
	if($id<1||'attachment'!==get_post_type($id))return 0;
	$mime=(string)get_post_mime_type($id);
	if('svg'===$icon_type){
		return 'image/svg+xml'===$mime?$id:0;
	}
	if('media'===$icon_type){
		return 0===strpos($mime,'image/')?$id:0;
	}
	return 0;
}

/** Sanitize a URL strictly for social profile links (http/https only). */
function khaghani_sanitize_social_url($raw_url){
	if(!is_string($raw_url))return '';
	$url=esc_url_raw(trim($raw_url),['http','https']);
	if($url==='')return '';
	$scheme=wp_parse_url($url,PHP_URL_SCHEME);
	return in_array(strtolower((string)$scheme),['http','https'],true)?$url:'';
}

/** Sanitize and normalize the ordered list of social networks for storage. */
function khaghani_sanitize_social_networks($items){
	if(!is_array($items))return [];
	$builtin=khaghani_social_builtin_icons();
	$clean=[];
	$used_ids=[];

	foreach($items as $index=>$item){
		if(count($clean)>=30)break;
		if(!is_array($item))continue;

		$label=sanitize_text_field((string)($item['label']??''));
		$description=sanitize_text_field((string)($item['description']??''));
		$cta=sanitize_text_field((string)($item['cta']??''));
		$url=khaghani_sanitize_social_url((string)($item['url']??''));

		// Skip completely empty rows submitted accidentally.
		if($label===''&&$url===''&&$description===''&&$cta==='')continue;

		$icon_type=sanitize_key((string)($item['icon_type']??'builtin'));
		if(!in_array($icon_type,['builtin','svg','media'],true)){
			$icon_type='builtin';
		}

		$icon_key=sanitize_key((string)($item['icon_key']??'globe'));
		if(!isset($builtin[$icon_key])){
			$icon_key='globe';
		}

		$icon_id=0;
		if('svg'===$icon_type||'media'===$icon_type){
			$icon_id=khaghani_validate_social_icon_attachment($item['icon_id']??0,$icon_type);
			if($icon_id<1){
				$icon_type='builtin';
			}
		}

		$raw_id=sanitize_key((string)($item['id']??''));
		if($raw_id===''){
			$raw_id=$icon_type==='builtin'?$icon_key:'social';
		}
		$id=$raw_id;
		$suffix=2;
		while(isset($used_ids[$id])){
			$id=$raw_id.'-'.$suffix;
			$suffix++;
		}
		$used_ids[$id]=true;

		$enabled=!empty($item['enabled']);

		$clean[]=[
			'id'=>$id,
			'label'=>$label,
			'description'=>$description,
			'cta'=>$cta,
			'url'=>$url,
			'icon_type'=>$icon_type,
			'icon_key'=>$icon_key,
			'icon_id'=>$icon_id,
			'enabled'=>$enabled,
		];
	}

	return $clean;
}

/**
 * Build backward-compatible social network entries from legacy header_1 whatsapp_url/instagram_url.
 */
function khaghani_get_legacy_social_networks($contact=null){
	if(!is_array($contact))$contact=khaghani_get_contact_info();
	$items=[];

	$whatsapp=khaghani_sanitize_social_url((string)($contact['whatsapp_url']??''));
	if($whatsapp!==''){
		$items[]=[
			'id'=>'whatsapp',
			'label'=>function_exists('khaghani_copy')?(khaghani_copy('contact','contact_whatsapp_title')?:'واتساپ'):'واتساپ',
			'description'=>function_exists('khaghani_copy')?khaghani_copy('contact','contact_whatsapp_description'):'',
			'cta'=>function_exists('khaghani_copy')?khaghani_copy('contact','contact_whatsapp_link'):'',
			'url'=>$whatsapp,
			'icon_type'=>'builtin',
			'icon_key'=>'whatsapp',
			'icon_id'=>0,
			'enabled'=>true,
		];
	}

	$instagram=khaghani_sanitize_social_url((string)($contact['instagram_url']??''));
	if($instagram!==''){
		$items[]=[
			'id'=>'instagram',
			'label'=>function_exists('khaghani_copy')?(khaghani_copy('contact','contact_instagram_title')?:'اینستاگرام'):'اینستاگرام',
			'description'=>function_exists('khaghani_copy')?khaghani_copy('contact','contact_instagram_description'):'',
			'cta'=>function_exists('khaghani_copy')?khaghani_copy('contact','contact_instagram_link'):'',
			'url'=>$instagram,
			'icon_type'=>'builtin',
			'icon_key'=>'instagram',
			'icon_id'=>0,
			'enabled'=>true,
		];
	}

	return $items;
}

/**
 * Retrieve social networks for either the Contact Us page (enabled + valid URL/label only)
 * or the Theme Settings admin UI (all entries, pre-populated from legacy URLs if not yet managed).
 */
function khaghani_get_social_networks($only_enabled=true){
	$options=get_option('khaghani_options',[]);
	$saved=is_array($options['header_1']??null)?$options['header_1']:[];
	$managed=!empty($saved['social_networks_managed'])||(isset($saved['social_networks'])&&is_array($saved['social_networks']));

	if($managed){
		$items=khaghani_sanitize_social_networks($saved['social_networks']??[]);
	}else{
		$items=khaghani_get_legacy_social_networks($saved);
	}

	if(!$only_enabled)return $items;

	$visible=[];
	foreach($items as $item){
		if(empty($item['enabled']))continue;
		if($item['url']===''||$item['label']==='')continue;
		$visible[]=$item;
	}
	return $visible;
}

/** Determine CSS modifier class for a social card (preserves WhatsApp & Instagram styling). */
function khaghani_social_card_modifier_class($network){
	$icon_type=$network['icon_type']??'builtin';
	$icon_key=$network['icon_key']??'';
	$id=$network['id']??'';

	if(('builtin'===$icon_type&&'whatsapp'===$icon_key)||'whatsapp'===$id){
		return 'contact-method-whatsapp';
	}
	if(('builtin'===$icon_type&&'instagram'===$icon_key)||'instagram'===$id){
		return 'contact-method-instagram';
	}
	$slug=sanitize_html_class('builtin'===$icon_type&&$icon_key!==''?$icon_key:$id);
	return 'contact-method-social'.($slug!==''?' contact-method-social--'.$slug:'');
}

/** Render the social network icon safely (built-in SVG, sanitized uploaded SVG, or Media Library image). */
function khaghani_render_social_icon($network){
	$icon_type=$network['icon_type']??'builtin';
	$icon_key=$network['icon_key']??'globe';
	$icon_id=absint($network['icon_id']??0);

	if('svg'===$icon_type&&$icon_id>0){
		$svg=khaghani_render_sanitized_svg_attachment($icon_id,'contact-social-svg');
		if($svg!=='')return $svg;
	}

	if('media'===$icon_type&&$icon_id>0&&'attachment'===get_post_type($icon_id)){
		$mime=(string)get_post_mime_type($icon_id);
		if('image/svg+xml'===$mime){
			$svg=khaghani_render_sanitized_svg_attachment($icon_id,'contact-social-svg');
			if($svg!=='')return $svg;
		}elseif(0===strpos($mime,'image/')){
			$img=wp_get_attachment_image($icon_id,'thumbnail',false,[
				'class'=>'contact-social-image',
				'alt'=>'',
				'aria-hidden'=>'true',
				'loading'=>'lazy',
				'decoding'=>'async',
			]);
			if(is_string($img)&&$img!=='')return $img;
		}
	}

	return khaghani_social_icon_svg($icon_key,true);
}

/**
 * Dedicated admin AJAX endpoint for uploading and sanitizing a custom SVG icon.
 * Does NOT enable unrestricted WordPress SVG uploads globally.
 */
function khaghani_ajax_upload_social_svg(){
	if(!current_user_can('manage_options')||!current_user_can('upload_files')){
		wp_send_json_error(['message'=>'شما مجوز بارگذاری آیکون SVG را ندارید.'],403);
	}
	check_ajax_referer('khaghani_social_admin','nonce');

	if(empty($_FILES['svg_file'])||!is_array($_FILES['svg_file'])){
		wp_send_json_error(['message'=>'فایل SVG انتخاب نشده است.'],400);
	}

	$file=$_FILES['svg_file'];
	$error=isset($file['error'])?(int)$file['error']:UPLOAD_ERR_NO_FILE;
	if(UPLOAD_ERR_OK!==$error){
		wp_send_json_error(['message'=>'خطا در بارگذاری فایل SVG.'],400);
	}

	$tmp_name=isset($file['tmp_name'])?(string)$file['tmp_name']:'';
	if($tmp_name===''||!is_uploaded_file($tmp_name)){
		wp_send_json_error(['message'=>'فایل بارگذاری‌شده معتبر نیست.'],400);
	}

	$size=isset($file['size'])?(int)$file['size']:0;
	if($size<20||$size>131072){
		wp_send_json_error(['message'=>'حجم فایل SVG باید کمتر از ۱۲۸ کیلوبایت باشد.'],400);
	}

	$orig_name=isset($file['name'])?sanitize_file_name(wp_unslash((string)$file['name'])):'social-icon.svg';
	$ext=strtolower(pathinfo($orig_name,PATHINFO_EXTENSION));
	if('svg'!==$ext){
		wp_send_json_error(['message'=>'فقط فایل با پسوند .svg مجاز است.'],400);
	}

	$raw=file_get_contents($tmp_name);
	if(!is_string($raw)||$raw===''){
		wp_send_json_error(['message'=>'خواندن فایل SVG ناموفق بود.'],400);
	}

	$sanitized=khaghani_sanitize_svg_markup($raw,'contact-social-svg');
	if(is_wp_error($sanitized)){
		wp_send_json_error(['message'=>$sanitized->get_error_message()],400);
	}

	$base_name=sanitize_title(pathinfo($orig_name,PATHINFO_FILENAME));
	if($base_name==='')$base_name='social-icon';
	$filename=$base_name.'.svg';

	$allow_svg=static function($mimes){
		$mimes['svg']='image/svg+xml';
		return $mimes;
	};
	add_filter('upload_mimes',$allow_svg,99);
	try{
		$upload=wp_upload_bits($filename,null,$sanitized);
	}finally{
		remove_filter('upload_mimes',$allow_svg,99);
	}

	if(!is_array($upload)||!empty($upload['error'])||empty($upload['file'])){
		$msg=is_array($upload)&&!empty($upload['error'])?(string)$upload['error']:'ذخیره فایل SVG ناموفق بود.';
		wp_send_json_error(['message'=>$msg],500);
	}

	$attachment=[
		'guid'=>isset($upload['url'])?esc_url_raw((string)$upload['url']):'',
		'post_mime_type'=>'image/svg+xml',
		'post_title'=>sanitize_text_field($base_name),
		'post_content'=>'',
		'post_status'=>'inherit',
	];
	$attachment_id=wp_insert_attachment($attachment,$upload['file']);
	if(is_wp_error($attachment_id)||!$attachment_id){
		@unlink($upload['file']);
		wp_send_json_error(['message'=>'ثبت آیکون SVG در کتابخانه رسانه ناموفق بود.'],500);
	}

	update_post_meta($attachment_id,'_khaghani_sanitized_svg','1');
	$preview_svg=khaghani_render_sanitized_svg_attachment($attachment_id,'contact-social-svg');

	wp_send_json_success([
		'attachment_id'=>(int)$attachment_id,
		'filename'=>basename((string)$upload['file']),
		'svg'=>$preview_svg,
	]);
}
add_action('wp_ajax_khaghani_upload_social_svg','khaghani_ajax_upload_social_svg');
