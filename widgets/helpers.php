<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

/**
 * Shared helpers for ElementsKey content widgets (Loop Grid, Loop Carousel, Posts, Portfolio).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Search phrase for the current page, or for the Search template open in the editor.
 *
 * @return string|null Unescaped phrase, or null outside a search context.
 */
function elementskey_search_context_term() {
    if ( is_search() ) {
        return get_search_query( false );
    }

    $elementor = \Elementor\Plugin::$instance;
    if ( ! $elementor->editor->is_edit_mode() && ! $elementor->preview->is_preview_mode() ) {
        return null;
    }

    $document = $elementor->documents->get_current();
    if ( ! $document || 'search' !== get_post_meta( $document->get_main_id(), '_elementskey_hf_template_type', true ) ) {
        return null;
    }

    return trim( (string) $document->get_settings( 'search_preview_term' ) );
}

/**
 * Build WP_Query args from widget settings.
 *
 * @param array $settings Widget settings.
 * @return array Query args.
 */
function elementskey_widget_query_args( $settings ) {
    $args = [
        'post_type'           => ! empty( $settings['post_type'] ) ? $settings['post_type'] : 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => ! empty( $settings['posts_per_page'] ) ? absint( $settings['posts_per_page'] ) : 6,
        'orderby'             => ! empty( $settings['orderby'] ) ? $settings['orderby'] : 'date',
        'order'               => ! empty( $settings['order'] ) ? $settings['order'] : 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => ( empty( $settings['pagination_type'] ) || 'none' === $settings['pagination_type'] )
            && ( empty( $settings['enable_pagination'] ) || 'yes' !== $settings['enable_pagination'] ),
    ];

    if ( ! empty( $settings['exclude_ids'] ) ) {
        $args['post__not_in'] = array_map( 'intval', (array) $settings['exclude_ids'] ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Intentional "Exclude posts" widget setting.
    }

    if ( ! empty( $settings['offset'] ) ) {
        $args['offset'] = absint( $settings['offset'] );
    }

    $tax_query = [];

    if ( ! empty( $settings['include_cats'] ) && is_array( $settings['include_cats'] ) ) {
        $cats = array_filter( array_map( 'intval', $settings['include_cats'] ) );
        if ( $cats ) {
            $tax_query[] = [
                'taxonomy' => 'category',
                'field'    => 'term_id',
                'terms'    => $cats,
            ];
        }
    }

    if ( ! empty( $settings['include_tags'] ) && is_array( $settings['include_tags'] ) ) {
        $tags = array_filter( array_map( 'intval', $settings['include_tags'] ) );
        if ( $tags ) {
            $tax_query[] = [
                'taxonomy' => 'post_tag',
                'field'    => 'term_id',
                'terms'    => $tags,
            ];
        }
    }

    if ( ! empty( $settings['exclude_cats'] ) && is_array( $settings['exclude_cats'] ) ) {
        $excats = array_filter( array_map( 'intval', $settings['exclude_cats'] ) );
        if ( $excats ) {
            $tax_query[] = [
                'taxonomy' => 'category',
                'field'    => 'term_id',
                'terms'    => $excats,
                'operator' => 'NOT IN',
            ];
        }
    }

    if ( count( $tax_query ) > 1 ) {
        $tax_query['relation'] = 'AND';
    }

    if ( $tax_query ) {
        $args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Conditional logic requires taxonomy filtering.
    }

    return $args;
}

function elementskey_loop_filters( $grid_id ) {
    if ( '' === $grid_id || ! isset( $_GET[ 'kph_filter_' . $grid_id ] ) || ! is_array( $_GET[ 'kph_filter_' . $grid_id ] ) ) {
        return [];
    }

    $filters = [];
    foreach ( map_deep( wp_unslash( $_GET[ 'kph_filter_' . $grid_id ] ), 'sanitize_text_field' ) as $taxonomy => $value ) {
        if ( ! is_string( $value ) || strlen( $value ) > 1024 || ! preg_match( '/^(and:)?[1-9]\d*(?:,[1-9]\d*)*$/D', $value ) ) {
            continue;
        }

        $tax = get_taxonomy( $taxonomy );
        if ( $tax && $tax->public ) {
            $filters[ $taxonomy ] = implode( ',', array_slice( explode( ',', $value ), 0, 50 ) );
        }
    }

    return $filters;
}

function elementskey_loop_grid_query_args( $settings, $filters ) {
    $args = elementskey_widget_query_args( $settings );
    $source = $settings['loop_query_source'] ?? 'custom';

    if ( 'current' === $source && ( is_archive() || is_search() || is_home() ) ) {
        global $wp_the_query;
        $current = $wp_the_query->query_vars;
        unset( $current['paged'], $current['page'], $current['offset'], $current['nopaging'], $current['fields'], $current['posts_per_archive_page'], $current['showposts'] );
        $args = array_merge( $current, $args, [ 'post_type' => $current['post_type'] ?? '' ] );
    }

    if ( 'related' === $source ) {
        $post_id = is_singular() ? get_queried_object_id() : 0;
        $taxonomy = $settings['loop_related_taxonomy'] ?? 'category';
        $tax = get_taxonomy( $taxonomy );
        $terms = $post_id && $tax && $tax->public ? wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] ) : [];
        if ( ! $terms || is_wp_error( $terms ) ) {
            $args['post__in'] = [ 0 ];
        } else {
            $args['post_type'] = get_post_type( $post_id );
            $args['post__not_in'][] = $post_id;
            $args['tax_query'][] = [ 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $terms ];
        }
    }

    if ( $filters ) {
        $tax_query = [ 'relation' => 'AND' ];
        if ( ! empty( $args['tax_query'] ) ) {
            $tax_query[] = $args['tax_query'];
        }

        foreach ( $filters as $taxonomy => $terms ) {
            $match_all = 0 === strpos( $terms, 'and:' );
            $tax_query[] = [
                'taxonomy'         => $taxonomy,
                'field'            => 'term_id',
                'terms'            => explode( ',', $match_all ? substr( $terms, 4 ) : $terms ),
                'operator'         => $match_all ? 'AND' : 'IN',
                'include_children' => ! $match_all,
            ];
        }
        $args['tax_query'] = $tax_query;
    }

    return $args;
}

/**
 * Get a list of public post types (excluding attachments, theme builder types).
 *
 * @return array slug => label
 */
function elementskey_widget_post_types() {
    $types = get_post_types( [ 'public' => true ], 'objects' );
    $out   = [];

    foreach ( $types as $type ) {
        if ( in_array( $type->name, [ 'attachment', 'builder', 'elementor_library' ], true ) ) {
            continue;
        }
        $out[ $type->name ] = $type->labels->singular_name;
    }

    return $out;
}

/**
 * Get a list of terms for a taxonomy (for selects).
 *
 * @param string $taxonomy Taxonomy name.
 * @return array term_id => name
 */
function elementskey_widget_terms_list( $taxonomy ) {
    $terms = get_terms( [
        'taxonomy'   => $taxonomy,
        'hide_empty' => false,
        'number'     => 200,
    ] );

    $out = [];

    if ( is_wp_error( $terms ) ) {
        return $out;
    }

    foreach ( $terms as $term ) {
        $out[ $term->term_id ] = $term->name;
    }

    return $out;
}

/**
 * Get loop templates for the Loop Grid / Loop Carousel dropdown.
 *
 * Like Elementor Pro, only "loop" type templates are listed — headers,
 * footers, pages, popups etc. never appear here. A loop template is
 * reusable across every loop widget (grid, carousel).
 *
 * @return array template_id => title
 */
function elementskey_loop_template_options( $types = [ 'loop-item', 'loop' ] ) {
    static $options = [];

    $key = implode( ',', $types );
    if ( isset( $options[ $key ] ) ) {
        return $options[ $key ];
    }

    $templates = [];

    $elementor_items = get_posts( [
        'post_type'      => 'elementor_library',
        'post_status'    => 'publish',
        'has_password'   => false,
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to list only Elementor loop templates.
            [
                'key'     => '_elementor_template_type',
                'value'   => $types,
                'compare' => 'IN',
            ],
        ],
    ] );

    foreach ( $elementor_items as $item ) {
        $templates[ $item->ID ] = $item->post_title;
    }

    asort( $templates );

    $options[ $key ] = $templates;

    return $templates;
}

/**
 * Get a list of public taxonomies (for portfolio filter selects).
 *
 * @return array slug => label
 */
function elementskey_widget_taxonomies() {
    $taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );
    $out        = [];

    foreach ( $taxonomies as $taxonomy ) {
        $out[ $taxonomy->name ] = $taxonomy->labels->singular_name;
    }

    return $out;
}

/**
 * Render loop items (loop template or built-in card) for Loop Grid / Loop Carousel.
 *
 * Shared between the widget render() and the elementskey_loop_load AJAX handler so both
 * produce identical markup.
 *
 * @param \WP_Query $query    The post query to loop over.
 * @param array     $settings Widget settings.
 */
function elementskey_render_loop_items( $query, $settings, $item_offset = 0, $last_page = true ) {
    $content_types = [ 'loop-item', 'loop', 'page', 'section', 'container' ];

    if ( ! $query->have_posts() ) {
        $empty = elementskey_loop_template_content( $settings['loop_alternate_zero_template'] ?? '', $content_types );
        if ( '' !== $empty ) {
            echo wp_kses( $empty, elementskey_get_allowed_html() );
        } else {
            ?>
            <div class="elementskey-loop-grid-empty"><?php echo esc_html__( 'No posts found.', 'kph-widgets-for-elementor' ); ?></div>
            <?php
        }
        return;
    }

    $template_id = $settings['loop_template'] ?? 0;
    $alternate_id = $settings['loop_alternate_template'] ?? '';
    $interval = absint( $settings['loop_alternate_interval'] ?? 0 );
    $position = absint( $settings['loop_alternate_position'] ?? 0 ) ?: $interval;
    $span = min( 6, max( 1, absint( $settings['loop_alternate_column_span'] ?? 1 ) ) );
    $insert = 'insert' === ( $settings['loop_alternate_mode'] ?? '' );

    global $post;
    $previous_post = $post;
    try {
        while ( $query->have_posts() ) {
            $query->the_post();
            $index = $item_offset + $query->current_post + 1;
            $matches = $position
                ? ( $index === $position || ( $interval && $index > $position && 0 === ( $index - $position ) % $interval ) )
                : ( $last_page && $query->current_post + 1 === $query->post_count );
            $alternate = '';
            if ( $matches && $alternate_id ) {
                $alternate = 'banner' === $alternate_id
                    ? elementskey_loop_banner_content()
                    : elementskey_loop_template_content( $alternate_id, $content_types );
            }

            if ( '' === $alternate || $insert ) {
                $card = elementskey_loop_template_content( $template_id, [ 'loop-item', 'loop' ] );
                if ( '' === $card ) {
                    elementskey_render_builtin_loop_card( $settings );
                } else {
                    echo wp_kses( $card, elementskey_get_allowed_html() );
                }
            }

            if ( '' !== $alternate ) {
                $class = 'banner' === $alternate_id ? ' elementskey-loop-banner elementskey-loop-banner-' . $span . '-col' : '';
                printf( '<div class="elementskey-loop-alternate%1$s" style="--elementskey-loop-alternate-span:%2$d">%3$s</div>', esc_attr( $class ), absint( $span ), wp_kses( $alternate, elementskey_get_allowed_html() ) );
            }
        }
    } finally {
        $post = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the post that was current before the loop.
        if ( $post instanceof \WP_Post ) {
            setup_postdata( $post );
        } else {
            wp_reset_postdata();
        }
    }
}

function elementskey_loop_template_content( $template_id, $types ) {
    static $active = [];

    $template_id = filter_var( $template_id, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] );
    if ( ! $template_id || isset( $active[ $template_id ] ) || ! class_exists( '\Elementor\Plugin' ) ) {
        return '';
    }

    $template = get_post( $template_id );
    if ( ! $template || 'elementor_library' !== $template->post_type || 'publish' !== $template->post_status || '' !== $template->post_password ) {
        return '';
    }
    if ( ! in_array( get_post_meta( $template_id, '_elementor_template_type', true ), $types, true ) ) {
        return '';
    }

    $elementor = \Elementor\Plugin::$instance;
    $current = isset( $elementor->documents ) ? $elementor->documents->get_current() : null;
    if ( ! isset( $elementor->frontend ) || ( $current && $template_id === (int) $current->get_main_id() ) ) {
        return '';
    }

    $active[ $template_id ] = true;
    try {
        return elementskey_get_template_html( $template_id );
    } finally {
        unset( $active[ $template_id ] );
    }
}

function elementskey_loop_banner_content() {
    ob_start();
    ?>
    <h3 class="elementskey-loop-banner-title"><?php the_title(); ?></h3>
    <div class="elementskey-loop-banner-excerpt"><?php the_excerpt(); ?></div>
    <a class="elementskey-loop-banner-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read More', 'kph-widgets-for-elementor' ); ?></a>
    <?php
    return ob_get_clean();
}

function elementskey_render_builtin_loop_card( $settings ) {
    $post_id = get_the_ID();
    $excerpt_length = ! empty( $settings['excerpt_length'] ) ? absint( $settings['excerpt_length'] ) : 18;
    $title_tag = $settings['title_tag'] ?? 'h3';
    $title_tag = in_array( $title_tag, [ 'h2', 'h3', 'h4', 'h5', 'div' ], true ) ? $title_tag : 'h3';
    ?>
        <article class="elementskey-loop-card">
            <?php if ( ! empty( $settings['show_thumbnail'] ) && 'yes' === $settings['show_thumbnail'] && has_post_thumbnail( $post_id ) ) : ?>
                <a class="elementskey-loop-thumb" href="<?php the_permalink(); ?>">
                    <?php echo get_the_post_thumbnail( $post_id, 'medium_large' ); ?>
                </a>
            <?php endif; ?>

            <div class="elementskey-loop-body">
                <?php if ( ! empty( $settings['show_meta'] ) && 'yes' === $settings['show_meta'] ) : ?>
                    <div class="elementskey-loop-meta">
                        <span class="elementskey-loop-meta-date"><?php echo esc_html( get_the_date() ); ?></span>
                        <?php $cats = get_the_category(); ?>
                        <?php if ( $cats ) : ?>
                            <span class="elementskey-loop-meta-sep">&middot;</span>
                            <span class="elementskey-loop-meta-cat"><?php echo esc_html( $cats[0]->name ); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $settings['show_title'] ) && 'yes' === $settings['show_title'] ) : ?>
                    <<?php echo esc_attr( $title_tag ); ?> class="elementskey-loop-title">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </<?php echo esc_attr( $title_tag ); ?>>
                <?php endif; ?>

                <?php if ( ! empty( $settings['show_excerpt'] ) && 'yes' === $settings['show_excerpt'] ) : ?>
                    <p class="elementskey-loop-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $excerpt_length ) ); ?></p>
                <?php endif; ?>

                <?php if ( ! empty( $settings['show_read_more'] ) && 'yes' === $settings['show_read_more'] ) : ?>
                    <a class="elementskey-loop-more" href="<?php the_permalink(); ?>">
                        <?php echo esc_html( ! empty( $settings['read_more_text'] ) ? $settings['read_more_text'] : 'Read More' ); ?>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                <?php endif; ?>
            </div>
        </article>
    <?php
}

/**
 * Add the crossorigin attribute the Facebook SDK loader expects.
 *
 * @param string $tag    Script tag markup.
 * @param string $handle Script handle.
 * @return string
 */
function elementskey_fb_sdk_script_tag( $tag, $handle ) {
    if ( 'elementskey-facebook-sdk' !== $handle || false !== strpos( $tag, 'crossorigin' ) ) {
        return $tag;
    }

    return str_replace( '<script ', '<script crossorigin="anonymous" ', $tag );
}

/**
 * Print the Facebook SDK once per request, even when multiple FB widgets are on the same page.
 *
 * @param string $version SDK version to load.
 */
function elementskey_maybe_print_fb_sdk( $version = 'v25.0' ) {
    static $scheduled = false;

    if ( $scheduled ) {
        return;
    }

    $scheduled = true;

    $fb_locale = get_locale();

    wp_enqueue_script(
        'elementskey-facebook-sdk',
        'https://connect.facebook.net/' . $fb_locale . '/sdk.js#xfbml=1&version=' . rawurlencode( $version ),
        [],
        ELEMENTSKEY_VERSION,
        true
    );
    wp_script_add_data( 'elementskey-facebook-sdk', 'strategy', 'async' );

    add_filter( 'script_loader_tag', 'elementskey_fb_sdk_script_tag', 10, 2 );

    add_action(
        'wp_footer',
        function () {
            echo '<div id="fb-root"></div>';
        },
        5
    );
}
