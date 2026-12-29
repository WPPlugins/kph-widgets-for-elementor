<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELEMENTSKEY_Off_Canvas_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'elementskey_off_canvas';
	}

	public function get_title() {
		return 'Off-Canvas';
	}

	public function get_icon() {
		return 'eicon-sidebar';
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

	protected function register_controls() {

		$this->start_controls_section(
			'elementskey_trigger_section',
			array(
				'label' => __( 'Trigger', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'trigger_text',
			array(
				'label'       => __( 'Button Text', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Open Panel', 'kph-widgets-for-elementor' ),
				'placeholder' => __( 'Open Panel', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'trigger_icon',
			array(
				'label'   => __( 'Icon (optional)', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-bars',
					'library' => 'fa-solid',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_content_section',
			array(
				'label' => __( 'Content', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'panel_title',
			array(
				'label'       => __( 'Panel Title', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => __( 'Menu', 'kph-widgets-for-elementor' ),
				'placeholder' => __( 'Menu', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'panel_content',
			array(
				'label'   => __( 'Panel Content', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::WYSIWYG,
				'default' => 'Add your content here. This panel works for menus, filters, forms and more.',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_behavior_section',
			array(
				'label' => __( 'Behavior', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'right',
				'options' => array(
					'left'   => __( 'Left', 'kph-widgets-for-elementor' ),
					'right'  => __( 'Right', 'kph-widgets-for-elementor' ),
					'top'    => __( 'Top', 'kph-widgets-for-elementor' ),
					'bottom' => __( 'Bottom', 'kph-widgets-for-elementor' ),
				),
			)
		);

		$this->add_responsive_control(
			'panel_width',
			array(
				'label'      => __( 'Panel Width (side panels)', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1200,
					),
					'%'  => array(
						'min' => 10,
						'max' => 100,
					),
					'vw' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 340,
					'unit' => 'px',
				),
				'condition'  => array(
					'position' => array( 'left', 'right' ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-off-canvas-panel.elementskey-pos-left, {{WRAPPER}} .elementskey-off-canvas-panel.elementskey-pos-right' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_height',
			array(
				'label'      => __( 'Panel Height (top/bottom)', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vh' ),
				'range'      => array(
					'px' => array(
						'min' => 100,
						'max' => 1200,
					),
					'%'  => array(
						'min' => 10,
						'max' => 100,
					),
					'vh' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 320,
					'unit' => 'px',
				),
				'condition'  => array(
					'position' => array( 'top', 'bottom' ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-off-canvas-panel.elementskey-pos-top, {{WRAPPER}} .elementskey-off-canvas-panel.elementskey-pos-bottom' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'close_on_overlay',
			array(
				'label'   => __( 'Close on Overlay Click', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'close_on_esc',
			array(
				'label'   => __( 'Close on ESC', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_trigger_style_section',
			array(
				'label' => __( 'Trigger Button', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'trigger_typography',
				'selector' => '{{WRAPPER}} .elementskey-off-canvas-trigger',
			)
		);

		$this->start_controls_tabs( 'trigger_tabs' );

		$this->start_controls_tab(
			'trigger_normal',
			array( 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'trigger_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_bg',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'trigger_hover',
			array( 'label' => __( 'Hover', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'trigger_hover_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_hover_bg',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'trigger_border',
				'selector' => '{{WRAPPER}} .elementskey-off-canvas-trigger',
			)
		);

		$this->add_responsive_control(
			'trigger_radius',
			array(
				'label'      => __( 'Border Radius', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'trigger_padding',
			array(
				'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-off-canvas-trigger' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_panel_style_section',
			array(
				'label' => __( 'Panel', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'panel_padding',
			array(
				'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-off-canvas-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-overlay' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close Button Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-close' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'close_bg',
			array(
				'label'     => __( 'Close Button Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-close' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_panel_typography_section',
			array(
				'label' => __( 'Panel Title & Content', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_title_typography',
				'selector' => '{{WRAPPER}} .elementskey-off-canvas-title',
			)
		);

		$this->add_control(
			'panel_title_color',
			array(
				'label'     => __( 'Title Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'panel_content_typography',
				'selector' => '{{WRAPPER}} .elementskey-off-canvas-content',
			)
		);

		$this->add_control(
			'panel_content_color',
			array(
				'label'     => __( 'Content Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-content' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'content_links_color',
			array(
				'label'     => __( 'Link Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-off-canvas-content a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$position         = ! empty( $settings['position'] ) ? $settings['position'] : 'right';
		$close_on_overlay = ( 'yes' === $settings['close_on_overlay'] );
		$close_on_esc     = ( 'yes' === $settings['close_on_esc'] );

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'              => 'elementskey-off-canvas-widget',
				'data-close-overlay' => $close_on_overlay ? 'yes' : 'no',
				'data-close-esc'     => $close_on_esc ? 'yes' : 'no',
				'data-position'      => $position,
			)
		);

		$icon = ! empty( $settings['trigger_icon']['value'] ) ? $settings['trigger_icon'] : '';
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<button type="button" class="elementskey-off-canvas-trigger">
				<?php if ( $icon ) : ?>
					<span class="elementskey-off-canvas-trigger-icon"><?php \Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?></span>
				<?php endif; ?>
				<span class="elementskey-off-canvas-trigger-text"><?php echo esc_html( $settings['trigger_text'] ); ?></span>
			</button>

			<div class="elementskey-off-canvas-overlay"></div>

			<div class="elementskey-off-canvas-panel elementskey-pos-<?php echo esc_attr( $position ); ?>">
				<div class="elementskey-off-canvas-header">
					<h4 class="elementskey-off-canvas-title"><?php echo esc_html( $settings['panel_title'] ); ?></h4>
					<button type="button" class="elementskey-off-canvas-close" aria-label="Close">&#10005;</button>
				</div>
				<div class="elementskey-off-canvas-body">
					<div class="elementskey-off-canvas-content"><?php echo wp_kses_post( $settings['panel_content'] ); ?></div>
				</div>
			</div>
		</div>
		<?php
	}
}
