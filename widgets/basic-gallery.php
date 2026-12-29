<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Basic_Gallery_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_basic_gallery';
    }

    public function get_title() {
        return 'Basic Gallery';
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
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
            'elementskey_gallery_section',
            [
                'label' => __( 'Gallery', 'kph-widgets-for-elementor' ),
            ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'gallery_image',
            [
                'label' => __( 'Image', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::MEDIA,
                'default' => [
                    'url' => \Elementor\Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'gallery_title',
            [
                'label' => __( 'Title', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
            ]
        );

        $repeater->add_control(
            'gallery_caption',
            [
                'label' => __( 'Caption', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
            ]
        );

        $repeater->add_control(
            'gallery_group',
            [
                'label' => __( 'Filter Groups', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'description' => __( 'Optional. Enter one or more group names separated by commas.', 'kph-widgets-for-elementor' ),
            ]
        );

        $repeater->add_control(
            'gallery_link',
            [
                'label' => __( 'Link', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://example.com',
            ]
        );

        $this->add_control(
            'galleries',
            [
                'label' => __( 'Images', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [ 'gallery_caption' => __( 'Gallery Image 1', 'kph-widgets-for-elementor' ) ],
                    [ 'gallery_caption' => __( 'Gallery Image 2', 'kph-widgets-for-elementor' ) ],
                    [ 'gallery_caption' => __( 'Gallery Image 3', 'kph-widgets-for-elementor' ) ],
                ],
                'title_field' => '{{{ gallery_caption }}}',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_layout_section',
            [
                'label' => __( 'Layout', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'gallery_layout',
            [
                'label' => __( 'Layout', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'grid',
                'options' => [
                    'grid' => __( 'Grid', 'kph-widgets-for-elementor' ),
                    'masonry' => __( 'Masonry', 'kph-widgets-for-elementor' ),
                    'justified' => __( 'Justified', 'kph-widgets-for-elementor' ),
                ],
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
                'condition' => [ 'gallery_layout!' => 'justified' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-grid' => '--elementskey-gallery-cols: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-gallery-grid.is-layout-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
                ],
            ]
        );

        $this->add_responsive_control(
            'gallery_gap',
            [
                'label' => __( 'Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
                'default' => [ 'size' => 12, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-grid' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'justified_row_height',
            [
                'label' => __( 'Justified Row Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 80, 'max' => 500 ] ],
                'default' => [ 'size' => 220, 'unit' => 'px' ],
                'condition' => [ 'gallery_layout' => 'justified' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-grid' => '--elementskey-gallery-row-height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'justified_last_row',
            [
                'label' => __( 'Last Row', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'justify',
                'options' => [
                    'justify' => __( 'Justify', 'kph-widgets-for-elementor' ),
                    'left' => __( 'Left', 'kph-widgets-for-elementor' ),
                    'center' => __( 'Center', 'kph-widgets-for-elementor' ),
                ],
                'condition' => [ 'gallery_layout' => 'justified' ],
            ]
        );

        $image_size_options = [
            'thumbnail' => __( 'Thumbnail', 'kph-widgets-for-elementor' ),
            'medium' => __( 'Medium', 'kph-widgets-for-elementor' ),
            'medium_large' => __( 'Medium Large', 'kph-widgets-for-elementor' ),
            'large' => __( 'Large', 'kph-widgets-for-elementor' ),
            'full' => __( 'Full', 'kph-widgets-for-elementor' ),
        ];

        foreach ( get_intermediate_image_sizes() as $size ) {
            if ( ! isset( $image_size_options[ $size ] ) ) {
                $image_size_options[ $size ] = ucwords( str_replace( [ '-', '_' ], ' ', $size ) );
            }
        }

        $this->add_control(
            'image_size',
            [
                'label' => __( 'Image Size', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'medium_large',
                'options' => $image_size_options,
            ]
        );

        $this->add_control(
            'caption_position',
            [
                'label' => __( 'Title & Caption', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'below',
                'options' => [
                    'below' => __( 'Below image', 'kph-widgets-for-elementor' ),
                    'overlay' => __( 'Hover overlay', 'kph-widgets-for-elementor' ),
                    'hidden' => __( 'Hidden', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'overlay_icon_show',
            [
                'label' => __( 'Overlay Icon', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'condition' => [ 'caption_position' => 'overlay' ],
            ]
        );

        $this->add_control(
            'overlay_icon',
            [
                'label' => __( 'Icon', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => [
                    'value' => 'eicon-zoom-in',
                    'library' => 'eicons',
                ],
                'condition' => [
                    'caption_position' => 'overlay',
                    'overlay_icon_show' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'lightbox_enable',
            [
                'label' => __( 'Lightbox', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'description' => __( 'Open images in a lightbox popup when clicked.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_filter_section',
            [
                'label' => __( 'Filters', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'show_filters',
            [
                'label' => __( 'Show Filter Tabs', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
                'description' => __( 'Tabs are built from the Filter Groups entered on each image.', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'all_filter_label',
            [
                'label' => __( '"All" Tab Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'All', 'kph-widgets-for-elementor' ),
                'condition' => [ 'show_filters' => 'yes' ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_image_style',
            [
                'label' => __( 'Image', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'image_height',
            [
                'label' => __( 'Image Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 80, 'max' => 700 ] ],
                'default' => [ 'size' => 220, 'unit' => 'px' ],
                'condition' => [ 'gallery_layout' => 'grid' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-item img' => 'height: {{SIZE}}{{UNIT}};',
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
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-item img' => 'object-fit: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-item img' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'image_shadow',
                'selector' => '{{WRAPPER}} .elementskey-gallery-item img',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_hover_style',
            [
                'label' => __( 'Hover', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'hover_scale',
            [
                'label' => __( 'Hover Scale', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ '' ],
                'range' => [ '' => [ 'min' => 1, 'max' => 1.5, 'step' => 0.01 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-item img' => 'transition: transform 0.3s ease;',
                    '{{WRAPPER}} .elementskey-gallery-item:hover img' => 'transform: scale({{SIZE}});',
                ],
            ]
        );

        $this->add_control(
            'hover_opacity',
            [
                'label' => __( 'Hover Opacity', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ '' ],
                'range' => [ '' => [ 'min' => 0.1, 'max' => 1, 'step' => 0.01 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-item img' => 'transition: opacity 0.3s ease;',
                    '{{WRAPPER}} .elementskey-gallery-item:hover img' => 'opacity: {{SIZE}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_overlay_style',
            [
                'label' => __( 'Overlay', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [ 'caption_position' => 'overlay' ],
            ]
        );

        $this->add_control(
            'overlay_background',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => 'rgba(15, 23, 42, 0.55)',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'overlay_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'default' => [
                    'top' => 16,
                    'right' => 16,
                    'bottom' => 16,
                    'left' => 16,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'overlay_align',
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
                    '{{WRAPPER}} .elementskey-gallery-overlay-text' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'overlay_valign',
            [
                'label' => __( 'Vertical Position', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'flex-end',
                'options' => [
                    'flex-start' => __( 'Top', 'kph-widgets-for-elementor' ),
                    'center' => __( 'Center', 'kph-widgets-for-elementor' ),
                    'flex-end' => __( 'Bottom', 'kph-widgets-for-elementor' ),
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'overlay_title_typography',
                'selector' => '{{WRAPPER}} .elementskey-gallery-overlay-title',
            ]
        );

        $this->add_control(
            'overlay_title_color',
            [
                'label' => __( 'Title Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay-title' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'overlay_caption_typography',
                'selector' => '{{WRAPPER}} .elementskey-gallery-overlay-caption',
            ]
        );

        $this->add_control(
            'overlay_caption_color',
            [
                'label' => __( 'Caption Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#e5e7eb',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay-caption' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'overlay_icon_color',
            [
                'label' => __( 'Icon Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'condition' => [ 'overlay_icon_show' => 'yes' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay-icon' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-gallery-overlay-icon svg' => 'fill: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'overlay_icon_size',
            [
                'label' => __( 'Icon Size', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 12, 'max' => 80 ] ],
                'default' => [ 'size' => 26, 'unit' => 'px' ],
                'condition' => [ 'overlay_icon_show' => 'yes' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-overlay-icon' => 'font-size: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .elementskey-gallery-overlay-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_caption_style',
            [
                'label' => __( 'Title & Caption', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'title_typography',
                'label' => __( 'Title Typography', 'kph-widgets-for-elementor' ),
                'selector' => '{{WRAPPER}} .elementskey-gallery-title',
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label' => __( 'Title Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#111827',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-title' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'caption_typography',
                'selector' => '{{WRAPPER}} .elementskey-gallery-caption',
            ]
        );

        $this->add_control(
            'caption_color',
            [
                'label' => __( 'Caption Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#6b7280',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-caption' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'caption_align',
            [
                'label' => __( 'Caption Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [ 'title' => __( 'Left', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
                    'center' => [ 'title' => __( 'Center', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
                    'right' => [ 'title' => __( 'Right', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-caption' => 'text-align: {{VALUE}};',
                    '{{WRAPPER}} .elementskey-gallery-title' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'caption_spacing',
            [
                'label' => __( 'Spacing Above Caption', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-caption' => 'margin-top: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_gallery_filter_style',
            [
                'label' => __( 'Filter Tabs', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [ 'show_filters' => 'yes' ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'filter_typography',
                'selector' => '{{WRAPPER}} .elementskey-gallery-filter-btn',
            ]
        );

        $this->add_control(
            'filter_align',
            [
                'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'center',
                'options' => [
                    'flex-start' => __( 'Left', 'kph-widgets-for-elementor' ),
                    'center' => __( 'Center', 'kph-widgets-for-elementor' ),
                    'flex-end' => __( 'Right', 'kph-widgets-for-elementor' ),
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filters' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'filter_gap',
            [
                'label' => __( 'Tab Gap', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
                'default' => [ 'size' => 8, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filters' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'filter_spacing',
            [
                'label' => __( 'Spacing Below Tabs', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
                'default' => [ 'size' => 20, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filters' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->start_controls_tabs( 'filter_tabs_style' );

        $this->start_controls_tab(
            'filter_tab_normal',
            [ 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) ]
        );

        $this->add_control(
            'filter_text_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#555555',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_background',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#f3f4f6',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab(
            'filter_tab_active',
            [ 'label' => __( 'Active', 'kph-widgets-for-elementor' ) ]
        );

        $this->add_control(
            'filter_active_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn.is-active' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_active_background',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn.is-active' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'filter_border',
                'selector' => '{{WRAPPER}} .elementskey-gallery-filter-btn',
            ]
        );

        $this->add_responsive_control(
            'filter_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
                'default' => [ 'size' => 30, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'filter_button_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em' ],
                'default' => [
                    'top' => 8,
                    'right' => 18,
                    'bottom' => 8,
                    'left' => 18,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-gallery-filter-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if ( empty( $settings['galleries'] ) ) {
            return;
        }

        $layout            = ! empty( $settings['gallery_layout'] ) ? $settings['gallery_layout'] : 'grid';
        $columns           = ! empty( $settings['columns'] ) ? $settings['columns'] : '3';
        $lightbox          = 'yes' === ( $settings['lightbox_enable'] ?? '' );
        $caption_position  = ! empty( $settings['caption_position'] ) ? $settings['caption_position'] : 'below';
        $image_size        = ! empty( $settings['image_size'] ) ? $settings['image_size'] : 'medium_large';
        $last_row          = ! empty( $settings['justified_last_row'] ) ? $settings['justified_last_row'] : 'justify';
        $show_filters      = 'yes' === ( $settings['show_filters'] ?? '' );
        $all_filter_label  = ! empty( $settings['all_filter_label'] ) ? $settings['all_filter_label'] : __( 'All', 'kph-widgets-for-elementor' );
        $overlay_icon_show = 'yes' === ( $settings['overlay_icon_show'] ?? '' );

        $groups = [];

        foreach ( $settings['galleries'] as $item ) {
            if ( empty( $item['gallery_group'] ) ) {
                continue;
            }

            foreach ( explode( ',', $item['gallery_group'] ) as $group ) {
                $group = trim( $group );

                if ( '' === $group ) {
                    continue;
                }

                $slug = sanitize_title( $group );

                if ( '' !== $slug && ! isset( $groups[ $slug ] ) ) {
                    $groups[ $slug ] = $group;
                }
            }
        }

        $grid_classes = [
            'elementskey-gallery-grid',
            'elementskey-gallery-columns-' . $columns,
            'is-layout-' . $layout,
        ];

        if ( $lightbox ) {
            $grid_classes[] = 'elementskey-gallery-lightbox';
        }
        ?>
        <div class="elementskey-gallery-widget">
            <?php if ( $show_filters && ! empty( $groups ) ) : ?>
                <div class="elementskey-gallery-filters" role="group" aria-label="<?php echo esc_attr__( 'Gallery filters', 'kph-widgets-for-elementor' ); ?>">
                    <button type="button" class="elementskey-gallery-filter-btn is-active" data-filter="*" aria-pressed="true">
                        <?php echo esc_html( $all_filter_label ); ?>
                    </button>
                    <?php foreach ( $groups as $slug => $label ) : ?>
                        <button type="button" class="elementskey-gallery-filter-btn" data-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="false">
                            <?php echo esc_html( $label ); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>"
                 data-layout="<?php echo esc_attr( $layout ); ?>"
                 data-last-row="<?php echo esc_attr( $last_row ); ?>"
                 data-caption-position="<?php echo esc_attr( $caption_position ); ?>">
                <?php foreach ( $settings['galleries'] as $item ) : ?>
                    <?php
                    $image_id  = ! empty( $item['gallery_image']['id'] ) ? $item['gallery_image']['id'] : '';
                    $image_url = ! empty( $item['gallery_image']['url'] ) ? $item['gallery_image']['url'] : '';
                    $title     = ! empty( $item['gallery_title'] ) ? $item['gallery_title'] : '';
                    $caption   = ! empty( $item['gallery_caption'] ) ? $item['gallery_caption'] : '';
                    $has_link  = ! empty( $item['gallery_link']['url'] );
                    $link_url  = $has_link ? $item['gallery_link']['url'] : '';
                    $full_url  = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : $image_url;
                    $alt       = '';
                    $ratio     = '';

                    if ( $image_id ) {
                        $alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );

                        $metadata = wp_get_attachment_metadata( $image_id );

                        if ( ! empty( $metadata['width'] ) && ! empty( $metadata['height'] ) ) {
                            $ratio = round( $metadata['width'] / $metadata['height'], 4 );
                        }
                    }

                    if ( '' === $alt ) {
                        $alt = $title ? $title : $caption;
                    }

                    $item_groups = [];

                    if ( ! empty( $item['gallery_group'] ) ) {
                        foreach ( explode( ',', $item['gallery_group'] ) as $group ) {
                            $group = trim( $group );

                            if ( '' !== $group ) {
                                $item_groups[] = sanitize_title( $group );
                            }
                        }
                    }

                    $link_classes = [ 'elementskey-gallery-link' ];
                    $link_attrs   = '';

                    if ( $has_link ) {
                        $link_attrs .= ' href="' . esc_url( $link_url ) . '"';
                        $link_attrs .= ' data-elementor-open-lightbox="no"';

                        if ( ! empty( $item['gallery_link']['is_external'] ) ) {
                            $link_attrs .= ' target="_blank"';
                        }

                        $rel = [];

                        if ( ! empty( $item['gallery_link']['nofollow'] ) ) {
                            $rel[] = 'nofollow';
                        }

                        if ( ! empty( $item['gallery_link']['is_external'] ) ) {
                            $rel[] = 'noopener';
                        }

                        if ( $rel ) {
                            $link_attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
                        }
                    } elseif ( $lightbox && $full_url ) {
                        $link_classes[] = 'elementskey-gallery-lightbox-link';
                        $link_attrs    .= ' href="' . esc_url( $full_url ) . '"';
                        $link_attrs    .= ' data-elementor-open-lightbox="no"';
                        $link_attrs    .= ' data-full="' . esc_url( $full_url ) . '"';
                        $link_attrs    .= ' data-title="' . esc_attr( $title ) . '"';
                        $link_attrs    .= ' data-caption="' . esc_attr( $caption ) . '"';
                    }

                    if ( 'overlay' === $caption_position && ( $title || $caption || ( $overlay_icon_show && ! empty( $settings['overlay_icon'] ) ) ) ) {
                        $link_classes[] = 'has-overlay';
                    }
                    ?>
                    <figure class="elementskey-gallery-item"
                            data-groups="<?php echo esc_attr( implode( ' ', array_unique( $item_groups ) ) ); ?>"
                            <?php if ( $ratio ) : ?>data-ratio="<?php echo esc_attr( $ratio ); ?>"<?php endif; ?>>
                        <?php if ( $has_link || ( $lightbox && $full_url ) ) : ?>
                            <a class="<?php echo esc_attr( implode( ' ', $link_classes ) ); ?>"<?php echo $link_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                        <?php else : ?>
                            <span class="<?php echo esc_attr( implode( ' ', $link_classes ) ); ?>">
                        <?php endif; ?>

                        <?php
                        if ( $image_id ) {
                            echo wp_get_attachment_image(
                                $image_id,
                                $image_size,
                                false,
                                [
                                    'loading' => 'lazy',
                                    'class'   => 'elementskey-gallery-image',
                                    'alt'     => $alt,
                                ]
                            );
                        } elseif ( $image_url ) {
                            echo '<img class="elementskey-gallery-image" src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
                        }
                        ?>

                        <?php if ( 'overlay' === $caption_position && ( $title || $caption || ( $overlay_icon_show && ! empty( $settings['overlay_icon'] ) ) ) ) : ?>
                            <span class="elementskey-gallery-overlay">
                                <?php if ( $overlay_icon_show && ! empty( $settings['overlay_icon'] ) ) : ?>
                                    <span class="elementskey-gallery-overlay-icon">
                                        <?php \Elementor\Icons_Manager::render_icon( $settings['overlay_icon'], [ 'aria-hidden' => 'true' ] ); ?>
                                    </span>
                                <?php endif; ?>
                                <span class="elementskey-gallery-overlay-text">
                                    <?php if ( $title ) : ?>
                                        <span class="elementskey-gallery-overlay-title"><?php echo esc_html( $title ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( $caption ) : ?>
                                        <span class="elementskey-gallery-overlay-caption"><?php echo esc_html( $caption ); ?></span>
                                    <?php endif; ?>
                                </span>
                            </span>
                        <?php endif; ?>

                        <?php if ( $has_link || ( $lightbox && $full_url ) ) : ?>
                            </a>
                        <?php else : ?>
                            </span>
                        <?php endif; ?>

                        <?php if ( 'below' === $caption_position && ( $title || $caption ) ) : ?>
                            <figcaption class="elementskey-gallery-caption">
                                <?php if ( $title ) : ?>
                                    <span class="elementskey-gallery-title"><?php echo esc_html( $title ); ?></span>
                                <?php endif; ?>
                                <?php if ( $caption ) : ?>
                                    <span class="elementskey-gallery-caption-text"><?php echo esc_html( $caption ); ?></span>
                                <?php endif; ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
}
