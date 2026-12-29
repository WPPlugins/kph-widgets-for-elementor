<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Search_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_search';
    }

    public function get_title() {
        return 'Search';
    }

    public function get_icon() {
        return 'eicon-search';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_search_section',
            [
                'label' => __( 'Search', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'search_placeholder',
            [
                'label' => __( 'Placeholder', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'Search...',
            ]
        );

        $this->add_control(
            'search_button_text',
            [
                'label' => __( 'Button Text', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Search', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'search_show_icon',
            [
                'label' => __( 'Show Icon', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'search_live_results',
            [
                'label' => esc_html__( 'Live Results', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'description' => esc_html__( 'Show matching results after visitors type at least two characters.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'search_result_limit',
            [
                'label' => esc_html__( 'Maximum Live Results', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 5,
                'min' => 1,
                'max' => 10,
                'condition' => [ 'search_live_results' => 'yes' ],
            ]
        );

        $this->end_controls_section();

        // Input Style
        $this->start_controls_section(
            'elementskey_search_input_style',
            [
                'label' => __( 'Input', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'input_typography',
                'selector' => '{{WRAPPER}} .elementskey-search-field',
            ]
        );

        $this->add_control(
            'input_text_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_placeholder_color',
            [
                'label' => __( 'Placeholder Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field::placeholder' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_bg_color',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_border_color',
            [
                'label' => __( 'Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#d1d5db',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_focus_border_color',
            [
                'label' => __( 'Focus Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field:focus' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_border_width',
            [
                'label' => __( 'Border Width', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'border-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 6,
                    'right' => 6,
                    'bottom' => 6,
                    'left' => 6,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 12,
                    'right' => 16,
                    'bottom' => 12,
                    'left' => 16,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-field' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Button Style
        $this->start_controls_section(
            'elementskey_search_btn_style',
            [
                'label' => __( 'Button', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'btn_typography',
                'selector' => '{{WRAPPER}} .elementskey-search-btn',
            ]
        );

        $this->add_control(
            'search_btn_bg',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'btn_hover_bg',
            [
                'label' => __( 'Hover Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'search_btn_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'btn_hover_text',
            [
                'label' => __( 'Hover Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'btn_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 6,
                    'right' => 6,
                    'bottom' => 6,
                    'left' => 6,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'btn_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 12,
                    'right' => 24,
                    'bottom' => 12,
                    'left' => 24,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Form Style
        $this->start_controls_section(
            'elementskey_search_form_style',
            [
                'label' => __( 'Form', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'form_align',
            [
                'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [ 'title' => __( 'Left', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
                    'center' => [ 'title' => __( 'Center', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
                    'right' => [ 'title' => __( 'Right', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
                ],
                'default' => 'left',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-widget' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'form_gap',
            [
                'label' => __( 'Input/Button Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-search-wrap' => 'display: flex; gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $placeholder = ! empty( $settings['search_placeholder'] ) ? $settings['search_placeholder'] : 'Search...';
        $btn_text    = ! empty( $settings['search_button_text'] ) ? $settings['search_button_text'] : 'Search';
        $live        = 'yes' === ( $settings['search_live_results'] ?? '' );
        $query       = elementskey_search_context_term() ?? '';
        if ( $live ) {
            $list_id = wp_unique_id( 'kph-search-results-' );
            $limit   = \ElementsKey\Framework\Search\LiveSearch::result_limit( $settings['search_result_limit'] ?? null );
            wp_enqueue_script( 'elementskey-live-search' );
        }
        ?>
        <div class="elementskey-search-widget"
            <?php if ( $live ) : ?>
                data-kph-live-search="<?php echo esc_attr( $limit ); ?>"
                data-kph-search-empty="<?php echo esc_attr__( 'No matching results.', 'kph-widgets-for-elementor' ); ?>"
                data-kph-search-error="<?php echo esc_attr__( 'Live results unavailable. Press Enter to search.', 'kph-widgets-for-elementor' ); ?>"
                data-kph-search-ready="<?php echo esc_attr__( 'Results available. Use the arrow keys to browse them.', 'kph-widgets-for-elementor' ); ?>"
            <?php endif; ?>>
            <form role="search" method="get" class="elementskey-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                <div class="elementskey-search-wrap">
                    <input type="search"
                           class="elementskey-search-field"
                           aria-label="<?php echo esc_attr__( 'Search', 'kph-widgets-for-elementor' ); ?>"
                           placeholder="<?php echo esc_attr( $placeholder ); ?>"
                           value="<?php echo esc_attr( $query ); ?>"
                           name="s"
                           <?php if ( $live ) : ?>
                               role="combobox" autocomplete="off" aria-autocomplete="list" aria-expanded="false"
                               aria-controls="<?php echo esc_attr( $list_id ); ?>"
                           <?php endif; ?>>
                    <button type="submit" class="elementskey-search-btn">
                        <?php if ( 'yes' === $settings['search_show_icon'] ) : ?>
                            <?php \Elementor\Icons_Manager::render_icon( [ 'value' => 'fas fa-search', 'library' => 'fa-solid' ], [ 'aria-hidden' => 'true' ] ); ?>
                        <?php endif; ?>
                        <span><?php echo esc_html( $btn_text ); ?></span>
                    </button>
                    <?php if ( $live ) : ?>
                        <div class="elementskey-search-suggestions" hidden>
                            <ul id="<?php echo esc_attr( $list_id ); ?>" role="listbox" aria-label="<?php echo esc_attr__( 'Live search results', 'kph-widgets-for-elementor' ); ?>" hidden></ul>
                            <p class="elementskey-search-feedback" hidden></p>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ( $live ) : ?>
                <p class="screen-reader-text elementskey-search-status" role="status" aria-atomic="true"></p>
            <?php endif; ?>
        </div>
        <?php
    }
}

