<?php

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/license-format.php';

const KHAGHANI_LICENSE_PUBLIC_KEY = 'sp6ho6R22SotuO6IB5vMoDp4msulXmyrsngVVcrQZ5c=';
const KHAGHANI_LICENSE_BUNDLED = <<<'LICENSE'
{
    "payload": {
        "id": "KHAGHANI-001",
        "domain": "khaghanishop.com",
        "product": "khaghani-shop",
        "issued": "2026-12-18",
        "expires": null,
        "status": "active"
    },
    "signature": "1O6oelK3vjnjtHpX94ogsVTKUgTjRHH96wSGsqHae8dFtlYTD801j3yq25kuYqWa2GX8kWDoidE09+A8B5yhDg=="
}
LICENSE;

function khaghani_license_backend() {
	if ( PHP_VERSION_ID < 70400 || ! function_exists( 'json_decode' ) || ! function_exists( 'json_encode' ) ) {
		return null;
	}
	if ( extension_loaded( 'sodium' ) && function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
		return 'native';
	}
	if ( ! extension_loaded( 'sodium' )
		&& function_exists( 'hash' )
		&& class_exists( 'ParagonIE_Sodium_Compat', false )
		&& is_callable( array( 'ParagonIE_Sodium_Compat', 'crypto_sign_verify_detached' ) ) ) {
		return 'compat';
	}
	return null;
}

function khaghani_verify_license( $document, $home, $today ) {
	$backend = khaghani_license_backend();
	if ( null === $backend ) {
		return 'crypto';
	}
	if ( ! is_string( $document ) || strlen( $document ) > KHAGHANI_LICENSE_LIMIT ) {
		return 'format';
	}
	$data    = json_decode( $document, true, 8 );
	$payload = khaghani_license_payload( $data['payload'] ?? null );
	if ( null === $payload || ! is_string( $data['signature'] ?? null ) ) {
		return 'format';
	}
	$signature = base64_decode( $data['signature'], true );
	if ( false === $signature || 64 !== strlen( $signature )
		|| khaghani_license_document( $payload, $signature ) !== str_replace( "\r\n", "\n", $document ) ) {
		return 'format';
	}

	$public_key = base64_decode( KHAGHANI_LICENSE_PUBLIC_KEY, true );
	if ( false === $public_key || 32 !== strlen( $public_key ) ) {
		return 'key';
	}
	try {
		$message = json_encode( $payload );
		$verified = 'native' === $backend
			? sodium_crypto_sign_verify_detached( $signature, $message, $public_key )
			: ParagonIE_Sodium_Compat::crypto_sign_verify_detached( $signature, $message, $public_key );
	} catch ( SodiumException $exception ) {
		return 'signature';
	} catch ( Throwable $exception ) {
		return 'crypto';
	}
	if ( true !== $verified ) {
		return 'signature';
	}
	if ( KHAGHANI_LICENSE_PRODUCT !== $payload['product'] ) {
		return 'product';
	}
	$url = is_string( $home ) ? wp_parse_url( $home ) : false;
	$site_domain = khaghani_license_domain( $url['host'] ?? '' );
	if ( ! in_array( strtolower( $url['scheme'] ?? '' ), array( 'http', 'https' ), true )
		|| isset( $url['user'] ) || isset( $url['pass'] )
		|| '' === $site_domain
		|| $site_domain !== khaghani_license_domain( $payload['domain'] )
		|| ( KHAGHANI_LICENSE_LOCAL_DOMAIN === $site_domain && ! khaghani_license_local_allowed() ) ) {
		return 'domain';
	}
	if ( 'active' !== $payload['status'] ) {
		return 'inactive';
	}
	if ( $today < $payload['issued'] ) {
		return 'future';
	}
	if ( null !== $payload['expires'] && $today > $payload['expires'] ) {
		return 'expired';
	}

	return 'valid';
}

function khaghani_license_local_allowed() {
	return ! is_file( __DIR__ . '/production-release' )
		&& defined( 'KHAGHANI_ALLOW_LOCAL_LICENSE' ) && true === KHAGHANI_ALLOW_LOCAL_LICENSE
		&& function_exists( 'wp_get_environment_type' ) && 'local' === wp_get_environment_type();
}

function khaghani_license_result() {
	static $cache = array();

	$home  = get_option( 'home' );
	$path  = defined( 'KHAGHANI_LICENSE_FILE' ) ? KHAGHANI_LICENSE_FILE : WP_CONTENT_DIR . '/khaghani-shop-license.json';
	$today = gmdate( 'Y-m-d' );
	$site  = get_current_blog_id();
	$input = array( $home, $path, $today );
	if ( isset( $cache[ $site ] ) && $input === $cache[ $site ]['input'] ) {
		return $cache[ $site ]['result'];
	}
	if ( null === khaghani_license_backend() ) {
		$result = 'crypto';
	} elseif ( ! is_string( $path ) || ! preg_match( '~\A(?:/(?![\\\\/])|[A-Za-z]:[\\\\/])~', $path )
		|| false !== strpos( $path, "\0" ) || ! @is_file( $path ) ) {
		$url = is_string( $home ) ? wp_parse_url( $home ) : false;
		$result = ! defined( 'KHAGHANI_LICENSE_FILE' ) && KHAGHANI_LICENSE_DOMAIN === khaghani_license_domain( $url['host'] ?? '' )
			? khaghani_verify_license( KHAGHANI_LICENSE_BUNDLED . "\n", $home, $today )
			: 'missing';
	} else {
		$document = @file_get_contents( $path, false, null, 0, KHAGHANI_LICENSE_LIMIT + 1 );
		$result = false === $document ? 'unreadable' : khaghani_verify_license( $document, $home, $today );
	}
	$cache[ $site ] = array( 'input' => $input, 'result' => $result );

	return $result;
}
add_action( 'after_setup_theme', 'khaghani_license_result' );

function khaghani_license_is_valid() {
	return 'valid' === khaghani_license_result();
}

function khaghani_license_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) || khaghani_license_is_valid() ) {
		return;
	}
	$messages = array(
		'missing'    => __( 'The license file is missing. Install the signed JSON file using LICENSE-SETUP.md.', 'khaghani-shop' ),
		'unreadable' => __( 'PHP cannot read the license file. Check the file permissions.', 'khaghani-shop' ),
		'crypto'     => __( 'Secure Ed25519 verification is unavailable. Use PHP 7.4 or newer with a current WordPress installation. Ask your host to enable the native Sodium verifier or ensure WordPress can load its bundled Sodium compatibility library.', 'khaghani-shop' ),
		'key'        => __( 'The public key in the theme is invalid. Restore the public key that was used to issue the license.', 'khaghani-shop' ),
		'format'     => __( 'The license file is malformed. Replace it with the original signed JSON.', 'khaghani-shop' ),
		'signature'  => __( 'The license signature is invalid. Replace the file with a license issued for this theme.', 'khaghani-shop' ),
		'product'    => __( 'This license was issued for another product.', 'khaghani-shop' ),
		'domain'     => __( 'This license does not match the configured Site Address or environment. khaghanishop.local requires a separate license and the WordPress local environment.', 'khaghani-shop' ),
		'inactive'   => __( 'The license is inactive.', 'khaghani-shop' ),
		'future'     => __( 'The license is not yet valid. Check the issue date and server clock.', 'khaghani-shop' ),
		'expired'    => __( 'The license has expired. Install a renewed license.', 'khaghani-shop' ),
	);
	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s %s</p></div>',
		esc_html__( 'Khaghani Shop license:', 'khaghani-shop' ),
		esc_html( $messages[ khaghani_license_result() ] ),
		esc_html__( 'Proprietary theme features are disabled. WordPress and WooCommerce use their standard storefront features.', 'khaghani-shop' )
	);
}
add_action( 'admin_notices', 'khaghani_license_admin_notice' );
