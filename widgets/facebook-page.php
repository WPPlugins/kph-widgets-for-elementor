<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Facebook_Page_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_facebook_page';
    }

    public function get_title() {
        return 'Facebook Page';
    }

    public function get_icon() {
        return 'eicon-fb-feed';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_fb_page_content',
            [
                'label' => __( 'Facebook Page', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'url',
            [
                'label' => __( 'Page URL', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'https://www.facebook.com/facebook',
            ]
        );

        $this->add_control(
            'tabs',
            [
                'label' => __( 'Tabs', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'default' => [ 'timeline' ],
                'options' => [
                    'timeline' => __( 'Timeline', 'kph-widgets-for-elementor' ),
                    'events' => __( 'Events', 'kph-widgets-for-elementor' ),
                    'messages' => __( 'Messages', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'height',
            [
                'label' => __( 'Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 70, 'max' => 1000 ] ],
                'default' => [ 'size' => 500, 'unit' => 'px' ],
            ]
        );

        $this->add_control(
            'small_header',
            [
                'label' => __( 'Small Header', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'no',
            ]
        );

        $this->add_control(
            'hide_cover',
            [
                'label' => __( 'Hide Cover Photo', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'no',
            ]
        );

        $this->add_control(
            'hide_cta',
            [
                'label' => __( 'Hide CTA Button', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'no',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_fb_page_style',
            [
                'label' => __( 'Wrap', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'wrap_align',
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
                    '{{WRAPPER}} .elementskey-facebook-page' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'wrap_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-facebook-page' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'wrap_border',
                'selector' => '{{WRAPPER}} .elementskey-facebook-page',
            ]
        );

        $this->add_responsive_control(
            'wrap_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-facebook-page' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $url = esc_url( $settings['url'] ?? '', [ 'http', 'https' ] );
        if ( '' === $url ) {
            return;
        }

        $height = ! empty( $settings['height']['size'] ) ? (int) $settings['height']['size'] : 500;

        $tabs = ! empty( $settings['tabs'] ) ? (array) $settings['tabs'] : [];

        $tabs_attr    = implode( ', ', $tabs );
        $small_header = ( 'yes' === $settings['small_header'] ) ? 'true' : 'false';
        $hide_cover   = ( 'yes' === $settings['hide_cover'] ) ? 'true' : 'false';
        $hide_cta     = ( 'yes' === $settings['hide_cta'] ) ? 'true' : 'false';

        $this->maybe_render_fb_sdk();
        ?>
        <div class="elementskey-facebook-page">
            <div class="fb-page"
                data-href="<?php echo esc_url( $url ); ?>"
                data-tabs="<?php echo esc_attr( $tabs_attr ); ?>"
                data-height="<?php echo esc_attr( $height ); ?>"
                data-small-header="<?php echo esc_attr( $small_header ); ?>"
                data-hide-cover="<?php echo esc_attr( $hide_cover ); ?>"
                data-hide-cta="<?php echo esc_attr( $hide_cta ); ?>"
                data-show-facepile="true">
            </div>
        </div>
        <?php
    }

    private function maybe_render_fb_sdk() {
        elementskey_maybe_print_fb_sdk( 'v25.0' );
    }
}

