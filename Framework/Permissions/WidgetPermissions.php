<?php

namespace ElementsKey\Framework\Permissions;

defined( 'ABSPATH' ) || exit;

final class WidgetPermissions {

	const OPTION = 'elementskey_widget_role_policy';
	const ADMIN_ACTION = 'elementskey_save_role_policy';

	private static $name_map = array(
		'carousel'      => 'elementskey_swiper_carousel',
		'lottie_widget' => 'elementskey_lottie',
		'menu_widget'   => 'elementskey_menu',
	);

	public static function register() {
		add_filter( 'elementor/document/config', array( __CLASS__, 'filter_editor_config' ), 20, 2 );
		add_filter( 'elementor/document/save/data', array( __CLASS__, 'filter_save_data' ), 20, 2 );
		add_filter( 'elementor/template_library/sources/local/import/elements', array( __CLASS__, 'filter_import_elements' ), 20 );
		add_action( 'admin_post_' . self::ADMIN_ACTION, array( __CLASS__, 'handle_admin_save' ) );
	}

	public static function get_definitions() {
		return function_exists( 'elementskey_get_widget_definitions' ) ? elementskey_get_widget_definitions() : array();
	}

	public static function get_policy() {
		$policy = get_option( self::OPTION, array() );

		if ( ! is_array( $policy ) ) {
			return array();
		}

		$clean = array();

		foreach ( $policy as $role => $allowed ) {
			if ( ! is_string( $role ) || ! is_array( $allowed ) ) {
				continue;
			}

			$role_key = sanitize_key( $role );

			if ( '' === $role_key ) {
				continue;
			}

			$widgets = array();

			foreach ( $allowed as $slug ) {
				if ( is_string( $slug ) && '' !== $slug ) {
					$widgets[] = sanitize_key( $slug );
				}
			}

			$clean[ $role_key ] = array_values( array_unique( $widgets ) );
		}

		return $clean;
	}

	public static function get_editable_roles() {
		$roles = wp_roles()->roles;

		unset( $roles['administrator'] );

		return $roles;
	}

	public static function is_role_restricted( $role ) {
		$policy = self::get_policy();

		return array_key_exists( sanitize_key( $role ), $policy );
	}

	public static function get_role_allowed( $role ) {
		$definitions = self::get_definitions();
		$all         = array_keys( $definitions );
		$policy      = self::get_policy();
		$role_key    = sanitize_key( $role );

		if ( ! array_key_exists( $role_key, $policy ) ) {
			return $all;
		}

		return array_values( array_intersect( $all, $policy[ $role_key ] ) );
	}

	public static function get_role_blocked_count( $role ) {
		if ( ! self::is_role_restricted( $role ) ) {
			return 0;
		}

		return max( 0, count( self::get_definitions() ) - count( self::get_role_allowed( $role ) ) );
	}

	public static function get_blocked_widgets( $user = null ) {
		$user = $user instanceof \WP_User ? $user : wp_get_current_user();

		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return array();
		}

		if ( user_can( $user, 'manage_options' ) || is_super_admin( $user->ID ) ) {
			return array();
		}

		$roles  = (array) $user->roles;
		$policy = self::get_policy();

		if ( empty( $roles ) || empty( $policy ) ) {
			return array();
		}

		foreach ( $roles as $role ) {
			if ( ! array_key_exists( $role, $policy ) ) {
				return array();
			}
		}

		$allowed = array();

		foreach ( $roles as $role ) {
			$allowed = array_merge( $allowed, $policy[ $role ] );
		}

		$all = array_keys( self::get_definitions() );

		return array_values( array_diff( $all, array_unique( $allowed ) ) );
	}

	public static function get_blocked_names( $user = null ) {
		$names = array();

		foreach ( self::get_blocked_widgets( $user ) as $slug ) {
			$names[] = self::widget_name( $slug );
		}

		return array_values( array_unique( $names ) );
	}

	public static function contains_blocked_widgets( array $elements, $user = null ) {
		$blocked = self::get_blocked_names( $user );

		if ( empty( $blocked ) ) {
			return false;
		}

		return self::walk_for_blocked( $elements, array_fill_keys( $blocked, true ) );
	}

	public static function filter_import_elements( $content ) {
		if ( is_array( $content ) && self::contains_blocked_widgets( $content ) ) {
			throw new \Exception( esc_html__( 'Your role cannot import this template because it contains widgets that are restricted for your role.', 'kph-widgets-for-elementor' ) );
		}

		return $content;
	}

	public static function filter_editor_config( $config, $post_id ) {
		if ( ! is_array( $config ) ) {
			$config = array();
		}

		$blocked = self::get_blocked_names();

		if ( empty( $blocked ) ) {
			return $config;
		}

		$registered = self::get_registered_widget_names();

		if ( is_array( $registered ) ) {
			$blocked = array_values( array_intersect( $blocked, $registered ) );
		}

		if ( empty( $blocked ) ) {
			return $config;
		}

		if ( ! isset( $config['widgets'] ) || ! is_array( $config['widgets'] ) ) {
			$config['widgets'] = array();
		}

		foreach ( $blocked as $name ) {
			if ( ! isset( $config['widgets'][ $name ] ) || ! is_array( $config['widgets'][ $name ] ) ) {
				$config['widgets'][ $name ] = array();
			}

			$config['widgets'][ $name ]['show_in_panel']  = false;
			$config['widgets'][ $name ]['hide_on_search'] = true;
		}

		return $config;
	}

	public static function filter_save_data( $data, $document ) {
		if ( ! is_array( $data ) || empty( $data['elements'] ) || ! is_array( $data['elements'] ) ) {
			return $data;
		}

		$blocked = self::get_blocked_names();

		if ( empty( $blocked ) ) {
			return $data;
		}

		$persisted = $document instanceof \Elementor\Core\Base\Document ? $document->get_elements_data() : array();
		$existing  = array();
		$found     = array();

		self::collect_existing( is_array( $persisted ) ? $persisted : array(), $existing );
		self::find_new_blocked( $data['elements'], array_fill_keys( $blocked, true ), $existing, $found );

		if ( ! empty( $found ) ) {
			$definitions = self::get_definitions();
			$labels      = array();

			foreach ( array_keys( $found ) as $name ) {
				$slug     = self::slug_from_name( $name );
				$labels[] = isset( $definitions[ $slug ]['label'] ) ? $definitions[ $slug ]['label'] : $name;
			}

			throw new \Exception(
				sprintf(
					/* translators: %s: comma-separated widget names. */
					esc_html__( 'Your role cannot insert the following widgets: %s. Remove them and save again.', 'kph-widgets-for-elementor' ),
					esc_html( implode( ', ', $labels ) )
				)
			);
		}

		return $data;
	}

	public static function handle_admin_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage widget permissions.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'elementskey_role_policy_save' );

		$role  = isset( $_POST['elementskey_role'] ) ? sanitize_key( wp_unslash( $_POST['elementskey_role'] ) ) : '';
		$roles = self::get_editable_roles();

		if ( '' === $role || ! isset( $roles[ $role ] ) ) {
			wp_die( esc_html__( 'Select a valid role.', 'kph-widgets-for-elementor' ), '', array( 'response' => 400 ) );
		}

		$action = isset( $_POST['elementskey_role_action'] ) ? sanitize_key( wp_unslash( $_POST['elementskey_role_action'] ) ) : 'save';
		$policy = self::get_policy();

		if ( 'reset' === $action ) {
			unset( $policy[ $role ] );
		} else {
			$definitions = self::get_definitions();
			$submitted   = array();

			if ( isset( $_POST['elementskey_role_widgets'] ) && is_array( $_POST['elementskey_role_widgets'] ) ) {
				foreach ( map_deep( wp_unslash( $_POST['elementskey_role_widgets'] ), 'sanitize_key' ) as $slug ) {
					if ( is_string( $slug ) ) {
						$submitted[] = sanitize_key( $slug );
					}
				}
			}

			$allowed = array_values( array_intersect( array_keys( $definitions ), $submitted ) );

			if ( count( $allowed ) >= count( $definitions ) ) {
				unset( $policy[ $role ] );
			} else {
				$policy[ $role ] = $allowed;
			}
		}

		update_option( self::OPTION, $policy, false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                     => 'elementskey-settings',
					'elementskey_role'         => $role,
					'elementskey-role-updated' => 'reset' === $action ? 'reset' : 'save',
				),
				admin_url( 'admin.php' )
			) . '#elementskey-role-policy'
		);
		exit;
	}

	public static function render_admin_panel() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$roles = self::get_editable_roles();

		if ( empty( $roles ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only role selection.
		$requested = isset( $_GET['elementskey_role'] ) ? sanitize_key( wp_unslash( $_GET['elementskey_role'] ) ) : '';
		$selected  = isset( $roles[ $requested ] ) ? $requested : ( isset( $roles['editor'] ) ? 'editor' : array_key_first( $roles ) );
		$definitions = self::get_definitions();
		$descriptions = function_exists( 'elementskey_get_widget_descriptions' ) ? elementskey_get_widget_descriptions() : array();
		$allowed    = self::get_role_allowed( $selected );
		$restricted = self::is_role_restricted( $selected );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect marker.
		$updated = isset( $_GET['elementskey-role-updated'] ) ? sanitize_key( wp_unslash( $_GET['elementskey-role-updated'] ) ) : '';
		?>
		<div class="elementskey-admin-panel elementskey-admin-panel-roles" id="elementskey-role-policy">
			<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Role Permissions', 'kph-widgets-for-elementor' ); ?></h2>

			<?php if ( 'save' === $updated ) : ?>
				<div class="notice notice-success elementskey-admin-notice"><p><?php esc_html_e( 'Role permissions saved.', 'kph-widgets-for-elementor' ); ?></p></div>
			<?php elseif ( 'reset' === $updated ) : ?>
				<div class="notice notice-success elementskey-admin-notice"><p><?php esc_html_e( 'Restrictions removed for this role.', 'kph-widgets-for-elementor' ); ?></p></div>
			<?php endif; ?>

			<p class="elementskey-admin-role-intro"><?php esc_html_e( 'Choose the widgets each role can insert in the Elementor editor. Administrators always keep full access. A user with more than one role keeps a widget when any of their roles allows it. Widgets that are already placed stay visible on published pages.', 'kph-widgets-for-elementor' ); ?></p>

			<div class="elementskey-role-tabs">
				<?php foreach ( $roles as $role_key => $role_data ) : ?>
					<?php
					$blocked_count = self::get_role_blocked_count( $role_key );
					$role_url      = add_query_arg(
						array(
							'page'           => 'elementskey-settings',
							'elementskey_role' => $role_key,
						),
						admin_url( 'admin.php' )
					) . '#elementskey-role-policy';
					?>
					<a class="elementskey-role-tab<?php echo $role_key === $selected ? ' is-active' : ''; ?>" href="<?php echo esc_url( $role_url ); ?>">
						<?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?>
						<span>
							<?php
							if ( $blocked_count > 0 ) {
								/* translators: %d: number of blocked widgets. */
								echo esc_html( sprintf( _n( '%d blocked', '%d blocked', $blocked_count, 'kph-widgets-for-elementor' ), $blocked_count ) );
							} else {
								esc_html_e( 'Unrestricted', 'kph-widgets-for-elementor' );
							}
							?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="elementskey-role-policy-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ADMIN_ACTION ); ?>">
				<input type="hidden" name="elementskey_role" value="<?php echo esc_attr( $selected ); ?>">
				<?php wp_nonce_field( 'elementskey_role_policy_save' ); ?>

				<div class="elementskey-role-policy-toolbar">
					<div>
						<strong><?php echo esc_html( translate_user_role( $roles[ $selected ]['name'] ) ); ?></strong>
						<span class="elementskey-admin-form-hint">
							<?php
							echo $restricted
								? esc_html__( 'Restrictions are active for this role.', 'kph-widgets-for-elementor' )
								: esc_html__( 'This role can currently insert every enabled widget.', 'kph-widgets-for-elementor' );
							?>
						</span>
					</div>
					<div class="elementskey-role-policy-buttons">
						<button type="button" class="button" data-elementskey-role-select="all"><?php esc_html_e( 'Select all', 'kph-widgets-for-elementor' ); ?></button>
						<button type="button" class="button" data-elementskey-role-select="none"><?php esc_html_e( 'Clear all', 'kph-widgets-for-elementor' ); ?></button>
					</div>
				</div>

				<div class="elementskey-role-policy-grid">
					<?php foreach ( $definitions as $slug => $widget ) : ?>
						<?php $is_allowed = in_array( $slug, $allowed, true ); ?>
						<label class="elementskey-role-policy-item">
							<input type="checkbox" name="elementskey_role_widgets[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $is_allowed ); ?>>
							<span>
								<strong><?php echo esc_html( $widget['label'] ); ?></strong>
								<?php if ( ! empty( $descriptions[ $slug ] ) ) : ?>
									<small><?php echo esc_html( $descriptions[ $slug ] ); ?></small>
								<?php endif; ?>
							</span>
						</label>
					<?php endforeach; ?>
				</div>

				<div class="elementskey-admin-form-actions">
					<button type="submit" name="elementskey_role_action" value="save" class="button button-primary elementskey-admin-save-btn"><?php esc_html_e( 'Save Role Permissions', 'kph-widgets-for-elementor' ); ?></button>
					<button type="submit" name="elementskey_role_action" value="reset" class="button"><?php esc_html_e( 'Remove Restrictions', 'kph-widgets-for-elementor' ); ?></button>
					<span class="elementskey-admin-form-hint"><?php esc_html_e( 'Only administrators can change this policy. Existing saved widgets are never removed by this setting.', 'kph-widgets-for-elementor' ); ?></span>
				</div>
			</form>
		</div>
		<?php
	}

	private static function get_registered_widget_names() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) || ! \Elementor\Plugin::$instance->widgets_manager ) {
			return null;
		}

		$types = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();

		return is_array( $types ) ? array_keys( $types ) : null;
	}

	private static function widget_name( $slug ) {
		$slug = sanitize_key( $slug );

		if ( isset( self::$name_map[ $slug ] ) ) {
			return self::$name_map[ $slug ];
		}

		return 'elementskey_' . $slug;
	}

	private static function slug_from_name( $name ) {
		foreach ( self::$name_map as $slug => $mapped ) {
			if ( $mapped === $name ) {
				return $slug;
			}
		}

		return 0 === strpos( $name, 'elementskey_' ) ? substr( $name, strlen( 'elementskey_' ) ) : $name;
	}

	private static function walk_for_blocked( array $elements, array $blocked ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && is_string( $element['widgetType'] ) && isset( $blocked[ $element['widgetType'] ] ) ) {
				return true;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) && self::walk_for_blocked( $element['elements'], $blocked ) ) {
				return true;
			}
		}

		return false;
	}

	private static function collect_existing( array $elements, array &$existing ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			$id = isset( $element['id'] ) ? (string) $element['id'] : '';

			if ( '' !== $id && isset( $element['widgetType'] ) && is_string( $element['widgetType'] ) ) {
				$existing[ $id ] = $element['widgetType'];
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::collect_existing( $element['elements'], $existing );
			}
		}
	}

	private static function find_new_blocked( array $elements, array $blocked, array $existing, array &$found ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			$widget = isset( $element['widgetType'] ) && is_string( $element['widgetType'] ) ? $element['widgetType'] : '';

			if ( '' !== $widget && isset( $blocked[ $widget ] ) ) {
				$id = isset( $element['id'] ) ? (string) $element['id'] : '';

				if ( '' === $id || ! isset( $existing[ $id ] ) || $existing[ $id ] !== $widget ) {
					$found[ $widget ] = true;
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				self::find_new_blocked( $element['elements'], $blocked, $existing, $found );
			}
		}
	}
}
