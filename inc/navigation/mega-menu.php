<?php
/**
 * WordPress menu driven desktop mega menu for Khaghani Shop.
 *
 * @package KhaghaniShop
 */

defined('ABSPATH') || exit;

/**
 * Build menu-shaped nodes from the real vehicle taxonomy for the vehicle section.
 *
 * @param int $parent_id Parent vehicle term.
 * @param int $depth     Current tree depth.
 * @return array
 */
function khaghani_mega_menu_vehicle_nodes($parent_id=0, $depth=0){
	if($depth >= 6 || !function_exists('khaghani_get_vehicle_children') || !defined('KHAGHANI_VEHICLE_TAXONOMY')){
		return [];
	}
	$nodes = [];
	foreach(khaghani_get_vehicle_children($parent_id) as $term){
		$url = get_term_link($term, KHAGHANI_VEHICLE_TAXONOMY);
		if(is_wp_error($url)){
			continue;
		}
		$menu_item = new stdClass();
		$menu_item->ID = 2000000000 + absint($term->term_id);
		$menu_item->khaghani_vehicle_term_id = absint($term->term_id);
		$menu_item->title = $term->name;
		$menu_item->url = $url;
		$menu_item->target = '';
		$menu_item->xfn = '';
		$nodes[] = [
			'item'=>$menu_item,
			'children'=>khaghani_mega_menu_vehicle_nodes($term->term_id, $depth+1),
		];
	}
	return $nodes;
}

/**
 * Return the assigned primary menu as an ordered tree.
 *
 * @return array
 */
function khaghani_mega_menu_primary_tree(){
	$locations = get_nav_menu_locations();
	$menu_id   = isset($locations['primary']) ? absint($locations['primary']) : 0;
	if(!$menu_id){
		return [];
	}

	static $tree_cache = [];
	if(isset($tree_cache[$menu_id])){
		return $tree_cache[$menu_id];
	}

	$items = wp_get_nav_menu_items($menu_id, ['post_status'=>'publish']);
	if(!is_array($items) || !$items){
		$tree_cache[$menu_id] = [];
		return [];
	}

	$items_by_id = [];
	foreach($items as $item){
		if(is_object($item) && !empty($item->ID)){
			$items_by_id[absint($item->ID)] = $item;
		}
	}

	$children_by_parent = [];
	$root_ids = [];
	foreach($items_by_id as $node_id=>$item){
		$parent_id = isset($item->menu_item_parent) ? absint($item->menu_item_parent) : 0;
		if($parent_id && isset($items_by_id[$parent_id])){
			$children_by_parent[$parent_id][] = $node_id;
		}else{
			$root_ids[] = $node_id;
		}
	}

	$build_node = function($node_id, $depth=0) use (&$build_node, $items_by_id, $children_by_parent){
		$node = ['item'=>$items_by_id[$node_id], 'children'=>[]];
		if($depth >= 10 || empty($children_by_parent[$node_id])){
			return $node;
		}
		foreach($children_by_parent[$node_id] as $child_id){
			$node['children'][] = $build_node($child_id, $depth+1);
		}
		return $node;
	};

	$tree = [];
	foreach($root_ids as $root_id){
		$node = $build_node($root_id);
		$fragment = (string)wp_parse_url((string)($node['item']->url ?? ''), PHP_URL_FRAGMENT);
		if(empty($node['children']) && 'car-models' === $fragment){
			$node['children'] = khaghani_mega_menu_vehicle_nodes();
		}
		$tree[] = $node;
	}
	$tree_cache[$menu_id] = $tree;
	return $tree;
}

/**
 * Return the primary menu roots which have child items.
 *
 * @return array
 */
function khaghani_mega_menu_roots(){
	$roots = [];
	foreach(khaghani_mega_menu_primary_tree() as $node){
		if(!empty($node['children'])){
			$roots[] = $node;
		}
	}
	return $roots;
}

/**
 * Mark top level menu items that have a generated mega menu panel.
 *
 * @param array    $classes Menu item classes.
 * @param WP_Post  $item    Menu item.
 * @param stdClass $args    Menu arguments.
 * @param int      $depth   Menu depth.
 * @return array
 */
function khaghani_mega_menu_item_classes($classes, $item, $args, $depth){
	if(!isset($args->theme_location) || 'primary' !== $args->theme_location || 0 !== (int)$depth){
		return $classes;
	}
	foreach(khaghani_mega_menu_roots() as $root){
		if(absint($root['item']->ID) === absint($item->ID)){
			$classes[] = 'kh-mega-menu-item';
			$classes[] = 'menu-item-has-children';
			break;
		}
	}
	return array_unique($classes);
}
add_filter('nav_menu_css_class', 'khaghani_mega_menu_item_classes', 10, 4);

/**
 * Add an accessible mega menu toggle beside the original menu link.
 *
 * @param string   $output Menu item output.
 * @param WP_Post  $item   Menu item.
 * @param int      $depth  Menu depth.
 * @param stdClass $args   Menu arguments.
 * @return string
 */
function khaghani_mega_menu_add_trigger($output, $item, $depth, $args){
	if(!isset($args->theme_location) || 'primary' !== $args->theme_location || 0 !== (int)$depth){
		return $output;
	}
	$is_mega_root = false;
	foreach(khaghani_mega_menu_roots() as $root){
		if(absint($root['item']->ID) === absint($item->ID)){
			$is_mega_root = true;
			break;
		}
	}
	if(!$is_mega_root){
		return $output;
	}

	$panel_id = 'kh-mega-panel-' . absint($item->ID);
	$label = sprintf(__('نمایش مگامنوی %s','khaghani-shop'), wp_strip_all_tags($item->title));
	$trigger = sprintf(
		'<button type="button" class="kh-submenu-toggle kh-mega-trigger" data-kh-mega-trigger data-kh-mega-panel="%1$s" aria-controls="%1$s" aria-expanded="false" aria-haspopup="true" aria-label="%2$s"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>',
		esc_attr($panel_id),
		esc_attr($label)
	);
	return $output . $trigger;
}
add_filter('walker_nav_menu_start_el', 'khaghani_mega_menu_add_trigger', 10, 4);

/**
 * Add dynamic vehicle terms as child items when the vehicle menu has no manual children.
 *
 * @param array    $items Menu items.
 * @param stdClass $args  Menu arguments.
 * @return array
 */
function khaghani_mega_menu_inject_vehicle_items($items, $args){
	if(!isset($args->theme_location) || 'primary' !== $args->theme_location || !is_array($items)){
		return $items;
	}
	$roots = khaghani_mega_menu_primary_tree();
	foreach($items as $root_index=>$root_item){
		if(!empty($root_item->menu_item_parent) || 'car-models' !== (string)wp_parse_url((string)($root_item->url ?? ''), PHP_URL_FRAGMENT)){
			continue;
		}
		$has_manual_children = false;
		foreach($items as $candidate){
			if(absint($candidate->menu_item_parent ?? 0) === absint($root_item->ID)){
				$has_manual_children = true;
				break;
			}
		}
		if($has_manual_children){
			continue;
		}
		$vehicle_nodes = [];
		foreach($roots as $root){
			if(absint($root['item']->ID) === absint($root_item->ID)){
				$vehicle_nodes = $root['children'];
				break;
			}
		}
		if(!$vehicle_nodes){
			continue;
		}

		$synthetic_items = [];
		$append_nodes = function($nodes, $parent_id) use (&$append_nodes, &$synthetic_items){
			foreach($nodes as $node){
				$source = $node['item'];
				$item = new stdClass();
				$item->ID = absint($source->ID);
				$item->db_id = $item->ID;
				$item->menu_item_parent = (string)absint($parent_id);
				$item->object_id = absint($source->khaghani_vehicle_term_id ?? 0);
				$item->object = 'custom';
				$item->type = 'custom';
				$item->type_label = __('پیوند دلخواه','khaghani-shop');
				$item->title = $source->title;
				$item->url = $source->url;
				$item->target = '';
				$item->attr_title = '';
				$item->description = '';
				$item->classes = ['menu-item','menu-item-type-custom','menu-item-object-custom'];
				if(!empty($node['children'])){
					$item->classes[] = 'menu-item-has-children';
				}
				$item->xfn = '';
				$item->current = false;
				$item->current_item_parent = false;
				$item->current_item_ancestor = false;
				$item->filter = 'raw';
				$synthetic_items[] = $item;
				if(!empty($node['children'])){
					$append_nodes($node['children'], $item->ID);
				}
			}
		};
		$append_nodes($vehicle_nodes, $root_item->ID);
		if($synthetic_items){
			array_splice($items, $root_index+1, 0, $synthetic_items);
		}
		break;
	}
	return $items;
}
add_filter('wp_nav_menu_objects', 'khaghani_mega_menu_inject_vehicle_items', 30, 2);

/**
 * Build safe attributes shared by links rendered inside the mega menu.
 *
 * @param WP_Post $item Menu item.
 * @return string
 */
function khaghani_mega_menu_link_attributes($item){
	$attributes = '';
	if(!empty($item->target)){
		$attributes .= ' target="' . esc_attr($item->target) . '"';
	}
	$rels = !empty($item->xfn) ? preg_split('/\s+/', trim((string)$item->xfn)) : [];
	if('_blank' === (string)($item->target ?? '')){
		$rels[] = 'noopener';
		$rels[] = 'noreferrer';
	}
	$rels = array_unique(array_filter($rels));
	if($rels){
		$attributes .= ' rel="' . esc_attr(implode(' ', $rels)) . '"';
	}
	return $attributes;
}

/**
 * Return the original WordPress image for the linked item.
 *
 * @param object $item Menu item.
 * @return string
 */
function khaghani_mega_menu_image($item){
	static $images = [];
	$id = absint($item->ID);
	if(isset($images[$id])){
		return $images[$id];
	}

	$attachment = 0;
	$object_id = absint($item->object_id ?? 0);
	$taxonomy = '';
	if(!empty($item->khaghani_vehicle_term_id)){
		$object_id = absint($item->khaghani_vehicle_term_id);
		$taxonomy = KHAGHANI_VEHICLE_TAXONOMY;
	}elseif('taxonomy' === ($item->type ?? '')){
		$taxonomy = $item->object;
	}
	if($taxonomy && $object_id){
		$attachment = absint(get_term_meta($object_id, 'thumbnail_id', true));
		if(!wp_attachment_is_image($attachment) && 'product_brand' === $taxonomy){
			$attachment = absint(get_term_meta($object_id, 'khaghani_brand_banner_image', true));
		}
		if(!wp_attachment_is_image($attachment) && is_object_in_taxonomy('product', $taxonomy)){
			$terms = [['taxonomy'=>$taxonomy, 'terms'=>[$object_id]]];
			if(function_exists('khaghani_archive_visibility_tax_query')){
				$terms = khaghani_archive_visibility_tax_query($terms);
			}
			$products = get_posts([
				'post_type'=>'product',
				'post_status'=>'publish',
				'posts_per_page'=>1,
				'tax_query'=>$terms,
				'meta_query'=>[['key'=>'_thumbnail_id', 'value'=>0, 'type'=>'NUMERIC', 'compare'=>'>']],
			]);
			$attachment = $products ? get_post_thumbnail_id($products[0]) : 0;
		}
	}elseif('post_type' === ($item->type ?? '') && $object_id){
		$attachment = 'attachment' === ($item->object ?? '') ? $object_id : get_post_thumbnail_id($object_id);
	}elseif('custom' === ($item->type ?? '')){
		$post_id = url_to_postid($item->url);
		if($post_id && is_post_publicly_viewable($post_id)){
			$attachment = get_post_thumbnail_id($post_id);
		}
	}

	$image = wp_attachment_is_image($attachment) ? wp_get_attachment_image($attachment, 'thumbnail', false, [
		'alt'=>'',
		'loading'=>'lazy',
		'decoding'=>'async',
		'fetchpriority'=>'low',
	]) : '';
	return $images[$id] = $image ? '<span class="kh-mega-image">' . $image . '</span>' : '';
}

/**
 * Render a recursive list of menu links.
 *
 * @param array  $nodes Menu nodes.
 * @param string $class List class.
 * @return void
 */
function khaghani_mega_menu_render_links($nodes, $class='kh-mega-links'){
	if(empty($nodes)){
		return;
	}
	echo '<ul class="' . esc_attr($class) . '">';
	foreach($nodes as $node){
		$item = $node['item'];
		echo '<li><a href="' . esc_url($item->url) . '"' . khaghani_mega_menu_link_attributes($item) . '>' . khaghani_mega_menu_image($item) . '<span>' . esc_html($item->title) . '</span></a>';
		if(!empty($node['children'])){
			khaghani_mega_menu_render_links($node['children'], 'kh-mega-links kh-mega-links--nested');
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Render category groups in the main content side of a panel.
 *
 * @param array $category Category node.
 * @return void
 */
function khaghani_mega_menu_render_groups($category){
	if(empty($category['children'])){
		return;
	}
	echo '<div class="kh-mega-groups">';
	foreach($category['children'] as $group){
		$item = $group['item'];
		echo '<section class="kh-mega-group"><h3><a href="' . esc_url($item->url) . '"' . khaghani_mega_menu_link_attributes($item) . '>' . khaghani_mega_menu_image($item) . '<span>' . esc_html($item->title) . '</span></a></h3>';
		if(!empty($group['children'])){
			khaghani_mega_menu_render_links($group['children']);
		}
		echo '</section>';
	}
	echo '</div>';
}

/**
 * Render one panel for each primary menu parent which has children.
 *
 * @return void
 */
function khaghani_mega_menu_render_panels(){
	$roots = khaghani_mega_menu_roots();
	if(!$roots){
		return;
	}
	foreach($roots as $root){
		$item = $root['item'];
		$panel_id = 'kh-mega-panel-' . absint($item->ID);
		$categories = $root['children'];
		$is_flat = !array_filter(array_column($categories, 'children'));
		$columns = min(3, count($categories));
		$root_label = sprintf(__('مگامنوی %s','khaghani-shop'), $item->title);
		?>
		<section id="<?php echo esc_attr($panel_id); ?>" class="kh-mega-panel<?php echo $is_flat?' kh-mega-panel--flat kh-mega-panel--cols-' . absint($columns):''; ?>" data-kh-mega-content aria-label="<?php echo esc_attr($root_label); ?>" aria-hidden="true" hidden inert>
			<?php if($is_flat): ?>
				<div class="kh-mega-flat">
					<div class="kh-mega-flat-heading">
						<strong><?php echo esc_html($item->title); ?></strong>
						<a href="<?php echo esc_url($item->url); ?>"<?php echo khaghani_mega_menu_link_attributes($item); ?>><?php esc_html_e('مشاهده همه','khaghani-shop'); ?> <span aria-hidden="true">‹</span></a>
					</div>
					<?php khaghani_mega_menu_render_links($categories, 'kh-mega-links kh-mega-links--cards'); ?>
				</div>
			<?php else: ?>
			<div class="kh-mega-panel__layout">
				<div class="kh-mega-panel__main">
					<?php foreach($categories as $index=>$category): $category_panel_id=$panel_id.'-category-'.absint($index); $tab_id=$category_panel_id.'-tab'; $is_active=0===$index; ?>
						<section id="<?php echo esc_attr($category_panel_id); ?>" class="kh-mega-category-content" role="tabpanel" aria-labelledby="<?php echo esc_attr($tab_id); ?>" tabindex="0" <?php echo $is_active?'':'hidden inert'; ?>>
							<div class="kh-mega-content-heading"><a href="<?php echo esc_url($category['item']->url); ?>"<?php echo khaghani_mega_menu_link_attributes($category['item']); ?>><?php echo khaghani_mega_menu_image($category['item']); ?><?php echo esc_html(sprintf(__('مشاهده همه %s','khaghani-shop'), $category['item']->title)); ?><span aria-hidden="true">‹</span></a></div>
							<?php khaghani_mega_menu_render_groups($category); ?>
						</section>
					<?php endforeach; ?>
				</div>
				<aside class="kh-mega-panel__sidebar" aria-label="<?php esc_attr_e('دسته‌بندی‌های اصلی','khaghani-shop'); ?>">
					<div class="kh-mega-panel__sidebar-heading"><strong><?php echo esc_html($item->title); ?></strong><a href="<?php echo esc_url($item->url); ?>"<?php echo khaghani_mega_menu_link_attributes($item); ?>><?php esc_html_e('مشاهده همه','khaghani-shop'); ?></a></div>
					<div class="kh-mega-category-list" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e('دسته‌بندی‌های مگامنو','khaghani-shop'); ?>">
						<?php foreach($categories as $index=>$category): $category_panel_id=$panel_id.'-category-'.absint($index); $tab_id=$category_panel_id.'-tab'; $is_active=0===$index; ?>
							<button id="<?php echo esc_attr($tab_id); ?>" class="kh-mega-category-button<?php echo $is_active?' is-active':''; ?>" type="button" role="tab" aria-controls="<?php echo esc_attr($category_panel_id); ?>" aria-selected="<?php echo $is_active?'true':'false'; ?>" tabindex="<?php echo $is_active?'0':'-1'; ?>" data-kh-mega-tab>
								<?php echo khaghani_mega_menu_image($category['item']); ?>
								<span class="kh-mega-category-name"><?php echo esc_html($category['item']->title); ?></span>
								<svg class="kh-mega-category-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m10 3-5 5 5 5"/></svg>
							</button>
						<?php endforeach; ?>
					</div>
				</aside>
			</div>
			<?php endif; ?>
		</section>
		<?php
	}
}
