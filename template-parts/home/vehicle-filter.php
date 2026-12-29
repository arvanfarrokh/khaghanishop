<?php
defined('ABSPATH')||exit;
?>

<section class="kh-home-vehicle home-vehicle-filter container" aria-labelledby="kh-home-vehicle-title">
    <div class="home-section-heading">
        <div>
            <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','vehicle_kicker')); ?></p>
            <h2 id="kh-home-vehicle-title"><?php echo esc_html(khaghani_copy('home','vehicle_title')); ?></h2>
        </div>
    </div>
    <p class="home-section-description"><?php echo esc_html(khaghani_copy('home','vehicle_description')); ?></p>
    <?php khaghani_render_vehicle_selector(); ?>
</section>
