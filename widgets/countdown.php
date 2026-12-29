<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Countdown_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_countdown';
    }

    public function get_title() {
        return 'Countdown';
    }

    public function get_icon() {
        return 'eicon-countdown';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    public function get_script_depends() {
        return [ 'elementskey-content-script' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_countdown_section',
            [
                'label' => __( 'Countdown', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'countdown_date',
            [
                'label' => __( 'Target Date', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DATE_TIME,
                'default' => '2026-12-31 23:59',
            ]
        );

        $this->add_control(
            'countdown_show_days',
            [
                'label' => __( 'Show Days', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'countdown_show_hours',
            [
                'label' => __( 'Show Hours', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'countdown_show_minutes',
            [
                'label' => __( 'Show Minutes', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'countdown_show_seconds',
            [
                'label' => __( 'Show Seconds', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'countdown_days_label',
            [
                'label' => __( 'Days Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Days', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'countdown_hours_label',
            [
                'label' => __( 'Hours Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Hours', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'countdown_minutes_label',
            [
                'label' => __( 'Minutes Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Minutes', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'countdown_seconds_label',
            [
                'label' => __( 'Seconds Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Seconds', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->end_controls_section();

        // Design Style (ready-to-use variants)
        $this->start_controls_section(
            'elementskey_countdown_design_style',
            [
                'label' => __( 'Design', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'countdown_style',
            [
                'label' => __( 'Design', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'classic',
                'options' => [
                    'classic'  => __( 'Classic', 'kph-widgets-for-elementor' ),
                    'solid'    => __( 'Solid', 'kph-widgets-for-elementor' ),
                    'gradient' => __( 'Gradient', 'kph-widgets-for-elementor' ),
                    'minimal'  => __( 'Minimal', 'kph-widgets-for-elementor' ),
                    'neon'     => __( 'Neon', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'design_solid_bg',
            [
                'label' => __( 'Box Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'condition' => [ 'countdown_style' => 'solid' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-style-solid .elementskey-countdown-box' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'design_gradient_1',
            [
                'label' => __( 'Gradient Color 1', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'condition' => [ 'countdown_style' => 'gradient' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-style-gradient .elementskey-countdown-box'
                        => '--ek-cd-g1: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'design_gradient_2',
            [
                'label' => __( 'Gradient Color 2', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'condition' => [ 'countdown_style' => 'gradient' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-style-gradient .elementskey-countdown-box'
                        => '--ek-cd-g2: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Box Style
        $this->start_controls_section(
            'elementskey_countdown_box_style',
            [
                'label' => __( 'Box', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'box_align',
            [
                'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'flex-start' => [ 'title' => __( 'Left', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
                    'center'     => [ 'title' => __( 'Center', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
                    'flex-end'   => [ 'title' => __( 'Right', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'box_bg',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-box' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'top_bar_color',
            [
                'label' => __( 'Top Accent Bar Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-box::before' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'top_bar_show',
            [
                'label' => __( 'Top Accent Bar', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __( 'Show', 'kph-widgets-for-elementor' ),
                'label_off' => __( 'Hide', 'kph-widgets-for-elementor' ),
                'default' => 'yes',
                'render_type' => 'ui',
                'prefix_class' => 'elementskey-topbar-',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'box_border',
                'selector' => '{{WRAPPER}} .elementskey-countdown-box',
            ]
        );

        $this->add_responsive_control(
            'box_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'box_shadow',
                'selector' => '{{WRAPPER}} .elementskey-countdown-box',
            ]
        );

        $this->add_responsive_control(
            'box_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 20,
                    'right' => 20,
                    'bottom' => 20,
                    'left' => 20,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'box_gap',
            [
                'label' => __( 'Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Number Style
        $this->start_controls_section(
            'elementskey_countdown_number_style',
            [
                'label' => __( 'Numbers', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'countdown_number_typography',
                'selector' => '{{WRAPPER}} .elementskey-countdown-number',
            ]
        );

        $this->add_control(
            'countdown_number_color',
            [
                'label' => __( 'Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-number' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Label Style
        $this->start_controls_section(
            'elementskey_countdown_label_style',
            [
                'label' => __( 'Labels', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'countdown_label_typography',
                'selector' => '{{WRAPPER}} .elementskey-countdown-label',
            ]
        );

        $this->add_control(
            'countdown_label_color',
            [
                'label' => __( 'Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-label' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'label_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-countdown-label' => 'margin-top: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $date        = ! empty( $settings['countdown_date'] ) ? $settings['countdown_date'] : '';
        $show_days   = ( 'yes' === $settings['countdown_show_days'] );
        $show_hours  = ( 'yes' === $settings['countdown_show_hours'] );
        $show_min    = ( 'yes' === $settings['countdown_show_minutes'] );
        $show_sec    = ( 'yes' === $settings['countdown_show_seconds'] );
        $days_label  = ! empty( $settings['countdown_days_label'] ) ? $settings['countdown_days_label'] : 'Days';
        $hours_label = ! empty( $settings['countdown_hours_label'] ) ? $settings['countdown_hours_label'] : 'Hours';
        $min_label   = ! empty( $settings['countdown_minutes_label'] ) ? $settings['countdown_minutes_label'] : 'Minutes';
        $sec_label   = ! empty( $settings['countdown_seconds_label'] ) ? $settings['countdown_seconds_label'] : 'Seconds';

        $style = ! empty( $settings['countdown_style'] ) ? $settings['countdown_style'] : 'classic';
        $valid_styles = [ 'classic', 'solid', 'gradient', 'minimal', 'neon' ];
        if ( ! in_array( $style, $valid_styles, true ) ) {
            $style = 'classic';
        }

        $top_bar_hide = ( empty( $settings['top_bar_show'] ) || 'yes' !== $settings['top_bar_show'] );
        ?>
        <div class="elementskey-countdown elementskey-countdown-style-<?php echo esc_attr( $style ); ?><?php echo $top_bar_hide ? ' elementskey-topbar-hide' : ''; ?>" data-date="<?php echo esc_attr( $date ); ?>">
            <?php if ( $show_days ) : ?>
                <div class="elementskey-countdown-box elementskey-countdown-days" data-unit="days">
                    <span class="elementskey-countdown-number">00</span>
                    <span class="elementskey-countdown-label"><?php echo esc_html( $days_label ); ?></span>
                </div>
            <?php endif; ?>
            <?php if ( $show_hours ) : ?>
                <div class="elementskey-countdown-box elementskey-countdown-hours" data-unit="hours">
                    <span class="elementskey-countdown-number">00</span>
                    <span class="elementskey-countdown-label"><?php echo esc_html( $hours_label ); ?></span>
                </div>
            <?php endif; ?>
            <?php if ( $show_min ) : ?>
                <div class="elementskey-countdown-box elementskey-countdown-minutes" data-unit="minutes">
                    <span class="elementskey-countdown-number">00</span>
                    <span class="elementskey-countdown-label"><?php echo esc_html( $min_label ); ?></span>
                </div>
            <?php endif; ?>
            <?php if ( $show_sec ) : ?>
                <div class="elementskey-countdown-box elementskey-countdown-seconds" data-unit="seconds">
                    <span class="elementskey-countdown-number">00</span>
                    <span class="elementskey-countdown-label"><?php echo esc_html( $sec_label ); ?></span>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
