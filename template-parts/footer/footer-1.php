<?php
defined( 'ABSPATH' ) || exit;
$contact=khaghani_get_contact_info();
$phone=trim((string)($contact['phone']??''));
$phone_link=khaghani_get_phone_link($phone);
$phone_items=khaghani_get_telephone_menu_items(true);
$quick_phone=($phone&&$phone_link)?['href'=>'tel:'.$phone_link,'number'=>$phone]:($phone_items[0]??null);
$address=trim((string)($contact['address']??''));
$map_url=khaghani_get_map_url();
$email=sanitize_email((string)($contact['email']??''));
$hours=trim((string)($contact['hours']??''));
$instagram=esc_url((string)($contact['instagram_url']??''));
$shop_url=khaghani_vehicle_archive_url();
$contact_url=khaghani_contact_page_url()?:home_url('/#contact');
$default_category=absint(get_option('default_product_cat'));
$categories=function_exists('get_terms')?get_terms(['taxonomy'=>'product_cat','hide_empty'=>true,'parent'=>0,'exclude'=>$default_category?[$default_category]:[],'number'=>6,'orderby'=>'name','order'=>'ASC']):[];
if(is_wp_error($categories))$categories=[];
?>
<div id="contact" class="footer-inner">
    <div class="container">

        <div class="footer-grid">

            <!-- Col 1: About & Instagram -->
            <div class="footer-col footer-about">

                <h2 class="footer-col-heading"><?php echo esc_html(khaghani_copy('shared','footer_about_title')?:get_bloginfo('name')); ?></h2>

                <p>
                    <?php echo esc_html(khaghani_copy('shared','footer_about_text')); ?>
                </p>

                <?php if($instagram): ?><div class="instagram-card">

                    <div class="insta-left">

                        <div class="insta-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                            </svg>
                        </div>

                        <div>
                            <strong style="font-size:12px;display:block;"><?php echo esc_html(khaghani_copy('shared','footer_instagram_title')); ?></strong>
                            <span style="font-size:11px;color:#94A3B8;direction:ltr;display:block;">
                                <?php echo esc_html(khaghani_copy('shared','footer_instagram_subtitle')); ?>
                            </span>
                        </div>

                    </div>

                    <a href="<?php echo esc_url($instagram); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn-insta">
                        <?php echo esc_html(khaghani_copy('shared','footer_instagram_link')); ?>
                    </a>

                </div><?php endif; ?>

            </div>


            <!-- Col 2: Contact Info -->
            <div class="footer-col">

                <h2 class="footer-col-heading"><?php echo esc_html(khaghani_copy('shared','footer_contact')); ?></h2>

                <ul class="footer-contact-list">

                    <?php if($address): ?><li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1260D5" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>

                        <?php if($map_url): ?><a href="<?php echo esc_url($map_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($address); ?></a><?php else: ?><span><?php echo esc_html($address); ?></span><?php endif; ?>
                    </li><?php endif; ?>

                    <?php if($phone_items): ?><li class="footer-contact-phones">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        <?php get_template_part('template-parts/components/phone-list',null,['items'=>$phone_items,'context'=>'footer']); ?>
                    </li><?php endif; ?>

                    <?php if($email): ?><li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1260D5" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                        <a href="<?php echo esc_url('mailto:'.$email); ?>" dir="ltr"><?php echo esc_html($email); ?></a>
                    </li><?php endif; ?>

                    <?php if($hours): ?><li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1260D5" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <span><?php echo esc_html($hours); ?></span>
                    </li><?php endif; ?>

                </ul>

            </div>


            <!-- Col 3: Categories -->
            <div class="footer-col">

                <h2 class="footer-col-heading"><?php echo esc_html(khaghani_copy('shared','footer_categories')); ?></h2>

                <ul class="footer-links-list">
                    <?php foreach($categories as $category): $category_url=get_term_link($category); if(is_wp_error($category_url))continue; ?><li><a href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category->name); ?></a></li><?php endforeach; ?>
                    <?php if(!$categories): ?><li><a href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(khaghani_copy('shared','footer_catalog')); ?></a></li><?php endif; ?>
                </ul>

            </div>


            <!-- Col 4: Quick Links & Trust -->
            <div class="footer-col">

                <h2 class="footer-col-heading"><?php echo esc_html(khaghani_copy('shared','footer_support')); ?></h2>

                <ul class="footer-links-list">
                    <li><a href="<?php echo esc_url(khaghani_articles_url()); ?>"><?php echo esc_html(khaghani_articles_label()); ?></a></li>
                    <li>
                        <a href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(khaghani_copy('shared','footer_vehicle')); ?></a>
                    </li>

                    <li>
                        <a href="<?php echo esc_url($contact_url); ?>"><?php echo esc_html(khaghani_copy('shared','footer_contact_link')); ?></a>
                    </li>

                    <li>
                        <a href="<?php echo esc_url(home_url('/#faq')); ?>"><?php echo esc_html(khaghani_copy('shared','footer_guide')); ?></a>
                    </li>
                </ul>

                <p class="footer-support-note"><?php echo esc_html(khaghani_copy('shared','footer_note')); ?></p>

            </div>

        </div>


        <!-- Copyright Bar -->
        <div class="footer-copyright">

            <div>
                <?php echo esc_html(khaghani_copy('shared','footer_rights')); ?>
            </div>

            <div style="direction:ltr;">
                © <?php echo esc_html(wp_date('Y').' '.get_bloginfo('name')); ?>
            </div>

        </div>

    </div>
</div>

  <?php if($quick_phone): ?><a class="kh-quick-call" href="<?php echo esc_url($quick_phone['href'],['tel']); ?>" aria-label="<?php echo esc_attr(sprintf(__('تماس سریع با فروشگاه، %s','khaghani-shop'),$quick_phone['number'])); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg><span><?php esc_html_e('تماس سریع:','khaghani-shop'); ?> <bdi dir="ltr"><?php echo esc_html($quick_phone['number']); ?></bdi></span></a><?php endif; ?>
