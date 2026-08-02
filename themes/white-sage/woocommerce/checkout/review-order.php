<?php
/**
 * Checkout order review — White Sage "Order Details" card contents.
 *
 * Rebuilt from the Figma "Checkout" frame (node 3:4377). The card's SUMMARY /
 * Order Details header lives in checkout/form-checkout.php; this template is
 * everything below it, because this is the part WooCommerce swaps out on every
 * update_checkout call. The root class must stay
 * .woocommerce-checkout-review-order-table — that is the fragment key
 * WC_AJAX::update_order_review() replaces.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 5.2.0
 */

defined( 'ABSPATH' ) || exit;

$ws_cart     = WC()->cart;
$ws_packages = ( $ws_cart->needs_shipping() && $ws_cart->show_shipping() ) ? WC()->shipping()->get_packages() : [];
$ws_chosen   = WC()->session->get( 'chosen_shipping_methods' );
?>
<div class="woocommerce-checkout-review-order-table ws-checkout-summary">

	<div class="ws-checkout-summary__items">
		<?php
		do_action( 'woocommerce_review_order_before_cart_contents' );

		foreach ( $ws_cart->get_cart() as $ws_key => $ws_item ) {
			$ws_product = apply_filters( 'woocommerce_cart_item_product', $ws_item['data'], $ws_item, $ws_key );

			if ( ! $ws_product || ! $ws_product->exists() || $ws_item['quantity'] <= 0
				|| ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $ws_item, $ws_key ) ) {
				continue;
			}

			// Parent title, not the variation's "… - PDF" name — see cart/cart.php.
			$ws_name = get_the_title( $ws_item['product_id'] );
			if ( ! $ws_name ) {
				$ws_name = $ws_product->get_name();
			}
			$ws_meta = white_sage_cart_item_meta( $ws_item );
			?>
			<div class="ws-checkout-summary__item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $ws_item, $ws_key ) ); ?>">
				<span class="ws-checkout-summary__thumb">
					<?php echo $ws_product->get_image( 'woocommerce_gallery_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="ws-checkout-summary__qty"><?php echo esc_html( $ws_item['quantity'] ); ?></span>
				</span>

				<span class="ws-checkout-summary__detail">
					<span class="ws-checkout-summary__name"><?php echo esc_html( $ws_name ); ?></span>
					<?php if ( $ws_meta ) : ?>
						<span class="ws-checkout-summary__meta"><?php echo esc_html( $ws_meta ); ?></span>
					<?php endif; ?>
				</span>

				<span class="ws-checkout-summary__price">
					<?php echo apply_filters( 'woocommerce_cart_item_subtotal', $ws_cart->get_product_subtotal( $ws_product, $ws_item['quantity'] ), $ws_item, $ws_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</div>
			<?php
		}

		do_action( 'woocommerce_review_order_after_cart_contents' );
		?>
	</div>

	<div class="ws-checkout-summary__totals">

		<div class="ws-checkout-summary__row">
			<span class="ws-checkout-summary__label"><?php esc_html_e( 'Subtotal', 'white-sage' ); ?></span>
			<span class="ws-checkout-summary__value"><?php wc_cart_totals_subtotal_html(); ?></span>
		</div>

		<?php foreach ( $ws_cart->get_coupons() as $ws_code => $ws_coupon ) : ?>
			<div class="ws-checkout-summary__row cart-discount coupon-<?php echo esc_attr( sanitize_title( $ws_code ) ); ?>">
				<span class="ws-checkout-summary__label"><?php wc_cart_totals_coupon_label( $ws_coupon ); ?></span>
				<span class="ws-checkout-summary__value ws-checkout-summary__value--discount"><?php wc_cart_totals_coupon_html( $ws_coupon ); ?></span>
			</div>
		<?php endforeach; ?>

		<?php foreach ( $ws_cart->get_fees() as $ws_fee ) : ?>
			<div class="ws-checkout-summary__row fee">
				<span class="ws-checkout-summary__label"><?php echo esc_html( $ws_fee->name ); ?></span>
				<span class="ws-checkout-summary__value"><?php wc_cart_totals_fee_html( $ws_fee ); ?></span>
			</div>
		<?php endforeach; ?>

		<div class="ws-checkout-summary__row ws-checkout-summary__row--shipping">
			<span class="ws-checkout-summary__label"><?php esc_html_e( 'Shipping', 'white-sage' ); ?></span>
			<span class="ws-checkout-summary__value">
				<?php
				if ( ! $ws_packages ) {
					// Nothing to post — the design shows a plain N/A here.
					echo '<span class="ws-checkout-summary__value--muted">' . esc_html__( 'N/A', 'white-sage' ) . '</span>';
				} else {
					foreach ( $ws_packages as $ws_i => $ws_package ) {
						$ws_rates    = $ws_package['rates'];
						$ws_selected = isset( $ws_chosen[ $ws_i ] ) ? $ws_chosen[ $ws_i ] : '';

						if ( ! $ws_rates ) {
							echo '<span class="ws-checkout-summary__value--muted">' . esc_html__( 'No options available', 'white-sage' ) . '</span>';
							continue;
						}

						if ( 1 === count( $ws_rates ) ) {
							$ws_rate = current( $ws_rates );
							printf(
								'<input type="hidden" name="shipping_method[%1$s]" value="%2$s" />%3$s',
								esc_attr( $ws_i ),
								esc_attr( $ws_rate->id ),
								wp_kses_post( wc_cart_totals_shipping_method_label( $ws_rate ) )
							);
							continue;
						}

						echo '<span class="ws-checkout-summary__shipping-options">';
						foreach ( $ws_rates as $ws_rate ) {
							printf(
								'<label class="ws-checkout-summary__shipping-option"><input type="radio" name="shipping_method[%1$s]" value="%2$s" class="shipping_method" %3$s /> <span>%4$s</span></label>',
								esc_attr( $ws_i ),
								esc_attr( $ws_rate->id ),
								checked( $ws_selected, $ws_rate->id, false ),
								wp_kses_post( wc_cart_totals_shipping_method_label( $ws_rate ) )
							);
						}
						echo '</span>';
					}
				}
				?>
			</span>
		</div>

		<?php
		/*
		 * The design always shows a Tax row, so it is always rendered rather than
		 * being hidden when tax is switched off in WooCommerce — it just reads
		 * zero until a rate exists. Turning on WooCommerce > Settings > General >
		 * "Enable tax rates" and adding a rate populates it with no change here.
		 */
		?>
		<div class="ws-checkout-summary__row ws-checkout-summary__row--tax">
			<span class="ws-checkout-summary__label">
				<?php
				/* translators: %s: the store's word for tax, e.g. Tax or VAT */
				printf( esc_html__( '%s (est.)', 'white-sage' ), esc_html( WC()->countries->tax_or_vat() ) );
				?>
			</span>
			<span class="ws-checkout-summary__value"><?php echo wp_kses_post( wc_price( $ws_cart->get_taxes_total() ) ); ?></span>
		</div>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
	</div>

	<div class="ws-checkout-summary__grand">
		<span class="ws-checkout-summary__label ws-checkout-summary__label--grand"><?php esc_html_e( 'Total', 'white-sage' ); ?></span>
		<span class="ws-checkout-summary__grand-value"><?php echo wp_kses_post( $ws_cart->get_total() ); ?></span>
	</div>

	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

</div>
