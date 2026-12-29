<?php
defined('ABSPATH')||exit;

get_header();
?>
<main id="primary" class="site-main kh-articles" tabindex="-1">
    <div class="container">
        <?php while(have_posts()): the_post(); ?>
            <?php get_template_part('template-parts/articles/single'); ?>
        <?php endwhile; ?>
    </div>
</main>
<?php get_footer(); ?>
