<?php
defined('ABSPATH')||exit;
$context=khaghani_article_archive_context();
$is_search=is_search();
$categories=is_home()||is_category()?get_categories(['hide_empty'=>true]):[];
global $wp_query;
?>
<main id="primary" class="site-main kh-articles kh-articles--archive" tabindex="-1">
    <div class="container">
        <?php get_template_part('template-parts/articles/breadcrumbs',null,['title'=>$context['title'],'term'=>$context['term']]); ?>
        <?php get_template_part('template-parts/articles/archive-header',null,$context); ?>

        <div class="kh-articles__toolbar">
            <p class="kh-articles__count">
                <strong><?php echo esc_html($is_search?__('نتایج جستجو','khaghani-shop'):(is_home()?__('آخرین مقالات','khaghani-shop'):__('فهرست مقالات','khaghani-shop'))); ?></strong>
                <?php
                $count=(int)$wp_query->found_posts;
                echo esc_html(sprintf(_n('%s مقاله','%s مقاله',$count,'khaghani-shop'),number_format_i18n($count)));
                ?>
            </p>
            <?php get_template_part('template-parts/articles/search-form',null,['fields'=>$context['search_fields']]); ?>
        </div>

        <?php if($categories): ?>
            <nav aria-label="<?php esc_attr_e('دسته‌بندی مقالات','khaghani-shop'); ?>">
                <ul class="kh-articles__pills">
                    <li><a href="<?php echo esc_url(khaghani_articles_url()); ?>"<?php if(is_home()&&!is_paged())echo ' aria-current="page"'; ?>><?php esc_html_e('همه مقالات','khaghani-shop'); ?></a></li>
                    <?php foreach($categories as $category):
                        $url=get_category_link($category);
                        if(!$url||is_wp_error($url))continue;
                        ?>
                        <li><a href="<?php echo esc_url($url); ?>"<?php if(is_category($category->term_id)&&!is_paged())echo ' aria-current="page"'; ?>><?php echo esc_html($category->name); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <?php if(have_posts()): ?>
            <div class="kh-articles__grid">
                <?php while(have_posts()): the_post(); ?>
                    <?php get_template_part('template-parts/articles/card',null,['priority'=>0===$wp_query->current_post]); ?>
                <?php endwhile; ?>
            </div>
            <?php get_template_part('template-parts/articles/pagination'); ?>
        <?php else: ?>
            <?php get_template_part('template-parts/articles/empty',null,['search'=>$is_search]); ?>
        <?php endif; ?>
        <?php if(!empty($context['bottom'])): ?><div class="kh-articles__description"><?php echo khaghani_editorial_html($context['bottom']); ?></div><?php endif; ?>
    </div>
</main>
