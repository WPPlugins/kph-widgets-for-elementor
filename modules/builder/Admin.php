<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
namespace ElementsKey\Modules\HeaderFooter;

use ElementsKey\Framework\Cache\Cache;
use ElementsKey\Framework\Conditions\ConditionManager;

defined( 'ABSPATH' ) || exit;

class Admin {

	private $cache;
	private $condition_manager;

	public function __construct( Cache $cache, ConditionManager $condition_manager ) {
		$this->cache             = $cache;
		$this->condition_manager = $condition_manager;

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_head', array( $this, 'hide_notices' ) );
		add_action( 'wp_ajax_elementskey_hf_create_template', array( $this, 'ajax_create_template' ) );
		add_action( 'wp_ajax_elementskey_hf_update_conditions', array( $this, 'ajax_update_conditions' ) );
		add_action( 'wp_ajax_elementskey_hf_get_template_conditions', array( $this, 'ajax_get_template_conditions' ) );
		add_action( 'wp_ajax_elementskey_hf_duplicate_template', array( $this, 'ajax_duplicate_template' ) );
		add_action( 'wp_ajax_elementskey_hf_bulk_action', array( $this, 'ajax_bulk_action' ) );
		add_action( 'wp_ajax_elementskey_hf_reorder_templates', array( $this, 'ajax_reorder_templates' ) );
		add_action( 'wp_ajax_elementskey_hf_export_template', array( $this, 'ajax_export_template' ) );
		add_action( 'wp_ajax_elementskey_hf_import_template', array( $this, 'ajax_import_template' ) );
		add_action( 'wp_ajax_elementskey_hf_get_posts', array( $this, 'ajax_get_posts' ) );
		add_action( 'admin_post_elementskey_hf_restore', array( $this, 'handle_restore' ) );
		add_filter( 'post_row_actions', array( $this, 'add_row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-elementskey_builder', array( $this, 'add_bulk_actions' ) );
	}

	public function hide_notices() {
		$screen = get_current_screen();
		if ( $screen && ( false !== strpos( $screen->id, 'elementskey-hf' ) || false !== strpos( $screen->id, 'elementskey-builder' ) ) ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	public function register_admin_menu() {
		add_submenu_page(
			'elementskey-settings',
			__( 'Builder', 'kph-widgets-for-elementor' ),
			__( 'Builder', 'kph-widgets-for-elementor' ),
			'manage_options',
			'elementskey-builder',
			array( $this, 'render_admin_page' )
		);
	}

	public function render_admin_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filter links are plain navigation, no nonce needed.
		$status_view = isset( $_GET['elementskey_status'] ) ? sanitize_key( $_GET['elementskey_status'] ) : 'all';
		if ( ! in_array( $status_view, array( 'all', 'published', 'trash' ), true ) ) {
			$status_view = 'all';
		}

		$statuses = array(
			'all'       => array( 'publish', 'draft' ),
			'published' => array( 'publish' ),
			'trash'     => array( 'trash' ),
		);

		$type_labels = array(
			'header'       => __( 'Header', 'kph-widgets-for-elementor' ),
			'footer'       => __( 'Footer', 'kph-widgets-for-elementor' ),
			'single'       => __( 'Single Post', 'kph-widgets-for-elementor' ),
			'archive'      => __( 'Archive', 'kph-widgets-for-elementor' ),
			'search'       => esc_html__( 'Search Results', 'kph-widgets-for-elementor' ),
			'404'          => __( '404 Page', 'kph-widgets-for-elementor' ),
			'announcement' => __( 'Announcement', 'kph-widgets-for-elementor' ),
			'bottom_bar'   => __( 'Bottom Bar', 'kph-widgets-for-elementor' ),
			'popup'        => esc_html__( 'Popup', 'kph-widgets-for-elementor' ),
			'loop'         => __( 'Loop Item', 'kph-widgets-for-elementor' ),
			'section'      => __( 'Section', 'kph-widgets-for-elementor' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$type_labels['woo_single']  = esc_html__( 'Single Product', 'kph-widgets-for-elementor' );
			$type_labels['woo_archive'] = esc_html__( 'Shop Archive', 'kph-widgets-for-elementor' );
		}

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filter links are plain navigation, no nonce needed.
		$type_view = isset( $_GET['elementskey_type'] ) ? sanitize_key( $_GET['elementskey_type'] ) : '';
		if ( ! isset( $type_labels[ $type_view ] ) ) {
			$type_view = '';
		}

		$type_counts = array();
		foreach ( array_keys( $type_labels ) as $type_key ) {
			$type_counts[ $type_key ] = count( $this->get_templates( $type_key, array( 'publish', 'draft' ) ) );
		}

		$templates         = $this->get_templates( $type_view, $statuses[ $status_view ] );
		$all_pages         = get_pages();
		$hf_counts         = wp_count_posts( 'elementskey_builder' );
		$library_templates = array_merge(
			$this->get_templates( 'loop', array( 'publish', 'draft', 'trash' ) ),
			$this->get_templates( 'section', array( 'publish', 'draft', 'trash' ) )
		);
		$publish_count     = isset( $hf_counts->publish ) ? (int) $hf_counts->publish : 0;
		$draft_count       = isset( $hf_counts->draft ) ? (int) $hf_counts->draft : 0;
		$trash_count       = isset( $hf_counts->trash ) ? (int) $hf_counts->trash : 0;
		$all_count         = $publish_count + $draft_count + count(
			array_filter(
				$library_templates,
				function ( $p ) {
					return 'trash' !== $p->post_status;
				}
			)
		);
		$pub_count         = $publish_count + count(
			array_filter(
				$library_templates,
				function ( $p ) {
					return 'publish' === $p->post_status;
				}
			)
		);
		$trash_count      += count(
			array_filter(
				$library_templates,
				function ( $p ) {
					return 'trash' === $p->post_status;
				}
			)
		);
		$page_url          = admin_url( 'admin.php?page=elementskey-builder' );
		$base_url          = $type_view ? add_query_arg( 'elementskey_type', $type_view, $page_url ) : $page_url;

		// translators: %s: Template type name (Header, Footer, etc.).
		$create_label = $type_view ? sprintf( __( 'Add New %s', 'kph-widgets-for-elementor' ), $type_labels[ $type_view ] ) : __( 'Add New Template', 'kph-widgets-for-elementor' );
		$create_type  = $type_view ? $type_view : 'header';
		?>
		<div class="wrap elementskey-hf-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Builder', 'kph-widgets-for-elementor' ); ?></h1>

			<a href="#" class="page-title-action elementskey-hf-create-btn" data-type="<?php echo esc_attr( $create_type ); ?>"><?php echo esc_html( $create_label ); ?></a>
			<a href="#" class="page-title-action elementskey-hf-import-btn"><?php esc_html_e( 'Import', 'kph-widgets-for-elementor' ); ?></a>

			<hr class="wp-header-end">

			<nav class="nav-tab-wrapper elementskey-hf-type-tabs">
				<a href="<?php echo esc_url( remove_query_arg( 'elementskey_type', $page_url ) ); ?>" class="nav-tab <?php echo '' === $type_view ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'All', 'kph-widgets-for-elementor' ); ?> <span class="count">(<?php echo esc_html( $all_count ); ?>)</span></a>
				<?php foreach ( $type_labels as $type_key => $type_label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'elementskey_type', $type_key, $page_url ) ); ?>" class="nav-tab <?php echo $type_key === $type_view ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $type_label ); ?> <span class="count">(<?php echo esc_html( $type_counts[ $type_key ] ); ?>)</span></a>
				<?php endforeach; ?>
			</nav>

			<ul class="subsubsub">
				<li class="all"><a href="<?php echo esc_url( $base_url ); ?>" class="<?php echo 'all' === $status_view ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'kph-widgets-for-elementor' ); ?> <span class="count">(<?php echo esc_html( $all_count ); ?>)</span></a> |</li>
				<li class="published"><a href="<?php echo esc_url( add_query_arg( 'elementskey_status', 'published', $base_url ) ); ?>" class="<?php echo 'published' === $status_view ? 'current' : ''; ?>"><?php esc_html_e( 'Published', 'kph-widgets-for-elementor' ); ?> <span class="count">(<?php echo esc_html( $pub_count ); ?>)</span></a> |</li>
				<li class="trash"><a href="<?php echo esc_url( add_query_arg( 'elementskey_status', 'trash', $base_url ) ); ?>" class="<?php echo 'trash' === $status_view ? 'current' : ''; ?>"><?php esc_html_e( 'Trash', 'kph-widgets-for-elementor' ); ?> <span class="count">(<?php echo esc_html( $trash_count ); ?>)</span></a></li>
			</ul>

			<p class="elementskey-hf-list-sub">
			<?php
				// translators: %s: Number of templates.
				echo esc_html( sprintf( _n( '%s template found', '%s templates found', count( $templates ), 'kph-widgets-for-elementor' ), number_format_i18n( count( $templates ) ) ) );
			?>
			</p>

			<div class="elementskey-hf-bulk-bar">
				<select id="elementskey-hf-bulk-action">
					<option value=""><?php esc_html_e( 'Bulk Actions', 'kph-widgets-for-elementor' ); ?></option>
					<?php if ( 'trash' === $status_view ) : ?>
						<option value="restore"><?php esc_html_e( 'Restore', 'kph-widgets-for-elementor' ); ?></option>
						<option value="delete"><?php esc_html_e( 'Delete Permanently', 'kph-widgets-for-elementor' ); ?></option>
					<?php else : ?>
						<option value="trash"><?php esc_html_e( 'Trash', 'kph-widgets-for-elementor' ); ?></option>
						<option value="activate"><?php esc_html_e( 'Activate', 'kph-widgets-for-elementor' ); ?></option>
						<option value="deactivate"><?php esc_html_e( 'Deactivate', 'kph-widgets-for-elementor' ); ?></option>
					<?php endif; ?>
				</select>
				<button type="button" class="button" id="elementskey-hf-bulk-apply" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_bulk' ) ); ?>"><?php esc_html_e( 'Apply', 'kph-widgets-for-elementor' ); ?></button>
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list elementskey-hf-table">
				<thead>
					<tr>
						<th id="cb" scope="col" class="manage-column check-column"><input type="checkbox" id="elementskey-hf-select-all" /></th>
						<th scope="col" class="manage-column column-title column-primary"><?php esc_html_e( 'Title', 'kph-widgets-for-elementor' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Type', 'kph-widgets-for-elementor' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Status', 'kph-widgets-for-elementor' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Display Conditions', 'kph-widgets-for-elementor' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Date', 'kph-widgets-for-elementor' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $templates ) ) : ?>
						<tr><td colspan="6">
						<?php
							// translators: %1$s: Template type name, %2$s: Create template button label.
							echo esc_html( sprintf( __( 'No %1$stemplates found. Click "%2$s" to create one.', 'kph-widgets-for-elementor' ), $type_view ? strtolower( $type_labels[ $type_view ] ) . ' ' : '', $create_label ) );
						?>
						</td></tr>
					<?php else : ?>
						<?php foreach ( $templates as $post ) : ?>
							<?php
							$post_id     = $post->ID;
							$is_loop     = 'elementor_library' === $post->post_type;
							$type        = $is_loop
								? get_post_meta( $post_id, '_elementor_template_type', true )
								: get_post_meta( $post_id, '_elementskey_hf_template_type', true );
							$conditions  = $is_loop ? array() : get_post_meta( $post_id, '_elementskey_hf_conditions', true );
							$is_trash    = 'trash' === $post->post_status;
							$is_active   = 'publish' === $post->post_status;
							$cond_label  = $this->get_conditions_label( $conditions );
							$edit_url    = add_query_arg(
								array(
									'action' => 'elementor',
									'post'   => $post_id,
								),
								admin_url( 'post.php' )
							);
							$restore_url = wp_nonce_url(
								add_query_arg(
									array(
										'action' => 'elementskey_hf_restore',
										'id'     => $post_id,
									),
									admin_url( 'admin-post.php' )
								),
								'elementskey_hf_restore_' . $post_id
							);
							?>
							<tr data-id="<?php echo esc_attr( $post_id ); ?>" class="<?php echo $is_trash ? 'elementskey-hf-trash-row' : ''; ?>">
								<th scope="row" class="check-column"><input type="checkbox" class="elementskey-hf-cb" value="<?php echo esc_attr( $post_id ); ?>" /></th>
								<td class="column-title column-primary">
									<div class="elementskey-hf-type-chip-mobile">
										<?php $this->render_type_badge( $type ); ?>
									</div>
									<strong><a class="row-title" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $post->post_title ); ?></a></strong>
									<?php if ( 'popup' === $type && ! $is_trash ) : ?>
										<br><code><?php echo esc_html( '#kph-popup-' . $post_id ); ?></code>
									<?php endif; ?>
									<?php if ( $is_trash ) : ?>
										<div class="row-actions">
											<span class="restore"><a href="<?php echo esc_url( $restore_url ); ?>"><?php esc_html_e( 'Restore', 'kph-widgets-for-elementor' ); ?></a> | </span>
											<span class="trash"><a href="<?php echo esc_url( get_delete_post_link( $post_id ) ); ?>" class="elementskey-hf-trash"><?php esc_html_e( 'Delete Permanently', 'kph-widgets-for-elementor' ); ?></a></span>
										</div>
									<?php else : ?>
										<div class="row-actions">
											<span class="edit"><a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit with Elementor', 'kph-widgets-for-elementor' ); ?></a> | </span>
											<span class="elementskey-hf-dup"><a href="#" class="elementskey-hf-duplicate-btn" data-id="<?php echo esc_attr( $post_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate', 'kph-widgets-for-elementor' ); ?></a> | </span>
											<span class="elementskey-hf-export"><a href="#" class="elementskey-hf-export-btn" data-id="<?php echo esc_attr( $post_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_export' ) ); ?>"><?php esc_html_e( 'Export', 'kph-widgets-for-elementor' ); ?></a> | </span>
											<span class="trash"><a href="<?php echo esc_url( get_delete_post_link( $post_id ) ); ?>" class="elementskey-hf-trash"><?php esc_html_e( 'Trash', 'kph-widgets-for-elementor' ); ?></a></span>
										</div>
									<?php endif; ?>
								</td>
								<td><?php $this->render_type_badge( $type ); ?></td>
								<td>
									<?php if ( $is_trash ) : ?>
										<span class="elementskey-hf-badge elementskey-hf-badge-trash"><?php esc_html_e( 'Trashed', 'kph-widgets-for-elementor' ); ?></span>
									<?php elseif ( $is_active ) : ?>
										<span class="elementskey-hf-badge elementskey-hf-badge-active"><?php esc_html_e( 'Active', 'kph-widgets-for-elementor' ); ?></span>
									<?php else : ?>
										<span class="elementskey-hf-badge elementskey-hf-badge-inactive"><?php esc_html_e( 'Inactive', 'kph-widgets-for-elementor' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<div class="elementskey-hf-cond-cell">
										<?php if ( ! empty( $conditions ) ) : ?>
											<div class="elementskey-hf-cond-chips">
												<?php foreach ( (array) $conditions as $cond ) : ?>
													<?php
													$cond_id    = $cond['condition'] ?? '';
													$all        = $this->condition_manager->get_conditions();
													$label      = isset( $all[ $cond_id ]['label'] ) ? $all[ $cond_id ]['label'] : $cond_id;
													$is_exclude = 'exclude' === ( $cond['type'] ?? '' );
													?>
													<span class="elementskey-hf-cond-chip <?php echo $is_exclude ? 'elementskey-hf-cond-chip-exclude' : ''; ?>">
														<?php if ( $is_exclude ) : ?>
															<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 3l6 6M9 3l-6 6"/></svg>
														<?php else : ?>
															<svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2.5 6h7M6 2.5v7"/></svg>
														<?php endif; ?>
														<?php echo esc_html( $label ); ?>
													</span>
												<?php endforeach; ?>
											</div>
										<?php else : ?>
											<span class="elementskey-hf-cond-empty"><?php esc_html_e( 'All Website', 'kph-widgets-for-elementor' ); ?></span>
										<?php endif; ?>
										<?php if ( ! $is_trash ) : ?>
											<button type="button" class="elementskey-hf-edit-cond" data-id="<?php echo esc_attr( $post_id ); ?>">
												<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M10 1.5l2.5 2.5L4.5 12H2v-2.5L10 1.5z"/></svg>
												<?php esc_html_e( 'Edit', 'kph-widgets-for-elementor' ); ?>
											</button>
										<?php endif; ?>
									</div>
								</td>
								<td class="elementskey-hf-date-cell">
									<span class="elementskey-hf-date"><?php echo esc_html( get_the_date( 'M j, Y', $post ) ); ?></span>
									<span class="elementskey-hf-time"><?php echo esc_html( get_the_time( 'g:i a', $post ) ); ?></span>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php $this->render_create_modal( $all_pages ); ?>
		<?php $this->render_conditions_modal(); ?>
		<?php $this->render_import_modal(); ?>
		<?php
	}

	private function render_import_modal() {
		?>
		<div id="elementskey-hf-import-modal" class="elementskey-hf-modal-overlay" style="display:none;">
			<div class="elementskey-hf-modal">
				<div class="elementskey-hf-modal-header">
					<div class="elementskey-hf-modal-header-icon dashicons dashicons-upload"></div>
					<div>
						<h2><?php esc_html_e( 'Import Template', 'kph-widgets-for-elementor' ); ?></h2>
						<p class="elementskey-hf-modal-subtitle"><?php esc_html_e( 'Upload a previously exported .json file', 'kph-widgets-for-elementor' ); ?></p>
					</div>
					<button type="button" class="elementskey-hf-modal-close">&times;</button>
				</div>
				<div class="elementskey-hf-modal-body">
					<form id="elementskey-hf-import-form">
						<div class="elementskey-hf-field">
							<label><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select JSON File', 'kph-widgets-for-elementor' ); ?></label>
							<div class="elementskey-hf-dropzone" id="elementskey-hf-dropzone">
								<span class="dashicons dashicons-cloud-upload"></span>
								<p><strong><?php esc_html_e( 'Drop your .json file here', 'kph-widgets-for-elementor' ); ?></strong> <?php esc_html_e( 'or click to browse', 'kph-widgets-for-elementor' ); ?></p>
								<span class="elementskey-hf-dropzone-help"><?php esc_html_e( 'File exported from the Export button', 'kph-widgets-for-elementor' ); ?></span>
								<span class="elementskey-hf-dropzone-file"></span>
								<input type="file" name="import_file" accept=".json" required />
							</div>
						</div>
					</form>
				</div>
				<div class="elementskey-hf-modal-footer">
					<button type="button" class="elementskey-hf-btn-cancel" data-close-modal><?php esc_html_e( 'Cancel', 'kph-widgets-for-elementor' ); ?></button>
					<button type="button" class="elementskey-hf-btn-primary elementskey-hf-import-submit" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_import' ) ); ?>">
						<?php esc_html_e( 'Import Template', 'kph-widgets-for-elementor' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	private function render_create_modal( $pages ) {
		?>
		<div id="elementskey-hf-create-modal" class="elementskey-hf-modal-overlay" style="display:none;">
			<div class="elementskey-hf-modal">
				<div class="elementskey-hf-modal-header">
					<div class="elementskey-hf-modal-header-icon dashicons dashicons-editor-kitchensink"></div>
					<div>
						<h2><?php esc_html_e( 'Create', 'kph-widgets-for-elementor' ); ?> <span class="elementskey-hf-modal-type-label"><?php esc_html_e( 'Header', 'kph-widgets-for-elementor' ); ?></span> <?php esc_html_e( 'Template', 'kph-widgets-for-elementor' ); ?></h2>
						<p class="elementskey-hf-modal-subtitle"><?php esc_html_e( 'Set up a new template with display rules', 'kph-widgets-for-elementor' ); ?></p>
					</div>
					<button type="button" class="elementskey-hf-modal-close">&times;</button>
				</div>
				<div class="elementskey-hf-modal-body">
					<form id="elementskey-hf-create-form">
						<input type="hidden" name="type" value="" />

						<div class="elementskey-hf-field">
							<label><span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Template Name', 'kph-widgets-for-elementor' ); ?></label>
							<input type="text" name="name" placeholder="<?php esc_attr_e( 'e.g. Main Header, Footer v2', 'kph-widgets-for-elementor' ); ?>" required />
						</div>

						<div class="elementskey-hf-field">
							<label><span class="dashicons dashicons-layout"></span> <?php esc_html_e( 'Template Type', 'kph-widgets-for-elementor' ); ?></label>
							<select name="template_type" id="elementskey-hf-create-type">
								<option value="header"><?php esc_html_e( 'Header', 'kph-widgets-for-elementor' ); ?></option>
								<option value="footer"><?php esc_html_e( 'Footer', 'kph-widgets-for-elementor' ); ?></option>
								<option value="single"><?php esc_html_e( 'Single Post Template', 'kph-widgets-for-elementor' ); ?></option>
								<option value="archive"><?php esc_html_e( 'Archive (Category / Tag / Loop)', 'kph-widgets-for-elementor' ); ?></option>
								<option value="search"><?php echo esc_html__( 'Search Results', 'kph-widgets-for-elementor' ); ?></option>
								<option value="404"><?php esc_html_e( '404 Page', 'kph-widgets-for-elementor' ); ?></option>
								<option value="announcement"><?php esc_html_e( 'Announcement Bar', 'kph-widgets-for-elementor' ); ?></option>
								<option value="bottom_bar"><?php esc_html_e( 'Bottom Bar', 'kph-widgets-for-elementor' ); ?></option>
								<option value="popup"><?php echo esc_html__( 'Popup', 'kph-widgets-for-elementor' ); ?></option>
								<?php if ( class_exists( 'WooCommerce' ) ) : ?>
									<option value="woo_single"><?php echo esc_html__( 'Single Product', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woo_archive"><?php echo esc_html__( 'Shop Archive', 'kph-widgets-for-elementor' ); ?></option>
								<?php endif; ?>
								<option value="loop"><?php esc_html_e( 'Loop Item Template', 'kph-widgets-for-elementor' ); ?></option>
								<option value="section"><?php esc_html_e( 'Section Template', 'kph-widgets-for-elementor' ); ?></option>
							</select>
						</div>

						<div class="elementskey-hf-field-row">
							<div class="elementskey-hf-field">
								<label><span class="dashicons dashicons-layout"></span> <?php esc_html_e( 'Display Condition', 'kph-widgets-for-elementor' ); ?></label>
																<select name="condition">
									<option value="entire_site"><?php esc_html_e( 'Entire Website', 'kph-widgets-for-elementor' ); ?></option>
									<option value="front_page"><?php esc_html_e( 'Front Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="home_page"><?php esc_html_e( 'Home / Blog Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="custom_url"><?php esc_html_e( 'Custom URL', 'kph-widgets-for-elementor' ); ?></option>
									<option value="singular"><?php esc_html_e( 'All Singular', 'kph-widgets-for-elementor' ); ?></option>
									<option value="singular:post_type:post"><?php esc_html_e( 'All Blog Posts', 'kph-widgets-for-elementor' ); ?></option>
									<option value="singular:post_type:page"><?php esc_html_e( 'All Pages', 'kph-widgets-for-elementor' ); ?></option>
									<option value="archive"><?php esc_html_e( 'All Archives', 'kph-widgets-for-elementor' ); ?></option>
									<?php
									$elementskey_archive_condition_taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
									foreach ( $elementskey_archive_condition_taxonomies as $elementskey_tax ) :
										if ( in_array( $elementskey_tax->name, array( 'elementor_library', 'elementskey_builder', 'nav_menu', 'link_category' ), true ) ) {
											continue;
										}
										?>
										<option value="archive:taxonomy:<?php echo esc_attr( $elementskey_tax->name ); ?>">
										<?php
											// translators: %s: Taxonomy name.
											echo esc_html( sprintf( __( 'All %s Archives', 'kph-widgets-for-elementor' ), $elementskey_tax->labels->name ) );
										?>
										</option>
										<?php
										$elementskey_terms = get_terms(
											array(
												'taxonomy' => $elementskey_tax->name,
												'hide_empty' => false,
												'number'   => 50,
											)
										);
										if ( ! is_wp_error( $elementskey_terms ) ) {
											foreach ( $elementskey_terms as $elementskey_term ) {
												?>
												<option value="archive:taxonomy:<?php echo esc_attr( $elementskey_tax->name ); ?>:term:<?php echo esc_attr( $elementskey_term->slug ); ?>"><?php echo esc_html( $elementskey_tax->labels->name ); ?>: <?php echo esc_html( $elementskey_term->name ); ?></option>
												<?php
											}
										}
									endforeach;
									?>
									<option value="search"><?php esc_html_e( 'Search Results', 'kph-widgets-for-elementor' ); ?></option>
									<option value="404"><?php esc_html_e( '404 Page', 'kph-widgets-for-elementor' ); ?></option>
								</select>
							</div>

							<?php if ( class_exists( 'WooCommerce' ) ) : ?>
							<div class="elementskey-hf-field">
								<label><span class="dashicons dashicons-cart"></span> <?php esc_html_e( 'WooCommerce', 'kph-widgets-for-elementor' ); ?></label>
								<select name="woo">
									<option value=""><?php esc_html_e( 'None', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:shop"><?php esc_html_e( 'Shop Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:product"><?php esc_html_e( 'Product Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:cart"><?php esc_html_e( 'Cart Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:checkout"><?php esc_html_e( 'Checkout Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:account"><?php esc_html_e( 'My Account Page', 'kph-widgets-for-elementor' ); ?></option>
									<option value="woocommerce:product_archive"><?php esc_html_e( 'Product Archive', 'kph-widgets-for-elementor' ); ?></option>
								</select>
							</div>
							<?php endif; ?>
						</div>

						<div class="elementskey-hf-field-row">
							<div class="elementskey-hf-field">
								<label><span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Include Pages', 'kph-widgets-for-elementor' ); ?></label>
								<select name="include_pages[]" class="elementskey-hf-page-select" multiple>
									<?php foreach ( $pages as $page ) : ?>
										<option value="<?php echo esc_attr( $page->ID ); ?>"><?php echo esc_html( $page->post_title ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="elementskey-hf-select-hint"><?php esc_html_e( 'Hold Ctrl to select multiple', 'kph-widgets-for-elementor' ); ?></span>
								<button type="button" class="elementskey-hf-clear-select" data-target="include_pages"><?php esc_html_e( 'Clear', 'kph-widgets-for-elementor' ); ?></button>
							</div>

							<div class="elementskey-hf-field">
								<label><span class="dashicons dashicons-dismiss"></span> <?php esc_html_e( 'Exclude Pages', 'kph-widgets-for-elementor' ); ?></label>
								<select name="exclude_pages[]" class="elementskey-hf-page-select" multiple>
									<?php foreach ( $pages as $page ) : ?>
										<option value="<?php echo esc_attr( $page->ID ); ?>"><?php echo esc_html( $page->post_title ); ?></option>
									<?php endforeach; ?>
								</select>
								<span class="elementskey-hf-select-hint"><?php esc_html_e( 'Hold Ctrl to select multiple', 'kph-widgets-for-elementor' ); ?></span>
								<button type="button" class="elementskey-hf-clear-select" data-target="exclude_pages"><?php esc_html_e( 'Clear', 'kph-widgets-for-elementor' ); ?></button>
							</div>
						</div>

						<div class="elementskey-hf-field-row elementskey-hf-field-checkboxes">
							<div class="elementskey-hf-field elementskey-hf-field-inline">
								<label class="elementskey-hf-checkbox-label">
									<input type="checkbox" name="disable_theme" value="yes" />
									<span class="elementskey-hf-checkbox-ui"></span>
									<span class="elementskey-hf-checkbox-content">
										<strong><?php esc_html_e( 'Disable Theme Header', 'kph-widgets-for-elementor' ); ?></strong>
										<span class="elementskey-hf-field-desc"><?php esc_html_e( 'Replace theme header with Elementor', 'kph-widgets-for-elementor' ); ?></span>
									</span>
								</label>
							</div>
						</div>
					</form>
				</div>
				<div class="elementskey-hf-modal-footer">
					<button type="button" class="elementskey-hf-btn-cancel" data-close-modal><?php esc_html_e( 'Cancel', 'kph-widgets-for-elementor' ); ?></button>
					<button type="button" class="elementskey-hf-btn-primary elementskey-hf-create-submit" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_create' ) ); ?>">
						<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
						<?php esc_html_e( 'Create & Edit', 'kph-widgets-for-elementor' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	private function render_conditions_modal() {
		?>
		<div id="elementskey-hf-conditions-modal" class="elementskey-hf-modal-overlay" style="display:none;">
			<div class="elementskey-hf-modal">
				<div class="elementskey-hf-modal-header">
					<div class="elementskey-hf-modal-header-icon dashicons dashicons-filter"></div>
					<div>
						<h2><?php esc_html_e( 'Edit Display Conditions', 'kph-widgets-for-elementor' ); ?></h2>
						<p class="elementskey-hf-modal-subtitle"><?php esc_html_e( 'Control where this template appears', 'kph-widgets-for-elementor' ); ?></p>
					</div>
					<button type="button" class="elementskey-hf-modal-close">&times;</button>
				</div>
				<div class="elementskey-hf-modal-body">
					<form id="elementskey-hf-conditions-form">
						<input type="hidden" name="template_id" value="" />
						<div class="elementskey-hf-cond-search">
							<span class="dashicons dashicons-search"></span>
							<input type="text" id="elementskey-hf-cond-search" placeholder="<?php esc_attr_e( 'Search conditions...', 'kph-widgets-for-elementor' ); ?>" />
							<button type="button" class="elementskey-hf-cond-search-clear" title="<?php esc_attr_e( 'Clear', 'kph-widgets-for-elementor' ); ?>">&times;</button>
						</div>
						<div class="elementskey-hf-conditions-list"></div>
						<p>
							<button type="button" class="button elementskey-hf-add-condition-row">+ <?php esc_html_e( 'Add Condition', 'kph-widgets-for-elementor' ); ?></button>
						</p>
						<hr style="margin:16px 0;border:none;border-top:1px solid #e2e4e7;">
						<p style="margin:0 0 8px;font-weight:600;color:#1e1e1e;"><?php esc_html_e( 'Template Settings', 'kph-widgets-for-elementor' ); ?></p>
						<p class="elementskey-hf-field-desc" style="margin:0 0 12px;">
							<?php esc_html_e( 'Sticky, transparent, schedule and other behavior settings are managed inside the Elementor editor (Settings panel).', 'kph-widgets-for-elementor' ); ?>
						</p>
						<div class="elementskey-hf-field-row elementskey-hf-field-checkboxes elementskey-hf-conditions-settings">
							<div class="elementskey-hf-field elementskey-hf-field-inline">
								<label class="elementskey-hf-checkbox-label">
									<input type="checkbox" name="disable_theme" value="yes" />
									<span class="elementskey-hf-checkbox-ui"></span>
									<span class="elementskey-hf-checkbox-content">
										<strong><?php esc_html_e( 'Disable Theme Header', 'kph-widgets-for-elementor' ); ?></strong>
										<span class="elementskey-hf-field-desc"><?php esc_html_e( 'Hide theme header with CSS', 'kph-widgets-for-elementor' ); ?></span>
									</span>
								</label>
							</div>
						</div>
						<p style="margin:12px 0 8px;font-weight:600;color:#1e1e1e;"><?php esc_html_e( 'Device Visibility', 'kph-widgets-for-elementor' ); ?></p>
						<div class="elementskey-hf-device-toggles">
							<label class="elementskey-hf-device-toggle">
								<input type="checkbox" name="device_desktop" value="yes" checked />
								<span class="elementskey-hf-device-btn">
									<span class="dashicons dashicons-desktop"></span>
									<span class="elementskey-hf-device-label"><?php esc_html_e( 'Desktop', 'kph-widgets-for-elementor' ); ?></span>
								</span>
							</label>
							<label class="elementskey-hf-device-toggle">
								<input type="checkbox" name="device_tablet" value="yes" checked />
								<span class="elementskey-hf-device-btn">
									<span class="dashicons dashicons-tablet"></span>
									<span class="elementskey-hf-device-label"><?php esc_html_e( 'Tablet', 'kph-widgets-for-elementor' ); ?></span>
								</span>
							</label>
							<label class="elementskey-hf-device-toggle">
								<input type="checkbox" name="device_mobile" value="yes" checked />
								<span class="elementskey-hf-device-btn">
									<span class="dashicons dashicons-smartphone"></span>
									<span class="elementskey-hf-device-label"><?php esc_html_e( 'Mobile', 'kph-widgets-for-elementor' ); ?></span>
								</span>
							</label>
						</div>
					</form>
				</div>
				<div class="elementskey-hf-modal-footer">
					<button type="button" class="elementskey-hf-btn-cancel" data-close-modal><?php esc_html_e( 'Cancel', 'kph-widgets-for-elementor' ); ?></button>
					<button type="button" class="elementskey-hf-btn-primary elementskey-hf-conditions-save" data-nonce="<?php echo esc_attr( wp_create_nonce( 'elementskey_hf_conditions' ) ); ?>">
						<?php esc_html_e( 'Save Conditions', 'kph-widgets-for-elementor' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'elementskey-hf' ) && false === strpos( $hook, 'elementskey-builder' ) ) {
			return;
		}

		$css_file = __DIR__ . '/assets/css/admin.css';
		$css_ver  = file_exists( $css_file ) ? filemtime( $css_file ) : ELEMENTSKEY_VERSION;
		wp_enqueue_style(
			'elementskey-hf-admin-style',
			plugin_dir_url( __FILE__ ) . 'assets/css/admin.css',
			array(),
			$css_ver
		);

		wp_add_inline_style(
			'elementskey-hf-admin-style',
			'.notice,.updated,.error,.update-nag{display:none!important}'
		);

		$js_file = __DIR__ . '/assets/js/admin.js';
		$js_ver  = file_exists( $js_file ) ? filemtime( $js_file ) : ELEMENTSKEY_VERSION;
		wp_enqueue_script(
			'elementskey-hf-admin-script',
			plugin_dir_url( __FILE__ ) . 'assets/js/admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			$js_ver,
			true
		);

		wp_localize_script(
			'elementskey-hf-admin-script',
			'elementskeyHFData',
			array(
				'ajax_url'      => admin_url( 'admin-ajax.php' ),
				'conditions'    => $this->condition_manager->get_conditions_grouped(),
				'reorder_nonce' => wp_create_nonce( 'elementskey_hf_reorder' ),
				'strings'       => array(
					'include' => __( 'Include', 'kph-widgets-for-elementor' ),
					'exclude' => __( 'Exclude', 'kph-widgets-for-elementor' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- UI string, not a query argument.
				),
			)
		);
	}

	public function ajax_create_template() {
		check_ajax_referer( 'elementskey_hf_create', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$name          = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$type          = isset( $_POST['template_type'] ) ? sanitize_key( $_POST['template_type'] ) : ( isset( $_POST['type'] ) ? sanitize_key( $_POST['type'] ) : '' );
		$condition     = isset( $_POST['condition'] ) ? sanitize_text_field( wp_unslash( $_POST['condition'] ) ) : '';
		$woo           = isset( $_POST['woo'] ) ? sanitize_text_field( wp_unslash( $_POST['woo'] ) ) : '';
		$include_pgs   = isset( $_POST['include_pages'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['include_pages'] ) ) : array();
		$exclude_pgs   = isset( $_POST['exclude_pages'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['exclude_pages'] ) ) : array();
		$disable_theme = ! empty( $_POST['disable_theme'] );

		$woo_template = in_array( $type, array( 'woo_single', 'woo_archive' ), true );
		$standard_template = in_array( $type, array( 'header', 'footer', 'single', 'archive', 'search', '404', 'announcement', 'bottom_bar', 'popup', 'loop', 'section' ), true );
		if ( empty( $name ) || ( ! $standard_template && ! ( $woo_template && class_exists( 'WooCommerce' ) ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Name and type are required.', 'kph-widgets-for-elementor' ) ) );
		}

		// Loop templates use elementor_library post type (like Elementor Pro)
		if ( in_array( $type, array( 'loop', 'section' ), true ) ) {
			$post_id = wp_insert_post(
				array(
					'post_title'  => $name,
					'post_type'   => 'elementor_library',
					'post_status' => 'publish',
				)
			);

			if ( is_wp_error( $post_id ) ) {
						wp_send_json_error( array( 'message' => __( 'Failed to create template.', 'kph-widgets-for-elementor' ) ) );
			}

			$container_id = substr( md5( 'elementskey-' . $type . '-' . $post_id . '-1' ), 0, 7 );
			update_post_meta( $post_id, '_elementor_template_type', 'section' === $type ? 'section' : 'loop-item' );
			update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $post_id, '_elementor_version', \Elementor\Plugin::$instance->version );
			update_post_meta(
				$post_id,
				'_elementor_data',
				wp_json_encode(
					array(
						array(
							'id'       => $container_id,
							'elType'   => 'container',
							'settings' => array(),
							'elements' => array(),
							'isInner'  => false,
						),
					)
				)
			);

			$this->cache->flush_all();

			wp_send_json_success(
				array(
					'message'  => __( 'Template created.', 'kph-widgets-for-elementor' ),
					'edit_url' => add_query_arg(
						array(
							'action' => 'elementor',
							'post'   => $post_id,
						),
						admin_url( 'post.php' )
					),
				)
			);
		}

		$post_id = wp_insert_post(
			array(
				'post_title'  => $name,
				'post_type'   => 'elementskey_builder',
				'post_status' => 'search' === $type || $woo_template ? 'draft' : 'publish',
			)
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Failed to create template.', 'kph-widgets-for-elementor' ) ) );
		}

		update_post_meta( $post_id, '_elementskey_hf_template_type', $type );

		if ( 'search' === $type ) {
			$this->create_starter_layout( $post_id, array(
				'elementskey_archive_title' => array( 'archive_title_fallback' => esc_html__( 'Search Results', 'kph-widgets-for-elementor' ) ),
				'elementskey_search'        => array( 'search_live_results' => 'yes' ),
				'elementskey_archive_posts' => array( 'enable_pagination' => 'yes' ),
			) );
			$condition = $condition ?: 'search';
		}

		if ( $woo_template ) {
			$widgets = 'woo_single' === $type ? array(
				'elementskey_post_title'          => array(),
				'elementskey_product_images'      => array(),
				'elementskey_product_price'       => array(),
				'elementskey_post_excerpt'        => array( 'show_read_more' => '' ),
				'elementskey_product_add_to_cart' => array(),
			) : array(
				'elementskey_archive_title'    => array( 'archive_title_fallback' => esc_html__( 'Shop', 'kph-widgets-for-elementor' ) ),
				'elementskey_archive_products' => array(),
			);
			$this->create_starter_layout( $post_id, $widgets );
			if ( 'entire_site' === $condition && $woo ) {
				$condition = '';
			}
		}

		if ( 'popup' === $type ) {
			update_post_meta( $post_id, '_elementor_template_type', 'elementskey-hf-document' );
			if ( 'entire_site' === $condition && ( $include_pgs || $woo ) ) {
				$condition = '';
			}
		}

		$conditions = array();

		if ( ! empty( $condition ) ) {
			$conditions[] = array(
				'type'      => 'include',
				'condition' => $condition,
			);
		}

		if ( ! empty( $woo ) ) {
			$conditions[] = array(
				'type'      => 'include',
				'condition' => $woo,
			);
		}

		foreach ( $include_pgs as $page_id ) {
			$conditions[] = array(
				'type'      => 'include',
				'condition' => 'singular:post_id:' . $page_id,
			);
		}

		foreach ( $exclude_pgs as $page_id ) {
			$conditions[] = array(
				'type'      => 'exclude',
				'condition' => 'singular:post_id:' . $page_id,
			);
		}

		update_post_meta( $post_id, '_elementskey_hf_conditions', $conditions );

		if ( $disable_theme ) {
			update_post_meta( $post_id, '_elementskey_hf_disable_theme', 'yes' );
		}

		$this->cache->flush_all();

		$edit_url = add_query_arg(
			array(
				'action' => 'elementor',
				'post'   => $post_id,
			),
			admin_url( 'post.php' )
		);

		wp_send_json_success( array( 'edit_url' => $edit_url ) );
	}

	private function create_starter_layout( $post_id, array $widgets ) {
		$elements = array();
		foreach ( $widgets as $type => $settings ) {
			$elements[] = array(
				'id'         => substr( md5( $post_id . $type ), 0, 7 ),
				'elType'     => 'widget',
				'widgetType' => $type,
				'settings'   => $settings,
				'elements'   => array(),
			);
		}
		$layout = array(
			array(
				'id'       => substr( md5( $post_id . 'starter-layout' ), 0, 7 ),
				'elType'   => 'container',
				'settings' => array(),
				'elements' => $elements,
			),
		);

		update_post_meta( $post_id, '_elementor_template_type', 'elementskey-hf-document' );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_version', \Elementor\Plugin::$instance->version );
		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $layout ) ) );
	}

	public function ajax_get_template_conditions() {
		check_ajax_referer( 'elementskey_hf_conditions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;

		if ( ! $post_id || ! $this->is_valid_template_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'kph-widgets-for-elementor' ) ) );
		}

		$conditions    = get_post_meta( $post_id, '_elementskey_hf_conditions', true );
		$disable_theme = get_post_meta( $post_id, '_elementskey_hf_disable_theme', true );
		$type          = get_post_meta( $post_id, '_elementskey_hf_template_type', true );
		$device_vis    = get_post_meta( $post_id, '_elementskey_hf_device_visibility', true );

		if ( ! is_array( $conditions ) ) {
			$conditions = array();
		}

		if ( ! is_array( $device_vis ) ) {
			$device_vis = array(
				'desktop' => 'yes',
				'tablet'  => 'yes',
				'mobile'  => 'yes',
			);
		}

		wp_send_json_success(
			array(
				'conditions'        => $conditions,
				'disable_theme'     => $disable_theme,
				'type'              => $type,
				'device_visibility' => $device_vis,
			)
		);
	}

	public function ajax_update_conditions() {
		check_ajax_referer( 'elementskey_hf_conditions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$post_id    = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
		$conditions = isset( $_POST['conditions'] ) ? map_deep( (array) wp_unslash( $_POST['conditions'] ), 'sanitize_text_field' ) : array();

		if ( ! $post_id || ! $this->is_valid_template_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'kph-widgets-for-elementor' ) ) );
		}

		$sanitized = array();

		foreach ( $conditions as $cond ) {
			$type      = isset( $cond['type'] ) ? sanitize_key( $cond['type'] ) : 'include';
			$condition = isset( $cond['condition'] ) ? sanitize_text_field( $cond['condition'] ) : '';

			if ( ! empty( $condition ) ) {
				$sanitized[] = array(
					'type'      => $type,
					'condition' => $condition,
				);
			}
		}

		update_post_meta( $post_id, '_elementskey_hf_conditions', $sanitized );
		$disable_theme = isset( $_POST['disable_theme'] ) ? sanitize_key( $_POST['disable_theme'] ) : '';
		update_post_meta( $post_id, '_elementskey_hf_disable_theme', 'yes' === $disable_theme ? 'yes' : '' );

		$device_vis = array(
			'desktop' => isset( $_POST['device_desktop'] ) ? sanitize_key( $_POST['device_desktop'] ) : '',
			'tablet'  => isset( $_POST['device_tablet'] ) ? sanitize_key( $_POST['device_tablet'] ) : '',
			'mobile'  => isset( $_POST['device_mobile'] ) ? sanitize_key( $_POST['device_mobile'] ) : '',
		);
		$device_vis = array_map(
			static function ( $value ) {
				return 'yes' === $value ? 'yes' : '';
			},
			$device_vis
		);
		update_post_meta( $post_id, '_elementskey_hf_device_visibility', $device_vis );

		$this->cache->flush_all();

		wp_send_json_success( array( 'message' => __( 'Conditions saved.', 'kph-widgets-for-elementor' ) ) );
	}

	private function update_schedule_meta( $post_id, $key, $value ) {
		if ( empty( $value ) ) {
			delete_post_meta( $post_id, $key );
			return;
		}

		$timestamp = strtotime( sanitize_text_field( $value ) );

		if ( false !== $timestamp ) {
			update_post_meta( $post_id, $key, $timestamp );
		}
	}

	public function ajax_duplicate_template() {
		check_ajax_referer( 'elementskey_hf_duplicate', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'kph-widgets-for-elementor' ) ) );
		}

		$post = get_post( $post_id );

		if ( ! $post || ! in_array( $post->post_type, array( 'elementskey_builder', 'elementor_library' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Template not found.', 'kph-widgets-for-elementor' ) ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_title'  => $post->post_title . __( ' (Copy)', 'kph-widgets-for-elementor' ),
				'post_type'   => $post->post_type,
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $new_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to duplicate template.', 'kph-widgets-for-elementor' ) ) );
		}

		// Copy all post meta
		$meta = get_post_meta( $post_id );
		if ( is_array( $meta ) ) {
			foreach ( $meta as $key => $values ) {
				if ( '' !== $values[0] ) {
					update_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $values[0] ) ) );
				}
			}
		}

		$this->cache->flush_all();

		wp_send_json_success(
			array(
				'edit_url' => add_query_arg(
					array(
						'action' => 'elementor',
						'post'   => $new_id,
					),
					admin_url( 'post.php' )
				),
			)
		);
	}

	private function is_valid_template_post( $post_id ) {
		$post = get_post( $post_id );

		return $post && in_array( $post->post_type, array( 'elementskey_builder', 'elementor_library' ), true );
	}

	private function get_template_meta_whitelist() {
		return array(
			'_elementskey_hf_template_type',
			'_elementskey_hf_conditions',
			'_elementskey_hf_priority',
			'_elementskey_hf_sticky',
			'_elementskey_hf_scroll_animation',
			'_elementskey_hf_disable_theme',
			'_elementskey_hf_device_visibility',
			'_elementskey_hf_transparent',
			'_elementskey_hf_sticky_shrink',
			'_elementskey_hf_sticky_hide_scroll',
			'_elementskey_hf_logo_switcher',
			'_elementskey_hf_sticky_offset',
			'_elementskey_hf_dismissible',
			'_elementskey_hf_cookie_days',
			'_elementskey_hf_schedule_enabled',
			'_elementskey_hf_schedule_start',
			'_elementskey_hf_schedule_end',
		);
	}

	public function ajax_bulk_action() {
		check_ajax_referer( 'elementskey_hf_bulk', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$action   = isset( $_POST['doaction'] ) ? sanitize_key( $_POST['doaction'] ) : '';
		$post_ids = array();

		if ( isset( $_POST['post_ids'] ) && is_array( $_POST['post_ids'] ) ) {
			$post_ids = array_map( 'intval', wp_unslash( $_POST['post_ids'] ) );
		}

		if ( empty( $post_ids ) || ! in_array( $action, array( 'trash', 'activate', 'deactivate', 'restore', 'delete' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'kph-widgets-for-elementor' ) ) );
		}

		foreach ( $post_ids as $id ) {
			if ( ! $this->is_valid_template_post( $id ) ) {
				continue;
			}

			if ( 'trash' === $action ) {
				wp_trash_post( $id );
			} elseif ( 'activate' === $action ) {
				wp_publish_post( $id );
			} elseif ( 'deactivate' === $action ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'draft',
					)
				);
			} elseif ( 'restore' === $action ) {
				wp_untrash_post( $id );
			} elseif ( 'delete' === $action ) {
				wp_delete_post( $id, true );
			}
		}

		$this->cache->flush_all();

		// translators: %s: Number of templates.
		wp_send_json_success( array( 'message' => sprintf( _n( '%s template updated.', '%s templates updated.', count( $post_ids ), 'kph-widgets-for-elementor' ), number_format_i18n( count( $post_ids ) ) ) ) );
	}

	public function handle_restore() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		if ( ! $id || ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		check_admin_referer( 'elementskey_hf_restore_' . $id );

		if ( ! $this->is_valid_template_post( $id ) ) {
			wp_die( -1 );
		}

		wp_untrash_post( $id );
		$this->cache->flush_all();

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=elementskey-builder' ) );
		exit;
	}

	public function ajax_get_posts() {
		check_ajax_referer( 'elementskey_hf_conditions', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$post_type = isset( $_POST['post_type'] ) ? sanitize_key( $_POST['post_type'] ) : '';
		$search    = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

		if ( ! post_type_exists( $post_type ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post type.', 'kph-widgets-for-elementor' ) ) );
		}

		$args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => 100,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'fields'                 => 'ids',
			'update_post_term_cache' => false,
			'update_post_meta_cache' => false,
		);

		if ( $search ) {
			$args['s'] = $search;
		}

		$items = array();

		foreach ( get_posts( $args ) as $id ) {
			$items[] = array(
				'id'    => (int) $id,
				'title' => get_the_title( $id ),
			);
		}

		wp_send_json_success( array( 'items' => $items ) );
	}

	public function ajax_export_template() {
		check_ajax_referer( 'elementskey_hf_export', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'kph-widgets-for-elementor' ) ) );
		}

		$post = get_post( $post_id );

		if ( ! $post || ! in_array( $post->post_type, array( 'elementskey_builder', 'elementor_library' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Template not found.', 'kph-widgets-for-elementor' ) ) );
		}

		$is_loop   = 'elementor_library' === $post->post_type;
		$meta_keys = $is_loop ? array() : $this->get_template_meta_whitelist();

		$meta = array();

		foreach ( $meta_keys as $key ) {
			$meta[ $key ] = get_post_meta( $post_id, $key, true );
		}

		$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
		$template_type  = get_post_meta( $post_id, '_elementor_template_type', true );

		$export = array(
			'version'                 => ELEMENTSKEY_VERSION,
			'title'                   => $post->post_title,
			'type'                    => $post->post_type,
			'meta'                    => $meta,
			'elementor_data'          => $elementor_data,
			'elementor_page_settings' => get_post_meta( $post_id, '_elementor_page_settings', true ),
			'elementor_template_type' => $template_type ?: ( $is_loop ? 'loop-item' : 'elementskey-hf-document' ),
		);

		wp_send_json_success( array( 'export' => $export ) );
	}

	public function ajax_import_template() {
		check_ajax_referer( 'elementskey_hf_import', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		if ( ! isset( $_FILES['import_file'], $_FILES['import_file']['error'] ) || UPLOAD_ERR_OK !== $_FILES['import_file']['error'] ) {
			wp_send_json_error( array( 'message' => __( 'File upload failed.', 'kph-widgets-for-elementor' ) ) );
		}

		$file_name = isset( $_FILES['import_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import_file']['name'] ) ) : '';

		if ( 'json' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Only .json template files can be imported.', 'kph-widgets-for-elementor' ) ) );
		}

		$file_size = isset( $_FILES['import_file']['size'] ) ? absint( $_FILES['import_file']['size'] ) : 0;

		if ( $file_size > 2 * MB_IN_BYTES ) {
			wp_send_json_error( array( 'message' => __( 'The import file is too large. Maximum size is 2 MB.', 'kph-widgets-for-elementor' ) ) );
		}

		$tmp_name = isset( $_FILES['import_file']['tmp_name'] ) ? sanitize_text_field( $_FILES['import_file']['tmp_name'] ) : '';

		if ( ! $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_send_json_error( array( 'message' => __( 'File upload failed.', 'kph-widgets-for-elementor' ) ) );
		}

		$content = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Server-managed temp path, not user input.
		$data    = json_decode( $content, true );

		if ( ! $data || empty( $data['title'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid or corrupt import file.', 'kph-widgets-for-elementor' ) ) );
		}

		// Determine post type from export data
		$post_type = isset( $data['type'] ) && 'elementor_library' === $data['type']
			? 'elementor_library'
			: 'elementskey_builder';

		$post_id = wp_insert_post(
			array(
				'post_title'  => sanitize_text_field( $data['title'] ),
				'post_type'   => $post_type,
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to create template.', 'kph-widgets-for-elementor' ) ) );
		}

		if ( ! empty( $data['meta'] ) && is_array( $data['meta'] ) ) {
			$allowed_meta_keys = $this->get_template_meta_whitelist();

			foreach ( $data['meta'] as $key => $value ) {
				if ( in_array( $key, $allowed_meta_keys, true ) && '' !== $value ) {
					update_post_meta( $post_id, $key, $value );
				}
			}
		}

		if ( isset( $data['elementor_data'] ) ) {
			$elementor_data = $data['elementor_data'];
			if ( is_array( $elementor_data ) || is_object( $elementor_data ) ) {
				$elementor_data = wp_json_encode( $elementor_data );
			}
			update_post_meta( $post_id, '_elementor_data', wp_slash( $elementor_data ) );
		}

		if ( isset( $data['elementor_page_settings'] ) && is_array( $data['elementor_page_settings'] ) ) {
			update_post_meta( $post_id, '_elementor_page_settings', wp_slash( $data['elementor_page_settings'] ) );
		}

		if ( isset( $data['elementor_template_type'] ) && is_scalar( $data['elementor_template_type'] ) ) {
			update_post_meta( $post_id, '_elementor_template_type', sanitize_text_field( (string) $data['elementor_template_type'] ) );
		}

		add_post_type_support( 'elementskey_builder', 'elementor' );

		$this->cache->flush_all();

		wp_send_json_success(
			array(
				'edit_url' => add_query_arg(
					array(
						'action' => 'elementor',
						'post'   => $post_id,
					),
					admin_url( 'post.php' )
				),
			)
		);
	}

	public function ajax_reorder_templates() {
		check_ajax_referer( 'elementskey_hf_reorder', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( -1 );
		}

		$order = isset( $_POST['order'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['order'] ) ) : array();

		if ( empty( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'No order data.', 'kph-widgets-for-elementor' ) ) );
		}

		foreach ( $order as $index => $post_id ) {
			$post_id = intval( $post_id );

			if ( ! $this->is_valid_template_post( $post_id ) ) {
				continue;
			}

			wp_update_post(
				array(
					'ID'         => $post_id,
					'menu_order' => intval( $index ),
				)
			);
		}

		$this->cache->flush_all();

		wp_send_json_success( array( 'message' => __( 'Order saved.', 'kph-widgets-for-elementor' ) ) );
	}

	private function get_templates( $type = '', $statuses = null ) {
		$statuses = $statuses ?: array( 'publish', 'draft' );

		// Loop templates use elementor_library post type (like Elementor Pro)
		if ( in_array( $type, array( 'loop', 'section' ), true ) ) {
			$args = array(
				'post_type'      => 'elementor_library',
				'post_status'    => $statuses,
				'posts_per_page' => -1,
				'orderby'        => 'title date',
				'order'          => 'ASC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to list only Elementor loop templates.
					array(
						'key'     => '_elementor_template_type',
						'value'   => 'section' === $type ? array( 'section' ) : array( 'loop-item', 'loop' ),
						'compare' => 'IN',
					),
				),
			);
			return get_posts( $args );
		}

		// "All" view merges both post types so section/loop templates appear
		$hf_args = array(
			'post_type'      => 'elementskey_builder',
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
		);
		if ( $type ) {
			$hf_args['meta_key']   = '_elementskey_hf_template_type'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Template type lookup is the primary filter.
			$hf_args['meta_value'] = $type; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Template type lookup is the primary filter.
			return get_posts( $hf_args );
		}

		$hf_posts = get_posts( $hf_args );

		$library_args  = array(
			'post_type'      => 'elementor_library',
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'orderby'        => 'title date',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to list only Elementor loop templates.
				array(
					'key'     => '_elementor_template_type',
					'value'   => array( 'section', 'loop-item', 'loop' ),
					'compare' => 'IN',
				),
			),
		);
		$library_posts = get_posts( $library_args );

		return array_merge( $hf_posts, $library_posts );
	}

	private function render_type_badge( $type ) {
		if ( 'header' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-header">&#8593; <?php esc_html_e( 'Header', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'footer' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-footer">&#8595; <?php esc_html_e( 'Footer', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'announcement' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-announcement">&#9888; <?php esc_html_e( 'Announcement', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'bottom_bar' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-bottom-bar">&#9660; <?php esc_html_e( 'Bottom Bar', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'popup' === $type ) :
			?>
			<span class="elementskey-hf-badge"><?php echo esc_html__( 'Popup', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'single' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-single">&#128196; <?php esc_html_e( 'Single Post', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'archive' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-archive">&#128230; <?php esc_html_e( 'Archive', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'search' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-archive"><?php echo esc_html__( 'Search Results', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'woo_single' === $type || 'woo_archive' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-archive">
				<?php echo 'woo_single' === $type ? esc_html__( 'Single Product', 'kph-widgets-for-elementor' ) : esc_html__( 'Shop Archive', 'kph-widgets-for-elementor' ); ?>
			</span>
			<?php
		elseif ( '404' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-404">&#9888; <?php esc_html_e( '404 Page', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'loop' === $type || 'loop-item' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-loop">&#128260; <?php esc_html_e( 'Loop', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		elseif ( 'section' === $type ) :
			?>
			<span class="elementskey-hf-badge elementskey-hf-badge-section">&#9638; <?php esc_html_e( 'Section', 'kph-widgets-for-elementor' ); ?></span>
			<?php
		else :
			?>
			<em><?php esc_html_e( 'None', 'kph-widgets-for-elementor' ); ?></em>
			<?php
		endif;
	}

	private function get_conditions_label( $conditions ) {
		if ( empty( $conditions ) || ! is_array( $conditions ) ) {
			return __( 'All Website', 'kph-widgets-for-elementor' );
		}

		$labels = array();

		foreach ( $conditions as $cond ) {
			$condition_id = $cond['condition'] ?? '';
			$all          = $this->condition_manager->get_conditions();
			$label        = isset( $all[ $condition_id ]['label'] ) ? $all[ $condition_id ]['label'] : $condition_id;
			$prefix       = ( 'exclude' === $cond['type'] ) ? '!' : '';
			$labels[]     = $prefix . $label;
		}

		return implode( ', ', $labels );
	}

	public function add_row_actions( $actions, $post ) {
		if ( 'elementskey_builder' !== $post->post_type ) {
			return $actions;
		}

		$new_actions      = array();
		$post_type_object = get_post_type_object( 'elementskey_builder' );

		if ( current_user_can( 'edit_post', $post->ID ) ) {
			$new_actions['edit_with_elementor'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( add_query_arg( array( 'action' => 'elementor' ), admin_url( 'post.php?post=' . $post->ID ) ) ),
				esc_html__( 'Edit with Elementor', 'kph-widgets-for-elementor' )
			);
		}

		if ( current_user_can( 'delete_post', $post->ID ) ) {
			$new_actions['trash'] = sprintf(
				'<a href="%s" class="submitdelete">%s</a>',
				get_delete_post_link( $post->ID ),
				esc_html__( 'Trash', 'kph-widgets-for-elementor' )
			);
		}

		return $new_actions;
	}

	public function add_bulk_actions( $actions ) {
		unset( $actions['edit'] );
		$actions['trash']      = __( 'Move to Trash', 'kph-widgets-for-elementor' );
		$actions['activate']   = __( 'Activate', 'kph-widgets-for-elementor' );
		$actions['deactivate'] = __( 'Deactivate', 'kph-widgets-for-elementor' );
		return $actions;
	}
}

