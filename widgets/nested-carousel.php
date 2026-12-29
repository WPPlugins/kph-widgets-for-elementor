<?php

use Elementor\Controls_Manager;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use Elementor\Modules\NestedElements\Controls\Control_Nested_Repeater;
use Elementor\Plugin;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( Widget_Nested_Base::class ) || ! class_exists( Control_Nested_Repeater::class ) ) {
    return;
}

class ELEMENTSKEY_Nested_Carousel_Widget extends Widget_Nested_Base {
    public function get_name() {
        return 'elementskey_nested_carousel';
    }

    public function get_title() {
        return __( 'Nested Carousel', 'kph-widgets-for-elementor' );
    }

    public function get_icon() {
        return 'eicon-slider-push';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_keywords() {
        return [ 'carousel', 'slider', 'nested', 'container' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-nested-carousel' ];
    }

    public function get_script_depends() {
        return [ 'elementskey-nested-carousel' ];
    }

    public function show_in_panel(): bool {
        $experiments = Plugin::$instance->experiments;
        return $experiments->is_feature_active( 'container' ) && $experiments->is_feature_active( 'nested-elements' );
    }

    protected function get_default_children_elements() {
        $children = [];
        for ( $index = 1; $index <= 3; $index++ ) {
            $children[] = [
                'elType'   => 'container',
                'settings' => [
                    '_title'        => sprintf( $this->get_default_children_title(), $index ),
                    'content_width' => 'full',
                ],
            ];
        }
        return $children;
    }

    protected function get_default_children_title() {
        return /* translators: %d: slide number. */ __( 'Slide %d', 'kph-widgets-for-elementor' );
    }

    protected function get_default_repeater_title_setting_key() {
        return 'slide_title';
    }

    protected function get_default_children_placeholder_selector() {
        return '.elementskey-nested-carousel-track';
    }

    protected function register_controls() {
        $this->start_controls_section( 'carousel_content', [ 'label' => __( 'Slides', 'kph-widgets-for-elementor' ) ] );

        $slide = new Repeater();
        $slide->add_control( 'slide_title', [
            'label'       => __( 'Slide title', 'kph-widgets-for-elementor' ),
            'type'        => Controls_Manager::TEXT,
            'placeholder' => __( 'Slide title', 'kph-widgets-for-elementor' ),
            'label_block' => true,
        ] );

        $this->add_control( 'slides', [
            'label'       => __( 'Slides', 'kph-widgets-for-elementor' ),
            'type'        => Control_Nested_Repeater::CONTROL_TYPE,
            'fields'      => $slide->get_controls(),
            'default'     => [
                [ 'slide_title' => sprintf( $this->get_default_children_title(), 1 ) ],
                [ 'slide_title' => sprintf( $this->get_default_children_title(), 2 ) ],
                [ 'slide_title' => sprintf( $this->get_default_children_title(), 3 ) ],
            ],
            'title_field' => '{{ slide_title }}',
            'button_text' => __( 'Add Slide', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'carousel_label', [
            'label'       => __( 'Carousel label', 'kph-widgets-for-elementor' ),
            'type'        => Controls_Manager::TEXT,
            'placeholder' => __( 'Carousel', 'kph-widgets-for-elementor' ),
            'label_block' => true,
        ] );

        $this->add_responsive_control( 'slides_per_view', [
            'label'     => __( 'Slides per view', 'kph-widgets-for-elementor' ),
            'type'      => Controls_Manager::SELECT,
            'default'   => '1',
            'options'   => array_combine( range( 1, 6 ), range( 1, 6 ) ),
            'selectors' => [ '{{WRAPPER}}' => '--ek-nested-carousel-count: {{VALUE}};' ],
        ] );

        $this->add_responsive_control( 'slide_gap', [
            'label'     => __( 'Gap', 'kph-widgets-for-elementor' ),
            'type'      => Controls_Manager::SLIDER,
            'range'     => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
            'default'   => [ 'unit' => 'px', 'size' => 16 ],
            'selectors' => [ '{{WRAPPER}}' => '--ek-nested-carousel-gap: {{SIZE}}{{UNIT}};' ],
        ] );

        $this->add_control( 'arrows', [
            'label'        => __( 'Arrows', 'kph-widgets-for-elementor' ),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'dots', [
            'label'        => __( 'Pagination', 'kph-widgets-for-elementor' ),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default'      => 'yes',
        ] );

        $this->add_control( 'autoplay', [
            'label'        => __( 'Autoplay', 'kph-widgets-for-elementor' ),
            'type'         => Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ] );

        $this->add_control( 'autoplay_delay', [
            'label'     => __( 'Autoplay delay (ms)', 'kph-widgets-for-elementor' ),
            'type'      => Controls_Manager::NUMBER,
            'min'       => 1000,
            'max'       => 20000,
            'step'      => 250,
            'default'   => 5000,
            'condition' => [ 'autoplay' => 'yes' ],
        ] );

        $this->end_controls_section();
    }

    protected function is_dynamic_content(): bool {
        return true;
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $slides = $this->get_children();
        if ( ! $slides ) {
            return;
        }

        $labels = array_values( $settings['slides'] ?? [] );
        $autoplay = 'yes' === ( $settings['autoplay'] ?? '' );
        $delay = $autoplay ? max( 1000, min( 20000, (int) ( $settings['autoplay_delay'] ?? 5000 ) ) ) : 0;
        $position = /* translators: 1: current slide number, 2: total slides. */ __( '%1$d of %2$d', 'kph-widgets-for-elementor' );
        $this->add_render_attribute( 'carousel', [
            'class'                => 'elementskey-nested-carousel',
            'role'                 => 'region',
            'aria-roledescription' => __( 'carousel', 'kph-widgets-for-elementor' ),
            'aria-label'           => trim( $settings['carousel_label'] ?? '' ) ?: __( 'Carousel', 'kph-widgets-for-elementor' ),
            'data-delay'           => $delay,
            'data-go-to'           => /* translators: %d: slide number. */ __( 'Go to slide %d', 'kph-widgets-for-elementor' ),
            'data-position'        => $position,
            'data-play-text'       => __( 'Play', 'kph-widgets-for-elementor' ),
            'data-pause-text'      => __( 'Pause', 'kph-widgets-for-elementor' ),
            'data-play-label'      => __( 'Start automatic slide rotation', 'kph-widgets-for-elementor' ),
            'data-pause-label'     => __( 'Pause automatic slide rotation', 'kph-widgets-for-elementor' ),
        ] );
        ?>
        <div <?php $this->print_render_attribute_string( 'carousel' ); ?>>
            <?php if ( $autoplay ) : ?>
                <button class="elementskey-nested-carousel-play" type="button" hidden></button>
            <?php endif; ?>
            <div class="elementskey-nested-carousel-track" tabindex="0">
                <?php foreach ( $slides as $index => $child ) :
                    $slide_number = $index + 1;
                    $name = trim( $labels[ $index ]['slide_title'] ?? '' );
                    $child->add_render_attribute( '_wrapper', [
                        'role'                 => 'group',
                        'aria-roledescription' => __( 'slide', 'kph-widgets-for-elementor' ),
                        'aria-label'           => $name ?: sprintf( $position, $slide_number, count( $slides ) ),
                    ], null, true );
                    $child->print_element();
                endforeach; ?>
            </div>
            <?php if ( 'yes' === $settings['arrows'] || 'yes' === $settings['dots'] ) : ?>
                <div class="elementskey-nested-carousel-controls" hidden>
                    <?php if ( 'yes' === $settings['arrows'] ) : ?>
                        <button class="elementskey-nested-carousel-previous" type="button" aria-label="<?php esc_attr_e( 'Previous slide', 'kph-widgets-for-elementor' ); ?>"></button>
                    <?php endif; ?>
                    <?php if ( 'yes' === $settings['dots'] ) : ?>
                        <div class="elementskey-nested-carousel-dots"></div>
                    <?php endif; ?>
                    <?php if ( 'yes' === $settings['arrows'] ) : ?>
                        <button class="elementskey-nested-carousel-next" type="button" aria-label="<?php esc_attr_e( 'Next slide', 'kph-widgets-for-elementor' ); ?>"></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="elementor-screen-only elementskey-nested-carousel-position" aria-live="polite"></div>
        </div>
        <?php
    }

    protected function content_template() {
        ?>
        <div class="elementskey-nested-carousel-editor">
            <div class="elementskey-nested-carousel-track"></div>
        </div>
        <?php
    }
}
