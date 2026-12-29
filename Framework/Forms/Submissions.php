<?php

namespace ElementsKey\Framework\Forms;

defined( 'ABSPATH' ) || exit;

final class Submissions {

	private const POST_TYPE = 'elementskey_lead';
	private const PAGE = 'elementskey-submissions';
	private const CAPABILITY = 'manage_options';

	public static function register_post_type() {
		$args = array(
			'label' => esc_html__( 'Form Submissions', 'kph-widgets-for-elementor' ),
			'public' => false,
			'publicly_queryable' => false,
			'show_ui' => false,
			'show_in_rest' => false,
			'rewrite' => false,
			'query_var' => false,
			'supports' => false,
			'capabilities' => array(
				'edit_post' => self::CAPABILITY,
				'read_post' => self::CAPABILITY,
				'delete_post' => self::CAPABILITY,
				'edit_posts' => self::CAPABILITY,
				'edit_others_posts' => self::CAPABILITY,
				'publish_posts' => self::CAPABILITY,
				'read_private_posts' => self::CAPABILITY,
				'delete_posts' => self::CAPABILITY,
				'create_posts' => 'do_not_allow',
			),
		);
		register_post_type( self::POST_TYPE, $args );
		$args['label'] = esc_html__( 'Submission Files', 'kph-widgets-for-elementor' );
		register_post_type( Uploads::POST_TYPE, $args );
		add_action( 'before_delete_post', array( self::class, 'delete_files' ), 10, 2 );
		add_action( 'admin_post_elementskey_download_submission_file', array( self::class, 'download' ) );
		add_action( 'admin_post_' . Mailchimp::SAVE_ACTION, array( Mailchimp::class, 'save_key' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			'elementskey-settings',
			esc_html__( 'Form Submissions', 'kph-widgets-for-elementor' ),
			esc_html__( 'Submissions', 'kph-widgets-for-elementor' ),
			self::CAPABILITY,
			self::PAGE,
			array( self::class, 'render' )
		);
	}

	public static function store( $document_id, $widget_id, $form_name, array $fields, array $uploads = array() ) {
		$payload = wp_json_encode( array(
			'document' => $document_id,
			'widget' => $widget_id,
			'fields' => $fields,
		) );
		if ( false === $payload ) {
			return 0;
		}

		$submission_id = wp_insert_post( wp_slash( array(
			'post_type' => self::POST_TYPE,
			'post_status' => $uploads ? 'draft' : 'private',
			'post_title' => sanitize_text_field( $form_name ) ?: esc_html__( 'Contact Form', 'kph-widgets-for-elementor' ),
			'post_content' => $uploads ? '' : $payload,
		) ) );
		if ( ! $submission_id || ! $uploads ) {
			return $submission_id;
		}

		foreach ( $fields as &$field ) {
			if ( isset( $uploads[ $field['name'] ] ) ) {
				$file = $uploads[ $field['name'] ];
				$file_id = Uploads::store( $submission_id, $file );
				if ( ! $file_id ) {
					wp_delete_post( $submission_id, true );
					return 0;
				}
				$field['file'] = array( 'id' => $file_id, 'bytes' => $file['bytes'] );
			}
		}
		unset( $field );
		$payload = wp_json_encode( array( 'document' => $document_id, 'widget' => $widget_id, 'fields' => $fields ) );
		if ( false === $payload || ! wp_update_post( wp_slash( array( 'ID' => $submission_id, 'post_status' => 'private', 'post_content' => $payload ) ) ) ) {
			wp_delete_post( $submission_id, true );
			return 0;
		}
		return $submission_id;
	}

	public static function set_webhook_status( $submission_id, $delivered ) {
		update_post_meta( $submission_id, '_elementskey_webhook_status', $delivered ? 'delivered' : 'failed' );
	}

	public static function set_mailchimp_status( $submission_id, $delivered ) {
		update_post_meta( $submission_id, '_elementskey_mailchimp_status', $delivered ? 'delivered' : 'failed' );
	}

	public static function delete_files( $submission_id, $submission ) {
		if ( self::POST_TYPE !== $submission->post_type ) {
			return;
		}
		$files = get_posts( array(
			'post_type' => Uploads::POST_TYPE,
			'post_status' => 'private',
			'post_parent' => $submission_id,
			'fields' => 'ids',
			'posts_per_page' => -1,
		) );
		foreach ( $files as $file_id ) {
			wp_delete_post( $file_id, true );
		}
	}

	private static function file_nonce_action( $submission_id, $file_id ) {
		return 'elementskey_download_submission_file_' . $submission_id . '_' . $file_id;
	}

	private static function download_url( $submission_id, $file_id ) {
		return wp_nonce_url( add_query_arg( array(
			'action' => 'elementskey_download_submission_file',
			'submission' => $submission_id,
			'file' => $file_id,
		), admin_url( 'admin-post.php' ) ), self::file_nonce_action( $submission_id, $file_id ) );
	}

	public static function download() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to download submission files.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}
		$submission_id = absint( $_GET['submission'] ?? 0 );
		$file_id = absint( $_GET['file'] ?? 0 );
		check_admin_referer( self::file_nonce_action( $submission_id, $file_id ) );
		$submission = $submission_id ? get_post( $submission_id ) : null;
		$file = $file_id ? get_post( $file_id ) : null;
		if ( $submission && self::POST_TYPE === $submission->post_type && 'private' === $submission->post_status && $file && Uploads::POST_TYPE === $file->post_type && 'private' === $file->post_status && $submission_id === (int) $file->post_parent ) {
			$data = json_decode( $submission->post_content, true );
			foreach ( $data['fields'] ?? array() as $field ) {
				if ( $file_id === ( $field['file']['id'] ?? 0 ) ) {
					Uploads::stream( $file_id, $field['value'], $field['file']['bytes'] );
					break;
				}
			}
		}
		wp_die( esc_html__( 'This submission file could not be found.', 'kph-widgets-for-elementor' ), '', array( 'response' => 404 ) );
	}

	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view form submissions.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}

		$page  = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$query = self::query( $page, 20 );
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=elementskey_export_submissions' ), 'elementskey_export_submissions' );

		$month_query = new \WP_Query( array(
			'post_type' => self::POST_TYPE,
			'post_status' => 'private',
			'posts_per_page' => 1,
			'fields' => 'ids',
			'date_query' => array(
				array(
					'year' => (int) current_time( 'Y' ),
					'month' => (int) current_time( 'n' ),
				),
			),
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'ignore_sticky_posts' => true,
		) );
		$month_count = (int) $month_query->found_posts;

		$file_counts = wp_count_posts( Uploads::POST_TYPE );
		$file_count  = isset( $file_counts->private ) ? (int) $file_counts->private : 0;
		?>
		<div class="wrap elementskey-admin-wrap">
			<h1 class="elementskey-admin-page-heading-catch"><?php echo esc_html__( 'Form Submissions', 'kph-widgets-for-elementor' ); ?></h1>
			<div class="elementskey-admin-shell">
				<div class="elementskey-admin-hero">
					<div class="elementskey-admin-hero-left">
						<div class="elementskey-admin-hero-icon dashicons dashicons-email-alt" aria-hidden="true"></div>
						<div>
							<div class="elementskey-admin-hero-title"><?php esc_html_e( 'Form Submissions', 'kph-widgets-for-elementor' ); ?></div>
							<p><?php esc_html_e( 'Every lead captured by your KPH forms, in one inbox.', 'kph-widgets-for-elementor' ); ?></p>
						</div>
					</div>
					<div class="elementskey-admin-hero-actions">
						<span class="elementskey-admin-version">v<?php echo esc_html( ELEMENTSKEY_VERSION ); ?></span>
						<?php if ( $query->found_posts ) : ?>
							<a class="elementskey-admin-hero-btn" href="<?php echo esc_url( $export_url ); ?>">
								<span class="dashicons dashicons-download" aria-hidden="true"></span>
								<?php esc_html_e( 'Export CSV', 'kph-widgets-for-elementor' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<div class="elementskey-admin-stats-grid">
					<div class="elementskey-admin-stat-card">
						<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-blue dashicons dashicons-email-alt"></div>
						<div>
							<strong><?php echo esc_html( $query->found_posts ); ?></strong>
							<span><?php esc_html_e( 'Total Submissions', 'kph-widgets-for-elementor' ); ?></span>
						</div>
					</div>

					<div class="elementskey-admin-stat-card">
						<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-green dashicons dashicons-calendar-alt"></div>
						<div>
							<strong><?php echo esc_html( $month_count ); ?></strong>
							<span><?php esc_html_e( 'This Month', 'kph-widgets-for-elementor' ); ?></span>
						</div>
					</div>

					<div class="elementskey-admin-stat-card">
						<div class="elementskey-admin-stat-icon elementskey-admin-stat-icon-orange dashicons dashicons-paperclip"></div>
						<div>
							<strong><?php echo esc_html( $file_count ); ?></strong>
							<span><?php esc_html_e( 'Files Uploaded', 'kph-widgets-for-elementor' ); ?></span>
						</div>
					</div>
				</div>

				<div class="elementskey-admin-content-grid">
					<div class="elementskey-admin-main-column">
						<div class="elementskey-admin-panel">
							<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Submission Inbox', 'kph-widgets-for-elementor' ); ?></h2>
							<?php if ( ! $query->found_posts ) : ?>
								<div class="elementskey-admin-empty">
									<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
									<strong><?php esc_html_e( 'No submissions yet', 'kph-widgets-for-elementor' ); ?></strong>
									<p><?php esc_html_e( 'Submissions appear here after you enable Save to Submissions Inbox in the Form widget.', 'kph-widgets-for-elementor' ); ?></p>
								</div>
							<?php else : ?>
								<div class="elementskey-admin-table-wrap">
									<table class="elementskey-admin-table">
										<thead><tr>
											<th scope="col"><?php echo esc_html__( 'Received', 'kph-widgets-for-elementor' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Form', 'kph-widgets-for-elementor' ); ?></th>
											<th scope="col"><?php echo esc_html__( 'Submitted Fields', 'kph-widgets-for-elementor' ); ?></th>
										</tr></thead>
										<tbody>
										<?php foreach ( $query->posts as $submission ) : ?>
											<?php
											$data = json_decode( $submission->post_content, true );
											$document_id = absint( $data['document'] ?? 0 );
											$document_link = $document_id ? get_edit_post_link( $document_id ) : '';
											$webhook = get_post_meta( $submission->ID, '_elementskey_webhook_status', true );
											$mailchimp = get_post_meta( $submission->ID, '_elementskey_mailchimp_status', true );
											?>
											<tr>
												<td class="elementskey-admin-cell-nowrap"><?php echo esc_html( get_the_date( 'Y-m-d H:i', $submission ) ); ?></td>
												<td>
													<strong><?php echo esc_html( $submission->post_title ); ?></strong>
													<?php if ( $document_link ) : ?>
														<div class="elementskey-admin-cell-meta"><a class="elementskey-admin-link" href="<?php echo esc_url( $document_link ); ?>"><?php echo esc_html( get_the_title( $document_id ) ); ?></a></div>
													<?php endif; ?>
													<?php if ( 'delivered' === $webhook || 'failed' === $webhook ) : ?>
														<span class="elementskey-admin-status <?php echo 'delivered' === $webhook ? 'is-success' : 'is-error'; ?>"><?php echo 'delivered' === $webhook ? esc_html__( 'Webhook delivered', 'kph-widgets-for-elementor' ) : esc_html__( 'Webhook failed', 'kph-widgets-for-elementor' ); ?></span>
													<?php endif; ?>
													<?php if ( 'delivered' === $mailchimp || 'failed' === $mailchimp ) : ?>
														<span class="elementskey-admin-status <?php echo 'delivered' === $mailchimp ? 'is-success' : 'is-error'; ?>"><?php echo 'delivered' === $mailchimp ? esc_html__( 'Mailchimp delivered', 'kph-widgets-for-elementor' ) : esc_html__( 'Mailchimp failed', 'kph-widgets-for-elementor' ); ?></span>
													<?php endif; ?>
												</td>
												<td>
													<ul class="elementskey-admin-field-list">
														<?php foreach ( $data['fields'] ?? array() as $field ) : ?>
															<li>
																<span class="elementskey-admin-field-label"><?php echo esc_html( $field['label'] ); ?></span>
																<?php if ( ! empty( $field['file']['id'] ) ) : ?>
																	<a class="elementskey-admin-link" href="<?php echo esc_url( self::download_url( $submission->ID, $field['file']['id'] ) ); ?>"><?php echo esc_html( $field['value'] ); ?></a>
																<?php else : ?>
																	<span class="elementskey-admin-field-value"><?php echo nl2br( esc_html( $field['value'] ) ); ?></span>
																<?php endif; ?>
															</li>
														<?php endforeach; ?>
													</ul>
												</td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
								</div>
								<?php if ( $query->max_num_pages > 1 ) : ?>
									<div class="elementskey-admin-pagination">
										<?php echo wp_kses_post( paginate_links( array( 'current' => $page, 'total' => $query->max_num_pages, 'prev_text' => '&larr;', 'next_text' => '&rarr;' ) ) ); ?>
									</div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>

					<div class="elementskey-admin-sidebar">
						<?php self::render_mailchimp_settings(); ?>

						<div class="elementskey-admin-panel elementskey-admin-panel-tips">
							<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Inbox Tips', 'kph-widgets-for-elementor' ); ?></h2>
							<ul class="elementskey-admin-list">
								<li><?php esc_html_e( 'Enable Save to Submissions Inbox in each Form widget.', 'kph-widgets-for-elementor' ); ?></li>
								<li><?php esc_html_e( 'Export CSV to move leads into your CRM.', 'kph-widgets-for-elementor' ); ?></li>
								<li><?php esc_html_e( 'Uploaded files are private and only downloadable by admins.', 'kph-widgets-for-elementor' ); ?></li>
							</ul>
						</div>
					</div>
				</div>

				<div class="elementskey-admin-footer">
					<span class="elementskey-admin-footer-brand"><?php esc_html_e( 'KPH Widgets', 'kph-widgets-for-elementor' ); ?></span>
					<span class="elementskey-admin-footer-note"><?php echo esc_html( $query->found_posts ); ?> <?php esc_html_e( 'submissions', 'kph-widgets-for-elementor' ); ?> &middot; <?php echo esc_html( $file_count ); ?> <?php esc_html_e( 'files', 'kph-widgets-for-elementor' ); ?> &middot; <?php esc_html_e( 'Crafted for Elementor', 'kph-widgets-for-elementor' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	private static function render_mailchimp_settings() {
		$notice = sanitize_key( wp_unslash( $_GET['mailchimp_key'] ?? '' ) );
		?>
		<div class="elementskey-admin-panel">
			<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Mailchimp', 'kph-widgets-for-elementor' ); ?></h2>
			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success inline elementskey-admin-notice"><p><?php esc_html_e( 'Mailchimp settings saved.', 'kph-widgets-for-elementor' ); ?></p></div>
			<?php elseif ( 'invalid' === $notice ) : ?>
				<div class="notice notice-error inline elementskey-admin-notice"><p><?php esc_html_e( 'Enter a valid Mailchimp API key ending in its data center, such as -us21.', 'kph-widgets-for-elementor' ); ?></p></div>
			<?php endif; ?>

			<?php if ( Mailchimp::configured_by_constant() ) : ?>
				<span class="elementskey-admin-status is-info"><?php esc_html_e( 'Managed in wp-config.php', 'kph-widgets-for-elementor' ); ?></span>
				<p class="elementskey-admin-integration-note"><?php esc_html_e( 'The API key is managed in wp-config.php.', 'kph-widgets-for-elementor' ); ?></p>
			<?php else : ?>
				<?php if ( Mailchimp::is_configured() ) : ?>
					<span class="elementskey-admin-status is-success"><?php esc_html_e( 'Connected', 'kph-widgets-for-elementor' ); ?></span>
				<?php else : ?>
					<span class="elementskey-admin-status is-muted"><?php esc_html_e( 'Not configured', 'kph-widgets-for-elementor' ); ?></span>
				<?php endif; ?>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="elementskey-admin-form">
					<input type="hidden" name="action" value="<?php echo esc_attr( Mailchimp::SAVE_ACTION ); ?>">
					<?php wp_nonce_field( Mailchimp::SAVE_ACTION ); ?>
					<div class="elementskey-admin-form-body">
						<div class="elementskey-admin-field">
							<label for="elementskey-mailchimp-key"><?php esc_html_e( 'Mailchimp API Key', 'kph-widgets-for-elementor' ); ?></label>
							<input class="elementskey-admin-input" type="password" name="elementskey_mailchimp_api_key" id="elementskey-mailchimp-key" autocomplete="new-password">
							<?php if ( Mailchimp::is_configured() ) : ?>
								<p class="elementskey-admin-field-hint"><?php esc_html_e( 'An API key is configured. Leave this field blank to keep it.', 'kph-widgets-for-elementor' ); ?></p>
							<?php endif; ?>
						</div>

						<?php if ( Mailchimp::is_configured() ) : ?>
							<label class="elementskey-admin-check">
								<input type="checkbox" name="elementskey_remove_mailchimp_key" value="1">
								<span>
									<strong><?php esc_html_e( 'Remove saved API key', 'kph-widgets-for-elementor' ); ?></strong>
									<small><?php esc_html_e( 'New submissions will stop syncing to Mailchimp.', 'kph-widgets-for-elementor' ); ?></small>
								</span>
							</label>
						<?php endif; ?>

						<div class="elementskey-admin-form-actions">
							<button type="submit" class="button button-primary elementskey-admin-save-btn"><?php esc_html_e( 'Save Mailchimp Settings', 'kph-widgets-for-elementor' ); ?></button>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to export form submissions.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'elementskey_export_submissions' );

		$stream = fopen( 'php://output', 'w' );
		if ( false === $stream ) {
			wp_die( esc_html__( 'The export could not be opened.', 'kph-widgets-for-elementor' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="kph-form-submissions.csv"' );
		fputcsv( $stream, array( 'Submission ID', 'Received', 'Form', 'Document ID', 'Widget ID', 'Field Name', 'Field Label', 'Value' ), ',', '"', '' );

		$page = 1;
		do {
			$query = self::query( $page, 100, 'ASC' );
			foreach ( $query->posts as $submission ) {
				$data = json_decode( $submission->post_content, true );
				foreach ( $data['fields'] ?? array() as $field ) {
					$row = array(
						$submission->ID,
						$submission->post_date,
						$submission->post_title,
						$data['document'],
						$data['widget'],
						$field['name'],
						$field['label'],
						$field['value'],
					);
					fputcsv( $stream, array_map( array( self::class, 'csv_cell' ), $row ), ',', '"', '' );
				}
			}
			++$page;
		} while ( $page <= $query->max_num_pages );

		exit;
	}

	private static function query( $page, $limit, $order = 'DESC' ) {
		return new \WP_Query( array(
			'post_type' => self::POST_TYPE,
			'post_status' => 'private',
			'posts_per_page' => $limit,
			'paged' => $page,
			'orderby' => 'ID',
			'order' => $order,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'ignore_sticky_posts' => true,
		) );
	}

	private static function csv_cell( $value ) {
		$value = (string) $value;
		return preg_match( '/^(?:[\x00-\x20]*[=+\-@]|[\t\r\n])/u', $value ) ? "'" . $value : $value;
	}
}
