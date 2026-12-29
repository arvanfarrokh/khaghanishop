<?php
defined( 'ABSPATH' ) || exit;
if(khaghani_is_article_index_request()){
    require get_home_template();
    return;
}
get_header();
?>

<main id="primary" class="site-main" tabindex="-1">
    <?php
        if ( khaghani_license_is_valid() ) {
            get_template_part('template-parts/components/hero/hero');
        } else {
            echo '<h1 class="container">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
        }
        get_template_part('template-parts/components/search/search');
        get_template_part('template-parts/home/advantages');
        get_template_part('template-parts/home/home-sections');
		get_template_part('template-parts/home/introduction');
    ?>
</main>

<?php get_footer(); ?>
