<?php

namespace ElementsKey\Framework\Design;

defined( 'ABSPATH' ) || exit;

final class DesignAssets {

	public const FONT_META = '_elementskey_font_face';
	public const ICON_TYPE = 'elementskey_icon';
	private const SVG_META = '_elementskey_svg_icon';
	private const ICON_SET_META = '_elementskey_icon_set';
	private const GROUP = 'kph-custom-fonts';
	private static $fonts;
	private static $icons;

	public static function register() {
		add_action( 'init', array( self::class, 'register_icon_type' ) );
		add_filter( 'elementor/fonts/groups', array( self::class, 'font_groups' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( self::class, 'font_families' ) );
		add_filter( 'elementor/icons_manager/additional_tabs', array( self::class, 'icon_library' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_styles' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( self::class, 'enqueue_styles' ) );
	}

	public static function register_icon_type() {
		register_post_type( self::ICON_TYPE, array(
			'public'        => false,
			'show_ui'       => false,
			'show_in_rest'  => false,
			'rewrite'       => false,
			'query_var'     => false,
			'supports'      => array( 'title' ),
			'capabilities'  => array(
				'edit_post'          => 'manage_options',
				'read_post'          => 'manage_options',
				'delete_post'        => 'manage_options',
				'edit_posts'         => 'manage_options',
				'edit_others_posts'  => 'manage_options',
				'publish_posts'      => 'manage_options',
				'read_private_posts' => 'manage_options',
				'delete_posts'       => 'manage_options',
			),
			'map_meta_cap' => false,
		) );
	}

	public static function font_groups( $groups ) {
		if ( self::fonts() ) {
			$groups[ self::GROUP ] = esc_html__( 'KPH Custom Fonts', 'kph-widgets-for-elementor' );
		}
		return $groups;
	}

	public static function font_families( $fonts ) {
		foreach ( self::fonts() as $font ) {
			$fonts[ $font['family'] ] = self::GROUP;
		}
		return $fonts;
	}

	public static function icon_library( $libraries ) {
		foreach ( self::icon_sets() as $set => $icons ) {
			$names = array_column( $icons, 'slug' );
			$key   = '' === $set ? 'kph-icons' : 'kph-icons-' . md5( (string) $set );
			$libraries[ $key ] = array(
				'name'          => $key,
				'label'         => '' === $set ? __( 'KPH Icons', 'kph-widgets-for-elementor' ) : (string) $set,
				'labelIcon'     => 'eicon-star',
				'prefix'        => 'kph-icon-',
				'displayPrefix' => 'kph-svg-icon',
				'icons'         => $names,
				'ver'           => md5( implode( ',', $names ) ),
			);
		}
		return $libraries;
	}

	public static function fonts() {
		if ( null !== self::$fonts ) {
			return self::$fonts;
		}

		self::$fonts = array();
		$posts = get_posts( array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'numberposts' => -1,
			'orderby'     => 'ID',
			'order'       => 'DESC',
			'meta_key'    => self::FONT_META,
		) );
		foreach ( $posts as $post ) {
			$face = get_post_meta( $post->ID, self::FONT_META, true );
			$url  = esc_url_raw( wp_get_attachment_url( $post->ID ), array( 'http', 'https' ) );
			if ( ! is_array( $face ) || empty( $face['family'] ) || ! $url ) {
				continue;
			}
			self::$fonts[] = $face + array( 'id' => $post->ID, 'url' => $url );
		}

		return self::$fonts;
	}

	public static function icons() {
		if ( null !== self::$icons ) {
			return self::$icons;
		}

		self::$icons = array();
		$posts = get_posts( array(
			'post_type'   => self::ICON_TYPE,
			'post_status' => 'private',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		) );
		foreach ( $posts as $post ) {
			$svg = get_post_meta( $post->ID, self::SVG_META, true );
			if ( $svg && $post->post_name ) {
				self::$icons[] = array(
					'id'    => $post->ID,
					'label' => $post->post_title,
					'slug'  => $post->post_name,
					'svg'   => $svg,
					'set'   => (string) get_post_meta( $post->ID, self::ICON_SET_META, true ),
				);
			}
		}

		return self::$icons;
	}

	public static function icon_sets() {
		$sets = array();
		foreach ( self::icons() as $icon ) {
			$sets[ $icon['set'] ][] = $icon;
		}
		uksort( $sets, 'strnatcasecmp' );
		return $sets;
	}

	public static function add_icon( $name, $svg, $set = '' ) {
		$icon = SvgIcon::clean( $svg );
		if ( '' === $icon ) {
			return false;
		}

		$id = wp_insert_post( array(
			'post_type'   => self::ICON_TYPE,
			'post_status' => 'private',
			'post_title'  => $name,
			'post_name'   => sanitize_key( sanitize_title( $name ) ) ?: 'icon',
			'meta_input'  => array( self::SVG_META => wp_slash( $icon ), self::ICON_SET_META => wp_slash( $set ) ),
		) );
		if ( $id ) {
			self::$icons = null;
		}
		return (bool) $id;
	}

	public static function enqueue_styles() {
		$css = '';
		$seen = array();
		foreach ( self::fonts() as $font ) {
			$family = sanitize_text_field( $font['family'] );
			$weight = absint( $font['weight'] ?? 400 );
			$max    = absint( $font['max_weight'] ?? 0 );
			$weight = $max > $weight ? $weight . ' ' . $max : (string) $weight;
			$style  = 'italic' === ( $font['style'] ?? '' ) ? 'italic' : 'normal';
			$formats = array( 'woff2' => 'woff2', 'ttf' => 'truetype' );
			$format = $formats[ $font['format'] ?? '' ] ?? 'woff';
			$width  = absint( $font['min_width'] ?? 0 );
			$wide   = absint( $font['max_width'] ?? 0 );
			$stretch = $width && $wide >= $width ? 'font-stretch:' . $width . '%' . ( $wide > $width ? ' ' . $wide . '%' : '' ) . ';' : '';
			$key    = $family . '|' . $weight . '|' . $style . '|' . $stretch;
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$css .= '@font-face{font-family:' . wp_json_encode( $family, JSON_UNESCAPED_UNICODE ) .
				';src:url(' . wp_json_encode( $font['url'], JSON_UNESCAPED_SLASHES ) . ') format("' . $format . '")' .
				';font-style:' . $style . ';font-weight:' . $weight . ';' . $stretch . "font-display:swap;}\n";
		}

		$icons = self::icons();
		if ( $icons ) {
			$css .= ".kph-svg-icon{display:inline-block;width:1em;height:1em;vertical-align:-.125em;background-color:currentColor;-webkit-mask:var(--kph-icon-mask) center/contain no-repeat;mask:var(--kph-icon-mask) center/contain no-repeat;}\n";
			foreach ( $icons as $icon ) {
				$css .= '.kph-icon-' . sanitize_html_class( $icon['slug'] ) .
					'{--kph-icon-mask:url("data:image/svg+xml,' . rawurlencode( $icon['svg'] ) ."\");}\n";
			}
		}

		if ( $css ) {
			wp_register_style( 'elementskey-design-assets', false, array(), ELEMENTSKEY_VERSION );
			wp_enqueue_style( 'elementskey-design-assets' );
			wp_add_inline_style( 'elementskey-design-assets', $css );
		}
	}
}
