<?php
defined('ABSPATH')||exit;

$shop_url=khaghani_vehicle_archive_url();
$home_vehicle=khaghani_current_vehicle_id();
$home_vehicle_query=$home_vehicle?khaghani_vehicle_tax_query($home_vehicle):[];
$home_brand_banners=[];
if(taxonomy_exists('product_brand')){
    $home_brand_terms=get_terms(['taxonomy'=>'product_brand','hide_empty'=>false,'parent'=>0,'orderby'=>'name','order'=>'ASC']);
    if(!is_wp_error($home_brand_terms)&&$home_brand_terms){
        foreach($home_brand_terms as $home_brand_term){
            $home_brand_has_current_image=metadata_exists('term',$home_brand_term->term_id,'khaghani_brand_banner_image');
            $home_brand_image=$home_brand_has_current_image?absint(get_term_meta($home_brand_term->term_id,'khaghani_brand_banner_image',true)):0;
            if(!$home_brand_has_current_image){
                foreach(['khaghani_brand_banner_image_1','khaghani_brand_banner_image_2'] as $home_brand_legacy_meta){
                    $home_brand_legacy_image=absint(get_term_meta($home_brand_term->term_id,$home_brand_legacy_meta,true));
                    if($home_brand_legacy_image&&wp_attachment_is_image($home_brand_legacy_image)){$home_brand_image=$home_brand_legacy_image;break;}
                }
            }
            if(!$home_brand_image||!wp_attachment_is_image($home_brand_image))continue;
            $home_brand_url=get_term_link($home_brand_term,'product_brand');
            if(is_wp_error($home_brand_url))continue;
            $home_brand_banners[]=['term'=>$home_brand_term,'url'=>$home_brand_url,'image'=>$home_brand_image];
        }
    }
}
?>

<?php if($home_brand_banners): ?>
<section class="home-brand-section container" aria-labelledby="home-brands-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_brands_kicker')); ?></p>
            <h2 id="home-brands-title"><?php echo esc_html(khaghani_copy('home','sections_brands_title')?:khaghani_copy_fields('home')['sections_brands_title'][2]); ?></h2>
        </div>
    </div>
    <div class="home-brand-banners">
        <?php foreach($home_brand_banners as $home_brand_banner): ?>
        <a class="home-brand-banner" href="<?php echo esc_url($home_brand_banner['url']); ?>" aria-label="<?php echo esc_attr($home_brand_banner['term']->name); ?>">
            <?php echo wp_get_attachment_image($home_brand_banner['image'],'large',false,['class'=>'home-brand-banner__image','alt'=>'','loading'=>'lazy','decoding'=>'async']); ?>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section id="car-models" class="home-models-section container" aria-labelledby="home-models-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_models_kicker')); ?></p>
            <h2 id="home-models-title"><?php echo esc_html(khaghani_copy('home','sections_models_title')?:khaghani_copy_fields('home')['sections_models_title'][2]); ?></h2>
        </div>
    </div>
    <div class="home-model-browser">
        <?php echo do_shortcode('[khaghani_brand_widget]'); ?>
    </div>
</section>

<?php $home_categories=khaghani_get_home_product_category_terms(8); if($home_categories): ?>
<section class="kh-home-categories container" aria-labelledby="home-categories-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_categories_kicker')); ?></p>
            <h2 id="home-categories-title"><?php echo esc_html(khaghani_copy('home','sections_categories_title')?:khaghani_copy_fields('home')['sections_categories_title'][2]); ?></h2>
        </div>
        <a class="home-section-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(khaghani_copy('home','sections_categories_link')?:__('مشاهده فروشگاه','khaghani-shop')); ?></a>
    </div>
    <div class="kh-home-categories__grid">
        <?php foreach($home_categories as $home_category): $home_category_url=get_term_link($home_category); if(is_wp_error($home_category_url))continue; $home_category_image=absint(get_term_meta($home_category->term_id,'thumbnail_id',true)); ?>
        <a class="kh-home-category" href="<?php echo esc_url($home_category_url); ?>">
            <span class="kh-home-category__image"><?php if($home_category_image&&wp_attachment_is_image($home_category_image)): ?><?php echo wp_get_attachment_image($home_category_image,'woocommerce_thumbnail',false,['loading'=>'lazy','decoding'=>'async']); ?><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg><?php endif; ?></span>
            <span class="kh-home-category__name"><?php echo esc_html($home_category->name); ?></span>
            <span class="kh-home-category__count"><?php echo esc_html(number_format_i18n($home_category->count)); ?> محصول</span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php
$home_best_args=[
    'post_type'=>'product',
    'post_status'=>'publish',
    'posts_per_page'=>4,
    'meta_key'=>'total_sales',
    'meta_query'=>[['key'=>'total_sales','value'=>0,'compare'=>'>','type'=>'NUMERIC']],
    'orderby'=>['meta_value_num'=>'DESC','date'=>'DESC'],
    'ignore_sticky_posts'=>true,
    'no_found_rows'=>true,
];
if($home_vehicle_query)$home_best_args['tax_query']=[$home_vehicle_query];
$home_best_products=function_exists('wc_get_product')?new WP_Query($home_best_args):null;
if($home_best_products&&$home_best_products->have_posts()):
?>
<section id="best-sellers" class="home-products home-products--popular container" aria-labelledby="home-best-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_best_kicker')); ?></p>
            <h2 id="home-best-title"><?php echo esc_html(khaghani_copy('home','sections_best_title')?:khaghani_copy_fields('home')['sections_best_title'][2]); ?></h2>
        </div>
        <a class="home-section-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(khaghani_copy('home','sections_best_link')?:__('مشاهده فروشگاه','khaghani-shop')); ?></a>
    </div>
    <div class="product-cards-grid">
        <?php foreach($home_best_products->posts as $home_post): khaghani_render_product_card(wc_get_product($home_post),'home'); endforeach; ?>
    </div>
</section>
<?php wp_reset_postdata(); endif; ?>

<?php
$home_latest_args=[
    'post_type'=>'product',
    'post_status'=>'publish',
    'posts_per_page'=>4,
    'orderby'=>'date',
    'order'=>'DESC',
    'ignore_sticky_posts'=>true,
    'no_found_rows'=>true,
];
if($home_vehicle_query)$home_latest_args['tax_query']=[$home_vehicle_query];
$home_latest_products=function_exists('wc_get_product')?new WP_Query($home_latest_args):null;
?>
<section id="new-products" class="home-products home-products--latest" aria-labelledby="home-latest-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_latest_kicker')); ?></p>
                <h2 id="home-latest-title"><?php echo esc_html(khaghani_copy('home','sections_latest_title')?:khaghani_copy_fields('home')['sections_latest_title'][2]); ?></h2>
            </div>
            <a class="home-section-link" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(khaghani_copy('home','sections_latest_link')?:__('مشاهده فروشگاه','khaghani-shop')); ?></a>
        </div>
        <div class="product-cards-grid">
            <?php if($home_latest_products&&$home_latest_products->have_posts()): foreach($home_latest_products->posts as $home_post): khaghani_render_product_card(wc_get_product($home_post),'home'); endforeach; wp_reset_postdata(); ?>
            <?php else: ?><p class="kh-home-products-empty"><?php echo esc_html(khaghani_copy('home','sections_latest_empty')); ?></p><?php endif; ?>
        </div>
    </div>
</section>

<?php
$home_faqs=[
    [
        'question'=>khaghani_copy('home','faq_1_question'),
        'answer'=>khaghani_copy('home','faq_1_answer'),
    ],
    [
        'question'=>khaghani_copy('home','faq_2_question'),
        'answer'=>khaghani_copy('home','faq_2_answer'),
    ],
    [
        'question'=>khaghani_copy('home','faq_3_question'),
        'answer'=>khaghani_copy('home','faq_3_answer'),
    ],
    [
        'question'=>khaghani_copy('home','faq_4_question'),
        'answer'=>str_replace('افزودن به سبد خرید','سفارش',khaghani_copy('home','faq_4_answer')),
    ],
];
$home_faqs=array_filter($home_faqs,static fn($item)=>$item['question']!==''&&$item['answer']!=='');
if(!$home_faqs)return;
?>
<section id="faq" class="home-faq container" aria-labelledby="home-faq-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','sections_faq_kicker')); ?></p>
            <h2 id="home-faq-title"><?php echo esc_html(khaghani_copy('home','sections_faq_title')?:khaghani_copy_fields('home')['sections_faq_title'][2]); ?></h2>
        </div>
    </div>
    <div class="faq-container">
        <?php foreach($home_faqs as $index=>$home_faq): $number=$index+1; $trigger_id='home-faq-trigger-'.$number; $panel_id='home-faq-panel-'.$number; ?>
        <article class="faq-item">
            <button type="button" class="faq-header" id="<?php echo esc_attr($trigger_id); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr($panel_id); ?>" onclick="toggleFaq(this)">
                <span><?php echo esc_html($home_faq['question']); ?></span>
                <span class="faq-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            </button>
            <div class="faq-body" id="<?php echo esc_attr($panel_id); ?>" role="region" aria-labelledby="<?php echo esc_attr($trigger_id); ?>" aria-hidden="true">
                <div class="faq-body-content"><?php echo esc_html($home_faq['answer']); ?></div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
