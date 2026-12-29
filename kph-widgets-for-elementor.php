<?php
/**
 * Plugin Name: KPH Widgets for Elementor
 * Description: Supercharge Elementor with 99 lightweight widgets and a Theme Builder for custom headers, footers, and archives.
 * Version: 1.1.0
 * Author: Kanha Jatthap
 * Author URI: https://github.com/kanhajatthap
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kph-widgets-for-elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly outside ABSPATH.
}

/**
 * KPH Widgets for Elementor Plugin
 *
 * Supercharge Elementor with 99 lightweight widgets and a Theme Builder
 * for custom headers, footers, and archives.
 *
 * @package KPH_Widgets_for_Elementor
 * @version 1.1.0
 */
define( 'ELEMENTSKEY_PATH', plugin_dir_path( __FILE__ ) );
define( 'ELEMENTSKEY_URL', plugin_dir_url( __FILE__ ) );
define( 'ELEMENTSKEY_VERSION', '1.1.0' );

/**
 * PSR-4 autoloader for ElementsKey classes.
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'ElementsKey\\';
		$len    = strlen( $prefix );

		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
				return;
		}

		$relative_class = substr( $class, $len );
		$file           = ELEMENTSKEY_PATH . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Check if Elementor is installed & activated
 */
function elementskey_check_elementor_loaded() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', 'elementskey_elementor_missing_notice' );
		return false;
	}
	return true;
}

/**
 * Admin Notice if Elementor is missing
 *
 * Shows a warning notice in the admin if Elementor is not installed and activated.
 */
/**
 * Admin Notice if Elementor is missing
 *
 * Shows a warning notice in the admin if Elementor is not installed and activated.
 * @since 1.1.0
 */
function elementskey_elementor_missing_notice() {
	?>
	<div class="notice notice-warning is-dismissible">
		<p><strong>KPH Widgets for Elementor</strong> <?php esc_html_e( 'requires Elementor to be installed and activated.', 'kph-widgets-for-elementor' ); ?></p>
	</div>
	<?php
}

/**
 * Register custom category
 *
 * @param array $elements_manager Elementor manager instance
 */
function elementskey_register_category( $elements_manager ) {
	$elements_manager->add_category(
		'elementskey-elements',
		array(
			'title' => __( 'KPH Widgets', 'kph-widgets-for-elementor' ),
			'icon'  => 'fa fa-plug',
		)
	);
}
add_action( 'elementor/elements/categories_registered', 'elementskey_register_category' );
add_action( 'elementor/dynamic_tags/register', array( 'ElementsKey\Framework\Elementor\DynamicTags', 'register' ) );
add_action( 'pre_get_posts', array( 'ElementsKey\Framework\Search\LiveSearch', 'limit_query' ), 99 );
add_action( 'template_redirect', array( 'ElementsKey\Framework\Search\LiveSearch', 'respond' ), 20 );
\ElementsKey\Framework\Elementor\MotionEffects::register();
\ElementsKey\Framework\Elementor\GlobalComponents::register();
\ElementsKey\Framework\Design\DesignAssets::register();
\ElementsKey\Framework\Design\Admin::register();
\ElementsKey\Framework\Permissions\WidgetPermissions::register();
\ElementsKey\Framework\Payments\Payments::register();

/**
 * Add common Elementor-style presentation controls to every ElementsKey widget.
 * Widget-specific controls remain responsible for styling their inner elements.
 *
 * @param \Elementor\Widget_Base $element The widget instance
 * @param string                 $section_id The section ID
 * @param array                  $args Control arguments
 */
function elementskey_register_common_widget_style_controls( $element, $section_id, $args ) {
	if ( ! $element instanceof \Elementor\Widget_Base || empty( $args['tab'] ) || \Elementor\Controls_Manager::TAB_STYLE !== $args['tab'] ) {
		return;
	}

	static $added = array();
	$element_id   = spl_object_id( $element );

	if ( isset( $added[ $element_id ] ) ) {
		return;
	}

	if ( 0 !== strpos( $element->get_name(), 'elementskey_' ) ) {
		return;
	}

	$added[ $element_id ] = true;

	$element->start_controls_section(
		'elementskey_common_style',
		array(
			'label' => __( 'Widget Container', 'kph-widgets-for-elementor' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		)
	);

	$element->add_control(
		'elementskey_container_background',
		array(
			'label'     => __( 'Background Color', 'kph-widgets-for-elementor' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}}' => 'background-color: {{VALUE}};',
			),
		)
	);

	$element->add_control(
		'elementskey_container_text_color',
		array(
			'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}}' => 'color: {{VALUE}};',
			),
		)
	);

	$element->add_group_control(
		\Elementor\Group_Control_Border::get_type(),
		array(
			'name'     => 'elementskey_container_border',
			'selector' => '{{WRAPPER}}',
		)
	);

	$element->add_responsive_control(
		'elementskey_container_border_radius',
		array(
			'label'      => __( 'Border Radius', 'kph-widgets-for-elementor' ),
			'type'       => \Elementor\Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%', 'em' ),
			'selectors'  => array(
				'{{WRAPPER}}' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		)
	);

	$element->add_group_control(
		\Elementor\Group_Control_Box_Shadow::get_type(),
		array(
			'name'     => 'elementskey_container_box_shadow',
			'selector' => '{{WRAPPER}}',
		)
	);

	$element->add_responsive_control(
		'elementskey_container_padding',
		array(
			'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
			'type'       => \Elementor\Controls_Manager::DIMENSIONS,
			'size_units' => array( 'px', '%', 'em' ),
			'selectors'  => array(
				'{{WRAPPER}}' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		)
	);

	$element->end_controls_section();
}
add_action( 'elementor/element/after_section_end', 'elementskey_register_common_widget_style_controls', 10, 3 );

/**
 * Get default widget status
 *
 * Returns array of widget slugs with default enabled status (1).
 *
 * @since 1.1.0
 * @return array Default widget status with all widgets enabled.
 */
function elementskey_get_default_widget_status() {
	return array(
		'progress_bar'             => 1,
		'data_table'               => 1,
		'carousel'                 => 1,
		'nested_carousel'          => 1,
		'feature_comparison_table' => 1,
		'share_it'                 => 1,
		'loop_grid'                => 1,
		'loop_carousel'            => 1,
		'off_canvas'               => 1,
		'posts'                    => 1,
		'portfolio'                => 1,
		'video'                    => 1,
		'button'                   => 1,
		'stripe_payment'           => 1,
		'paypal_payment'           => 1,
		'star_rating'              => 1,
		'divider'                  => 1,
		'google_maps'              => 1,
		'icon'                     => 1,
		'icon_box'                 => 1,
		'image_box'                => 1,
		'basic_gallery'            => 1,
		'image_carousel'           => 1,
		'icon_list'                => 1,
		'counter'                  => 1,
		'spacer'                   => 1,
		'testimonial'              => 1,
		'tabs'                     => 1,
		'accordion'                => 1,
		'social_icons'             => 1,
		'soundcloud'               => 1,
		'shortcode'                => 1,
		'form'                     => 1,
		'login'                    => 1,
		'slides'                   => 1,
		'animated_headline'        => 1,
		'hotspot'                  => 1,
		'price_list'               => 1,
		'price_table'              => 1,
		'flip_box'                 => 1,
		'call_to_action'           => 1,
		'media_carousel'           => 1,
		'testimonial_carousel'     => 1,
		'reviews'                  => 1,
		'table_of_content'         => 1,
		'countdown'                => 1,
		'blockquote'               => 1,
		'facebook_button'          => 1,
		'facebook_comments'        => 1,
		'facebook_embed'           => 1,
		'facebook_page'            => 1,
		'template'                 => 1,
		'lottie_widget'            => 1,
		'code_highlight'           => 1,
		'video_playlist'           => 1,
		'progress_tracker'         => 1,
		'menu_widget'              => 1,
		'mega_menu'                => 1,
		'taxonomy_filter'          => 1,
		'link_in_bio'              => 1,
		'site_logo'                => 1,
		'site_title'               => 1,
		'page_title'               => 1,
		'wp_menu'                  => 1,
		'sitemap'                  => 1,
		'post_title'               => 1,
		'post_excerpt'             => 1,
		'featured_image'           => 1,
		'post_content'             => 1,
		'author_box'               => 1,
		'post_comments'            => 1,
		'post_navigation'          => 1,
		'post_info'                => 1,
		'search'                   => 1,
		'breadcrumbs'              => 1,
		'archive_title'            => 1,
		'archive_posts'            => 1,
	) + array_fill_keys( array_keys( elementskey_get_woocommerce_widgets() ), 1 );
}

/**
 * Get widget status from options
 *
 * Returns merged array of saved widget status with defaults.
 *
 * @since 1.1.0
 * @return array Widget status array with slug as key and 1/0 as value.
 */
function elementskey_get_widget_status() {
	$status = get_option( 'elementskey_widget_status', array() );
	return wp_parse_args( $status, elementskey_get_default_widget_status() );
}

/**
 * Get widget categories
 *
 * Groups widget slugs into categories for the admin widget manager filters.
 *
 * @since 1.1.0
 * @return array Category slug => label/widgets pairs.
 */
function elementskey_get_widget_categories() {
	return array(
		'basic'       => array(
			'label'   => __( 'Basic', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'progress_bar',
				'button',
				'star_rating',
				'divider',
				'google_maps',
				'icon',
				'icon_list',
				'counter',
				'spacer',
				'shortcode',
				'animated_headline',
				'table_of_content',
				'blockquote',
				'template',
				'code_highlight',
				'progress_tracker',
				'search',
			),
		),
		'content'     => array(
			'label'   => __( 'Content', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'posts',
				'portfolio',
				'data_table',
				'feature_comparison_table',
				'loop_grid',
				'loop_carousel',
				'icon_box',
				'image_box',
				'testimonial',
				'tabs',
				'accordion',
				'price_list',
				'price_table',
				'flip_box',
				'testimonial_carousel',
				'reviews',
				'taxonomy_filter',
			),
		),
		'media'       => array(
			'label'   => __( 'Media', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'carousel',
				'nested_carousel',
				'video',
				'basic_gallery',
				'image_carousel',
				'soundcloud',
				'slides',
				'hotspot',
				'media_carousel',
				'lottie_widget',
				'video_playlist',
			),
		),
		'navigation'  => array(
			'label'   => __( 'Navigation', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'off_canvas',
				'menu_widget',
				'mega_menu',
				'wp_menu',
				'breadcrumbs',
				'sitemap',
				'link_in_bio',
			),
		),
		'theme'       => array(
			'label'   => __( 'Post & Archive', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'site_logo',
				'site_title',
				'page_title',
				'post_title',
				'post_excerpt',
				'featured_image',
				'post_content',
				'author_box',
				'post_comments',
				'post_navigation',
				'post_info',
				'archive_title',
				'archive_posts',
			),
		),
		'marketing'   => array(
			'label'   => __( 'Marketing', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'share_it',
				'stripe_payment',
				'paypal_payment',
				'social_icons',
				'form',
				'login',
				'call_to_action',
				'countdown',
				'facebook_button',
				'facebook_comments',
				'facebook_embed',
				'facebook_page',
			),
		),
		'woocommerce' => array(
			'label'   => __( 'WooCommerce', 'kph-widgets-for-elementor' ),
			'widgets' => array(
				'product_title',
				'product_breadcrumbs',
				'product_price',
				'product_images',
				'product_add_to_cart',
				'product_rating',
				'product_stock',
				'product_meta',
				'product_short_description',
				'product_data_tabs',
				'product_additional_information',
				'product_related',
				'product_upsells',
				'woo_products',
				'woo_product_categories',
				'archive_products',
				'mini_cart',
				'woo_cart',
				'woo_checkout',
				'woo_my_account',
				'woo_notices',
				'woo_purchase_summary',
			),
		),
	);
}

/**
 * Get widget definitions
 *
 * Returns array of widget slugs mapped to their label and class name.
 *
 * @since 1.1.0
 * @return array Widget definitions with label and class keys.
 */
/**
 * Get widget definitions
 *
 * Returns array of widget slugs mapped to their label and class name.
 *
 * @since 1.1.0
 * @return array Widget definitions with label and class keys.
 */
function elementskey_get_widget_definitions() {
	return array(
		'progress_bar'             => array(
			'label' => 'Progress Bar',
			'class' => 'ELEMENTSKEY_Progress_Bar_Widget',
		),
		'data_table'               => array(
			'label' => 'Data Table',
			'class' => 'ELEMENTSKEY_Data_Table_Widget',
		),
		'carousel'                 => array(
			'label' => 'Carousel',
			'class' => 'ELEMENTSKEY_Swiper_Carousel_Widget',
		),
		'nested_carousel'          => array(
			'label' => 'Nested Carousel',
			'class' => 'ELEMENTSKEY_Nested_Carousel_Widget',
		),
		'feature_comparison_table' => array(
			'label' => 'Feature Comparison Table',
			'class' => 'ELEMENTSKEY_Feature_Comparison_Table_Widget',
		),
		'share_it'                 => array(
			'label' => 'Share It',
			'class' => 'ELEMENTSKEY_Share_It_Widget',
		),
		'loop_grid'                => array(
			'label' => 'Loop Grid',
			'class' => 'ELEMENTSKEY_Loop_Grid_Widget',
		),
		'loop_carousel'            => array(
			'label' => 'Loop Carousel',
			'class' => 'ELEMENTSKEY_Loop_Carousel_Widget',
		),
		'off_canvas'               => array(
			'label' => 'Off-Canvas',
			'class' => 'ELEMENTSKEY_Off_Canvas_Widget',
		),
		'posts'                    => array(
			'label' => 'Posts',
			'class' => 'ELEMENTSKEY_Posts_Widget',
		),
		'portfolio'                => array(
			'label' => 'Portfolio',
			'class' => 'ELEMENTSKEY_Portfolio_Widget',
		),
		'video'                    => array(
			'label' => 'Video',
			'class' => 'ELEMENTSKEY_Video_Widget',
		),
		'button'                   => array(
			'label' => 'Button',
			'class' => 'ELEMENTSKEY_Button_Widget',
		),
		'stripe_payment'           => array(
			'label' => 'Stripe Payment Button',
			'class' => 'ELEMENTSKEY_Stripe_Payment_Widget',
		),
		'paypal_payment'           => array(
			'label' => 'PayPal Payment Button',
			'class' => 'ELEMENTSKEY_Paypal_Payment_Widget',
		),
		'star_rating'              => array(
			'label' => 'Star Rating',
			'class' => 'ELEMENTSKEY_Star_Rating_Widget',
		),
		'divider'                  => array(
			'label' => 'Divider',
			'class' => 'ELEMENTSKEY_Divider_Widget',
		),
		'google_maps'              => array(
			'label' => 'Google Maps',
			'class' => 'ELEMENTSKEY_Google_Maps_Widget',
		),
		'icon'                     => array(
			'label' => 'Icon',
			'class' => 'ELEMENTSKEY_Icon_Widget',
		),
		'icon_box'                 => array(
			'label' => 'Icon Box',
			'class' => 'ELEMENTSKEY_Icon_Box_Widget',
		),
		'image_box'                => array(
			'label' => 'Image Box',
			'class' => 'ELEMENTSKEY_Image_Box_Widget',
		),
		'basic_gallery'            => array(
			'label' => 'Basic Gallery',
			'class' => 'ELEMENTSKEY_Basic_Gallery_Widget',
		),
		'image_carousel'           => array(
			'label' => 'Image Carousel',
			'class' => 'ELEMENTSKEY_Image_Carousel_Widget',
		),
		'icon_list'                => array(
			'label' => 'Icon List',
			'class' => 'ELEMENTSKEY_Icon_List_Widget',
		),
		'counter'                  => array(
			'label' => 'Counter',
			'class' => 'ELEMENTSKEY_Counter_Widget',
		),
		'spacer'                   => array(
			'label' => 'Spacer',
			'class' => 'ELEMENTSKEY_Spacer_Widget',
		),
		'testimonial'              => array(
			'label' => 'Testimonial',
			'class' => 'ELEMENTSKEY_Testimonial_Widget',
		),
		'tabs'                     => array(
			'label' => 'Tabs',
			'class' => 'ELEMENTSKEY_Tabs_Widget',
		),
		'accordion'                => array(
			'label' => 'Accordion',
			'class' => 'ELEMENTSKEY_Accordion_Widget',
		),
		'social_icons'             => array(
			'label' => 'Social Icons',
			'class' => 'ELEMENTSKEY_Social_Icons_Widget',
		),
		'soundcloud'               => array(
			'label' => 'SoundCloud',
			'class' => 'ELEMENTSKEY_Sound_Cloud_Widget',
		),
		'shortcode'                => array(
			'label' => 'Shortcode',
			'class' => 'ELEMENTSKEY_Shortcode_Widget',
		),
		'form'                     => array(
			'label' => 'Form',
			'class' => 'ELEMENTSKEY_Form_Widget',
		),
		'login'                    => array(
			'label' => 'Login',
			'class' => 'ELEMENTSKEY_Login_Widget',
		),
		'slides'                   => array(
			'label' => 'Slides',
			'class' => 'ELEMENTSKEY_Slides_Widget',
		),
		'animated_headline'        => array(
			'label' => 'Animated Headline',
			'class' => 'ELEMENTSKEY_Animated_Headline_Widget',
		),
		'hotspot'                  => array(
			'label' => 'Hotspot',
			'class' => 'ELEMENTSKEY_Hotspot_Widget',
		),
		'price_list'               => array(
			'label' => 'Price List',
			'class' => 'ELEMENTSKEY_Price_List_Widget',
		),
		'price_table'              => array(
			'label' => 'Price Table',
			'class' => 'ELEMENTSKEY_Price_Table_Widget',
		),
		'flip_box'                 => array(
			'label' => 'Flip Box',
			'class' => 'ELEMENTSKEY_Flip_Box_Widget',
		),
		'call_to_action'           => array(
			'label' => 'Call to Action',
			'class' => 'ELEMENTSKEY_Call_To_Action_Widget',
		),
		'media_carousel'           => array(
			'label' => 'Media Carousel',
			'class' => 'ELEMENTSKEY_Media_Carousel_Widget',
		),
		'testimonial_carousel'     => array(
			'label' => 'Testimonial Carousel',
			'class' => 'ELEMENTSKEY_Testimonial_Carousel_Widget',
		),
		'reviews'                  => array(
			'label' => 'Reviews',
			'class' => 'ELEMENTSKEY_Reviews_Widget',
		),
		'table_of_content'         => array(
			'label' => 'Table Of Content',
			'class' => 'ELEMENTSKEY_Table_Of_Content_Widget',
		),
		'countdown'                => array(
			'label' => 'Countdown',
			'class' => 'ELEMENTSKEY_Countdown_Widget',
		),
		'blockquote'               => array(
			'label' => 'Blockquote',
			'class' => 'ELEMENTSKEY_Blockquote_Widget',
		),
		'facebook_button'          => array(
			'label' => 'Facebook Button',
			'class' => 'ELEMENTSKEY_Facebook_Button_Widget',
		),
		'facebook_comments'        => array(
			'label' => 'Facebook Comments',
			'class' => 'ELEMENTSKEY_Facebook_Comments_Widget',
		),
		'facebook_embed'           => array(
			'label' => 'Facebook Embed',
			'class' => 'ELEMENTSKEY_Facebook_Embed_Widget',
		),
		'facebook_page'            => array(
			'label' => 'Facebook Page',
			'class' => 'ELEMENTSKEY_Facebook_Page_Widget',
		),
		'template'                 => array(
			'label' => 'Template',
			'class' => 'ELEMENTSKEY_Template_Widget',
		),
		'lottie_widget'            => array(
			'label' => 'Lottie',
			'class' => 'ELEMENTSKEY_Lottie_Widget',
		),
		'code_highlight'           => array(
			'label' => 'Code Highlight',
			'class' => 'ELEMENTSKEY_Code_Highlight_Widget',
		),
		'video_playlist'           => array(
			'label' => 'Video Playlist',
			'class' => 'ELEMENTSKEY_Video_Playlist_Widget',
		),
		'progress_tracker'         => array(
			'label' => 'Progress Tracker',
			'class' => 'ELEMENTSKEY_Progress_Tracker_Widget',
		),
		'menu_widget'              => array(
			'label' => 'Menu',
			'class' => 'ELEMENTSKEY_Menu_Widget',
		),
		'mega_menu'                => array(
			'label' => 'Mega Menu',
			'class' => 'ELEMENTSKEY_Mega_Menu_Widget',
		),
		'taxonomy_filter'          => array(
			'label' => 'Taxonomy Filter',
			'class' => 'ELEMENTSKEY_Taxonomy_Filter_Widget',
		),
		'link_in_bio'              => array(
			'label' => 'Link in Bio',
			'class' => 'ELEMENTSKEY_Link_In_Bio_Widget',
		),
		'site_logo'                => array(
			'label' => 'Site Logo',
			'class' => 'ELEMENTSKEY_Site_Logo_Widget',
		),
		'site_title'               => array(
			'label' => 'Site Title',
			'class' => 'ELEMENTSKEY_Site_Title_Widget',
		),
		'page_title'               => array(
			'label' => 'Page Title',
			'class' => 'ELEMENTSKEY_Page_Title_Widget',
		),
		'wp_menu'                  => array(
			'label' => 'WordPress Menu',
			'class' => 'ELEMENTSKEY_Wp_Menu_Widget',
		),
		'sitemap'                  => array(
			'label' => 'Sitemap',
			'class' => 'ELEMENTSKEY_Sitemap_Widget',
		),
		'post_title'               => array(
			'label' => 'Post Title',
			'class' => 'ELEMENTSKEY_Post_Title_Widget',
		),
		'post_excerpt'             => array(
			'label' => 'Post Excerpt',
			'class' => 'ELEMENTSKEY_Post_Excerpt_Widget',
		),
		'featured_image'           => array(
			'label' => 'Featured Image',
			'class' => 'ELEMENTSKEY_Featured_Image_Widget',
		),
		'post_content'             => array(
			'label' => 'Post Content',
			'class' => 'ELEMENTSKEY_Post_Content_Widget',
		),
		'author_box'               => array(
			'label' => 'Author Box',
			'class' => 'ELEMENTSKEY_Author_Box_Widget',
		),
		'post_comments'            => array(
			'label' => 'Post Comments',
			'class' => 'ELEMENTSKEY_Post_Comments_Widget',
		),
		'post_navigation'          => array(
			'label' => 'Post Navigation',
			'class' => 'ELEMENTSKEY_Post_Navigation_Widget',
		),
		'post_info'                => array(
			'label' => 'Post Info',
			'class' => 'ELEMENTSKEY_Post_Info_Widget',
		),
		'search'                   => array(
			'label' => 'Search',
			'class' => 'ELEMENTSKEY_Search_Widget',
		),
		'breadcrumbs'              => array(
			'label' => 'Breadcrumbs',
			'class' => 'ELEMENTSKEY_Breadcrumbs_Widget',
		),
		'archive_title'            => array(
			'label' => 'Archive Title',
			'class' => 'ELEMENTSKEY_Archive_Title_Widget',
		),
		'archive_posts'            => array(
			'label' => 'Archive Posts',
			'class' => 'ELEMENTSKEY_Archive_Posts_Widget',
		),
	) + elementskey_get_woocommerce_widgets();
}

function elementskey_get_woocommerce_widgets() {
	return array(
		'product_title' => array( 'label' => 'Product Title', 'class' => 'ELEMENTSKEY_Product_Title_Widget' ),
		'product_breadcrumbs' => array( 'label' => 'Product Breadcrumbs', 'class' => 'ELEMENTSKEY_Product_Breadcrumbs_Widget' ),
		'product_price' => array( 'label' => 'Product Price', 'class' => 'ELEMENTSKEY_Product_Price_Widget' ),
		'product_images' => array( 'label' => 'Product Images', 'class' => 'ELEMENTSKEY_Product_Images_Widget' ),
		'product_add_to_cart' => array( 'label' => 'Product Add to Cart', 'class' => 'ELEMENTSKEY_Product_Add_To_Cart_Widget' ),
		'product_rating' => array( 'label' => 'Product Rating', 'class' => 'ELEMENTSKEY_Product_Rating_Widget' ),
		'product_stock' => array( 'label' => 'Product Stock', 'class' => 'ELEMENTSKEY_Product_Stock_Widget' ),
		'product_meta' => array( 'label' => 'Product Meta', 'class' => 'ELEMENTSKEY_Product_Meta_Widget' ),
		'product_short_description' => array( 'label' => 'Product Short Description', 'class' => 'ELEMENTSKEY_Product_Short_Description_Widget' ),
		'product_data_tabs' => array( 'label' => 'Product Data Tabs', 'class' => 'ELEMENTSKEY_Product_Data_Tabs_Widget' ),
		'product_additional_information' => array( 'label' => 'Additional Information', 'class' => 'ELEMENTSKEY_Product_Additional_Information_Widget' ),
		'product_related' => array( 'label' => 'Related Products', 'class' => 'ELEMENTSKEY_Product_Related_Widget' ),
		'product_upsells' => array( 'label' => 'Upsells', 'class' => 'ELEMENTSKEY_Product_Upsells_Widget' ),
		'woo_products' => array( 'label' => 'Products', 'class' => 'ELEMENTSKEY_Products_Widget' ),
		'woo_product_categories' => array( 'label' => 'Product Categories', 'class' => 'ELEMENTSKEY_Product_Categories_Widget' ),
		'archive_products' => array( 'label' => 'Archive Products', 'class' => 'ELEMENTSKEY_Archive_Products_Widget' ),
		'mini_cart' => array( 'label' => 'Mini Cart', 'class' => 'ELEMENTSKEY_Mini_Cart_Widget' ),
		'woo_cart' => array( 'label' => 'WooCommerce Cart', 'class' => 'ELEMENTSKEY_Woo_Cart_Widget' ),
		'woo_checkout' => array( 'label' => 'WooCommerce Checkout', 'class' => 'ELEMENTSKEY_Woo_Checkout_Widget' ),
		'woo_my_account' => array( 'label' => 'WooCommerce My Account', 'class' => 'ELEMENTSKEY_Woo_Account_Widget' ),
		'woo_notices' => array( 'label' => 'WooCommerce Notices', 'class' => 'ELEMENTSKEY_WooCommerce_Notices_Widget' ),
		'woo_purchase_summary' => array( 'label' => 'Purchase Summary', 'class' => 'ELEMENTSKEY_Purchase_Summary_Widget' ),
	);
}

/**
 * Register widgets with Elementor
 *
 * Includes all widget files and registers enabled widgets with Elementor.
 *
 * @since 1.1.0
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager
 */
function elementskey_register_widgets( $widgets_manager ) {

	if ( ! elementskey_check_elementor_loaded() ) {
		return;
	}

	$widget_definitions = elementskey_get_widget_definitions();
	$widget_status      = elementskey_get_widget_status();

	// Include widget files.
	require_once ELEMENTSKEY_PATH . 'widgets/progress-bar.php';
	require_once ELEMENTSKEY_PATH . 'widgets/data-table.php';
	require_once ELEMENTSKEY_PATH . 'widgets/carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/nested-carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/feature-comparison-table.php';
	require_once ELEMENTSKEY_PATH . 'widgets/share-it.php';
	require_once ELEMENTSKEY_PATH . 'widgets/helpers.php';
	require_once ELEMENTSKEY_PATH . 'widgets/loop-grid.php';
	require_once ELEMENTSKEY_PATH . 'widgets/loop-carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/off-canvas.php';
	require_once ELEMENTSKEY_PATH . 'widgets/posts.php';
	require_once ELEMENTSKEY_PATH . 'widgets/portfolio.php';
	require_once ELEMENTSKEY_PATH . 'widgets/video.php';
	require_once ELEMENTSKEY_PATH . 'widgets/button.php';
	require_once ELEMENTSKEY_PATH . 'widgets/payment-buttons.php';
	require_once ELEMENTSKEY_PATH . 'widgets/star-rating.php';
	require_once ELEMENTSKEY_PATH . 'widgets/divider.php';
	require_once ELEMENTSKEY_PATH . 'widgets/google-maps.php';
	require_once ELEMENTSKEY_PATH . 'widgets/icon.php';
	require_once ELEMENTSKEY_PATH . 'widgets/icon-box.php';
	require_once ELEMENTSKEY_PATH . 'widgets/image-box.php';
	require_once ELEMENTSKEY_PATH . 'widgets/basic-gallery.php';
	require_once ELEMENTSKEY_PATH . 'widgets/image-carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/icon-list.php';
	require_once ELEMENTSKEY_PATH . 'widgets/counter.php';
	require_once ELEMENTSKEY_PATH . 'widgets/spacer.php';
	require_once ELEMENTSKEY_PATH . 'widgets/testimonial.php';
	require_once ELEMENTSKEY_PATH . 'widgets/tabs.php';
	require_once ELEMENTSKEY_PATH . 'widgets/accordion.php';
	require_once ELEMENTSKEY_PATH . 'widgets/social-icons.php';
	require_once ELEMENTSKEY_PATH . 'widgets/soundcloud.php';
	require_once ELEMENTSKEY_PATH . 'widgets/shortcode.php';
	require_once ELEMENTSKEY_PATH . 'widgets/form.php';
	require_once ELEMENTSKEY_PATH . 'widgets/login.php';
	require_once ELEMENTSKEY_PATH . 'widgets/slides.php';
	require_once ELEMENTSKEY_PATH . 'widgets/animated-headline.php';
	require_once ELEMENTSKEY_PATH . 'widgets/hotspot.php';
	require_once ELEMENTSKEY_PATH . 'widgets/price-list.php';
	require_once ELEMENTSKEY_PATH . 'widgets/price-table.php';
	require_once ELEMENTSKEY_PATH . 'widgets/flip-box.php';
	require_once ELEMENTSKEY_PATH . 'widgets/call-to-action.php';
	require_once ELEMENTSKEY_PATH . 'widgets/media-carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/testimonial-carousel.php';
	require_once ELEMENTSKEY_PATH . 'widgets/reviews.php';
	require_once ELEMENTSKEY_PATH . 'widgets/table-of-content.php';
	require_once ELEMENTSKEY_PATH . 'widgets/countdown.php';
	require_once ELEMENTSKEY_PATH . 'widgets/blockquote.php';
	require_once ELEMENTSKEY_PATH . 'widgets/facebook-button.php';
	require_once ELEMENTSKEY_PATH . 'widgets/facebook-comments.php';
	require_once ELEMENTSKEY_PATH . 'widgets/facebook-embed.php';
	require_once ELEMENTSKEY_PATH . 'widgets/facebook-page.php';
	require_once ELEMENTSKEY_PATH . 'widgets/template.php';
	require_once ELEMENTSKEY_PATH . 'widgets/lottie-widget.php';
	require_once ELEMENTSKEY_PATH . 'widgets/code-highlight.php';
	require_once ELEMENTSKEY_PATH . 'widgets/video-playlist.php';
	require_once ELEMENTSKEY_PATH . 'widgets/progress-tracker.php';
	require_once ELEMENTSKEY_PATH . 'widgets/menu.php';
	require_once ELEMENTSKEY_PATH . 'widgets/mega-menu.php';
	require_once ELEMENTSKEY_PATH . 'widgets/taxonomy-filter.php';
	require_once ELEMENTSKEY_PATH . 'widgets/link-in-bio.php';
	require_once ELEMENTSKEY_PATH . 'widgets/site-logo.php';
	require_once ELEMENTSKEY_PATH . 'widgets/site-title.php';
	require_once ELEMENTSKEY_PATH . 'widgets/page-title.php';
	require_once ELEMENTSKEY_PATH . 'widgets/wp-menu.php';
	require_once ELEMENTSKEY_PATH . 'widgets/sitemap.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-title.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-excerpt.php';
	require_once ELEMENTSKEY_PATH . 'widgets/featured-image.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-content.php';
	require_once ELEMENTSKEY_PATH . 'widgets/author-box.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-comments.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-navigation.php';
	require_once ELEMENTSKEY_PATH . 'widgets/post-info.php';
	require_once ELEMENTSKEY_PATH . 'widgets/search.php';
	require_once ELEMENTSKEY_PATH . 'widgets/breadcrumbs.php';
	require_once ELEMENTSKEY_PATH . 'widgets/archive-title.php';
	require_once ELEMENTSKEY_PATH . 'widgets/archive-posts.php';
	if ( class_exists( 'WooCommerce' ) ) {
		require_once ELEMENTSKEY_PATH . 'widgets/woocommerce.php';
		require_once ELEMENTSKEY_PATH . 'widgets/woocommerce-product-basics.php';
		require_once ELEMENTSKEY_PATH . 'widgets/woocommerce-product-details.php';
		require_once ELEMENTSKEY_PATH . 'widgets/woocommerce-catalog.php';
		require_once ELEMENTSKEY_PATH . 'widgets/woocommerce-purchase.php';
	}

	foreach ( $widget_definitions as $slug => $widget ) {
		if ( empty( $widget_status[ $slug ] ) ) {
			continue;
		}

		$widget_class = '\\' . $widget['class'];
		if ( class_exists( $widget_class ) ) {
			$widgets_manager->register( new $widget_class() );
		}
	}
}
add_action( 'elementor/widgets/register', 'elementskey_register_widgets' );

/**
 * Sanitize widget status input
 *
 * Ensures only valid widget slugs with boolean values are saved.
 *
 * @since 1.1.0
 * @param array $input Raw widget status input
 * @return array Sanitized widget status
 */
function elementskey_sanitize_widget_status( $input ) {
	$defaults = elementskey_get_default_widget_status();
	$output   = array();

	foreach ( $defaults as $key => $value ) {
		$output[ $key ] = ( is_array( $input ) && ! empty( $input[ $key ] ) ) ? 1 : 0;
	}

	return $output;
}

/**
 * Get widget descriptions
 *
 * Returns array of widget slugs mapped to their human-readable descriptions.
 *
 * @since 1.1.0
 * @return array Widget descriptions for admin UI
 */
function elementskey_get_widget_descriptions() {
	return array(
		'progress_bar'             => 'Animated, customizable progress bars with label and percentage display.',
		'data_table'               => 'Label-value rows with a titled card, alternating backgrounds and custom colors.',
		'feature_comparison_table' => 'Two-column feature vs checkmark comparison table with styled header.',
		'carousel'                 => 'Swiper-powered responsive carousel with slides, arrows and dots.',
		'nested_carousel'          => 'Responsive carousel with an editable Elementor container in each slide.',
		'share_it'                 => 'Share buttons for the current page with network toggles and copy-link support.',
		'loop_grid'                => 'Responsive post grid with full query controls (post type, categories, tags, order).',
		'loop_carousel'            => 'Swiper-powered carousel that pulls posts dynamically from any post type.',
		'off_canvas'               => 'Slide-in panel with toggle button, overlay, close controls and template support.',
		'posts'                    => 'Classic posts listing with thumbnail, meta, excerpt and pagination.',
		'portfolio'                => 'Filterable portfolio grid with category filter buttons.',
		'video'                    => 'Embed YouTube, Vimeo or self-hosted videos with responsive player.',
		'button'                   => 'Stylable button/CTA with icon, link options and full hover states.',
		'stripe_payment'           => 'One-time Stripe Checkout button with test mode and server-side credentials.',
		'paypal_payment'           => 'One-time PayPal checkout button with sandbox mode and return capture.',
		'star_rating'              => 'Display ratings with adjustable value, size and colors.',
		'divider'                  => 'Decorative divider with style, width, alignment and color controls.',
		'google_maps'              => 'Embed Google Maps by address with zoom, height and width controls.',
		'icon'                     => 'Single icon with link, alignment, size, color and background controls.',
		'icon_box'                 => 'Icon with title, description and link in top or left layouts.',
		'image_box'                => 'Image with title, description, link and full image style controls.',
		'basic_gallery'            => 'Responsive image gallery grid with captions, links and column controls.',
		'image_carousel'           => 'Swiper-powered image carousel with captions, links, arrows and dots.',
		'icon_list'                => 'Bullet list with custom icons, links, alignment and styling.',
		'counter'                  => 'Animated number counter with prefix, suffix, duration and title.',
		'spacer'                   => 'Responsive vertical spacing helper with px or vh heights.',
		'testimonial'              => 'Quote card with author, role, avatar, rating and full style controls.',
		'tabs'                     => 'Tabbed content with titles, WYSIWYG panes and top or left layouts.',
		'accordion'                => 'Collapsible content items with WYSIWYG panes and full styling.',
		'social_icons'             => 'Social network icons with links, colors, sizes and hover states.',
		'soundcloud'               => 'Embed SoundCloud tracks with visual player and autoplay options.',
		'shortcode'                => 'Render any WordPress shortcode inside Elementor.',
		'form'                     => 'Custom contact form with configurable fields and submit button.',
		'login'                    => 'Login form for logged-out users with logout option for logged-in users.',
		'slides'                   => 'Full-width Swiper slides with background image, content and buttons.',
		'animated_headline'        => 'Headline with rotating words, animation speed and styling.',
		'hotspot'                  => 'Image with positioned tooltip hotspots and descriptions.',
		'price_list'               => 'List of priced items with badges, descriptions and featured state.',
		'price_table'              => 'Pricing table with features, price, period and CTA button.',
		'flip_box'                 => '3D flip card with front/back content, icon and button.',
		'call_to_action'           => 'Banner CTA with background image, overlay, text and buttons.',
		'media_carousel'           => 'Swiper carousel for images with captions, dots and arrows.',
		'testimonial_carousel'     => 'Swiper carousel of testimonials with avatars and ratings.',
		'reviews'                  => 'Responsive review cards grid with stars, avatars and ratings.',
		'table_of_content'         => 'Auto-generated table of contents from page headings.',
		'countdown'                => 'Animated countdown timer to a target date and time.',
		'blockquote'               => 'Styled quote block with author name and role.',
		'facebook_button'          => 'Facebook Like/Recommend button with layouts and SDK.',
		'facebook_comments'        => 'Facebook comments plugin embedded with SDK.',
		'facebook_embed'           => 'Embed a single Facebook post or video.',
		'facebook_page'            => 'Embed a Facebook page plugin box.',
		'template'                 => 'Embed any Elementor template inside another page.',
		'lottie_widget'            => 'Render Lottie JSON animations with loop, speed and size controls.',
		'code_highlight'           => 'Code block with language, copy button and styling.',
		'video_playlist'           => 'Video player with a clickable playlist of YouTube/Vimeo items.',
		'progress_tracker'         => 'Animated linear progress bar with label and percentage.',
		'menu_widget'              => 'Display a WordPress navigation menu horizontally or vertically.',
		'mega_menu'                => 'Mega menu with Elementor template dropdowns assigned per menu item.',
		'taxonomy_filter'          => 'Term filter buttons or dropdown for any taxonomy.',
		'link_in_bio'              => 'Centered avatar, bio and vertical link buttons layout.',
		'site_logo'                => 'Show the site custom logo with fallback to site name.',
		'site_title'               => 'Show the site title linked to the homepage.',
		'page_title'               => 'Display the current page title.',
		'wp_menu'                  => 'WordPress menu by menu or theme location with styling.',
		'sitemap'                  => 'List published posts of selected post types grouped by type.',
		'post_title'               => 'Display the current post title with link option.',
		'post_excerpt'             => 'Display the current post excerpt.',
		'featured_image'           => 'Display the current post featured image with link option.',
		'post_content'             => 'Render the full content of the current post.',
		'author_box'               => 'Author card with avatar, name, bio and website.',
		'post_comments'            => 'WordPress comments list and comment form.',
		'post_navigation'          => 'Previous/next post navigation links.',
		'post_info'                => 'Post meta row: author, date, categories, tags and comments.',
		'search'                   => 'Search form with styled input and button.',
		'breadcrumbs'              => 'Breadcrumb trail with separators for pages and archives.',
		'archive_title'            => 'Display the current archive title.',
		'archive_posts'            => 'Grid listing of posts with pagination for archive contexts.',
		'product_title'            => 'Display the current WooCommerce product title.',
		'product_breadcrumbs'      => 'Display the WooCommerce product breadcrumb trail.',
		'product_price'            => 'Display the WooCommerce product price and sale pricing.',
		'product_images'           => 'Display the WooCommerce featured image and gallery.',
		'product_add_to_cart'      => 'Render the native WooCommerce purchase form for the current product.',
		'product_rating'           => 'Display the WooCommerce product star rating and review count.',
		'product_stock'            => 'Display the WooCommerce product stock availability.',
		'product_meta'             => 'Display the WooCommerce product SKU, categories and tags.',
		'product_short_description' => 'Display the WooCommerce product short description.',
		'product_data_tabs'        => 'Render the WooCommerce product data tabs.',
		'product_additional_information' => 'Display the WooCommerce product additional information table.',
		'product_related'          => 'Display related WooCommerce products.',
		'product_upsells'          => 'Display upsell WooCommerce products.',
		'woo_products'             => 'Display a grid of WooCommerce products.',
		'woo_product_categories'   => 'Display a grid of WooCommerce product categories.',
		'archive_products'         => 'Render the WooCommerce catalog query, sorting, and pagination.',
		'mini_cart'                => 'Display the WooCommerce cart contents in a compact dropdown.',
		'woo_cart'                 => 'Render the native cart on the assigned WooCommerce Cart page.',
		'woo_checkout'             => 'Render the native checkout on the assigned WooCommerce Checkout page.',
		'woo_my_account'           => 'Render login and customer endpoints on the assigned WooCommerce My Account page.',
		'woo_notices'              => 'Display WooCommerce notices and messages.',
		'woo_purchase_summary'     => 'Display the WooCommerce checkout purchase summary.',
	);
}

/**
 * Auto-load modules.
 */
/**
 * Load plugin modules
 *
 * Initializes Theme Builder and Widget Conditions modules on init.
 *
 * @since 1.1.0
 */
function elementskey_load_modules() {
	if ( ! elementskey_check_elementor_loaded() ) {
		return;
	}

	require_once ELEMENTSKEY_PATH . 'modules/builder/Module.php';
	\ElementsKey\Modules\HeaderFooter\Module::instance();

	require_once ELEMENTSKEY_PATH . 'Framework/WidgetConditions.php';
	\ElementsKey\Framework\WidgetConditions::instance();
}
add_action( 'init', 'elementskey_load_modules', 15 );

/**
 * Allowed HTML tags and attributes for rendered Elementor templates and menus.
 *
 * @return array
 */
/**
 * Render an Elementor template to HTML that is ready for wp_kses().
 *
 * Elementor's own stylesheet for the template is enqueued, or printed by Elementor before the
 * markup in AJAX and editor requests, where nothing enqueued reaches the page.
 *
 * @param int  $template_id Template ID.
 * @param bool $for_display Whether to guard against a template rendering itself.
 * @return string Template HTML without style and script elements.
 */
function elementskey_get_template_html( $template_id, $for_display = true ) {
	static $depth = 0;
	static $css_files = array();
	static $collect = null;

	$plugin = \Elementor\Plugin::$instance;

	if ( 0 === $depth ) {
		$collect = static function ( $css_file ) use ( &$css_files ) {
			$css_files[] = $css_file;
			return $css_file;
		};
		add_filter( 'elementor/frontend/builder_content/before_enqueue_css_file', $collect, 99 );
		add_filter( 'elementor/frontend/builder_content/before_print_css', '__return_false', 99 );
	}

	++$depth;
	try {
		$html = $for_display
			? $plugin->frontend->get_builder_content_for_display( $template_id )
			: $plugin->frontend->get_builder_content( $template_id );
	} finally {
		--$depth;
		if ( 0 === $depth ) {
			remove_filter( 'elementor/frontend/builder_content/before_enqueue_css_file', $collect, 99 );
			remove_filter( 'elementor/frontend/builder_content/before_print_css', '__return_false', 99 );
			$files     = $css_files;
			$css_files = array();
		}
	}

	if ( 0 === $depth && ( wp_doing_ajax() || $plugin->editor->is_edit_mode() ) ) {
		foreach ( $files as $css_file ) {
			$css_file->print_css();
		}
	}

	return elementskey_strip_embeds( (string) $html );
}

/**
 * Remove style and script elements together with their contents.
 *
 * wp_kses() drops only the tags, which would leave the CSS or JavaScript visible as text.
 *
 * @param string $html HTML.
 * @return string
 */
function elementskey_strip_embeds( $html ) {
	return preg_replace( '#<(style|script)\b[^>]*>.*?</\1\s*>#is', '', $html ) ?? '';
}

/**
 * Get allowed HTML tags and attributes for sanitization
 *
 * Extends WordPress's default allowed HTML with additional tags and attributes
 * needed for Elementor templates and widgets.
 *
 * @since 1.1.0
 * @return array Allowed HTML tags and attributes
 */
function elementskey_get_allowed_html() {
	static $allowed = null;

	if ( null !== $allowed ) {
		return $allowed;
	}

	$allowed = wp_kses_allowed_html( 'post' );

	$extra_tags = array(
		'svg'            => array(
			'xmlns'               => true,
			'viewbox'             => true,
			'viewBox'             => true,
			'width'               => true,
			'height'              => true,
			'fill'                => true,
			'stroke'              => true,
			'stroke-width'        => true,
			'stroke-linecap'      => true,
			'stroke-linejoin'     => true,
			'focusable'           => true,
			'preserveaspectratio' => true,
		),
		'path'           => array(
			'd'               => true,
			'fill'            => true,
			'fill-opacity'    => true,
			'fill-rule'       => true,
			'clip-rule'       => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'transform'       => true,
		),
		'circle'         => array(
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'rect'           => array(
			'x'            => true,
			'y'            => true,
			'width'        => true,
			'height'       => true,
			'rx'           => true,
			'ry'           => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'polygon'        => array(
			'points'       => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'polyline'       => array(
			'points'       => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'line'           => array(
			'x1'           => true,
			'y1'           => true,
			'x2'           => true,
			'y2'           => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
		),
		'g'              => array(
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
			'clip-path'    => true,
		),
		'defs'           => array(),
		'clippath'       => array( 'id' => true ),
		'lineargradient' => array(
			'id'            => true,
			'x1'            => true,
			'y1'            => true,
			'x2'            => true,
			'y2'            => true,
			'gradientunits' => true,
		),
		'radialgradient' => array(
			'id'            => true,
			'cx'            => true,
			'cy'            => true,
			'r'             => true,
			'fx'            => true,
			'fy'            => true,
			'gradientunits' => true,
		),
		'stop'           => array(
			'offset'       => true,
			'stop-color'   => true,
			'stop-opacity' => true,
		),
		'use'            => array(
			'href'       => true,
			'xlink:href' => true,
			'x'          => true,
			'y'          => true,
			'width'      => true,
			'height'     => true,
		),
		'iframe'         => array(
			'src'             => true,
			'width'           => true,
			'height'          => true,
			'frameborder'     => true,
			'allow'           => true,
			'allowfullscreen' => true,
			'loading'         => true,
			'referrerpolicy'  => true,
			'name'            => true,
			'sandbox'         => true,
		),
		'video'          => array(
			'src'         => true,
			'poster'      => true,
			'preload'     => true,
			'autoplay'    => true,
			'loop'        => true,
			'muted'       => true,
			'controls'    => true,
			'playsinline' => true,
			'width'       => true,
			'height'      => true,
		),
		'audio'          => array(
			'src'      => true,
			'preload'  => true,
			'autoplay' => true,
			'loop'     => true,
			'muted'    => true,
			'controls' => true,
		),
		'source'         => array(
			'src'    => true,
			'srcset' => true,
			'type'   => true,
			'media'  => true,
			'sizes'  => true,
		),
		'picture'        => array(),
		'img'            => array(
			'src'           => true,
			'srcset'        => true,
			'sizes'         => true,
			'alt'           => true,
			'width'         => true,
			'height'        => true,
			'loading'       => true,
			'decoding'      => true,
			'fetchpriority' => true,
		),
		'form'           => array(
			'action'       => true,
			'method'       => true,
			'name'         => true,
			'enctype'      => true,
			'novalidate'   => true,
			'target'       => true,
			'autocomplete' => true,
		),
		'input'          => array(
			'type'         => true,
			'name'         => true,
			'value'        => true,
			'placeholder'  => true,
			'spellcheck'   => true,
			'inputmode'    => true,
			'required'     => true,
			'checked'      => true,
			'disabled'     => true,
			'readonly'     => true,
			'min'          => true,
			'max'          => true,
			'step'         => true,
			'pattern'      => true,
			'autocomplete' => true,
			'multiple'     => true,
			'accept'       => true,
			'size'         => true,
			'maxlength'    => true,
			'minlength'    => true,
		),
		'textarea'       => array(
			'name'        => true,
			'rows'        => true,
			'cols'        => true,
			'placeholder' => true,
			'required'    => true,
			'disabled'    => true,
			'readonly'    => true,
			'maxlength'   => true,
			'minlength'   => true,
		),
		'select'         => array(
			'name'     => true,
			'required' => true,
			'disabled' => true,
			'multiple' => true,
			'size'     => true,
		),
		'template'       => array(),
		'option'         => array(
			'value'    => true,
			'selected' => true,
			'disabled' => true,
			'label'    => true,
		),
		'optgroup'       => array(
			'label'    => true,
			'disabled' => true,
		),
		'button'         => array(
			'type'     => true,
			'name'     => true,
			'value'    => true,
			'disabled' => true,
			'form'     => true,
		),
		'label'          => array( 'for' => true ),
		'fieldset'       => array(
			'disabled' => true,
			'name'     => true,
		),
		'legend'         => array(),
		'details'        => array( 'open' => true ),
		'summary'        => array(),
		'time'           => array( 'datetime' => true ),
		'progress'       => array(
			'value' => true,
			'max'   => true,
		),
		'meter'          => array(
			'value'   => true,
			'min'     => true,
			'max'     => true,
			'low'     => true,
			'high'    => true,
			'optimum' => true,
		),
	);

	foreach ( $extra_tags as $tag => $attrs ) {
		if ( isset( $allowed[ $tag ] ) && is_array( $allowed[ $tag ] ) ) {
			$allowed[ $tag ] = array_merge( $allowed[ $tag ], $attrs );
		} else {
			$allowed[ $tag ] = $attrs;
		}
	}

	$global_attrs = array(
		'id'       => true,
		'class'    => true,
		'style'    => true,
		'title'    => true,
		'role'     => true,
		'tabindex' => true,
		'dir'      => true,
		'lang'     => true,
		'hidden'   => true,
		'inert'    => true,
		'data-*'   => true,
		'aria-atomic'       => true,
		'aria-autocomplete' => true,
		'aria-controls'     => true,
		'aria-current'      => true,
		'aria-describedby'  => true,
		'aria-expanded'     => true,
		'aria-hidden'       => true,
		'aria-label'        => true,
		'aria-live'         => true,
		'aria-orientation'  => true,
		'aria-valuemax'     => true,
		'aria-valuemin'     => true,
		'aria-valuenow'     => true,
		'aria-valuetext'    => true,
		'itemprop'          => true,
		'itemscope'         => true,
		'itemtype'          => true,
		'aria-pressed'      => true,
		'aria-relevant'     => true,
		'aria-selected'     => true,
	);

	foreach ( $allowed as $tag => $attrs ) {
		if ( is_array( $attrs ) ) {
			$allowed[ $tag ] = array_merge( $attrs, $global_attrs );
		}
	}

	return $allowed;
}

add_action( 'admin_post_nopriv_elementskey_form_submit', array( 'ElementsKey\Framework\Forms\SubmissionHandler', 'submit' ) );
add_action( 'admin_post_elementskey_form_submit', array( 'ElementsKey\Framework\Forms\SubmissionHandler', 'submit' ) );
add_action( 'init', array( 'ElementsKey\Framework\Forms\Submissions', 'register_post_type' ) );
add_action( 'admin_post_elementskey_export_submissions', array( 'ElementsKey\Framework\Forms\Submissions', 'export' ) );

/**
 * Handle Loop Grid "Load on Demand" / "Infinite Scroll" via admin-ajax.php.
 *
 * Registered outside the widget loader because admin-ajax requests never fire
 * elementor/widgets/register.
 */
/**
 * Handle Loop Grid infinite scroll / load more
 *
 * Processes AJAX requests for loading more posts in Loop Grid widget.
 *
 * @since 1.1.0
 */
function elementskey_handle_loop_load() {
	check_ajax_referer( 'elementskey_loop_load', 'nonce' );

	require_once ELEMENTSKEY_PATH . 'widgets/helpers.php';

	$page = isset( $_POST['page'] ) ? min( 1000000, max( 1, absint( wp_unslash( $_POST['page'] ) ) ) ) : 1;

	$settings = array();
	if ( isset( $_POST['settings'] ) && is_string( $_POST['settings'] ) ) {
		$raw_settings = sanitize_text_field( wp_unslash( $_POST['settings'] ) );
		$decoded      = json_decode( $raw_settings, true );
		if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
			$settings = $decoded;
		}
	}

	if ( ! empty( $settings['exclude_ids'] ) ) {
		$settings['exclude_ids'] = array_map( 'trim', explode( ',', (string) $settings['exclude_ids'] ) );
	}

	$query_args = elementskey_widget_query_args( $settings );

	if ( ! empty( $query_args['posts_per_page'] ) ) {
		$query_args['posts_per_page'] = min( absint( $query_args['posts_per_page'] ), 100 );
	}

	$base_offset = (int) ( $query_args['offset'] ?? 0 );
	$item_offset = ( $page - 1 ) * $query_args['posts_per_page'];
	if ( $base_offset ) {
		$query_args['offset'] = $base_offset + $item_offset;
	} else {
		$query_args['paged'] = $page;
	}

	$query    = new \WP_Query( $query_args );
	$has_more = $item_offset + $query_args['posts_per_page'] < $query->found_posts - $base_offset;

	if ( $page > 1 && ! $query->have_posts() ) {
		wp_send_json_success(
			array(
				'html'     => '',
				'has_more' => false,
			)
		);
	}

	ob_start();
	elementskey_render_loop_items( $query, $settings, $item_offset, ! $has_more );
	$html = ob_get_clean();

	wp_send_json_success(
		array(
			'html'     => $html,
			'has_more' => $has_more,
		)
	);
}
add_action( 'wp_ajax_elementskey_loop_load', 'elementskey_handle_loop_load' );
add_action( 'wp_ajax_nopriv_elementskey_loop_load', 'elementskey_handle_loop_load' );

/**
 * Create a new loop template from the Loop Grid / Loop Carousel widget (editor only).
 *
 * Follows Elementor Pro's flow: the template is always created with the
 * dedicated "loop-item" type, so it appears in the loop template dropdowns
 * and the library under its own type — never as header/footer/page.
 * Elementor core falls back to the "page" document when Pro is inactive,
 * so the template stays editable either way.
 */
/**
 * Create a new loop template from the Loop Grid / Loop Carousel widget
 *
 * Creates a new Elementor library template with 'loop-item' type.
 *
 * @since 1.1.0
 */
function elementskey_create_loop_template() {
	check_ajax_referer( 'elementskey_editor', 'nonce' );

	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to create templates.', 'kph-widgets-for-elementor' ) ), 403 );
	}

	$type = 'loop-item';

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
			/* translators: %s: Date and time. */
			'post_title'  => sprintf( __( 'Loop Template %s', 'kph-widgets-for-elementor' ), gmdate( 'Y-m-d H:i' ) ),
		)
	);

	if ( is_wp_error( $post_id ) ) {
		wp_send_json_error( array( 'message' => $post_id->get_error_message() ), 500 );
	}

	$container_id = substr( md5( 'elementskey-loop-' . $post_id . '-1' ), 0, 7 );

	update_post_meta( $post_id, '_elementor_template_type', $type );
	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_version', \Elementor\Plugin::$instance->version );
	update_post_meta(
		$post_id,
		'_elementor_data',
		wp_json_encode(
			array(
				array(
					'id'       => $container_id,
					'elType'   => 'container',
					'settings' => array(),
					'elements' => array(),
					'isInner'  => false,
				),
			)
		)
	);

	wp_send_json_success(
		array(
			'id'       => $post_id,
			'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=elementor' ),
		)
	);
}
add_action( 'wp_ajax_elementskey_create_loop_template', 'elementskey_create_loop_template' );

/**
 * Register admin menu page
 *
 * Adds KPH Widgets settings page to WordPress admin menu.
 *
 * @since 1.1.0
 */
function elementskey_admin_menu() {
	add_menu_page(
		__( 'KPH Settings', 'kph-widgets-for-elementor' ),
		__( 'KPH Widgets', 'kph-widgets-for-elementor' ),
		'manage_options',
		'elementskey-settings',
		'elementskey_render_admin_page',
		'dashicons-screenoptions',
		60
	);
	\ElementsKey\Framework\Forms\Submissions::register_menu();
}

add_action( 'admin_menu', 'elementskey_admin_menu' );

function elementskey_sanitize_module_status( $input ) {
	return array( 'header_footer' => ( is_array( $input ) && ! empty( $input['header_footer'] ) ) ? 1 : 0 );
}

function elementskey_admin_init() {
	register_setting(
		'elementskey_options_group',
		'elementskey_widget_status',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'elementskey_sanitize_widget_status',
			'default'           => array(),
		)
	);
	register_setting(
		'elementskey_options_group',
		'elementskey_module_status',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'elementskey_sanitize_module_status',
			'default'           => array( 'header_footer' => 1 ),
		)
	);
}
add_action( 'admin_init', 'elementskey_admin_init' );

/**
 * Enqueue admin assets for settings page
 *
 * Enqueues styles and scripts for the KPH Widgets admin page.
 *
 * @since 1.1.0
 * @param string $hook Current admin page hook
 */
function elementskey_enqueue_admin_assets( $hook ) {
	if ( ! preg_match( '/_page_elementskey-(settings|submissions)$/', $hook ) ) {
		return;
	}

	wp_dequeue_style( 'elementor-one-admin-fonts' );
	wp_dequeue_style( 'elementor-admin-top-bar-fonts' );

	wp_enqueue_style(
		'elementskey-admin-style',
		ELEMENTSKEY_URL . 'assets/css/admin.css',
		array(),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/css/admin.css' )
	);

	$toggle_script = <<<'JS'
( function () {
    var switches = document.querySelectorAll( '.elementskey-admin-wrap .elementskey-switch input' );
    switches.forEach( function ( input ) {
        input.addEventListener( 'change', function () {
            var card = input.closest( '.elementskey-admin-widget-card' );
            if ( ! card ) {
                return;
            }
            var state = card.querySelector( '.elementskey-admin-widget-state' );
            if ( ! state ) {
                return;
            }
            var on = input.checked;
            state.textContent = on ? 'Active' : 'Inactive';
            state.classList.toggle( 'is-on', on );
            state.classList.toggle( 'is-off', ! on );
        } );
    } );

    var filterButtons = document.querySelectorAll( '.elementskey-admin-widget-filters [data-elementskey-filter]' );
    var filterCards = document.querySelectorAll( '.elementskey-admin-panel-widgets .elementskey-admin-widget-card' );

    filterButtons.forEach( function ( button ) {
        button.addEventListener( 'click', function () {
            var category = button.getAttribute( 'data-elementskey-filter' );

            filterButtons.forEach( function ( item ) {
                var isActive = item === button;
                item.classList.toggle( 'is-active', isActive );
                item.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
            } );

            filterCards.forEach( function ( card ) {
                var matches = 'all' === category || card.getAttribute( 'data-category' ) === category;
                card.classList.toggle( 'is-hidden', ! matches );
            } );
        } );
    } );

    var roleButtons = document.querySelectorAll( '[data-elementskey-role-select]' );
    roleButtons.forEach( function ( button ) {
        button.addEventListener( 'click', function () {
            var form = button.closest( 'form' );
            if ( ! form ) {
                return;
            }
            var checked = 'all' === button.getAttribute( 'data-elementskey-role-select' );
            form.querySelectorAll( '.elementskey-role-policy-grid input[type="checkbox"]' ).forEach( function ( input ) {
                input.checked = checked;
            } );
        } );
    } );
} )();
JS;

	wp_register_script(
		'elementskey-admin-script',
		false,
		array(),
		ELEMENTSKEY_VERSION,
		true
	);

	wp_add_inline_script( 'elementskey-admin-script', $toggle_script );

	wp_enqueue_script( 'elementskey-admin-script' );
}
add_action( 'admin_enqueue_scripts', 'elementskey_enqueue_admin_assets', 100 );

/**
 * Render admin settings page
 *
 * Outputs the KPH Widgets admin page HTML with widget manager and settings.
 *
 * @since 1.1.0
 */
function elementskey_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$features = array(
		__( 'Enable or disable each widget from one place.', 'kph-widgets-for-elementor' ),
		__( 'Modern Elementor-native widgets with full style controls.', 'kph-widgets-for-elementor' ),
		__( 'Responsive and lightweight - zero bloat.', 'kph-widgets-for-elementor' ),
		__( 'Works seamlessly with any Elementor theme.', 'kph-widgets-for-elementor' ),
		__( 'Individual padding, margin, font and color controls per widget.', 'kph-widgets-for-elementor' ),
	);

	$tips = array(
		__( 'Toggle widgets on or off and click Save Settings.', 'kph-widgets-for-elementor' ),
		__( 'Then open the Elementor editor and refresh the panel.', 'kph-widgets-for-elementor' ),
		__( 'Only enabled widgets will appear under KPH Widgets.', 'kph-widgets-for-elementor' ),
	);

	$widgets             = elementskey_get_widget_definitions();
	$descriptions        = elementskey_get_widget_descriptions();
	$widget_status       = elementskey_get_widget_status();
	$woocommerce_widgets = elementskey_get_woocommerce_widgets();
	$woocommerce_active  = class_exists( 'WooCommerce' );
	$widget_categories   = elementskey_get_widget_categories();
	$enabled_count       = array_sum( $widget_status );
	$total_widgets       = count( $widgets );
	$inactive_count      = max( 0, $total_widgets - $enabled_count );

	$category_map = array();
	foreach ( $widget_categories as $category_slug => $category ) {
		foreach ( $category['widgets'] as $category_widget ) {
			$category_map[ $category_widget ] = $category_slug;
		}
	}

	?>
	<div class="wrap elementskey-admin-wrap">
		<h1 class="elementskey-admin-page-heading-catch"><?php esc_html_e( 'KPH Settings', 'kph-widgets-for-elementor' ); ?></h1>
		<div class="elementskey-admin-shell">
			<div class="elementskey-admin-hero">
				<div class="elementskey-admin-hero-left">
					<div class="elementskey-admin-hero-icon dashicons dashicons-screenoptions" aria-hidden="true"></div>
					<div>
						<div class="elementskey-admin-hero-title"><?php esc_html_e( 'KPH Widgets', 'kph-widgets-for-elementor' ); ?></div>
						<p><?php esc_html_e( 'Manage and configure your custom Elementor widgets', 'kph-widgets-for-elementor' ); ?></p>
					</div>
				</div>
				<span class="elementskey-admin-version">v<?php echo esc_html( ELEMENTSKEY_VERSION ); ?></span>
			</div>

			<?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- settings-updated is a redirect marker set by the Settings API.
			$settings_updated = isset( $_GET['settings-updated'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['settings-updated'] ) );
			if ( $settings_updated ) :
				?>
				<div class="notice notice-success is-dismissible elementskey-admin-notice">
					<p><?php esc_html_e( 'Settings saved successfully.', 'kph-widgets-for-elementor' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="elementskey-admin-stats-grid">
				<div class="elementskey-admin-stat-card">
					<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-blue dashicons dashicons-grid-view"></div>
					<div>
						<strong><?php echo esc_html( $total_widgets ); ?></strong>
						<span><?php esc_html_e( 'Total Widgets', 'kph-widgets-for-elementor' ); ?></span>
					</div>
				</div>

				<div class="elementskey-admin-stat-card">
					<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-green dashicons dashicons-yes-alt"></div>
					<div>
						<strong><?php echo esc_html( $enabled_count ); ?></strong>
						<span><?php esc_html_e( 'Active', 'kph-widgets-for-elementor' ); ?></span>
					</div>
				</div>

				<div class="elementskey-admin-stat-card">
					<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-orange dashicons dashicons-dismiss"></div>
					<div>
						<strong><?php echo esc_html( $inactive_count ); ?></strong>
						<span><?php esc_html_e( 'Inactive', 'kph-widgets-for-elementor' ); ?></span>
					</div>
				</div>
			</div>

			<div class="elementskey-admin-content-grid">
				<div class="elementskey-admin-main-column">
				<form method="post" action="options.php" class="elementskey-admin-main-form">
					<?php settings_fields( 'elementskey_options_group' ); ?>

					<input type="hidden" name="elementskey_widget_status" value="" />
					<input type="hidden" name="elementskey_module_status" value="" />

					<?php
					$module_status = wp_parse_args( get_option( 'elementskey_module_status', array() ), \ElementsKey\Modules\HeaderFooter\Module::get_default_module_status() );
					$hf_enabled    = ! empty( $module_status['header_footer'] );
					?>
					<div class="elementskey-admin-panel elementskey-admin-panel-modules">
						<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Modules', 'kph-widgets-for-elementor' ); ?></h2>
						<div class="elementskey-admin-widget-list">
							<div class="elementskey-admin-widget-card">
								<div class="elementskey-admin-widget-card-head">
									<div class="elementskey-admin-widget-icon dashicons dashicons-editor-kitchensink" aria-hidden="true"></div>
									<div class="elementskey-admin-widget-details">
										<h3><?php esc_html_e( 'Builder', 'kph-widgets-for-elementor' ); ?></h3>
										<p><?php esc_html_e( 'Create and manage custom templates with Elementor.', 'kph-widgets-for-elementor' ); ?></p>
									</div>
								</div>
								<div class="elementskey-admin-widget-toggle-wrap">
									<span class="elementskey-admin-widget-state<?php echo $hf_enabled ? ' is-on' : ' is-off'; ?>"><?php echo $hf_enabled ? esc_html__( 'Active', 'kph-widgets-for-elementor' ) : esc_html__( 'Inactive', 'kph-widgets-for-elementor' ); ?></span>
									<label class="elementskey-switch" for="elementskey_module_status_header_footer">
										<input
											type="checkbox"
											id="elementskey_module_status_header_footer"
											name="elementskey_module_status[header_footer]"
											value="1"
											<?php checked( $hf_enabled ); ?>
										/>
										<span class="elementskey-slider"></span>
									</label>
								</div>
							</div>
						</div>
					</div>

					<div class="elementskey-admin-panel elementskey-admin-panel-widgets">
						<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Widget Manager', 'kph-widgets-for-elementor' ); ?></h2>

						<div class="elementskey-admin-widget-filters" role="group" aria-label="<?php esc_attr_e( 'Filter widgets by category', 'kph-widgets-for-elementor' ); ?>">
							<button type="button" class="elementskey-admin-widget-filter is-active" data-elementskey-filter="all" aria-pressed="true">
								<?php esc_html_e( 'All', 'kph-widgets-for-elementor' ); ?>
								<span><?php echo esc_html( $total_widgets ); ?></span>
							</button>
							<?php foreach ( $widget_categories as $category_slug => $category ) : ?>
								<button type="button" class="elementskey-admin-widget-filter" data-elementskey-filter="<?php echo esc_attr( $category_slug ); ?>" aria-pressed="false">
									<?php echo esc_html( $category['label'] ); ?>
									<span><?php echo esc_html( count( $category['widgets'] ) ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>

						<div class="elementskey-admin-widget-list elementskey-admin-widget-list--grid-2">
							<?php foreach ( $widgets as $slug => $widget ) : ?>
								<?php
								$is_active   = ! empty( $widget_status[ $slug ] );
								$description = isset( $descriptions[ $slug ] ) ? $descriptions[ $slug ] : '';
								?>
								<div class="elementskey-admin-widget-card" data-category="<?php echo esc_attr( isset( $category_map[ $slug ] ) ? $category_map[ $slug ] : 'basic' ); ?>">
									<div class="elementskey-admin-widget-card-head">
										<div class="elementskey-admin-widget-icon dashicons dashicons-grid-view" aria-hidden="true"></div>
										<div class="elementskey-admin-widget-details">
											<h3><?php echo esc_html( $widget['label'] ); ?></h3>
											<?php if ( isset( $woocommerce_widgets[ $slug ] ) && ! $woocommerce_active ) : ?>
												<span class="elementskey-admin-widget-badge"><?php esc_html_e( 'Requires WooCommerce', 'kph-widgets-for-elementor' ); ?></span>
											<?php endif; ?>
											<p><?php echo esc_html( $description ); ?></p>
										</div>
									</div>

									<div class="elementskey-admin-widget-toggle-wrap">
										<span class="elementskey-admin-widget-state<?php echo $is_active ? ' is-on' : ' is-off'; ?>"><?php echo $is_active ? esc_html__( 'Active', 'kph-widgets-for-elementor' ) : esc_html__( 'Inactive', 'kph-widgets-for-elementor' ); ?></span>
										<label class="elementskey-switch" for="elementskey_widget_status_<?php echo esc_attr( $slug ); ?>">
											<input
												type="checkbox"
												id="elementskey_widget_status_<?php echo esc_attr( $slug ); ?>"
												name="elementskey_widget_status[<?php echo esc_attr( $slug ); ?>]"
												value="1"
												<?php checked( $is_active ); ?>
											/>
											<span class="elementskey-slider"></span>
										</label>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="elementskey-admin-form-actions">
						<button type="submit" class="button button-primary elementskey-admin-save-btn"><?php esc_html_e( 'Save Settings', 'kph-widgets-for-elementor' ); ?></button>
						<span class="elementskey-admin-form-hint"><?php esc_html_e( 'Saves widget and module changes together', 'kph-widgets-for-elementor' ); ?></span>
					</div>
				</form>

				<?php \ElementsKey\Framework\Permissions\WidgetPermissions::render_admin_panel(); ?>
				<?php \ElementsKey\Framework\Payments\Payments::render_admin_panel(); ?>
				</div>

				<div class="elementskey-admin-sidebar">
					<div class="elementskey-admin-panel">
						<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Plugin Features', 'kph-widgets-for-elementor' ); ?></h2>
						<ul class="elementskey-admin-list">
							<?php foreach ( $features as $feature ) : ?>
								<li><?php echo esc_html( $feature ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="elementskey-admin-panel elementskey-admin-panel-tips">
						<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Quick Tips', 'kph-widgets-for-elementor' ); ?></h2>
						<ul class="elementskey-admin-list">
							<?php foreach ( $tips as $tip ) : ?>
								<li><?php echo esc_html( $tip ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</div>

			<div class="elementskey-admin-footer">
				<span class="elementskey-admin-footer-brand"><?php esc_html_e( 'KPH Widgets', 'kph-widgets-for-elementor' ); ?></span>
				<span class="elementskey-admin-footer-note"><?php echo esc_html( $total_widgets ); ?> <?php esc_html_e( 'widgets', 'kph-widgets-for-elementor' ); ?> &middot; <?php echo esc_html( $enabled_count ); ?> <?php esc_html_e( 'active', 'kph-widgets-for-elementor' ); ?> &middot; <?php esc_html_e( 'Crafted for Elementor', 'kph-widgets-for-elementor' ); ?></span>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Register frontend assets so Elementor editor and frontend can use the same handles.
 */
/**
 * Register frontend assets
 *
 * Registers CSS and JS handles for plugin assets.
 *
 * @since 1.1.0
 */
function elementskey_register_assets() {
	if ( ! did_action( 'elementor/loaded' ) || ! defined( 'ELEMENTOR_ASSETS_URL' ) ) {
		return;
	}

	wp_register_style(
		'elementskey-style',
		ELEMENTSKEY_URL . 'assets/css/style.css',
		array(),
		ELEMENTSKEY_VERSION
	);

	wp_register_style(
		'elementskey-share-it-style',
		ELEMENTSKEY_URL . 'assets/css/share-it.css',
		array(),
		ELEMENTSKEY_VERSION
	);

	wp_register_style(
		'elementskey-content-style',
		ELEMENTSKEY_URL . 'assets/css/content-widgets.css',
		array(),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/css/content-widgets.css' )
	);

	wp_register_script(
		'elementskey-script',
		ELEMENTSKEY_URL . 'assets/js/script.js',
		array( 'jquery' ),
		ELEMENTSKEY_VERSION,
		true
	);

	wp_register_script(
		'elementskey-carousel-script',
		ELEMENTSKEY_URL . 'assets/js/carousel.js',
		array( 'swiper' ),
		ELEMENTSKEY_VERSION,
		true
	);

	wp_register_style(
		'elementskey-nested-carousel',
		ELEMENTSKEY_URL . 'assets/css/nested-carousel.css',
		array(),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/css/nested-carousel.css' )
	);

	wp_register_script(
		'elementskey-nested-carousel',
		ELEMENTSKEY_URL . 'assets/js/widgets/nested-carousel.js',
		array( 'jquery', 'elementor-frontend' ),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/js/widgets/nested-carousel.js' ),
		true
	);

	wp_register_script(
		'elementskey-share-it-script',
		ELEMENTSKEY_URL . 'assets/js/share-it.js',
		array(),
		ELEMENTSKEY_VERSION,
		true
	);

	wp_register_style(
		'elementskey-fontawesome',
		ELEMENTOR_ASSETS_URL . 'lib/font-awesome/css/fontawesome.min.css',
		array(),
		'5.15.3'
	);

	wp_register_style(
		'elementskey-fa-brands',
		ELEMENTOR_ASSETS_URL . 'lib/font-awesome/css/brands.min.css',
		array( 'elementskey-fontawesome' ),
		'5.15.3'
	);

	wp_register_style(
		'elementskey-fa-solid',
		ELEMENTOR_ASSETS_URL . 'lib/font-awesome/css/solid.min.css',
		array( 'elementskey-fontawesome' ),
		'5.15.3'
	);

	wp_register_script(
		'elementskey-content-script',
		ELEMENTSKEY_URL . 'assets/js/content-widgets.js',
		array(),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/js/content-widgets.js' ),
		true
	);

	wp_localize_script(
		'elementskey-content-script',
		'elementskeyLottie',
		array(
			'url' => ELEMENTSKEY_URL . 'assets/js/vendor/lottie_light.min.js',
		)
	);

	wp_register_script(
		'elementskey-loop-filters',
		ELEMENTSKEY_URL . 'assets/js/loop-filters.js',
		array( 'elementskey-content-script' ),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/js/loop-filters.js' ),
		true
	);

	wp_register_script(
		'elementskey-live-search',
		ELEMENTSKEY_URL . 'assets/js/live-search.js',
		array(),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/js/live-search.js' ),
		true
	);
}
add_action( 'init', 'elementskey_register_assets' );

add_action( 'elementor/editor/before_enqueue_scripts', function () {
	if ( empty( elementskey_get_widget_status()['nested_carousel'] ) ||
		! \Elementor\Plugin::$instance->experiments->is_feature_active( 'nested-elements' ) ) {
		return;
	}

	wp_enqueue_script(
		'elementskey-nested-carousel-editor',
		ELEMENTSKEY_URL . 'assets/js/widgets/nested-carousel-editor.js',
		array( 'nested-elements' ),
		(string) filemtime( ELEMENTSKEY_PATH . 'assets/js/widgets/nested-carousel-editor.js' ),
		true
	);
} );

/**
 * Enqueue editor assets
 *
 * Enqueues scripts and styles for Elementor editor integration.
 *
 * @since 1.1.0
 */
function elementskey_enqueue_editor_assets() {
	wp_enqueue_script(
		'elementskey-editor-badge',
		ELEMENTSKEY_URL . 'assets/js/editor.js',
		array( 'jquery' ),
		ELEMENTSKEY_VERSION,
		true
	);

	$widget_labels = array();
	foreach ( elementskey_get_widget_definitions() as $widget ) {
		$widget_labels[] = $widget['label'];
	}

	wp_localize_script( 'elementskey-editor-badge', 'elementskeyEsWidgetLabels', $widget_labels );

	wp_enqueue_style(
		'elementskey-editor-style',
		ELEMENTSKEY_URL . 'assets/css/editor.css',
		array(),
		ELEMENTSKEY_VERSION
	);
}
add_action( 'elementor/editor/after_enqueue_scripts', 'elementskey_enqueue_editor_assets' );
