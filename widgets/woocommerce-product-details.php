<?php

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use ElementsKey\Framework\WooCommerce\ProductContext;

defined( 'ABSPATH' ) || exit;

abstract class ELEMENTSKEY_Woo_Product_Detail_Widget extends ELEMENTSKEY_Woo_Widget {

	protected const NAME = '';
	protected const ICON = 'eicon-product-info';

	public function get_name() {
		return 'elementskey_product_' . static::NAME;
	}

	public function get_icon() {
		return static::ICON;
	}

	protected function register_controls() {
		$selector = '{{WRAPPER}} .elementskey-woo-product-' . static::NAME;
		$this->start_controls_section( 'product_detail_style', array(
			'label' => $this->get_title(),
			'tab'   => Controls_Manager::TAB_STYLE,
		) );
		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'detail_typography',
			'selector' => $selector . ', ' . $selector . ' :is(h1, h2, h3, p, a, th, td)',
		) );
		$this->add_control( 'detail_color', array(
			'label'     => esc_html__( 'Text Color', 'kph-widgets-for-elementor' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => array( $selector . ', ' . $selector . ' :is(h1, h2, h3, p, a, th, td)' => 'color: {{VALUE}};' ),
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$product = ProductContext::current();
		if ( ! $product ) {
			return;
		}
		$html = ProductContext::markup( $product, function () use ( $product ) {
			$this->render_detail( $product );
		} );
		if ( '' !== trim( $html ) ) {
			echo '<div class="elementskey-woo-product-' . esc_attr( static::NAME ) . '">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
		}
	}

	abstract protected function render_detail( WC_Product $product );
}

class ELEMENTSKEY_Product_Title_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const NAME = 'title';
	protected const ICON = 'eicon-product-title';

	public function get_title() {
		return esc_html__( 'Product Title', 'kph-widgets-for-elementor' );
	}

	protected function render_detail( WC_Product $product ) {
		woocommerce_template_single_title();
	}
}

class ELEMENTSKEY_Product_Breadcrumbs_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const NAME = 'breadcrumbs';
	protected const ICON = 'eicon-product-breadcrumbs';

	public function get_title() {
		return esc_html__( 'Product Breadcrumbs', 'kph-widgets-for-elementor' );
	}

	protected function render_detail( WC_Product $product ) {
		if ( is_product() && $product->get_id() === (int) get_queried_object_id() ) {
			woocommerce_breadcrumb();
			return;
		}

		$breadcrumbs = new class extends WC_Breadcrumb {
			public function for_product( $product_id ) {
				$this->add_crumbs_single( $product_id );
				return $this->get_breadcrumb();
			}
		};
		$args = apply_filters( 'woocommerce_breadcrumb_defaults', array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
			'delimiter'   => '&nbsp;&#47;&nbsp;',
			'wrap_before' => '<nav class="woocommerce-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'kph-widgets-for-elementor' ) . '">',
			'wrap_after'  => '</nav>',
			'before'      => '',
			'after'       => '',
			'home'        => esc_html__( 'Home', 'kph-widgets-for-elementor' ),
		) );
		if ( ! empty( $args['home'] ) ) {
			$breadcrumbs->add_crumb( $args['home'], apply_filters( 'woocommerce_breadcrumb_home_url', home_url() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
		}
		$args['breadcrumb'] = $breadcrumbs->for_product( $product->get_id() );
		wc_get_template( 'global/breadcrumb.php', $args );
	}
}

class ELEMENTSKEY_Product_Meta_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const NAME = 'meta';

	public function get_title() {
		return esc_html__( 'Product Meta', 'kph-widgets-for-elementor' );
	}

	protected function render_detail( WC_Product $product ) {
		woocommerce_template_single_meta();
	}
}

class ELEMENTSKEY_Product_Data_Tabs_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const NAME = 'data-tabs';
	protected const ICON = 'eicon-product-tabs';

	public function get_name() {
		return 'elementskey_product_data_tabs';
	}

	public function get_title() {
		return esc_html__( 'Product Data Tabs', 'kph-widgets-for-elementor' );
	}

	public function get_script_depends() {
		return array( 'wc-single-product' );
	}

	protected function render_detail( WC_Product $product ) {
		woocommerce_output_product_data_tabs();
	}
}

class ELEMENTSKEY_Product_Additional_Information_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const NAME = 'additional-information';
	protected const ICON = 'eicon-product-info';

	public function get_name() {
		return 'elementskey_product_additional_information';
	}

	public function get_title() {
		return esc_html__( 'Additional Information', 'kph-widgets-for-elementor' );
	}

	protected function render_detail( WC_Product $product ) {
		do_action( 'woocommerce_product_additional_information', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
	}
}

abstract class ELEMENTSKEY_Woo_Product_Recommendations_Widget extends ELEMENTSKEY_Woo_Product_Detail_Widget {

	protected const ICON = 'eicon-products';

	protected function register_controls() {
		$this->start_controls_section( 'recommendations_layout', array( 'label' => $this->get_title() ) );
		$this->add_control( 'product_count', array(
			'label'   => esc_html__( 'Products', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 4,
			'min'     => 1,
			'max'     => 24,
		) );
		$this->add_control( 'columns', array(
			'label'   => esc_html__( 'Columns', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 4,
			'min'     => 1,
			'max'     => 6,
		) );
		$this->end_controls_section();
		parent::register_controls();
	}

	protected function render_detail( WC_Product $product ) {
		$limit = min( 24, max( 1, absint( $this->get_settings_for_display( 'product_count' ) ) ) );
		$columns = min( 6, max( 1, absint( $this->get_settings_for_display( 'columns' ) ) ) );
		$this->render_products( $limit, $columns );
	}

	abstract protected function render_products( $limit, $columns );
}

class ELEMENTSKEY_Product_Related_Widget extends ELEMENTSKEY_Woo_Product_Recommendations_Widget {

	protected const NAME = 'related';

	public function get_title() {
		return esc_html__( 'Related Products', 'kph-widgets-for-elementor' );
	}

	protected function render_products( $limit, $columns ) {
		woocommerce_related_products( apply_filters( 'woocommerce_output_related_products_args', array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
			'posts_per_page' => $limit,
			'columns'        => $columns,
			'orderby'        => 'rand',
		) ) );
	}
}

class ELEMENTSKEY_Product_Upsells_Widget extends ELEMENTSKEY_Woo_Product_Recommendations_Widget {

	protected const NAME = 'upsells';

	public function get_title() {
		return esc_html__( 'Upsells', 'kph-widgets-for-elementor' );
	}

	protected function render_products( $limit, $columns ) {
		woocommerce_upsell_display( $limit, $columns );
	}
}
