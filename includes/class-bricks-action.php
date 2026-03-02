<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BML_Bricks_Action {

	public static function init() {
		add_filter( 'bricks/elements/form/controls', [ __CLASS__, 'add_controls' ] );
		add_filter( 'bricks/elements/form/control_groups', [ __CLASS__, 'add_control_group' ] );
		add_action( 'bricks/form/action/mailerlite', [ __CLASS__, 'handle_submission' ] );
	}

	public static function add_control_group( $control_groups ) {
		$control_groups['mailerlite'] = [
			'title'    => 'MailerLite',
			'required' => [ 'actions', '=', 'mailerlite' ],
		];
		return $control_groups;
	}

	public static function add_controls( $controls ) {
		// Add "MailerLite feliratkozás" to the actions dropdown
		$controls['actions']['options']['mailerlite'] = 'MailerLite feliratkozás';

		// Group select
		$group_options = [];
		$cached_groups = get_option( 'bml_groups', [] );
		foreach ( $cached_groups as $group ) {
			$group_options[ $group['id'] ] = $group['name'] . ' (' . $group['active_count'] . ')';
		}

		$controls['mailerliteGroup'] = [
			'group'       => 'mailerlite',
			'label'       => 'Csoport',
			'type'        => 'select',
			'options'     => $group_options,
			'placeholder' => 'Válassz csoportot',
			'description' => 'Melyik MailerLite csoportba kerüljön a feliratkozó.',
		];

		// Email field mapping (required)
		$controls['mailerliteFieldEmail'] = [
			'group'       => 'mailerlite',
			'label'       => 'Email mező',
			'type'        => 'select',
			'options'     => [],
			'map_fields'  => true,
			'description' => 'A form mező ami az email címet tartalmazza (kötelező).',
		];

		// Dynamic fields from cached MailerLite API data
		$fields = get_option( 'bml_subscriber_fields', [] );

		foreach ( $fields as $field ) {
			if ( $field['key'] === 'email' ) {
				continue;
			}

			$control_key = 'mailerliteField_' . $field['key'];

			$controls[ $control_key ] = [
				'group'      => 'mailerlite',
				'label'      => $field['name'],
				'type'       => 'select',
				'options'    => [],
				'map_fields' => true,
			];
		}

		return $controls;
	}

	public static function handle_submission( $form ) {
		$api_key   = BML_Crypto::decrypt( get_option( 'bml_api_key', '' ) );
		$api_valid = get_option( 'bml_api_key_valid', false );

		if ( empty( $api_key ) || ! $api_valid ) {
			$form->set_result( [
				'action'  => 'mailerlite',
				'type'    => 'error',
				'message' => 'MailerLite API nincs konfigurálva.',
			] );
			return;
		}

		$settings    = $form->get_settings();
		$form_fields = $form->get_fields();

		// Email field (required)
		$email_field_id  = ! empty( $settings['mailerliteFieldEmail'] ) ? $settings['mailerliteFieldEmail'] : '';
		$email_field_key = 'form-field-' . $email_field_id;
		$email           = isset( $form_fields[ $email_field_key ] ) ? sanitize_email( $form_fields[ $email_field_key ] ) : '';

		if ( empty( $email ) || ! is_email( $email ) ) {
			$form->set_result( [
				'action'  => 'mailerlite',
				'type'    => 'error',
				'message' => 'Érvénytelen email cím.',
			] );
			return;
		}

		// Subscriber fields from dynamic controls
		$subscriber_fields = [];
		$ml_fields         = get_option( 'bml_subscriber_fields', [] );

		foreach ( $ml_fields as $field ) {
			if ( $field['key'] === 'email' ) {
				continue;
			}

			$control_key   = 'mailerliteField_' . $field['key'];
			$form_field_id = ! empty( $settings[ $control_key ] ) ? $settings[ $control_key ] : '';

			if ( $form_field_id ) {
				$form_field_key = 'form-field-' . $form_field_id;
				if ( isset( $form_fields[ $form_field_key ] ) && $form_fields[ $form_field_key ] !== '' ) {
					$subscriber_fields[ $field['key'] ] = sanitize_text_field( $form_fields[ $form_field_key ] );
				}
			}
		}

		// Group from select
		$groups = [];
		if ( ! empty( $settings['mailerliteGroup'] ) ) {
			$groups[] = $settings['mailerliteGroup'];
		}

		$result = BML_MailerLite_API::add_subscriber( $api_key, $email, $subscriber_fields, $groups );

		if ( is_wp_error( $result ) ) {
			$form->set_result( [
				'action'  => 'mailerlite',
				'type'    => 'error',
				'message' => 'Feliratkozási hiba: ' . $result->get_error_message(),
			] );
			return;
		}

		$form->set_result( [
			'action'  => 'mailerlite',
			'type'    => 'success',
			'message' => 'Sikeres feliratkozás!',
		] );
	}
}
