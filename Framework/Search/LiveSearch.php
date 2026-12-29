<?php

namespace ElementsKey\Framework\Search;

defined( 'ABSPATH' ) || exit;

final class LiveSearch {

	public static function result_limit( $value ) {
		return is_numeric( $value ) ? min( 10, max( 1, (int) $value ) ) : 5;
	}

	public static function limit_query( \WP_Query $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || ! self::is_live_request() ) {
			return;
		}

		$term = self::search_term();
		if ( '' === $term ) {
			$query->set( 'post__in', array( 0 ) );
		} else {
			$query->set( 's', $term );
		}

		$limit = self::result_limit( isset( $_GET['kph_search_limit'] ) && is_string( $_GET['kph_search_limit'] ) ? sanitize_text_field( wp_unslash( $_GET['kph_search_limit'] ) ) : null );
		$query->set( 'posts_per_page', $limit );
		$query->set( 'posts_per_archive_page', $limit );
		$query->set( 'paged', 1 );
		$query->set( 'nopaging', false );
		$query->set( 'no_found_rows', true );
		$query->set( 'has_password', false );
	}

	public static function respond() {
		if ( ! is_search() || ! self::is_live_request() ) {
			return;
		}

		nocache_headers();
		$results = array();
		if ( '' === self::search_term() ) {
			wp_send_json_success( $results );
		}

		foreach ( $GLOBALS['wp_the_query']->posts as $post ) {
			if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
				continue;
			}

			$url = esc_url_raw( get_permalink( $post ), array( 'http', 'https' ) );
			if ( '' === $url ) {
				continue;
			}

			$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$results[] = array(
				'title' => '' !== $title ? $title : esc_html__( 'Untitled', 'kph-widgets-for-elementor' ),
				'url'   => $url,
			);
		}

		wp_send_json_success( $results );
	}

	private static function is_live_request() {
		return isset( $_GET['kph_live_search'] ) && '1' === sanitize_key( wp_unslash( $_GET['kph_live_search'] ) );
	}

	private static function search_term() {
		$term = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		return preg_match( '/^.{2,100}$/usD', $term ) ? $term : '';
	}
}
