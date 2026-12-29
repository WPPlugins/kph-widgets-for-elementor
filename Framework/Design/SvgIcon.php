<?php

namespace ElementsKey\Framework\Design;

defined( 'ABSPATH' ) || exit;

final class SvgIcon {

	private const SVG_NS = 'http://www.w3.org/2000/svg';
	private const SHAPES = array(
		'g'        => array(),
		'path'     => array( 'd' ),
		'circle'   => array( 'cx', 'cy', 'r' ),
		'ellipse'  => array( 'cx', 'cy', 'rx', 'ry' ),
		'rect'     => array( 'x', 'y', 'width', 'height', 'rx', 'ry' ),
		'line'     => array( 'x1', 'y1', 'x2', 'y2' ),
		'polygon'  => array( 'points' ),
		'polyline' => array( 'points' ),
	);
	private const PRESENTATION = array(
		'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap',
		'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
		'stroke-opacity', 'opacity', 'transform',
	);

	public static function clean( $svg ) {
		if ( ! class_exists( 'DOMDocument' ) || ! is_string( $svg ) || '' === trim( $svg ) || preg_match( '/<!\s*(?:DOCTYPE|ENTITY)\b/i', $svg ) ) {
			return '';
		}

		$source = new \DOMDocument();
		if ( ! @$source->loadXML( $svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) || $source->doctype ) {
			return '';
		}
		$root = $source->documentElement;
		if ( ! $root || 'svg' !== $root->localName || ! in_array( $root->namespaceURI, array( null, self::SVG_NS ), true ) ) {
			return '';
		}

		$output = new \DOMDocument();
		$icon = $output->createElementNS( self::SVG_NS, 'svg' );
		$output->appendChild( $icon );
		self::copy_attributes( $root, $icon, array_merge( array( 'viewBox', 'width', 'height' ), self::PRESENTATION ) );
		self::copy_shapes( $root, $icon );

		if ( ! $icon->hasChildNodes() ) {
			return '';
		}
		$view_box = preg_split( '/[\s,]+/', $icon->getAttribute( 'viewBox' ) );
		if ( 4 === count( $view_box ) && 4 === count( array_filter( $view_box, 'is_numeric' ) ) && (float) $view_box[2] > 0 && (float) $view_box[3] > 0 ) {
			$icon->setAttribute( 'viewBox', implode( ' ', $view_box ) );
		} else {
			$width  = (float) $icon->getAttribute( 'width' );
			$height = (float) $icon->getAttribute( 'height' );
			if ( $width <= 0 || $height <= 0 ) {
				return '';
			}
			$icon->setAttribute( 'viewBox', '0 0 ' . $width . ' ' . $height );
		}
		$icon->removeAttribute( 'width' );
		$icon->removeAttribute( 'height' );
		return $output->saveXML( $icon ) ?: '';
	}

	private static function copy_shapes( \DOMElement $source, \DOMElement $target ) {
		foreach ( $source->childNodes as $node ) {
			if ( ! $node instanceof \DOMElement || ! isset( self::SHAPES[ $node->localName ] ) || ! in_array( $node->namespaceURI, array( null, self::SVG_NS ), true ) ) {
				continue;
			}

			$shape = $target->ownerDocument->createElementNS( self::SVG_NS, $node->localName );
			self::copy_attributes( $node, $shape, array_merge( self::PRESENTATION, self::SHAPES[ $node->localName ] ) );
			if ( ( 'path' === $node->localName && ! $shape->hasAttribute( 'd' ) ) || ( in_array( $node->localName, array( 'polygon', 'polyline' ), true ) && ! $shape->hasAttribute( 'points' ) ) ) {
				continue;
			}
			if ( 'g' === $node->localName ) {
				self::copy_shapes( $node, $shape );
				if ( ! $shape->hasChildNodes() ) {
					continue;
				}
			}
			$target->appendChild( $shape );
		}
	}

	private static function copy_attributes( \DOMElement $source, \DOMElement $target, array $allowed ) {
		foreach ( $allowed as $name ) {
			$value = trim( $source->getAttribute( $name ) );
			if ( '' === $value ) {
				continue;
			}

			switch ( $name ) {
				case 'fill':
				case 'stroke':
					$valid = preg_match( '/^(?:[a-z]+|#[0-9a-f]{3,8}|(?:rgb|hsl)a?\([0-9.,%+\s-]+\))$/iD', $value );
					break;
				case 'transform':
					$valid = preg_match( '/^(?:(?:matrix|translate|scale|rotate|skewX|skewY)\([0-9eE.,+\s-]+\)[,\s]*)+$/D', $value );
					break;
				case 'd':
					$valid = preg_match( '/^[MmZzLlHhVvCcSsQqTtAa0-9eE.,+\s-]+$/D', $value );
					break;
				case 'fill-rule':
				case 'stroke-linecap':
				case 'stroke-linejoin':
					$valid = preg_match( '/^[a-z-]+$/D', $value );
					break;
				default:
					$valid = preg_match( '/^(?:none|[0-9eE.%+\s,-]+(?:px)?)$/D', $value );
					break;
			}

			if ( $valid ) {
				$target->setAttribute( $name, $value );
			}
		}
	}
}
