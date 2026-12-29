<?php

namespace ElementsKey\Framework\Design;

defined( 'ABSPATH' ) || exit;

final class FontFile {

	public const MIME_TYPES = array( 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf' );

	public static function mime_type( $path, $format ) {
		if ( 'ttf' === $format && class_exists( 'finfo' ) ) {
			$type = ( new \finfo( FILEINFO_MIME_TYPE ) )->file( $path );
			if ( in_array( $type, array( 'font/sfnt', 'application/x-font-ttf' ), true ) ) {
				return $type;
			}
		}
		return self::MIME_TYPES[ $format ];
	}

	public static function validate( $path, $format, $variable ) {
		$header_sizes = array( 'woff' => 44, 'woff2' => 48, 'ttf' => 12 );
		if ( ! isset( $header_sizes[ $format ] ) || ( ! $variable && 'ttf' === $format ) ) {
			return false;
		}

		$size = filesize( $path );
		$header_size = $header_sizes[ $format ];
		$header = file_get_contents( $path, false, null, 0, $header_size );
		$signatures = array( 'woff' => 'wOFF', 'woff2' => 'wOF2', 'ttf' => "\0\1\0\0" );
		if ( ! is_string( $header ) || strlen( $header ) !== $header_size || substr( $header, 0, 4 ) !== $signatures[ $format ] ) {
			return false;
		}
		if ( 'ttf' !== $format && $size !== unpack( 'N', substr( $header, 8, 4 ) )[1] ) {
			return false;
		}
		if ( ! $variable ) {
			return true;
		}

		$count = unpack( 'n', substr( $header, 'ttf' === $format ? 4 : 12, 2 ) )[1];
		if ( ! $count || $count > 256 ) {
			return false;
		}

		if ( 'woff2' === $format ) {
			$directory = file_get_contents( $path, false, null, $header_size, $count * 15 );
			return is_string( $directory ) && self::woff2_has_variations( $directory, $count );
		}

		$stride = 'ttf' === $format ? 16 : 20;
		$directory = file_get_contents( $path, false, null, $header_size, $count * $stride );
		if ( ! is_string( $directory ) || strlen( $directory ) !== $count * $stride ) {
			return false;
		}
		for ( $index = 0; $index < strlen( $directory ); $index += $stride ) {
			if ( 'fvar' !== substr( $directory, $index, 4 ) ) {
				continue;
			}
			$entry = unpack( 'Noffset/Nlength', substr( $directory, $index + ( 'ttf' === $format ? 8 : 4 ), 8 ) );
			return $entry['offset'] >= $header_size + strlen( $directory ) && $entry['length'] > 0 && $entry['length'] <= $size - $entry['offset'];
		}
		return false;
	}

	private static function woff2_has_variations( $directory, $count ) {
		$offset = 0;
		$has_variations = false;
		for ( $index = 0; $index < $count; ++$index ) {
			if ( ! isset( $directory[ $offset ] ) ) {
				return false;
			}
			$flags = ord( $directory[ $offset++ ] );
			$tag = $flags & 63;
			if ( 63 === $tag ) {
				$tag = substr( $directory, $offset, 4 );
				$offset += 4;
			}
			$version = $flags >> 6;
			$outline = in_array( $tag, array( 10, 11, 'glyf', 'loca' ), true );
			$transformed = $outline ? 3 !== $version : 0 !== $version;
			if ( ! self::skip_length( $directory, $offset ) || ( $transformed && ! self::skip_length( $directory, $offset ) ) ) {
				return false;
			}
			$has_variations = $has_variations || 47 === $tag || 'fvar' === $tag;
		}
		return $has_variations;
	}

	private static function skip_length( $directory, &$offset ) {
		for ( $index = 0; $index < 5 && isset( $directory[ $offset ] ); ++$index ) {
			if ( ord( $directory[ $offset++ ] ) < 128 ) {
				return true;
			}
		}
		return false;
	}
}
