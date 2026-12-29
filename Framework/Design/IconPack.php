<?php

namespace ElementsKey\Framework\Design;

defined( 'ABSPATH' ) || exit;

final class IconPack {

	private const MAX_ENTRIES = 2048;
	private const MAX_FILE_SIZE = 4 * 1024 * 1024;
	private const MAX_TOTAL_SIZE = 24 * 1024 * 1024;

	public static function read( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return;
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return;
		}
		try {
			if ( $zip->numFiles > self::MAX_ENTRIES ) {
				return;
			}

			$entries = array();
			$total   = 0;
			for ( $index = 0; $index < $zip->numFiles; ++$index ) {
				$entry = $zip->statIndex( $index );
				if ( ! $entry ) {
					continue;
				}
				$name = str_replace( '\\', '/', $entry['name'] );
				if ( preg_match( '~(?:^|/)\.{1,2}(?:/|$)|^/|^__MACOSX/~i', $name ) ) {
					continue;
				}
				if ( ! preg_match( '/(?:\.svg|(?:^|\/)selection\.json)$/i', $name ) || ! $entry['size'] ) {
					continue;
				}
				$total += $entry['size'];
				if ( $entry['size'] > self::MAX_FILE_SIZE || $total > self::MAX_TOTAL_SIZE ) {
					return;
				}
				$entries[ $index ] = $name;
			}

			foreach ( $entries as $index => $name ) {
				if ( 'selection.json' !== strtolower( basename( $name ) ) ) {
					continue;
				}
				$icons = self::icomoon_icons( $zip->getFromIndex( $index, self::MAX_FILE_SIZE ) );
				if ( $icons ) {
					yield from $icons;
					return;
				}
			}

			$count = 0;
			foreach ( $entries as $index => $name ) {
				if ( 'svg' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
					continue;
				}
				$svg = $zip->getFromIndex( $index, self::MAX_FILE_SIZE );
				if ( ! is_string( $svg ) ) {
					continue;
				}
				$icons = preg_match( '/<glyph\b/i', $svg ) ? self::svg_font_icons( $svg ) : array( array( pathinfo( $name, PATHINFO_FILENAME ), $svg ) );
				foreach ( $icons as $icon ) {
					if ( $count++ >= self::MAX_ENTRIES ) {
						return;
					}
					yield $icon;
				}
			}
		} finally {
			$zip->close();
		}
	}

	private static function icomoon_icons( $json ) {
		$data = is_string( $json ) ? json_decode( $json, true, 16 ) : null;
		if ( ! is_array( $data['icons'] ?? null ) ) {
			return array();
		}
		$icons = array();
		foreach ( array_slice( $data['icons'], 0, self::MAX_ENTRIES ) as $entry ) {
			$name = $entry['properties']['name'] ?? '';
			$path = $entry['icon']['paths'] ?? null;
			if ( ! is_string( $name ) || '' === $name || ! is_array( $path ) ) {
				continue;
			}
			$width = $entry['icon']['width'] ?? 1024;
			$width = is_numeric( $width ) && (float) $width > 0 ? (float) $width : 1024;
			$icons[] = array( explode( ',', $name, 2 )[0], self::path_icon( $path, $width, 1024 ) );
		}
		return $icons;
	}

	private static function svg_font_icons( $svg ) {
		if ( ! class_exists( 'DOMDocument' ) || preg_match( '/<!\s*ENTITY\b|<!DOCTYPE[^>]*\[/i', $svg ) ) {
			return array();
		}
		$document = new \DOMDocument();
		if ( ! @$document->loadXML( $svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) ) {
			return array();
		}
		$font = $document->getElementsByTagName( 'font' )->item( 0 );
		$face = $document->getElementsByTagName( 'font-face' )->item( 0 );
		if ( ! $font || ! $face ) {
			return array();
		}
		$height = (float) $face->getAttribute( 'units-per-em' ) ?: 1000;
		$ascent = $face->hasAttribute( 'ascent' ) ? (float) $face->getAttribute( 'ascent' ) : $height;
		$width  = (float) $font->getAttribute( 'horiz-adv-x' ) ?: $height;
		$icons  = array();
		foreach ( $font->getElementsByTagName( 'glyph' ) as $glyph ) {
			$name = $glyph->getAttribute( 'glyph-name' );
			$d    = $glyph->getAttribute( 'd' );
			if ( '' !== $name && '' !== $d ) {
				$icons[] = array( $name, self::path_icon( array( $d ), (float) $glyph->getAttribute( 'horiz-adv-x' ) ?: $width, $height, $ascent ) );
			}
			if ( count( $icons ) >= self::MAX_ENTRIES ) {
				break;
			}
		}
		return $icons;
	}

	private static function path_icon( array $paths, $width, $height, $ascent = null ) {
		$content = '';
		foreach ( $paths as $path ) {
			if ( is_string( $path ) && '' !== $path ) {
				$content .= '<path d="' . esc_attr( $path ) . '"/>';
			}
		}
		if ( null !== $ascent ) {
			$content = '<g transform="translate(0 ' . $ascent . ') scale(1 -1)">' . $content . '</g>';
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '">' . $content . '</svg>';
	}
}
