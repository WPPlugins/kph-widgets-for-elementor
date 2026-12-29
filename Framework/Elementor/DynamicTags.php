<?php

namespace ElementsKey\Framework\Elementor;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;

defined( 'ABSPATH' ) || exit;

final class DynamicTags {

	public static function register( $manager ) {
		$manager->register_group( 'kph-post', array( 'title' => esc_html__( 'KPH Post Data', 'kph-widgets-for-elementor' ) ) );
		$manager->register( new PostTextTag() );
		$manager->register( new PostUrlTag() );
		$manager->register( new PostImageTag() );
	}
}

trait PostSource {

	public function get_group(): array {
		return array( 'kph-post' );
	}

	protected function register_source_controls( $options, $default ) {
		$options['custom'] = esc_html__( 'WordPress Custom Field', 'kph-widgets-for-elementor' );
		if ( function_exists( 'get_field_object' ) ) {
			$options['acf'] = esc_html__( 'ACF Field', 'kph-widgets-for-elementor' );
		}

		$this->add_control( 'source', array(
			'label' => esc_html__( 'Source', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::SELECT,
			'options' => $options,
			'default' => $default,
		) );
		$this->add_control( 'field_name', array(
			'label' => esc_html__( 'Field Name', 'kph-widgets-for-elementor' ),
			'type' => Controls_Manager::TEXT,
			'condition' => array( 'source' => array( 'custom', 'acf' ) ),
		) );
	}

	protected function get_field_value( $post_id, $source ) {
		$post = get_post( $post_id );
		$key  = trim( (string) $this->get_settings( 'field_name' ) );

		if ( ! $post || '' === $key || is_protected_meta( $key, 'post' ) || post_password_required( $post ) ) {
			return null;
		}
		if ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}

		if ( 'acf' === $source ) {
			$field = function_exists( 'get_field_object' ) ? get_field_object( $key, $post_id, false ) : null;
			return ! empty( $field['name'] ) && ! is_protected_meta( $field['name'], 'post' ) ? $field['value'] : null;
		}

		return get_post_meta( $post_id, $key, true );
	}
}

final class PostTextTag extends Tag {
	use PostSource;

	public function get_name(): string {
		return 'kph-post-text';
	}

	public function get_title(): string {
		return esc_html__( 'Post Text', 'kph-widgets-for-elementor' );
	}

	public function get_categories(): array {
		return array( 'text' );
	}

	protected function register_controls() {
		$this->register_source_controls( array(
			'title' => esc_html__( 'Post Title', 'kph-widgets-for-elementor' ),
			'excerpt' => esc_html__( 'Post Excerpt', 'kph-widgets-for-elementor' ),
		), 'title' );
	}

	public function render() {
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return;
		}

		$source = $this->get_settings( 'source' );
		if ( 'title' === $source ) {
			$value = get_the_title( $post_id );
		} elseif ( 'excerpt' === $source ) {
			$post = get_post( $post_id );
			if ( post_password_required( $post ) ) {
				return;
			}
			$value = $post->post_excerpt ?: wp_trim_words( strip_shortcodes( $post->post_content ), 55 );
		} else {
			$value = $this->get_field_value( $post_id, $source );
		}

		if ( is_string( $value ) || is_numeric( $value ) ) {
			echo esc_html( (string) $value );
		}
	}
}

final class PostUrlTag extends Data_Tag {
	use PostSource;

	public function get_name(): string {
		return 'kph-post-url';
	}

	public function get_title(): string {
		return esc_html__( 'Post URL', 'kph-widgets-for-elementor' );
	}

	public function get_categories(): array {
		return array( 'url' );
	}

	protected function register_controls() {
		$this->register_source_controls( array( 'permalink' => esc_html__( 'Post Permalink', 'kph-widgets-for-elementor' ) ), 'permalink' );
	}

	protected function get_value( array $options = [] ) {
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}

		$source = $this->get_settings( 'source' );
		$value  = 'permalink' === $source ? get_permalink( $post_id ) : $this->get_field_value( $post_id, $source );
		if ( is_array( $value ) ) {
			$value = $value['url'] ?? '';
		}

		return is_string( $value ) ? esc_url_raw( $value ) : '';
	}
}

final class PostImageTag extends Data_Tag {
	use PostSource;

	public function get_name(): string {
		return 'kph-post-image';
	}

	public function get_title(): string {
		return esc_html__( 'Post Image', 'kph-widgets-for-elementor' );
	}

	public function get_categories(): array {
		return array( 'image' );
	}

	protected function register_controls() {
		$this->register_source_controls( array( 'featured' => esc_html__( 'Featured Image', 'kph-widgets-for-elementor' ) ), 'featured' );
	}

	protected function get_value( array $options = [] ) {
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return array( 'id' => 0, 'url' => '' );
		}

		$source = $this->get_settings( 'source' );
		$value  = 'featured' === $source ? get_post_thumbnail_id( $post_id ) : $this->get_field_value( $post_id, $source );
		$id     = 0;
		$url    = '';

		if ( is_array( $value ) ) {
			$id  = absint( $value['ID'] ?? $value['id'] ?? 0 );
			$url = $value['url'] ?? '';
		} elseif ( is_numeric( $value ) ) {
			$id = absint( $value );
		} elseif ( is_string( $value ) ) {
			$url = $value;
		}

		if ( $id ) {
			$attachment_url = wp_get_attachment_image_url( $id, 'full' );
			if ( $attachment_url ) {
				$url = $attachment_url;
			} else {
				$id = 0;
			}
		}

		return array( 'id' => $id, 'url' => is_string( $url ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '' );
	}
}
