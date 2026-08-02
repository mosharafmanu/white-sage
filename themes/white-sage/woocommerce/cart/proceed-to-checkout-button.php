<?php
/**
 * Proceed to checkout button — White Sage.
 *
 * Same destination as core, restyled to the solid gold button in the Figma
 * "Full Cart" design (node 3:4078). The core classes are kept so WooCommerce
 * and any extension that targets .checkout-button still finds it.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;
?>

<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="checkout-button button alt wc-forward ws-summary__checkout">
	<?php esc_html_e( 'Proceed to Checkout', 'white-sage' ); ?>
</a>
