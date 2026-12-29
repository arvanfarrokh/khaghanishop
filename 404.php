<?php defined( 'ABSPATH' ) || exit; ?>
<?php get_header(); ?>
<main id="primary" class="site-main" tabindex="-1">
<div class="container">
<h1>404</h1>
<?php khaghani_copy_line('shared','error_message'); ?>
<?php if(khaghani_copy('shared','error_home')!==''): ?><a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(khaghani_copy('shared','error_home')); ?></a><?php endif; ?>
</div>
</main>
<?php get_footer(); ?>
