<?php
defined('ABSPATH')||exit;

function khaghani_register_header_1_settings(){
add_settings_field(
'khaghani_header_1_phone',
'شماره تلفن دکمه تماس',
'khaghani_header_1_phone_field',
'khaghani-settings',
'khaghani_header_1',
['label_for'=>'khaghani_header_1_phone']
);
add_settings_field(
'khaghani_header_1_phone_menu',
'منوی شماره‌های تماس',
'khaghani_header_1_phone_menu_field',
'khaghani-settings',
'khaghani_header_1',
['label_for'=>'khaghani_header_1_phone_menu']
);
add_settings_field('khaghani_header_1_address','نشانی فروشگاه','khaghani_header_1_address_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_address']);
add_settings_field('khaghani_header_1_locations','نشانی شعبه‌ها','khaghani_header_1_locations_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_locations']);
add_settings_field('khaghani_header_1_map_url','پیوند معتبر نقشه (اختیاری)','khaghani_header_1_map_url_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_map_url']);
add_settings_field('khaghani_header_1_email','ایمیل فروشگاه','khaghani_header_1_email_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_email']);
add_settings_field('khaghani_header_1_hours','ساعات پاسخ‌گویی','khaghani_header_1_hours_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_hours']);
add_settings_field('khaghani_header_1_instagram','پیوند اینستاگرام (فوتر / پیش‌فرض)','khaghani_header_1_instagram_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_instagram']);
add_settings_field('khaghani_header_1_whatsapp','پیوند واتساپ (پیش‌فرض)','khaghani_header_1_whatsapp_field','khaghani-settings','khaghani_header_1',['label_for'=>'khaghani_header_1_whatsapp']);
}

function khaghani_header_1_phone_field(){
$contact=khaghani_get_contact_info();
$value=$contact['phone']??'';
?>
<input type="tel" id="khaghani_header_1_phone" name="khaghani_options[header_1][phone]" value="<?php echo esc_attr($value); ?>" class="regular-text" dir="ltr" placeholder="09127095231">
<p class="description">این شماره در هدر، دکمه تماس سریع موبایل و به‌عنوان شماره جایگزین (در صورت انتخاب نشدن منوی تلفن) در فوتر و صفحه تماس استفاده می‌شود.</p>
<?php
}

function khaghani_header_1_phone_menu_field(){
$selected=khaghani_get_phone_menu_id();
$menus=wp_get_nav_menus(['orderby'=>'name']);
if(!is_array($menus))$menus=[];
$menus_url=admin_url('nav-menus.php');
$valid_items=$selected?khaghani_get_telephone_menu_items(false):[];
?>
<select id="khaghani_header_1_phone_menu" name="khaghani_options[header_1][phone_menu]" class="regular-text">
    <option value="0"<?php selected($selected,0); ?>><?php esc_html_e('— انتخاب نشده (استفاده از شماره تلفن پیش‌فرض) —','khaghani-shop'); ?></option>
    <?php foreach($menus as $menu): if(!$menu instanceof WP_Term)continue; ?>
        <option value="<?php echo esc_attr((string)$menu->term_id); ?>"<?php selected($selected,(int)$menu->term_id); ?>><?php echo esc_html($menu->name); ?></option>
    <?php endforeach; ?>
</select>
<p class="description">
    <?php esc_html_e('یک فهرست وردپرس با پیوندهای دلخواه از نوع','khaghani-shop'); ?>
    <code dir="ltr">tel:031XXXXXXXX</code>
    <?php esc_html_e('و عنوان‌های دلخواه (مانند دفتر مرکزی، مدیر فروش، پشتیبانی) در','khaghani-shop'); ?>
    <a href="<?php echo esc_url($menus_url); ?>"><?php esc_html_e('نمایش ← فهرست‌ها','khaghani-shop'); ?></a>
    <?php esc_html_e('بسازید و اینجا انتخاب کنید تا به‌صورت هماهنگ در فوتر و صفحه تماس نمایش داده شود. فقط پیوندهای معتبر tel: نمایش داده می‌شوند.','khaghani-shop'); ?>
</p>
<?php if($selected>0&&!$valid_items): ?>
    <p class="description"><?php esc_html_e('هشدار: فهرست انتخاب‌شده در حال حاضر هیچ پیوند معتبر tel: ندارد؛ تا زمان افزودن شماره معتبر، شماره تلفن پیش‌فرض نمایش داده می‌شود.','khaghani-shop'); ?></p>
<?php endif; ?>
<?php
}

function khaghani_header_1_address_field(){
$contact=khaghani_get_contact_info();
?><textarea id="khaghani_header_1_address" name="khaghani_options[header_1][address]" rows="3" class="large-text"><?php echo esc_textarea($contact['address']??''); ?></textarea><?php
}
function khaghani_header_1_locations_field(){
$contact=khaghani_get_contact_info();
?><textarea id="khaghani_header_1_locations" name="khaghani_options[header_1][locations]" rows="5" class="large-text" dir="rtl"><?php echo esc_textarea($contact['locations']??''); ?></textarea><p class="description">هر شعبه را در یک خط وارد کنید: نام شعبه | نشانی | پیوند نقشه (پیوند اختیاری و فقط http/https). اگر خالی باشد، نشانی فروشگاه بالا نمایش داده می‌شود.</p><?php
}
function khaghani_header_1_map_url_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_map_url" name="khaghani_options[header_1][map_url]" value="<?php echo esc_attr($contact['map_url']??''); ?>" class="large-text" dir="ltr" placeholder="https://maps.google.com/..."><p class="description">فقط در صورت وارد کردن پیوند معتبر، نشانی به نقشه متصل می‌شود.</p><?php
}
function khaghani_header_1_email_field(){
$contact=khaghani_get_contact_info();
?><input type="email" id="khaghani_header_1_email" name="khaghani_options[header_1][email]" value="<?php echo esc_attr($contact['email']??''); ?>" class="regular-text" dir="ltr"><?php
}
function khaghani_header_1_hours_field(){
$contact=khaghani_get_contact_info();
?><input type="text" id="khaghani_header_1_hours" name="khaghani_options[header_1][hours]" value="<?php echo esc_attr($contact['hours']??''); ?>" class="large-text"><?php
}
function khaghani_header_1_instagram_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_instagram" name="khaghani_options[header_1][instagram_url]" value="<?php echo esc_attr($contact['instagram_url']??''); ?>" class="large-text" dir="ltr"><p class="description">برای نمایش در فوتر و حفظ سازگاری با تنظیمات قبلی نگه‌داری می‌شود.</p><?php
}
function khaghani_header_1_whatsapp_field(){
$contact=khaghani_get_contact_info();
?><input type="url" id="khaghani_header_1_whatsapp" name="khaghani_options[header_1][whatsapp_url]" value="<?php echo esc_attr($contact['whatsapp_url']??''); ?>" class="large-text" dir="ltr"><p class="description">برای حفظ سازگاری با تنظیمات قبلی نگه‌داری می‌شود؛ شبکه‌های اجتماعی صفحه تماس از بخش زیر مدیریت می‌شوند.</p><?php
}

function khaghani_render_social_admin_row($index,$item,$builtin_icons){
$prefix='khaghani_options[header_1][social_networks]['.$index.']';
$id=(string)($item['id']??'');
$label=(string)($item['label']??'');
$description=(string)($item['description']??'');
$cta=(string)($item['cta']??'');
$url=(string)($item['url']??'');
$icon_type=(string)($item['icon_type']??'builtin');
if(!in_array($icon_type,['builtin','svg','media'],true))$icon_type='builtin';
$icon_key=(string)($item['icon_key']??'globe');
if(!isset($builtin_icons[$icon_key]))$icon_key='globe';
$icon_id=absint($item['icon_id']??0);
$enabled=!isset($item['enabled'])||!empty($item['enabled']);

$attachment_label='';
if($icon_id>0&&'attachment'===get_post_type($icon_id)){
	$file=get_attached_file($icon_id);
	$attachment_label=$file?basename((string)$file):('#'.$icon_id);
}
$preview_markup=khaghani_render_social_icon(['icon_type'=>$icon_type,'icon_key'=>$icon_key,'icon_id'=>$icon_id]);
?>
<article class="kh-social-item<?php if(!$enabled)echo ' is-disabled'; ?>" data-social-item>
	<input type="hidden" name="<?php echo esc_attr($prefix.'[id]'); ?>" data-field="id" value="<?php echo esc_attr($id); ?>">

	<header class="kh-social-item__head">
		<div class="kh-social-item__identity">
			<div class="kh-social-item__preview kh-social-item__preview--header" data-social-preview aria-hidden="true">
				<?php echo $preview_markup; ?>
			</div>
			<strong class="kh-social-item__title" data-social-heading><?php echo esc_html($label!==''?$label:'شبکه اجتماعی جدید'); ?></strong>
		</div>
		<div class="kh-social-item__head-actions">
			<label class="kh-social-item__toggle">
				<input type="checkbox" name="<?php echo esc_attr($prefix.'[enabled]'); ?>" data-field="enabled" value="1"<?php checked($enabled); ?>>
				<span>فعال در صفحه تماس</span>
			</label>
			<div class="kh-social-item__controls" role="group" aria-label="ترتیب و حذف">
				<button type="button" class="button kh-social-item__move-btn" data-social-move="up" aria-label="انتقال به بالا" title="انتقال به بالا">↑</button>
				<button type="button" class="button kh-social-item__move-btn" data-social-move="down" aria-label="انتقال به پایین" title="انتقال به پایین">↓</button>
				<button type="button" class="button button-link-delete kh-social-item__delete-btn" data-social-remove>حذف</button>
			</div>
		</div>
	</header>

	<div class="kh-social-item__grid">
		<label class="kh-social-field">
			<span class="kh-social-field__label">نام شبکه اجتماعی</span>
			<input type="text" name="<?php echo esc_attr($prefix.'[label]'); ?>" data-field="label" value="<?php echo esc_attr($label); ?>" placeholder="مثلاً: تلگرام، لینکدین، واتساپ">
		</label>
		<label class="kh-social-field">
			<span class="kh-social-field__label">پیوند پروفایل (URL)</span>
			<input type="url" name="<?php echo esc_attr($prefix.'[url]'); ?>" data-field="url" value="<?php echo esc_attr($url); ?>" dir="ltr" placeholder="https://...">
		</label>
		<label class="kh-social-field">
			<span class="kh-social-field__label">توضیح کوتاه کارت (اختیاری)</span>
			<input type="text" name="<?php echo esc_attr($prefix.'[description]'); ?>" data-field="description" value="<?php echo esc_attr($description); ?>" placeholder="مثلاً: کانال رسمی و پاسخ‌گویی سریع">
		</label>
		<label class="kh-social-field">
			<span class="kh-social-field__label">متن پیوند کارت (اختیاری)</span>
			<input type="text" name="<?php echo esc_attr($prefix.'[cta]'); ?>" data-field="cta" value="<?php echo esc_attr($cta); ?>" placeholder="مثلاً: عضویت در کانال">
		</label>
	</div>

	<div class="kh-social-item__icon-section">
		<div class="kh-social-item__icon-section-head">
			<span class="kh-social-item__icon-section-title">تنظیمات آیکون</span>
		</div>
		<div class="kh-social-item__icon-bar">
			<div class="kh-social-item__icon-preview-box">
				<span class="kh-social-field__label">پیش‌نمایش</span>
				<div class="kh-social-item__preview kh-social-item__preview--large" data-social-preview aria-hidden="true">
					<?php echo $preview_markup; ?>
				</div>
			</div>

			<label class="kh-social-field kh-social-item__icon-type">
				<span class="kh-social-field__label">منبع آیکون</span>
				<select name="<?php echo esc_attr($prefix.'[icon_type]'); ?>" data-field="icon_type">
					<option value="builtin"<?php selected($icon_type,'builtin'); ?>>آیکون پیش‌فرض قالب</option>
					<option value="svg"<?php selected($icon_type,'svg'); ?>>بارگذاری فایل SVG امن</option>
					<option value="media"<?php selected($icon_type,'media'); ?>>انتخاب از کتابخانه رسانه</option>
				</select>
			</label>

			<div class="kh-social-item__source" data-icon-panel="builtin"<?php if($icon_type!=='builtin')echo ' hidden'; ?>>
				<label class="kh-social-field">
					<span class="kh-social-field__label">انتخاب آیکون پیش‌فرض</span>
					<select name="<?php echo esc_attr($prefix.'[icon_key]'); ?>" data-field="icon_key">
						<?php foreach($builtin_icons as $key=>$info): ?>
							<option value="<?php echo esc_attr($key); ?>"<?php selected($icon_key,$key); ?>><?php echo esc_html($info['label']); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>

			<div class="kh-social-item__source kh-social-item__source--upload" data-icon-panel="svg"<?php if($icon_type!=='svg')echo ' hidden'; ?>>
				<span class="kh-social-field__label">فایل SVG سفارشی (پاک‌سازی امنیتی خودکار، حداکثر ۱۲۸ کیلوبایت)</span>
				<div class="kh-social-item__media-actions">
					<input type="file" accept=".svg,image/svg+xml" class="kh-social-item__file-input" data-social-svg-file hidden>
					<button type="button" class="button" data-social-upload-svg>بارگذاری فایل SVG</button>
					<button type="button" class="button button-link-delete" data-social-clear-icon<?php if($icon_id<1||$icon_type!=='svg')echo ' hidden'; ?>>حذف آیکون</button>
					<span class="kh-social-item__filename" data-social-filename><?php echo esc_html($icon_type==='svg'&&$attachment_label!==''?$attachment_label:'فایلی انتخاب نشده'); ?></span>
				</div>
			</div>

			<div class="kh-social-item__source kh-social-item__source--media" data-icon-panel="media"<?php if($icon_type!=='media')echo ' hidden'; ?>>
				<span class="kh-social-field__label">تصویر از کتابخانه رسانه وردپرس</span>
				<div class="kh-social-item__media-actions">
					<button type="button" class="button" data-social-pick-media>انتخاب از کتابخانه رسانه</button>
					<button type="button" class="button button-link-delete" data-social-clear-icon<?php if($icon_id<1||$icon_type!=='media')echo ' hidden'; ?>>حذف تصویر</button>
					<span class="kh-social-item__filename" data-social-media-filename><?php echo esc_html($icon_type==='media'&&$attachment_label!==''?$attachment_label:'تصویری انتخاب نشده'); ?></span>
				</div>
			</div>
		</div>

		<input type="hidden" name="<?php echo esc_attr($prefix.'[icon_id]'); ?>" data-field="icon_id" value="<?php echo esc_attr($icon_id>0?(string)$icon_id:''); ?>">
		<p class="kh-social-item__status" data-social-status role="status" aria-live="polite" hidden></p>
	</div>
</article>
<?php
}

function khaghani_header_1_social_networks_field(){
$items=khaghani_get_social_networks(false);
$builtin_icons=khaghani_social_builtin_icons();
?>
<div class="kh-social-manager" data-social-manager>
	<input type="hidden" name="khaghani_options[header_1][social_networks_managed]" value="1">
	<div class="kh-social-manager__list" data-social-list>
		<?php foreach($items as $idx=>$item): ?>
			<?php khaghani_render_social_admin_row($idx,$item,$builtin_icons); ?>
		<?php endforeach; ?>
	</div>
	<p class="kh-social-manager__empty" data-social-empty<?php if(!empty($items))echo ' hidden'; ?>>هنوز شبکه اجتماعی ثبت نشده است. با دکمه زیر اولین شبکه را اضافه کنید.</p>
	<div class="kh-social-manager__footer">
		<button type="button" class="button button-secondary kh-social-manager__add-btn" data-social-add>+ افزودن شبکه اجتماعی</button>
	</div>
	<template id="kh-social-row-template">
		<?php khaghani_render_social_admin_row('__INDEX__',[
			'id'=>'',
			'label'=>'',
			'description'=>'',
			'cta'=>'',
			'url'=>'',
			'icon_type'=>'builtin',
			'icon_key'=>'globe',
			'icon_id'=>0,
			'enabled'=>true,
		],$builtin_icons); ?>
	</template>
</div>
<?php
}

function khaghani_render_contact_social_section(){
?>
<section class="kh-social-section" aria-labelledby="kh-social-section-title">
	<header class="kh-social-section__head">
		<div class="kh-social-section__head-text">
			<h3 id="kh-social-section-title">شبکه‌های اجتماعی صفحه تماس</h3>
			<p class="description">شبکه‌های اجتماعی نمایش‌داده‌شده در صفحه تماس با ما را اضافه، ویرایش، فعال/غیرفعال و مرتب کنید. برای هر شبکه می‌توانید آیکون پیش‌فرض قالب، فایل SVG پاک‌سازی‌شده یا تصویر از کتابخانه رسانه انتخاب کنید.</p>
		</div>
	</header>
	<?php khaghani_header_1_social_networks_field(); ?>
</section>
<?php
}
