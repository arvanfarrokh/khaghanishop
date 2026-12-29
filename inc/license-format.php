<?php

if ( ! defined( 'ABSPATH' ) && PHP_SAPI !== 'cli' ) {
	exit;
}

const KHAGHANI_LICENSE_PRODUCT      = 'khaghani-shop';
const KHAGHANI_LICENSE_DOMAIN       = 'khaghanishop.com';
const KHAGHANI_LICENSE_LOCAL_DOMAIN = 'khaghanishop.local';
const KHAGHANI_LICENSE_LIMIT        = 4096;

function khaghani_license_domain( $host ) {
	if ( ! is_string( $host ) ) {
		return '';
	}
	$host = strtolower( $host );
	if ( substr( $host, -1 ) === '.' ) {
		$host = substr( $host, 0, -1 );
	}

	if ( 'www.' . KHAGHANI_LICENSE_DOMAIN === $host ) {
		return KHAGHANI_LICENSE_DOMAIN;
	}

	return in_array( $host, array( KHAGHANI_LICENSE_DOMAIN, KHAGHANI_LICENSE_LOCAL_DOMAIN ), true ) ? $host : '';
}

function khaghani_license_date( $value ) {
	return is_string( $value )
		&& preg_match( '/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts )
		&& checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] );
}

function khaghani_license_payload( $data ) {
	$keys = array( 'id', 'domain', 'product', 'issued', 'expires', 'status' );
	if ( ! is_array( $data ) || count( $data ) !== count( $keys ) || array_diff( $keys, array_keys( $data ) ) ) {
		return null;
	}
	if ( ! is_string( $data['id'] ) || ! preg_match( '/\A[A-Za-z0-9][A-Za-z0-9._-]{0,63}\z/', $data['id'] )
		|| ! is_string( $data['domain'] ) || ! preg_match( '/\A[A-Za-z0-9.-]{1,254}\z/', $data['domain'] )
		|| ! is_string( $data['product'] ) || ! preg_match( '/\A[a-z0-9-]{1,64}\z/', $data['product'] )
		|| ! khaghani_license_date( $data['issued'] )
		|| ( null !== $data['expires'] && ( ! khaghani_license_date( $data['expires'] ) || $data['expires'] < $data['issued'] ) )
		|| ! in_array( $data['status'], array( 'active', 'inactive' ), true ) ) {
		return null;
	}

	$ordered = array();
	foreach ( $keys as $key ) {
		$ordered[ $key ] = $data[ $key ];
	}

	return $ordered;
}

function khaghani_license_document( $payload, $signature ) {
	return json_encode( array( 'payload' => $payload, 'signature' => base64_encode( $signature ) ), JSON_PRETTY_PRINT ) . "\n";
}
