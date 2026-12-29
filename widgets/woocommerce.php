<?php

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;
use ElementsKey\Framework\WooCommerce\ProductContext;

defined( 'ABSPATH' ) || exit;

abstract class ELEMENTSKEY_Woo_Widget extends Widget_Base {

	public function get_categories() {
		return array( 'elementskey-elements' );
	}

	public function get_style_depends() {
		return array( 'elementskey-content-style' );
	}
}

class ELEMENTSKEY_Product_Price_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_price';
	}

	public function get_title() {
		return esc_html__( 'Product Price', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-price';
	}

	protected function register_controls() {
		$this->start_controls_section( 'price_style', array(
			'label' => esc_html__( 'Price', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'price_typography',
			'selector' => '{{WRAPPER}} .elementskey-woo-price',
		) );
		$this->add_control( 'price_color', array(
			'label' => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .elementskey-woo-price' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( $product ) {
			echo '<p class="elementskey-woo-price price">' . wp_kses_post( $product->get_price_html() ) . '</p>';
		}
	}
}

class ELEMENTSKEY_Product_Images_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_images';
	}

	public function get_title() {
		return esc_html__( 'Product Images', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-images';
	}

	protected function register_controls() {
		$this->start_controls_section( 'image_style', array(
			'label' => esc_html__( 'Images', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_control( 'image_radius', array(
			'label' => esc_html__( 'Image Corner Radius', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%' ),
			'selectors' => array(
				'{{WRAPPER}} .elementskey-woo-product-images img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( ! $product ) {
			return;
		}

		wp_enqueue_script( 'wc-single-product' );
		echo '<div class="elementskey-woo-product-images">';
		ProductContext::render( $product, 'woocommerce_show_product_images' );
		echo '</div>';
	}
}

class ELEMENTSKEY_Product_Add_To_Cart_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_product_add_to_cart';
	}

	public function get_title() {
		return esc_html__( 'Product Add to Cart', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-add-to-cart';
	}

	protected function register_controls() {
		$this->start_controls_section( 'button_style', array(
			'label' => esc_html__( 'Button', 'kph-widgets-for-elementor' ),
			'tab' => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name' => 'button_typography',
			'selector' => '{{WRAPPER}} .single_add_to_cart_button',
		) );
		$this->add_control( 'button_color', array(
			'label' => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .single_add_to_cart_button' => 'color: {{VALUE}};' ),
		) );
		$this->add_control( 'button_background', array(
			'label' => esc_html__( 'Background', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .single_add_to_cart_button' => 'background-color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( $product ) {
			echo '<div class="elementskey-woo-add-to-cart">';
			ProductContext::render( $product, 'woocommerce_template_single_add_to_cart' );
			echo '</div>';
		}
	}
}

class ELEMENTSKEY_Archive_Products_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_archive_products';
	}

	public function get_title() {
		return esc_html__( 'Archive Products', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-products';
	}

	protected function register_controls() {
		$this->start_controls_section( 'archive_layout', array(
			'label' => esc_html__( 'Layout', 'kph-widgets-for-elementor' ),
		) );
		$this->add_control( 'columns', array(
			'label' => esc_html__( 'Columns', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::NUMBER,
			'default' => 3,
			'min' => 1,
			'max' => 6,
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$archive = is_shop() || is_product_taxonomy();
		$elementor = \Elementor\Plugin::$instance;
		if ( ! $archive && ! $elementor->editor->is_edit_mode() && ! $elementor->preview->is_preview_mode() ) {
			return;
		}

		$query = $archive
			? clone $GLOBALS['wp_the_query']
			: new \WP_Query( array(
				'post_type' => 'product',
				'post_status' => 'publish',
				'posts_per_page' => 6,
				'tax_query' => WC()->query->get_tax_query(),
			) );
		$query->rewind_posts();

		$columns = min( 6, max( 1, absint( $this->get_settings_for_display( 'columns' ) ) ) );
		$original_loop = $GLOBALS['woocommerce_loop'] ?? null;
		$original_product = $GLOBALS['product'] ?? null;
		unset( $GLOBALS['woocommerce_loop'] );
		wc_setup_loop( array(
			'columns'      => $columns,
			'total'        => $query->found_posts,
			'total_pages'  => $query->max_num_pages,
			'per_page'     => $query->get( 'posts_per_page' ),
			'current_page' => max( 1, (int) $query->get( 'paged' ) ),
			'is_paginated' => $archive,
		) );

		echo '<div class="elementskey-woo-archive-products" style="--elementskey-woo-columns:' . esc_attr( $columns ) . ';--elementskey-woo-mobile-columns:' . esc_attr( min( $columns, 2 ) ) . '">';
		try {
			if ( $query->have_posts() ) {
				if ( $archive ) {
					do_action( 'woocommerce_before_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
				}
				woocommerce_product_loop_start();
				while ( $query->have_posts() ) {
					$query->the_post();
					do_action( 'woocommerce_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
					wc_get_template_part( 'content', 'product' );
				}
				woocommerce_product_loop_end();
				if ( $archive ) {
					do_action( 'woocommerce_after_shop_loop' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
				}
			} else {
				do_action( 'woocommerce_no_products_found' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
			}
		} finally {
			wp_reset_postdata();
			$GLOBALS['product'] = $original_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce product context.
			$GLOBALS['woocommerce_loop'] = $original_loop; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce product context.
		}
		echo '</div>';
	}
}

class ELEMENTSKEY_Mini_Cart_Widget extends ELEMENTSKEY_Woo_Widget {

	public function get_name() {
		return 'elementskey_mini_cart';
	}

	public function get_title() {
		return esc_html__( 'Mini Cart', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}

	protected function register_controls() {
		$this->start_controls_section( 'mini_cart_settings', array(
			'label' => esc_html__( 'Mini Cart', 'kph-widgets-for-elementor' ),
		) );
		$this->add_control( 'cart_label', array(
			'label' => esc_html__( 'Toggle Label', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::TEXT,
			'default' => esc_html__( 'Cart', 'kph-widgets-for-elementor' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		if ( ! WC()->cart ) {
			return;
		}
		wp_enqueue_script( 'wc-add-to-cart' );
		wp_enqueue_script( 'wc-cart-fragments' );
		$label = $this->get_settings_for_display( 'cart_label' ) ?: esc_html__( 'Cart', 'kph-widgets-for-elementor' );
		?>
		<details class="elementskey-woo-mini-cart woocommerce">
			<summary><?php echo esc_html( $label ); ?></summary>
			<div class="elementskey-woo-mini-cart-panel widget_shopping_cart">
				<div class="widget_shopping_cart_content">
					<?php woocommerce_mini_cart(); ?>
				</div>
			</div>
		</details>
		<?php
	}
}

abstract class ELEMENTSKEY_Woo_Page_Widget extends ELEMENTSKEY_Woo_Widget {

	protected const SHORTCODE = '';
	protected const PAGE = '';

	public function get_name() {
		return 'elementskey_woo_' . static::SHORTCODE;
	}

	protected function register_controls() {
		$this->start_controls_section( 'woo_page_layout', array(
			'label' => $this->get_title(),
		) );
		$this->add_control( 'woo_page_help', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw' => esc_html__( 'Place this widget on the corresponding page assigned under WooCommerce settings. Use one instance per page.', 'kph-widgets-for-elementor' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$is_page = get_queried_object_id() === wc_get_page_id( static::PAGE );
		$elementor = \Elementor\Plugin::$instance;
		$is_editor = $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();

		if ( ! $is_page ) {
			if ( $is_editor ) {
				echo esc_html__( 'Assign this page in WooCommerce settings to display this widget.', 'kph-widgets-for-elementor' );
			}
			return;
		}

		echo do_shortcode( '[woocommerce_' . static::SHORTCODE . ']' );
	}
}

class ELEMENTSKEY_Woo_Cart_Widget extends ELEMENTSKEY_Woo_Page_Widget {

	protected const SHORTCODE = 'cart';
	protected const PAGE = 'cart';

	public function get_title() {
		return esc_html__( 'WooCommerce Cart', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}
}

class ELEMENTSKEY_Woo_Checkout_Widget extends ELEMENTSKEY_Woo_Page_Widget {

	protected const SHORTCODE = 'checkout';
	protected const PAGE = 'checkout';

	public function get_title() {
		return esc_html__( 'WooCommerce Checkout', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-checkout';
	}
}

class ELEMENTSKEY_Woo_Account_Widget extends ELEMENTSKEY_Woo_Page_Widget {

	protected const SHORTCODE = 'my_account';
	protected const PAGE = 'myaccount';

	public function get_title() {
		return esc_html__( 'WooCommerce My Account', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-my-account';
	}
}
