<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
namespace ElementsKey\Modules\HeaderFooter;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Document extends \ElementsKey\Framework\Elementor\ThemeBuilderDocument {

	public function get_name() {
		return 'elementskey-hf-document';
	}

	public static function get_title() {
		return __( 'Builder Template', 'kph-widgets-for-elementor' );
	}

	protected static function get_cpt() {
		return 'elementskey_builder';
	}

	protected function register_document_controls() {
		parent::register_document_controls();

		$post_id = $this->get_main_id();
		$type    = get_post_meta( $post_id, '_elementskey_hf_template_type', true );

		if ( 'woo_single' === $type && class_exists( 'WooCommerce' ) ) {
			$this->start_controls_section( 'elementskey_woo_preview', array(
				'label' => esc_html__( 'Product Preview', 'kph-widgets-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			) );
			$this->add_control( 'woo_preview_product', array(
				'label' => esc_html__( 'Preview Product ID', 'kph-widgets-for-elementor' ),
				'type' => Controls_Manager::NUMBER,
				'min' => 1,
				'description' => esc_html__( 'Enter a published product ID, or leave blank to use a recent product.', 'kph-widgets-for-elementor' ),
			) );
			$this->end_controls_section();
		}

		if ( 'popup' === $type ) {
			$this->register_popup_controls( $post_id );
		}

		if ( 'search' === $type ) {
			$this->start_controls_section( 'elementskey_search_preview', array(
				'label' => esc_html__( 'Search Preview', 'kph-widgets-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			) );
			$this->add_control( 'search_preview_term', array(
				'label'       => esc_html__( 'Preview Search Term', 'kph-widgets-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Enter a term to preview matching results in the editor.', 'kph-widgets-for-elementor' ),
			) );
			$this->end_controls_section();
		}

		if ( 'header' === $type ) {
			$this->start_controls_section(
				'elementskey_header_settings',
				array(
					'label' => __( 'Header Settings', 'kph-widgets-for-elementor' ),
					'tab'   => Controls_Manager::TAB_SETTINGS,
				)
			);

			$this->add_control(
				'sticky',
				array(
					'label'       => __( 'Sticky Header', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'sticky' ),
					'description' => __( 'Header stays fixed at the top on scroll.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->add_control(
				'sticky_offset',
				array(
					'label'     => __( 'Sticky Offset (px)', 'kph-widgets-for-elementor' ),
					'type'      => Controls_Manager::NUMBER,
					'min'       => 0,
					'max'       => 999,
					'step'      => 1,
					'default'   => (int) $this->legacy( 'sticky_offset', 0 ),
					'condition' => array( 'sticky' => 'yes' ),
				)
			);

			$this->add_control(
				'transparent',
				array(
					'label'       => __( 'Transparent Header', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'transparent' ),
					'description' => __( 'Overlays the hero section, becomes solid on scroll.', 'kph-widgets-for-elementor' ),
					'separator'   => 'before',
				)
			);

			$this->add_control(
				'sticky_shrink',
				array(
					'label'       => __( 'Shrink on Scroll', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'sticky_shrink' ),
					'description' => __( 'Header becomes compact after scrolling.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->add_control(
				'sticky_hide_scroll',
				array(
					'label'       => __( 'Hide on Scroll Down', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'sticky_hide_scroll' ),
					'description' => __( 'Header hides while scrolling down and reappears on scroll up.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->add_control(
				'logo_switcher',
				array(
					'label'       => __( 'Logo Switcher', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'logo_switcher' ),
					'description' => __( 'Swap between normal and sticky logo. Add classes "elementskey-hf-logo-default" and "elementskey-hf-logo-sticky" to logo widgets.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->add_control(
				'scroll_animation',
				array(
					'label'       => __( 'Scroll Animation', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'scroll_animation' ),
					'description' => __( 'Legacy smooth hide/show animation on scroll.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->end_controls_section();
		}

		if ( 'announcement' === $type ) {
			$this->start_controls_section(
				'elementskey_announcement_settings',
				array(
					'label' => __( 'Announcement Settings', 'kph-widgets-for-elementor' ),
					'tab'   => Controls_Manager::TAB_SETTINGS,
				)
			);

			$this->add_control(
				'dismissible',
				array(
					'label'       => __( 'Dismissible', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'dismissible' ),
					'description' => __( 'Show a close button and remember the dismissal via cookie.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->add_control(
				'cookie_days',
				array(
					'label'     => __( 'Remember Dismissal (days)', 'kph-widgets-for-elementor' ),
					'type'      => Controls_Manager::NUMBER,
					'min'       => 1,
					'max'       => 365,
					'step'      => 1,
					'default'   => (int) $this->legacy( 'cookie_days', 1 ),
					'condition' => array( 'dismissible' => 'yes' ),
				)
			);

			$this->end_controls_section();
		}

		if ( in_array( $type, array( 'header', 'footer' ), true ) ) {
			$this->start_controls_section(
				'elementskey_template_settings',
				array(
					'label' => __( 'Template Settings', 'kph-widgets-for-elementor' ),
					'tab'   => Controls_Manager::TAB_SETTINGS,
				)
			);

			$this->add_control(
				'disable_theme',
				array(
					'label'       => __( 'Disable Theme Header', 'kph-widgets-for-elementor' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => $this->legacy( 'disable_theme' ),
					'description' => __( 'Hide the theme header with CSS.', 'kph-widgets-for-elementor' ),
				)
			);

			$this->end_controls_section();
		}

		$this->start_controls_section(
			'elementskey_schedule_settings',
			array(
				'label' => __( 'Schedule Display', 'kph-widgets-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$this->add_control(
			'schedule_enabled',
			array(
				'label'       => __( 'Enable Schedule', 'kph-widgets-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => $this->legacy( 'schedule_enabled' ),
				'description' => __( 'Show this template only between the start and end date.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'schedule_start',
			array(
				'label'     => __( 'Start Date', 'kph-widgets-for-elementor' ),
				'type'      => Controls_Manager::DATE_TIME,
				'default'   => $this->legacy_datetime( 'schedule_start' ),
				'condition' => array( 'schedule_enabled' => 'yes' ),
			)
		);

		$this->add_control(
			'schedule_end',
			array(
				'label'     => __( 'End Date', 'kph-widgets-for-elementor' ),
				'type'      => Controls_Manager::DATE_TIME,
				'default'   => $this->legacy_datetime( 'schedule_end' ),
				'condition' => array( 'schedule_enabled' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	private function register_popup_controls( $post_id ) {
		$this->start_controls_section( 'elementskey_popup_settings', array(
			'label' => esc_html__( 'Popup Settings', 'kph-widgets-for-elementor' ),
			'tab'   => Controls_Manager::TAB_SETTINGS,
		) );

		$this->add_control( 'popup_trigger', array(
			'label'   => esc_html__( 'Open Popup', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'click',
			'options' => array(
				'click'  => esc_html__( 'On Link Click or Form Action', 'kph-widgets-for-elementor' ),
				'delay'  => esc_html__( 'After Delay', 'kph-widgets-for-elementor' ),
				'scroll' => esc_html__( 'After Scrolling', 'kph-widgets-for-elementor' ),
				'exit'   => esc_html__( 'On Exit Intent (Desktop)', 'kph-widgets-for-elementor' ),
			),
		) );
		$this->add_control( 'popup_link', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => sprintf(
				/* translators: %s: popup link URL. */ esc_html__( 'Use %s as a button or link URL to open this popup.', 'kph-widgets-for-elementor' ),
				'<code>' . esc_html( '#kph-popup-' . $post_id ) . '</code>'
			),
		) );
		$this->add_control( 'popup_delay', array(
			'label'     => esc_html__( 'Delay (seconds)', 'kph-widgets-for-elementor' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 5,
			'min'       => 0,
			'max'       => 300,
			'step'      => 1,
			'condition' => array( 'popup_trigger' => 'delay' ),
		) );
		$this->add_control( 'popup_scroll', array(
			'label'     => esc_html__( 'Scroll Depth (%)', 'kph-widgets-for-elementor' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 50,
			'min'       => 1,
			'max'       => 100,
			'step'      => 1,
			'condition' => array( 'popup_trigger' => 'scroll' ),
		) );
		$this->add_control( 'popup_once_per_session', array(
			'label'     => esc_html__( 'Auto-open Once per Tab Session', 'kph-widgets-for-elementor' ),
			'type'      => Controls_Manager::SWITCHER,
			'default'   => 'yes',
			'condition' => array( 'popup_trigger!' => 'click', 'popup_frequency' => '' ),
		) );
		$this->add_control( 'popup_frequency', array(
			'label' => esc_html__( 'Frequency', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::SELECT,
			'default' => '',
			'options' => array(
				'' => esc_html__( 'Use Existing Trigger Settings', 'kph-widgets-for-elementor' ),
				'always' => esc_html__( 'No Frequency Limit', 'kph-widgets-for-elementor' ),
				'once_per_visit' => esc_html__( 'Once per Visit', 'kph-widgets-for-elementor' ),
				'once_per_day' => esc_html__( 'Once per Day', 'kph-widgets-for-elementor' ),
			),
			'description' => esc_html__( 'Applies to automatic triggers and form actions. A visit lasts until the tab closes or is inactive for 30 minutes.', 'kph-widgets-for-elementor' ),
		) );
		$this->add_control( 'popup_page_views', array(
			'label' => esc_html__( 'Minimum Page Views', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::NUMBER,
			'default' => 1,
			'min' => 1,
			'max' => 1000,
			'step' => 1,
			'description' => esc_html__( 'Counts pages viewed on this site during a visit.', 'kph-widgets-for-elementor' ),
		) );
		$this->add_control( 'popup_visitor_source', array(
			'label' => esc_html__( 'Visitor Source', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::SELECT,
			'default' => '',
			'options' => array(
				'' => esc_html__( 'Any Source', 'kph-widgets-for-elementor' ),
				'organic' => esc_html__( 'Organic Search', 'kph-widgets-for-elementor' ),
				'direct' => esc_html__( 'Direct', 'kph-widgets-for-elementor' ),
				'referral' => esc_html__( 'Referral', 'kph-widgets-for-elementor' ),
				'social' => esc_html__( 'Social', 'kph-widgets-for-elementor' ),
				'paid' => esc_html__( 'Paid Campaign', 'kph-widgets-for-elementor' ),
			),
		) );
		$this->add_control( 'popup_width', array(
			'label'   => esc_html__( 'Width (px)', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 640,
			'min'     => 240,
			'max'     => 1600,
			'step'    => 1,
		) );
		$this->add_control( 'popup_overlay_close', array(
			'label'   => esc_html__( 'Close on Overlay Click', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		) );

		$this->end_controls_section();
	}

	private function legacy( $key, $default = '' ) {
		$value = get_post_meta( $this->get_main_id(), '_elementskey_hf_' . $key, true );

		return '' !== $value ? $value : $default;
	}

	private function legacy_datetime( $key ) {
		$value = get_post_meta( $this->get_main_id(), '_elementskey_hf_' . $key, true );

		if ( empty( $value ) ) {
			return '';
		}

		$timestamp = is_numeric( $value ) ? (int) $value : strtotime( $value );

		if ( false === $timestamp ) {
			return '';
		}

		return gmdate( 'Y-m-d H:i', $timestamp );
	}
}
