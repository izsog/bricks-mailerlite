<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BML_Crypto {

	private static $cipher = 'aes-256-cbc';

	private static function get_key() {
		return hash( 'sha256', wp_salt( 'auth' ), true );
	}

	public static function encrypt( $plaintext ) {
		if ( empty( $plaintext ) ) {
			return '';
		}

		$key    = self::get_key();
		$iv_len = openssl_cipher_iv_length( self::$cipher );
		$iv     = openssl_random_pseudo_bytes( $iv_len );

		$encrypted = openssl_encrypt( $plaintext, self::$cipher, $key, OPENSSL_RAW_DATA, $iv );

		if ( $encrypted === false ) {
			return '';
		}

		return base64_encode( $iv . $encrypted );
	}

	public static function decrypt( $ciphertext ) {
		if ( empty( $ciphertext ) ) {
			return '';
		}

		$key    = self::get_key();
		$raw    = base64_decode( $ciphertext, true );

		if ( $raw === false ) {
			return '';
		}

		$iv_len = openssl_cipher_iv_length( self::$cipher );

		if ( strlen( $raw ) <= $iv_len ) {
			return '';
		}

		$iv        = substr( $raw, 0, $iv_len );
		$encrypted = substr( $raw, $iv_len );

		$decrypted = openssl_decrypt( $encrypted, self::$cipher, $key, OPENSSL_RAW_DATA, $iv );

		if ( $decrypted === false ) {
			return '';
		}

		return $decrypted;
	}
}
