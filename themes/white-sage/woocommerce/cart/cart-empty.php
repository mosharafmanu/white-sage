<?php
/**
 * Empty cart — White Sage.
 *
 * Figma has no empty-cart frame (the file only designs "Full Cart", node
 * 3:3937), so this state is composed from the same type ramp and tokens as the
 * rest of the cart rather than invented from scratch: Libre Baskerville line,
 * Lato support copy, and the bordered gold link used elsewhere for secondary
 * actions.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' );
?>

<div class="ws-cart-empty">
	<p class="ws-cart-empty__title"><?php esc_html_e( 'Your cart is empty', 'white-sage' ); ?></p>
	<p class="ws-cart-empty__text"><?php esc_html_e( 'Nothing has been gathered yet. The Sanctum is open whenever you are ready.', 'white-sage' ); ?></p>

	<?php if ( wc_get_page_id( 'shop' ) > 0 ) : ?>
		<a class="ws-cart-empty__link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
			<?php esc_html_e( 'Browse The Sanctum', 'white-sage' ); ?>
		</a>
	<?php endif; ?>
</div>
