<?php
defined('ABSPATH')||exit;
$related_title=khaghani_copy('shared','article_related_title');
if($related_title==='')return;
$related_posts=khaghani_related_articles(get_the_ID(),3);
if(!$related_posts)return;
global $post;
$original_post=$post;
?>
<section class="kh-article__related" aria-labelledby="kh-article-related-title">
    <h2 id="kh-article-related-title" class="kh-article__section-title"><?php echo esc_html($related_title); ?></h2>
    <div class="kh-articles__grid">
        <?php foreach($related_posts as $related_post):
            $post=$related_post;
            setup_postdata($post);
            get_template_part('template-parts/articles/card',null,['related'=>true]);
        endforeach;
        $post=$original_post;
        wp_reset_postdata();
        ?>
    </div>
</section>
