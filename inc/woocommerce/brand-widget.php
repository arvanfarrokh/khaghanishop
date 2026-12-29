<?php
/** Theme-integrated brand cards, vehicle model cards, and term details. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Khaghani_Shop_Brand_Catalog', false ) ) {

	final class Khaghani_Shop_Brand_Catalog {

		const TAXONOMY = 'product_brand';
		const SHORTCODE = 'khaghani_brand_widget';
		const BRAND_CARDS_SHORTCODE = 'khaghani_brand_cards';

		/**
		 * ثبت هوک‌ها؛ این متد فقط یک بار در فایل تعریف شده است.
		 */
		public static function init() {
			add_filter( 'register_taxonomy_args', array( __CLASS__, 'make_product_brand_hierarchical' ), 99, 3 );
			add_action( 'registered_taxonomy', array( __CLASS__, 'ensure_product_brand_hierarchy' ), 99, 3 );
			add_action( 'init', array( __CLASS__, 'register_shortcode' ), 100 );

			// Keep existing installations safe while the old companion plugin is active.
			if ( ! class_exists( 'Khaghani_Brand_Widget', false ) ) {
				add_action( 'admin_notices', array( __CLASS__, 'taxonomy_admin_notice' ) );
				add_action( self::TAXONOMY . '_add_form_fields', array( __CLASS__, 'add_term_fields' ) );
				add_action( self::TAXONOMY . '_edit_form_fields', array( __CLASS__, 'edit_term_fields' ), 10, 2 );
				add_action( 'created_' . self::TAXONOMY, array( __CLASS__, 'save_term_fields' ) );
				add_action( 'edited_' . self::TAXONOMY, array( __CLASS__, 'save_term_fields' ) );
			}
		}

		/** Keep the existing WooCommerce brand taxonomy and enable its native parent/child controls. */
		public static function make_product_brand_hierarchical( $args, $taxonomy, $object_type ) {
			if ( self::TAXONOMY !== $taxonomy || ! in_array( 'product', (array) $object_type, true ) ) {
				return $args;
			}

			$args['hierarchical'] = true;
			return $args;
		}

		/** Fallback for a taxonomy registered before its arguments could be filtered. */
		public static function ensure_product_brand_hierarchy( $taxonomy, $object_type, $args ) {
			if ( self::TAXONOMY !== $taxonomy || ! in_array( 'product', (array) $object_type, true ) ) {
				return;
			}

			global $wp_taxonomies;
			if ( isset( $wp_taxonomies[ self::TAXONOMY ] ) ) {
				$wp_taxonomies[ self::TAXONOMY ]->hierarchical = true;
			}
		}

		/**
		 * ثبت شورت‌کد.
		 */
		public static function register_shortcode() {
			remove_shortcode( self::SHORTCODE );
			remove_shortcode( self::BRAND_CARDS_SHORTCODE );
			add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
			add_shortcode( self::BRAND_CARDS_SHORTCODE, array( __CLASS__, 'render_brand_cards' ) );
		}

		/**
		 * هشدار مدیریتی در صورت ثبت نبودن taxonomy.
		 */
		public static function taxonomy_admin_notice() {
			if ( ! current_user_can( 'manage_options' ) || taxonomy_exists( self::TAXONOMY ) ) {
				return;
			}

			echo '<div class="notice notice-error"><p>';
				echo esc_html__(
					'طبقه‌بندی برند خودرو در دسترس نیست. مطمئن شوید ووکامرس فعال است.',
					'khaghani-shop'
				);
			echo '</p></div>';
		}

		/**
		 * شش فیلد اختصاصی افزونه:
		 * سال شروع/پایان برای مدل‌ها یا نسل‌ها؛ چهار فیلد دیگر برای برندهای اصلی.
		 * نام، نامک، توضیح و تصویر از امکانات خود taxonomy خوانده می‌شوند.
		 */
		private static function term_field_definitions() {
			return array(
				'khaghani_year_start' => array(
					'label'       => 'سال شروع تولید (مدل یا نسل)',
					'type'        => 'number',
					'group'       => 'model',
					'description' => 'مثلاً 2007',
				),
				'khaghani_year_end' => array(
					'label'       => 'سال پایان تولید (مدل یا نسل)',
					'type'        => 'number',
					'group'       => 'model',
					'description' => 'مثلاً 2018؛ اگر هنوز تولید می‌شود خالی بگذارید.',
				),
				'khaghani_brand_badge_text' => array(
					'label'       => 'متن نشان برند (فقط برند اصلی)',
					'type'        => 'text',
					'group'       => 'brand',
					'description' => 'مثلاً KIA MOTORS یا HYUNDAI',
				),
				'khaghani_brand_badge_class' => array(
					'label'       => 'کلاس CSS نشان (فقط برند اصلی)',
					'type'        => 'text',
					'group'       => 'brand',
					'description' => 'مثلاً kia یا hyundai؛ بدون نقطه.',
				),
				'khaghani_brand_slogan' => array(
					'label'       => 'شعار برند (فقط برند اصلی)',
					'type'        => 'text',
					'group'       => 'brand',
					'description' => 'متن کوتاه معرفی برند.',
				),
				'khaghani_latin_name' => array(
					'label'       => 'نام لاتین برند (فقط برند اصلی)',
					'type'        => 'text',
					'group'       => 'brand',
					'description' => 'مثلاً KIA MOTORS یا HYUNDAI.',
				),
			);
		}

		private static function render_term_field( $key, $field, $value = '' ) {
			$id    = esc_attr( $key );
			$name  = esc_attr( $key );
			$label = esc_html( $field['label'] );
			$desc  = esc_html( $field['description'] );
			$type  = esc_attr( $field['type'] );
			$value = ( 'number' === $field['type'] && '' !== $value ) ? absint( $value ) : $value;

			echo '<label for="' . $id . '">' . $label . '</label>';
			echo '<input class="regular-text" type="' . $type . '" name="' . $name . '" id="' . $id . '" value="' . esc_attr( $value ) . '"';
			if ( 'number' === $field['type'] ) {
				echo ' min="1900" max="2100" step="1" inputmode="numeric"';
			}
			echo '>';
			echo '<p class="description">' . $desc . '</p>';
		}

		public static function add_term_fields() {
			wp_nonce_field( 'khaghani_save_term_fields', 'khaghani_term_fields_nonce' );

			foreach ( self::term_field_definitions() as $key => $field ) {
				echo '<div class="form-field">';
				self::render_term_field( $key, $field );
				echo '</div>';
			}
		}

		public static function edit_term_fields( $term, $taxonomy ) {
			echo '<tr class="form-field"><th scope="row" colspan="2">';
			wp_nonce_field( 'khaghani_save_term_fields', 'khaghani_term_fields_nonce' );
			echo '</th></tr>';

			foreach ( self::term_field_definitions() as $key => $field ) {
				$value = get_term_meta( $term->term_id, $key, true );
				echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
				echo '<input class="regular-text" type="' . esc_attr( $field['type'] ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"';
				if ( 'number' === $field['type'] ) {
					echo ' min="1900" max="2100" step="1" inputmode="numeric"';
				}
				echo '>';
				echo '<p class="description">' . esc_html( $field['description'] ) . '</p></td></tr>';
			}
		}

		public static function save_term_fields( $term_id ) {
			if (
				! isset( $_POST['khaghani_term_fields_nonce'] ) ||
				! wp_verify_nonce(
					sanitize_text_field( wp_unslash( $_POST['khaghani_term_fields_nonce'] ) ),
					'khaghani_save_term_fields'
				)
			) {
				return;
			}

			if ( ! current_user_can( 'edit_term', $term_id ) ) {
				return;
			}

			foreach ( self::term_field_definitions() as $key => $field ) {
				if ( ! isset( $_POST[ $key ] ) ) {
					delete_term_meta( $term_id, $key );
					continue;
				}

				$raw = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );

				if ( 'number' === $field['type'] ) {
					$value = '' === trim( $raw ) ? '' : absint( $raw );
					if ( '' !== $value && ( $value < 1900 || $value > 2100 ) ) {
						$value = '';
					}
				} else {
					$value = sanitize_text_field( $raw );
				}

				if ( '' === $value ) {
					delete_term_meta( $term_id, $key );
				} else {
					update_term_meta( $term_id, $key, $value );
				}
			}
		}

		private static function parse_brand_slugs( $value ) {
			if ( ! is_string( $value ) || '' === trim( $value ) ) { return array(); }
			return array_values( array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $value ) ) ) ) );
		}

		/**
		 * پیام خطا برای خروجی شورت‌کد.
		 */
		private static function error_message( $message, $details = '' ) {
			$output  = '<div class="khaghani-widget-message" role="status">';
			$output .= '<strong>' . esc_html( $message ) . '</strong>';

			if ( current_user_can( 'manage_options' ) && '' !== $details ) {
				$output .= '<small>' . esc_html( $details ) . '</small>';
			}

			$output .= '</div>';

			return $output;
		}

		/**
		 * دریافت برندهای سطح اصلی.
		 */
		private static function get_brands() {
			if ( ! taxonomy_exists( self::TAXONOMY ) ) {
				return new WP_Error( 'khaghani_taxonomy_missing', 'Taxonomy product_brand ثبت نشده است.' );
			}

			return get_terms(
				array(
					'taxonomy'   => self::TAXONOMY,
					'hide_empty' => false,
					'parent'     => 0,
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);
		}

		/**
		 * فیلتر برندها بر اساس slugهای واردشده در shortcode و حفظ ترتیب آن‌ها.
		 */
		private static function resolve_brands( $brands, $brand_slugs ) {
			if ( empty( $brand_slugs ) ) {
				return $brands;
			}

			$by_slug = array();

			foreach ( $brands as $brand ) {
				$by_slug[ $brand->slug ] = $brand;
				$latin_name = (string) get_term_meta( $brand->term_id, 'khaghani_latin_name', true );
				$latin_slug = sanitize_title( $latin_name );
				if ( '' !== $latin_slug ) { $by_slug[ $latin_slug ] = $brand; }
				if ( preg_match( '/kia/i', $brand->slug . ' ' . $brand->name . ' ' . $latin_name ) ) { $by_slug['kia'] = $brand; }
				if ( preg_match( '/hyundai/i', $brand->slug . ' ' . $brand->name . ' ' . $latin_name ) ) { $by_slug['hyundai'] = $brand; }
				if ( preg_match( '/کیا|کيا/u', (string) $brand->name ) ) { $by_slug['kia'] = $brand; }
				if ( preg_match( '/هیوندای|هیوندا/u', (string) $brand->name ) ) { $by_slug['hyundai'] = $brand; }
			}

			$resolved = array();

			foreach ( $brand_slugs as $slug ) {
				if ( isset( $by_slug[ $slug ] ) ) {
					$resolved[] = $by_slug[ $slug ];
				}
			}

			return $resolved;
		}

		/**
		 * دریافت مدل‌های فرزند یک برند.
		 */
		private static function get_models( $brand_id ) {
			return get_terms(
				array(
					'taxonomy'   => self::TAXONOMY,
					'hide_empty' => false,
					'parent'     => absint( $brand_id ),
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);
		}


		/**
		 * قالب‌بندی سال شروع و پایان مدل.
		 */
		private static function format_model_years( $start, $end ) {
			$start = '' !== (string) $start ? absint( $start ) : '';
			$end   = '' !== (string) $end ? absint( $end ) : '';

			if ( $start && $end ) {
				return $start . ' - ' . $end;
			}
			if ( $start ) {
				return $start . ' به بعد';
			}
			if ( $end ) {
				return 'تا ' . $end;
			}
			return '';
		}

		/**
		 * ساخت کارت مدل.
		 */
		private static function render_card( $model ) {
			$link = get_term_link( $model, self::TAXONOMY );

			if ( is_wp_error( $link ) ) {
				return '';
			}

			$year_start = get_term_meta( $model->term_id, 'khaghani_year_start', true );
			$year_end   = get_term_meta( $model->term_id, 'khaghani_year_end', true );

			$years = self::format_model_years( $year_start, $year_end );

			$image_id  = absint( get_term_meta( $model->term_id, 'thumbnail_id', true ) );
			$image_html = $image_id ? wp_get_attachment_image( $image_id, 'medium_large', false, ['alt' => '', 'loading' => 'lazy', 'decoding' => 'async'] ) : '';

			$parent_brand = $model->parent ? get_term( $model->parent, self::TAXONOMY ) : null;
			$badge_text   = '';
			$badge_class  = '';

			if ( $parent_brand && ! is_wp_error( $parent_brand ) ) {
				$badge_text  = get_term_meta( $parent_brand->term_id, 'khaghani_brand_badge_text', true );
				$badge_class = get_term_meta( $parent_brand->term_id, 'khaghani_brand_badge_class', true );

				if ( '' === trim( (string) $badge_text ) ) {
					$badge_text = get_term_meta( $parent_brand->term_id, 'khaghani_latin_name', true );
				}
				if ( '' === trim( (string) $badge_text ) ) {
					$badge_text = $parent_brand->name;
				}
			}

			$badge_classes = 'car-brand-badge';
			if ( $badge_class ) {
				$badge_classes .= ' ' . sanitize_html_class( $badge_class );
			}

			$html  = '<a class="car-item-card" href="' . esc_url( $link ) . '">';
			$html .= '<div class="car-item-thumb">';
			if ( $image_html ) {
				$html .= $image_html;
			} else {
				$html .= '<span class="car-item-placeholder" aria-hidden="true">🚘</span>';
			}
			$html .= '<span class="' . esc_attr( $badge_classes ) . '">' . esc_html( $badge_text ) . '</span>';
			$html .= '</div>';
			$html .= '<div class="car-item-info"><div>';
			$html .= '<div class="car-item-name">' . esc_html( $model->name ) . '</div>';
			if ( $years ) {
				$html .= '<div class="car-item-year">' . esc_html( $years ) . '</div>';
			}
			$html .= '</div><span class="btn-view-parts">مشاهده قطعات ←</span></div>';
			$html .= '</a>';

			return $html;
		}

		/**
		 * خروجی اصلی شورت‌کد.
		 *
		 * نمونه:
		 * [khaghani_brand_widget]
		 * [khaghani_brand_widget title="انتخاب خودرو" brands="iran-khodro,saipa"]
		 */
		public static function render( $atts = array(), $content = null, $tag = '' ) {
		wp_enqueue_style('khaghani-brand-catalog');
			$atts = shortcode_atts(
				array(
					'title'  => '',
					'brands' => '',
				),
				$atts,
				self::SHORTCODE
			);

			if ( ! taxonomy_exists( self::TAXONOMY ) ) {
				return self::error_message(
					'امکان نمایش برندهای خودرو وجود ندارد.',
					'Taxonomy product_brand در سایت ثبت نشده است. افزونه‌ای که این taxonomy را ایجاد می‌کند باید فعال باشد.'
				);
			}

			$brands = self::get_brands();

			if ( is_wp_error( $brands ) ) {
				return self::error_message(
					'دریافت فهرست برندها با خطا مواجه شد.',
					$brands->get_error_message()
				);
			}

			$brand_slugs = array();
			if ( is_string( $atts['brands'] ) && '' !== trim( $atts['brands'] ) ) {
				$brand_slugs = array_filter(
					array_map(
						'sanitize_title',
						array_map( 'trim', explode( ',', $atts['brands'] ) )
					)
				);
			}

			$brands = self::resolve_brands( $brands, $brand_slugs );
			$brands = array_values( array_filter( $brands, static function( $brand ) {
				$models = self::get_models( $brand->term_id );
				return ! is_wp_error( $models ) && ! empty( $models );
			} ) );

			if ( empty( $brands ) ) {
				$message = empty( $brand_slugs )
					? 'هنوز برندی برای نمایش ثبت نشده است.'
					: 'هیچ‌کدام از برندهای درخواستی پیدا نشدند. slug برندها را بررسی کنید.';

				return self::error_message( $message );
			}

			$widget_id = function_exists( 'wp_unique_id' )
				? wp_unique_id( 'khaghani-widget-' )
				: 'khaghani-widget-' . wp_rand( 1000, 999999 );

			$title = sanitize_text_field( $atts['title'] );

			$html  = '';
			$html .= '<div id="' . esc_attr( $widget_id ) . '" class="khaghani-brand-widget">';
			if ( '' !== $title ) {
				$html .= '<h2 class="kbw-heading">' . esc_html( $title ) . '</h2>';
			}

			$html .= '<div class="kbw-brand-tabs" role="group" aria-label="فیلتر برند خودرو">';
			$html .= '<button type="button" class="kbw-brand-tab is-active" data-brand-filter="all">همه برندها</button>';

			foreach ( $brands as $brand ) {
				$html .= '<button type="button" class="kbw-brand-tab" data-brand-filter="' . esc_attr( $brand->slug ) . '">';
				$html .= esc_html( $brand->name );
				$html .= '</button>';
			}

			$html .= '</div>';

			foreach ( $brands as $brand ) {
				$models = self::get_models( $brand->term_id );

				$html .= '<section class="kbw-brand-section" data-brand-section="' . esc_attr( $brand->slug ) . '">';
				$html .= '<h3 class="kbw-brand-title">' . esc_html( $brand->name ) . '</h3>';

				if ( is_wp_error( $models ) ) {
					$html .= '<div class="kbw-empty">دریافت مدل‌های این برند با خطا مواجه شد.</div>';
				} elseif ( empty( $models ) ) {
					$html .= '<div class="kbw-empty">هنوز مدلی برای این برند ثبت نشده است.</div>';
				} else {
					$html .= '<div class="kbw-model-grid">';

					foreach ( $models as $model ) {
						$html .= self::render_card( $model );
					}

					$html .= '</div>';
				}

				$html .= '</section>';
			}

			$html .= '</div>';

			$html .= '<script>
(function(){
    var root = document.getElementById(' . wp_json_encode( $widget_id ) . ');
    if (!root || root.dataset.kbwReady === "1") return;
    root.dataset.kbwReady = "1";

    var tabs = root.querySelectorAll("[data-brand-filter]");
    var sections = root.querySelectorAll("[data-brand-section]");

    tabs.forEach(function(tab){
        tab.addEventListener("click", function(){
            var selected = tab.getAttribute("data-brand-filter");

            tabs.forEach(function(item){
                item.classList.toggle("is-active", item === tab);
            });

            sections.forEach(function(section){
                var shouldShow = selected === "all" || section.getAttribute("data-brand-section") === selected;
                section.hidden = !shouldShow;
            });
        });
    });

})();
</script>';

			return $html;
		}

		/**
		 * شبکه مستقل برندهای اصلی؛ فقط termهای parent=0 و بدون نمایش مدل‌ها.
		 * نمونه: [khaghani_brand_cards brands="kia,hyundai"] یا [khaghani_brand_cards]
		 */
		public static function render_brand_cards( $atts = array(), $content = null, $tag = '' ) {
			wp_enqueue_style('khaghani-brand-catalog');
			$atts = shortcode_atts( array( 'brands' => '', 'title' => '', 'featured' => false ), $atts, self::BRAND_CARDS_SHORTCODE );
			if ( ! taxonomy_exists( self::TAXONOMY ) ) {
				return self::error_message( 'امکان نمایش برندها وجود ندارد.', 'Taxonomy product_brand ثبت نشده است.' );
			}
			$brands = self::get_brands();
			if ( is_wp_error( $brands ) ) { return self::error_message( 'دریافت برندها با خطا مواجه شد.', $brands->get_error_message() ); }
			$slugs = self::parse_brand_slugs( $atts['brands'] );
			$brands = self::resolve_brands( $brands, $slugs );
			if ( empty( $brands ) ) { return self::error_message( empty( $slugs ) ? 'برند اصلی برای نمایش ثبت نشده است.' : 'برندهای درخواستی پیدا نشدند؛ slug را بررسی کنید.' ); }
			$featured_cards = in_array( strtolower( (string) $atts['featured'] ), array( '1', 'true', 'yes' ), true );
			$html = '';
			$html .= '<div class="khaghani-brand-cards" aria-label="برندهای خودرو">';
			foreach ( $brands as $brand ) {
				$link = get_term_link( $brand, self::TAXONOMY );
				if ( is_wp_error( $link ) ) { continue; }
				$brand_key = '';
				$brand_identity = $brand->slug . ' ' . $brand->name . ' ' . get_term_meta( $brand->term_id, 'khaghani_latin_name', true );
				if ( preg_match( '/kia|کیا|کيا/iu', $brand_identity ) ) { $brand_key = 'kia'; }
				elseif ( preg_match( '/hyundai|هیوندای|هیوندا/iu', $brand_identity ) ) { $brand_key = 'hyundai'; }
				$image_id    = absint( get_term_meta( $brand->term_id, 'thumbnail_id', true ) );
				$image_url   = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
				$badge       = get_term_meta( $brand->term_id, 'khaghani_brand_badge_text', true );
				$badge_class = get_term_meta( $brand->term_id, 'khaghani_brand_badge_class', true );
				$slogan      = get_term_meta( $brand->term_id, 'khaghani_brand_slogan', true );
				$latin_name  = get_term_meta( $brand->term_id, 'khaghani_latin_name', true );
				$description = $brand->description;
				if ( $featured_cards && '' !== $brand_key ) {
					$latin_name  = 'kia' === $brand_key ? 'KIA' : 'HYUNDAI';
					$badge       = $latin_name;
					$badge_class = '';
					$slogan      = '';
					$description = 'kia' === $brand_key ? 'قطعات کیا را بر اساس مدل خودرو بررسی کنید.' : 'قطعات هیوندای را بر اساس مدل خودرو بررسی کنید.';
					$image_url   = '';
				}
				if ( ! $badge ) { $badge = $latin_name ? $latin_name : strtoupper( $brand->slug ); }
				$classes = 'brand-badge-pill' . ( $badge_class ? ' ' . sanitize_html_class( $badge_class ) : '' );
				$is_featured_brand = $featured_cards && '' !== $brand_key;
				$html .= '<article class="brand-card' . ( $is_featured_brand ? ' brand-card--featured' : '' ) . '" data-brand="' . esc_attr( $brand->slug ) . '">';
				$html .= '<div class="brand-card-header"><div class="brand-card-heading"><h3>' . esc_html( $brand->name ) . '</h3>';
				if ( $latin_name && ! $is_featured_brand ) { $html .= '<span class="brand-latin-name">' . esc_html( $latin_name ) . '</span>'; }
				$html .= '</div>' . ( $is_featured_brand ? '' : '<span class="' . esc_attr( $classes ) . '">' . esc_html( $badge ) . '</span>' ) . '</div>';
				$html .= '<div class="brand-card-media' . ( $is_featured_brand ? ' brand-card-media--featured brand-card-media--' . esc_attr( $brand_key ) : '' ) . '">';
				if ( $is_featured_brand ) { $html .= '<span class="brand-card-wordmark">' . esc_html( $latin_name ) . '</span>'; }
				elseif ( $image_url ) { $html .= '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $brand->name ) . '" loading="lazy">'; }
				else { $html .= '<div class="brand-image-placeholder" aria-hidden="true">🚘</div>'; }
				$html .= '</div><div class="brand-card-body"><div>';
				if ( $slogan ) { $html .= '<div class="brand-slogan">' . esc_html( $slogan ) . '</div>'; }
				if ( $description ) { $html .= '<p class="brand-desc">' . esc_html( wp_strip_all_tags( $description ) ) . '</p>'; }
				$html .= '</div><a href="' . esc_url( $link ) . '" class="brand-action-link"><span>' . esc_html( 'مشاهده قطعات ' . $brand->name ) . '</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg></a></div></article>';
			}
			$html .= '</div>';
			return $html;
		}

	}

	Khaghani_Shop_Brand_Catalog::init();
}
