<?php
defined( 'ABSPATH' ) || exit;

$filters = $args['filters'];
$base    = $args['base'];
$archive_vehicle = KHAGHANI_VEHICLE_TAXONOMY === $base['taxonomy'] ? $base['term_id'] : 0;
$active_id       = $archive_vehicle ?: $filters['vehicle'];
$active_path     = array_fill_keys( khaghani_get_vehicle_path_ids( $active_id ), true );
$category_id     = 'product_cat' === $base['taxonomy'] ? $base['term_id'] : 0;
$clear_args      = [ 'vehicle' => 0 ] + khaghani_archive_filter_url_args( $filters );

if ( $category_id ) {
	$filters['categories'] = array_values( array_unique( array_merge( $filters['categories'], [ $category_id ] ) ) );
}

$link_args = khaghani_archive_filter_url_args( $filters );
unset( $link_args['vehicle'] );
$link_args = urlencode_deep( $link_args );
$terms     = get_terms(
	[
		'taxonomy'   => KHAGHANI_VEHICLE_TAXONOMY,
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	]
);
$children = [];

if ( ! is_wp_error( $terms ) ) {
	foreach ( $terms as $term ) {
		$children[ (int) $term->parent ][] = $term;
	}
}

$render_branch = static function ( $parent_id ) use ( &$render_branch, $children, $active_id, $active_path, $link_args ) {
	foreach ( $children[ $parent_id ] ?? [] as $term ) {
		$id  = (int) $term->term_id;
		$url = get_term_link( $term );
		?>
		<li class="kh-vehicle-tree__node<?php echo isset( $active_path[ $id ] ) ? ' is-active' : ''; ?>" data-kh-vehicle-id="<?php echo esc_attr( $id ); ?>">
			<?php if ( ! is_wp_error( $url ) ) : ?>
				<a class="kh-vehicle-tree__name" href="<?php echo esc_url( add_query_arg( $link_args, $url ) ); ?>" data-kh-vehicle-url="<?php echo esc_url( $url ); ?>"<?php if ( $id === $active_id ) : ?> aria-current="true"<?php endif; ?>><?php echo esc_html( $term->name ); ?></a>
			<?php else : ?>
				<span class="kh-vehicle-tree__name"><?php echo esc_html( $term->name ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $children[ $id ] ) ) : ?>
				<details class="kh-vehicle-tree__branch"<?php if ( isset( $active_path[ $id ] ) ) : ?> open<?php endif; ?>>
					<summary class="kh-vehicle-tree__toggle" aria-label="<?php echo esc_attr( sprintf( __( 'زیرمجموعه‌های %s', 'khaghani-shop' ), $term->name ) ); ?>">
						<svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg>
					</summary>
					<ul class="kh-vehicle-tree__children" role="list"><?php $render_branch( $id ); ?></ul>
				</details>
			<?php endif; ?>
		</li>
		<?php
	}
};
?>
<section class="kh-shop-vehicle-filter" dir="rtl" aria-labelledby="kh-shop-vehicle-title" data-kh-vehicle-tree data-archive-vehicle="<?php echo esc_attr( $archive_vehicle ); ?>" data-vehicle-category="<?php echo esc_attr( $category_id ); ?>">
	<h3 id="kh-shop-vehicle-title" tabindex="-1"><?php esc_html_e( 'انتخاب خودرو', 'khaghani-shop' ); ?></h3>
	<?php if ( ! empty( $children[0] ) ) : ?>
		<ul class="kh-vehicle-tree" role="list"><?php $render_branch( 0 ); ?></ul>
	<?php else : ?>
		<p class="kh-filter-empty"><?php esc_html_e( 'خودرویی ثبت نشده است.', 'khaghani-shop' ); ?></p>
	<?php endif; ?>
	<?php if ( ! $archive_vehicle ) : ?>
		<a class="kh-vehicle-tree__clear" data-kh-vehicle-clear href="<?php echo esc_url( add_query_arg( urlencode_deep( $clear_args ), $base['url'] ) ); ?>"<?php if ( ! $active_id ) : ?> hidden<?php endif; ?>><?php esc_html_e( 'حذف خودروی انتخاب‌شده', 'khaghani-shop' ); ?></a>
	<?php endif; ?>
</section>
