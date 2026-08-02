<?php
/**
 * Cart page — White Sage.
 *
 * Replaces WooCommerce's default cart table with the two-column layout from the
 * Figma "Full Cart" design (node 3:3937): an item list on the left, a sticky
 * Order Details card on the right.
 *
 * The whole grid deliberately lives inside the single .woocommerce-cart-form
 * element. WooCommerce's cart.js binds its AJAX handlers to that form, and the
 * promo-code field rendered inside the right-hand card posts apply_coupon
 * through it — splitting the two columns into separate forms would break both.
 *
 * Class names carried over from core and required by cart.js, do not rename:
 *   .woocommerce-cart-form, .cart_item, .product-remove > a, .qty, #coupon_code
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 10.8.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );
?>

<form class="woocommerce-cart-form ws-cart" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">

	<?php do_action( 'woocommerce_before_cart_table' ); ?>

	<div class="ws-cart__items">

		<div class="ws-cart__head">
			<span class="ws-cart__head-label"><?php esc_html_e( 'Item', 'white-sage' ); ?></span>
			<span class="ws-cart__head-group">
				<span class="ws-cart__head-label"><?php esc_html_e( 'Price', 'white-sage' ); ?></span>
				<span class="ws-cart__head-label"><?php esc_html_e( 'Qty', 'white-sage' ); ?></span>
				<span class="ws-cart__head-label"><?php esc_html_e( 'Total', 'white-sage' ); ?></span>
			</span>
		</div>

		<div class="ws-cart__list">

			<?php do_action( 'woocommerce_before_cart_contents' ); ?>

			<?php
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
				$visible    = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );

				if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! $visible ) {
					continue;
				}

				$product_name      = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
				$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
				$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
				$eyebrow           = white_sage_cart_item_eyebrow( $cart_item );
				$item_meta         = white_sage_cart_item_meta( $cart_item );
				$is_digital        = white_sage_is_digital_product( $_product );

				/*
				 * A variation's own get_name() is "Follow The Yellow Brick Road - PDF".
				 * The design puts the clean product title on one line and the format on
				 * its own line below it, so display the parent title and let
				 * white_sage_cart_item_meta() carry the attributes. $product_name keeps
				 * the full string for the remove button's accessible label.
				 */
				$display_name = get_the_title( $product_id );
				if ( ! $display_name ) {
					$display_name = $product_name;
				}
				?>
				<div class="ws-cart__row <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">

					<div class="ws-cart__cell ws-cart__cell--thumb product-thumbnail">
						<?php if ( $product_permalink ) : ?>
							<a class="ws-cart__thumb" href="<?php echo esc_url( $product_permalink ); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						<?php else : ?>
							<span class="ws-cart__thumb"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php endif; ?>
					</div>

					<div class="ws-cart__cell ws-cart__cell--name product-name">
						<?php if ( $eyebrow ) : ?>
							<p class="ws-cart__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
						<?php endif; ?>

						<p class="ws-cart__title">
							<?php if ( $product_permalink ) : ?>
								<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo esc_html( $display_name ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $display_name ); ?>
							<?php endif; ?>
						</p>

						<?php
						do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );

						if ( $item_meta ) :
							?>
							<p class="ws-cart__meta"><?php echo esc_html( $item_meta ); ?></p>
							<?php
						endif;

						if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
							echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="ws-cart__meta backorder_notification">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>', $product_id ) );
						}
						?>
					</div>

					<div class="ws-cart__cell ws-cart__cell--price product-price">
						<?php echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>

					<div class="ws-cart__cell ws-cart__cell--qty product-quantity">
						<?php
						if ( $is_digital ) {
							/*
							 * Digital goods are sold individually (see
							 * white_sage_digital_products_sold_individually() in
							 * functions.php), so there is nothing to adjust — the
							 * design shows a static "Digital" label in place of the
							 * stepper. The real quantity still posts with the form.
							 */
							?>
							<span class="ws-cart__qty-box ws-cart__qty-box--static"><?php esc_html_e( 'Digital', 'white-sage' ); ?></span>
							<input type="hidden" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo esc_attr( $cart_item['quantity'] ); ?>" />
							<?php
						} else {
							if ( $_product->is_sold_individually() ) {
								$min_quantity = 1;
								$max_quantity = 1;
							} else {
								$min_quantity = 0;
								$max_quantity = $_product->get_max_purchase_quantity();
							}

							$product_quantity = woocommerce_quantity_input(
								array(
									'input_name'   => "cart[{$cart_item_key}][qty]",
									'input_value'  => $cart_item['quantity'],
									'max_value'    => $max_quantity,
									'min_value'    => $min_quantity,
									'product_name' => $product_name,
									'classes'      => array( 'input-text', 'qty', 'text', 'ws-cart__qty-box' ),
								),
								$_product,
								false
							);

							echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</div>

					<div class="ws-cart__cell ws-cart__cell--total product-subtotal">
						<span class="ws-cart__line-total">
							<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span class="product-remove">
							<a
								href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>"
								class="ws-cart__remove remove"
								role="button"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from cart', 'woocommerce' ), wp_strip_all_tags( $product_name ) ) ); ?>"
								data-product_id="<?php echo esc_attr( $product_id ); ?>"
								data-product_sku="<?php echo esc_attr( $_product->get_sku() ); ?>"
							><?php white_sage_icon( 'remove' ); ?></a>
						</span>
					</div>

				</div>
				<?php
			}
			?>

			<?php do_action( 'woocommerce_cart_contents' ); ?>
			<?php do_action( 'woocommerce_after_cart_contents' ); ?>

		</div><!-- .ws-cart__list -->

		<div class="ws-cart__actions">
			<a class="ws-cart__continue" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<?php echo esc_html_x( '← Continue Browsing', 'cart back link', 'white-sage' ); ?>
			</a>

			<a class="ws-cart__clear" href="<?php echo esc_url( white_sage_cart_clear_url() ); ?>">
				<?php esc_html_e( 'Clear Cart', 'white-sage' ); ?>
			</a>
		</div>

		<?php
		/*
		 * cart.js needs this button to exist: it disables it on load, re-enables it
		 * when a quantity changes, and reads it back on submit. The design has no
		 * visible "Update cart" control, so it is kept off-screen and clicked for
		 * the customer by cart.js in assets/js/cart.js when a quantity changes.
		 */
		?>
		<button type="submit" class="ws-cart__update screen-reader-text" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>

		<?php do_action( 'woocommerce_cart_actions' ); ?>
		<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>

	</div><!-- .ws-cart__items -->

	<div class="ws-cart__aside">
		<?php
			/**
			 * Cart collaterals hook.
			 *
			 * @hooked woocommerce_cart_totals - 10
			 *
			 * Cross-sells are unhooked in functions.php — the design has no
			 * "You may also like" rail on the cart.
			 */
			do_action( 'woocommerce_cart_collaterals' );
		?>
	</div>

	<?php do_action( 'woocommerce_after_cart_table' ); ?>

</form>

<?php do_action( 'woocommerce_after_cart' ); ?>
