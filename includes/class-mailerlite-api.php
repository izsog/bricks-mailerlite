<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BML_MailerLite_API {

	private static $base_url = 'https://connect.mailerlite.com/api';

	private static function api_request( $key, $method, $endpoint, $body = null ) {
		$url = self::$base_url . $endpoint;

		$headers = [
			'Content-Type: application/json',
			'Accept: application/json',
			'Authorization: Bearer ' . $key,
		];

		$ch = curl_init( $url );
		curl_setopt_array( $ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_HTTPHEADER     => $headers,
			CURLOPT_CUSTOMREQUEST  => $method,
		] );

		if ( $body !== null ) {
			curl_setopt( $ch, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
		}

		$response = curl_exec( $ch );
		$code     = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$error    = curl_error( $ch );
		curl_close( $ch );

		if ( $response === false ) {
			return new WP_Error( 'bml_curl_error', $error ?: 'Kapcsolódási hiba.' );
		}

		$data = json_decode( $response, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['message'] ) ? $data['message'] : 'API hiba (' . $code . ')';
			return new WP_Error( 'bml_api_error', $message );
		}

		return $data;
	}

	public static function verify_api_key( $key ) {
		$result = self::api_request( $key, 'GET', '/subscribers?limit=1' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return true;
	}

	public static function get_groups( $key ) {
		$groups   = [];
		$page     = 1;
		$per_page = 500;

		do {
			$result = self::api_request( $key, 'GET', '/groups?limit=' . $per_page . '&page=' . $page );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			if ( ! empty( $result['data'] ) ) {
				foreach ( $result['data'] as $group ) {
					$groups[] = [
						'id'           => $group['id'],
						'name'         => $group['name'],
						'active_count' => $group['active_count'] ?? 0,
					];
				}
			}

			$has_next = ! empty( $result['links']['next'] );
			$page++;
		} while ( $has_next );

		return $groups;
	}

	public static function get_fields( $key ) {
		$result = self::api_request( $key, 'GET', '/fields?limit=100' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$fields = [];

		if ( ! empty( $result['data'] ) ) {
			foreach ( $result['data'] as $field ) {
				$fields[] = [
					'key'  => $field['key'],
					'name' => $field['name'],
					'type' => $field['type'],
				];
			}
		}

		return $fields;
	}

	public static function add_subscriber( $key, $email, $fields = [], $groups = [] ) {
		$body = [
			'email'  => $email,
			'status' => 'active',
		];

		if ( ! empty( $fields ) ) {
			$body['fields'] = $fields;
		}

		if ( ! empty( $groups ) ) {
			$body['groups'] = $groups;
		}

		return self::api_request( $key, 'POST', '/subscribers', $body );
	}
}
