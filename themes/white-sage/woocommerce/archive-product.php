<?php
/**
 * Shop archive — White Sage.
 *
 * The "Everything in the Sanctum" band from the Figma "Shop" frame
 * (node 2:2885): eyebrow, heading, category filter, hairline, and the product
 * grid built from woocommerce/content-product.php.
 *
 * Every product renders into the HTML and the filter hides cards client-side
 * (assets/js/shop.js). With six products and no pagination in the design that
 * is instant, keeps the whole catalogue indexable, and shows everything if
 * JavaScript never arrives. Revisit if the catalogue outgrows one page.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WhiteSage
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

do_action( 'woocommerce_before_main_content' );

$ws_filters = white_sage_shop_filters();
$ws_hero_bg = white_sage_shop_hero_image();
?>

<section class="ws-hero"<?php echo $ws_hero_bg ? ' style="--ws-hero-image:url(' . esc_url( $ws_hero_bg ) . ')"' : ''; ?>>
	<span class="ws-hero__scrim" aria-hidden="true"></span>
	<span class="ws-hero__wash" aria-hidden="true"></span>

	<div class="ws-hero__inner">
		<p class="ws-hero__eyebrow"><?php esc_html_e( 'The Sanctum', 'white-sage' ); ?></p>

		<span class="ws-hero__ornament" aria-hidden="true">
			<span class="ws-hero__ornament-rule"></span>
			<?php white_sage_icon( 'star' ); ?>
			<span class="ws-hero__ornament-rule"></span>
		</span>

		<h1 class="ws-hero__title">
			<?php echo wp_kses_post( white_sage_split_display_title( __( 'Sacred Objects & Guides', 'white-sage' ) ) ); ?>
		</h1>

		<p class="ws-hero__lede"><?php esc_html_e( 'Tools for the journey inward. Each one chosen, created, or channeled with care.', 'white-sage' ); ?></p>
	</div>

	<span class="ws-hero__scroll" aria-hidden="true"><?php white_sage_icon( 'chevron-down' ); ?></span>
</section>

<?php white_sage_render_featured_band(); ?>

<section class="ws-shop">
	<div class="ws-shop__inner">

		<div class="ws-shop__head">
			<div class="ws-shop__heading">
				<p class="ws-shop__eyebrow"><?php esc_html_e( 'The Full Collection', 'white-sage' ); ?></p>
				<h2 class="ws-shop__title"><?php esc_html_e( 'Everything in the Sanctum', 'white-sage' ); ?></h2>
			</div>

			<?php if ( count( $ws_filters ) > 1 ) : ?>
				<div class="ws-shop__filters" role="tablist" aria-label="<?php esc_attr_e( 'Filter products by category', 'white-sage' ); ?>">
					<?php foreach ( $ws_filters as $ws_slug => $ws_label ) : ?>
						<button
							type="button"
							class="ws-shop__filter"
							role="tab"
							data-filter="<?php echo esc_attr( $ws_slug ); ?>"
							aria-selected="<?php echo 'all' === $ws_slug ? 'true' : 'false'; ?>"
						><?php echo esc_html( $ws_label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<span class="ws-shop__rule" aria-hidden="true"></span>

		<?php if ( woocommerce_product_loop() ) : ?>

			<?php woocommerce_product_loop_start(); ?>

			<?php
			while ( have_posts() ) {
				the_post();
				do_action( 'woocommerce_shop_loop' );
				wc_get_template_part( 'content', 'product' );
			}
			?>

			<?php woocommerce_product_loop_end(); ?>

			<p class="ws-shop__empty" hidden data-ws-empty>
				<?php esc_html_e( 'Nothing in this part of the collection yet.', 'white-sage' ); ?>
			</p>

		<?php else : ?>
			<p class="ws-shop__empty"><?php esc_html_e( 'The Sanctum is being restocked. Please look again soon.', 'white-sage' ); ?></p>
		<?php endif; ?>

	</div>
</section>

<?php white_sage_render_assurance_band(); ?>
<?php white_sage_render_quote_band(); ?>

<?php
do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );
