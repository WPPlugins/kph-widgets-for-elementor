<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class ELEMENTSKEY_Abstract_Payment_Widget extends \Elementor\Widget_Base {

	abstract protected function get_provider();

	abstract protected function get_default_button_text();

	public function get_categories() {
		return array( 'elementskey-elements' );
	}

	public function get_style_depends() {
		return array( 'elementskey-content-style' );
	}

	protected function register_controls() {
		$provider = $this->get_provider();

		$this->start_controls_section(
			'elementskey_payment_content_section',
			array(
				'label' => __( 'Payment Button', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label' => __( 'Button Text', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
				'default' => $this->get_default_button_text(),
				'label_block' => true,
			)
		);

		$this->add_control(
			'amount',
			array(
				'label' => __( 'Amount', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::NUMBER,
				'min' => 0.01,
				'max' => 999999.99,
				'step' => 0.01,
				'default' => 10,
				'description' => __( 'One-time amount. The server checks the currency decimal rules and the configured provider bounds.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'currency',
			array(
				'label' => __( 'Currency', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::SELECT,
				'default' => 'USD',
				'options' => \ElementsKey\Framework\Payments\Payments::currency_options( $provider ),
			)
		);

		$this->add_control(
			'description',
			array(
				'label' => __( 'Product Description', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::TEXTAREA,
				'rows' => 2,
				'default' => __( 'Payment', 'kph-widgets-for-elementor' ),
				'label_block' => true,
				'description' => __( 'Shown to the buyer on the provider checkout page. Limited to 127 characters.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'return_url',
			array(
				'label' => __( 'Return URL', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::URL,
				'placeholder' => home_url( '/' ),
				'default' => array( 'url' => home_url( '/' ) ),
				'label_block' => true,
				'description' => __( 'Where the buyer returns after a successful payment. Use an absolute HTTP or HTTPS URL.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'cancel_url',
			array(
				'label' => __( 'Cancel URL', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::URL,
				'placeholder' => home_url( '/' ),
				'label_block' => true,
				'description' => __( 'Where the buyer returns after cancelling. Leave blank to use the Return URL.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->add_control(
			'test_mode',
			array(
				'label' => __( 'Test Mode', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
				'description' => __( 'Uses the test or sandbox credentials from KPH Settings. Turn off only after live credentials are configured.', 'kph-widgets-for-elementor' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'elementskey_payment_style_section',
			array(
				'label' => __( 'Button Style', 'kph-widgets-for-elementor' ),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .elementskey-payment-button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_normal',
			array( 'label' => __( 'Normal', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'button_color',
			array(
				'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label' => __( 'Background Color', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name' => 'button_shadow',
				'selector' => '{{WRAPPER}} .elementskey-payment-button',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_hover',
			array( 'label' => __( 'Hover', 'kph-widgets-for-elementor' ) )
		);

		$this->add_control(
			'button_hover_color',
			array(
				'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_hover_bg',
			array(
				'label' => __( 'Background Color', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name' => 'button_border',
				'selector' => '{{WRAPPER}} .elementskey-payment-button',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'default' => array(
					'size' => 6,
					'unit' => 'px',
				),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'full_width',
			array(
				'label' => __( 'Full Width', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'default' => '',
				'selectors' => array(
					'{{WRAPPER}} .elementskey-payment-button' => 'width: 100%;',
					'{{WRAPPER}} .elementskey-payment-form' => 'display: block; width: 100%;',
				),
			)
		);

		$this->add_responsive_control(
			'button_align',
			array(
				'label' => __( 'Alignment', 'kph-widgets-for-elementor' ),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left' => array(
						'title' => __( 'Left', 'kph-widgets-for-elementor' ),
						'icon' => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'kph-widgets-for-elementor' ),
						'icon' => 'eicon-text-align-center',
					),
					'right' => array(
						'title' => __( 'Right', 'kph-widgets-for-elementor' ),
						'icon' => 'eicon-text-align-right',
					),
				),
				'default' => 'left',
				'selectors' => array(
					'{{WRAPPER}}' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$provider = $this->get_provider();

		$params = \ElementsKey\Framework\Payments\Payments::prepare_params(
			array(
				'provider' => $provider,
				'amount' => $settings['amount'] ?? '',
				'currency' => $settings['currency'] ?? '',
				'description' => $settings['description'] ?? '',
				'return_url' => $settings['return_url']['url'] ?? '',
				'cancel_url' => $settings['cancel_url']['url'] ?? '',
				'test_mode' => 'yes' === ( $settings['test_mode'] ?? 'yes' ),
			)
		);

		if ( is_wp_error( $params ) ) {
			$this->render_payment_notice( $params->get_error_message() );
			return;
		}

		if ( ! \ElementsKey\Framework\Payments\Payments::is_configured( $provider, $params['test_mode'] ) ) {
			$this->render_payment_notice( \ElementsKey\Framework\Payments\Payments::missing_credentials_message( $provider, $params['test_mode'] ) );
			return;
		}

		$token = \ElementsKey\Framework\Payments\Payments::create_token( $params );

		if ( '' === $token ) {
			$this->render_payment_notice( __( 'The payment form could not be created. Reload the page and try again.', 'kph-widgets-for-elementor' ) );
			return;
		}

		$text = ! empty( $settings['button_text'] ) ? $settings['button_text'] : $this->get_default_button_text();

		$classes = array(
			'elementskey-payment-button',
			'elementskey-payment-button--' . $provider,
		);

		if ( 'yes' === ( $settings['full_width'] ?? '' ) ) {
			$classes[] = 'is-full';
		}

		$this->add_render_attribute( 'form', 'class', 'elementskey-payment-form' );
		$this->add_render_attribute( 'form', 'method', 'post' );
		$this->add_render_attribute( 'form', 'action', admin_url( 'admin-post.php' ) );
		$this->add_render_attribute( 'form', 'data-elementskey-payment', $provider );
		$this->add_render_attribute( 'button', 'class', $classes );
		$this->add_render_attribute( 'button', 'type', 'submit' );
		?>
		<div class="elementskey-payment-wrap">
			<form <?php $this->print_render_attribute_string( 'form' ); ?>>
				<input type="hidden" name="action" value="<?php echo esc_attr( \ElementsKey\Framework\Payments\Payments::CHECKOUT_ACTION ); ?>">
				<input type="hidden" name="provider" value="<?php echo esc_attr( $provider ); ?>">
				<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
				<?php wp_nonce_field( \ElementsKey\Framework\Payments\Payments::CHECKOUT_ACTION ); ?>
				<button <?php $this->print_render_attribute_string( 'button' ); ?>>
					<span class="elementskey-payment-button-text"><?php echo esc_html( $text ); ?></span>
				</button>
			</form>
		</div>
		<?php
	}

	private function render_payment_notice( $message ) {
		$message = \ElementsKey\Framework\Payments\Payments::can_view_diagnostics()
			? $message
			: __( 'This payment option is temporarily unavailable. Please try again later.', 'kph-widgets-for-elementor' );
		?>
		<div class="elementskey-payment-wrap">
			<div class="elementskey-payment-notice" role="status"><?php echo esc_html( $message ); ?></div>
		</div>
		<?php
	}
}

class ELEMENTSKEY_Stripe_Payment_Widget extends ELEMENTSKEY_Abstract_Payment_Widget {

	public function get_name() {
		return 'elementskey_stripe_payment';
	}

	public function get_title() {
		return __( 'Stripe Payment Button', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-stripe-button';
	}

	protected function get_provider() {
		return 'stripe';
	}

	protected function get_default_button_text() {
		return __( 'Pay with Stripe', 'kph-widgets-for-elementor' );
	}
}

class ELEMENTSKEY_Paypal_Payment_Widget extends ELEMENTSKEY_Abstract_Payment_Widget {

	public function get_name() {
		return 'elementskey_paypal_payment';
	}

	public function get_title() {
		return __( 'PayPal Payment Button', 'kph-widgets-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-paypal-button';
	}

	protected function get_provider() {
		return 'paypal';
	}

	protected function get_default_button_text() {
		return __( 'Pay with PayPal', 'kph-widgets-for-elementor' );
	}
}
