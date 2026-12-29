<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
namespace ElementsKey\Modules\HeaderFooter;

defined( 'ABSPATH' ) || exit;

class PostType {

	public function __construct() {
		$this->register();
		add_action( 'admin_init', array( $this, 'hide_editor_support' ) );
	}

	public function register() {
		$labels = array(
			'name'               => __( 'Builder', 'kph-widgets-for-elementor' ),
			'singular_name'      => __( 'Template', 'kph-widgets-for-elementor' ),
			'add_new'            => __( 'Add New', 'kph-widgets-for-elementor' ),
			'add_new_item'       => __( 'Add New Template', 'kph-widgets-for-elementor' ),
			'edit_item'          => __( 'Edit Template', 'kph-widgets-for-elementor' ),
			'view_item'          => __( 'View Template', 'kph-widgets-for-elementor' ),
			'search_items'       => __( 'Search Templates', 'kph-widgets-for-elementor' ),
			'not_found'          => __( 'No templates found', 'kph-widgets-for-elementor' ),
			'not_found_in_trash' => __( 'No templates found in Trash', 'kph-widgets-for-elementor' ),
			'all_items'          => __( 'Builder', 'kph-widgets-for-elementor' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => is_super_admin(),
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_admin_bar'   => false,
			'show_in_nav_menus'   => false,
			'exclude_from_search' => true,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'hierarchical'        => false,
			'supports'            => array( 'title', 'revisions', 'author' ),
			'menu_icon'           => 'dashicons-editor-kitchensink',
			'rewrite'             => false,
			'query_var'           => false,
		);

		register_post_type( 'elementskey_builder', $args );

		add_post_type_support( 'elementskey_builder', 'elementor' );
	}

	public function hide_editor_support() {
		remove_post_type_support( 'elementskey_builder', 'editor' );
		remove_post_type_support( 'elementskey_builder', 'comments' );
		remove_post_type_support( 'elementskey_builder', 'custom-fields' );
		remove_post_type_support( 'elementskey_builder', 'trackbacks' );
	}
}
