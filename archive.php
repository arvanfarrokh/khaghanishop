<?php
defined( 'ABSPATH' ) || exit;
get_header();
if(khaghani_is_article_archive()){
    get_template_part('template-parts/articles/archive');
    get_footer();
    return;
}
?>
<main id="primary" class="site-main" tabindex="-1">
<div class="container">
<h1><?php the_archive_title(); ?></h1>
<?php if(have_posts()):while(have_posts()):the_post(); ?>
<article <?php post_class(); ?>>
<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
<?php the_excerpt(); ?>
</article>
<?php endwhile;the_posts_pagination();endif; ?>
</div>
</main>
<?php get_footer(); ?>
