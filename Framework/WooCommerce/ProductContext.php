<?php

namespace ElementsKey\Framework\WooCommerce;

use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

final class ProductContext {

	public static function current() {
		$preview = self::preview_product();
		if ( $preview ) {
			return $preview;
		}

		$post_id = get_the_ID();
		if ( 'product' !== get_post_type( $post_id ) && is_product() ) {
			$post_id = get_queried_object_id();
		}

		if ( 'product' !== get_post_type( $post_id ) || post_password_required( $post_id ) ) {
			return null;
		}

		return wc_get_product( $post_id ) ?: null;
	}

	public static function preview_product() {
		$elementor = Plugin::$instance;
		if ( ! $elementor->editor->is_edit_mode() && ! $elementor->preview->is_preview_mode() ) {
			return null;
		}

		$document = $elementor->documents->get_current();
		if ( ! $document || 'woo_single' !== get_post_meta( $document->get_main_id(), '_elementskey_hf_template_type', true ) ) {
			return null;
		}

		$product_id = absint( $document->get_settings( 'woo_preview_product' ) );
		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( $product && 'publish' === $product->get_status() && 'product' === get_post_type( $product_id ) ) {
			return $product;
		}

		$products = wc_get_products( array( 'status' => 'publish', 'limit' => 1 ) );
		return $products[0] ?? null;
	}

	public static function render( \WC_Product $product, callable $callback ) {
		$previous_post = $GLOBALS['post'] ?? null;
		$previous_product = $GLOBALS['product'] ?? null;
		$previous_loop = $GLOBALS['woocommerce_loop'] ?? null;
		$switch_post = ! $previous_post || $product->get_id() !== (int) $previous_post->ID;

		try {
			if ( $switch_post ) {
				$GLOBALS['post'] = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Temporary product context, restored below.
				setup_postdata( $GLOBALS['post'] );
			}
			$GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce product context.
			$callback();
		} finally {
			if ( $switch_post || ( $GLOBALS['post'] ?? null ) !== $previous_post ) {
				$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the post that was current before the loop.
				if ( $previous_post ) {
					setup_postdata( $previous_post );
				}
			}
			$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce product context.
			if ( null === $previous_loop ) {
				unset( $GLOBALS['woocommerce_loop'] );
			} else {
				$GLOBALS['woocommerce_loop'] = $previous_loop; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce product context.
			}
		}
	}

	public static function markup( \WC_Product $product, callable $callback ) {
		ob_start();
		try {
			self::render( $product, $callback );
			return ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}
}
