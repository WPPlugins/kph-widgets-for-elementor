<?php

namespace ElementsKey\Framework\Elementor;

use Elementor\Controls_Manager;
use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

final class MotionEffects {

	private const PREFIX = 'elementskey_motion_';
	private const HANDLE = 'elementskey-motion';

	public static function register() {
		foreach ( array( 'common/_section_style', 'container/section_layout', 'section/section_advanced', 'column/section_advanced' ) as $section ) {
			add_action( 'elementor/element/' . $section . '/after_section_end', array( self::class, 'register_controls' ) );
		}

		add_action( 'init', array( self::class, 'register_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( self::class, 'enqueue' ) );
		add_action( 'elementor/frontend/before_render', array( self::class, 'render' ) );
		add_filter( 'elementor/frontend/the_content', array( self::class, 'enqueue_for_content' ) );
		add_filter( 'elementor/document/load/data', array( self::class, 'migrate_elements' ) );
		add_filter( 'elementor/document/save/data', array( self::class, 'migrate_document' ) );
	}

	public static function register_assets() {
		$style  = 'assets/css/motion-effects.css';
		$script = 'assets/js/motion-effects.js';
		wp_register_style( self::HANDLE, ELEMENTSKEY_URL . $style, array(), (string) filemtime( ELEMENTSKEY_PATH . $style ) );
		wp_register_script( self::HANDLE, ELEMENTSKEY_URL . $script, array( 'elementor-frontend' ), (string) filemtime( ELEMENTSKEY_PATH . $script ), true );
	}

	public static function enqueue() {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}

	public static function enqueue_for_content( $content ) {
		if ( false !== strpos( $content, 'data-elementskey-motion=' ) ) {
			self::enqueue();
		}
		return $content;
	}

	private static function devices() {
		$devices = array( 'desktop' => esc_html__( 'Desktop', 'kph-widgets-for-elementor' ) );
		foreach ( Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $breakpoint ) {
			$devices[ $name ] = $breakpoint->get_label();
		}
		return $devices;
	}

	public static function register_controls( $element ) {
		$element->start_controls_section( self::PREFIX . 'section', array(
			'label' => esc_html__( 'KPH Motion Effects', 'kph-widgets-for-elementor' ),
			'tab'   => Controls_Manager::TAB_ADVANCED,
		) );

		$element->add_control( self::PREFIX . 'sticky', array(
			'label'   => esc_html__( 'Sticky', 'kph-widgets-for-elementor' ),
			'type'    => Controls_Manager::SELECT,
			'options' => array(
				''       => esc_html__( 'Off', 'kph-widgets-for-elementor' ),
				'top'    => esc_html__( 'Top', 'kph-widgets-for-elementor' ),
				'bottom' => esc_html__( 'Bottom', 'kph-widgets-for-elementor' ),
			),
			'default' => '',
		) );

		$sticky_condition = array( self::PREFIX . 'sticky' => array( 'top', 'bottom' ) );
		$element->add_control( self::PREFIX . 'sticky_devices', array(
			'label'       => esc_html__( 'Sticky on Devices', 'kph-widgets-for-elementor' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => self::devices(),
			'multiple'    => true,
			'description' => esc_html__( 'Leave empty to enable sticky on all devices.', 'kph-widgets-for-elementor' ),
			'condition'   => $sticky_condition,
		) );

		$element->add_responsive_control( self::PREFIX . 'sticky_offset', array(
			'label'      => esc_html__( 'Sticky Offset', 'kph-widgets-for-elementor' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => array( 'px', '%' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 500 ), '%' => array( 'min' => 0, 'max' => 50 ) ),
			'condition'  => $sticky_condition,
		) );

		$effects = array(
			'parallax' => array(
				'label'         => esc_html__( 'Scroll Parallax', 'kph-widgets-for-elementor' ),
				'value'         => 'parallax_distance',
				'value_label'   => esc_html__( 'Parallax Distance', 'kph-widgets-for-elementor' ),
				'unit'          => 'px',
				'max'           => 200,
				'step'          => 1,
				'default'       => 60,
			),
			'opacity'  => array(
				'label'         => esc_html__( 'Scroll Opacity', 'kph-widgets-for-elementor' ),
				'value'         => 'opacity_floor',
				'value_label'   => esc_html__( 'Minimum Opacity', 'kph-widgets-for-elementor' ),
				'unit'          => '',
				'max'           => 1,
				'step'          => 0.01,
				'default'       => 0.3,
			),
			'mouse'    => array(
				'label'         => esc_html__( 'Mouse Track', 'kph-widgets-for-elementor' ),
				'value'         => 'mouse_distance',
				'value_label'   => esc_html__( 'Mouse Track Distance', 'kph-widgets-for-elementor' ),
				'unit'          => 'px',
				'max'           => 100,
				'step'          => 1,
				'default'       => 20,
			),
		);

		foreach ( $effects as $key => $effect ) {
			$element->add_control( self::PREFIX . $key, array(
				'label'        => $effect['label'],
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			) );
			$element->add_control( self::PREFIX . $effect['value'], array(
				'label'      => $effect['value_label'],
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( $effect['unit'] ),
				'range'      => array( $effect['unit'] => array( 'min' => 0, 'max' => $effect['max'], 'step' => $effect['step'] ) ),
				'default'    => array( 'size' => $effect['default'], 'unit' => $effect['unit'] ),
				'condition'  => array( self::PREFIX . $key => 'yes' ),
			) );
		}

		$element->end_controls_section();
	}

	public static function render( $element ) {
		$settings = $element->get_data( 'settings' );
		if ( 'elementskey_basic_gallery' === $element->get_name() ) {
			$settings = self::migrate_gallery( $settings );
		}

		$motion = array();
		$sticky = $settings[ self::PREFIX . 'sticky' ] ?? '';
		if ( in_array( $sticky, array( 'top', 'bottom' ), true ) ) {
			$devices          = array_keys( self::devices() );
			$motion['sticky'] = $sticky;
			$selected         = $settings[ self::PREFIX . 'sticky_devices' ] ?? array();
			if ( is_array( $selected ) && $selected ) {
				$motion['devices'] = array_values( array_filter( $selected, static function ( $device ) use ( $devices ) {
					return in_array( $device, $devices, true );
				} ) );
			}
			foreach ( $devices as $device ) {
				$key    = self::PREFIX . 'sticky_offset' . ( 'desktop' === $device ? '' : '_' . $device );
				$slider = $settings[ $key ] ?? array();
				if ( isset( $slider['size'] ) && is_numeric( $slider['size'] ) ) {
					$unit = '%' === ( $slider['unit'] ?? '' ) ? '%' : 'px';
					$motion['offsets'][ $device ] = self::slider( $slider, 0, '%' === $unit ? 50 : 500 ) . $unit;
				}
			}
		}
		if ( 'yes' === ( $settings[ self::PREFIX . 'parallax' ] ?? '' ) ) {
			$motion['parallax'] = self::slider( $settings[ self::PREFIX . 'parallax_distance' ] ?? array(), 60, 200 );
		}
		if ( 'yes' === ( $settings[ self::PREFIX . 'opacity' ] ?? '' ) ) {
			$motion['opacity'] = self::slider( $settings[ self::PREFIX . 'opacity_floor' ] ?? array(), 0.3, 1 );
		}
		if ( 'yes' === ( $settings[ self::PREFIX . 'mouse' ] ?? '' ) ) {
			$motion['mouse'] = self::slider( $settings[ self::PREFIX . 'mouse_distance' ] ?? array(), 20, 100 );
		}

		if ( $motion ) {
			$element->add_render_attribute( '_wrapper', 'data-elementskey-motion', wp_json_encode( $motion ) );
			self::enqueue();
		}
	}

	private static function slider( $slider, $default, $max ) {
		$size = $slider['size'] ?? '';
		return is_numeric( $size ) ? max( 0, min( $max, (float) $size ) ) : $default;
	}

	private static function migrate_gallery( array $settings ) {
		$old_prefix = 'elementskey_gallery_';
		if ( 'yes' === ( $settings[ $old_prefix . 'sticky' ] ?? '' ) && ! array_key_exists( self::PREFIX . 'sticky', $settings ) ) {
			$settings[ self::PREFIX . 'sticky' ] = 'top';
			foreach ( array_keys( $settings ) as $key ) {
				if ( 0 === strpos( $key, $old_prefix . 'sticky_offset' ) ) {
					$settings[ self::PREFIX . substr( $key, strlen( $old_prefix ) ) ] = $settings[ $key ];
				}
			}
		}

		if ( 'yes' !== ( $settings[ $old_prefix . 'reduced_motion' ] ?? '' ) ) {
			$parallax = self::slider( $settings[ $old_prefix . 'parallax_factor' ] ?? array(), 0.5, 1 );
			if ( $parallax > 0 && 0.5 !== $parallax && ! array_key_exists( self::PREFIX . 'parallax', $settings ) ) {
				$settings[ self::PREFIX . 'parallax' ] = 'yes';
				$settings[ self::PREFIX . 'parallax_distance' ] = array( 'size' => $parallax * 100, 'unit' => 'px' );
			}
			$opacity = self::slider( $settings[ $old_prefix . 'scroll_opacity' ] ?? array(), 1, 1 );
			if ( $opacity < 1 && ! array_key_exists( self::PREFIX . 'opacity', $settings ) ) {
				$settings[ self::PREFIX . 'opacity' ] = 'yes';
				$settings[ self::PREFIX . 'opacity_floor' ] = array( 'size' => $opacity, 'unit' => '' );
			}
		}

		foreach ( array_keys( $settings ) as $key ) {
			if ( 0 === strpos( $key, $old_prefix . 'sticky' ) || in_array( $key, array( $old_prefix . 'reduced_motion', $old_prefix . 'parallax_factor', $old_prefix . 'scroll_opacity' ), true ) ) {
				unset( $settings[ $key ] );
			}
		}
		return $settings;
	}

	public static function migrate_elements( array $elements ) {
		foreach ( $elements as &$element ) {
			if ( 'elementskey_basic_gallery' === ( $element['widgetType'] ?? '' ) && is_array( $element['settings'] ?? null ) ) {
				$element['settings'] = self::migrate_gallery( $element['settings'] );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$element['elements'] = self::migrate_elements( $element['elements'] );
			}
		}
		return $elements;
	}

	public static function migrate_document( $data ) {
		if ( ! empty( $data['elements'] ) && is_array( $data['elements'] ) ) {
			$data['elements'] = self::migrate_elements( $data['elements'] );
		}
		return $data;
	}
}
