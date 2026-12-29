<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use ElementsKey\Framework\Elementor\GlobalComponents;

class ELEMENTSKEY_Template_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_template';
    }

    public function get_title() {
        return 'Template';
    }

    public function get_icon() {
        return 'eicon-document-file';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function is_dynamic_content(): bool {
        return true;
    }

    protected function get_templates() {
        static $templates = null;

        if ( null !== $templates ) {
            return $templates;
        }

        $templates = [];

        $args = [
            'post_type'      => 'elementor_library',
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => 100,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        $items = get_posts( $args );

        foreach ( $items as $item ) {
            $type = get_post_meta( $item->ID, '_elementor_template_type', true );
            $templates[ $item->ID ] = $item->post_title . ( $type ? ' (' . $type . ')' : '' );
        }

        return $templates;
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_template_section',
            [
                'label' => __( 'Template', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'template_id',
            [
                'label' => __( 'Select Template', 'kph-widgets-for-elementor' ),
                'type' => Controls_Manager::SELECT,
                'options' => $this->get_templates(),
            ]
        );

        $this->add_control(
            'elementskey_template_global',
            [
                'label' => __( 'Global Component', 'kph-widgets-for-elementor' ),
                'type' => Controls_Manager::SWITCHER,
                'description' => __( 'Use this template as a linked component with editable overrides for this instance.', 'kph-widgets-for-elementor' ),
            ]
        );

        $override = new Repeater();
        $override->add_control( 'slot', [
            'label' => __( 'Slot Name', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::TEXT,
            'placeholder' => 'hero-title',
            'description' => __( 'Match the slot name on the source widget under Advanced → KPH Component Slot.', 'kph-widgets-for-elementor' ),
        ] );
        $override->add_control( 'type', [
            'label' => __( 'Replace', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::SELECT,
            'default' => 'text',
            'options' => [
                'text' => __( 'Text', 'kph-widgets-for-elementor' ),
                'description' => __( 'Description', 'kph-widgets-for-elementor' ),
                'image' => __( 'Image', 'kph-widgets-for-elementor' ),
                'link' => __( 'Link', 'kph-widgets-for-elementor' ),
            ],
        ] );
        $override->add_control( 'text', [
            'label' => __( 'Replacement Text', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::TEXTAREA,
            'condition' => [ 'type' => [ 'text', 'description' ] ],
        ] );
        $override->add_control( 'image', [
            'label' => __( 'Replacement Image', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::MEDIA,
            'condition' => [ 'type' => 'image' ],
        ] );
        $override->add_control( 'link', [
            'label' => __( 'Replacement Link', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::URL,
            'options' => [ 'url', 'is_external', 'nofollow' ],
            'condition' => [ 'type' => 'link' ],
        ] );

        $condition = [ 'elementskey_template_global' => 'yes', 'template_id!' => '' ];
        $this->add_control( GlobalComponents::OVERRIDES, [
            'label' => __( 'Instance Overrides', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::REPEATER,
            'fields' => $override->get_controls(),
            'title_field' => '{{{ _.escape(slot || type) }}}',
            'description' => __( 'Add one override per slot and field. An empty replacement clears that field.', 'kph-widgets-for-elementor' ),
            'condition' => $condition,
        ] );
        $this->add_control( 'elementskey_template_unlink', [
            'label' => __( 'Unlink from Source', 'kph-widgets-for-elementor' ),
            'type' => Controls_Manager::BUTTON,
            'text' => __( 'Make Local Copy', 'kph-widgets-for-elementor' ),
            'description' => __( 'Replace this linked instance with editable Elementor elements. Save the page to publish the local copy.', 'kph-widgets-for-elementor' ),
            'condition' => $condition,
        ] );

        foreach ( [ 'title', 'image', 'link', 'component' ] as $setting ) {
            $key = 'component' === $setting ? 'elementskey_template_component' : 'elementskey_template_override_' . $setting;
            $this->add_control( $key, [ 'type' => Controls_Manager::HIDDEN ] );
        }
        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_template_style_section',
            [
                'label' => __( 'Style', 'kph-widgets-for-elementor' ),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $template_id = ! empty( $settings['template_id'] ) ? absint( $settings['template_id'] ) : 0;
        $is_global = 'yes' === ( $settings['elementskey_template_global'] ?? '' );
        $content = $template_id ? GlobalComponents::render( $template_id, $settings ) : '';

        if ( '' === $content ) {
            ?>
            <div class="elementskey-loop-grid-empty">
                <?php if ( $is_global && $template_id ) : ?>
                    <?php esc_html_e( 'This component is unavailable.', 'kph-widgets-for-elementor' ); ?>
                <?php else : ?>
                    <?php esc_html_e( 'Select a template to display.', 'kph-widgets-for-elementor' ); ?>
                <?php endif; ?>
            </div>
            <?php
            return;
        }
        ?>
        <div class="elementskey-template-widget<?php echo $is_global ? ' elementskey-template-global' : ''; ?>">
            <?php echo wp_kses( $content, elementskey_get_allowed_html() ); ?>
        </div>
        <?php
    }
}

