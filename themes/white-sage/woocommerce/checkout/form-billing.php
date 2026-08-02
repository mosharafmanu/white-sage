<?php
/**
 * Checkout billing fields — White Sage.
 *
 * Renders the numbered steps from the Figma "Checkout" frame. The billing
 * fieldset is split in two: the contact fields Figma draws (name, email,
 * phone) become step 01, and the address fields — which
 * white_sage_checkout_fields() only adds when the cart contains something
 * physical — become their own step below it.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

$ws_fields  = $checkout->get_checkout_fields( 'billing' );
$ws_contact = white_sage_checkout_contact_keys();

$ws_contact_fields = array_intersect_key( $ws_fields, array_flip( $ws_contact ) );
$ws_address_fields = array_diff_key( $ws_fields, array_flip( $ws_contact ) );
?>

<div class="woocommerce-billing-fields">

	<section class="ws-checkout__section ws-checkout__section--contact">
		<p class="ws-checkout__step"><?php echo esc_html( white_sage_checkout_step() ); ?></p>
		<h2 class="ws-checkout__heading"><?php esc_html_e( 'Contact Information', 'white-sage' ); ?></h2>
		<span class="ws-checkout__rule" aria-hidden="true"></span>

		<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

		<div class="ws-checkout__fields woocommerce-billing-fields__field-wrapper">
			<?php foreach ( $ws_contact_fields as $ws_key => $ws_field ) : ?>
				<?php woocommerce_form_field( $ws_key, $ws_field, $checkout->get_value( $ws_key ) ); ?>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( $ws_address_fields ) : ?>
		<section class="ws-checkout__section ws-checkout__section--address">
			<p class="ws-checkout__step"><?php echo esc_html( white_sage_checkout_step() ); ?></p>
			<h2 class="ws-checkout__heading"><?php esc_html_e( 'Shipping Address', 'white-sage' ); ?></h2>
			<span class="ws-checkout__rule" aria-hidden="true"></span>

			<div class="ws-checkout__fields">
				<?php foreach ( $ws_address_fields as $ws_key => $ws_field ) : ?>
					<?php woocommerce_form_field( $ws_key, $ws_field, $checkout->get_value( $ws_key ) ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>

</div>
