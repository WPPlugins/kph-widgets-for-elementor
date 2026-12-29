<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELEMENTSKEY_Button_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'elementskey_button';
	}

	public function get_title() {
		return 'Button';
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_categories() {
		return array( 'elementskey-elements' );
	}

	public function get_style_depends() {
		return array( 'elementskey-content-style' );
	}

	protected function register_controls() {

		$this->start_controls_section(
			'elementskey_button_content_section',
			array(
				'label' => __( 'Button', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Text', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
			'dynamic'     => array( 'active' => true ),
				'default'     => __( 'Click Here', 'kph-widgets-for-elementor' ),
				'placeholder' => __( 'Click Here', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'button_link',
			array(
				'label'       => __( 'Link', 'kph-widgets-for-elementor' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'placeholder' => 'https://example.com',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'button_icon',
			array(
				'label' => __( 'Icon', 'kph-widgets-for-elementor' ),
				'type'  => \Elementor\Controls_Manager::ICONS,
			)
		);

		$this->add_control(
			'icon_position',
			array(
				'label'     => __( 'Icon Position', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before Text', 'kph-widgets-for-elementor' ),
					'after'  => __( 'After Text', 'kph-widgets-for-elementor' ),
				),
				'condition' => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Icon Spacing', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-button .elementskey-button-icon.elementskey-icon-before' => 'margin-right: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementskey-button .elementskey-button-icon.elementskey-icon-after' => 'margin-left: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'button_icon[value]!' => '' ),
			)
		);

		$this->add_control(
			'button_size',
			array(
				'label'   => __( 'Size', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'md',
				'options' => array(
					'sm' => __( 'Small', 'kph-widgets-for-elementor' ),
					'md' => __( 'Medium', 'kph-widgets-for-elementor' ),
					'lg' => __( 'Large', 'kph-widgets-for-elementor' ),
				),
			)
		);

		$this->add_control(
			'full_width',
			array(
				'label'   => __( 'Full Width', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_button_style_section',
			array(
				'label' => __( 'Style', 'kph-widgets-for-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .elementskey-button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_normal',
			array( 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-button' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} .elementskey-button',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_hover',
			array( 'label' => __( 'Hover', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'button_hover_color',
			array(
				'label'     => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-button:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_bg',
			array(
				'label'     => __( 'Background', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-button:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_border',
			array(
				'label'     => __( 'Border Color', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-button:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_translate',
			array(
				'label'   => __( 'Hover Animation', 'kph-widgets-for-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'   => 'None',
					'grow'   => __( 'Grow', 'kph-widgets-for-elementor' ),
					'shrink' => __( 'Shrink', 'kph-widgets-for-elementor' ),
					'lift'   => __( 'Lift Up', 'kph-widgets-for-elementor' ),
					'fade'   => __( 'Fade', 'kph-widgets-for-elementor' ),
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .elementskey-button',
			)
		);

		$this->add_responsive_control(
			'button_radius',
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
				'default'    => array(
					'size' => 6,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-button' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementskey-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Alignment', 'kph-widgets-for-elementor' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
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
				'default'   => 'left',
				'selectors' => array(
					'{{WRAPPER}}' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$text        = ! empty( $settings['button_text'] ) ? $settings['button_text'] : 'Click Here';
		$link        = ! empty( $settings['button_link']['url'] ) ? $settings['button_link']['url'] : '#';
		$is_external = ! empty( $settings['button_link']['is_external'] );
		$nofollow    = ! empty( $settings['button_link']['nofollow'] );
		$icon        = ! empty( $settings['button_icon']['value'] ) ? $settings['button_icon'] : '';
		$icon_pos    = ! empty( $settings['icon_position'] ) ? $settings['icon_position'] : 'before';
		$size        = ! empty( $settings['button_size'] ) ? $settings['button_size'] : 'md';
		$full_width  = ( 'yes' === $settings['full_width'] );
		$hover_anim  = ! empty( $settings['button_hover_translate'] ) ? $settings['button_hover_translate'] : 'none';

		$classes = array( 'elementskey-button', 'elementskey-button-size-' . $size );
		if ( $full_width ) {
			$classes[] = 'elementskey-button-full';
		}
		if ( 'none' !== $hover_anim ) {
			$classes[] = 'elementskey-button-hover-' . $hover_anim;
		}

		$this->add_render_attribute( 'button', 'class', $classes );

		if ( ! empty( $settings['button_link']['url'] ) ) {
			$this->add_render_attribute( 'button', 'href', $settings['button_link']['url'] );
			if ( $is_external ) {
				$this->add_render_attribute( 'button', 'target', '_blank' );
			}
			if ( $nofollow ) {
				$this->add_render_attribute( 'button', 'rel', 'nofollow' );
			}
		} else {
			$this->add_render_attribute( 'button', 'role', 'button' );
		}
		?>
		<div class="elementskey-button-wrap">
			<a <?php $this->print_render_attribute_string( 'button' ); ?>>
				<?php if ( $icon && 'before' === $icon_pos ) : ?>
					<span class="elementskey-button-icon elementskey-icon-before"><?php \Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?></span>
				<?php endif; ?>
				<span class="elementskey-button-text"><?php echo esc_html( $text ); ?></span>
				<?php if ( $icon && 'after' === $icon_pos ) : ?>
					<span class="elementskey-button-icon elementskey-icon-after"><?php \Elementor\Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?></span>
				<?php endif; ?>
			</a>
		</div>
		<?php
	}
}
