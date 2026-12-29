<?php

namespace ElementsKey\Framework\Payments;

defined( 'ABSPATH' ) || exit;

final class Payments {

	const OPTION = 'elementskey_payment_credentials';
	const ADMIN_ACTION = 'elementskey_save_payment_settings';
	const CHECKOUT_ACTION = 'elementskey_payment_checkout';
	const PAYPAL_RETURN_ACTION = 'elementskey_paypal_return';
	const TOKEN_TTL = 43200;
	const PAYPAL_STATE_TTL = 604800;

	public static function register() {
		add_action( 'admin_post_' . self::ADMIN_ACTION, array( __CLASS__, 'handle_admin_save' ) );
		add_action( 'admin_post_nopriv_' . self::CHECKOUT_ACTION, array( __CLASS__, 'handle_checkout' ) );
		add_action( 'admin_post_' . self::CHECKOUT_ACTION, array( __CLASS__, 'handle_checkout' ) );
		add_action( 'admin_post_nopriv_' . self::PAYPAL_RETURN_ACTION, array( __CLASS__, 'handle_paypal_return' ) );
		add_action( 'admin_post_' . self::PAYPAL_RETURN_ACTION, array( __CLASS__, 'handle_paypal_return' ) );
	}

	public static function currency_options( $provider ) {
		$currencies = self::currencies();
		$options    = array();

		if ( isset( $currencies[ $provider ] ) ) {
			foreach ( array_keys( $currencies[ $provider ] ) as $code ) {
				$options[ $code ] = $code;
			}
		}

		return $options;
	}

	public static function is_configured( $provider, $test_mode ) {
		$mode = $test_mode ? 'test' : 'live';

		if ( 'stripe' === $provider ) {
			return self::valid_stripe_key( self::credential( 'stripe_' . $mode . '_secret' ), $mode );
		}

		if ( 'paypal' === $provider ) {
			return self::valid_paypal_value( self::credential( 'paypal_' . $mode . '_client_id' ) )
				&& self::valid_paypal_value( self::credential( 'paypal_' . $mode . '_client_secret' ) );
		}

		return false;
	}

	public static function missing_credentials_message( $provider, $test_mode ) {
		$mode = $test_mode ? 'test' : 'live';

		if ( 'stripe' === $provider ) {
			return 'test' === $mode
				? __( 'Stripe test mode requires a test secret key. Add one in KPH Settings under Payment Settings, or define ELEMENTSKEY_STRIPE_TEST_SECRET.', 'kph-widgets-for-elementor' )
				: __( 'Stripe live mode requires a live secret key. Add one in KPH Settings under Payment Settings, or define ELEMENTSKEY_STRIPE_LIVE_SECRET.', 'kph-widgets-for-elementor' );
		}

		if ( 'paypal' === $provider ) {
			return 'test' === $mode
				? __( 'PayPal test mode requires sandbox API credentials. Add a sandbox client ID and secret in KPH Settings under Payment Settings, or define ELEMENTSKEY_PAYPAL_TEST_CLIENT_ID and ELEMENTSKEY_PAYPAL_TEST_CLIENT_SECRET.', 'kph-widgets-for-elementor' )
				: __( 'PayPal live mode requires live API credentials. Add a live client ID and secret in KPH Settings under Payment Settings, or define ELEMENTSKEY_PAYPAL_LIVE_CLIENT_ID and ELEMENTSKEY_PAYPAL_LIVE_CLIENT_SECRET.', 'kph-widgets-for-elementor' );
		}

		return __( 'Payment credentials are not configured.', 'kph-widgets-for-elementor' );
	}

	public static function can_view_diagnostics() {
		if ( function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			return true;
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return true;
		}

		return false;
	}

	public static function prepare_params( array $raw ) {
		$provider = isset( $raw['provider'] ) && is_string( $raw['provider'] ) ? sanitize_key( $raw['provider'] ) : '';

		if ( ! in_array( $provider, array( 'stripe', 'paypal' ), true ) ) {
			return new \WP_Error( 'elementskey_payment_provider', __( 'Select a valid payment provider.', 'kph-widgets-for-elementor' ) );
		}

		$currencies = self::currencies();

		$currency = isset( $raw['currency'] ) && is_string( $raw['currency'] ) ? strtoupper( sanitize_text_field( $raw['currency'] ) ) : '';

		if ( '' === $currency || ! isset( $currencies[ $provider ][ $currency ] ) ) {
			return new \WP_Error( 'elementskey_payment_currency', __( 'Select a currency supported by this payment provider.', 'kph-widgets-for-elementor' ) );
		}

		$amount = self::normalize_amount( $raw['amount'] ?? '', $currencies[ $provider ][ $currency ] );

		if ( is_wp_error( $amount ) ) {
			return $amount;
		}

		$description = isset( $raw['description'] ) && is_string( $raw['description'] ) ? sanitize_text_field( $raw['description'] ) : '';
		$description = trim( preg_replace( '/\s+/', ' ', $description ) );

		if ( '' === $description ) {
			$description = __( 'Payment', 'kph-widgets-for-elementor' );
		}

		$description = self::cut_text( $description, 127 );

		if ( '' === $description ) {
			return new \WP_Error( 'elementskey_payment_description', __( 'Enter a payment description.', 'kph-widgets-for-elementor' ) );
		}

		$return_url = self::validate_url( $raw['return_url'] ?? '' );

		if ( is_wp_error( $return_url ) ) {
			return new \WP_Error( 'elementskey_payment_return_url', __( 'Enter a valid return URL using HTTP or HTTPS.', 'kph-widgets-for-elementor' ) );
		}

		$cancel_raw = isset( $raw['cancel_url'] ) && is_string( $raw['cancel_url'] ) ? trim( $raw['cancel_url'] ) : '';
		$cancel_url = '' === $cancel_raw ? $return_url : self::validate_url( $cancel_raw );

		if ( is_wp_error( $cancel_url ) ) {
			return new \WP_Error( 'elementskey_payment_cancel_url', __( 'Enter a valid cancel URL using HTTP or HTTPS.', 'kph-widgets-for-elementor' ) );
		}

		$test_mode = ! empty( $raw['test_mode'] );

		return array(
			'provider' => $provider,
			'amount' => $amount['amount'],
			'minor' => $amount['minor'],
			'currency' => $currency,
			'description' => $description,
			'return_url' => $return_url,
			'cancel_url' => $cancel_url,
			'test_mode' => $test_mode,
		);
	}

	public static function create_token( array $params ) {
		$params = self::prepare_params( $params );

		if ( is_wp_error( $params ) ) {
			return '';
		}

		$payload = array(
			'v' => 1,
			'p' => $params['provider'],
			'a' => $params['amount'],
			'c' => $params['currency'],
			'd' => $params['description'],
			'r' => $params['return_url'],
			'x' => $params['cancel_url'],
			't' => $params['test_mode'] ? 1 : 0,
			'e' => time() + self::TOKEN_TTL,
			'n' => self::random_ref(),
		);

		$json = wp_json_encode( $payload );

		if ( false === $json ) {
			return '';
		}

		$body = self::base64url_encode( $json );

		return $body . '.' . hash_hmac( 'sha256', $body, self::signing_key() );
	}

	public static function verify_token( $token ) {
		if ( ! is_string( $token ) || '' === $token || strlen( $token ) > 4096 ) {
			return new \WP_Error( 'elementskey_payment_token', __( 'This payment form is invalid. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
		}

		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return new \WP_Error( 'elementskey_payment_token', __( 'This payment form is invalid. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
		}

		$expected = hash_hmac( 'sha256', $parts[0], self::signing_key() );

		if ( ! hash_equals( $expected, $parts[1] ) ) {
			return new \WP_Error( 'elementskey_payment_token', __( 'This payment form is invalid. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
		}

		$json = self::base64url_decode( $parts[0] );

		if ( false === $json ) {
			return new \WP_Error( 'elementskey_payment_token', __( 'This payment form is invalid. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
		}

		$payload = json_decode( $json, true );

		if ( ! is_array( $payload ) || 1 !== (int) ( $payload['v'] ?? 0 ) || empty( $payload['e'] ) || (int) $payload['e'] < time() ) {
			return new \WP_Error( 'elementskey_payment_expired', __( 'This payment form has expired. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
		}

		return self::prepare_params(
			array(
				'provider' => $payload['p'] ?? '',
				'amount' => $payload['a'] ?? '',
				'currency' => $payload['c'] ?? '',
				'description' => $payload['d'] ?? '',
				'return_url' => $payload['r'] ?? '',
				'cancel_url' => $payload['x'] ?? '',
				'test_mode' => ! empty( $payload['t'] ),
			)
		);
	}

	public static function create_checkout( array $params ) {
		if ( ! self::is_configured( $params['provider'], $params['test_mode'] ) ) {
			return new \WP_Error( 'elementskey_payment_credentials', self::missing_credentials_message( $params['provider'], $params['test_mode'] ) );
		}

		if ( 'stripe' === $params['provider'] ) {
			return self::stripe_create_session( $params );
		}

		if ( 'paypal' === $params['provider'] ) {
			return self::paypal_create_order( $params );
		}

		return new \WP_Error( 'elementskey_payment_provider', __( 'Select a valid payment provider.', 'kph-widgets-for-elementor' ) );
	}

	public static function handle_checkout() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';

		if ( 'POST' !== $method ) {
			self::payment_error_page( new \WP_Error( 'elementskey_payment_method', __( 'This payment form must be submitted from the payment button.', 'kph-widgets-for-elementor' ) ), 405 );
			return;
		}

		$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::CHECKOUT_ACTION ) ) {
			self::payment_error_page( new \WP_Error( 'elementskey_payment_nonce', __( 'This payment form has expired. Reload the page and try again.', 'kph-widgets-for-elementor' ) ), 403 );
			return;
		}

		$provider = isset( $_POST['provider'] ) && is_string( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
		$token    = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$params   = self::verify_token( $token );

		if ( is_wp_error( $params ) ) {
			self::payment_error_page( $params, 400 );
			return;
		}

		if ( $params['provider'] !== $provider ) {
			self::payment_error_page( new \WP_Error( 'elementskey_payment_provider', __( 'This payment form is invalid. Reload the page and try again.', 'kph-widgets-for-elementor' ) ), 400 );
			return;
		}

		$result = self::create_checkout( $params );

		if ( is_wp_error( $result ) ) {
			$status = 'elementskey_payment_credentials' === $result->get_error_code() ? 503 : 502;
			self::payment_error_page( $result, $status );
			return;
		}

		self::redirect( $result['redirect'] );
		exit;
	}

	public static function capture_paypal_order( $ref, $order_id ) {
		$ref      = is_string( $ref ) ? sanitize_key( $ref ) : '';
		$order_id = is_string( $order_id ) ? sanitize_text_field( $order_id ) : '';
		$state    = self::valid_ref( $ref ) ? get_transient( self::paypal_state_key( $ref ) ) : false;

		if ( ! is_array( $state ) || empty( $state['order_id'] ) || ! self::valid_paypal_order_id( $order_id ) ) {
			return array( 'redirect' => self::status_url( home_url( '/' ), 'expired' ), 'success' => false );
		}

		if ( ! hash_equals( (string) $state['order_id'], $order_id ) ) {
			return array( 'redirect' => self::status_url( $state['cancel_url'] ?? home_url( '/' ), 'failed' ), 'success' => false );
		}

		if ( 'completed' === ( $state['status'] ?? '' ) ) {
			return array( 'redirect' => self::status_url( $state['return_url'] ?? home_url( '/' ), 'success' ), 'success' => true );
		}

		$order = self::paypal_get_order( $order_id, ! empty( $state['test_mode'] ) );

		if ( is_wp_error( $order ) || ! self::paypal_order_matches( $order, $state ) ) {
			return array( 'redirect' => self::status_url( $state['cancel_url'] ?? home_url( '/' ), 'failed' ), 'success' => false );
		}

		$status = strtoupper( (string) ( $order['status'] ?? '' ) );

		if ( 'COMPLETED' === $status ) {
			$state['status'] = 'completed';
			set_transient( self::paypal_state_key( $ref ), $state, self::PAYPAL_STATE_TTL );
			return array( 'redirect' => self::status_url( $state['return_url'] ?? home_url( '/' ), 'success' ), 'success' => true );
		}

		if ( 'APPROVED' !== $status ) {
			return array( 'redirect' => self::status_url( $state['cancel_url'] ?? home_url( '/' ), 'failed' ), 'success' => false );
		}

		$capture = self::paypal_capture_order( $order_id, $ref, $state );

		if ( is_wp_error( $capture ) || ! self::paypal_capture_matches( $capture, $state ) ) {
			return array( 'redirect' => self::status_url( $state['cancel_url'] ?? home_url( '/' ), 'failed' ), 'success' => false );
		}

		$state['status'] = 'completed';
		set_transient( self::paypal_state_key( $ref ), $state, self::PAYPAL_STATE_TTL );

		return array( 'redirect' => self::status_url( $state['return_url'] ?? home_url( '/' ), 'success' ), 'success' => true );
	}

	public static function handle_paypal_return() {
		$ref      = isset( $_GET['ref'] ) && is_string( $_GET['ref'] ) ? sanitize_key( wp_unslash( $_GET['ref'] ) ) : '';
		$order_id = isset( $_GET['token'] ) && is_string( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
		$result   = self::capture_paypal_order( $ref, $order_id );

		self::redirect( $result['redirect'] );
		exit;
	}

	public static function handle_admin_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage payment settings.', 'kph-widgets-for-elementor' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ADMIN_ACTION );

		$fields  = self::credential_fields();
		$options = self::stored_credentials();
		$errors  = array();

		foreach ( $fields as $key => $field ) {
			if ( self::constant_defined( $key ) ) {
				continue;
			}

			$remove = ! empty( $_POST[ 'elementskey_payment_remove_' . $key ] );

			if ( $remove ) {
				unset( $options[ $key ] );
				continue;
			}

			$name  = 'elementskey_payment_' . $key;
			$value = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';

			if ( '' === $value ) {
				continue;
			}

			if ( ! self::validate_credential( $key, $value ) ) {
				$errors[] = $key;
				continue;
			}

			$options[ $key ] = $value;
		}

		update_option( self::OPTION, $options, false );

		$args = array(
			'page' => 'elementskey-settings',
			'elementskey-payments' => $errors ? 'invalid' : 'saved',
		);

		if ( $errors ) {
			$args['elementskey-payment-errors'] = implode( ',', $errors );
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) . '#elementskey-payments' );
		exit;
	}

	public static function render_admin_panel() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$fields  = self::credential_fields();
		$options = self::stored_credentials();
		$notice  = isset( $_GET['elementskey-payments'] ) ? sanitize_key( wp_unslash( $_GET['elementskey-payments'] ) ) : '';
		$errors  = isset( $_GET['elementskey-payment-errors'] ) && is_string( $_GET['elementskey-payment-errors'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_GET['elementskey-payment-errors'] ) ) ) : array();
		$labels  = array();

		foreach ( $fields as $key => $field ) {
			$labels[ $key ] = $field['label'];
		}

		$error_labels = array();

		foreach ( $errors as $key ) {
			if ( isset( $labels[ $key ] ) ) {
				$error_labels[] = $labels[ $key ];
			}
		}
		?>
		<div class="elementskey-admin-panel elementskey-admin-panel-payments" id="elementskey-payments">
			<h2 class="elementskey-admin-panel-title"><?php esc_html_e( 'Payment Settings', 'kph-widgets-for-elementor' ); ?></h2>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success elementskey-admin-notice"><p><?php esc_html_e( 'Payment settings saved.', 'kph-widgets-for-elementor' ); ?></p></div>
			<?php elseif ( 'invalid' === $notice ) : ?>
				<div class="notice notice-error elementskey-admin-notice"><p><?php echo esc_html( sprintf( /* translators: %s: list of setting names. */ __( 'These values were not saved because they are not valid: %s.', 'kph-widgets-for-elementor' ), implode( ', ', $error_labels ) ) ); ?></p></div>
			<?php endif; ?>

			<p class="elementskey-admin-role-intro"><?php esc_html_e( 'Credentials are stored on the server only and are never included in widget settings, frontend HTML, JavaScript, checkout URLs, redirects or logs. This form posts them only to wp-admin. Serve wp-admin over HTTPS and prefer wp-config.php constants on production. Use test mode while testing; the widget Test Mode control must match the credential set.', 'kph-widgets-for-elementor' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="elementskey-payment-settings-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ADMIN_ACTION ); ?>">
				<?php wp_nonce_field( self::ADMIN_ACTION ); ?>

				<?php foreach ( array( 'stripe' => 'Stripe', 'paypal' => 'PayPal' ) as $provider => $label ) : ?>
					<h3><?php echo esc_html( $label ); ?></h3>
					<table class="form-table" role="presentation">
						<tbody>
						<?php foreach ( $fields as $key => $field ) : ?>
							<?php if ( $field['provider'] !== $provider ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<?php
							$is_constant = self::constant_defined( $key );
							$is_saved    = isset( $options[ $key ] ) && '' !== $options[ $key ];
							$input_id    = 'elementskey-payment-' . str_replace( '_', '-', $key );
							?>
							<tr>
								<th scope="row"><label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
								<td>
									<?php if ( $is_constant ) : ?>
										<p><strong><?php esc_html_e( 'Configured in wp-config.php.', 'kph-widgets-for-elementor' ); ?></strong></p>
										<p class="description"><?php echo esc_html( $field['constant'] ); ?></p>
									<?php else : ?>
										<p>
											<?php
											echo $is_saved
												? esc_html__( 'Configured.', 'kph-widgets-for-elementor' )
												: esc_html__( 'Not configured.', 'kph-widgets-for-elementor' );
											?>
										</p>
										<input
											class="regular-text"
											type="<?php echo esc_attr( $field['type'] ); ?>"
											id="<?php echo esc_attr( $input_id ); ?>"
											name="elementskey_payment_<?php echo esc_attr( $key ); ?>"
											value=""
											autocomplete="new-password"
											spellcheck="false"
										>
										<?php if ( $is_saved ) : ?>
											<p><label><input type="checkbox" name="elementskey_payment_remove_<?php echo esc_attr( $key ); ?>" value="1"> <?php esc_html_e( 'Remove saved value', 'kph-widgets-for-elementor' ); ?></label></p>
										<?php endif; ?>
										<p class="description"><?php echo esc_html( 'Leave blank to keep the current value. Constant: ' . $field['constant'] ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>

				<div class="elementskey-admin-form-actions">
					<button type="submit" class="button button-primary elementskey-admin-save-btn"><?php esc_html_e( 'Save Payment Settings', 'kph-widgets-for-elementor' ); ?></button>
					<span class="elementskey-admin-form-hint"><?php esc_html_e( 'No webhooks are registered and no transaction ledger is stored. A short-lived PayPal order record prevents double capture. Stripe success is not verified in WordPress after the redirect, and the elementskey_payment query argument is informational, not proof of payment.', 'kph-widgets-for-elementor' ); ?></span>
				</div>
			</form>
		</div>
		<?php
	}

	private static function credential_fields() {
		return array(
			'stripe_test_secret' => array(
				'label' => __( 'Stripe test secret key', 'kph-widgets-for-elementor' ),
				'provider' => 'stripe',
				'mode' => 'test',
				'type' => 'password',
				'constant' => 'ELEMENTSKEY_STRIPE_TEST_SECRET',
			),
			'stripe_live_secret' => array(
				'label' => __( 'Stripe live secret key', 'kph-widgets-for-elementor' ),
				'provider' => 'stripe',
				'mode' => 'live',
				'type' => 'password',
				'constant' => 'ELEMENTSKEY_STRIPE_LIVE_SECRET',
			),
			'paypal_test_client_id' => array(
				'label' => __( 'PayPal sandbox client ID', 'kph-widgets-for-elementor' ),
				'provider' => 'paypal',
				'mode' => 'test',
				'type' => 'text',
				'constant' => 'ELEMENTSKEY_PAYPAL_TEST_CLIENT_ID',
			),
			'paypal_test_client_secret' => array(
				'label' => __( 'PayPal sandbox client secret', 'kph-widgets-for-elementor' ),
				'provider' => 'paypal',
				'mode' => 'test',
				'type' => 'password',
				'constant' => 'ELEMENTSKEY_PAYPAL_TEST_CLIENT_SECRET',
			),
			'paypal_live_client_id' => array(
				'label' => __( 'PayPal live client ID', 'kph-widgets-for-elementor' ),
				'provider' => 'paypal',
				'mode' => 'live',
				'type' => 'text',
				'constant' => 'ELEMENTSKEY_PAYPAL_LIVE_CLIENT_ID',
			),
			'paypal_live_client_secret' => array(
				'label' => __( 'PayPal live client secret', 'kph-widgets-for-elementor' ),
				'provider' => 'paypal',
				'mode' => 'live',
				'type' => 'password',
				'constant' => 'ELEMENTSKEY_PAYPAL_LIVE_CLIENT_SECRET',
			),
		);
	}

	private static function stored_credentials() {
		$value = get_option( self::OPTION, array() );

		return is_array( $value ) ? $value : array();
	}

	private static function constant_name( $key ) {
		$fields = self::credential_fields();

		return isset( $fields[ $key ]['constant'] ) ? $fields[ $key ]['constant'] : '';
	}

	private static function constant_defined( $key ) {
		$name = self::constant_name( $key );

		return '' !== $name && defined( $name ) && is_string( constant( $name ) ) && '' !== trim( constant( $name ) );
	}

	private static function credential( $key ) {
		$name = self::constant_name( $key );

		if ( '' !== $name && defined( $name ) ) {
			$value = constant( $name );

			if ( is_string( $value ) && '' !== trim( $value ) ) {
				return trim( $value );
			}
		}

		$options = self::stored_credentials();

		return isset( $options[ $key ] ) && is_string( $options[ $key ] ) ? $options[ $key ] : '';
	}

	private static function validate_credential( $key, $value ) {
		$fields = self::credential_fields();

		if ( ! isset( $fields[ $key ] ) ) {
			return false;
		}

		if ( 'stripe' === $fields[ $key ]['provider'] ) {
			return self::valid_stripe_key( $value, $fields[ $key ]['mode'] );
		}

		return self::valid_paypal_value( $value );
	}

	private static function valid_stripe_key( $key, $mode ) {
		if ( ! is_string( $key ) || '' === $key ) {
			return false;
		}

		return (bool) preg_match( '/\A(?:sk|rk)_' . preg_quote( $mode, '/' ) . '_[A-Za-z0-9_]{10,200}\z/', $key );
	}

	private static function valid_paypal_value( $value ) {
		if ( ! is_string( $value ) ) {
			return false;
		}

		$length = strlen( $value );

		return $length >= 10 && $length <= 255 && (bool) preg_match( '/\A[A-Za-z0-9._\-]+\z/', $value );
	}

	private static function currencies() {
		return array(
			'stripe' => array(
				'USD' => 2,
				'EUR' => 2,
				'GBP' => 2,
				'CAD' => 2,
				'AUD' => 2,
				'NZD' => 2,
				'CHF' => 2,
				'SEK' => 2,
				'NOK' => 2,
				'DKK' => 2,
				'PLN' => 2,
				'CZK' => 2,
				'HUF' => 2,
				'RON' => 2,
				'BGN' => 2,
				'TRY' => 2,
				'UAH' => 2,
				'JPY' => 0,
				'KRW' => 0,
				'VND' => 0,
				'SGD' => 2,
				'HKD' => 2,
				'MYR' => 2,
				'THB' => 2,
				'IDR' => 2,
				'PHP' => 2,
				'TWD' => 2,
				'INR' => 2,
				'BRL' => 2,
				'MXN' => 2,
				'ARS' => 2,
				'CLP' => 0,
				'COP' => 2,
				'PEN' => 2,
				'ZAR' => 2,
				'AED' => 2,
				'SAR' => 2,
				'QAR' => 2,
				'ILS' => 2,
				'EGP' => 2,
				'NGN' => 2,
				'KES' => 2,
				'GHS' => 2,
				'MAD' => 2,
				'KWD' => 3,
				'BHD' => 3,
				'JOD' => 3,
				'OMR' => 3,
				'TND' => 3,
				'UGX' => 0,
				'RWF' => 0,
				'XAF' => 0,
				'XOF' => 0,
				'XPF' => 0,
				'VUV' => 0,
			),
			'paypal' => array(
				'AUD' => 2,
				'BRL' => 2,
				'CAD' => 2,
				'CNY' => 2,
				'CZK' => 2,
				'DKK' => 2,
				'EUR' => 2,
				'HKD' => 2,
				'HUF' => 0,
				'ILS' => 2,
				'JPY' => 0,
				'MYR' => 2,
				'MXN' => 2,
				'TWD' => 0,
				'NZD' => 2,
				'NOK' => 2,
				'PHP' => 2,
				'PLN' => 2,
				'GBP' => 2,
				'RUB' => 2,
				'SGD' => 2,
				'SEK' => 2,
				'CHF' => 2,
				'THB' => 2,
				'USD' => 2,
			),
		);
	}

	private static function normalize_amount( $raw, $exponent ) {
		if ( is_int( $raw ) || is_float( $raw ) ) {
			$raw = (string) $raw;
		}

		if ( ! is_string( $raw ) ) {
			return new \WP_Error( 'elementskey_payment_amount', __( 'Enter a valid payment amount.', 'kph-widgets-for-elementor' ) );
		}

		$raw = trim( $raw );

		if ( '' === $raw || strlen( $raw ) > 32 || ! preg_match( '/\A[0-9]+(?:\.[0-9]+)?\z/', $raw ) ) {
			return new \WP_Error( 'elementskey_payment_amount', __( 'Enter a valid payment amount.', 'kph-widgets-for-elementor' ) );
		}

		$parts = explode( '.', $raw, 2 );
		$whole = ltrim( $parts[0], '0' );
		$whole = '' === $whole ? '0' : $whole;

		if ( strlen( $whole ) > 6 || (int) $whole > 999999 ) {
			return new \WP_Error( 'elementskey_payment_amount', __( 'Enter an amount no greater than 999999.99.', 'kph-widgets-for-elementor' ) );
		}

		$fraction = isset( $parts[1] ) ? $parts[1] : '';

		if ( strlen( $fraction ) > $exponent ) {
			return new \WP_Error( 'elementskey_payment_amount', __( 'The amount has too many decimal places for this currency.', 'kph-widgets-for-elementor' ) );
		}

		$fraction = str_pad( $fraction, $exponent, '0' );

		if ( 0 === $exponent ) {
			$minor = (int) $whole;
		} else {
			$minor = (int) ( $whole . $fraction );
		}

		if ( $minor <= 0 ) {
			return new \WP_Error( 'elementskey_payment_amount', __( 'Enter an amount greater than zero.', 'kph-widgets-for-elementor' ) );
		}

		return array(
			'amount' => self::format_amount( $minor, $exponent ),
			'minor' => $minor,
		);
	}

	private static function format_amount( $minor, $exponent ) {
		if ( 0 === $exponent ) {
			return (string) $minor;
		}

		$divisor = (int) pow( 10, $exponent );
		$whole   = intdiv( $minor, $divisor );
		$fraction = $minor % $divisor;

		return $whole . '.' . str_pad( (string) $fraction, $exponent, '0', STR_PAD_LEFT );
	}

	private static function validate_url( $url ) {
		if ( ! is_string( $url ) ) {
			return new \WP_Error( 'elementskey_payment_url', __( 'Enter a valid URL.', 'kph-widgets-for-elementor' ) );
		}

		$url = trim( $url );

		if ( '' === $url || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f]/', $url ) ) {
			return new \WP_Error( 'elementskey_payment_url', __( 'Enter a valid URL.', 'kph-widgets-for-elementor' ) );
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return new \WP_Error( 'elementskey_payment_url', __( 'Enter a valid URL.', 'kph-widgets-for-elementor' ) );
		}

		$scheme = strtolower( $parts['scheme'] );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
			return new \WP_Error( 'elementskey_payment_url', __( 'Enter a valid URL.', 'kph-widgets-for-elementor' ) );
		}

		return esc_url_raw( $url );
	}

	private static function stripe_create_session( $params ) {
		$mode = $params['test_mode'] ? 'test' : 'live';
		$key  = self::credential( 'stripe_' . $mode . '_secret' );

		$body = http_build_query(
			array(
				'mode' => 'payment',
				'success_url' => self::status_url( $params['return_url'], 'success' ),
				'cancel_url' => self::status_url( $params['cancel_url'], 'cancelled' ),
				'line_items[0][price_data][currency]' => strtolower( $params['currency'] ),
				'line_items[0][price_data][product_data][name]' => $params['description'],
				'line_items[0][price_data][unit_amount]' => (string) $params['minor'],
				'line_items[0][quantity]' => '1',
			),
			'',
			'&'
		);

		$response = wp_safe_remote_post(
			'https://api.stripe.com/v1/checkout/sessions',
			array(
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 1048576,
				'headers' => array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type' => 'application/x-www-form-urlencoded',
					'Accept' => 'application/json',
				),
				'body' => $body,
			)
		);

		$decoded = self::decode_response( $response );

		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		if ( $decoded['code'] < 200 || $decoded['code'] >= 300 || empty( $decoded['data']['url'] ) ) {
			return new \WP_Error( 'elementskey_payment_stripe', __( 'Stripe could not start checkout. Check the credential set selected by Test Mode and the site outbound HTTPS access.', 'kph-widgets-for-elementor' ) );
		}

		$redirect = self::provider_redirect( $decoded['data']['url'], 'stripe' );

		if ( is_wp_error( $redirect ) ) {
			return $redirect;
		}

		return array( 'redirect' => $redirect );
	}

	private static function paypal_create_order( $params ) {
		$mode = $params['test_mode'] ? 'test' : 'live';
		$token = self::paypal_access_token( $mode );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$ref       = self::random_ref();
		$custom_id = 'kph_' . $ref;

		$body = array(
			'intent' => 'CAPTURE',
			'purchase_units' => array(
				array(
					'description' => $params['description'],
					'custom_id' => $custom_id,
					'amount' => array(
						'currency_code' => $params['currency'],
						'value' => $params['amount'],
					),
				),
			),
			'application_context' => array(
				'brand_name' => self::site_name(),
				'landing_page' => 'NO_PREFERENCE',
				'shipping_preference' => 'NO_SHIPPING',
				'user_action' => 'PAY_NOW',
				'return_url' => add_query_arg(
					array(
						'action' => self::PAYPAL_RETURN_ACTION,
						'ref' => $ref,
					),
					admin_url( 'admin-post.php' )
				),
				'cancel_url' => self::status_url( $params['cancel_url'], 'cancelled' ),
			),
		);

		$payload = wp_json_encode( $body );

		if ( false === $payload ) {
			return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not start checkout.', 'kph-widgets-for-elementor' ) );
		}

		$response = wp_safe_remote_post(
			self::paypal_api_base( $mode ) . '/v2/checkout/orders',
			array(
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 1048576,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type' => 'application/json',
					'Accept' => 'application/json',
					'PayPal-Request-Id' => 'kph-' . $ref,
				),
				'body' => $payload,
			)
		);

		$decoded = self::decode_response( $response );

		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		if ( $decoded['code'] < 200 || $decoded['code'] >= 300 || empty( $decoded['data']['id'] ) ) {
			return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not start checkout. Check the credential set selected by Test Mode and the site outbound HTTPS access.', 'kph-widgets-for-elementor' ) );
		}

		$redirect = self::paypal_approval_link( $decoded['data'] );

		if ( is_wp_error( $redirect ) ) {
			return $redirect;
		}

		$state = array(
			'order_id' => (string) $decoded['data']['id'],
			'custom_id' => $custom_id,
			'amount' => $params['amount'],
			'currency' => $params['currency'],
			'return_url' => $params['return_url'],
			'cancel_url' => $params['cancel_url'],
			'test_mode' => $params['test_mode'],
			'status' => 'pending',
			'created' => time(),
		);

		if ( ! set_transient( self::paypal_state_key( $ref ), $state, self::PAYPAL_STATE_TTL ) ) {
			return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not start checkout.', 'kph-widgets-for-elementor' ) );
		}

		return array( 'redirect' => $redirect, 'ref' => $ref );
	}

	private static function paypal_access_token( $mode ) {
		$client_id     = self::credential( 'paypal_' . $mode . '_client_id' );
		$client_secret = self::credential( 'paypal_' . $mode . '_client_secret' );

		$response = wp_safe_remote_post(
			self::paypal_api_base( $mode ) . '/v1/oauth2/token',
			array(
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 1048576,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $client_id . ':' . $client_secret ),
					'Content-Type' => 'application/x-www-form-urlencoded',
					'Accept' => 'application/json',
				),
				'body' => 'grant_type=client_credentials',
			)
		);

		$decoded = self::decode_response( $response );

		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		if ( $decoded['code'] < 200 || $decoded['code'] >= 300 || empty( $decoded['data']['access_token'] ) || ! is_string( $decoded['data']['access_token'] ) ) {
			return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not authenticate. Check the credential set selected by Test Mode.', 'kph-widgets-for-elementor' ) );
		}

		return $decoded['data']['access_token'];
	}

	private static function paypal_get_order( $order_id, $test_mode ) {
		$mode  = $test_mode ? 'test' : 'live';
		$token = self::paypal_access_token( $mode );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_safe_remote_get(
			self::paypal_api_base( $mode ) . '/v2/checkout/orders/' . rawurlencode( $order_id ),
			array(
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 1048576,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Accept' => 'application/json',
				),
			)
		);

		$decoded = self::decode_response( $response );

		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		if ( $decoded['code'] < 200 || $decoded['code'] >= 300 || empty( $decoded['data']['id'] ) ) {
			return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not verify this payment.', 'kph-widgets-for-elementor' ) );
		}

		return $decoded['data'];
	}

	private static function paypal_capture_order( $order_id, $ref, $state ) {
		$mode  = ! empty( $state['test_mode'] ) ? 'test' : 'live';
		$token = self::paypal_access_token( $mode );

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_safe_remote_post(
			self::paypal_api_base( $mode ) . '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture',
			array(
				'timeout' => 15,
				'redirection' => 0,
				'sslverify' => true,
				'limit_response_size' => 1048576,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type' => 'application/json',
					'Accept' => 'application/json',
					'PayPal-Request-Id' => 'kph-capture-' . $ref,
				),
				'body' => '{}',
			)
		);

		$decoded = self::decode_response( $response );

		if ( is_wp_error( $decoded ) ) {
			return $decoded;
		}

		if ( $decoded['code'] >= 200 && $decoded['code'] < 300 ) {
			return $decoded['data'];
		}

		$issues = array();

		foreach ( (array) ( $decoded['data']['details'] ?? array() ) as $detail ) {
			if ( isset( $detail['issue'] ) && is_string( $detail['issue'] ) ) {
				$issues[] = $detail['issue'];
			}
		}

		if ( in_array( 'ORDER_ALREADY_CAPTURED', $issues, true ) ) {
			return self::paypal_get_order( $order_id, ! empty( $state['test_mode'] ) );
		}

		return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal could not capture this payment.', 'kph-widgets-for-elementor' ) );
	}

	private static function paypal_order_matches( $order, $state ) {
		if ( (string) ( $order['id'] ?? '' ) !== (string) ( $state['order_id'] ?? '' ) ) {
			return false;
		}

		$unit = $order['purchase_units'][0] ?? array();

		if ( ! is_array( $unit ) || ( $unit['custom_id'] ?? '' ) !== ( $state['custom_id'] ?? '' ) ) {
			return false;
		}

		$amount = $unit['amount'] ?? array();

		if ( ! is_array( $amount ) ) {
			return false;
		}

		return strtoupper( (string) ( $amount['currency_code'] ?? '' ) ) === (string) $state['currency']
			&& (string) ( $amount['value'] ?? '' ) === (string) $state['amount'];
	}

	private static function paypal_capture_matches( $capture, $state ) {
		if ( 'COMPLETED' !== strtoupper( (string) ( $capture['status'] ?? '' ) ) ) {
			return false;
		}

		$unit = $capture['purchase_units'][0] ?? array();

		if ( ! is_array( $unit ) ) {
			return false;
		}

		if ( isset( $unit['custom_id'] ) && (string) $unit['custom_id'] !== (string) ( $state['custom_id'] ?? '' ) ) {
			return false;
		}

		$amount = $unit['payments']['captures'][0]['amount'] ?? array();

		if ( ! is_array( $amount ) ) {
			return false;
		}

		return strtoupper( (string) ( $amount['currency_code'] ?? '' ) ) === (string) $state['currency']
			&& (string) ( $amount['value'] ?? '' ) === (string) $state['amount'];
	}

	private static function paypal_approval_link( $data ) {
		foreach ( (array) ( $data['links'] ?? array() ) as $link ) {
			if ( ! is_array( $link ) || ! isset( $link['rel'], $link['href'] ) ) {
				continue;
			}

			if ( in_array( $link['rel'], array( 'approve', 'payer-action' ), true ) ) {
				return self::provider_redirect( $link['href'], 'paypal' );
			}
		}

		return new \WP_Error( 'elementskey_payment_paypal', __( 'PayPal did not return an approval link.', 'kph-widgets-for-elementor' ) );
	}

	private static function provider_redirect( $url, $provider ) {
		$url = self::validate_url( $url );

		if ( is_wp_error( $url ) ) {
			return new \WP_Error( 'elementskey_payment_redirect', __( 'The payment provider returned an invalid checkout URL.', 'kph-widgets-for-elementor' ) );
		}

		$parts = wp_parse_url( $url );

		if ( 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) || ! self::provider_host_allowed( (string) ( $parts['host'] ?? '' ), $provider ) ) {
			return new \WP_Error( 'elementskey_payment_redirect', __( 'The payment provider returned an invalid checkout URL.', 'kph-widgets-for-elementor' ) );
		}

		if ( ! empty( $parts['port'] ) && 443 !== (int) $parts['port'] ) {
			return new \WP_Error( 'elementskey_payment_redirect', __( 'The payment provider returned an invalid checkout URL.', 'kph-widgets-for-elementor' ) );
		}

		return $url;
	}

	private static function redirect( $url ) {
		add_filter( 'allowed_redirect_hosts', static function ( $hosts ) use ( $url ) {
			$hosts[] = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			return $hosts;
		} );
		wp_safe_redirect( $url, 303 );
	}

	private static function provider_host_allowed( $host, $provider ) {
		$host   = strtolower( $host );
		$domain = 'stripe' === $provider ? 'stripe.com' : 'paypal.com';

		return $host === $domain || substr( $host, -1 - strlen( $domain ) ) === '.' . $domain;
	}

	private static function paypal_api_base( $mode ) {
		return 'test' === $mode ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
	}

	private static function decode_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'elementskey_payment_transport', __( 'The payment provider could not be reached.', 'kph-widgets-for-elementor' ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( (string) $body, true );

		if ( ! is_array( $data ) ) {
			$data = array();
		}

		return array(
			'code' => $code,
			'data' => $data,
		);
	}

	private static function payment_error_page( $error, $status ) {
		$message = $error instanceof \WP_Error ? $error->get_error_message() : __( 'The payment could not be started.', 'kph-widgets-for-elementor' );

		if ( ! self::can_view_diagnostics() ) {
			$message = __( 'This payment option is temporarily unavailable. Please try again later.', 'kph-widgets-for-elementor' );
		}

		wp_die( esc_html( $message ), esc_html__( 'Payment unavailable', 'kph-widgets-for-elementor' ), array( 'response' => (int) $status ) );
	}

	private static function status_url( $url, $status ) {
		$url = self::validate_url( $url );

		if ( is_wp_error( $url ) ) {
			$url = home_url( '/' );
		}

		return add_query_arg( 'elementskey_payment', $status, $url );
	}

	private static function site_name() {
		$name = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$name = trim( preg_replace( '/\s+/', ' ', $name ) );
		$name = self::cut_text( $name, 127 );

		return '' === $name ? 'KPH Widgets' : $name;
	}

	private static function signing_key() {
		return wp_salt( 'auth' ) . '|elementskey-payments';
	}

	private static function random_ref() {
		try {
			return bin2hex( random_bytes( 16 ) );
		} catch ( \Exception $e ) {
			return strtolower( wp_generate_password( 32, false, false ) );
		}
	}

	private static function paypal_state_key( $ref ) {
		return 'elementskey_paypal_' . $ref;
	}

	private static function valid_ref( $ref ) {
		return is_string( $ref ) && 1 === preg_match( '/\A[a-z0-9]{32}\z/', $ref );
	}

	private static function valid_paypal_order_id( $order_id ) {
		return is_string( $order_id ) && strlen( $order_id ) <= 255 && 1 === preg_match( '/\A[A-Za-z0-9\-]+\z/', $order_id );
	}

	private static function cut_text( $text, $length ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $length );
		}

		return substr( $text, 0, $length );
	}

	private static function base64url_encode( $value ) {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}

	private static function base64url_decode( $value ) {
		$value = strtr( $value, '-_', '+/' );
		$pad   = strlen( $value ) % 4;

		if ( $pad ) {
			$value .= str_repeat( '=', 4 - $pad );
		}

		return base64_decode( $value, true );
	}
}
