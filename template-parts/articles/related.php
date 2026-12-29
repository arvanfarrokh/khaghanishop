<?php
defined('ABSPATH')||exit;
$categories=wp_get_post_categories(get_the_ID());
$related_title=khaghani_copy('shared','article_related_title');
if(!$categories||$related_title==='')return;
$related=new WP_Query([
    'post_type'=>'post',
    'post_status'=>'publish',
    'has_password'=>false,
    'category__in'=>$categories,
    'post__not_in'=>[get_the_ID()],
    'posts_per_page'=>3,
    'ignore_sticky_posts'=>true,
    'no_found_rows'=>true
]);
if(!$related->have_posts())return;
?>
<section class="kh-article__related" aria-labelledby="kh-article-related-title">
    <h2 id="kh-article-related-title"><?php echo esc_html($related_title); ?></h2>
    <div class="kh-articles__grid">
        <?php while($related->have_posts()): $related->the_post(); ?>
            <?php get_template_part('template-parts/articles/card',null,['related'=>true]); ?>
        <?php endwhile; ?>
    </div>
</section>
<?php wp_reset_postdata(); ?>
