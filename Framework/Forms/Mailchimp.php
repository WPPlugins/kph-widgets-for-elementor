<?php

namespace ElementsKey\Framework\Forms;

defined( 'ABSPATH' ) || exit;

final class Mailchimp {

	public const KEY_OPTION = 'elementskey_mailchimp_api_key';
	public const SAVE_ACTION = 'elementskey_save_mailchimp_key';

	public static function configured_by_constant() {
		return defined( 'ELEMENTSKEY_MAILCHIMP_API_KEY' );
	}

	private static function key() {
		return self::configured_by_constant() ? ELEMENTSKEY_MAILCHIMP_API_KEY : get_option( self::KEY_OPTION, '' );
	}

	private static function data_center( $key ) {
		return is_string( $key ) && preg_match( '/\A[A-Za-z0-9]{8,128}-(us[0-9]{1,3})\z/', $key, $matches ) ? $matches[1] : '';
	}

	public static function is_configured() {
		return '' !== self::data_center( self::key() );
	}

	public static function save_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to configure Mailchimp.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::SAVE_ACTION );
		$key = isset( $_POST['elementskey_mailchimp_api_key'] ) && is_string( $_POST['elementskey_mailchimp_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['elementskey_mailchimp_api_key'] ) ) : '';
		$notice = 'saved';
		if ( ! self::configured_by_constant() ) {
			if ( isset( $_POST['elementskey_remove_mailchimp_key'] ) && '1' === sanitize_key( wp_unslash( $_POST['elementskey_remove_mailchimp_key'] ) ) ) {
				delete_option( self::KEY_OPTION );
			} elseif ( '' !== $key && self::data_center( $key ) ) {
				update_option( self::KEY_OPTION, $key, false );
			} elseif ( '' !== $key ) {
				$notice = 'invalid';
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'elementskey-submissions', 'mailchimp_key' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function send( array $settings, array $values, $email ) {
		$key = self::key();
		$server = self::data_center( $key );
		$audience = trim( $settings['elementskey_form_mailchimp_audience'] ?? '' );
		if ( ! $server || ! preg_match( '/\A[A-Za-z0-9]{1,64}\z/', $audience ) ) {
			return false;
		}

		$form_values = array_column( $values, 'value', 'name' );
		$merge_fields = array();
		$email_type = '';
		foreach ( preg_split( '/[,\r\n]+/', $settings['elementskey_form_mailchimp_mapping'] ?? '' ) as $pair ) {
			$parts = array_map( 'trim', explode( '=', $pair, 2 ) );
			$field = sanitize_key( str_replace( array( ' ', '.' ), '_', $parts[0] ) );
			$tag = strtoupper( $parts[1] ?? '' );
			$value = $form_values[ $field ] ?? '';
			if ( 'EMAIL' === $tag ) {
				$email = $value;
			} elseif ( 'TYPE' === $tag ) {
				$email_type = $value;
			} elseif ( '' !== $value && preg_match( '/\A[A-Z0-9_]{1,10}\z/', $tag ) ) {
				$merge_fields[ $tag ] = $value;
			}
		}
		if ( ! is_email( $email ) ) {
			return false;
		}

		$body = array( 'email_address' => $email, 'status_if_new' => 'pending' );
		if ( in_array( $email_type, array( 'html', 'text' ), true ) ) {
			$body['email_type'] = $email_type;
		}
		if ( $merge_fields ) {
			$body['merge_fields'] = (object) $merge_fields;
		}
		$payload = wp_json_encode( $body );
		if ( false === $payload ) {
			return false;
		}

		$response = wp_safe_remote_request(
			'https://' . $server . '.api.mailchimp.com/3.0/lists/' . $audience . '/members/' . md5( strtolower( $email ) ),
			array(
				'method' => 'PUT',
				'timeout' => 5,
				'redirection' => 0,
				'limit_response_size' => 1024,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( 'kph:' . $key ),
					'Content-Type' => 'application/json; charset=UTF-8',
				),
				'body' => $payload,
			)
		);
		$status = wp_remote_retrieve_response_code( $response );
		return $status >= 200 && $status < 300;
	}
}
