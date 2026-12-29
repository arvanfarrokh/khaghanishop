<?php
defined('ABSPATH')||exit;

$options=get_option('khaghani_options',[]);
$hero=$options['hero']??[];
$home_id=khaghani_copy_page_id('home');
$hero_image_id=$home_id&&!post_password_required($home_id)?get_post_thumbnail_id($home_id):0;

if(!$hero_image_id||!wp_attachment_is_image($hero_image_id))$hero_image_id=0;

$hero['badge']=khaghani_copy('home','hero_badge',$hero['badge']??'');
$hero['description']=khaghani_page_excerpt($home_id);
$hero['caption']=$hero_image_id?(string)wp_get_attachment_caption($hero_image_id):'';

$brand_ids=array_map('absint',$hero['brands']??[]);
?>

<section class="hero-banner">
    <div class="container">
        <div class="hero-grid<?php echo $hero_image_id?' hero-grid--has-image':' hero-grid--content-only'; ?>">
            <?php if($hero_image_id): ?>
            <figure class="hero-main-image">
                <?php echo wp_get_attachment_image($hero_image_id,'large',false,['alt'=>get_post_meta($hero_image_id,'_wp_attachment_image_alt',true),'loading'=>'eager','fetchpriority'=>'high','decoding'=>'async']); ?>
                <?php if($hero['caption']!==''): ?><figcaption><?php echo esc_html($hero['caption']); ?></figcaption><?php endif; ?>
            </figure>
            <?php endif; ?>

            <div class="hero-content">
                <?php if($hero['badge']!==''): ?><div class="hero-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <?php echo esc_html($hero['badge']); ?>
                </div><?php endif; ?>

                <h1 class="hero-title">
                    <?php echo esc_html(khaghani_page_title($home_id)); ?>
                </h1>

                <?php if($hero['description']!==''): ?><p class="hero-desc"><?php echo esc_html($hero['description']); ?></p><?php endif; ?>

                <?php if($brand_ids): ?>
                <div class="hero-brands">
                    <?php foreach($brand_ids as $brand_id):
                        $term=get_term($brand_id,'product_brand');
                        if(!$term||is_wp_error($term)||$term->parent)continue;
                        $url=get_term_link($term,'product_brand');
                        if(is_wp_error($url))continue;
                        $image_id=absint(get_term_meta($term->term_id,'thumbnail_id',true));
                    ?>
                    <a class="hero-brand-item" href="<?php echo esc_url($url); ?>">
                        <?php if($image_id&&wp_attachment_is_image($image_id)): ?>
                            <?php echo wp_get_attachment_image($image_id,'medium',false,['alt'=>$term->name,'loading'=>'lazy','decoding'=>'async']); ?>
                        <?php else: ?>
                            <span class="hero-brand-placeholder"><?php echo esc_html($term->name); ?></span>
                        <?php endif; ?>
                        <strong><?php echo esc_html($term->name); ?></strong>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
