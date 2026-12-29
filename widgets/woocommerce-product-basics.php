<?php

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use ElementsKey\Framework\WooCommerce\ProductContext;

defined( 'ABSPATH' ) || exit;

class ELEMENTSKEY_Product_Rating_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_rating';
	}

	public function get_title() {
		return esc_html__( 'Product Rating', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-rating';
	}

	protected function register_controls() {
		$this->start_controls_section( 'rating_style', array(
			'label' => esc_html__( 'Rating', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'rating_typography',
			'selector' => '{{WRAPPER}} .elementskey-woo-product-rating',
		) );
		$this->add_control( 'rating_color', array(
			'label' => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .elementskey-woo-product-rating' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'rating_star_color', array(
			'label' => esc_html__( 'Star Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .elementskey-woo-product-rating .star-rating span::before' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( ! $product ) {
			return;
		}

		$html = ProductContext::markup( $product, 'woocommerce_template_single_rating' );

		if ( '' === trim( $html ) ) {
			return;
		}

		echo '<div class="elementskey-woo-product-rating">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
	}
}

class ELEMENTSKEY_Product_Stock_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_stock';
	}

	public function get_title() {
		return esc_html__( 'Product Stock', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-stock';
	}

	protected function register_controls() {
		$this->start_controls_section( 'stock_style', array(
			'label' => esc_html__( 'Stock', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'stock_typography',
			'selector' => '{{WRAPPER}} .elementskey-woo-product-stock .stock',
		) );
		$this->add_control( 'stock_color', array(
			'label' => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .elementskey-woo-product-stock .stock' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( ! $product ) {
			return;
		}

		$html = wc_get_stock_html( $product );
		if ( '' === trim( $html ) ) {
			return;
		}

		echo '<div class="elementskey-woo-product-stock">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
	}
}

class ELEMENTSKEY_Product_Short_Description_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_short_description';
	}

	public function get_title() {
		return esc_html__( 'Product Short Description', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-description';
	}

	protected function register_controls() {
		$this->start_controls_section( 'short_description_style', array(
			'label' => esc_html__( 'Short Description', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'short_description_typography',
			'selector' => '{{WRAPPER}} .elementskey-woo-product-short-description',
		) );
		$this->add_control( 'short_description_color', array(
			'label' => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .elementskey-woo-product-short-description' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( ! $product ) {
			return;
		}

		$html = ProductContext::markup( $product, 'woocommerce_template_single_excerpt' );

		if ( '' === trim( $html ) ) {
			return;
		}

		echo '<div class="elementskey-woo-product-short-description">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
	}
}
