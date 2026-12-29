<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
namespace ElementsKey\Framework\Conditions;

defined( 'ABSPATH' ) || exit;

class ConditionManager {

    private $conditions = [];

    public function __construct() {
        $this->register_defaults();
    }

    private function register_defaults() {
        $defaults = [
            'entire_site' => [
                'label' => __( 'Entire Website', 'kph-widgets-for-elementor' ),
                'group' => __( 'General', 'kph-widgets-for-elementor' ),
            ],
            'front_page'  => [
                'label' => __( 'Front Page', 'kph-widgets-for-elementor' ),
                'group' => __( 'General', 'kph-widgets-for-elementor' ),
            ],
            'home_page'   => [
                'label' => __( 'Home / Blog Page', 'kph-widgets-for-elementor' ),
                'group' => __( 'General', 'kph-widgets-for-elementor' ),
            ],
            'custom_url'  => [
                'label' => __( 'Custom URL', 'kph-widgets-for-elementor' ),
                'group' => __( 'General', 'kph-widgets-for-elementor' ),
            ],
            'singular'    => [
                'label' => __( 'All Singular', 'kph-widgets-for-elementor' ),
                'group' => __( 'Singular', 'kph-widgets-for-elementor' ),
            ],
            'singular:post_type:post' => [
                'label' => __( 'All Posts', 'kph-widgets-for-elementor' ),
                'group' => __( 'Singular', 'kph-widgets-for-elementor' ),
            ],
            'singular:post_type:page' => [
                'label' => __( 'All Pages', 'kph-widgets-for-elementor' ),
                'group' => __( 'Singular', 'kph-widgets-for-elementor' ),
            ],
            'archive'     => [
                'label' => __( 'All Archives', 'kph-widgets-for-elementor' ),
                'group' => __( 'Archives', 'kph-widgets-for-elementor' ),
            ],
            'search'      => [
                'label' => __( 'Search Results', 'kph-widgets-for-elementor' ),
                'group' => __( 'Archives', 'kph-widgets-for-elementor' ),
            ],
            '404'         => [
                'label' => __( '404 Page', 'kph-widgets-for-elementor' ),
                'group' => __( 'General', 'kph-widgets-for-elementor' ),
            ],
        ];

        foreach ( $defaults as $id => $args ) {
            $this->register( $id, $args['label'], $args['group'] );
        }

        $post_types = get_post_types( [ 'public' => true ], 'objects' );

        foreach ( $post_types as $pt ) {
            if ( in_array( $pt->name, [ 'elementskey_builder', 'elementor_library', 'attachment' ], true ) ) {
                continue;
            }

            $this->register(
                'singular:post_type:' . $pt->name,
                /* translators: %s: Post type singular label. */
                sprintf( __( 'Singular: %s', 'kph-widgets-for-elementor' ), $pt->label ),
                __( 'Singular', 'kph-widgets-for-elementor' )
            );
        }

        $this->register_archive_conditions();
        $this->register_user_role_conditions();
        $this->register_language_conditions();

        if ( class_exists( 'WooCommerce' ) ) {
            $this->register_woocommerce_conditions();
        }
    }

    private function register_archive_conditions() {
        $taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );

        foreach ( $taxonomies as $tax ) {
            if ( in_array( $tax->name, [ 'elementor_library', 'elementskey_builder', 'nav_menu', 'link_category' ], true ) ) {
                continue;
            }

            $this->register(
                'archive:taxonomy:' . $tax->name,
                /* translators: %s: Taxonomy name. */
                sprintf( __( 'All %s Archives', 'kph-widgets-for-elementor' ), $tax->labels->name ),
                __( 'Archives', 'kph-widgets-for-elementor' )
            );

            $terms = get_terms( [
                'taxonomy'   => $tax->name,
                'hide_empty' => false,
                'number'     => 100,
            ] );

            if ( is_wp_error( $terms ) ) {
                continue;
            }

            foreach ( $terms as $term ) {
                $this->register(
                    'archive:taxonomy:' . $tax->name . ':term:' . $term->slug,
                    $term->name,
                    /* translators: %s: Taxonomy name. */
                    sprintf( __( '%s Archives', 'kph-widgets-for-elementor' ), $tax->labels->name )
                );
            }
        }
    }

    private function register_language_conditions() {
        $has_wpml    = function_exists( 'wpml_current_language' ) || has_filter( 'wpml_active_languages' );
        $has_polylang = function_exists( 'pll_languages_list' );

        if ( ! $has_wpml && ! $has_polylang ) {
            return;
        }

        $languages = [];

        if ( $has_polylang && function_exists( 'pll_languages_list' ) ) {
            foreach ( pll_languages_list( [ 'fields' => 'slug' ] ) as $slug ) {
                $languages[ $slug ] = $slug;
            }
        }

        if ( $has_wpml ) {
            $active = apply_filters( 'wpml_active_languages', [] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML core hook.

            foreach ( (array) $active as $lang ) {
                if ( isset( $lang['code'] ) ) {
                    $languages[ $lang['code'] ] = $lang['code'];
                }
            }
        }

        foreach ( $languages as $code ) {
            $this->register(
                'language:' . $code,
                /* translators: %s: Language code. */
                sprintf( __( 'Language: %s', 'kph-widgets-for-elementor' ), strtoupper( $code ) ),
                __( 'Language', 'kph-widgets-for-elementor' )
            );
        }
    }

    private function register_user_role_conditions() {
        $this->register( 'user_role:logged_in', __( 'Logged In', 'kph-widgets-for-elementor' ), __( 'User Role', 'kph-widgets-for-elementor' ) );
        $this->register( 'user_role:logged_out', __( 'Logged Out', 'kph-widgets-for-elementor' ), __( 'User Role', 'kph-widgets-for-elementor' ) );

        $roles = wp_roles()->get_names();

        foreach ( $roles as $role => $label ) {
            $this->register(
                'user_role:' . $role,
                /* translators: %s: User role name. */
                sprintf( __( 'Role: %s', 'kph-widgets-for-elementor' ), $label ),
                __( 'User Role', 'kph-widgets-for-elementor' )
            );
        }
    }

    private function register_woocommerce_conditions() {
        $woo = [
            'woocommerce:shop'            => __( 'Shop Page', 'kph-widgets-for-elementor' ),
            'woocommerce:product'         => __( 'Product Page', 'kph-widgets-for-elementor' ),
            'woocommerce:cart'            => __( 'Cart Page', 'kph-widgets-for-elementor' ),
            'woocommerce:checkout'        => __( 'Checkout Page', 'kph-widgets-for-elementor' ),
            'woocommerce:account'         => __( 'My Account Page', 'kph-widgets-for-elementor' ),
            'woocommerce:product_archive' => __( 'Product Archive (Category/Tag)', 'kph-widgets-for-elementor' ),
        ];

        foreach ( $woo as $id => $label ) {
            $this->register( $id, $label, __( 'WooCommerce', 'kph-widgets-for-elementor' ) );
        }
    }

    public function register( $id, $label, $group ) {
        $this->conditions[ $id ] = [
            'id'    => $id,
            'label' => $label,
            'group' => $group,
        ];
    }

    public function get_conditions() {
        return $this->conditions;
    }

    public function get_conditions_grouped() {
        $grouped = [];

        foreach ( $this->conditions as $id => $data ) {
            $grouped[ $data['group'] ][ $id ] = $data['label'];
        }

        return $grouped;
    }

    public function evaluate( $conditions ) {
        if ( empty( $conditions ) || ! is_array( $conditions ) ) {
            return true;
        }

        $includes = [];
        $excludes = [];

        foreach ( $conditions as $cond ) {
            $condition_id = isset( $cond['condition'] ) ? $cond['condition'] : '';
            $type         = isset( $cond['type'] ) ? $cond['type'] : 'include';

            if ( 'exclude' === $type ) {
                $excludes[] = $condition_id;
            } else {
                $includes[] = $condition_id;
            }
        }

        if ( empty( $includes ) ) {
            foreach ( $excludes as $condition_id ) {
                if ( $this->check( $condition_id ) ) {
                    return false;
                }
            }

            return true;
        }

        $matched = false;

        foreach ( $includes as $condition_id ) {
            if ( $this->check( $condition_id ) ) {
                $matched = true;
                break;
            }
        }

        if ( ! $matched ) {
            return false;
        }

        foreach ( $excludes as $condition_id ) {
            if ( $this->check( $condition_id ) ) {
                return false;
            }
        }

        return true;
    }

    public function check( $condition_id ) {
        if ( empty( $condition_id ) ) {
            return false;
        }

        $parts = explode( ':', $condition_id );
        $type  = $parts[0];

        switch ( $type ) {
            case 'entire_site':
                return true;

            case 'front_page':
                return is_front_page();

            case 'home_page':
                return is_home();

            case 'custom_url':
                return $this->check_custom_url( $parts );

            case 'singular':
                return $this->check_singular( $parts );

            case 'archive':
                return $this->check_archive( $parts );

            case 'search':
                return is_search();

            case '404':
                return is_404();

            case 'user_role':
                return $this->check_user_role( $parts );

            case 'language':
                return $this->check_language( $parts );

            case 'woocommerce':
                return $this->check_woocommerce( $parts );
        }

        return false;
    }

    private function check_singular( $parts ) {
        if ( 1 === count( $parts ) ) {
            return is_singular();
        }

        if ( 3 === count( $parts ) && 'post_type' === $parts[1] ) {
            return is_singular( $parts[2] );
        }

        if ( 3 === count( $parts ) && 'post_id' === $parts[1] ) {
            return is_singular() && get_queried_object_id() === (int) $parts[2];
        }

        return false;
    }

    private function check_archive( $parts ) {
        if ( 1 === count( $parts ) ) {
            return is_archive();
        }

        if ( 3 === count( $parts ) && 'post_type' === $parts[1] ) {
            return is_post_type_archive( $parts[2] );
        }

        if ( 'taxonomy' === $parts[1] && ( 3 === count( $parts ) || ( 5 === count( $parts ) && 'term' === $parts[3] ) ) ) {
            $term = $parts[4] ?? '';
            if ( 'category' === $parts[2] ) {
                return is_category( $term );
            }
            if ( 'post_tag' === $parts[2] ) {
                return is_tag( $term );
            }
            return is_tax( $parts[2], $term );
        }

        return false;
    }

    private function check_custom_url( $parts ) {
        if ( 1 === count( $parts ) ) {
            $current_path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
            $home_path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
            $relative     = $home_path ? substr( $current_path, strlen( $home_path ) ) : ltrim( $current_path, '/' );

            return ! empty( $relative );
        }

        $pattern = isset( $parts[1] ) ? $parts[1] : '';
        if ( empty( $pattern ) ) {
            return false;
        }

        $current_path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH );
        $home_path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
        $relative     = $home_path ? substr( $current_path, strlen( $home_path ) ) : ltrim( $current_path, '/' );

        $pattern = ltrim( $pattern, '/' );

        if ( strpos( $pattern, '*' ) !== false ) {
            $regex = '/^' . str_replace( '\\*', '.*', preg_quote( $pattern, '/' ) ) . '$/i';
            return (bool) preg_match( $regex, $relative );
        }

        return $relative === $pattern;
    }

    private function check_user_role( $parts ) {
        $sub = $parts[1] ?? '';

        if ( 'logged_in' === $sub ) {
            return is_user_logged_in();
        }

        if ( 'logged_out' === $sub ) {
            return ! is_user_logged_in();
        }

        if ( $sub && is_user_logged_in() ) {
            $user = wp_get_current_user();
            return in_array( $sub, (array) $user->roles, true );
        }

        return false;
    }

    private function check_language( $parts ) {
        $code = $parts[1] ?? '';

        if ( empty( $code ) ) {
            return false;
        }

        $current = '';

        if ( has_filter( 'wpml_current_language' ) ) {
            $current = apply_filters( 'wpml_current_language', $current ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML core hook.
        } elseif ( function_exists( 'pll_current_language' ) ) {
            $current = pll_current_language();
        }

        return $current === $code;
    }

    private function check_woocommerce( $parts ) {
        if ( ! function_exists( 'is_shop' ) ) {
            return false;
        }

        if ( 1 === count( $parts ) ) {
            return is_shop() || is_product() || is_cart() || is_checkout() || is_account_page();
        }

        $sub = $parts[1] ?? '';

        switch ( $sub ) {
            case 'shop':
                return is_shop();
            case 'product':
                return is_product();
            case 'cart':
                return is_cart();
            case 'checkout':
                return is_checkout();
            case 'account':
                return is_account_page();
            case 'product_archive':
                return is_product_category() || is_product_tag();
        }

        return false;
    }
}

