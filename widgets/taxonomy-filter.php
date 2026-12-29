<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Taxonomy_Filter_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_taxonomy_filter';
    }

    public function get_title() {
        return 'Taxonomy Filter';
    }

    public function get_icon() {
        return 'eicon-filter';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_taxonomy_filter_section',
            [
                'label' => __( 'Taxonomy Filter', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'filter_mode',
            [
                'label' => esc_html__( 'Filter Mode', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'archive',
                'options' => [
                    'archive' => esc_html__( 'Link to Term Archives', 'kph-widgets-for-elementor' ),
                    'loop' => esc_html__( 'Filter a Loop Grid on This Page', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'filter_target',
            [
                'label' => esc_html__( 'Target Loop Filter ID', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'news',
                'description' => esc_html__( 'Enter the Loop Filter ID from the target Loop Grid.', 'kph-widgets-for-elementor' ),
                'condition' => [ 'filter_mode' => 'loop' ],
            ]
        );

        $this->add_control(
            'filter_taxonomy',
            [
                'label' => __( 'Taxonomy', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => elementskey_widget_taxonomies(),
                'default' => 'category',
            ]
        );

        $this->add_control(
            'filter_layout',
            [
                'label' => __( 'Layout', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'buttons',
                'options' => [
                    'buttons' => __( 'Buttons', 'kph-widgets-for-elementor' ),
                    'dropdown' => __( 'Dropdown', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $this->add_control(
            'filter_multiple',
            [
                'label' => esc_html__( 'Allow Multiple Selections', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'condition' => [ 'filter_mode' => 'loop', 'filter_layout' => 'buttons' ],
            ]
        );

        $this->add_control(
            'filter_match',
            [
                'label' => esc_html__( 'Match Selected Terms', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'or',
                'options' => [
                    'or' => esc_html__( 'Any (OR)', 'kph-widgets-for-elementor' ),
                    'and' => esc_html__( 'All (AND)', 'kph-widgets-for-elementor' ),
                ],
                'condition' => [ 'filter_mode' => 'loop', 'filter_layout' => 'buttons', 'filter_multiple' => 'yes' ],
            ]
        );

        $this->add_control(
            'filter_show_count',
            [
                'label' => __( 'Show Term Count', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'filter_all_label',
            [
                'label' => '"All" Label',
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'All', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_taxonomy_filter_style',
            [
                'label' => __( 'Style', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'filter_active_bg',
            [
                'label' => __( 'Active Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter .is-active' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_active_color',
            [
                'label' => __( 'Active Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter .is-active' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter a' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_hover_color',
            [
                'label' => __( 'Hover Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter a:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'filter_hover_bg',
            [
                'label' => __( 'Hover Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter a:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'select_border_color',
            [
                'label' => __( 'Select Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#d1d5db',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter-select' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'filter_typography',
                'selector' => '{{WRAPPER}} .elementskey-tax-filter a',
            ]
        );

        $this->add_responsive_control(
            'filter_padding',
            [
                'label' => __( 'Item Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'filter_border',
                'selector' => '{{WRAPPER}} .elementskey-tax-filter',
            ]
        );

        $this->add_responsive_control(
            'filter_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '{{WRAPPER}} .elementskey-tax-filter a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'filter_gap',
            [
                'label' => __( 'Item Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 30 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-tax-filter a' => 'margin-right: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $taxonomy = ! empty( $settings['filter_taxonomy'] ) ? $settings['filter_taxonomy'] : 'category';
        if ( 'loop' === ( $settings['filter_mode'] ?? 'archive' ) ) {
            $this->render_loop_filter( $settings, $taxonomy );
            return;
        }


        $terms = get_terms( [
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
        ] );

        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            ?>
            <div class="elementskey-loop-grid-empty">No terms found for this taxonomy.</div>
            <?php
            return;
        }

        $all_label = ! empty( $settings['filter_all_label'] ) ? $settings['filter_all_label'] : 'All';
        $current   = get_queried_object();
        $current_id = ( $current instanceof \WP_Term ) ? $current->term_id : 0;

        if ( 'dropdown' === $settings['filter_layout'] ) {
            ?>
            <div class="elementskey-tax-filter elementskey-tax-filter-dropdown">
                <select class="elementskey-tax-filter-select" onchange="if (this.value) location.href=this.value;">
                    <option value="<?php echo esc_url( get_post_type_archive_link( 'post' ) ?: home_url( '/' ) ); ?>"><?php echo esc_html( $all_label ); ?></option>
                    <?php foreach ( $terms as $term ) : ?>
                        <option value="<?php echo esc_url( get_term_link( $term ) ); ?>" <?php selected( $current_id, $term->term_id ); ?>>
                            <?php echo esc_html( $term->name ); ?>
                            <?php if ( 'yes' === $settings['filter_show_count'] ) : ?>
                                (<?php echo esc_html( $term->count ); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php
            return;
        }
        ?>
        <div class="elementskey-tax-filter">
            <a class="elementskey-tax-filter-item<?php echo 0 === $current_id ? ' is-active' : ''; ?>"
               href="<?php echo esc_url( get_post_type_archive_link( 'post' ) ?: home_url( '/' ) ); ?>">
                <?php echo esc_html( $all_label ); ?>
            </a>
            <?php foreach ( $terms as $term ) : ?>
                <a class="elementskey-tax-filter-item<?php echo $current_id === $term->term_id ? ' is-active' : ''; ?>"
                   href="<?php echo esc_url( get_term_link( $term ) ); ?>">
                    <?php echo esc_html( $term->name ); ?>
                    <?php if ( 'yes' === $settings['filter_show_count'] ) : ?>
                        <span class="elementskey-tax-filter-count">(<?php echo esc_html( $term->count ); ?>)</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
    }

    private function render_loop_filter( array $settings, $taxonomy ) {
        $grid_id = sanitize_key( $settings['filter_target'] ?? '' );
        if ( ! $grid_id ) {
            if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
                echo esc_html__( 'Enter the Loop Filter ID from the target grid.', 'kph-widgets-for-elementor' );
            }
            return;
        }

        $tax = get_taxonomy( $taxonomy );
        if ( ! $tax || ! $tax->public ) {
            return;
        }

        $terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false ] );
        if ( is_wp_error( $terms ) || ! $terms ) {
            return;
        }

        wp_enqueue_script( 'elementskey-loop-filters' );
        $dropdown = 'dropdown' === ( $settings['filter_layout'] ?? 'buttons' );
        $multiple = ! $dropdown && 'yes' === ( $settings['filter_multiple'] ?? '' );
        $match    = $multiple ? ( ( $settings['filter_match'] ?? 'or' ) === 'and' ? 'and' : 'or' ) : 'single';
        $filters  = elementskey_loop_filters( $grid_id );
        $selected = [];
        if ( isset( $filters[ $taxonomy ] ) ) {
            $selected = array_map( 'absint', explode( ',', str_replace( 'and:', '', $filters[ $taxonomy ] ) ) );
        }
        $show_count = 'yes' === ( $settings['filter_show_count'] ?? 'yes' );
        $choices = [ (object) [
            'term_id' => 0,
            'name' => ( $settings['filter_all_label'] ?? '' ) ?: esc_html__( 'All', 'kph-widgets-for-elementor' ),
        ] ];
        $choices = array_merge( $choices, $terms );
        ?>
        <div class="elementskey-tax-filter<?php echo $dropdown ? ' elementskey-tax-filter-dropdown' : ''; ?>"
             role="group" aria-label="<?php echo esc_attr( $tax->labels->name ); ?>"
             data-kph-loop-filter="<?php echo esc_attr( $grid_id ); ?>"
             data-kph-loop-filter-id="<?php echo esc_attr( $this->get_id() ); ?>"
             data-kph-loop-taxonomy="<?php echo esc_attr( $taxonomy ); ?>"
             data-kph-loop-match="<?php echo esc_attr( $match ); ?>">
            <?php if ( $dropdown ) : ?>
                <select class="elementskey-tax-filter-select" aria-label="<?php echo esc_attr( $tax->labels->name ); ?>" aria-controls="<?php echo esc_attr( 'kph-loop-' . $grid_id ); ?>">
            <?php endif; ?>
            <?php foreach ( $choices as $term ) : ?>
                <?php
                $id = (int) $term->term_id;
                $active = $id ? in_array( $id, $selected, true ) : ! $selected;
                $next = [];
                if ( $id ) {
                    if ( $multiple ) {
                        $next = $active ? array_diff( $selected, [ $id ] ) : array_merge( $selected, [ $id ] );
                    } else {
                        $next = [ $id ];
                    }
                }

                $target_filters = $filters;
                unset( $target_filters[ $taxonomy ] );
                if ( $next ) {
                    $target_filters[ $taxonomy ] = ( 'and' === $match ? 'and:' : '' ) . implode( ',', $next );
                }
                $url = add_query_arg( [
                    'kph_filter_' . $grid_id => $target_filters ?: false,
                    'kph_grid_page_' . $grid_id => false,
                ] );
                $label = $term->name . ( $id && $show_count ? ' (' . $term->count . ')' : '' );
                ?>
                <?php if ( $dropdown ) : ?>
                    <option value="<?php echo esc_url( $url ); ?>" data-kph-loop-term="<?php echo esc_attr( $id ); ?>" <?php selected( $active ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php else : ?>
                    <a class="elementskey-tax-filter-item<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"
                       data-kph-loop-term="<?php echo esc_attr( $id ); ?>" aria-controls="<?php echo esc_attr( 'kph-loop-' . $grid_id ); ?>"
                        <?php if ( $multiple ) : ?>
                            role="button" aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"
                        <?php elseif ( $active ) : ?>
                            aria-current="true"
                        <?php endif; ?>>
                        <?php echo esc_html( $term->name ); ?>
                        <?php if ( $id && $show_count ) : ?>
                            <span class="elementskey-tax-filter-count">(<?php echo esc_html( $term->count ); ?>)</span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ( $dropdown ) : ?>
                </select>
            <?php endif; ?>
        </div>
        <?php
    }
}

