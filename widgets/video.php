<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Video_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_video';
    }

    public function get_title() {
        return 'Video';
    }

    public function get_icon() {
        return 'eicon-youtube';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_video_section',
            [
                'label' => __( 'Video', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'video_source',
            [
                'label' => __( 'Source', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'youtube',
                'options' => [
                    'youtube' => __( 'YouTube', 'kph-widgets-for-elementor' ),
                    'vimeo' => __( 'Vimeo', 'kph-widgets-for-elementor' ),
                    'self_hosted' => __( 'Self Hosted', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'youtube_url',
            [
                'label' => __( 'YouTube URL', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://www.youtube.com/watch?v=VIDEO_ID',
                'description' => 'Paste your YouTube video URL.',
                'condition' => [ 'video_source' => 'youtube' ],
            ]
        );

        $this->add_control(
            'vimeo_url',
            [
                'label' => __( 'Vimeo URL', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://vimeo.com/VIDEO_ID',
                'description' => 'Paste your Vimeo video URL.',
                'condition' => [ 'video_source' => 'vimeo' ],
            ]
        );

        $this->add_control(
            'self_url',
            [
                'label' => __( 'Video File URL (mp4 / webm / ogg)', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => 'https://example.com/video.mp4',
                'condition' => [ 'video_source' => 'self_hosted' ],
            ]
        );

        $this->add_control(
            'poster',
            [
                'label' => __( 'Poster Image', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::MEDIA,
                'condition' => [ 'video_source' => 'self_hosted' ],
            ]
        );

        $this->add_control(
            'aspect_ratio',
            [
                'label' => __( 'Aspect Ratio', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '16-9',
                'options' => [
                    '16-9' => '16:9',
                    '4-3' => '4:3',
                    '3-2' => '3:2',
                    'custom' => __( 'Custom Height', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'custom_height',
            [
                'label' => __( 'Height', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 120, 'max' => 900 ] ],
                'default' => [ 'size' => 420, 'unit' => 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-video-wrapper' => 'height: {{SIZE}}{{UNIT}};',
                ],
                'condition' => [ 'aspect_ratio' => 'custom' ],
            ]
        );

        $this->end_controls_section();

        // Player Settings
        $this->start_controls_section(
            'elementskey_video_settings_section',
            [
                'label' => __( 'Player Settings', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label' => __( 'Autoplay', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
            ]
        );

        $this->add_control(
            'mute',
            [
                'label' => __( 'Mute', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
            ]
        );

        $this->add_control(
            'loop',
            [
                'label' => __( 'Loop', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
            ]
        );

        $this->add_control(
            'show_controls',
            [
                'label' => __( 'Show Player Controls', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // Style
        $this->start_controls_section(
            'elementskey_video_style_section',
            [
                'label' => __( 'Style', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'video_width',
            [
                'label' => __( 'Width', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px', '%' ],
                'range' => [ 'px' => [ 'min' => 100, 'max' => 1200 ], '%' => [ 'min' => 10, 'max' => 100 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-video-wrapper' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'video_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 100 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-video-widget' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'video_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 0,
                    'right' => 0,
                    'bottom' => 0,
                    'left' => 0,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-video-wrapper' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '{{WRAPPER}} .elementskey-video-wrapper iframe, {{WRAPPER}} .elementskey-video-wrapper video' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'video_border',
                'selector' => '{{WRAPPER}} .elementskey-video-wrapper',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'video_shadow',
                'selector' => '{{WRAPPER}} .elementskey-video-wrapper',
            ]
        );

        $this->add_responsive_control(
            'video_align',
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
                    '{{WRAPPER}}' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    private function get_youtube_id( $url ) {
        $patterns = [
            '~youtube\.com/watch\?v=([\w-]+)~',
            '~youtu\.be/([\w-]+)~',
            '~youtube\.com/embed/([\w-]+)~',
            '~youtube\.com/shorts/([\w-]+)~',
        ];
        foreach ( $patterns as $pattern ) {
            if ( preg_match( $pattern, $url, $m ) ) {
                return $m[1];
            }
        }
        return '';
    }

    private function get_vimeo_id( $url ) {
        if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
            return $m[1];
        }
        return '';
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $source   = $settings['video_source'];

        $autoplay   = ( 'yes' === $settings['autoplay'] );
        $mute       = ( 'yes' === $settings['mute'] );
        $loop       = ( 'yes' === $settings['loop'] );
        $controls   = ( 'yes' === $settings['show_controls'] );
        $ratio      = ! empty( $settings['aspect_ratio'] ) ? $settings['aspect_ratio'] : '16-9';

        $ratio_class = 'elementskey-video-ratio-16-9';
        if ( '4-3' === $ratio ) { $ratio_class = 'elementskey-video-ratio-4-3'; }
        elseif ( '3-2' === $ratio ) { $ratio_class = 'elementskey-video-ratio-3-2'; }
        elseif ( 'custom' === $ratio ) { $ratio_class = 'elementskey-video-ratio-custom'; }
        ?>
        <div class="elementskey-video-widget">
            <div class="elementskey-video-wrapper <?php echo esc_attr( $ratio_class ); ?>">
                <?php if ( 'youtube' === $source ) : ?>
                    <?php
                    $youtube_url = ! empty( $settings['youtube_url']['url'] ) ? $settings['youtube_url']['url'] : '';
                    $video_id    = $this->get_youtube_id( $youtube_url );
                    if ( $video_id ) :
                        $params = [
                            'playsinline' => 1,
                        ];
                        if ( $autoplay ) { $params['autoplay'] = 1; }
                        if ( $mute ) { $params['mute'] = 1; }
                        if ( $loop ) { $params['loop'] = 1; }
                        if ( ! $controls ) { $params['controls'] = 0; }
                        $embed_url = 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $video_id ) . '?' . http_build_query( $params, '', '&' );
                        ?>
                        <iframe src="<?php echo esc_url( $embed_url ); ?>"
                                title="YouTube video player" frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                    <?php else : ?>
                        <div class="elementskey-loop-grid-empty"><?php esc_html_e( 'Invalid YouTube URL.', 'kph-widgets-for-elementor' ); ?></div>
                    <?php endif; ?>
                <?php elseif ( 'vimeo' === $source ) : ?>
                    <?php
                    $vimeo_url = ! empty( $settings['vimeo_url']['url'] ) ? $settings['vimeo_url']['url'] : '';
                    $video_id  = $this->get_vimeo_id( $vimeo_url );
                    if ( $video_id ) :
                        $params = [];
                        if ( $autoplay ) { $params['autoplay'] = 1; }
                        if ( $mute ) { $params['muted'] = 1; }
                        if ( $loop ) { $params['loop'] = 1; }
                        if ( ! $controls ) { $params['controls'] = 0; }
                        $embed_url = 'https://player.vimeo.com/video/' . rawurlencode( $video_id ) . ( $params ? '?' . http_build_query( $params, '', '&' ) : '' );
                        ?>
                        <iframe src="<?php echo esc_url( $embed_url ); ?>"
                                frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
                    <?php else : ?>
                        <div class="elementskey-loop-grid-empty"><?php esc_html_e( 'Invalid Vimeo URL.', 'kph-widgets-for-elementor' ); ?></div>
                    <?php endif; ?>
                <?php elseif ( 'self_hosted' === $source ) : ?>
                    <?php
                    $video_url = ! empty( $settings['self_url']['url'] ) ? $settings['self_url']['url'] : '';
                    if ( $video_url ) :
                        $poster = ! empty( $settings['poster']['url'] ) ? $settings['poster']['url'] : '';
                        ?>
                        <video playsinline<?php echo $autoplay ? ' autoplay' : ''; ?><?php echo $mute ? ' muted' : ''; ?><?php echo $loop ? ' loop' : ''; ?><?php echo $controls ? ' controls' : ''; ?><?php if ( $poster ) : ?> poster="<?php echo esc_url( $poster ); ?>"<?php endif; ?>>
                            <source src="<?php echo esc_url( $video_url ); ?>" type="video/mp4">
                            <?php esc_html_e( 'Your browser does not support the video tag.', 'kph-widgets-for-elementor' ); ?>
                        </video>
                    <?php else : ?>
                        <div class="elementskey-loop-grid-empty"><?php esc_html_e( 'No video file selected.', 'kph-widgets-for-elementor' ); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
