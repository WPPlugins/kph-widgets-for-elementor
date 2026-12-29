<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Shortcode_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_shortcode';
    }

    public function get_title() {
        return 'Shortcode';
    }

    public function get_icon() {
        return 'eicon-shortcode';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_shortcode_section',
            [
                'label' => __( 'Shortcode', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'shortcode',
            [
                'label' => __( 'Shortcode', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => '[gallery columns="3"]',
                'rows' => 3,
                'description' => __( 'Enter a WordPress shortcode, such as [contact-form-7 id="123"] or [gallery columns="3"].', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'shortcode_align',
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
                    '{{WRAPPER}} .elementskey-shortcode-widget' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_shortcode_style_section',
            [
                'label' => __( 'Style', 'kph-widgets-for-elementor' ),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $shortcode = $settings['shortcode'] ?? '';
        if ( ! is_string( $shortcode ) ) {
            return;
        }

        $shortcode = wp_strip_all_tags( $shortcode );
        if ( '' === $shortcode ) {
            return;
        }

        $form_tags = array_flip( [ 'form', 'input', 'textarea', 'select', 'option', 'optgroup', 'button', 'label', 'fieldset', 'legend' ] );
        $allowed_html = array_replace( wp_kses_allowed_html( 'post' ), array_intersect_key( elementskey_get_allowed_html(), $form_tags ) );
        ?>
        <div class="elementskey-shortcode-widget">
            <?php echo wp_kses( do_shortcode( $shortcode, true ), $allowed_html ); ?>
        </div>
        <?php
    }
}
