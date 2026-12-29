<?php defined( 'ABSPATH' ) || exit; ?>
<?php get_header(); ?>
<main id="primary" class="site-main" tabindex="-1">
<div class="container">
<?php while(have_posts()):the_post(); ?>
<article <?php post_class(); ?>>
<h1><?php echo esc_html(khaghani_page_title(get_the_ID())); ?></h1>
<?php the_content(); wp_link_pages(); ?>
</article>
<?php endwhile; ?>
</div>
</main>
<?php get_footer(); ?>
