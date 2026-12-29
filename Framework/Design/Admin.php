<?php

namespace ElementsKey\Framework\Design;

defined( 'ABSPATH' ) || exit;

final class Admin {

	private const PAGE = 'elementskey-design';
	private const ACTION = 'elementskey_design_assets';

	public static function register() {
		add_action( 'admin_menu', array( self::class, 'register_menu' ), 20 );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	public static function register_menu() {
		$page = add_submenu_page(
			'elementskey-settings',
			__( 'Design Assets', 'kph-widgets-for-elementor' ),
			__( 'Design Assets', 'kph-widgets-for-elementor' ),
			'manage_options',
			self::PAGE,
			array( self::class, 'render' )
		);
		if ( $page ) {
			add_action( 'load-' . $page, array( self::class, 'load_assets' ) );
		}
	}

	public static function load_assets() {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
	}

	public static function enqueue_assets() {
		$dependencies = array( 'dashicons' );
		DesignAssets::enqueue_styles();
		wp_enqueue_style( 'elementskey-design-admin', ELEMENTSKEY_URL . 'assets/css/design-admin.css', $dependencies, (string) filemtime( ELEMENTSKEY_PATH . 'assets/css/design-admin.css' ) );
		if ( 'fonts' === self::view() && isset( $_GET['add'] ) && current_user_can( 'upload_files' ) ) {
			wp_enqueue_script( 'elementskey-design-admin', ELEMENTSKEY_URL . 'assets/js/design-admin.js', array(), (string) filemtime( ELEMENTSKEY_PATH . 'assets/js/design-admin.js' ), true );
		}
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot manage design assets.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );

		$result    = 'invalid';
		$operation = self::field( 'design_action' );
		$view      = in_array( $operation, array( 'add_icons', 'remove_icon' ), true ) ? 'icons' : 'fonts';
		$context   = array();
		if ( isset( $_POST['manage_asset'] ) && is_string( $_POST['manage_asset'] ) ) {
			$context = array( 'add' => '1', 'asset' => sanitize_text_field( self::field( 'manage_asset' ) ) );
		}
		switch ( $operation ) {
			case 'add_font':
				if ( current_user_can( 'upload_files' ) ) {
					$result = self::add_fonts();
				}
				break;
			case 'add_icons':
				if ( current_user_can( 'upload_files' ) ) {
					$result = self::add_icons();
				}
				break;
			case 'remove_font':
				$id = absint( self::field( 'asset_id' ) );
				if ( 'attachment' === get_post_type( $id ) && delete_post_meta( $id, DesignAssets::FONT_META ) ) {
					$result = 'removed';
				}
				break;
			case 'remove_icon':
				$id = absint( self::field( 'asset_id' ) );
				if ( DesignAssets::ICON_TYPE === get_post_type( $id ) && wp_trash_post( $id ) ) {
					$result = 'removed';
				}
				break;
		}

		if ( 'invalid' === $result && in_array( $operation, array( 'add_font', 'add_icons' ), true ) ) {
			$context += array( 'add' => '1' );
		}
		wp_safe_redirect( self::url( $view, $context + array( 'design_result' => $result ) ) );
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Form helpers run only from save(), after check_admin_referer().
	private static function field( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function posted_array( $key, $sanitize ) {
		return isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? map_deep( wp_unslash( $_POST[ $key ] ), $sanitize ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep() with the callback passed by the caller (absint, sanitize_key, sanitize_text_field).
	}

	private static function uploaded_files( $key ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each file is validated by upload_extension(), FontFile/SvgIcon/IconPack and media_handle_upload().
		return isset( $_FILES[ $key ] ) && is_array( $_FILES[ $key ] ) ? $_FILES[ $key ] : array();
	}

	private static function view() {
		$view = isset( $_GET['view'] ) && is_string( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'fonts';
		return in_array( $view, array( 'fonts', 'icons' ), true ) ? $view : 'fonts';
	}

	private static function url( $view, array $args = array() ) {
		return add_query_arg( array_map( 'rawurlencode', array( 'page' => self::PAGE, 'view' => $view ) + $args ), admin_url( 'admin.php' ) );
	}

	private static function upload_extension( $file ) {
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return '';
		}
		return strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
	}

	private static function add_fonts() {
		$family = sanitize_text_field( self::field( isset( $_POST['manage_asset'] ) ? 'manage_asset' : 'font_family' ) );
		$files  = self::uploaded_files( 'font_files' );
		$names  = $files['name'] ?? array();
		$weights = self::posted_array( 'font_weight', 'absint' );
		$styles  = self::posted_array( 'font_style', 'sanitize_key' );
		if ( '' === $family || ! is_array( $names ) || ! is_array( $weights ) || ! is_array( $styles ) ) {
			return 'invalid';
		}

		$added = 0;
		foreach ( array_keys( $names ) as $index ) {
			$weight = is_int( $weights[ $index ] ?? null ) ? $weights[ $index ] : 0;
			$style  = is_string( $styles[ $index ] ?? null ) ? $styles[ $index ] : '';
			$max_weight = self::font_number( 'font_weight_max', $index );
			$min_width  = self::font_number( 'font_width_min', $index );
			$max_width  = self::font_number( 'font_width_max', $index );
			if ( self::add_font( self::upload_row( $files, $index ), compact( 'family', 'weight', 'style', 'max_weight', 'min_width', 'max_width' ) ) ) {
				++$added;
			}
		}

		if ( ! $added ) {
			return 'invalid';
		}
		return $added === count( $names ) ? 'font_added' : 'font_partial';
	}

	private static function font_number( $field, $index ) {
		$values = self::posted_array( $field, 'sanitize_text_field' );
		$value  = $values[ $index ] ?? '';
		if ( '' === $value ) {
			return 0;
		}
		return is_string( $value ) && ctype_digit( $value ) ? (int) $value : -1;
	}

	private static function upload_row( array $files, $index ) {
		return array(
			'name'     => $files['name'][ $index ] ?? null,
			'type'     => $files['type'][ $index ] ?? '',
			'tmp_name' => $files['tmp_name'][ $index ] ?? null,
			'error'    => $files['error'][ $index ] ?? null,
			'size'     => $files['size'][ $index ] ?? 0,
		);
	}

	private static function add_font( array $file, array $face ) {
		$format = self::upload_extension( $file );
		$variable = 0 !== $face['max_weight'] || 0 !== $face['min_width'] || 0 !== $face['max_width'];
		if ( ! $format || ! in_array( $face['style'], array( 'normal', 'italic' ), true ) ) {
			return false;
		}
		if ( $variable ) {
			$weight = $face['weight'];
			$max    = $face['max_weight'];
			$width  = $face['min_width'];
			$wide   = $face['max_width'];
			if ( $weight < 1 || $max < $weight || $max > 1000 || $width < 0 || $wide < $width || $wide > 1000 || ( 0 === $width && 0 !== $wide ) ) {
				return false;
			}
		} elseif ( ! in_array( $face['weight'], range( 100, 900, 100 ), true ) ) {
			return false;
		}
		if ( ! FontFile::validate( $file['tmp_name'], $format, $variable ) ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$mime = array( $format => FontFile::mime_type( $file['tmp_name'], $format ) );
		$allow_font = static function ( $mimes ) use ( $mime ) {
			return $mime + $mimes;
		};
		add_filter( 'upload_mimes', $allow_font );
		$_FILES['kph_font_upload'] = $file;
		try {
			$id = media_handle_upload( 'kph_font_upload', 0, array( 'post_title' => $face['family'] ), array( 'test_form' => false, 'mimes' => $mime ) );
		} finally {
			unset( $_FILES['kph_font_upload'] );
			remove_filter( 'upload_mimes', $allow_font );
		}
		if ( is_wp_error( $id ) ) {
			return false;
		}

		return (bool) update_post_meta( $id, DesignAssets::FONT_META, wp_slash( $face + array( 'format' => $format ) ) );
	}

	private static function add_icons() {
		$existing = isset( $_POST['manage_asset'] );
		$set = sanitize_text_field( self::field( $existing ? 'manage_asset' : 'icon_set' ) );
		$files = self::uploaded_files( 'icon_files' );
		$names = $files['name'] ?? array();
		if ( ! is_array( $names ) || ( ! $existing && '' === $set ) ) {
			return 'invalid';
		}

		$added = 0;
		$total = 0;
		foreach ( $names as $index => $name ) {
			$file = self::upload_row( $files, $index );
			$extension = self::upload_extension( $file );
			if ( 'zip' === $extension ) {
				$before = $total;
				foreach ( IconPack::read( $file['tmp_name'] ) as list( $label, $svg ) ) {
					++$total;
					$added += (int) self::save_icon( $label, $svg, $set );
				}
				if ( $before === $total ) {
					++$total;
				}
			} else {
				++$total;
				if ( 'svg' === $extension ) {
					$added += (int) self::save_icon( pathinfo( $name, PATHINFO_FILENAME ), file_get_contents( $file['tmp_name'] ), $set );
				}
			}
		}

		if ( ! $added ) {
			return 'invalid';
		}
		return $added === $total ? 'icons_added' : 'partial';
	}

	private static function save_icon( $label, $svg, $set ) {
		$label = sanitize_text_field( str_replace( array( '-', '_' ), ' ', $label ) );
		return '' !== $label && DesignAssets::add_icon( $label, $svg, $set );
	}

	// phpcs:enable WordPress.Security.NonceVerification.Missing

	private static function form_fields( $operation ) {
		?>
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>" />
		<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
		<input type="hidden" name="design_action" value="<?php echo esc_attr( $operation ); ?>" />
		<?php
	}

	private static function notice() {
		$result = isset( $_GET['design_result'] ) && is_string( $_GET['design_result'] ) ? sanitize_key( wp_unslash( $_GET['design_result'] ) ) : '';
		$messages = array(
			'font_added' => __( 'Font variations published.', 'kph-widgets-for-elementor' ),
			'font_partial' => __( 'Some font variations were added. Check the remaining files and try again.', 'kph-widgets-for-elementor' ),
			'icons_added' => __( 'Icon set saved.', 'kph-widgets-for-elementor' ),
			'partial'    => __( 'Some icons were added. Check that the other files are supported SVGs or ZIP icon packs.', 'kph-widgets-for-elementor' ),
			'removed'    => __( 'Asset removed.', 'kph-widgets-for-elementor' ),
			'invalid'    => __( 'The change could not be saved. Check the settings or file format and try again.', 'kph-widgets-for-elementor' ),
		);
		if ( isset( $messages[ $result ] ) ) {
			$type = 'invalid' === $result ? 'error' : ( in_array( $result, array( 'partial', 'font_partial' ), true ) ? 'warning' : 'success' );
			wp_admin_notice( esc_html( $messages[ $result ] ), array( 'type' => $type, 'dismissible' => true ) );
		}
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$view = self::view();
		$tabs = array(
			'fonts' => array( __( 'Custom Fonts', 'kph-widgets-for-elementor' ), 'editor-textcolor' ),
			'icons' => array( __( 'Custom Icons', 'kph-widgets-for-elementor' ), 'star-filled' ),
		);
		if ( ! isset( $tabs[ $view ] ) ) {
			$view = 'fonts';
		}

		$action = admin_url( 'admin-post.php' );
		?>
		<div class="wrap kph-design">
			<a class="kph-design-back" href="<?php echo esc_url( admin_url( 'admin.php?page=elementskey-settings' ) ); ?>">
				<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'KPH Widgets', 'kph-widgets-for-elementor' ); ?>
			</a>
			<header class="kph-design-hero">
				<h1><?php esc_html_e( 'Design Assets', 'kph-widgets-for-elementor' ); ?></h1>
			</header>
			<div class="wp-header-end"></div>
			<?php self::notice(); ?>
			<nav class="kph-design-nav" aria-label="<?php esc_attr_e( 'Design Assets sections', 'kph-widgets-for-elementor' ); ?>">
				<?php foreach ( $tabs as $key => $tab ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" <?php echo $key === $view ? 'aria-current="page"' : ''; ?>>
						<span class="dashicons dashicons-<?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span>
						<?php echo esc_html( $tab[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php self::library_panel( $view, $action ); ?>
		</div>
		<?php
	}

	private static function library_panel( $view, $action ) {
		$is_font = 'fonts' === $view;
		$groups  = $is_font ? self::font_families() : DesignAssets::icon_sets();
		$name    = isset( $_GET['asset'] ) && is_string( $_GET['asset'] ) ? sanitize_text_field( wp_unslash( $_GET['asset'] ) ) : null;
		$assets  = null !== $name ? ( $groups[ $name ] ?? array() ) : array();
		$manage  = (bool) $assets;
		$adding  = current_user_can( 'upload_files' ) && isset( $_GET['add'] ) && ( null === $name || $manage );
		$add_label = $is_font ? __( 'Add New Font', 'kph-widgets-for-elementor' ) : __( 'Add New Icon Set', 'kph-widgets-for-elementor' );

		if ( $manage ) {
			$title = self::asset_name( $name );
		} elseif ( $adding ) {
			$title = $add_label;
		} else {
			$title = $is_font ? __( 'Custom Fonts', 'kph-widgets-for-elementor' ) : __( 'Custom Icons', 'kph-widgets-for-elementor' );
		}
		?>
		<section class="kph-design-card" aria-labelledby="kph-library-heading">
			<?php if ( $manage || $adding ) : ?>
				<a class="kph-design-back" href="<?php echo esc_url( self::url( $view ) ); ?>">
					<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
					<?php echo $is_font ? esc_html__( 'Back to fonts', 'kph-widgets-for-elementor' ) : esc_html__( 'Back to icon sets', 'kph-widgets-for-elementor' ); ?>
				</a>
			<?php endif; ?>
			<div class="kph-design-card-head">
				<?php if ( $is_font ) : ?>
					<span class="kph-design-mark kph-design-mark--font" aria-hidden="true">Aa</span>
				<?php else : ?>
					<span class="kph-design-mark kph-design-mark--icon dashicons dashicons-star-filled" aria-hidden="true"></span>
				<?php endif; ?>
				<div>
					<h2 id="kph-library-heading"><?php echo esc_html( $title ); ?></h2>
					<?php if ( ! $manage && ! $adding ) : ?>
						<p><?php if ( $is_font ) {
							esc_html_e( 'Find your font families under KPH Custom Fonts in Elementor.', 'kph-widgets-for-elementor' );
						} else {
							esc_html_e( 'Each set appears as a tab in the Elementor icon library.', 'kph-widgets-for-elementor' );
						} ?></p>
					<?php endif; ?>
				</div>
				<?php if ( ! $manage && ! $adding && current_user_can( 'upload_files' ) ) : ?>
					<a class="kph-design-button kph-design-add" href="<?php echo esc_url( self::url( $view, array( 'add' => '1' ) ) ); ?>">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php echo esc_html( $add_label ); ?>
					</a>
				<?php endif; ?>
			</div>
			<?php
			if ( ! $manage && ! $adding ) {
				self::group_list( $groups, $view );
			} else {
				if ( $manage ) {
					self::asset_list( $assets, $is_font, $name, $action );
				}
				if ( $adding ) {
					self::upload_form( $view, $manage ? $name : null, $action );
				}
			}
			?>
		</section>
		<?php
	}

	private static function font_families() {
		$families = array();
		foreach ( DesignAssets::fonts() as $font ) {
			$families[ $font['family'] ][] = $font;
		}
		uksort( $families, 'strnatcasecmp' );
		return $families;
	}

	private static function asset_name( $name ) {
		return '' === $name ? __( 'KPH Icons', 'kph-widgets-for-elementor' ) : (string) $name;
	}

	private static function group_list( array $groups, $view ) {
		$is_font = 'fonts' === $view;
		if ( ! $groups ) {
			?>
			<p class="kph-design-empty"><?php echo $is_font ? esc_html__( 'No font families yet.', 'kph-widgets-for-elementor' ) : esc_html__( 'No icon sets yet.', 'kph-widgets-for-elementor' ); ?></p>
			<?php
			return;
		}
		?>
		<ul class="kph-design-asset-list" role="list">
			<?php foreach ( $groups as $name => $assets ) : ?>
				<li class="kph-design-asset">
					<div class="kph-design-samples" aria-hidden="true">
						<?php foreach ( array_slice( $assets, 0, $is_font ? 1 : 3 ) as $asset ) {
							self::asset_preview( $asset, $is_font );
						} ?>
					</div>
					<div class="kph-design-asset-label">
						<strong><?php echo esc_html( self::asset_name( $name ) ); ?></strong>
						<?php
						$count = count( $assets );
						$label = $is_font
							? /* translators: %s: number of font variations. */ _n( '%s variation', '%s variations', $count, 'kph-widgets-for-elementor' )
							: /* translators: %s: number of icons. */ _n( '%s icon', '%s icons', $count, 'kph-widgets-for-elementor' );
						?>
						<span><?php echo esc_html( sprintf( $label, number_format_i18n( $count ) ) ); ?></span>
					</div>
					<a class="kph-design-secondary kph-design-manage" href="<?php echo esc_url( self::url( $view, array( 'add' => '1', 'asset' => (string) $name ) ) ); ?>">
						<?php esc_html_e( 'Manage', 'kph-widgets-for-elementor' ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private static function upload_form( $view, $name, $action ) {
		$is_font = 'fonts' === $view;
		$manage  = null !== $name;
		?>
		<form class="kph-design-form kph-design-publish" method="post" enctype="multipart/form-data" action="<?php echo esc_url( $action ); ?>">
			<?php self::form_fields( $is_font ? 'add_font' : 'add_icons' ); ?>
			<?php if ( $manage ) : ?>
				<input type="hidden" name="manage_asset" value="<?php echo esc_attr( $name ); ?>" />
				<h3><?php echo $is_font ? esc_html__( 'Add font variations', 'kph-widgets-for-elementor' ) : esc_html__( 'Add icons to this set', 'kph-widgets-for-elementor' ); ?></h3>
			<?php else : ?>
				<label class="kph-design-field">
					<span><?php echo $is_font ? esc_html__( 'Font family name', 'kph-widgets-for-elementor' ) : esc_html__( 'Icon set name', 'kph-widgets-for-elementor' ); ?></span>
					<input type="text" name="<?php echo $is_font ? 'font_family' : 'icon_set'; ?>" required />
				</label>
			<?php endif; ?>
			<?php if ( $is_font ) : ?>
				<div class="kph-design-variations" data-kph-variations>
					<?php self::font_row(); ?>
				</div>
				<template id="kph-font-variation"><?php self::font_row(); ?></template>
				<template id="kph-variable-font-variation"><?php self::font_row( true ); ?></template>
				<div class="kph-design-form-actions">
					<button type="button" class="kph-design-secondary" data-kph-font-template="kph-font-variation" hidden><?php esc_html_e( 'Add Font Variation', 'kph-widgets-for-elementor' ); ?></button>
					<button type="button" class="kph-design-secondary" data-kph-font-template="kph-variable-font-variation" hidden><?php esc_html_e( 'Add Variable Font', 'kph-widgets-for-elementor' ); ?></button>
				</div>
			<?php else : ?>
				<div class="kph-design-upload">
					<label for="kph-icon-files"><?php esc_html_e( 'Icon files', 'kph-widgets-for-elementor' ); ?></label>
					<span class="kph-design-format">SVG / ZIP</span>
					<input id="kph-icon-files" type="file" name="icon_files[]" accept=".svg,.zip,image/svg+xml,application/zip" aria-describedby="kph-icon-help" multiple required />
					<p class="kph-design-help" id="kph-icon-help"><?php esc_html_e( 'Upload SVG files or a ZIP with SVG icons, an IcoMoon selection, or an SVG icon font.', 'kph-widgets-for-elementor' ); ?></p>
				</div>
			<?php endif; ?>
			<div class="kph-design-form-actions">
				<button type="submit" class="kph-design-button"><?php echo $manage ? esc_html__( 'Update', 'kph-widgets-for-elementor' ) : esc_html__( 'Publish', 'kph-widgets-for-elementor' ); ?></button>
				<a class="kph-design-cancel" href="<?php echo esc_url( self::url( $view ) ); ?>"><?php esc_html_e( 'Cancel', 'kph-widgets-for-elementor' ); ?></a>
			</div>
		</form>
		<?php
	}

	private static function font_row( $variable = false ) {
		?>
		<div class="kph-design-variation<?php echo $variable ? ' kph-design-variation--variable' : ''; ?>">
			<?php if ( $variable ) : ?>
				<strong><?php esc_html_e( 'Variable font', 'kph-widgets-for-elementor' ); ?></strong>
				<label class="kph-design-field">
					<span><?php esc_html_e( 'Minimum weight', 'kph-widgets-for-elementor' ); ?></span>
					<input type="number" name="font_weight[]" min="1" max="1000" value="100" required />
				</label>
				<label class="kph-design-field">
					<span><?php esc_html_e( 'Maximum weight', 'kph-widgets-for-elementor' ); ?></span>
					<input type="number" name="font_weight_max[]" min="1" max="1000" value="900" required />
				</label>
				<label class="kph-design-field">
					<span><?php esc_html_e( 'Minimum width (%)', 'kph-widgets-for-elementor' ); ?></span>
					<input type="number" name="font_width_min[]" min="1" max="1000" />
				</label>
				<label class="kph-design-field">
					<span><?php esc_html_e( 'Maximum width (%)', 'kph-widgets-for-elementor' ); ?></span>
					<input type="number" name="font_width_max[]" min="1" max="1000" />
				</label>
				<p class="kph-design-help"><?php esc_html_e( 'Use the ranges provided with the font. Leave both width fields blank if the font only varies by weight.', 'kph-widgets-for-elementor' ); ?></p>
			<?php else : ?>
				<input type="hidden" name="font_weight_max[]" value="" />
				<input type="hidden" name="font_width_min[]" value="" />
				<input type="hidden" name="font_width_max[]" value="" />
				<label class="kph-design-field">
					<span><?php esc_html_e( 'Weight', 'kph-widgets-for-elementor' ); ?></span>
					<select name="font_weight[]">
						<?php foreach ( range( 100, 900, 100 ) as $weight ) : ?>
							<option value="<?php echo esc_attr( $weight ); ?>" <?php selected( 400, $weight ); ?>><?php echo esc_html( $weight ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<label class="kph-design-field">
				<span><?php esc_html_e( 'Style', 'kph-widgets-for-elementor' ); ?></span>
				<select name="font_style[]">
					<option value="normal"><?php esc_html_e( 'Normal', 'kph-widgets-for-elementor' ); ?></option>
					<option value="italic"><?php esc_html_e( 'Italic', 'kph-widgets-for-elementor' ); ?></option>
				</select>
			</label>
			<label class="kph-design-field kph-design-variation-file">
				<span><?php esc_html_e( 'Font file', 'kph-widgets-for-elementor' ); ?> <small class="kph-design-format"><?php echo $variable ? 'TTF / WOFF / WOFF2' : 'WOFF / WOFF2'; ?></small></span>
				<input type="file" name="font_files[]" accept="<?php echo $variable ? '.ttf,.woff,.woff2' : '.woff,.woff2'; ?>" required />
			</label>
			<button type="button" class="kph-design-remove" data-kph-remove-variation><?php esc_html_e( 'Remove', 'kph-widgets-for-elementor' ); ?></button>
		</div>
		<?php
	}

	private static function asset_preview( array $asset, $is_font ) {
		if ( $is_font ) {
			$style = 'font-family:' . wp_json_encode( $asset['family'], JSON_UNESCAPED_UNICODE ) . ';font-weight:' . absint( $asset['weight'] ) . ';font-style:' . ( 'italic' === $asset['style'] ? 'italic' : 'normal' );
			?>
			<span class="kph-design-preview kph-design-preview--font" aria-hidden="true" style="<?php echo esc_attr( $style ); ?>">Aa</span>
			<?php
		} else {
			?>
			<span class="kph-design-preview" aria-hidden="true"><span class="kph-svg-icon kph-icon-<?php echo esc_attr( sanitize_html_class( $asset['slug'] ) ); ?>"></span></span>
			<?php
		}
	}

	private static function asset_list( array $assets, $is_font, $name, $action ) {
		?>
		<ul class="kph-design-asset-list" role="list">
			<?php foreach ( $assets as $asset ) : ?>
				<?php
				$label = $is_font ? $asset['weight'] . ( empty( $asset['max_weight'] ) ? '' : '–' . $asset['max_weight'] ) . ' · ' . ( 'italic' === $asset['style'] ? __( 'Italic', 'kph-widgets-for-elementor' ) : __( 'Normal', 'kph-widgets-for-elementor' ) ) : $asset['label'];
				?>
				<li class="kph-design-asset">
					<?php self::asset_preview( $asset, $is_font ); ?>
					<div class="kph-design-asset-label">
						<strong><?php echo esc_html( $label ); ?></strong>
						<?php if ( $is_font ) : ?>
							<span><?php echo esc_html( strtoupper( $asset['format'] ) ); ?></span>
						<?php endif; ?>
					</div>
					<form method="post" action="<?php echo esc_url( $action ); ?>">
						<?php self::form_fields( $is_font ? 'remove_font' : 'remove_icon' ); ?>
						<input type="hidden" name="manage_asset" value="<?php echo esc_attr( $name ); ?>" />
						<input type="hidden" name="asset_id" value="<?php echo esc_attr( $asset['id'] ); ?>" />
						<button type="submit" class="kph-design-remove" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: asset name. */ __( 'Remove %s', 'kph-widgets-for-elementor' ), $label ) ); ?>"><?php esc_html_e( 'Remove', 'kph-widgets-for-elementor' ); ?></button>
					</form>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}

