<?php
defined( 'ABSPATH' ) || exit;

function khaghani_is_purchase_page() {
	return function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'checkout' ) > 0
		&& is_page( wc_get_page_id( 'checkout' ) ) && ! is_wc_endpoint_url();
}

function khaghani_purchase_cart_url( $url ) {
	return wc_get_page_id( 'checkout' ) > 0 ? wc_get_checkout_url() : $url;
}
add_filter( 'woocommerce_get_cart_url', 'khaghani_purchase_cart_url' );

function khaghani_redirect_cart_to_checkout() {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return;
	}
	$cart_id = wc_get_page_id( 'cart' );
	$checkout_id = wc_get_page_id( 'checkout' );
	if ( $cart_id > 0 && $checkout_id > 0 && $cart_id !== $checkout_id && is_page( $cart_id ) ) {
		wp_safe_redirect( wc_get_checkout_url(), 302 );
		exit;
	}
}
add_action( 'template_redirect', 'khaghani_redirect_cart_to_checkout', 30 );

function khaghani_checkout_redirect_empty_cart( $redirect ) {
	return khaghani_is_purchase_page() ? false : $redirect;
}
add_filter( 'woocommerce_checkout_redirect_empty_cart', 'khaghani_checkout_redirect_empty_cart' );

function khaghani_classic_checkout_content( $content ) {
	if ( ! function_exists( 'wc_get_page_id' ) || ! is_main_query() || ! in_the_loop() || ! is_page( wc_get_page_id( 'checkout' ) ) ) {
		return $content;
	}
	return khaghani_is_purchase_page() && WC()->cart && WC()->cart->is_empty()
		? '[woocommerce_cart]'
		: '[woocommerce_checkout]';
}
add_filter( 'the_content', 'khaghani_classic_checkout_content', 8 );

function khaghani_checkout_needs_gateway_fields() {
	foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
		if ( 'yes' === $gateway->enabled && ! in_array( $gateway->id, array( 'bacs', 'cheque', 'cod' ), true ) ) {
			return true;
		}
	}
	return false;
}

function khaghani_checkout_needs_email( $checkout ) {
	if ( khaghani_checkout_needs_gateway_fields()
		|| ( ! is_user_logged_in() && ( $checkout->is_registration_required() || $checkout->is_registration_enabled() ) ) ) {
		return true;
	}
	if ( ! wc_coupons_enabled() ) {
		return false;
	}

	return (bool) get_posts( array(
		'post_type'      => 'shop_coupon',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'OR',
			array( 'key' => 'customer_email', 'value' => array( '', 'a:0:{}' ), 'compare' => 'NOT IN' ),
			array( 'key' => 'usage_limit_per_user', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ),
		),
	) );
}

function khaghani_checkout_fields( $fields ) {
	$cart = WC()->cart;
	$needs_gateway_fields = khaghani_checkout_needs_gateway_fields();
	$needs_address = ! $cart || $cart->needs_shipping() || wc_tax_enabled() || $needs_gateway_fields;

	if ( ! $needs_address ) {
		foreach ( array( 'country', 'state', 'city', 'postcode', 'address_1', 'address_2' ) as $part ) {
			unset( $fields['billing'][ 'billing_' . $part ] );
		}
	}
	if ( ! $needs_gateway_fields ) {
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			if ( empty( $fields[ $group ][ $group . '_company' ]['required'] ) ) {
				unset( $fields[ $group ][ $group . '_company' ] );
			}
		}
	}
	if ( ! khaghani_checkout_needs_email( WC()->checkout() ) ) {
		unset( $fields['billing']['billing_email'] );
	}
	unset( $fields['shipping']['shipping_first_name'], $fields['shipping']['shipping_last_name'] );
	if ( empty( $fields['shipping']['shipping_phone']['required'] ) ) {
		unset( $fields['shipping']['shipping_phone'] );
	}
	unset( $fields['order']['order_comments'] );

	$contact = array(
		'billing_first_name' => array( 'label' => 'نام', 'priority' => 10, 'class' => array( 'form-row-first' ), 'autocomplete' => 'given-name' ),
		'billing_last_name'  => array( 'label' => 'نام خانوادگی', 'priority' => 20, 'class' => array( 'form-row-last' ), 'autocomplete' => 'family-name' ),
		'billing_phone'      => array( 'label' => 'شماره تلفن همراه', 'priority' => 25, 'class' => array( 'form-row-wide' ), 'type' => 'tel', 'autocomplete' => 'tel', 'validate' => array( 'phone' ) ),
	);
	foreach ( $contact as $key => $field ) {
		$fields['billing'][ $key ] = array_merge( $fields['billing'][ $key ] ?? array(), $field, array( 'required' => true ) );
	}
	$fields['billing']['billing_phone']['custom_attributes']['dir'] = 'ltr';
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'khaghani_checkout_fields', 100 );

function khaghani_normalize_mobile_phone( $phone ) {
	$digits = preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY );
	$phone = strtr( (string) $phone, array_combine( $digits, str_split( '01234567890123456789' ) ) );
	$phone = preg_replace( '/[\s().\-]+/u', '', $phone );
	return preg_match( '/\A(?:0|\+98|0098|98)(9[0-9]{9})\z/', $phone ?? '', $matches ) ? '0' . $matches[1] : '';
}

function khaghani_checkout_posted_data( $data ) {
	$mobile = khaghani_normalize_mobile_phone( $data['billing_phone'] ?? '' );
	if ( '' !== $mobile ) {
		$data['billing_phone'] = $mobile;
	}
	if ( ! empty( $data['ship_to_different_address'] ) ) {
		$data['shipping_first_name'] = $data['billing_first_name'] ?? '';
		$data['shipping_last_name'] = $data['billing_last_name'] ?? '';
	}
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'khaghani_checkout_posted_data' );

function khaghani_checkout_validate_mobile( $data, $errors ) {
	$phone = $data['billing_phone'] ?? '';
	if ( '' !== $phone && '' === khaghani_normalize_mobile_phone( $phone ) ) {
		$errors->remove( 'billing_phone_validation' );
		$errors->add( 'khaghani_billing_phone_invalid', 'شماره تلفن همراه را با فرمت معتبر وارد کنید؛ مانند 09123456789.', array( 'id' => 'billing_phone' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'khaghani_checkout_validate_mobile', 10, 2 );

function khaghani_checkout_labels( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain || ! in_array( $text, array( 'Billing details', 'Your order', 'Total' ), true ) || ! khaghani_is_purchase_page() ) {
		return $translation;
	}
	$labels = array(
		'Billing details' => 'اطلاعات تماس و نشانی',
		'Your order'      => 'خلاصه سفارش',
		'Total'           => 'مبلغ قابل پرداخت',
	);
	if ( 'Billing details' === $text && ! isset( WC()->checkout()->get_checkout_fields( 'billing' )['billing_address_1'] ) ) {
		return 'اطلاعات تماس';
	}
	return $labels[ $text ] ?? $translation;
}
add_filter( 'gettext', 'khaghani_checkout_labels', 20, 3 );

function khaghani_checkout_cart_controls() {
	if ( khaghani_is_purchase_page() && WC()->cart && ! WC()->cart->is_empty() ) {
		get_template_part( 'template-parts/woocommerce/checkout-cart' );
	}
}
add_action( 'woocommerce_before_checkout_form', 'khaghani_checkout_cart_controls', 5 );
add_action( 'woocommerce_cart_has_errors', 'khaghani_checkout_cart_controls' );

function khaghani_enqueue_one_page_checkout_assets() {
	if ( ! khaghani_is_purchase_page() ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	$css = '/assets/css/woocommerce-checkout.css';
	$js = '/assets/js/woocommerce-checkout.js';
	wp_enqueue_style( 'khaghani-one-page-checkout', $uri . $css, array( 'khaghani-woocommerce-notices' ), filemtime( $dir . $css ) );
	if ( WC()->cart && ! WC()->cart->is_empty() ) {
		wp_enqueue_script( 'khaghani-one-page-checkout', $uri . $js, array( 'wc-checkout' ), filemtime( $dir . $js ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'khaghani_enqueue_one_page_checkout_assets', 40 );
