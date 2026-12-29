<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Post_Info_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_post_info';
    }

    public function get_title() {
        return 'Post Info';
    }

    public function get_icon() {
        return 'eicon-info-circle-o';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_post_info_content',
            [
                'label' => __( 'Content', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'show_author',
            [
                'label' => __( 'Show Author', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_date',
            [
                'label' => __( 'Show Date', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_comments',
            [
                'label' => __( 'Show Comments', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_categories',
            [
                'label' => __( 'Show Categories', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_tags',
            [
                'label' => __( 'Show Tags', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'separator',
            [
                'label' => __( 'Separator', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '|',
            ]
        );

        $this->add_control(
            'layout',
            [
                'label' => __( 'Layout', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'inline',
                'options' => [
                    'inline' => __( 'Inline', 'kph-widgets-for-elementor' ),
                    'block' => __( 'Block (Stacked)', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->end_controls_section();

        // Typography
        $this->start_controls_section(
            'elementskey_post_info_typo',
            [
                'label' => __( 'Typography', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'info_typography',
                'selector' => '{{WRAPPER}} .elementskey-post-info',
            ]
        );

        $this->add_control(
            'info_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4b5563',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'info_align',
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
                    '{{WRAPPER}} .elementskey-post-info' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Link Colors
        $this->start_controls_section(
            'elementskey_post_info_links',
            [
                'label' => __( 'Links', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'info_link_color',
            [
                'label' => __( 'Link Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'info_link_hover',
            [
                'label' => __( 'Link Hover Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info a:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Separator
        $this->start_controls_section(
            'elementskey_post_info_sep_style',
            [
                'label' => __( 'Separator', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'sep_color',
            [
                'label' => __( 'Separator Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#9ca3af',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info-sep' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'sep_typography_size',
            [
                'label' => __( 'Separator Font Size', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'range' => [ 'px' => [ 'min' => 10, 'max' => 40 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info-sep' => 'font-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'sep_gap',
            [
                'label' => __( 'Gap Around Separator', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info-sep' => 'margin: 0 {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Item Spacing
        $this->start_controls_section(
            'elementskey_post_info_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'item_gap',
            [
                'label' => __( 'Item Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 50 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'item_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-post-info' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $post_id = get_the_ID();

        if ( ! $post_id ) {
            $queried = get_queried_object();
            if ( $queried instanceof \WP_Post ) {
                $post_id = $queried->ID;
            }
        }

        if ( ! $post_id ) {
            echo '<div class="elementskey-loop-grid-empty">No post found.</div>';
            return;
        }

        $separator = ! empty( $settings['separator'] ) ? $settings['separator'] : '|';
        $layout    = ( 'block' === $settings['layout'] ) ? 'elementskey-post-info-block' : '';

        $items = [];

        if ( 'yes' === $settings['show_author'] ) {
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $author_name = get_the_author_meta( 'display_name', $author_id );
            $items[]     = '<span class="elementskey-post-info-item elementskey-post-info-author"><a href="' . esc_url( get_author_posts_url( $author_id ) ) . '">' . esc_html( $author_name ) . '</a></span>';
        }

        if ( 'yes' === $settings['show_date'] ) {
            $items[] = '<span class="elementskey-post-info-item elementskey-post-info-date">' . esc_html( get_the_date( '', $post_id ) ) . '</span>';
        }

        if ( 'yes' === $settings['show_comments'] ) {
            $count = get_comments_number( $post_id );
            $label = ( 1 === $count ) ? 'Comment' : 'Comments';
            $items[] = '<span class="elementskey-post-info-item elementskey-post-info-comments"><a href="' . esc_url( get_comments_link( $post_id ) ) . '">' . esc_html( number_format_i18n( $count ) . ' ' . $label ) . '</a></span>';
        }

        if ( 'yes' === $settings['show_categories'] ) {
            $categories = get_the_category_list( ', ', '', $post_id );
            if ( $categories ) {
                $items[] = '<span class="elementskey-post-info-item elementskey-post-info-categories">' . $categories . '</span>';
            }
        }

        if ( 'yes' === $settings['show_tags'] ) {
            $tags = get_the_tag_list( '', ', ', '', $post_id );
            if ( $tags ) {
                $items[] = '<span class="elementskey-post-info-item elementskey-post-info-tags">' . $tags . '</span>';
            }
        }

        if ( empty( $items ) ) {
            return;
        }

        $output = '';

        foreach ( $items as $index => $item ) {
            if ( $index > 0 ) {
                $output .= '<span class="elementskey-post-info-sep">' . esc_html( $separator ) . '</span>';
            }
            $output .= $item;
        }
        ?>
        <div class="elementskey-post-info <?php echo esc_attr( $layout ); ?>"><?php echo wp_kses_post( $output ); ?></div>
        <?php
    }
}
