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
                    <span class="contact-label-icon" aria-hidden="true">
                        <?php echo khaghani_contact_icon('clock'); ?>
                    </span>
                    <?php echo esc_html(khaghani_copy('contact','contact_eyebrow')); ?>
                </div><?php endif; ?>

                <h1><?php echo esc_html($title); ?></h1>

                <?php if($excerpt!==''): ?><p class="contact-lead"><?php echo esc_html($excerpt); ?></p><?php endif; ?>

                <div class="contact-hero-actions">
                    <?php if($phone_url): ?><a href="<?php echo esc_url($phone_url,['tel']); ?>" class="contact-button contact-button-primary">
                        <?php echo khaghani_contact_icon('phone'); ?>
                        <?php echo esc_html(khaghani_copy('contact','contact_call')?:$phone); ?>
                    </a><?php endif; ?>
                    <a href="<?php echo esc_url($shop_url); ?>" class="contact-button contact-button-light">
                        <?php echo esc_html(khaghani_copy('contact','contact_shop')?:__('فروشگاه','khaghani-shop')); ?>
                        <?php echo khaghani_contact_icon('arrow-left'); ?>
                    </a>
                </div>

                <?php if($phone_url&&count($phone_items)===1): ?><div class="contact-direct">
                    <span class="contact-direct-icon" aria-hidden="true">
                        <?php echo khaghani_contact_icon('phone'); ?>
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
                        <span class="contact-image-info-icon" aria-hidden="true">
                            <?php echo khaghani_contact_icon('shield-check'); ?>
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
                <span class="contact-method-icon" aria-hidden="true">
                    <?php echo khaghani_contact_icon('phone'); ?>
                </span>
                <div class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_phone_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_phone_description','small'); ?>
                    <?php get_template_part('template-parts/components/phone-list',null,['items'=>$phone_items,'context'=>'contact']); ?>
                </div>
            </div><?php endif; ?>

            <?php if($whatsapp): ?><a href="<?php echo esc_url($whatsapp); ?>" target="_blank" rel="noopener noreferrer" class="contact-method-card contact-method-whatsapp">
                <span class="contact-method-icon" aria-hidden="true">
                    <?php echo khaghani_contact_icon('whatsapp'); ?>
                </span>
                <span class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_whatsapp_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_whatsapp_description','small'); ?>
                    <b><?php echo esc_html(khaghani_copy('contact','contact_whatsapp_link')); ?></b>
                </span>
                <span class="contact-method-arrow" aria-hidden="true">
                    <?php echo khaghani_contact_icon('arrow-left'); ?>
                </span>
            </a><?php endif; ?>

            <?php if($instagram): ?><a href="<?php echo esc_url($instagram); ?>" target="_blank" rel="noopener noreferrer" class="contact-method-card contact-method-instagram">
                <span class="contact-method-icon" aria-hidden="true">
                    <?php echo khaghani_contact_icon('instagram'); ?>
                </span>
                <span class="contact-method-content">
                    <?php khaghani_copy_line('contact','contact_instagram_title','strong'); ?>
                    <?php khaghani_copy_line('contact','contact_instagram_description','small'); ?>
                    <b><?php echo esc_html(khaghani_copy('contact','contact_instagram_link')); ?></b>
                </span>
                <span class="contact-method-arrow" aria-hidden="true">
                    <?php echo khaghani_contact_icon('arrow-left'); ?>
                </span>
            </a><?php endif; ?>

            <?php if($address): ?><div class="contact-method-card contact-method-address">
                <span class="contact-method-icon" aria-hidden="true"><?php echo khaghani_contact_icon('location'); ?></span>
                <span class="contact-method-content"><?php khaghani_copy_line('contact','contact_address','strong'); ?><small><?php echo esc_html($address); ?></small><?php if($map_url): ?><b><a href="<?php echo esc_url($map_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(khaghani_copy('contact','contact_map')?:__('مشاهده روی نقشه','khaghani-shop')); ?></a></b><?php endif; ?></span>
            </div><?php endif; ?>

            <?php if($email): ?><a href="<?php echo esc_url('mailto:'.$email); ?>" class="contact-method-card contact-method-email">
                <span class="contact-method-icon" aria-hidden="true"><?php echo khaghani_contact_icon('email'); ?></span>
                <span class="contact-method-content"><?php khaghani_copy_line('contact','contact_email_title','strong'); ?><?php khaghani_copy_line('contact','contact_email_description','small'); ?><b dir="ltr"><?php echo esc_html($email); ?></b></span>
                <span class="contact-method-arrow" aria-hidden="true"><?php echo khaghani_contact_icon('arrow-left'); ?></span>
            </a><?php endif; ?>

            <?php if($hours): ?><div class="contact-method-card contact-method-hours">
                <span class="contact-method-icon" aria-hidden="true"><?php echo khaghani_contact_icon('clock'); ?></span>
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
            <div class="contact-final-icon" aria-hidden="true">
                <?php echo khaghani_contact_icon('help-circle'); ?>
            </div>
            <div class="contact-final-text">
                <?php khaghani_copy_line('contact','contact_final_kicker','span'); ?>
                <?php khaghani_copy_line('contact','contact_final_title','h2'); ?>
                <?php khaghani_copy_line('contact','contact_final_description','p'); ?>
            </div>
            <?php if($phone_url): ?><a href="<?php echo esc_url($phone_url,['tel']); ?>" class="contact-final-button">
                <?php echo esc_html(khaghani_copy('contact','contact_final_button')?:$phone); ?>
                <?php echo khaghani_contact_icon('arrow-left'); ?>
            </a><?php endif; ?>
        </div>
    </div>
</section>

<?php endif; ?>

</main>

<?php get_footer(); ?>
