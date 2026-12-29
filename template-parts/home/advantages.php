<?php
defined('ABSPATH')||exit;

$advantages=[
    [
        'icon'=>'search',
        'title'=>khaghani_copy('home','advantage_1_title'),
        'description'=>khaghani_copy('home','advantage_1_description'),
    ],
    [
        'icon'=>'vehicle',
        'title'=>khaghani_copy('home','advantage_2_title'),
        'description'=>khaghani_copy('home','advantage_2_description'),
    ],
    [
        'icon'=>'category',
        'title'=>khaghani_copy('home','advantage_3_title'),
        'description'=>khaghani_copy('home','advantage_3_description'),
    ],
    [
        'icon'=>'info',
        'title'=>khaghani_copy('home','advantage_4_title'),
        'description'=>khaghani_copy('home','advantage_4_description'),
    ],
];

$advantages=array_filter($advantages,static fn($item)=>$item['title']!=='');
if(!$advantages)return;
$advantage_icons=[
    'search'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4.5 4.5"></path></svg>',
    'vehicle'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m5 11 1.5-4.5A2 2 0 0 1 8.4 5h7.2a2 2 0 0 1 1.9 1.5L19 11"></path><path d="M3 11h18v7H3z"></path><path d="M6 18v2m12-2v2M6 14h.01M18 14h.01"></path></svg>',
    'category'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"></rect><rect x="14" y="4" width="6" height="6" rx="1"></rect><rect x="4" y="14" width="6" height="6" rx="1"></rect><rect x="14" y="14" width="6" height="6" rx="1"></rect></svg>',
    'info'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>',
];
?>
<section id="advantages" class="kh-home-advantages" aria-labelledby="home-advantages-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <p class="home-section-kicker"><?php echo esc_html(khaghani_copy('home','advantages_kicker')); ?></p>
                <h2 id="home-advantages-title"><?php echo esc_html(khaghani_copy('home','advantages_title')?:__('مزیت‌های خرید','khaghani-shop')); ?></h2>
            </div>
        </div>
        <div class="kh-home-advantages__grid">
            <?php foreach($advantages as $advantage): ?>
            <article class="kh-home-advantage">
                <span class="kh-home-advantage__icon"><?php echo $advantage_icons[$advantage['icon']]; // Static, theme-owned SVG markup. ?></span>
                <span class="kh-home-advantage__copy">
                    <span class="kh-home-advantage__title"><?php echo esc_html($advantage['title']); ?></span>
                    <span class="kh-home-advantage__description"><?php echo esc_html($advantage['description']); ?></span>
                </span>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
