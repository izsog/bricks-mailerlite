<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BML_Ajax_Handler {

	public static function init() {
		add_action( 'wp_ajax_bml_verify_api_key', [ __CLASS__, 'verify_api_key' ] );
		add_action( 'wp_ajax_bml_refresh_groups', [ __CLASS__, 'refresh_groups' ] );
	}

	private static function check_permissions() {
		if ( ! check_ajax_referer( 'bml_admin_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => 'Érvénytelen nonce.' ], 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => 'Nincs jogosultságod.' ], 403 );
		}
	}

	public static function verify_api_key() {
		self::check_permissions();

		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( empty( $api_key ) ) {
			wp_send_json_error( [ 'message' => 'Az API kulcs nem lehet üres.' ] );
		}

		$result = BML_MailerLite_API::verify_api_key( $api_key );

		if ( is_wp_error( $result ) ) {
			update_option( 'bml_api_key_valid', false );
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
		}

		// Key is valid — save encrypted
		update_option( 'bml_api_key', BML_Crypto::encrypt( $api_key ) );
		update_option( 'bml_api_key_valid', true );

		// Fetch and cache subscriber fields
		$fields = BML_MailerLite_API::get_fields( $api_key );
		if ( ! is_wp_error( $fields ) ) {
			update_option( 'bml_subscriber_fields', $fields );
		}

		// Fetch and cache groups
		$groups = BML_MailerLite_API::get_groups( $api_key );
		if ( ! is_wp_error( $groups ) ) {
			update_option( 'bml_groups', $groups );
		}

		// Render groups HTML
		ob_start();
		BML_Admin_Page::render_groups_list( is_wp_error( $groups ) ? [] : $groups );
		$groups_html = ob_get_clean();

		wp_send_json_success( [
			'message'     => 'API kulcs érvényes!',
			'groups_html' => $groups_html,
		] );
	}

	public static function refresh_groups() {
		self::check_permissions();

		$api_key = BML_Crypto::decrypt( get_option( 'bml_api_key', '' ) );

		if ( empty( $api_key ) ) {
			wp_send_json_error( [ 'message' => 'Nincs API kulcs beállítva.' ] );
		}

		$groups = BML_MailerLite_API::get_groups( $api_key );

		if ( is_wp_error( $groups ) ) {
			wp_send_json_error( [ 'message' => $groups->get_error_message() ] );
		}

		update_option( 'bml_groups', $groups );

		ob_start();
		BML_Admin_Page::render_groups_list( $groups );
		$groups_html = ob_get_clean();

		wp_send_json_success( [
			'message'     => 'Csoportok frissítve!',
			'groups_html' => $groups_html,
		] );
	}
}
