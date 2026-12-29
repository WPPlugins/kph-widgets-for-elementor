<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Archive_Title_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_archive_title';
    }

    public function get_title() {
        return 'Archive Title';
    }

    public function get_icon() {
        return 'eicon-archive-title';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_archive_title_section',
            [
                'label' => __( 'Archive Title', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'archive_title_tag',
            [
                'label' => __( 'HTML Tag', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'h1',
                'options' => [
                    'h1' => 'H1',
                    'h2' => 'H2',
                    'h3' => 'H3',
                    'h4' => 'H4',
                    'h5' => 'H5',
                    'h6' => 'H6',
                    'p' => 'P',
                    'div' => 'DIV',
                ],
            ]
        );

        $this->add_control(
            'archive_title_fallback',
            [
                'label' => __( 'Fallback Text (non-archive pages)', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Archives', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_archive_title_style',
            [
                'label' => __( 'Title', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'archive_title_typography',
                'selector' => '{{WRAPPER}} .elementskey-archive-title',
            ]
        );

        $this->add_control(
            'archive_title_color',
            [
                'label' => __( 'Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-archive-title' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Text_Shadow::get_type(),
            [
                'name' => 'title_shadow',
                'selector' => '{{WRAPPER}} .elementskey-archive-title',
            ]
        );

        $this->add_responsive_control(
            'archive_title_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-archive-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'archive_title_align',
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
                    '{{WRAPPER}} .elementskey-archive-title' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $tag = ! empty( $settings['archive_title_tag'] ) ? $settings['archive_title_tag'] : 'h1';
        if ( ! in_array( $tag, [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ], true ) ) {
            $tag = 'h1';
        }

        $search = elementskey_search_context_term();
        if ( null !== $search ) {
            $title = '' === $search
                ? esc_html__( 'Search Results', 'kph-widgets-for-elementor' )
                : sprintf( /* translators: %s: search query. */ esc_html__( 'Search Results for “%s”', 'kph-widgets-for-elementor' ), $search );
        } elseif ( function_exists( 'woocommerce_page_title' ) && ( is_shop() || is_product_taxonomy() ) ) {
            $title = woocommerce_page_title( false );
        } else {
            $title = is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : ( ! empty( $settings['archive_title_fallback'] ) ? $settings['archive_title_fallback'] : 'Archives' );
        }
        ?>
        <<?php echo esc_attr( $tag ); ?> class="elementskey-archive-title">
            <?php echo esc_html( $title ); ?>
        </<?php echo esc_attr( $tag ); ?>>
        <?php
    }
}
