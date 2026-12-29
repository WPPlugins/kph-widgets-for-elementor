<?php

namespace ElementsKey\Framework\Elementor;

use Elementor\Controls_Manager;
use Elementor\Plugin;
use ElementsKey\Framework\Permissions\WidgetPermissions;

defined( 'ABSPATH' ) || exit;

final class GlobalComponents {

	const SLOT = 'elementskey_component_slot';
	const OVERRIDES = 'elementskey_template_overrides';
	const COPY_ACTION = 'elementskey_copy_global_component';

	private const CONTROLS = array(
		'heading'               => array( 'text' => 'title', 'link' => 'link' ),
		'image'                 => array( 'image' => 'image', 'link' => 'link' ),
		'button'                => array( 'text' => 'text', 'link' => 'link' ),
		'text-editor'           => array( 'text' => 'editor' ),
		'image-box'             => array( 'text' => 'title_text', 'description' => 'description_text', 'image' => 'image', 'link' => 'link' ),
		'icon-box'              => array( 'text' => 'title_text', 'description' => 'description_text', 'link' => 'link' ),
		'elementskey_button'    => array( 'text' => 'button_text', 'link' => 'button_link' ),
		'elementskey_icon_box'  => array( 'text' => 'title', 'description' => 'description', 'link' => 'link' ),
		'elementskey_image_box' => array( 'text' => 'title', 'description' => 'description', 'image' => 'image', 'link' => 'link' ),
	);

	private static $rendering = array();

	public static function register() {
		add_action( 'elementor/element/common/_section_style/after_section_end', array( self::class, 'register_slot_control' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( self::class, 'enqueue_editor' ) );
		add_action( 'wp_ajax_' . self::COPY_ACTION, array( self::class, 'ajax_copy' ) );
	}

	public static function register_slot_control( $element ) {
		$element->start_controls_section( 'elementskey_component_slot_section', array(
			'label' => esc_html__( 'KPH Component Slot', 'kph-widgets-for-elementor' ),
			'tab'   => Controls_Manager::TAB_ADVANCED,
		) );
		$element->add_control( self::SLOT, array(
			'label'       => esc_html__( 'Slot Name', 'kph-widgets-for-elementor' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'hero-title',
			'description' => esc_html__( 'In a saved template, name a heading, image, button, text editor, image box, or icon box to allow overrides on linked instances. Use a unique name for each slot.', 'kph-widgets-for-elementor' ),
		) );
		$element->end_controls_section();
	}

	public static function enqueue_editor() {
		$script = 'assets/js/global-components-editor.js';
		wp_enqueue_script( 'elementskey-global-components-editor', ELEMENTSKEY_URL . $script, array( 'elementor-editor' ), (string) filemtime( ELEMENTSKEY_PATH . $script ), true );
		wp_localize_script( 'elementskey-global-components-editor', 'elementskeyGlobalComponents', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'action'  => self::COPY_ACTION,
			'nonce'   => wp_create_nonce( self::COPY_ACTION ),
			'label'   => esc_html__( 'Make Local Copy', 'kph-widgets-for-elementor' ),
			'error'   => esc_html__( 'The local copy could not be created.', 'kph-widgets-for-elementor' ),
			'layout'  => esc_html__( 'The source layout cannot be inserted at this location. Move the Template widget into a compatible Elementor container and try again.', 'kph-widgets-for-elementor' ),
		) );
	}

	public static function source( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'elementor_library' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return null;
		}

		$document = Plugin::$instance->documents->get( $id );
		return $document && $document->is_built_with_elementor() ? $document : null;
	}

	public static function render( $id, array $settings ) {
		$linked = 'yes' === ( $settings['elementskey_template_global'] ?? '' );
		if ( isset( self::$rendering[ $id ] ) || ( $linked ? ! self::source( $id ) : 'publish' !== get_post_status( $id ) ) ) {
			return '';
		}

		$overrides = $linked ? self::prepare_overrides( $settings ) : array();
		$apply = static function ( $data, $post_id ) use ( $id, $overrides ) {
			return (int) $post_id === $id && is_array( $data ) ? self::apply_overrides( $data, $overrides ) : $data;
		};
		$disable_cache = static function () {
			return 'disable';
		};
		self::$rendering[ $id ] = true;

		if ( $overrides ) {
			add_filter( 'elementor/frontend/builder_content_data', $apply, 100, 2 );
			add_filter( 'pre_option_elementor_element_cache_ttl', $disable_cache );
		}

		try {
			return elementskey_get_template_html( $id );
		} finally {
			unset( self::$rendering[ $id ] );
			if ( $overrides ) {
				remove_filter( 'elementor/frontend/builder_content_data', $apply, 100 );
				remove_filter( 'pre_option_elementor_element_cache_ttl', $disable_cache );
			}
		}
	}

	public static function ajax_copy() {
		if ( ! check_ajax_referer( self::COPY_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Refresh the editor and try again.', 'kph-widgets-for-elementor' ) ), 403 );
		}

		$destination_id = isset( $_POST['document_id'] ) ? absint( wp_unslash( $_POST['document_id'] ) ) : 0;
		$source_id = isset( $_POST['template_id'] ) ? absint( wp_unslash( $_POST['template_id'] ) ) : 0;
		$destination = $destination_id ? Plugin::$instance->documents->get( $destination_id ) : null;
		$source = $source_id ? self::source( $source_id ) : null;

		if ( ! $destination || ! $destination->is_editable_by_current_user() || ! $source || ! $source->is_editable_by_current_user() ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Editing access to the page and source template is required to make a local copy.', 'kph-widgets-for-elementor' ) ), 403 );
		}

		$input = isset( $_POST['overrides'] ) && is_string( $_POST['overrides'] ) ? sanitize_textarea_field( wp_unslash( $_POST['overrides'] ) ) : '';
		$settings = '' !== $input ? json_decode( $input, true ) : null;
		$settings = is_array( $settings ) ? map_deep( $settings, 'wp_kses_post' ) : null;
		if ( $destination_id === $source_id || ! is_array( $settings ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Select a valid source template.', 'kph-widgets-for-elementor' ) ), 400 );
		}

		$data = apply_filters( 'elementor/document/load/data', $source->get_elements_data(), $source ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Elementor core filter.
		if ( ! is_array( $data ) || ! $data ) {
			wp_send_json_error( array( 'message' => esc_html__( 'The source template is empty.', 'kph-widgets-for-elementor' ) ), 400 );
		}

		if ( WidgetPermissions::contains_blocked_widgets( $data ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Your role cannot copy these widgets into a layout.', 'kph-widgets-for-elementor' ) ), 403 );
		}

		wp_send_json_success( array( 'elements' => self::apply_overrides( $data, self::prepare_overrides( $settings ) ) ) );
	}

	private static function post_id( $value ) {
		return is_scalar( $value ) ? absint( $value ) : 0;
	}

	private static function slot( $value ) {
		return is_string( $value ) ? sanitize_title( $value ) : '';
	}

	private static function prepare_overrides( array $settings ) {
		$overrides = array();
		$rows = $settings[ self::OVERRIDES ] ?? array();
		if ( is_array( $rows ) ) {
			foreach ( array_slice( $rows, 0, 100 ) as $row ) {
				$type = $row['type'] ?? '';
				$slot = self::slot( $row['slot'] ?? '' );
				if ( '' !== $slot && in_array( $type, array( 'text', 'description', 'image', 'link' ), true ) ) {
					$field = 'description' === $type ? 'text' : $type;
					$overrides[ $slot ][ $type ] = $row[ $field ] ?? '';
				}
			}
		}

		if ( $overrides ) {
			return $overrides;
		}

		foreach ( array( 'title' => 'text', 'image' => 'image', 'link' => 'link' ) as $old => $type ) {
			$value = $settings[ 'elementskey_template_override_' . $old ] ?? '';
			$url = is_array( $value ) ? ( $value['url'] ?? '' ) : $value;
			$id = 'image' === $type && is_array( $value ) ? self::post_id( $value['id'] ?? 0 ) : 0;
			if ( $id || ( is_string( $url ) && '' !== trim( $url ) ) ) {
				$overrides[''][ $type ] = $value;
			}
		}

		return $overrides;
	}

	private static function apply_overrides( array $elements, array $overrides ) {
		if ( $overrides ) {
			self::replace_settings( $elements, $overrides );
		}
		return $elements;
	}

	private static function replace_settings( array &$elements, array &$overrides ) {
		foreach ( $elements as &$element ) {
			$widget = $element['widgetType'] ?? '';
			if ( is_string( $widget ) && isset( self::CONTROLS[ $widget ] ) ) {
				$settings = $element['settings'] ?? array();
				$slot = isset( $overrides[''] ) ? '' : self::slot( $settings[ self::SLOT ] ?? '' );
				foreach ( array_intersect_key( self::CONTROLS[ $widget ], $overrides[ $slot ] ?? array() ) as $type => $key ) {
					if ( '' === $slot && 'text' === $type && ! in_array( $widget, array( 'heading', 'image-box', 'icon-box', 'elementskey_image_box', 'elementskey_icon_box' ), true ) ) {
						continue;
					}
					$value = self::clean_value( $type, $overrides[ $slot ][ $type ], $widget, $settings[ $key ] ?? '' );
					if ( null !== $value ) {
						$settings[ $key ] = $value;
						unset( $settings['__dynamic__'][ $key ], $settings['__globals__'][ $key ] );
						if ( 'link' === $type && 'image' === $widget ) {
							$settings['link_to'] = '' !== $value['url'] ? 'custom' : 'none';
						}
					}
					unset( $overrides[ $slot ][ $type ] );
				}
				$element['settings'] = $settings;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::replace_settings( $element['elements'], $overrides );
			}
		}
	}

	private static function clean_value( $type, $value, $widget, $previous ) {
		if ( 'image' === $type ) {
			$id = is_array( $value ) ? self::post_id( $value['id'] ?? '' ) : 0;
			if ( $id && wp_attachment_is_image( $id ) ) {
				return array( 'id' => $id, 'url' => (string) wp_get_attachment_url( $id ) );
			}
			$url = self::clean_url( is_array( $value ) ? ( $value['url'] ?? '' ) : $value, array( 'https', 'http' ) );
			return null === $url ? null : array( 'id' => '', 'url' => $url );
		}

		if ( 'link' === $type ) {
			$url = self::clean_url( is_array( $value ) ? ( $value['url'] ?? '' ) : $value, array( 'https', 'http', 'mailto', 'tel' ) );
			if ( null === $url ) {
				return null;
			}
			$link = is_array( $previous ) ? $previous : array();
			$link['url'] = $url;
			foreach ( array( 'is_external', 'nofollow' ) as $flag ) {
				if ( is_array( $value ) && array_key_exists( $flag, $value ) ) {
					$link[ $flag ] = empty( $value[ $flag ] ) ? '' : 'on';
				}
			}
			return $link;
		}

		if ( ! is_string( $value ) ) {
			return null;
		}
		if ( 'text-editor' === $widget ) {
			return strtr( wp_kses_post( $value ), array( '[' => '&#91;', ']' => '&#93;' ) );
		}
		if ( 0 === strpos( $widget, 'elementskey_' ) ) {
			return sanitize_textarea_field( $value );
		}
		return wp_kses( $value, array_fill_keys( array( 'b', 'br', 'code', 'em', 'i', 'small', 'span', 'strong', 'sub', 'sup' ), array() ) );
	}

	private static function clean_url( $value, array $protocols ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( $value );
		$url = esc_url_raw( $value, $protocols );
		return '' === $url && '' !== $value ? null : $url;
	}
}
