<?php
/**
 * Product card — White Sage.
 *
 * Rebuilt from the Figma "Shop" frame (node 2:2910). Replaces WooCommerce's
 * default loop item wholesale: image with badge and corner glyph, then a
 * content block of category / type, title, subtitle, gold rule, description,
 * and a price + call-to-action footer.
 *
 * The whole card is clickable via a stretched link on the title rather than
 * wrapping everything in an <a>, because the footer contains a real add-to-cart
 * control and nested anchors are invalid HTML that browsers silently unnest.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$ws_id      = $product->get_id();
$ws_digital = white_sage_is_digital_product( $product ) || white_sage_product_children_are_digital( $product );
$ws_tag     = white_sage_cart_item_eyebrow( [ 'product_id' => $ws_id ] );
$ws_sub     = function_exists( 'get_field' ) ? (string) get_field( 'product_subtitle', $ws_id ) : '';
$ws_badge   = white_sage_product_badge( $product );

// Filter tabs match on this; every card carries its category slugs.
$ws_terms = wp_get_post_terms( $ws_id, 'product_cat', [ 'fields' => 'slugs' ] );
$ws_terms = is_wp_error( $ws_terms ) ? [] : $ws_terms;
?>
<li <?php wc_product_class( 'ws-card', $product ); ?> data-categories="<?php echo esc_attr( implode( ' ', $ws_terms ) ); ?>">

	<div class="ws-card__media">
		<?php echo woocommerce_get_product_thumbnail( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span class="ws-card__scrim" aria-hidden="true"></span>

		<?php if ( $ws_badge ) : ?>
			<span class="ws-card__badge"><?php echo esc_html( $ws_badge ); ?></span>
		<?php endif; ?>

		<span class="ws-card__glyph" aria-hidden="true"><?php white_sage_icon( $ws_digital ? 'download' : 'bag' ); ?></span>
	</div>

	<div class="ws-card__body">

		<p class="ws-card__meta">
			<?php if ( $ws_tag ) : ?>
				<span class="ws-card__tag"><?php echo esc_html( $ws_tag ); ?></span>
			<?php endif; ?>
			<span class="ws-card__type"><?php echo esc_html( $ws_digital ? __( 'Digital', 'white-sage' ) : __( 'Physical', 'white-sage' ) ); ?></span>
		</p>

		<h3 class="ws-card__title">
			<a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo esc_html( get_the_title() ); ?></a>
		</h3>

		<?php if ( $ws_sub ) : ?>
			<p class="ws-card__subtitle"><?php echo esc_html( $ws_sub ); ?></p>
		<?php endif; ?>

		<span class="ws-card__rule" aria-hidden="true"></span>

		<div class="ws-card__excerpt"><?php echo wp_kses_post( $product->get_short_description() ); ?></div>

		<div class="ws-card__footer">
			<span class="ws-card__pricing">
				<span class="ws-card__price"><?php echo wp_kses_post( white_sage_product_price_label( $product ) ); ?></span>
				<span class="ws-card__availability"><?php echo esc_html( white_sage_product_availability( $product ) ); ?></span>
			</span>

			<?php
			/*
			 * Core's loop button, so AJAX add-to-cart and the "View cart" swap keep
			 * working. Its wording is remapped per product state in
			 * white_sage_loop_add_to_cart_text() to match the design.
			 */
			woocommerce_template_loop_add_to_cart();
			?>
		</div>
	</div>
</li>
