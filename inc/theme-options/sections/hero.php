<?php
defined('ABSPATH')||exit;

function khaghani_register_hero_settings(){
    add_settings_field('khaghani_hero_brands','برندهای نمایشی','khaghani_hero_brands_field','khaghani-settings','khaghani_hero',['class'=>'kh-settings__brand-row']);
}

function khaghani_hero_brands_field(){
    $options=get_option('khaghani_options',[]);
    $selected=array_map('absint',$options['hero']['brands']??[]);
    $terms=get_terms(['taxonomy'=>'product_brand','hide_empty'=>false,'parent'=>0]);
    if(is_wp_error($terms)||!$terms){
        echo '<p class="kh-settings__help">هنوز برند سطح اولی ثبت نشده است.</p>';
        return;
    }
    $brands=[];
    foreach($terms as $term)$brands[(int)$term->term_id]=$term->name;
    ?>
    <div class="khaghani-brand-settings">
        <p>برندها را انتخاب کنید و با دکمه‌های بالا و پایین، ترتیب نمایش آن‌ها را تغییر دهید.</p>
        <div class="kh-settings__brand-grid">
            <div class="khaghani-brand-available">
                <strong>برندهای موجود</strong>
                <?php foreach($brands as $id=>$name): ?>
                    <label>
                        <input type="checkbox" class="khaghani-brand-check" value="<?php echo esc_attr($id); ?>" <?php checked(in_array($id,$selected,true)); ?>>
                        <?php echo esc_html($name); ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="khaghani-brand-selected">
                <strong>ترتیب نمایش برندها</strong>
                <ul class="khaghani-brand-sortable">
                    <?php foreach($selected as $id): if(!isset($brands[$id]))continue; ?>
                        <li data-id="<?php echo esc_attr($id); ?>">
                            <span><?php echo esc_html($brands[$id]); ?></span>
                            <button type="button" class="button khaghani-brand-up" aria-label="انتقال به بالا">↑</button>
                            <button type="button" class="button khaghani-brand-down" aria-label="انتقال به پایین">↓</button>
                            <button type="button" class="button khaghani-brand-remove">حذف</button>
                            <input type="hidden" name="khaghani_options[hero][brands][]" value="<?php echo esc_attr($id); ?>">
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="description">هنوز برندی انتخاب نشده است.</p>
            </div>
        </div>
    </div>
    <?php
}
