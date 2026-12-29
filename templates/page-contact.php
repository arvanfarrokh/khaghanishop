<?php
/**
 * Template Name: Khaghani Contact
 */
defined('ABSPATH')||exit;

get_header();

$contact=khaghani_get_contact_info();
$phone_items=khaghani_get_telephone_menu_items(true);
$primary_phone=$phone_items[0]??null;
$phone=$primary_phone?$primary_phone['number']:'';
$phone_url=$primary_phone?$primary_phone['href']:'';
$whatsapp=esc_url((string)($contact['whatsapp_url']??''));
$instagram=esc_url((string)($contact['instagram_url']??''));
$address=trim((string)($contact['address']??''));
$map_url=khaghani_get_map_url();
$email=sanitize_email((string)($contact['email']??''));
$hours=trim((string)($contact['hours']??''));
$shop_url=khaghani_vehicle_archive_url();
$page_id=get_queried_object_id();
$title=khaghani_page_title($page_id);
$excerpt=khaghani_page_excerpt($page_id);
$caption=(string)wp_get_attachment_caption(get_post_thumbnail_id($page_id));
$body=khaghani_native_page_content(get_queried_object_id());
$image=get_the_post_thumbnail(get_queried_object_id(),'large',['loading'=>'eager','fetchpriority'=>'high']);
?>

<main id="primary" class="contact-page" tabindex="-1">

<section class="contact-hero">
    <div class="container">
        <div class="contact-hero-grid<?php if(!$image)echo ' contact-hero-grid--no-image'; ?>">

            <div class="contact-intro">
                <?php if(khaghani_copy('contact','contact_eyebrow')!==''): ?><div class="contact-label">
                    <span class="contact-label-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 12 2.5Zm0 17a7.5 7.5 0 1 1 7.5-7.5 7.51 7.51 0 0 1-7.5 7.5Z"/><path d="M12 7a1 1 0 0 0-1 1v4.5a1 1 0 0 0 .45.83l3 2a1 1 0 0 0 1.1-1.66L13 11.96V8a1 1 0 0 0-1-1Z"/></svg>
                    </span>
                    <?php echo esc_html(khaghani_copy('contact','contact_eyebrow')); ?>
                </div><?php endif; ?>

                <h1><?php echo esc_html($title); ?></h1>

                <?php if($excerpt!==''): ?><p class="contact-lead"><?php echo esc_html($excerpt); ?></p><?php endif; ?>

                <div class="contact-hero-actions">
                    <?php if($phone_url): ?><a href="<?php echo esc_url($phone_url,['tel']); ?>" class="contact-button contact-button-primary">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
                        <?php echo esc_html(khaghani_copy('contact','contact_call')?:$phone); ?>
                    </a><?php endif; ?>
                    <a href="<?php echo esc_url($shop_url); ?>" class="contact-button contact-button-light">
                        <?php echo esc_html(khaghani_copy('contact','contact_shop')?:__('فروشگاه','khaghani-shop')); ?>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                    </a>
                </div>

                <?php if($phone_url&&count($phone_items)===1): ?><div class="contact-direct">
                    <span class="contact-direct-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
                    </span>
                    <span>
                        <?php if(!empty($primary_phone['label'])): ?><small><?php echo esc_html($primary_phone['label']); ?></small><?php else: khaghani_copy_line('contact','contact_direct','small'); endif; ?>
                        <a href="<?php echo esc_url($phone_url,['tel']); ?>" dir="ltr"><?php echo esc_html($phone); ?></a>
                    </span>
                </div><?php endif; ?>
            </div>

            <?php if($image): ?><div class="contact-hero-visual">
                <div class="contact-image-frame">
                    <?php echo $image; ?>
                    <div class="contact-image-gradient"></div>
                    <?php if($caption!==''||khaghani_copy('contact','contact_image_title')!==''): ?><div class="contact-image-info">
                        <span class="contact-image-info-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 3.5 5.5v5.3c0 5.1 3.6 9.8 8.5 11.2 4.9-1.4 8.5-6.1 8.5-11.2V5.5L12 2Zm-1.1 15.1-4-4 1.4-1.4 2.6 2.6 4.9-4.9 1.4 1.4-6.3 6.3Z"/></svg>
                        </span>
                        <span>
                            <?php khaghani_copy_line('contact','contact_image_title','strong'); ?>
                            <?php if($caption!==''): ?><small><?php echo esc_html($caption); ?></small><?php endif; ?>
                        </span>
                    </div><?php endif; ?>
                </div>
                <span class="contact-decor contact-decor-one"></span>
                <span class="contact-decor contact-decor-two"></span>
            </div><?php endif; ?>

        </div>
    </div>
</section>

<?php if($body!==''): ?><div class="container contact-page-content"><?php echo $body; ?></div><?php endif; ?>

<?php if($phone_items||$whatsapp||$instagram||$address||$email||$hours): ?>
<section class="contact-methods">
    <div class="container">

        <div class="contact-section-heading">
            <?php khaghani_copy_line('contact','contact_methods_kicker','span',' class="contact-section-kicker"'); ?>
            <?php khaghani_copy_line('contact','contact_methods_title','h2'); ?>
            <?php khaghani_copy_line('contact','contact_methods_description','p'); ?>
        </div>

        <div class="contact-method-grid">

            <?php if($phone_items): ?><div class="contact-method-card contact-method-call contact-method-call--list" id="contact-phones">
                <span class="contact-method-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.57 1 1 0 0 1-.25 1.02Z"/></svg>
                </span>
                <div class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_phone_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_phone_description','small'); ?>
                    <?php get_template_part('template-parts/components/phone-list',null,['items'=>$phone_items,'context'=>'contact']); ?>
                </div>
            </div><?php endif; ?>

            <?php if($whatsapp): ?><a href="<?php echo esc_url($whatsapp); ?>" target="_blank" rel="noopener noreferrer" class="contact-method-card contact-method-whatsapp">
                <span class="contact-method-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 3.5A11.8 11.8 0 0 0 2 17.7L.5 23.5l6-1.55A11.8 11.8 0 0 0 20.5 3.5ZM12 21a9.8 9.8 0 0 1-5-1.35l-.35-.2-3.55.92.95-3.45-.23-.36A9.8 9.8 0 1 1 12 21Zm5.4-7.35c-.3-.15-1.75-.85-2.02-.95s-.47-.15-.67.15-.77.95-.95 1.15-.35.22-.65.07a8.1 8.1 0 0 1-2.4-1.48 9 9 0 0 1-1.65-2.05c-.17-.3-.02-.47.13-.62.13-.13.3-.35.45-.52s.2-.3.3-.5.05-.37-.02-.52-.67-1.6-.92-2.2c-.25-.57-.5-.5-.67-.5h-.57c-.2 0-.52.07-.8.37s-1.05 1.02-1.05 2.47 1.07 2.87 1.22 3.07 2.1 3.2 5.07 4.47c.7.3 1.25.5 1.67.62.7.22 1.35.2 1.85.12.57-.08 1.75-.72 2-1.42s.25-1.32.17-1.45-.27-.2-.57-.35Z"/></svg>
                </span>
                <span class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_whatsapp_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_whatsapp_description','small'); ?>
                    <b><?php echo esc_html(khaghani_copy('contact','contact_whatsapp_link')); ?></b>
                </span>
                <span class="contact-method-arrow">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                </span>
            </a><?php endif; ?>

            <?php if($instagram): ?><a href="<?php echo esc_url($instagram); ?>" target="_blank" rel="noopener noreferrer" class="contact-method-card contact-method-instagram">
                <span class="contact-method-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" class="contact-svg-dot"/></svg>
                </span>
                <span class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_instagram_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_instagram_description','small'); ?>
                    <b><?php echo esc_html(khaghani_copy('contact','contact_instagram_link')); ?></b>
                </span>
                <span class="contact-method-arrow">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                </span>
            </a><?php endif; ?>

            <?php if($address): ?><div class="contact-method-card contact-method-address">
                <span class="contact-method-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <span class="contact-method-content"><?php khaghani_copy_line('contact','contact_address','strong'); ?><small><?php echo esc_html($address); ?></small><?php if($map_url): ?><b><a href="<?php echo esc_url($map_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(khaghani_copy('contact','contact_map')?:__('مشاهده روی نقشه','khaghani-shop')); ?></a></b><?php endif; ?></span>
            </div><?php endif; ?>

            <?php if($email): ?><a href="<?php echo esc_url('mailto:'.$email); ?>" class="contact-method-card contact-method-email">
                <span class="contact-method-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2Z"/><path d="m22 6-10 7L2 6"/></svg></span>
                <span class="contact-method-content"><?php khaghani_copy_line('contact','contact_email_title','strong'); ?><?php khaghani_copy_line('contact','contact_email_description','small'); ?><b dir="ltr"><?php echo esc_html($email); ?></b></span>
                <span class="contact-method-arrow"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg></span>
            </a><?php endif; ?>

            <?php if($hours): ?><div class="contact-method-card contact-method-hours">
                <span class="contact-method-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></span>
                <span class="contact-method-content"><?php khaghani_copy_line('contact','contact_hours','strong'); ?><small><?php echo esc_html($hours); ?></small></span>
            </div><?php endif; ?>

        </div>
    </div>
</section>

<?php endif; ?>

<?php if(khaghani_copy('contact','contact_final_title')!==''||khaghani_copy('contact','contact_final_description')!==''||$phone_url): ?>
<section class="contact-final">
    <div class="container">
        <div class="contact-final-inner">
            <div class="contact-final-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-2h2Zm2.07-7.75-.9.92C13.45 10.9 13 11.5 13 13h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26A2 2 0 1 0 10 7H8a4 4 0 1 1 7.07 2.25Z"/></svg>
            </div>
            <div class="contact-final-text">
                <?php khaghani_copy_line('contact','contact_final_kicker','span'); ?>
                <?php khaghani_copy_line('contact','contact_final_title','h2'); ?>
                <?php khaghani_copy_line('contact','contact_final_description','p'); ?>
            </div>
            <?php if($phone_url): ?><a href="<?php echo esc_url($phone_url,['tel']); ?>" class="contact-final-button">
                <?php echo esc_html(khaghani_copy('contact','contact_final_button')?:$phone); ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
            </a><?php endif; ?>
        </div>
    </div>
</section>

<?php endif; ?>

</main>

<?php get_footer(); ?>
