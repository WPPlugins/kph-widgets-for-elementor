<?php

namespace ElementsKey\Framework\Forms;

use Elementor\Plugin;
use Elementor\Utils;

defined( 'ABSPATH' ) || exit;

final class SubmissionHandler {

	public static function nonce_action( $document_id, $widget_id ) {
		return 'elementskey_form_submit_' . $document_id . '_' . $widget_id;
	}

	public static function fields( array $settings ) {
		return array_merge( ...array_column( self::steps( $settings ), 'fields' ) );
	}

	public static function steps( array $settings ) {
		$steps = array();
		$title = '';
		$fields = array();
		$seen = array();
		$uploads_enabled = 'yes' === ( $settings['elementskey_form_file_upload'] ?? '' );
		$types = array( 'text', 'email', 'textarea', 'select', 'file' );
		foreach ( $settings['form_fields'] ?? array() as $index => $field ) {
			$label = sanitize_text_field( $field['field_label'] ?? '' );
			$type = $field['field_type'] ?? '';
			if ( 'file' === $type && ! $uploads_enabled ) {
				continue;
			}
			if ( 'step' === $type ) {
				if ( $fields ) {
					$steps[] = array( 'title' => $title, 'fields' => $fields );
					$fields = array();
				}
				$title = $label;
				continue;
			}
			$name = self::field_name( $field['field_name'] ?? '' );
			if ( '' === $name ) {
				$name = 'field_' . $index;
			}
			while ( isset( $seen[ $name ] ) ) {
				$name .= '_' . $index;
			}
			$source = self::field_name( $field['condition_field'] ?? '' );
			$operator = $field['condition_operator'] ?? '';
			$condition = array();
			if ( 'yes' === ( $field['condition_enabled'] ?? '' ) && isset( $seen[ $source ] ) && in_array( $operator, array( 'equals', 'not_equals', 'empty', 'not_empty' ), true ) ) {
				$condition = array( 'field' => $source, 'operator' => $operator, 'value' => self::comparable( $field['condition_value'] ?? '' ) );
			}
			$seen[ $name ] = true;
			$fields[] = apply_filters( 'elementskey_form_field', array(
				'name' => $name,
				'label' => $label,
				'type' => in_array( $type, $types, true ) ? $type : 'text',
				'required' => 'yes' === ( $field['field_required'] ?? '' ),
				'options' => array_filter( array_map( 'trim', explode( ',', $field['field_options'] ?? '' ) ), 'strlen' ),
				'condition' => $condition,
			), $field );
		}
		if ( $fields ) {
			$steps[] = array( 'title' => $title, 'fields' => $fields );
		}
		return $steps;
	}

	private static function field_name( $value ) {
		return is_string( $value ) ? sanitize_key( str_replace( array( ' ', '.' ), '_', $value ) ) : '';
	}

	private static function comparable( $value ) {
		return is_string( $value ) ? trim( str_replace( array( "\r\n", "\r" ), "\n", $value ) ) : '';
	}

	private static function is_visible( array $condition, array $visible_values ) {
		if ( ! $condition ) {
			return true;
		}
		if ( ! isset( $visible_values[ $condition['field'] ] ) ) {
			return false;
		}
		$value = $visible_values[ $condition['field'] ];
		switch ( $condition['operator'] ) {
			case 'empty':
				return '' === $value;
			case 'not_empty':
				return '' !== $value;
			case 'not_equals':
				return $value !== $condition['value'];
			default:
				return $value === $condition['value'];
		}
	}

	public static function submit() {
		$document_id = absint( self::posted_value( 'elementskey_form_document' ) );
		$widget_id   = sanitize_key( self::posted_value( 'elementskey_form_id' ) );
		$nonce       = sanitize_text_field( self::posted_value( 'elementskey_form_nonce' ) );
		$invalid     = esc_html__( 'Invalid form submission. Please refresh the page and try again.', 'kph-widgets-for-elementor' );

		if ( ! $document_id || ! $widget_id || ! wp_verify_nonce( $nonce, self::nonce_action( $document_id, $widget_id ) ) ) {
			wp_send_json_error( array( 'message' => $invalid ), 400 );
		}

		$settings = self::widget_settings( $document_id, $widget_id );
		$fields   = self::fields( $settings );
		if ( ! $fields ) {
			wp_send_json_error( array( 'message' => $invalid ), 400 );
		}
		if ( 'yes' === ( $settings['elementskey_form_honeypot'] ?? 'yes' ) && '' !== self::posted_value( 'elementskey_form_company_website' ) ) {
			wp_send_json_error( array( 'message' => $invalid ), 400 );
		}

		$ip         = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$rate_key   = 'elementskey_form_' . md5( $ip );
		$rate_count = (int) get_transient( $rate_key );
		if ( $rate_count >= 5 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Too many submissions. Please try again later.', 'kph-widgets-for-elementor' ) ), 429 );
		}

		$values        = array();
		$visible       = array();
		$visitor_email = '';
		$uploads       = array();
		$remaining     = Uploads::TOTAL_LIMIT;
		foreach ( $fields as $field ) {
			if ( ! self::is_visible( $field['condition'], $visible ) ) {
				continue;
			}
			$key   = 'elementskey_field_' . $field['name'];
			$label = '' !== $field['label'] ? $field['label'] : $field['name'];
			if ( 'file' === $field['type'] ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Uploads::validate() checks size, extension, MIME type and file contents.
				$upload = Uploads::validate( $_FILES[ $key ] ?? null, ( $field['upload'] ?? array() ) + $settings, $remaining );
				if ( is_wp_error( $upload ) ) {
					self::field_error( $field, $upload->get_error_message() );
				}
				if ( ! $upload && $field['required'] ) {
					self::field_error( $field, sprintf( /* translators: %s: field label. */ __( '%s is required.', 'kph-widgets-for-elementor' ), $label ) );
				}
				if ( $upload ) {
					$uploads[ $field['name'] ] = $upload;
					$remaining -= $upload['bytes'];
				}
				$visible[ $field['name'] ] = self::comparable( $upload['original'] ?? '' );
				$values[] = array( 'name' => $field['name'], 'label' => $label, 'value' => $upload['name'] ?? '' );
				continue;
			}
			$value = self::posted_value( $key );
			if ( 'select' === $field['type'] && '' !== $value && ! in_array( $value, $field['options'], true ) ) {
				self::field_error( $field, sprintf( /* translators: %s: field label. */ __( 'Select a valid option for %s.', 'kph-widgets-for-elementor' ), $label ) );
			}
			$visible[ $field['name'] ] = self::comparable( $value );
			$value = 'textarea' === $field['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			if ( '' === $value && $field['required'] ) {
				self::field_error( $field, sprintf( /* translators: %s: field label. */ __( '%s is required.', 'kph-widgets-for-elementor' ), $label ) );
			}
			if ( 'email' === $field['type'] && '' !== $value ) {
				if ( ! is_email( $value ) ) {
					self::field_error( $field, sprintf( /* translators: %s: field label. */ __( 'Enter a valid email address for %s.', 'kph-widgets-for-elementor' ), $label ) );
				}
				$visitor_email = $visitor_email ?: $value;
			}
			$values[] = array( 'name' => $field['name'], 'label' => $label, 'value' => $value );
		}

		set_transient( $rate_key, $rate_count + 1, 10 * MINUTE_IN_SECONDS );

		$rejected = apply_filters( 'elementskey_form_validate', null, $settings, $values );
		if ( is_wp_error( $rejected ) ) {
			wp_send_json_error( array( 'message' => $rejected->get_error_message() ), 400 );
		}

		$save  = $uploads || 'yes' === ( $settings['collect_submissions'] ?? '' );
		$mail  = 'yes' === ( $settings['send_admin_email'] ?? 'yes' );
		$webhook = 'yes' === ( $settings['send_webhook'] ?? '' );
		$mailchimp = 'yes' === ( $settings['elementskey_form_mailchimp'] ?? '' );
		$error = array( 'message' => esc_html__( 'Your submission could not be received. Please try again.', 'kph-widgets-for-elementor' ) );
		$form_name = sanitize_text_field( $settings['form_name'] ?? '' );
		$submission_id = $save ? Submissions::store( $document_id, $widget_id, $form_name, $values, $uploads ) : 0;
		if ( $save && ! $submission_id ) {
			wp_send_json_error( $error, 500 );
		}

		$sent = $mail && self::send_notification( $settings, $values );
		$delivered = $webhook && self::send_webhook( $settings['webhook_url'] ?? '', $document_id, $widget_id, $form_name, $values );
		if ( $webhook && $submission_id ) {
			Submissions::set_webhook_status( $submission_id, $delivered );
		}
		$subscribed = false;
		if ( $mailchimp ) {
			$text_values = array_filter( $values, static function ( $field ) use ( $uploads ) {
				return ! isset( $uploads[ $field['name'] ] );
			} );
			$subscribed = Mailchimp::send( $settings, $text_values, $visitor_email );
			if ( $submission_id ) {
				Submissions::set_mailchimp_status( $submission_id, $subscribed );
			}
		}
		$extended = (bool) apply_filters( 'elementskey_form_deliver', false, $settings, $values, $submission_id );
		if ( ! $submission_id && ! $sent && ! $delivered && ! $subscribed && ! $extended ) {
			wp_send_json_error( $error, 500 );
		}

		if ( $visitor_email && 'yes' === ( $settings['send_confirmation'] ?? '' ) ) {
			wp_mail(
				$visitor_email,
				sanitize_text_field( $settings['confirmation_subject'] ?? '' ),
				sanitize_textarea_field( $settings['confirmation_message'] ?? '' )
			);
		}

		$redirect = esc_url_raw( $settings['redirect_url']['url'] ?? '', array( 'http', 'https' ) );
		wp_send_json_success( array( 'message' => 'success', 'redirect' => $redirect, 'popup' => self::popup_action( $settings ) ) );
	}

	private static function popup_action( array $settings ) {
		$target = 'yes' === ( $settings['elementskey_form_open_popup'] ?? '' ) ? absint( $settings['elementskey_form_popup_target'] ?? 0 ) : 0;
		if ( $target && ( 'elementskey_builder' !== get_post_type( $target ) || 'publish' !== get_post_status( $target ) || 'popup' !== get_post_meta( $target, '_elementskey_hf_template_type', true ) || post_password_required( $target ) ) ) {
			$target = 0;
		}
		return array(
			'open' => $target,
			'close' => 'yes' === ( $settings['elementskey_form_close_popup'] ?? '' ),
			'rule' => $settings['elementskey_form_popup_rule'] ?? '',
			'threshold' => max( 1, min( 1000, (int) ( $settings['elementskey_form_popup_threshold'] ?? 1 ) ) ),
			'source' => $settings['elementskey_form_popup_visitor_source'] ?? '',
		);
	}

	private static function field_error( array $field, $message ) {
		wp_send_json_error( array( 'message' => $message, 'field' => $field['name'] ), 400 );
	}

	private static function send_webhook( $url, $document_id, $widget_id, $form_name, array $values ) {
		$url = is_string( $url ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		if ( ! wp_http_validate_url( $url ) ) {
			return false;
		}
		$body = wp_json_encode( array(
			'form'   => array( 'name' => $form_name, 'document_id' => $document_id, 'widget_id' => $widget_id ),
			'fields' => (object) array_column( $values, 'value', 'name' ),
		) );
		if ( false === $body ) {
			return false;
		}
		$response = wp_safe_remote_post( $url, array(
			'timeout'             => 5,
			'redirection'         => 0,
			'limit_response_size' => 1024,
			'headers'             => array( 'Content-Type' => 'application/json; charset=UTF-8' ),
			'body'                => $body,
		) );
		$status = wp_remote_retrieve_response_code( $response );
		return $status >= 200 && $status < 300;
	}

	private static function widget_settings( $document_id, $widget_id ) {
		$post = get_post( $document_id );
		if ( ! $post || 'publish' !== $post->post_status || post_password_required( $post ) || ! class_exists( Plugin::class ) ) {
			return array();
		}

		$elementor = Plugin::$instance;
		$document  = $elementor->documents->get( $document_id );
		$element   = $document ? Utils::find_element_recursive( $document->get_elements_data(), $widget_id ) : false;
		if ( ! $element || 'elementskey_form' !== ( $element['widgetType'] ?? '' ) ) {
			return array();
		}

		$widget = $elementor->elements_manager->create_element_instance( $element );
		return $widget ? $widget->get_settings() : array();
	}

	private static function posted_value( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The per-form nonce is built from these posted ids and verified in handle() before any other field is used.
	}

	private static function send_notification( $settings, $values ) {
		$recipient = sanitize_email( $settings['email_to'] ?? '' ) ?: get_option( 'admin_email' );
		$subject   = sanitize_text_field( $settings['email_subject'] ?? '' ) ?: esc_html__( 'New Form Submission', 'kph-widgets-for-elementor' );
		$body      = array();
		foreach ( $values as $field ) {
			$body[] = $field['label'] . ': ' . $field['value'];
		}

		return wp_mail( $recipient, $subject, implode( "\n\n", $body ), array( 'Content-Type: text/plain; charset=UTF-8' ) );
	}
}
