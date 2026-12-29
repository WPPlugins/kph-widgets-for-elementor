<?php

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

abstract class ELEMENTSKEY_Woo_Catalog_Widget extends ELEMENTSKEY_Woo_Widget {

	protected const SHORTCODE = '';

	protected function register_controls() {
		$this->start_controls_section( 'catalog_layout', array( 'label' => $this->get_title() ) );
		$this->add_control( 'count', array(
			'label'   => esc_html__( 'Items', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::NUMBER,
			'default' => 8,
			'min'     => 1,
			'max'     => 48,
		) );
		$this->add_responsive_control( 'columns', array(
			'label'          => esc_html__( 'Columns', 'kph-widgets-for-elementor' ),
			'type'           => Controls_Manager::NUMBER,
			'default'        => 4,
			'tablet_default' => 3,
			'mobile_default' => 2,
			'min'            => 1,
			'max'            => 6,
			'selectors'      => array( '{{WRAPPER}} .elementskey-woo-catalog' => '--elementskey-woo-columns: {{VALUE}};' ),
		) );
		$this->add_control( 'order_by', array(
			'label'   => esc_html__( 'Order By', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'default' => array_key_first( $this->sort_options() ),
			'options' => $this->sort_options(),
		) );
		$this->add_control( 'order', array(
			'label'   => esc_html__( 'Order', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'default' => 'ASC',
			'options' => array( 'ASC' => esc_html__( 'Ascending', 'kph-widgets-for-elementor' ), 'DESC' => esc_html__( 'Descending', 'kph-widgets-for-elementor' ) ),
		) );
		$this->register_catalog_controls();
		$this->end_controls_section();
	}

	public function get_name() {
		return 'elementskey_woo_' . static::SHORTCODE;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$allowed  = $this->sort_options();
		$sort     = $settings['order_by'] ?? '';
		$attributes = array(
			'columns' => min( 6, max( 1, absint( $settings['columns'] ?? 4 ) ) ),
			'orderby' => isset( $allowed[ $sort ] ) ? $sort : array_key_first( $allowed ),
			'order'   => 'DESC' === ( $settings['order'] ?? '' ) ? 'DESC' : 'ASC',
		);
		$count = min( 48, max( 1, absint( $settings['count'] ?? 8 ) ) );
		$html = call_user_func( array( WC_Shortcodes::class, static::SHORTCODE ), $attributes + $this->catalog_args( $settings, $count ) );
		if ( '' !== trim( $html ) ) {
			echo '<div class="elementskey-woo-catalog">' . wp_kses( $html, elementskey_get_allowed_html() ) . '</div>';
		}
	}

	abstract protected function sort_options();
	abstract protected function register_catalog_controls();
	abstract protected function catalog_args( array $settings, $count );
}

class ELEMENTSKEY_Products_Widget extends ELEMENTSKEY_Woo_Catalog_Widget {

	protected const SHORTCODE = 'products';

	public function get_title() {
		return esc_html__( 'Products', 'kph-widgets-for-elementor' );
	}
	public function get_icon() {
		return 'eicon-products';
	}

	protected function sort_options() {
		return array(
			'title'      => esc_html__( 'Name', 'kph-widgets-for-elementor' ),
			'date'       => esc_html__( 'Date', 'kph-widgets-for-elementor' ),
			'price'      => esc_html__( 'Price', 'kph-widgets-for-elementor' ),
			'popularity' => esc_html__( 'Popularity', 'kph-widgets-for-elementor' ),
			'rating'     => esc_html__( 'Rating', 'kph-widgets-for-elementor' ),
		);
	}

	protected function register_catalog_controls() {
		$this->add_control( 'category_slugs', array(
			'label'       => esc_html__( 'Product Categories', 'kph-widgets-for-elementor' ),
			'type'        => Controls_Manager::TEXT,
			'description' => esc_html__( 'Enter category slugs separated by commas.', 'kph-widgets-for-elementor' ),
		) );
		$this->add_control( 'product_filter', array(
			'label'   => esc_html__( 'Show', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => array(
				''         => esc_html__( 'All Products', 'kph-widgets-for-elementor' ),
				'featured' => esc_html__( 'Featured Products', 'kph-widgets-for-elementor' ),
				'sale'     => esc_html__( 'On Sale', 'kph-widgets-for-elementor' ),
			),
		) );
	}

	protected function catalog_args( array $settings, $count ) {
		$filter = $settings['product_filter'] ?? '';
		$categories = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $settings['category_slugs'] ?? '' ) ) ) );
		return array(
			'limit'      => $count,
			'category'   => implode( ',', $categories ),
			'visibility' => 'featured' === $filter ? 'featured' : 'visible',
			'on_sale'    => 'sale' === $filter ? 'true' : 'false',
		);
	}
}

class ELEMENTSKEY_Product_Categories_Widget extends ELEMENTSKEY_Woo_Catalog_Widget {

	protected const SHORTCODE = 'product_categories';

	public function get_title() {
		return esc_html__( 'Product Categories', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-product-categories';
	}

	protected function sort_options() {
		return array(
			'name'  => esc_html__( 'Name', 'kph-widgets-for-elementor' ),
			'count' => esc_html__( 'Product Count', 'kph-widgets-for-elementor' ),
			'id'    => esc_html__( 'ID', 'kph-widgets-for-elementor' ),
		);
	}

	protected function register_catalog_controls() {
		$this->add_control( 'hide_empty', array(
			'label'   => esc_html__( 'Hide Empty Categories', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SWITCHER,
			'default' => 'yes',
		) );
		$this->add_control( 'root_only', array(
			'label' => esc_html__( 'Top-level Categories Only', 'kph-widgets-for-elementor' ),
			'type'  => Controls_Manager::SWITCHER,
		) );
	}

	protected function catalog_args( array $settings, $count ) {
		return array(
			'number'     => $count,
			'hide_empty' => 'yes' === ( $settings['hide_empty'] ?? '' ) ? 1 : 0,
			'parent'     => 'yes' === ( $settings['root_only'] ?? '' ) ? 0 : '',
		);
	}
}
