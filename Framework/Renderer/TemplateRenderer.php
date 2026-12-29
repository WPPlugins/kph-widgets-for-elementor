<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
namespace ElementsKey\Framework\Renderer;

use ElementsKey\Framework\Conditions\ConditionManager;
use ElementsKey\Framework\Cache\Cache;

defined( 'ABSPATH' ) || exit;

class TemplateRenderer {

    private $condition_manager;
    private $cache;

    private $rendered     = [];
    private $match_cache  = [];

    public function __construct( ConditionManager $condition_manager, Cache $cache ) {
        $this->condition_manager = $condition_manager;
        $this->cache             = $cache;
    }

    public function get_matching_template_id( $type ) {
        return $this->get_matching_template_ids( $type )[0] ?? 0;
    }

    public function has_templates( $type ) {
        return ! empty( $this->get_templates_by_type( $type ) );
    }

    public function get_matching_template_ids( $type ) {
        if ( isset( $this->match_cache[ $type ] ) ) {
            return $this->match_cache[ $type ];
        }

        $matches = [];

        foreach ( $this->get_templates_by_type( $type ) as $order => $id ) {
            $conditions = get_post_meta( $id, '_elementskey_hf_conditions', true );

            if ( $this->condition_manager->evaluate( $conditions ) ) {
                $matches[] = [
                    'id'       => $id,
                    'priority' => (int) get_post_meta( $id, '_elementskey_hf_priority', true ),
                    'order'    => $order,
                ];
            }
        }

        usort( $matches, static function ( $left, $right ) {
            return ( $left['priority'] <=> $right['priority'] ) ?: ( $left['order'] <=> $right['order'] );
        } );

        $this->match_cache[ $type ] = array_column( $matches, 'id' );
        return $this->match_cache[ $type ];
    }

    public function render( $post_id ) {
        if ( ! $post_id || in_array( $post_id, $this->rendered, true ) ) {
            return;
        }

        $post = get_post( $post_id );
        if ( ! $post || 'publish' !== $post->post_status ) {
            return;
        }

        $this->rendered[] = $post_id;

        if ( \Elementor\Plugin::$instance->documents->get( $post_id ) ) {
            $content = elementskey_get_template_html( $post_id, false );

            if ( $content ) {
                echo wp_kses( $content, elementskey_get_allowed_html() );
            }
        } else {
            if ( isset( $post->post_content ) ) {
                echo wp_kses( do_blocks( do_shortcode( wptexturize( wpautop( $post->post_content ) ) ) ), elementskey_get_allowed_html() );
            }
        }
    }

    public function has_rendered( $post_id ) {
        return in_array( $post_id, $this->rendered, true );
    }

    public function clear_rendered() {
        $this->rendered = [];
    }

    private function get_templates_by_type( $type ) {
        $cache_key = 'hf_templates_' . $type;
        $templates = $this->cache->get( $cache_key );

        if ( false !== $templates ) {
            return $templates;
        }

        $templates = get_posts(
            [
                'post_type'              => 'elementskey_builder',
                'post_status'            => 'publish',
                'posts_per_page'         => 50,
                'meta_key'               => '_elementskey_hf_template_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Template type lookup is the primary filter.
                'meta_value'             => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Template type lookup is the primary filter.
                'orderby'                => 'menu_order',
                'order'                  => 'ASC',
                'no_found_rows'          => true,
                'fields'                 => 'ids',
                'update_post_term_cache' => false,
                'update_post_meta_cache' => false,
            ]
        );

        $this->cache->set( $cache_key, $templates );
        return $templates;
    }
}

