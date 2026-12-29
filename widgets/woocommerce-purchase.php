<?php

use Elementor\Controls_Manager;
use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

class ELEMENTSKEY_WooCommerce_Notices_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_woo_notices';
	}

	public function get_title() {
		return esc_html__( 'WooCommerce Notices', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-alert';
	}

	protected function register_controls() {
		$this->start_controls_section( 'notices_style', array(
			'label' => $this->get_title(),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		foreach ( array(
			'woocommerce-message' => esc_html__( 'Success', 'kph-widgets-for-elementor' ),
			'woocommerce-info'    => esc_html__( 'Information', 'kph-widgets-for-elementor' ),
			'woocommerce-error'   => esc_html__( 'Error', 'kph-widgets-for-elementor' ),
		) as $class => $name ) {
			$this->add_control( $class . '_color', array(
				'label'     => $name,
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .' . $class => 'color: {{VALUE}};' ),
			) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$has_session = WC()->session && did_action( 'woocommerce_init' );
		$html = $has_session ? wc_print_notices( true ) : '';
		if ( '' !== trim( $html ) ) {
			echo '<div class="woocommerce-notices-wrapper elementskey-woo-notices">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
		} elseif ( Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode() ) {
			echo '<div class="woocommerce-info" role="status">' . esc_html__( 'Store messages appear here when WooCommerce has a notice.', 'kph-widgets-for-elementor' ) . '</div>';
		} elseif ( $has_session ) {
			echo '<div class="woocommerce-notices-wrapper elementskey-woo-notices"></div>';
		}
	}
}

class ELEMENTSKEY_Purchase_Summary_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_woo_purchase_summary';
	}

	public function get_title() {
		return esc_html__( 'Purchase Summary', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-check-circle';
	}

	protected function register_controls() {
		$this->start_controls_section( 'summary_layout', array( 'label' => $this->get_title() ) );
		$this->add_control( 'summary_help', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => esc_html__( 'Place this widget on the WooCommerce Checkout page. It displays the current order on the Order Received endpoint.', 'kph-widgets-for-elementor' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		if ( ! is_order_received_page() ) {
			if ( Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode() ) {
				echo '<div class="woocommerce-info">' . esc_html__( 'Order status, summary and totals appear here after checkout.', 'kph-widgets-for-elementor' ) . '</div>';
			}
			return;
		}

		$registry = WP_Block_Type_Registry::get_instance();
		$html = '';
		foreach ( array( 'status', 'summary', 'totals' ) as $part ) {
			$name = 'woocommerce/order-confirmation-' . $part;
			if ( $registry->is_registered( $name ) ) {
				$html .= render_block( array(
					'blockName'    => $name,
					'attrs'        => array(),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				) );
			}
		}
		if ( '' !== $html ) {
			echo '<div class="elementskey-woo-purchase-summary">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
		}
	}
}
