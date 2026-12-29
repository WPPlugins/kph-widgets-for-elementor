<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELEMENTSKEY_Menu_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'elementskey_menu';
	}

	public function get_title() {
		return 'Menu';
	}

	public function get_icon() {
		return 'eicon-menu-bar';
	}

	public function get_categories() {
		return array( 'elementskey-elements' );
	}

	public function get_style_depends() {
		return array( 'elementskey-content-style' );
	}

	public function get_script_depends() {
		return array( 'elementskey-content-script' );
	}

	protected function get_menus() {
		$menus   = wp_get_nav_menus();
		$options = array();
		foreach ( $menus as $menu ) {
			$options[ $menu->term_id ] = $menu->name;
		}
		return $options;
	}

	protected function get_mobile_breakpoint() {
		$breakpoint = 767;

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->breakpoints ) ) {
			$breakpoints = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();

			if ( ! empty( $breakpoints['mobile'] ) ) {
				$value = (int) $breakpoints['mobile']->get_value();

				if ( $value > 0 ) {
					$breakpoint = $value;
				}
			}
		}

		return $breakpoint;
	}

	protected function register_controls() {

		$this->start_controls_section(
			'elementskey_menu_section',
			array(
				'label' => __( 'Menu', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'menu_id',
			array(
				'label'   => __( 'Select Menu', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $this->get_menus(),
			)
		);

		$this->add_control(
			'menu_layout',
			array(
				'label'   => __( 'Layout', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal', 'kph-widgets-for-elementor' ),
					'vertical'   => __( 'Vertical', 'kph-widgets-for-elementor' ),
				),
			)
		);

		$this->add_control(
			'menu_show_caret',
			array(
				'label'        => __( 'Dropdown Indicator', 'kph-widgets-for-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'kph-widgets-for-elementor' ),
				'label_off'    => __( 'Hide', 'kph-widgets-for-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Show the dropdown arrow next to menu items that have a submenu.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_responsive_control(
			'menu_align',
			array(
				'label'                => __( 'Alignment', 'kph-widgets-for-elementor' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'left',
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .elementskey-menu-widget .elementskey-menu:not(.is-vertical)' => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .elementskey-menu-widget .elementskey-menu.is-vertical' => 'align-items: {{VALUE}};',
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_mobile_breakpoint',
			array(
				'label'       => __( 'Mobile Breakpoint', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => '',
				'description' => __( 'Width below which the menu switches to the mobile toggle layout.', 'kph-widgets-for-elementor' ),
				'options'     => array(
					''     => __( 'Auto (Elementor Mobile)', 'kph-widgets-for-elementor' ),
					'480'  => '480px',
					'600'  => '600px',
					'768'  => '768px',
					'900'  => '900px',
					'1024' => '1024px',
					'1200' => '1200px',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Menu Items */
		$this->start_controls_section(
			'elementskey_menu_items_style',
			array(
				'label' => __( 'Menu Items', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'menu_typography',
				'selector' => '{{WRAPPER}} .elementskey-menu a',
			)
		);

		$this->start_controls_tabs( 'menu_items_tabs' );

		$this->start_controls_tab( 'menu_items_normal', array( 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) ) );

		$this->add_control(
			'menu_link_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_item_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu > li > a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'menu_items_hover', array( 'label' => __( 'Hover', 'kph-widgets-for-elementor' ) ) );

		$this->add_control(
			'menu_hover_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#4361ee',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_item_hover_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu > li > a:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'menu_item_gap',
			array(
				'label'      => __( 'Items Gap', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
					'em' => array(
						'min' => 0,
						'max' => 5,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget .elementskey-menu' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_item_padding',
			array(
				'label'      => __( 'Item Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget .elementskey-menu > li > a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_item_radius',
			array(
				'label'      => __( 'Item Border Radius', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget .elementskey-menu > li > a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Active Item */
		$this->start_controls_section(
			'elementskey_menu_active_style',
			array(
				'label' => __( 'Active Item', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'menu_active_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#4361ee',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .current-menu-item > a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_active_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .current-menu-item > a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Dropdown */
		$this->start_controls_section(
			'elementskey_menu_dropdown_style',
			array(
				'label' => __( 'Dropdown', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'menu_dropdown_typography',
				'selector' => '{{WRAPPER}} .elementskey-menu .sub-menu a',
			)
		);

		$this->add_responsive_control(
			'menu_dropdown_width',
			array(
				'label'      => __( 'Dropdown Width', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 600,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu' => 'min-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'menu_dropdown_background',
			array(
				'label'     => __( 'Background Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'menu_dropdown_border',
				'selector' => '{{WRAPPER}} .elementskey-menu .sub-menu',
			)
		);

		$this->add_responsive_control(
			'menu_dropdown_radius',
			array(
				'label'      => __( 'Border Radius', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'menu_dropdown_shadow',
				'selector' => '{{WRAPPER}} .elementskey-menu .sub-menu',
			)
		);

		$this->add_responsive_control(
			'menu_dropdown_padding',
			array(
				'label'      => __( 'Dropdown Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'menu_dropdown_items_heading',
			array(
				'label'     => __( 'Dropdown Items', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'menu_dropdown_item_padding',
			array(
				'label'      => __( 'Item Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'menu_dropdown_tabs' );

		$this->start_controls_tab( 'menu_dropdown_items_normal', array( 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) ) );

		$this->add_control(
			'menu_dropdown_item_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_dropdown_item_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu li' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab( 'menu_dropdown_items_hover', array( 'label' => __( 'Hover', 'kph-widgets-for-elementor' ) ) );

		$this->add_control(
			'menu_dropdown_item_hover_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu a:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_dropdown_item_hover_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f3f4f6',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu li:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'menu_dropdown_separator_color',
			array(
				'label'     => __( 'Items Separator Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu li:not(:last-child)' => 'border-bottom: 1px solid {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_dropdown_separator_width',
			array(
				'label'     => __( 'Separator Width', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				'default'   => array(
					'unit' => 'px',
					'size' => 1,
				),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .sub-menu li:not(:last-child)' => 'border-bottom-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Submenu Indicator */
		$this->start_controls_section(
			'elementskey_menu_caret_style',
			array(
				'label' => __( 'Submenu Indicator', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'menu_caret_color',
			array(
				'label'     => __( 'Icon Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .elementskey-menu-caret' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_caret_size',
			array(
				'label'      => __( 'Icon Size', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .elementskey-menu-caret' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_caret_thickness',
			array(
				'label'     => __( 'Icon Thickness', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 1,
						'max' => 6,
					),
				),
				'default'   => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu .elementskey-menu-caret' => 'border-right-width: {{SIZE}}{{UNIT}}; border-bottom-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_caret_gap',
			array(
				'label'      => __( 'Gap', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu .elementskey-menu-caret' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Toggle Button */
		$this->start_controls_section(
			'elementskey_menu_toggle_style',
			array(
				'label' => __( 'Toggle Button', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'menu_toggle_bar_color',
			array(
				'label'     => __( 'Bar Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-toggle-bar' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_bar_width',
			array(
				'label'      => __( 'Bar Width', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 50,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-toggle-bar' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_bar_height',
			array(
				'label'     => __( 'Bar Height', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 1,
						'max' => 10,
					),
				),
				'default'   => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-toggle-bar' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_button_size',
			array(
				'label'      => __( 'Button Size', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 120,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 44,
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'menu_toggle_background',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_toggle_hover_heading',
			array(
				'label'     => __( 'Hover', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'menu_toggle_background_hover',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-toggle:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_toggle_bar_color_hover',
			array(
				'label'     => __( 'Bar Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-toggle:hover .elementskey-menu-toggle-bar' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_toggle_active_heading',
			array(
				'label'     => __( 'Open State', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'menu_toggle_background_active',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-open .elementskey-menu-toggle' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'menu_toggle_bar_color_active',
			array(
				'label'     => __( 'Bar Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-open .elementskey-menu-toggle .elementskey-menu-toggle-bar' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_radius',
			array(
				'label'      => __( 'Border Radius', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_margin',
			array(
				'label'      => __( 'Margin', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%', 'rem', 'vw' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_padding',
			array(
				'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_toggle_align',
			array(
				'label'                => __( 'Alignment', 'kph-widgets-for-elementor' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'left',
				'selectors_dictionary' => array(
					'left'   => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .elementskey-menu-toggle' => '{{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		/* Style: Mobile Menu */
		$this->start_controls_section(
			'elementskey_menu_mobile_style',
			array(
				'label' => __( 'Mobile Menu', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'menu_mobile_panel_width_mode',
			array(
				'label'                => __( 'Panel Width', 'kph-widgets-for-elementor' ),
				'type'                 => \Elementor\Controls_Manager::SELECT,
				'default'              => 'full',
				'options'              => array(
					'full'    => __( 'Full Width', 'kph-widgets-for-elementor' ),
					'content' => __( 'Fit Content', 'kph-widgets-for-elementor' ),
					'custom'  => __( 'Custom', 'kph-widgets-for-elementor' ),
				),
				'description'          => __( 'Width of the mobile dropdown panel. Full Width spans the whole widget from the left.', 'kph-widgets-for-elementor' ),
				'selectors_dictionary' => array(
					'full'    => 'width: auto; min-width: 0; left: 0; right: 0; max-width: none;',
					'content' => 'width: max-content; min-width: 240px; right: auto; max-width: calc(100vw - 24px);',
					'custom'  => 'width: 280px; min-width: 0; right: auto;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => '{{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_panel_align',
			array(
				'label'                => __( 'Panel Alignment', 'kph-widgets-for-elementor' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'left'  => array(
						'title' => __( 'Left', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'kph-widgets-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'              => 'left',
				'condition'            => array(
					'menu_mobile_panel_width_mode' => array( 'content', 'custom' ),
				),
				'selectors_dictionary' => array(
					'left'  => 'left: 0; right: auto;',
					'right' => 'left: auto; right: 0;',
				),
				'selectors'            => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => '{{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_panel_width',
			array(
				'label'      => __( 'Custom Width', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1200,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 280,
				),
				'condition'  => array(
					'menu_mobile_panel_width_mode' => 'custom',
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => 'width: {{SIZE}}{{UNIT}}; min-width: 0;',
				),
			)
		);

		$this->add_control(
			'menu_mobile_panel_heading',
			array(
				'label'     => __( 'Panel', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'menu_mobile_panel_background',
			array(
				'label'     => __( 'Background Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'menu_mobile_panel_border',
				'selector' => '{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container',
			)
		);

		$this->add_responsive_control(
			'menu_mobile_panel_radius',
			array(
				'label'      => __( 'Border Radius', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_panel_padding',
			array(
				'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'menu_mobile_panel_shadow',
				'selector' => '{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-container',
			)
		);

		$this->add_control(
			'menu_mobile_items_heading',
			array(
				'label'     => __( 'Menu Items', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'menu_mobile_typography',
				'selector' => '{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu a',
			)
		);

		$this->add_responsive_control(
			'menu_mobile_item_gap',
			array(
				'label'      => __( 'Items Gap', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_item_padding',
			array(
				'label'      => __( 'Item Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu > li > a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'menu_mobile_caret_heading',
			array(
				'label'     => __( 'Dropdown Indicator', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'menu_mobile_caret_color',
			array(
				'label'     => __( 'Icon Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-caret' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_caret_size',
			array(
				'label'      => __( 'Icon Size', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-caret' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_caret_thickness',
			array(
				'label'     => __( 'Icon Thickness', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 1,
						'max' => 6,
					),
				),
				'default'   => array(
					'unit' => 'px',
					'size' => 2,
				),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-caret' => 'border-right-width: {{SIZE}}{{UNIT}}; border-bottom-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'menu_mobile_caret_gap',
			array(
				'label'      => __( 'Gap', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-menu-widget.is-mobile .elementskey-menu-caret' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'menu_mobile_caret_position',
			array(
				'label'       => __( 'Indicator Position', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'inline',
				'description' => __( 'Place the dropdown indicator next to the text or push it to the right edge of the menu item.', 'kph-widgets-for-elementor' ),
				'options'     => array(
					'inline' => __( 'Inline (Next to Text)', 'kph-widgets-for-elementor' ),
					'end'    => __( 'Right (Text Left)', 'kph-widgets-for-elementor' ),
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$menu_id = ! empty( $settings['menu_id'] ) ? absint( $settings['menu_id'] ) : 0;

		if ( ! $menu_id ) {
			?>
			<div class="elementskey-loop-grid-empty">Select a menu.</div>
			<?php
			return;
		}

		$layout     = ( 'vertical' === $settings['menu_layout'] ) ? 'is-vertical' : 'is-horizontal';
		$element_id = $this->get_id();
		$breakpoint = $this->get_mobile_breakpoint();

		if ( ! empty( $settings['menu_mobile_breakpoint'] ) ) {
			$custom_breakpoint = absint( $settings['menu_mobile_breakpoint'] );

			if ( $custom_breakpoint > 0 ) {
				$breakpoint = $custom_breakpoint;
			}
		}

		$panel_mode  = ! empty( $settings['menu_mobile_panel_width_mode'] ) ? $settings['menu_mobile_panel_width_mode'] : 'full';
		$panel_align = ! empty( $settings['menu_mobile_panel_align'] ) ? $settings['menu_mobile_panel_align'] : 'left';
		$show_caret  = ! empty( $settings['menu_show_caret'] ) && 'yes' === $settings['menu_show_caret'];
		$caret_pos   = ! empty( $settings['menu_mobile_caret_position'] ) ? $settings['menu_mobile_caret_position'] : 'inline';

		$this->add_render_attribute(
			'elementskey-menu-wrapper',
			array(
				'class'                 => 'elementskey-menu-widget' . ( 'end' === $caret_pos ? ' is-caret-end' : '' ),
				'data-menu-breakpoint'  => $breakpoint,
				'data-menu-panel'       => $panel_mode,
				'data-menu-panel-align' => $panel_align,
				'style'                 => '--elementskey-menu-breakpoint: ' . $breakpoint . 'px;',
			)
		);
		?>
		<nav <?php $this->print_render_attribute_string( 'elementskey-menu-wrapper' ); ?> aria-label="<?php esc_attr_e( 'Menu', 'kph-widgets-for-elementor' ); ?>">
			<button class="elementskey-menu-toggle" type="button" aria-label="<?php esc_attr_e( 'Toggle menu', 'kph-widgets-for-elementor' ); ?>" aria-expanded="false" aria-controls="elementskey-menu-container-<?php echo esc_attr( $element_id ); ?>">
				<span class="elementskey-menu-toggle-bar" aria-hidden="true"></span>
				<span class="elementskey-menu-toggle-bar" aria-hidden="true"></span>
				<span class="elementskey-menu-toggle-bar" aria-hidden="true"></span>
			</button>
			<div class="elementskey-menu-container" id="elementskey-menu-container-<?php echo esc_attr( $element_id ); ?>">
				<?php
				wp_nav_menu(
					array(
						'menu'        => $menu_id,
						'container'   => false,
						'menu_class'  => 'elementskey-menu ' . $layout,
						'menu_id'     => 'elementskey-menu-' . $element_id,
						'fallback_cb' => false,
						'depth'       => 3,
						'link_after'  => $show_caret ? '<span class="elementskey-menu-caret" aria-hidden="true"></span>' : '',
					)
				);
				?>
			</div>
		</nav>
		<?php
	}
}

