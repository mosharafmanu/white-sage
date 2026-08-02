<?php
/**
 * Checkout payment box — White Sage.
 *
 * Rebuilt from the Figma "Checkout" frame (nodes 3:4323 / 3:4364): a dark
 * panel holding the payment methods, then the gold "Place Order · <total>"
 * button and its reassurance line.
 *
 * #payment / .woocommerce-checkout-payment and #place_order are required by
 * WooCommerce's checkout.js — the whole element is the fragment that
 * WC_AJAX::update_order_review() replaces, which is what keeps the amount in
 * the button label in step with the cart.
 *
 * The dashed placeholder renders only while no gateway is active; as soon as
 * one is enabled its real fields take that place with no change here.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 3.5.3
 */

defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}

$ws_button_text = white_sage_place_order_label();
?>
<div id="payment" class="woocommerce-checkout-payment ws-payment">

	<div class="ws-payment__panel">

		<p class="ws-payment__legend">
			<span class="ws-payment__legend-icon"><?php white_sage_icon( 'lock' ); ?></span>
			<?php esc_html_e( 'Payment Method', 'white-sage' ); ?>
		</p>

		<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
			<?php if ( ! empty( $available_gateways ) ) : ?>
				<ul class="wc_payment_methods payment_methods methods ws-payment__methods">
					<?php
					foreach ( $available_gateways as $gateway ) {
						wc_get_template( 'checkout/payment-method.php', [ 'gateway' => $gateway ] );
					}
					?>
				</ul>
			<?php else : ?>
				<div class="ws-payment__placeholder">
					<p class="ws-payment__placeholder-title"><?php esc_html_e( 'Stripe Payment Element', 'white-sage' ); ?></p>
					<p class="ws-payment__placeholder-text">
						<?php echo esc_html_x( 'Card details are entered securely here. This element is rendered by Stripe and inherits your site\'s color and typography settings.', 'payment placeholder', 'white-sage' ); ?>
					</p>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<div class="ws-payment__placeholder">
				<p class="ws-payment__placeholder-title"><?php esc_html_e( 'No payment required', 'white-sage' ); ?></p>
				<p class="ws-payment__placeholder-text"><?php esc_html_e( 'This order has nothing left to pay. Place it to receive your downloads.', 'white-sage' ); ?></p>
			</div>
		<?php endif; ?>

		<p class="ws-payment__note"><?php esc_html_e( 'Your card details are never stored on our servers.', 'white-sage' ); ?></p>
	</div>

	<div class="form-row place-order">
		<noscript>
			<?php
			/* translators: $1 and $2 opening and closing emphasis tags respectively */
			printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
			?>
			<br/><button type="submit" class="button alt" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
		</noscript>

		<?php wc_get_template( 'checkout/terms.php' ); ?>

		<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

		<?php
		echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'woocommerce_order_button_html',
			'<button type="submit" class="button alt ws-payment__submit" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $ws_button_text ) . '" data-value="' . esc_attr( $ws_button_text ) . '">' . esc_html( $ws_button_text ) . '</button>'
		);
		?>

		<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

		<p class="ws-payment__terms"><?php echo wp_kses_post( white_sage_checkout_terms_note() ); ?></p>

		<?php
		/*
		 * Figma node 3:4350 — the demo strip below the fold. "Simulate declined
		 * payment" is wired to a real decline: the hidden field below is set by
		 * assets/js/checkout.js, and white_sage_simulate_declined_payment() turns
		 * it into a checkout validation error, so the failure path can actually be
		 * exercised. It can never produce a false success. Remove this block
		 * before launch if the client does not want it on a live store.
		 */
		?>
		<div class="ws-payment__demo">
			<p class="ws-payment__demo-label"><?php esc_html_e( 'Demo only', 'white-sage' ); ?></p>
			<input type="hidden" name="ws_simulate_decline" id="ws_simulate_decline" value="" />
			<button type="submit" class="ws-payment__simulate" name="ws_simulate_decline_button" value="1">
				<?php echo esc_html_x( 'Simulate declined payment →', 'checkout demo action', 'white-sage' ); ?>
			</button>
		</div>

		<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
	</div>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
