<?php
/**
 * Cart totals — White Sage "Order Details" card.
 *
 * Rebuilt from the Figma "Full Cart" design (node 3:4016). Core's table markup
 * is replaced with a stack of bordered sections; the values themselves still
 * come from WC()->cart so every total stays correct.
 *
 * Rendered inside the .woocommerce-cart-form element (see cart/cart.php), which
 * is what lets the promo-code field below post apply_coupon through the cart's
 * own AJAX handler. #coupon_code and name="apply_coupon" are required by
 * WooCommerce's cart.js — do not rename them.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

$ws_cart      = WC()->cart;
$ws_coupons   = $ws_cart->get_coupons();
$ws_deferred  = esc_html__( 'Calculated at checkout', 'white-sage' );
$ws_has_ship  = $ws_cart->needs_shipping() && $ws_cart->show_shipping();
$ws_ship_done = WC()->customer->has_calculated_shipping() || $ws_cart->get_shipping_total() > 0;
?>
<div class="cart_totals ws-summary <?php echo WC()->customer->has_calculated_shipping() ? 'calculated_shipping' : ''; ?>">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<div class="ws-summary__card">

		<div class="ws-summary__section ws-summary__section--head">
			<p class="ws-summary__eyebrow"><?php esc_html_e( 'Summary', 'white-sage' ); ?></p>
			<h2 class="ws-summary__title"><?php esc_html_e( 'Order Details', 'white-sage' ); ?></h2>
		</div>

		<div class="ws-summary__section ws-summary__section--lines">
			<?php
			foreach ( $ws_cart->get_cart() as $ws_key => $ws_item ) {
				$ws_product = apply_filters( 'woocommerce_cart_item_product', $ws_item['data'], $ws_item, $ws_key );

				if ( ! $ws_product instanceof WC_Product || ! $ws_product->exists() || $ws_item['quantity'] <= 0 ) {
					continue;
				}

				// Parent title, not the variation's "… - PDF" name — see cart/cart.php.
				$ws_label = get_the_title( $ws_item['product_id'] );
				if ( ! $ws_label ) {
					$ws_label = $ws_product->get_name();
				}
				if ( $ws_item['quantity'] > 1 ) {
					$ws_label .= ' ×' . $ws_item['quantity'];
				}
				?>
				<div class="ws-summary__line">
					<span class="ws-summary__line-name"><?php echo esc_html( $ws_label ); ?></span>
					<span class="ws-summary__line-value"><?php echo wp_kses_post( $ws_cart->get_product_subtotal( $ws_product, $ws_item['quantity'] ) ); ?></span>
				</div>
				<?php
			}
			?>
		</div>

		<?php if ( wc_coupons_enabled() ) : ?>
			<div class="ws-summary__section ws-summary__section--promo">
				<label class="ws-summary__eyebrow ws-summary__eyebrow--muted" for="coupon_code"><?php esc_html_e( 'Promo Code', 'white-sage' ); ?></label>

				<div class="ws-summary__promo">
					<input
						type="text"
						name="coupon_code"
						class="input-text ws-summary__promo-input"
						id="coupon_code"
						value=""
						placeholder="<?php esc_attr_e( 'SOULPATH10', 'white-sage' ); ?>"
						autocomplete="off"
					/>
					<button type="submit" class="ws-summary__promo-apply" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>">
						<?php esc_html_e( 'Apply', 'white-sage' ); ?>
					</button>
				</div>

				<?php do_action( 'woocommerce_cart_coupon' ); ?>
			</div>
		<?php endif; ?>

		<div class="ws-summary__section ws-summary__section--totals">

			<div class="ws-summary__row">
				<span class="ws-summary__label"><?php esc_html_e( 'Subtotal', 'white-sage' ); ?></span>
				<span class="ws-summary__value"><?php echo wp_kses_post( $ws_cart->get_cart_subtotal() ); ?></span>
			</div>

			<?php foreach ( $ws_coupons as $ws_code => $ws_coupon ) : ?>
				<div class="ws-summary__row cart-discount coupon-<?php echo esc_attr( sanitize_title( $ws_code ) ); ?>">
					<span class="ws-summary__label"><?php wc_cart_totals_coupon_label( $ws_coupon ); ?></span>
					<span class="ws-summary__value ws-summary__value--discount"><?php wc_cart_totals_coupon_html( $ws_coupon ); ?></span>
				</div>
			<?php endforeach; ?>

			<?php foreach ( $ws_cart->get_fees() as $ws_fee ) : ?>
				<div class="ws-summary__row fee">
					<span class="ws-summary__label"><?php echo esc_html( $ws_fee->name ); ?></span>
					<span class="ws-summary__value"><?php wc_cart_totals_fee_html( $ws_fee ); ?></span>
				</div>
			<?php endforeach; ?>

			<?php
			/*
			 * Figma draws Shipping and Tax on every cart, so both rows are always
			 * rendered — they fall back to the design's "Calculated at checkout"
			 * copy rather than disappearing when there is nothing to show yet.
			 */
			?>
			<div class="ws-summary__row">
				<span class="ws-summary__label"><?php esc_html_e( 'Shipping', 'white-sage' ); ?></span>
				<span class="ws-summary__value <?php echo ( $ws_has_ship && $ws_ship_done ) ? '' : 'ws-summary__value--deferred'; ?>">
					<?php
					if ( $ws_has_ship && $ws_ship_done ) {
						echo wp_kses_post( wc_price( $ws_cart->get_shipping_total() ) );
					} else {
						echo esc_html( $ws_deferred );
					}
					?>
				</span>
			</div>

			<div class="ws-summary__row">
				<span class="ws-summary__label"><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
				<span class="ws-summary__value <?php echo $ws_cart->get_taxes_total() > 0 ? '' : 'ws-summary__value--deferred'; ?>">
					<?php
					if ( $ws_cart->get_taxes_total() > 0 ) {
						echo wp_kses_post( wc_price( $ws_cart->get_taxes_total() ) );
					} else {
						echo esc_html( $ws_deferred );
					}
					?>
				</span>
			</div>

		</div>

		<div class="ws-summary__section ws-summary__section--grand">
			<span class="ws-summary__label ws-summary__label--grand"><?php esc_html_e( 'Estimated Total', 'white-sage' ); ?></span>
			<span class="ws-summary__grand-value"><?php echo wp_kses_post( $ws_cart->get_total() ); ?></span>
		</div>

		<div class="ws-summary__section ws-summary__section--checkout">
			<div class="wc-proceed-to-checkout">
				<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
			</div>
			<p class="ws-summary__note"><?php echo esc_html_x( 'Secure checkout · All major cards accepted', 'cart reassurance line', 'white-sage' ); ?></p>
		</div>

	</div><!-- .ws-summary__card -->

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>
