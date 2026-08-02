<?php
/**
 * Checkout form — White Sage.
 *
 * Rebuilt from the Figma "Checkout" frame (node 3:4226): a numbered form column
 * on the left and a sticky Order Details card on the right.
 *
 * Core puts both the order review and the payment box inside #order_review via
 * the woocommerce_checkout_order_review action. This design splits them — the
 * summary belongs in the right-hand card, the payment box is step 03 in the
 * left column — so woocommerce_order_review() and woocommerce_checkout_payment()
 * are called directly at the two places they belong and that action is not
 * fired. Both keep their core wrapper classes, which is what the
 * update_order_review AJAX fragments key off:
 *   .woocommerce-checkout-review-order-table  and  .woocommerce-checkout-payment
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}
?>

<form name="checkout" method="post" class="checkout woocommerce-checkout ws-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">

<?php
/*
 * The two-column grid is this inner wrapper, NOT the form itself. On a failed
 * submit WooCommerce's checkout.js prepends its notice group as a direct child
 * of form.checkout — if the form were the grid, that notice would become grid
 * cell one and shunt the columns sideways. Keeping the grid one level in means
 * anything prepended to the form stacks above it at full width, which is also
 * true for any plugin that hooks in the same way.
 */
?>
	<div class="ws-checkout__grid">

	<div class="ws-checkout__form">

		<?php if ( $checkout->get_checkout_fields() ) : ?>
			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
			<?php do_action( 'woocommerce_checkout_billing' ); ?>
			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
		<?php endif; ?>

		<?php if ( wc_coupons_enabled() ) : ?>
			<section class="ws-checkout__section ws-checkout__section--promo">
				<p class="ws-checkout__step"><?php echo esc_html( white_sage_checkout_step() ); ?></p>
				<h2 class="ws-checkout__heading"><?php esc_html_e( 'Promo Code', 'white-sage' ); ?></h2>
				<span class="ws-checkout__rule" aria-hidden="true"></span>

				<?php
				/*
				 * Deliberately a div, not a form: core's coupon markup is its own
				 * <form class="checkout_coupon">, and this block sits inside the
				 * checkout form where a nested form would be invalid HTML and
				 * silently dropped by the parser. assets/js/checkout.js posts to
				 * the same wc-ajax apply_coupon endpoint core's handler uses.
				 */
				?>
				<div class="ws-checkout__promo">
					<label class="screen-reader-text" for="ws_coupon_code"><?php esc_html_e( 'Promo code', 'white-sage' ); ?></label>
					<input type="text" id="ws_coupon_code" class="ws-checkout__promo-input" value="" autocomplete="off" placeholder="<?php esc_attr_e( 'Enter code', 'white-sage' ); ?>" />
					<button type="button" class="ws-checkout__promo-apply"><?php esc_html_e( 'Apply', 'white-sage' ); ?></button>
				</div>
			</section>
		<?php endif; ?>

		<section class="ws-checkout__section ws-checkout__section--payment">
			<p class="ws-checkout__step"><?php echo esc_html( white_sage_checkout_step() ); ?></p>
			<h2 class="ws-checkout__heading"><?php esc_html_e( 'Payment', 'white-sage' ); ?></h2>
			<span class="ws-checkout__rule" aria-hidden="true"></span>

			<?php woocommerce_checkout_payment(); ?>
		</section>

	</div><!-- .ws-checkout__form -->

	<aside class="ws-checkout__aside">
		<div class="ws-checkout-summary__card">

			<div class="ws-checkout-summary__head">
				<p class="ws-checkout-summary__eyebrow"><?php esc_html_e( 'Summary', 'white-sage' ); ?></p>
				<h2 class="ws-checkout-summary__title"><?php esc_html_e( 'Order Details', 'white-sage' ); ?></h2>
			</div>

			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php woocommerce_order_review(); ?>
			</div>

		</div>
	</aside>

	</div><!-- .ws-checkout__grid -->

</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
