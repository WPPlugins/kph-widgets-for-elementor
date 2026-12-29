<?php

namespace ElementsKey\Framework\Forms;

defined( 'ABSPATH' ) || exit;

final class Uploads {

	public const POST_TYPE = 'elementskey_leadfile';
	public const TOTAL_LIMIT = 10 * 1024 * 1024;
	private const CHUNK_BYTES = 256 * 1024;
	private const MIME_TYPES = array(
		'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png' => 'image/png',
		'gif' => 'image/gif',
		'webp' => 'image/webp',
		'pdf' => 'application/pdf',
		'txt' => 'text/plain',
	);

	private static function extensions( array $settings ) {
		$configured = explode( ',', strtolower( $settings['elementskey_form_allowed_types'] ?? 'jpg,jpeg,png,pdf' ) );
		$valid = array_intersect( array_keys( self::MIME_TYPES ), array_map( 'trim', $configured ) );
		$allowed = get_allowed_mime_types();
		return array_filter( $valid, static function ( $extension ) use ( $allowed ) {
			return wp_check_filetype( 'upload.' . $extension, $allowed )['type'] === self::MIME_TYPES[ $extension ];
		} );
	}

	public static function accept( array $settings ) {
		return implode( ',', array_map( static function ( $extension ) {
			return '.' . $extension;
		}, self::extensions( $settings ) ) );
	}

	public static function validate( $file, array $settings, $remaining ) {
		if ( null === $file || UPLOAD_ERR_NO_FILE === ( $file['error'] ?? null ) ) {
			return array();
		}
		$size_error = __( 'The file exceeds the size limit for this form.', 'kph-widgets-for-elementor' );
		if ( in_array( $file['error'] ?? null, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			return new \WP_Error( 'upload_size', $size_error );
		}
		$invalid = __( 'The file upload failed. Choose a file and try again.', 'kph-widgets-for-elementor' );
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'upload_failed', $invalid );
		}

		$name = sanitize_file_name( $file['name'] );
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$path = $file['tmp_name'];
		$bytes = filesize( $path );
		$limit = min( self::TOTAL_LIMIT, wp_max_upload_size(), max( 1, (int) ( $settings['elementskey_form_max_file_size'] ?? 5 ) ) * MB_IN_BYTES );
		if ( false === $bytes || 0 === $bytes ) {
			return new \WP_Error( 'upload_failed', $invalid );
		}
		if ( $bytes > $limit || $bytes > $remaining ) {
			return new \WP_Error( 'upload_size', $size_error );
		}

		if ( ! in_array( $extension, self::extensions( $settings ), true ) ) {
			return new \WP_Error( 'upload_type', __( 'This file type is not allowed.', 'kph-widgets-for-elementor' ) );
		}
		$mime = self::MIME_TYPES[ $extension ];
		$checked = wp_check_filetype_and_ext( $path, $name, array( $extension => $mime ) );
		if ( $checked['type'] !== $mime || $checked['ext'] !== $extension || ! self::matches_content( $path, $mime, $bytes ) ) {
			return new \WP_Error( 'upload_type', __( 'This file type is not allowed.', 'kph-widgets-for-elementor' ) );
		}

		return array( 'name' => $name, 'original' => $file['name'], 'path' => $path, 'bytes' => $bytes );
	}

	private static function matches_content( $path, $mime, $bytes ) {
		if ( 0 === strpos( $mime, 'image/' ) ) {
			return wp_get_image_mime( $path ) === $mime;
		}
		$finfo = function_exists( 'finfo_open' ) ? finfo_open( FILEINFO_MIME_TYPE ) : false;
		if ( $finfo ) {
			return finfo_file( $finfo, $path ) === $mime;
		}
		if ( 'application/pdf' === $mime ) {
			$header = file_get_contents( $path, false, null, 0, 8 );
			$trailer = file_get_contents( $path, false, null, max( 0, $bytes - 1024 ) );
			return is_string( $header ) && preg_match( '/\A%PDF-[0-9]\.[0-9]\z/', $header ) && is_string( $trailer ) && preg_match( '/%%EOF\s*\z/', $trailer );
		}
		$text = file_get_contents( $path );
		return is_string( $text ) && preg_match( '//u', $text ) && ! preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text );
	}

	public static function store( $submission_id, array $file ) {
		$file_id = wp_insert_post( wp_slash( array(
			'post_type' => self::POST_TYPE,
			'post_status' => 'private',
			'post_parent' => $submission_id,
			'post_title' => $file['name'],
		) ) );
		$remaining = $file['bytes'];
		if ( $file_id ) {
			for ( $index = 0; $remaining > 0; ++$index ) {
				$length = min( $remaining, self::CHUNK_BYTES );
				$chunk = file_get_contents( $file['path'], false, null, $index * self::CHUNK_BYTES, $length );
				if ( false === $chunk || strlen( $chunk ) !== $length || ! add_post_meta( $file_id, '_elementskey_file_chunk_' . $index, base64_encode( $chunk ), true ) ) {
					break;
				}
				$remaining -= $length;
			}
		}
		if ( $file_id && 0 !== $remaining ) {
			wp_delete_post( $file_id, true );
			return 0;
		}
		return $file_id;
	}

	public static function stream( $file_id, $filename, $bytes ) {
		if ( $bytes < 1 || $bytes > self::TOTAL_LIMIT ) {
			return false;
		}
		$contents = '';
		for ( $index = 0, $remaining = $bytes; $remaining > 0; ++$index ) {
			$length = min( $remaining, self::CHUNK_BYTES );
			$chunk = base64_decode( get_post_meta( $file_id, '_elementskey_file_chunk_' . $index, true ), true );
			if ( false === $chunk || strlen( $chunk ) !== $length ) {
				return false;
			}
			$contents .= $chunk;
			$remaining -= $length;
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . rawurlencode( $filename ) . '"; filename*=UTF-8\'\'' . rawurlencode( $filename ) );
		header( 'Content-Length: ' . $bytes );
		header( 'X-Content-Type-Options: nosniff' );
		echo $contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary download sent as an octet-stream attachment.
		exit;
	}
}
