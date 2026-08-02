<?php
/**
 * Mini cart — the body of the White Sage side drawer.
 *
 * Rebuilt from the Figma "Side Cart Open" frame (node 3:3879). Only the item
 * rows live here: the drawer's header and footer are rendered once in
 * white_sage_render_cart_drawer() so they are not re-injected on every
 * fragment refresh.
 *
 * WooCommerce re-renders this template through woocommerce_mini_cart() whenever
 * the cart changes, and white_sage_cart_fragments() swaps it into the open
 * drawer, so an add or remove updates in place without a reload.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_mini_cart' );
?>

<div class="ws-drawer__items">
	<?php if ( ! WC()->cart->is_empty() ) : ?>

		<?php do_action( 'woocommerce_before_mini_cart_contents' ); ?>

		<?php
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0
				|| ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}

			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
			$permalink  = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );

			// Parent title, not the variation's "… - PDF" name — see cart/cart.php.
			$name = get_the_title( $product_id );
			if ( ! $name ) {
				$name = $_product->get_name();
			}

			$eyebrow = white_sage_is_digital_product( $_product ) || white_sage_product_children_are_digital( $_product )
				? __( 'Digital', 'white-sage' )
				: __( 'Physical', 'white-sage' );
			$meta    = white_sage_cart_item_meta( $cart_item );
			?>
			<div class="ws-drawer__item">
				<span class="ws-drawer__thumb">
					<?php echo $_product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>

				<span class="ws-drawer__detail">
					<span class="ws-drawer__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>

					<span class="ws-drawer__name">
						<?php if ( $permalink ) : ?>
							<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $name ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $name ); ?>
						<?php endif; ?>
					</span>

					<?php if ( $meta ) : ?>
						<span class="ws-drawer__meta"><?php echo esc_html( $meta ); ?></span>
					<?php endif; ?>

					<span class="ws-drawer__price">
						<?php
						echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							'woocommerce_cart_item_price',
							WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ),
							$cart_item,
							$cart_item_key
						);
						?>
						<?php if ( $cart_item['quantity'] > 1 ) : ?>
							<span class="ws-drawer__qty">&times;<?php echo esc_html( $cart_item['quantity'] ); ?></span>
						<?php endif; ?>
					</span>
				</span>

				<a
					class="ws-drawer__remove"
					href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>"
					data-product_id="<?php echo esc_attr( $product_id ); ?>"
					data-cart_item_key="<?php echo esc_attr( $cart_item_key ); ?>"
					data-product_sku="<?php echo esc_attr( $_product->get_sku() ); ?>"
					aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from cart', 'woocommerce' ), wp_strip_all_tags( $name ) ) ); ?>"
				><?php white_sage_icon( 'remove' ); ?></a>
			</div>
			<?php
		}
		?>

		<?php do_action( 'woocommerce_mini_cart_contents' ); ?>

	<?php else : ?>
		<p class="ws-drawer__empty"><?php esc_html_e( 'Your sanctum is empty for now.', 'white-sage' ); ?></p>
	<?php endif; ?>
</div>

<?php do_action( 'woocommerce_after_mini_cart' ); ?>
