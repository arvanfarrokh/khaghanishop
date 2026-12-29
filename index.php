<?php defined('ABSPATH')||exit; get_header(); ?>
<main id="primary" class="site-main" tabindex="-1">
    <div class="container">
        <h1><?php esc_html_e('مطالب سایت','khaghani-shop'); ?></h1>
        <?php while(have_posts()): the_post(); ?>
            <article <?php post_class(); ?>>
                <h2><a href="<?php the_permalink(); ?>"><?php echo esc_html(khaghani_page_title(get_the_ID())); ?></a></h2>
                <?php the_excerpt(); ?>
            </article>
        <?php endwhile; the_posts_pagination(); ?>
    </div>
</main>
<?php get_footer(); ?>
