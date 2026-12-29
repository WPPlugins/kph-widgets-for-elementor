<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Loop_Grid_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_loop_grid';
    }

    public function get_title() {
        return 'Loop Grid';
    }

    public function get_icon() {
        return 'eicon-posts-grid';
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
            'elementskey_loop_template_section',
            [
                'label' => __( 'Loop Template', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'loop_template',
            [
                'label' => __( 'Select Loop Template', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => elementskey_loop_template_options(),
                'description' => 'Select an Elementor template to render each loop item. Leave empty to use the built-in card below.',
            ]
        );

        $this->add_control(
            'loop_query_source',
            [
                'label' => esc_html__( 'Query Source', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'custom',
                'options' => [
                    'custom' => esc_html__( 'Custom Query', 'kph-widgets-for-elementor' ),
                    'current' => esc_html__( 'Current Archive or Search Query', 'kph-widgets-for-elementor' ),
                    'related' => esc_html__( 'Related Posts', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'post_type',
            [
                'label' => __( 'Post Type', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'post',
                'options' => elementskey_widget_post_types(),
                'description' => 'Choose the post type this loop should query.',
                'condition' => [ 'loop_query_source' => 'custom' ],
            ]
        );

        $this->add_control(
            'loop_related_taxonomy',
            [
                'label' => esc_html__( 'Related By', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => elementskey_widget_taxonomies(),
                'default' => 'category',
                'condition' => [ 'loop_query_source' => 'related' ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_loop_alternate_section',
            [
                'label' => __( 'Alternate Items', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'loop_alternate_template',
            [
                'label' => __( 'Alternate Template', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '',
                'options' => [
                    '' => __( 'None', 'kph-widgets-for-elementor' ),
                    'banner' => __( 'Built-in Post Banner', 'kph-widgets-for-elementor' ),
                ] + elementskey_loop_template_options( [ 'loop-item', 'loop', 'page', 'section', 'container' ] ),
            ]
        );

        $this->add_control(
            'loop_alternate_mode',
            [
                'label' => __( 'Alternate Item Mode', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'replace',
                'options' => [
                    'replace' => __( 'Replace the matching item', 'kph-widgets-for-elementor' ),
                    'insert' => __( 'Insert after the matching item', 'kph-widgets-for-elementor' ),
                ],
                'condition' => [ 'loop_alternate_template!' => '' ],
            ]
        );

        $this->add_control(
            'loop_alternate_position',
            [
                'label' => __( 'Start Position', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 1,
                'default' => 0,
                'condition' => [ 'loop_alternate_template!' => '' ],
                'description' => __( 'Enter the first matching item position. Use 0 to start at the repeat interval, or on the last result if the interval is 0.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'loop_alternate_interval',
            [
                'label' => __( 'Repeat Every', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 0,
                'step' => 1,
                'default' => 0,
                'condition' => [ 'loop_alternate_template!' => '' ],
                'description' => __( 'Use 0 to show the alternate item once.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'loop_alternate_column_span',
            [
                'label' => __( 'Column Span', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 6,
                'default' => 1,
                'condition' => [ 'loop_alternate_template!' => '' ],
            ]
        );

        $this->add_control(
            'loop_alternate_zero_template',
            [
                'label' => __( 'Zero Results Template', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '',
                'options' => [
                    '' => __( 'Select a Template', 'kph-widgets-for-elementor' ),
                    'default' => __( 'Default Empty State', 'kph-widgets-for-elementor' ),
                ] + elementskey_loop_template_options( [ 'loop-item', 'loop', 'page', 'section', 'container' ] ),
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_query_section',
            [
                'label' => __( 'Query', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'loop_filter_id',
            [
                'label' => esc_html__( 'Loop Filter ID', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'news',
                'description' => esc_html__( 'Enter the same unique ID in the Taxonomy Filter widget that controls this grid.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'include_cats',
            [
                'label' => __( 'Categories', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'options' => elementskey_widget_terms_list( 'category' ),
                'description' => 'Leave empty for all categories.',
                'condition' => [ 'loop_query_source' => 'custom' ],
            ]
        );

        $this->add_control(
            'include_tags',
            [
                'label' => __( 'Tags', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'options' => elementskey_widget_terms_list( 'post_tag' ),
                'condition' => [ 'loop_query_source' => 'custom' ],
                'description' => 'Leave empty for all tags.',
            ]
        );

        $this->add_control(
            'exclude_cats',
            [
                'label' => __( 'Exclude Categories', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'options' => elementskey_widget_terms_list( 'category' ),
                'condition' => [ 'loop_query_source' => 'custom' ],
            ]
        );

        $this->add_control(
            'exclude_ids',
            [
                'label' => 'Exclude Posts (IDs, comma separated)',
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => '12, 45, 89',
            ]
        );

        $this->add_control(
            'posts_per_page',
            [
                'label' => __( 'Posts Per Page', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 6,
                'min' => 1,
                'max' => 100,
            ]
        );

        $this->add_control(
            'offset',
            [
                'label' => __( 'Offset', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 0,
                'min' => 0,
                'max' => 100,
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label' => __( 'Order By', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'date',
                'options' => [
                    'date' => __( 'Date', 'kph-widgets-for-elementor' ),
                    'modified' => __( 'Modified Date', 'kph-widgets-for-elementor' ),
                    'title' => __( 'Title', 'kph-widgets-for-elementor' ),
                    'menu_order' => __( 'Menu Order', 'kph-widgets-for-elementor' ),
                    'rand' => __( 'Random', 'kph-widgets-for-elementor' ),
                    'comment_count' => __( 'Comment Count', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'order',
            [
                'label' => __( 'Order', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'DESC',
                'options' => [
                    'ASC' => __( 'Ascending', 'kph-widgets-for-elementor' ),
                    'DESC' => __( 'Descending', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_layout_section',
            [
                'label' => __( 'Layout', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_responsive_control(
            'columns',
            [
                'label' => __( 'Columns', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '3',
                'tablet_default' => '2',
                'mobile_default' => '1',
                'options' => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                    '5' => '5',
                    '6' => '6',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-grid' => '--elementskey-loop-cols: {{VALUE}}; grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
                ],
            ]
        );

        $this->add_responsive_control(
            'column_gap',
            [
                'label' => __( 'Column Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px', 'em' ],
                'range' => [
                    'px' => [ 'min' => 0, 'max' => 100 ],
                ],
                'default' => [ 'size' => 24, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-grid' => 'column-gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'row_gap',
            [
                'label' => __( 'Row Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px', 'em' ],
                'range' => [
                    'px' => [ 'min' => 0, 'max' => 100 ],
                ],
                'default' => [ 'size' => 24, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-grid' => 'row-gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_pagination_section',
            [
                'label' => __( 'Pagination', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'pagination_type',
            [
                'label' => __( 'Pagination Type', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'none',
                'options' => [
                    'none'            => 'None',
                    'numbers'         => __( 'Numbers', 'kph-widgets-for-elementor' ),
                    'prev_next'       => __( 'Previous / Next', 'kph-widgets-for-elementor' ),
                    'load_more'       => __( 'Load on Demand', 'kph-widgets-for-elementor' ),
                    'infinite_scroll' => __( 'Infinite Scroll', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'load_more_text',
            [
                'label' => __( 'Load More Text', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Load More', 'kph-widgets-for-elementor' ),
                'condition' => [ 'pagination_type' => 'load_more' ],
            ]
        );

        $this->add_control(
            'prev_text',
            [
                'label' => __( 'Previous Text', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Previous', 'kph-widgets-for-elementor' ),
                'condition' => [ 'pagination_type' => [ 'numbers', 'prev_next' ] ],
            ]
        );

        $this->add_control(
            'next_text',
            [
                'label' => __( 'Next Text', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Next', 'kph-widgets-for-elementor' ),
                'condition' => [ 'pagination_type' => [ 'numbers', 'prev_next' ] ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_card_content_section',
            [
                'label' => __( 'Card Content', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'show_thumbnail',
            [
                'label' => __( 'Show Thumbnail', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_title',
            [
                'label' => __( 'Show Title', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'title_tag',
            [
                'label' => __( 'Title Tag', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'h3',
                'options' => [
                    'h2' => 'H2',
                    'h3' => 'H3',
                    'h4' => 'H4',
                    'h5' => 'H5',
                    'div' => 'DIV',
                ],
                'condition' => [ 'show_title' => 'yes' ],
            ]
        );

        $this->add_control(
            'show_excerpt',
            [
                'label' => __( 'Show Excerpt', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'excerpt_length',
            [
                'label' => __( 'Excerpt Length (words)', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 18,
                'min' => 3,
                'max' => 120,
                'condition' => [ 'show_excerpt' => 'yes' ],
            ]
        );

        $this->add_control(
            'show_meta',
            [
                'label' => __( 'Show Meta (date / category)', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_read_more',
            [
                'label' => __( 'Show Read More', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'read_more_text',
            [
                'label' => __( 'Read More Text', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Read More', 'kph-widgets-for-elementor' ),
                'condition' => [ 'show_read_more' => 'yes' ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_card_style_section',
            [
                'label' => __( 'Card', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-card' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'card_border',
                'selector' => '{{WRAPPER}} .elementskey-loop-card',
            ]
        );

        $this->add_responsive_control(
            'card_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-card' => 'border-radius: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .elementskey-loop-thumb img' => 'border-radius: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 0;',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'card_shadow',
                'selector' => '{{WRAPPER}} .elementskey-loop-card',
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_image_style_section',
            [
                'label' => __( 'Thumbnail', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'image_height',
            [
                'label' => __( 'Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 80, 'max' => 700 ] ],
                'default' => [ 'size' => 220, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-thumb img' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'image_fit',
            [
                'label' => __( 'Object Fit', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'cover',
                'options' => [
                    'cover' => __( 'Cover', 'kph-widgets-for-elementor' ),
                    'contain' => __( 'Contain', 'kph-widgets-for-elementor' ),
                    'fill' => __( 'Fill', 'kph-widgets-for-elementor' ),
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-thumb img' => 'object-fit: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_typography_section',
            [
                'label' => __( 'Typography', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'title_typography',
                'selector' => '{{WRAPPER}} .elementskey-loop-title',
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label' => __( 'Title Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-title a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'excerpt_typography',
                'selector' => '{{WRAPPER}} .elementskey-loop-excerpt',
            ]
        );

        $this->add_control(
            'excerpt_color',
            [
                'label' => __( 'Excerpt Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-excerpt' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'meta_typography',
                'selector' => '{{WRAPPER}} .elementskey-loop-meta',
            ]
        );

        $this->add_control(
            'meta_color',
            [
                'label' => __( 'Meta Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-meta' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'button_typography',
                'selector' => '{{WRAPPER}} .elementskey-loop-more',
            ]
        );

        $this->add_control(
            'button_color',
            [
                'label' => __( 'Button Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-more' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_bg',
            [
                'label' => __( 'Button Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-more' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_pagination_style_section',
            [
                'label' => __( 'Pagination', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'pagination_align',
            [
                'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left'   => [ 'title' => __( 'Left', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
                    'center' => [ 'title' => __( 'Center', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
                    'right'  => [ 'title' => __( 'Right', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'pagination_color',
            [
                'label' => __( 'Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-load-more' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'pagination_bg',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers' => 'background-color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-load-more' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'pagination_active_color',
            [
                'label' => __( 'Active / Hover Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers.current' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers:hover' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-load-more:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'pagination_active_bg',
            [
                'label' => __( 'Active / Hover Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers.current' => 'background-color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers:hover' => 'background-color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-loop-load-more:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'pagination_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
                'default' => [ 'size' => 6, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination .page-numbers' => 'border-radius: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .elementskey-loop-load-more' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'pagination_gap',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
                'default' => [ 'size' => 4, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-pagination' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_template_prompt_style_section',
            [
                'label' => __( 'Template Prompt', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'prompt_border_color',
            [
                'label' => __( 'Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#cbd5e1',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-template-prompt' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'prompt_bg',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#f8fafc',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-template-prompt' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'prompt_title_color',
            [
                'label' => __( 'Title Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-template-prompt-title' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'prompt_note_color',
            [
                'label' => __( 'Note Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#6b7280',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-template-prompt-note' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'create_btn_bg',
            [
                'label' => __( 'Button Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-create-loop-template' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'create_btn_hover_bg',
            [
                'label' => __( 'Button Hover Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#3549c9',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-create-loop-template:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'create_btn_color',
            [
                'label' => __( 'Button Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-create-loop-template' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'loading_text_color',
            [
                'label' => __( 'Loading Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#6b7280',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-loop-loading' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if ( empty( $settings['loop_template'] ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
            ?>
            <div
                class="elementskey-loop-template-prompt"
                data-elementskey-ajaxurl="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
                data-elementskey-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_editor' ) ); ?>"
            >
                <p class="elementskey-loop-template-prompt-title">This loop has no template yet.</p>
                <p class="elementskey-loop-template-prompt-note">Create a template to design how each post is displayed. Frontend keeps using the built-in card until one is selected.</p>
                <button type="button" class="elementskey-create-loop-template">Create Template</button>
            </div>
            <?php
            return;
        }

        if ( ! empty( $settings['exclude_ids'] ) ) {
            $settings['exclude_ids'] = array_map( 'trim', explode( ',', $settings['exclude_ids'] ) );
        }

        $pagination_type = ! empty( $settings['pagination_type'] ) ? $settings['pagination_type'] : 'none';
        $current_page    = 1;
        $widget_id       = $this->get_id();

        $grid_id = sanitize_key( $settings['loop_filter_id'] ?? '' );
        if ( ! $grid_id && 'custom' !== ( $settings['loop_query_source'] ?? 'custom' ) ) {
            $grid_id = 'grid-' . $widget_id;
        }

        $page_arg = $grid_id ? 'kph_grid_page_' . $grid_id : 'elementskey_page_' . $widget_id;
        if ( 'none' !== $pagination_type && ( $grid_id || in_array( $pagination_type, [ 'numbers', 'prev_next' ], true ) ) ) {
            $requested_page = isset( $_GET[ $page_arg ] ) && is_string( $_GET[ $page_arg ] ) ? sanitize_text_field( wp_unslash( $_GET[ $page_arg ] ) ) : '';
            $current_page = is_string( $requested_page ) ? min( 1000000, max( 1, absint( $requested_page ) ) ) : 1;
        }

        $query_args  = elementskey_loop_grid_query_args( $settings, elementskey_loop_filters( $grid_id ) );
        $base_offset = (int) ( $query_args['offset'] ?? 0 );
        if ( 'none' !== $pagination_type ) {
            if ( $base_offset ) {
                $query_args['offset'] = $base_offset + ( $current_page - 1 ) * $query_args['posts_per_page'];
            } else {
                $query_args['paged'] = $current_page;
            }
        }

        $query       = new \WP_Query( $query_args );
        $total_pages = (int) ceil( max( 0, $query->found_posts - $base_offset ) / max( 1, $query_args['posts_per_page'] ) );
        $item_offset = ( $current_page - 1 ) * $query_args['posts_per_page'];

        if ( $grid_id ) {
            wp_enqueue_script( 'elementskey-loop-filters' );
            ?>
            <div class="elementskey-loop-filter-grid" id="<?php echo esc_attr( 'kph-loop-' . $grid_id ); ?>" data-kph-loop-grid="<?php echo esc_attr( $grid_id ); ?>"
                 data-kph-loop-error="<?php echo esc_attr__( 'Could not update results. Please try again.', 'kph-widgets-for-elementor' ); ?>"
                 data-kph-loop-updated="<?php echo esc_attr__( 'Results updated.', 'kph-widgets-for-elementor' ); ?>">
                <div class="elementskey-loop-filter-results" tabindex="-1">
            <?php
        }

        $template_id = ! empty( $settings['loop_template'] ) ? absint( $settings['loop_template'] ) : 0;
        $grid_class  = 'elementskey-loop-grid' . ( $template_id ? ' elementskey-loop-grid-template' : '' );
        if ( $query->have_posts() ) {
            ?>
            <div class="<?php echo esc_attr( $grid_class ); ?>">
                <?php elementskey_render_loop_items( $query, $settings, $item_offset, $current_page >= $total_pages ); ?>
            </div>
            <?php
            $this->render_pagination( $settings, $pagination_type, $current_page, $total_pages, $page_arg, $grid_id );
        } else {
            elementskey_render_loop_items( $query, $settings );
        }

        if ( $grid_id ) {
            ?>
                </div>
                <p class="screen-reader-text elementskey-loop-filter-status" role="status"></p>
            </div>
            <?php
        }
    }

    private function render_pagination( $settings, $pagination_type, $current_page, $total_pages, $page_arg, $grid_id ) {
        if ( 'none' === $pagination_type || $total_pages <= 1 ) {
            return;
        }

        $prev_text = ! empty( $settings['prev_text'] ) ? $settings['prev_text'] : 'Previous';
        $next_text = ! empty( $settings['next_text'] ) ? $settings['next_text'] : 'Next';
        $base = remove_query_arg( $page_arg );

        if ( 'numbers' === $pagination_type || 'prev_next' === $pagination_type ) {
            ?>
            <nav class="elementskey-loop-pagination elementskey-loop-pagination-<?php echo esc_attr( $pagination_type ); ?>" aria-label="Pagination">
                <?php if ( $current_page > 1 ) : ?>
                    <a class="page-numbers prev" href="<?php echo esc_url( add_query_arg( $page_arg, $current_page - 1, $base ) ); ?>">
                        <?php echo esc_html( $prev_text ); ?>
                    </a>
                <?php endif; ?>

                <?php if ( 'numbers' === $pagination_type ) : ?>
                    <?php foreach ( range( 1, $total_pages ) as $page_num ) : ?>
                        <?php if ( $page_num === $current_page ) : ?>
                            <span class="page-numbers current" aria-current="page"><?php echo esc_html( $page_num ); ?></span>
                        <?php else : ?>
                            <a class="page-numbers" href="<?php echo esc_url( add_query_arg( $page_arg, $page_num, $base ) ); ?>">
                                <?php echo esc_html( $page_num ); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ( $current_page < $total_pages ) : ?>
                    <a class="page-numbers next" href="<?php echo esc_url( add_query_arg( $page_arg, $current_page + 1, $base ) ); ?>">
                        <?php echo esc_html( $next_text ); ?>
                    </a>
                <?php endif; ?>
            </nav>
            <?php
            return;
        }

        if ( 'load_more' === $pagination_type || 'infinite_scroll' === $pagination_type ) {
            if ( $grid_id ) {
                if ( $current_page >= $total_pages ) {
                    return;
                }
                ?>
                <nav class="elementskey-loop-pagination elementskey-loop-pagination-<?php echo esc_attr( $pagination_type ); ?>" aria-label="<?php echo esc_attr__( 'Pagination', 'kph-widgets-for-elementor' ); ?>">
                    <a class="elementskey-loop-load-more" data-kph-loop-append="<?php echo esc_attr( $pagination_type ); ?>"
                       href="<?php echo esc_url( add_query_arg( $page_arg, $current_page + 1, $base ) ); ?>">
                        <?php echo esc_html( ( $settings['load_more_text'] ?? '' ) ?: esc_html__( 'Load More', 'kph-widgets-for-elementor' ) ); ?>
                    </a>
                </nav>
                <?php
                return;
            }

            $template_id = absint( $settings['loop_template'] ?? 0 );
            $ajax_settings = [
                'post_type'      => ! empty( $settings['post_type'] ) ? $settings['post_type'] : 'post',
                'posts_per_page' => ! empty( $settings['posts_per_page'] ) ? absint( $settings['posts_per_page'] ) : 6,
                'pagination_type' => $pagination_type,
                'orderby'        => ! empty( $settings['orderby'] ) ? $settings['orderby'] : 'date',
                'order'          => ! empty( $settings['order'] ) ? $settings['order'] : 'DESC',
                'offset'         => ! empty( $settings['offset'] ) ? absint( $settings['offset'] ) : 0,
                'exclude_ids'    => isset( $settings['exclude_ids'] ) ? implode( ',', array_map( 'intval', (array) $settings['exclude_ids'] ) ) : '',
                'include_cats'   => isset( $settings['include_cats'] ) ? array_map( 'intval', (array) $settings['include_cats'] ) : [],
                'include_tags'   => isset( $settings['include_tags'] ) ? array_map( 'intval', (array) $settings['include_tags'] ) : [],
                'exclude_cats'   => isset( $settings['exclude_cats'] ) ? array_map( 'intval', (array) $settings['exclude_cats'] ) : [],
                'loop_template'  => $template_id,
                'loop_alternate_template' => $settings['loop_alternate_template'] ?? '',
                'loop_alternate_mode' => $settings['loop_alternate_mode'] ?? 'replace',
                'loop_alternate_position' => absint( $settings['loop_alternate_position'] ?? 0 ),
                'loop_alternate_interval' => absint( $settings['loop_alternate_interval'] ?? 0 ),
                'loop_alternate_column_span' => absint( $settings['loop_alternate_column_span'] ?? 1 ),
                'loop_alternate_zero_template' => absint( $settings['loop_alternate_zero_template'] ?? 0 ),
                'excerpt_length' => ! empty( $settings['excerpt_length'] ) ? absint( $settings['excerpt_length'] ) : 18,
                'show_thumbnail' => $settings['show_thumbnail'] ?? 'yes',
                'show_title'     => $settings['show_title'] ?? 'yes',
                'title_tag'      => ! empty( $settings['title_tag'] ) ? $settings['title_tag'] : 'h3',
                'show_excerpt'   => $settings['show_excerpt'] ?? 'yes',
                'show_meta'      => $settings['show_meta'] ?? 'yes',
                'show_read_more' => $settings['show_read_more'] ?? 'yes',
                'read_more_text' => ! empty( $settings['read_more_text'] ) ? $settings['read_more_text'] : 'Read More',
            ];
            ?>
            <nav
                class="elementskey-loop-pagination elementskey-loop-pagination-<?php echo esc_attr( $pagination_type ); ?>"
                data-elementskey-ajax="<?php echo esc_attr( $pagination_type ); ?>"
                data-elementskey-ajaxurl="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
                data-elementskey-page="1"
                data-elementskey-max="<?php echo esc_attr( $total_pages ); ?>"
                data-elementskey-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_loop_load' ) ); ?>"
                data-elementskey-settings="<?php echo esc_attr( wp_json_encode( $ajax_settings ) ); ?>"
            >
                <button type="button" class="elementskey-loop-load-more">
                    <?php echo esc_html( ! empty( $settings['load_more_text'] ) ? $settings['load_more_text'] : 'Load More' ); ?>
                </button>
                <span class="elementskey-loop-loading" aria-hidden="true" hidden><?php esc_html_e( 'Loading...', 'kph-widgets-for-elementor' ); ?></span>
            </nav>
            <?php
        }
    }
}

