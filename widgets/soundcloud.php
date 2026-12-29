<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Sound_Cloud_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_soundcloud';
    }

    public function get_title() {
        return 'SoundCloud';
    }

    public function get_icon() {
        return 'eicon-headphones';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_soundcloud_section',
            [
                'label' => __( 'SoundCloud', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'soundcloud_url',
            [
                'label' => __( 'Track URL', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://soundcloud.com/artist/track',
            ]
        );

        $this->add_control(
            'sc_visual',
            [
                'label' => __( 'Visual Player', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'description' => 'Show the large visual player with artwork.',
            ]
        );

        $this->add_control(
            'sc_autoplay',
            [
                'label' => __( 'Autoplay', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
            ]
        );

        $this->add_control(
            'sc_comments',
            [
                'label' => __( 'Show Comments', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_responsive_control(
            'sc_height',
            [
                'label' => __( 'Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 100, 'max' => 800 ] ],
                'default' => [ 'size' => 200, 'unit' => 'px' ],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_soundcloud_style',
            [
                'label' => __( 'Style', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'sc_align',
            [
                'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [ 'title' => __( 'Left', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-left' ],
                    'center' => [ 'title' => __( 'Center', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-center' ],
                    'right' => [ 'title' => __( 'Right', 'kph-widgets-for-elementor' ), 'icon' => 'eicon-text-align-right' ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-soundcloud-widget' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'sc_max_width',
            [
                'label' => __( 'Max Width', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px', '%' ],
                'range' => [ 'px' => [ 'min' => 200, 'max' => 1600 ], '%' => [ 'min' => 20, 'max' => 100 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-soundcloud-embed' => 'max-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'sc_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-soundcloud-embed iframe' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $track_url = ! empty( $settings['soundcloud_url']['url'] ) ? $settings['soundcloud_url']['url'] : '';
        if ( '' === $track_url ) {
            return;
        }

        $host = strtolower( (string) wp_parse_url( $track_url, PHP_URL_HOST ) );
        $scheme = strtolower( (string) wp_parse_url( $track_url, PHP_URL_SCHEME ) );
        if ( ! in_array( $scheme, [ 'http', 'https' ], true ) || ( 'soundcloud.com' !== $host && '.soundcloud.com' !== substr( $host, -15 ) ) ) {
            ?>
            <div class="elementskey-loop-grid-empty">Invalid SoundCloud URL.</div>
            <?php
            return;
        }

        $visual   = ( 'yes' === $settings['sc_visual'] );
        $autoplay = ( 'yes' === $settings['sc_autoplay'] );
        $comments = ( 'yes' === $settings['sc_comments'] );
        $height   = ! empty( $settings['sc_height']['size'] ) ? (int) $settings['sc_height']['size'] : ( $visual ? 450 : 200 );

        $embed_url = add_query_arg(
            [
                'url' => rawurlencode( $track_url ),
                'visual' => $visual ? 'true' : 'false',
                'auto_play' => $autoplay ? 'true' : 'false',
                'show_comments' => $comments ? 'true' : 'false',
                'color' => '#4361ee',
            ],
            'https://w.soundcloud.com/player/'
        );

        $embed_classes = [ 'elementskey-soundcloud-embed' ];
        if ( $visual ) {
            $embed_classes[] = 'is-visual';
        }
        ?>
        <div class="elementskey-soundcloud-widget">
            <div class="<?php echo esc_attr( implode( ' ', $embed_classes ) ); ?>">
                <iframe src="<?php echo esc_url( $embed_url ); ?>"
                        width="100%"
                        height="<?php echo esc_attr( $height ); ?>"
                        scrolling="no"
                        frameborder="no"
                        allow="autoplay"
                        title="SoundCloud player"
                        loading="lazy"></iframe>
            </div>
        </div>
        <?php
    }
}
