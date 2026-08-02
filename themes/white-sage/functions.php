<?php
/**
 * White Sage — theme functions.
 *
 * Page building lives in Elementor / Elementor Pro. This file only carries
 * the site-wide plumbing that isn't Elementor's job: asset loading, image
 * pipeline, and a couple of small performance/UX tweaks ported over from
 * the mosharaf-core ACF theme. Custom on-canvas widgets live in the
 * "Mosharaf Elementor Widgets" plugin instead of here.
 *
 * @package WhiteSage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WHITE_SAGE_THEME_VERSION' ) ) {
	define( 'WHITE_SAGE_THEME_VERSION', '1.1.3' );
}

// ─────────────────────────────────────────────────────────────────
// STYLES
// ─────────────────────────────────────────────────────────────────

function white_sage_enqueue_styles() {
	wp_enqueue_style(
		'hello-elementor-parent-style',
		get_template_directory_uri() . '/style.css',
		[],
		HELLO_ELEMENTOR_VERSION
	);

	wp_enqueue_style(
		'white-sage-style',
		get_stylesheet_directory_uri() . '/style.css',
		[ 'hello-elementor-parent-style' ],
		WHITE_SAGE_THEME_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'white_sage_enqueue_styles' );


// ─────────────────────────────────────────────────────────────────
// IMAGE PIPELINE
// Custom sizes used by the responsive-picture widget's srcset, WP's
// default in-between sizes turned off so the media library doesn't
// generate copies nothing links to, and a wider max srcset width.
// ─────────────────────────────────────────────────────────────────

add_action( 'after_setup_theme', 'white_sage_register_image_sizes' );
function white_sage_register_image_sizes() {
	add_image_size( 'mc-300', 300, 9999, false );
	add_image_size( 'mc-600', 600, 9999, false );
	add_image_size( 'mc-900', 900, 9999, false );
	add_image_size( 'mc-1200', 1200, 9999, false );
	add_image_size( 'mc-1600', 1600, 9999, false );
}

add_filter( 'intermediate_image_sizes_advanced', function ( $sizes ) {
	unset( $sizes['medium'] );
	unset( $sizes['medium_large'] );
	unset( $sizes['large'] );
	unset( $sizes['1536x1536'] );
	unset( $sizes['2048x2048'] );
	return $sizes;
} );

add_filter( 'max_srcset_image_width', function () {
	return 3840;
} );

add_filter( 'mime_types', function ( $mimes ) {
	$mimes['webp'] = 'image/webp';
	return $mimes;
} );


// ─────────────────────────────────────────────────────────────────
// PERFORMANCE
// Move jQuery to the footer so it stops blocking the first paint.
// Elementor's own front-end scripts already load in the footer, so
// dependency order is preserved. Skips admin + the Elementor editor.
// ─────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) {
		return;
	}

	// Never move jQuery in the Elementor editor/preview — it depends on
	// jQuery being available synchronously in the head.
	if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
		return;
	}

	$scripts = wp_scripts();
	foreach ( [ 'jquery', 'jquery-core', 'jquery-migrate' ] as $handle ) {
		if ( isset( $scripts->registered[ $handle ] ) ) {
			$scripts->add_data( $handle, 'group', 1 );
		}
	}
}, 100 );


// ─────────────────────────────────────────────────────────────────
// CONTACT FORM 7 — load its CSS/JS only where a form renders, and
// swap the submit <input> for a <button> so it can carry an icon.
// No-ops entirely while CF7 isn't installed.
// ─────────────────────────────────────────────────────────────────

add_filter( 'wpcf7_load_js', 'white_sage_cf7_conditional_assets' );
add_filter( 'wpcf7_load_css', 'white_sage_cf7_conditional_assets' );
function white_sage_cf7_conditional_assets( $load ) {
	$queried = get_queried_object();
	if ( $queried instanceof WP_Post && has_shortcode( (string) $queried->post_content, 'contact-form-7' ) ) {
		return $load;
	}
	return apply_filters( 'white_sage_page_needs_contact_form', false ) ? $load : false;
}

add_filter( 'wpcf7_form_elements', 'white_sage_cf7_submit_button' );
function white_sage_cf7_submit_button( $html ) {
	if ( false === strpos( $html, 'type="submit"' ) ) {
		return $html;
	}

	return preg_replace_callback(
		'/<input\b([^>]*?)\/?>/i',
		function ( $matches ) {
			$attrs = $matches[1];

			if ( ! preg_match( '/type\s*=\s*["\']submit["\']/i', $attrs ) ) {
				return $matches[0];
			}

			$label = '';
			if ( preg_match( '/value\s*=\s*["\'](.*?)["\']/i', $attrs, $value_match ) ) {
				$label = $value_match[1];
			}

			$attrs = preg_replace( '/\s*type\s*=\s*["\'][^"\']*["\']/i', '', $attrs );
			$attrs = preg_replace( '/\s*value\s*=\s*["\'][^"\']*["\']/i', '', $attrs );

			return '<button type="submit"' . $attrs . '>'
				. '<span class="wpcf7-submit__text">' . esc_html( $label ) . '</span>'
				. '</button>';
		},
		$html
	);
}


// ─────────────────────────────────────────────────────────────────
// PRODUCT DETAILS (ACF)
// Registered in code (not the ACF UI) so it ships with the theme.
// Adds the fields the Shop/Product Details Figma designs need that
// WooCommerce has no native equivalent for — everything else (specs,
// format, availability copy) is covered by product attributes.
// ─────────────────────────────────────────────────────────────────

add_action( 'acf/init', 'white_sage_register_product_fields' );
function white_sage_register_product_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group( [
		'key'      => 'group_product_details',
		'title'    => 'Product Details',
		'fields'   => [
			[
				'key'          => 'field_product_subtitle',
				'label'        => 'Subtitle',
				'name'         => 'product_subtitle',
				'type'         => 'text',
				'instructions' => 'Short tagline shown under the product title, e.g. "A Simple Guide To Manifesting Your Dreams".',
			],
			[
				'key'          => 'field_specification_label',
				'label'        => 'Specification Label',
				'name'         => 'specification_label',
				'type'         => 'text',
				'instructions' => 'Details & Specifications accordion label, e.g. "Digital Delivery" or "Materials".',
			],
			[
				'key'          => 'field_specification_text',
				'label'        => 'Specification Text',
				'name'         => 'specification_text',
				'type'         => 'textarea',
				'rows'         => 3,
				'instructions' => 'Details & Specifications accordion body text.',
			],
		],
		'location' => [
			[
				[
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'product',
				],
			],
		],
	] );
}


// ─────────────────────────────────────────────────────────────────
// "Buy Now" replaces WooCommerce's default "Add to cart" copy on the
// single product template, matching the Figma design's wording.
// ─────────────────────────────────────────────────────────────────

add_filter( 'woocommerce_price_trim_zeros', '__return_true' );

// Gallery thumbnails render at ~188px CSS width on the Single Product
// template, but WooCommerce's default gallery_thumbnail size is only
// 100x100 — a 1.88x upscale, which is what caused the visible blur.
// Request a size closer to (or above, for retina) the actual rendered
// size instead; wp_get_attachment_image_src() caps at the original's
// real dimensions automatically if it's smaller than this.
add_filter( 'woocommerce_gallery_thumbnail_size', function () {
	return [ 400, 400 ];
} );

add_filter( 'woocommerce_product_single_add_to_cart_text', function () {
	return 'Buy Now';
} );
add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) {
	return is_product() ? 'Buy Now' : $text;
}, 10, 2 );


/**
 * Cache-busting version for a theme asset: the file's modification time, so an
 * edited stylesheet or script is never served from a stale browser cache while
 * the theme version stays put.
 *
 * @param string $relative Path relative to the theme root, e.g. assets/css/shop.css.
 * @return string
 */
function white_sage_asset_version( $relative ) {
	$path = get_stylesheet_directory() . '/' . ltrim( $relative, '/' );

	return file_exists( $path ) ? (string) filemtime( $path ) : WHITE_SAGE_THEME_VERSION;
}

// ─────────────────────────────────────────────────────────────────
// SIDE CART DRAWER
// Figma "Side Cart Open" (node 3:3879). Sitewide: the cart icon lives in the
// header on every page, so the drawer has to be available on every page too.
// It opens on the icon, and opens itself whenever something is added — via
// WooCommerce's AJAX event where there is one, and via a session flag on the
// next page load where the add was an ordinary form POST (the single product
// Buy Now button). It never auto-opens on Cart or Checkout, where the customer
// is already looking at the same information.
// ─────────────────────────────────────────────────────────────────

/**
 * Let the theme's mini-cart template win.
 *
 * Elementor Pro's WooCommerce module registers its own template path for its
 * Menu Cart widget, and that path resolves ahead of the child theme — so
 * woocommerce/cart/mini-cart.php here was silently ignored. Scoped to this one
 * template so Elementor Pro keeps its own copies of everything else.
 *
 * @param string $template      Resolved path.
 * @param string $template_name Template name.
 * @return string
 */
add_filter( 'woocommerce_locate_template', 'white_sage_prefer_theme_mini_cart', 999, 2 );
function white_sage_prefer_theme_mini_cart( $template, $template_name ) {
	if ( 'cart/mini-cart.php' !== $template_name ) {
		return $template;
	}

	$theme_template = get_stylesheet_directory() . '/woocommerce/' . $template_name;

	return file_exists( $theme_template ) ? $theme_template : $template;
}

add_action( 'wp_enqueue_scripts', 'white_sage_cart_drawer_assets', 20 );
function white_sage_cart_drawer_assets() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}

	wp_enqueue_style(
		'white-sage-cart-drawer',
		get_stylesheet_directory_uri() . '/assets/css/cart-drawer.css',
		[ 'white-sage-style' ],
		white_sage_asset_version( 'assets/css/cart-drawer.css' )
	);

	wp_enqueue_script(
		'white-sage-cart-drawer',
		get_stylesheet_directory_uri() . '/assets/js/cart-drawer.js',
		[ 'jquery' ],
		white_sage_asset_version( 'assets/js/cart-drawer.js' ),
		true
	);

	// wc-cart-fragments keeps the drawer and the badge in step after an AJAX
	// add; it is not loaded on every page by default.
	wp_enqueue_script( 'wc-cart-fragments' );
}

/**
 * Count badge on the header cart icon. Rendered as its own element so it can be
 * swapped by a cart fragment.
 *
 * @return string
 */
function white_sage_cart_count_badge() {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;

	return sprintf(
		'<span class="ws-cart-count%s" data-count="%d">%d</span>',
		$count ? '' : ' ws-cart-count--empty',
		$count,
		$count
	);
}

/**
 * Keep the drawer body, its header count, the subtotal and the header badge in
 * step after any AJAX cart change.
 *
 * @param array $fragments Fragments.
 * @return array
 */
add_filter( 'woocommerce_add_to_cart_fragments', 'white_sage_cart_fragments' );
function white_sage_cart_fragments( $fragments ) {
	$count = WC()->cart->get_cart_contents_count();

	ob_start();
	woocommerce_mini_cart();
	$fragments['.ws-drawer__items'] = ob_get_clean();

	$fragments['.ws-cart-count']      = white_sage_cart_count_badge();
	$fragments['.ws-drawer__count']   = '<span class="ws-drawer__count">' . esc_html( sprintf( _n( '%d item', '%d items', $count, 'white-sage' ), $count ) ) . '</span>';
	$fragments['.ws-drawer__total']   = '<span class="ws-drawer__total">' . wp_kses_post( WC()->cart->get_cart_subtotal() ) . '</span>';

	return $fragments;
}

/**
 * Remember a non-AJAX add so the drawer can open itself once on the next load.
 * The single product Buy Now button is an ordinary form POST, so there is no
 * added_to_cart event to listen for.
 */
add_action( 'woocommerce_add_to_cart', 'white_sage_flag_cart_addition', 10 );
function white_sage_flag_cart_addition() {
	if ( wp_doing_ajax() || ! WC()->session ) {
		return;
	}

	WC()->session->set( 'ws_open_drawer', true );
}

/**
 * Render the drawer once, in the footer of every page.
 */
add_action( 'wp_footer', 'white_sage_render_cart_drawer' );
function white_sage_render_cart_drawer() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	$suppress = is_cart() || is_checkout();
	$autoopen = false;

	if ( WC()->session && WC()->session->get( 'ws_open_drawer' ) ) {
		WC()->session->set( 'ws_open_drawer', false );
		$autoopen = ! $suppress;
	}

	$count = WC()->cart->get_cart_contents_count();
	?>
	<div
		class="ws-drawer-root"
		data-ws-drawer
		<?php echo $suppress ? 'data-ws-no-autoopen="1"' : ''; ?>
		<?php echo $autoopen ? 'data-ws-open-now="1"' : ''; ?>
	>
		<div class="ws-drawer__scrim" data-ws-drawer-close hidden></div>

		<aside class="ws-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Your cart', 'white-sage' ); ?>" aria-hidden="true" hidden>

			<header class="ws-drawer__head">
				<span class="ws-drawer__heading">
					<span class="ws-drawer__eyebrow-title"><?php esc_html_e( 'Your Sanctum', 'white-sage' ); ?></span>
					<span class="ws-drawer__count"><?php echo esc_html( sprintf( _n( '%d item', '%d items', $count, 'white-sage' ), $count ) ); ?></span>
				</span>

				<button type="button" class="ws-drawer__close" data-ws-drawer-close aria-label="<?php esc_attr_e( 'Close cart', 'white-sage' ); ?>">
					<?php white_sage_icon( 'close' ); ?>
				</button>
			</header>

			<div class="ws-drawer__body">
				<?php woocommerce_mini_cart(); ?>
			</div>

			<footer class="ws-drawer__foot">
				<span class="ws-drawer__subtotal">
					<span class="ws-drawer__subtotal-label"><?php esc_html_e( 'Subtotal', 'white-sage' ); ?></span>
					<span class="ws-drawer__total"><?php echo wp_kses_post( WC()->cart->get_cart_subtotal() ); ?></span>
				</span>

				<p class="ws-drawer__note"><?php esc_html_e( 'Shipping & taxes calculated at checkout.', 'white-sage' ); ?></p>

				<a class="ws-drawer__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Proceed to Checkout', 'white-sage' ); ?></a>
				<a class="ws-drawer__view" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View Full Cart', 'white-sage' ); ?></a>
			</footer>
		</aside>
	</div>
	<?php
}

// ─────────────────────────────────────────────────────────────────
// SHOP ARCHIVE
// Built from the Figma "Shop" frame (node 2:2819). The product card is
// woocommerce/content-product.php; these are the helpers it needs plus the
// wording rules that make core's loop button say what the design says.
// ─────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'white_sage_shop_assets', 20 );
function white_sage_shop_assets() {
	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return;
	}

	wp_enqueue_style(
		'white-sage-shop',
		get_stylesheet_directory_uri() . '/assets/css/shop.css',
		[ 'white-sage-style' ],
		white_sage_asset_version( 'assets/css/shop.css' )
	);

	wp_enqueue_script(
		'white-sage-shop',
		get_stylesheet_directory_uri() . '/assets/js/shop.js',
		[],
		white_sage_asset_version( 'assets/js/shop.js' ),
		true
	);
}

/**
 * Figma sets the second half of a display title in italic ("Follow The Yellow" /
 * "Brick Road"). Splitting on the word midpoint reproduces that exactly for the
 * featured product and degrades sensibly for any other title.
 *
 * @param string $title Title.
 * @return string Safe HTML with an <em> on the second half.
 */
function white_sage_split_display_title( $title ) {
	$words = preg_split( '/\s+/', trim( $title ) );

	if ( count( $words ) < 2 ) {
		return esc_html( $title );
	}

	$break = (int) ceil( count( $words ) / 2 );

	return esc_html( implode( ' ', array_slice( $words, 0, $break ) ) )
		. '<em>' . esc_html( implode( ' ', array_slice( $words, $break ) ) ) . '</em>';
}

/**
 * The featured-product band (Figma node 2:2826). Renders whichever product
 * carries WooCommerce's Featured flag, and nothing at all if none does.
 */
function white_sage_render_featured_band() {
	$ids = wc_get_featured_product_ids();

	if ( empty( $ids ) ) {
		return;
	}

	$product = wc_get_product( reset( $ids ) );

	if ( ! $product || ! $product->is_visible() ) {
		return;
	}

	$id       = $product->get_id();
	$digital  = white_sage_is_digital_product( $product ) || white_sage_product_children_are_digital( $product );
	$tag      = white_sage_cart_item_eyebrow( [ 'product_id' => $id ] );
	$subtitle = function_exists( 'get_field' ) ? (string) get_field( 'product_subtitle', $id ) : '';
	?>
	<section class="ws-featured">
		<div class="ws-featured__inner">

			<a class="ws-featured__media" href="<?php echo esc_url( get_permalink( $id ) ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo $product->get_image( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>

			<div class="ws-featured__body">
				<p class="ws-featured__eyebrow">
					<?php
					printf(
						/* translators: %s: product category, e.g. "Digital Guide" */
						esc_html__( 'Featured · %s', 'white-sage' ),
						esc_html( $tag ? $tag : ( $digital ? __( 'Digital', 'white-sage' ) : __( 'Sacred Object', 'white-sage' ) ) )
					);
					?>
				</p>

				<span class="ws-featured__rule" aria-hidden="true"></span>

				<h2 class="ws-featured__title">
					<a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo wp_kses_post( white_sage_split_display_title( get_the_title( $id ) ) ); ?></a>
				</h2>

				<?php if ( $subtitle ) : ?>
					<p class="ws-featured__subtitle"><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>

				<div class="ws-featured__copy"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>

				<div class="ws-featured__meta">
					<span class="ws-featured__investment">
						<span class="ws-featured__investment-label"><?php esc_html_e( 'Investment', 'white-sage' ); ?></span>
						<span class="ws-featured__price"><?php echo wp_kses_post( white_sage_product_price_label( $product ) ); ?></span>
					</span>
					<span class="ws-featured__terms">
						<?php foreach ( explode( '·', white_sage_product_availability( $product ) ) as $line ) : ?>
							<span><?php echo esc_html( trim( $line ) ); ?></span>
						<?php endforeach; ?>
					</span>
				</div>

				<a class="ws-featured__cta" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
					<?php white_sage_icon( 'download-dark' ); ?>
					<span><?php echo esc_html( white_sage_loop_add_to_cart_text( '', $product ) ); ?></span>
				</a>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Background for the Shop hero. Stored as a theme mod so it can be swapped
 * without touching a template; falls back to the image uploaded with the build.
 *
 * @return string URL or empty string.
 */
function white_sage_shop_hero_image() {
	$id = (int) get_theme_mod( 'white_sage_shop_hero_id', 0 );

	if ( ! $id ) {
		$found = get_posts( [ 'post_type' => 'attachment', 'name' => 'shop-hero-sanctum', 'numberposts' => 1, 'post_status' => 'any' ] );
		$id    = $found ? $found[0]->ID : 0;
	}

	return $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
}

/**
 * The three reassurance columns (Figma node 2:3150). Copy is verbatim from the
 * design; the array is filterable so it can be edited without a template change.
 */
function white_sage_render_assurance_band() {
	$columns = apply_filters(
		'white_sage_shop_assurances',
		[
			[
				'icon'  => 'download-lg',
				'title' => __( 'Digital Delivery', 'white-sage' ),
				'text'  => __( 'All digital downloads arrive in your inbox instantly upon purchase. No waiting, no shipping. Yours to return to again and again.', 'white-sage' ),
			],
			[
				'icon'  => 'star',
				'title' => __( 'Carefully Curated', 'white-sage' ),
				'text'  => __( 'Nothing in this collection was made quickly. Each piece was created, held, and refined until it carried the full weight of its intention.', 'white-sage' ),
			],
			[
				'icon'  => 'box-lg',
				'title' => __( 'Sacred Returns', 'white-sage' ),
				'text'  => __( 'If something you receive does not serve you, reach out within 14 days. Shannon stands behind every offering with a full refund.', 'white-sage' ),
			],
		]
	);

	if ( empty( $columns ) ) {
		return;
	}
	?>
	<section class="ws-assurance">
		<div class="ws-assurance__inner">
			<?php foreach ( $columns as $column ) : ?>
				<div class="ws-assurance__col">
					<span class="ws-assurance__icon ws-assurance__icon--<?php echo esc_attr( $column['icon'] ); ?>"><?php white_sage_icon( $column['icon'] ); ?></span>
					<p class="ws-assurance__title"><?php echo esc_html( $column['title'] ); ?></p>
					<span class="ws-assurance__rule" aria-hidden="true"></span>
					<p class="ws-assurance__text"><?php echo esc_html( $column['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * The closing quote band (Figma node 2:3204).
 */
function white_sage_render_quote_band() {
	$links = apply_filters(
		'white_sage_shop_quote_links',
		[
			__( 'Soul Path Reading', 'white-sage' )  => '',
			__( 'Signature Program', 'white-sage' )  => '',
			__( 'The Inner Library', 'white-sage' )  => '',
		]
	);
	?>
	<section class="ws-quote">
		<div class="ws-quote__inner">
			<p class="ws-quote__ornament" aria-hidden="true">&#10086;</p>

			<blockquote class="ws-quote__text">
				<?php echo esc_html_x( '“Everything in this collection exists to help you remember one thing: you already have what you are looking for.”', 'shop quote', 'white-sage' ); ?>
			</blockquote>

			<p class="ws-quote__attribution"><?php echo esc_html_x( '— Shannon DiMichele', 'quote attribution', 'white-sage' ); ?></p>

			<span class="ws-quote__rule" aria-hidden="true"></span>

			<?php if ( $links ) : ?>
				<p class="ws-quote__links">
					<?php foreach ( $links as $label => $url ) : ?>
						<?php if ( $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Tabs above the grid: "All" plus every product category that actually has
 * something in it, so an empty category never renders a dead tab.
 *
 * @return array slug => label
 */
function white_sage_shop_filters() {
	$filters = [ 'all' => __( 'All', 'white-sage' ) ];

	$terms = get_terms(
		[
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		]
	);

	if ( is_wp_error( $terms ) ) {
		return $filters;
	}

	foreach ( $terms as $term ) {
		$filters[ $term->slug ] = $term->name;
	}

	return $filters;
}

/**
 * A variable product's parent is neither virtual nor downloadable even when
 * every variation is, so "is this a digital product" has to look at the
 * children too.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function white_sage_product_children_are_digital( $product ) {
	if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
		return false;
	}

	foreach ( $product->get_children() as $child_id ) {
		$child = wc_get_product( $child_id );
		if ( $child && ! white_sage_is_digital_product( $child ) ) {
			return false;
		}
	}

	return (bool) $product->get_children();
}

/**
 * Corner badge over the card image: "Free" or "Sold Out", otherwise nothing.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function white_sage_product_badge( $product ) {
	if ( ! $product->is_in_stock() ) {
		return __( 'Sold Out', 'white-sage' );
	}

	if ( '' !== $product->get_price() && 0.0 === (float) $product->get_price() ) {
		return __( 'Free', 'white-sage' );
	}

	return '';
}

/**
 * Price as the card shows it — a free product reads "Free", not "$0".
 *
 * @param WC_Product $product Product.
 * @return string Safe HTML.
 */
function white_sage_product_price_label( $product ) {
	if ( '' !== $product->get_price() && 0.0 === (float) $product->get_price() ) {
		return esc_html__( 'Free', 'white-sage' );
	}

	return wp_kses_post( wc_price( wc_get_price_to_display( $product ) ) );
}

/**
 * The small line under the price. Same wording as the Single Product template.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function white_sage_product_availability( $product ) {
	if ( white_sage_is_digital_product( $product ) || white_sage_product_children_are_digital( $product ) ) {
		return ( '' !== $product->get_price() && 0.0 === (float) $product->get_price() )
			? __( 'Digital Download · No Cost', 'white-sage' )
			: __( 'Digital Download · Instant Access', 'white-sage' );
	}

	return __( 'Physical · Ships within 3–5 business days', 'white-sage' );
}

/**
 * Card button wording, mapped to the four states the design draws.
 *
 * @param string     $text    Default text.
 * @param WC_Product $product Product.
 * @return string
 */
add_filter( 'woocommerce_product_add_to_cart_text', 'white_sage_loop_add_to_cart_text', 20, 2 );
function white_sage_loop_add_to_cart_text( $text, $product ) {
	if ( is_product() ) {
		return $text; // The single-product template sets its own wording.
	}

	if ( ! $product->is_in_stock() ) {
		return __( 'Sold Out', 'white-sage' );
	}

	$digital = white_sage_is_digital_product( $product ) || white_sage_product_children_are_digital( $product );

	if ( $digital ) {
		return ( '' !== $product->get_price() && 0.0 === (float) $product->get_price() )
			? __( 'Download Now', 'white-sage' )
			: __( 'Buy Now', 'white-sage' );
	}

	return __( 'Add to Cart', 'white-sage' );
}


// ─────────────────────────────────────────────────────────────────
// HEADER CLEARANCE
// The site header is position:fixed so it can sit over a full-bleed hero.
// That only works on pages designed with something behind it — every other
// page slides underneath, which is what happened on My Account and Privacy.
//
// So clearance is the DEFAULT: a page gets its content pushed below the header
// unless it is one of the designed templates that already accounts for it.
// A newly created page therefore can never end up under the header; a new hero
// page opts out by adding its ID to the white_sage_header_overlay_pages filter.
// ─────────────────────────────────────────────────────────────────

/**
 * Does this view lay its own content out behind the fixed header?
 *
 * @return bool
 */
function white_sage_header_overlays_content() {
	$overlay = is_front_page() || is_404();

	if ( function_exists( 'is_shop' ) ) {
		$overlay = $overlay
			|| is_shop() || is_product_taxonomy() || is_product()
			|| is_cart() || is_checkout();
	}

	if ( ! $overlay && is_page() ) {
		/**
		 * Pages built with a full-bleed hero behind the header. Add an ID here
		 * when a new hero page is designed — anything not listed stays safe.
		 *
		 * 101 Awaken, 103 Transform.
		 */
		$hero_pages = (array) apply_filters( 'white_sage_header_overlay_pages', [ 101, 103 ] );
		$overlay    = in_array( (int) get_queried_object_id(), array_map( 'intval', $hero_pages ), true );
	}

	return (bool) apply_filters( 'white_sage_header_overlay', $overlay );
}

add_filter( 'body_class', 'white_sage_header_body_class' );
function white_sage_header_body_class( $classes ) {
	$classes[] = white_sage_header_overlays_content() ? 'ws-header-overlay' : 'ws-header-offset';

	return $classes;
}


// ─────────────────────────────────────────────────────────────────
// WOOCOMMERCE DEFAULT STYLESHEETS
// Cart and Checkout are built from bespoke templates in woocommerce/ — every
// element on both pages is styled by assets/css/cart.css and checkout.css, so
// WooCommerce's own CSS contributes nothing there except conflicts. Several of
// its rules are effectively unbeatable from a stylesheet: `.woocommerce
// #payment #place_order { float: right }` carries two IDs, and `#payment`
// itself paints a translucent lavender wash over the whole payment block.
//
// Dropped on cart, checkout and the shop/category archives — all now fully
// bespoke. Single product, My Account and order-received still rely on
// WooCommerce's defaults and keep them until each gets its own design.
// ─────────────────────────────────────────────────────────────────

add_filter( 'woocommerce_enqueue_styles', 'white_sage_drop_woocommerce_styles' );
function white_sage_drop_woocommerce_styles( $styles ) {
	if ( ! function_exists( 'is_cart' ) ) {
		return $styles;
	}

	if ( is_cart()
		|| ( is_checkout() && ! is_order_received_page() )
		|| is_shop()
		|| is_product_taxonomy()
	) {
		unset( $styles['woocommerce-layout'], $styles['woocommerce-smallscreen'], $styles['woocommerce-general'] );
	}

	return $styles;
}


// ─────────────────────────────────────────────────────────────────
// CART PAGE
// The cart is built from the Figma "Full Cart" frame (node 3:3937) via
// template overrides in woocommerce/cart/. Everything here is the PHP side
// those templates need: asset loading, the two small helpers they call, and
// the Clear Cart endpoint (WooCommerce has no native one).
// ─────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'white_sage_cart_assets', 20 );
function white_sage_cart_assets() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}

	wp_enqueue_style(
		'white-sage-cart',
		get_stylesheet_directory_uri() . '/assets/css/cart.css',
		[ 'white-sage-style' ],
		white_sage_asset_version( 'assets/css/cart.css' )
	);

	wp_enqueue_script(
		'white-sage-cart',
		get_stylesheet_directory_uri() . '/assets/js/cart.js',
		[ 'jquery' ],
		white_sage_asset_version( 'assets/js/cart.js' ),
		true
	);
}

/**
 * A cart line is "digital" when the product a customer actually receives is
 * both virtual and downloadable. For a variable product that is the variation,
 * not the parent — the parent of "Follow The Yellow Brick Road" is neither,
 * while both of its PDF/EPUB variations are.
 *
 * @param WC_Product $product Product or variation.
 * @return bool
 */
function white_sage_is_digital_product( $product ) {
	return $product instanceof WC_Product && $product->is_virtual() && $product->is_downloadable();
}

/**
 * Small gold label above a cart line's title. Uses the product tag, the same
 * source the Single Product breadcrumb uses, so the wording stays consistent
 * across the site; falls back to the product category.
 *
 * @param array $cart_item Cart item.
 * @return string
 */
function white_sage_cart_item_eyebrow( $cart_item ) {
	$product_id = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;

	if ( ! $product_id ) {
		return '';
	}

	foreach ( [ 'product_tag', 'product_cat' ] as $taxonomy ) {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( $terms && ! is_wp_error( $terms ) ) {
			return $terms[0]->name;
		}
	}

	return '';
}

/**
 * The small grey line under a cart title, e.g. "Format: PDF".
 *
 * Not wc_get_formatted_cart_item_data(): that deliberately hides a variation
 * attribute when it already appears in the product name, and a variation's name
 * is "Follow The Yellow Brick Road - PDF", so it returns nothing here. The cart
 * shows the parent title instead, which means the attributes still need saying.
 *
 * @param array $cart_item Cart item.
 * @return string Plain text, already decoded; escape at the point of output.
 */
function white_sage_cart_item_meta( $cart_item ) {
	$parts = [];

	if ( isset( $cart_item['data'], $cart_item['variation'] )
		&& $cart_item['data'] instanceof WC_Product_Variation
		&& is_array( $cart_item['variation'] )
	) {
		foreach ( $cart_item['variation'] as $name => $value ) {
			if ( '' === $value ) {
				continue;
			}

			$taxonomy = wc_attribute_taxonomy_name( str_replace( 'attribute_pa_', '', urldecode( $name ) ) );

			if ( taxonomy_exists( $taxonomy ) ) {
				$term  = get_term_by( 'slug', $value, $taxonomy );
				$value = ( $term && ! is_wp_error( $term ) ) ? $term->name : $value;
				$label = wc_attribute_label( $taxonomy );
			} else {
				$label = wc_attribute_label( str_replace( 'attribute_', '', $name ), $cart_item['data'] );
			}

			$parts[] = $label . ': ' . $value;
		}
	}

	// Anything a third party adds (add-ons, gift notes, subscription terms).
	foreach ( (array) apply_filters( 'woocommerce_get_item_data', [], $cart_item ) as $extra ) {
		if ( ! empty( $extra['hidden'] ) ) {
			continue;
		}

		$key   = ! empty( $extra['key'] ) ? $extra['key'] : ( $extra['name'] ?? '' );
		$value = ! empty( $extra['display'] ) ? $extra['display'] : ( $extra['value'] ?? '' );
		$line  = trim( wp_strip_all_tags( $key . ': ' . $value ), ": \t\n\r\0\x0B" );

		if ( '' !== $line ) {
			$parts[] = $line;
		}
	}

	return implode( ' · ', $parts );
}

/**
 * Echo one of the icons exported from Figma.
 *
 * Inline rather than uploaded SVGs so they can inherit colour from CSS; the
 * site svg-support plugin also crashes on CLI-side SVG uploads.
 *
 * @param string $name Icon key.
 */
function white_sage_icon( $name ) {
	$icons = [
		// Figma node 3:4004 — remove cart item.
		'remove'     => '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M10.5 3.5L3.5 10.5" stroke="#EFE7D8" stroke-opacity="0.25" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.5 3.5L10.5 10.5" stroke="#EFE7D8" stroke-opacity="0.25" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 3:4247 — padlock beside "Secure Checkout" in the checkout header.
		'lock-small' => '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M9.5 5.5H2.5C1.94772 5.5 1.5 5.94772 1.5 6.5V10C1.5 10.5523 1.94772 11 2.5 11H9.5C10.0523 11 10.5 10.5523 10.5 10V6.5C10.5 5.94772 10.0523 5.5 9.5 5.5Z" stroke="#EFE7D8" stroke-opacity="0.3" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.5 5.5V3.5C3.5 2.83696 3.76339 2.20107 4.23223 1.73223C4.70107 1.26339 5.33696 1 6 1C6.66304 1 7.29893 1.26339 7.76777 1.73223C8.23661 2.20107 8.5 2.83696 8.5 3.5V5.5" stroke="#EFE7D8" stroke-opacity="0.3" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 3:3890 — close the cart drawer.
		'close'         => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M13.5 4.5L4.5 13.5" stroke="#EFE7D8" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.5 4.5L13.5 13.5" stroke="#EFE7D8" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:3289 — star ornament in the Shop hero rule.
		'star'          => '<svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M5 0L6.25 3.75L10 5L6.25 6.25L5 10L3.75 6.25L0 5L3.75 3.75L5 0Z" fill="#B59656"/></svg>',

		// Figma node 2:3303 — scroll cue at the foot of the Shop hero.
		'chevron-down'  => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M4.5 6.75L9 11.25L13.5 6.75" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:3156 — "Digital Delivery" column.
		'download-lg'   => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M15.75 11.25V14.25C15.75 14.6478 15.592 15.0294 15.3107 15.3107C15.0294 15.592 14.6478 15.75 14.25 15.75H3.75C3.35218 15.75 2.97064 15.592 2.68934 15.3107C2.40804 15.0294 2.25 14.6478 2.25 14.25V11.25" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.25 7.5L9 11.25L12.75 7.5" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 11.25V2.25" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:3188 — "Sacred Returns" column.
		'box-lg'        => '<svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M8.25 16.2975C8.47803 16.4292 8.7367 16.4985 9 16.4985C9.2633 16.4985 9.52197 16.4292 9.75 16.2975L15 13.2975C15.2278 13.166 15.417 12.9769 15.5487 12.7491C15.6803 12.5214 15.7497 12.263 15.75 12V6C15.7497 5.73696 15.6803 5.47861 15.5487 5.25087C15.417 5.02314 15.2278 4.83402 15 4.7025L9.75 1.7025C9.52197 1.57085 9.2633 1.50154 9 1.50154C8.7367 1.50154 8.47803 1.57085 8.25 1.7025L3 4.7025C2.7722 4.83402 2.58299 5.02314 2.45135 5.25087C2.31971 5.47861 2.25027 5.73696 2.25 6V12C2.25027 12.263 2.31971 12.5214 2.45135 12.7491C2.58299 12.9769 2.7722 13.166 3 13.2975L8.25 16.2975Z" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 16.5V9" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M2.4675 5.25L9 9L15.5325 5.25" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.625 3.2025L12.375 7.065" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:2871 — inside the featured band's gold Buy Now button.
		'download-dark' => '<svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M11.375 8.125V10.2917C11.375 10.579 11.2609 10.8545 11.0577 11.0577C10.8545 11.2609 10.579 11.375 10.2917 11.375H2.70833C2.42102 11.375 2.14547 11.2609 1.9423 11.0577C1.73914 10.8545 1.625 10.579 1.625 10.2917V8.125" stroke="#1A1A1A" stroke-width="1.08333" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.79167 5.41667L6.5 8.125L9.20833 5.41667" stroke="#1A1A1A" stroke-width="1.08333" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.5 8.125V1.625" stroke="#1A1A1A" stroke-width="1.08333" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:2956 — corner glyph on a digital product card.
		'download'   => '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M10.5 7.5V9.5C10.5 9.76522 10.3946 10.0196 10.2071 10.2071C10.0196 10.3946 9.76522 10.5 9.5 10.5H2.5C2.23478 10.5 1.98043 10.3946 1.79289 10.2071C1.60536 10.0196 1.5 9.76522 1.5 9.5V7.5" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.5 5L6 7.5L8.5 5" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 7.5V1.5" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 2:3063 — corner glyph on a physical product card.
		'bag'        => '<svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M5.5 10.865C5.65202 10.9528 5.82446 10.999 6 10.999C6.17554 10.999 6.34798 10.9528 6.5 10.865L10 8.865C10.1519 8.77732 10.278 8.65124 10.3658 8.49942C10.4535 8.34759 10.4998 8.17536 10.5 8V4C10.4998 3.82464 10.4535 3.6524 10.3658 3.50058C10.278 3.34876 10.1519 3.22268 10 3.135L6.5 1.135C6.34798 1.04723 6.17554 1.00103 6 1.00103C5.82446 1.00103 5.65202 1.04723 5.5 1.135L2 3.135C1.84813 3.22268 1.72199 3.34876 1.63423 3.50058C1.54647 3.6524 1.50018 3.82464 1.5 4V8C1.50018 8.17536 1.54647 8.34759 1.63423 8.49942C1.72199 8.65124 1.84813 8.77732 2 8.865L5.5 10.865Z" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 11V6" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M1.645 3.5L6 6L10.355 3.5" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.75 2.135L8.25 4.71" stroke="#B59656" stroke-opacity="0.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',

		// Figma node 3:4325 — padlock beside "Payment Method".
		'lock'       => '<svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M10.2917 5.95833H2.70833C2.11002 5.95833 1.625 6.44336 1.625 7.04167V10.8333C1.625 11.4316 2.11002 11.9167 2.70833 11.9167H10.2917C10.89 11.9167 11.375 11.4316 11.375 10.8333V7.04167C11.375 6.44336 10.89 5.95833 10.2917 5.95833Z" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.08333" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.79167 5.95833V3.79167C3.79167 3.07337 4.07701 2.3845 4.58492 1.87659C5.09283 1.36867 5.78171 1.08333 6.5 1.08333C7.21829 1.08333 7.90717 1.36867 8.41508 1.87659C8.92299 2.3845 9.20833 3.07337 9.20833 3.79167V5.95833" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.08333" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	];

	if ( isset( $icons[ $name ] ) ) {
		echo $icons[ $name ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Nonced URL behind the "Clear Cart" link. WooCommerce ships no such endpoint.
 *
 * @return string
 */
function white_sage_cart_clear_url() {
	return wp_nonce_url(
		add_query_arg( 'ws-empty-cart', '1', wc_get_cart_url() ),
		'ws_empty_cart',
		'ws_cart_nonce'
	);
}

add_action( 'wp_loaded', 'white_sage_handle_clear_cart', 20 );
function white_sage_handle_clear_cart() {
	if ( empty( $_GET['ws-empty-cart'] ) || empty( $_GET['ws_cart_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['ws_cart_nonce'] ) ), 'ws_empty_cart' ) ) {
		return;
	}

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	WC()->cart->empty_cart();
	wc_add_notice( __( 'Your cart has been cleared.', 'white-sage' ), 'notice' );

	wp_safe_redirect( wc_get_cart_url() );
	exit;
}

/**
 * Digital goods are sold individually — the cart shows a static "Digital" label
 * where a physical item gets a quantity stepper, matching the Figma design.
 * There is no reason to buy two copies of the same PDF.
 */
add_filter( 'woocommerce_is_sold_individually', 'white_sage_digital_products_sold_individually', 10, 2 );
function white_sage_digital_products_sold_individually( $sold_individually, $product ) {
	return white_sage_is_digital_product( $product ) ? true : $sold_individually;
}

add_action( 'init', function () {
	// The Shop archive design carries its own heading band; core's breadcrumb
	// would collide with the overlaid site header.
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

	// The design has no cross-sell rail on the cart.
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );

	// woocommerce/cart/cart-empty.php states this in the site's own voice, so
	// core's "Your cart is currently empty." notice would just say it twice.
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
} );


// ─────────────────────────────────────────────────────────────────
// CHECKOUT PAGE
// Built from the Figma "Checkout" frame (node 3:4226) via template
// overrides in woocommerce/checkout/. The design collects only name,
// email and phone; address fields are added back only when the cart
// actually contains something that has to be posted.
// ─────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'white_sage_checkout_assets', 20 );
function white_sage_checkout_assets() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
		return;
	}

	wp_enqueue_style(
		'white-sage-checkout',
		get_stylesheet_directory_uri() . '/assets/css/checkout.css',
		[ 'white-sage-style' ],
		white_sage_asset_version( 'assets/css/checkout.css' )
	);

	wp_enqueue_script(
		'white-sage-checkout',
		get_stylesheet_directory_uri() . '/assets/js/checkout.js',
		[ 'jquery', 'wc-checkout' ],
		white_sage_asset_version( 'assets/js/checkout.js' ),
		true
	);
}

/**
 * Which billing keys belong to the "Contact Information" step; everything else
 * billing renders in the address step. Kept in one place so form-billing.php
 * and the step counter agree.
 *
 * @return string[]
 */
function white_sage_checkout_contact_keys() {
	return [ 'billing_first_name', 'billing_email', 'billing_phone' ];
}

/**
 * Sequential step number for the checkout headings ("01", "02", …). The design
 * numbers its sections, but how many there are depends on the cart — an address
 * step only exists for physical goods — so they cannot be hardcoded.
 *
 * @param bool $peek Return the next number without consuming it.
 * @return string
 */
function white_sage_checkout_step( $peek = false ) {
	static $step = 0;

	if ( $peek ) {
		return str_pad( $step + 1, 2, '0', STR_PAD_LEFT );
	}

	$step++;
	return str_pad( $step, 2, '0', STR_PAD_LEFT );
}

/**
 * True when the order needs somewhere to be posted to.
 *
 * @return bool
 */
function white_sage_checkout_needs_address() {
	return function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping();
}

/**
 * Reduce the checkout to the fields the design actually draws.
 *
 * "Full Name" is billing_first_name relabelled — billing_last_name is dropped
 * from the form and reconstructed from it in
 * white_sage_checkout_split_full_name() so orders still carry both parts.
 */
add_filter( 'woocommerce_checkout_fields', 'white_sage_checkout_fields', 20 );
function white_sage_checkout_fields( $fields ) {
	$needs_address = white_sage_checkout_needs_address();

	$keep = white_sage_checkout_contact_keys();
	if ( $needs_address ) {
		$keep = array_merge(
			$keep,
			[ 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode' ]
		);
	}

	foreach ( array_keys( $fields['billing'] ) as $key ) {
		if ( ! in_array( $key, $keep, true ) ) {
			unset( $fields['billing'][ $key ] );
		}
	}

	// The design has one address block, so the separate shipping fieldset is unused.
	$fields['shipping'] = [];

	$fields['billing']['billing_first_name'] = array_merge(
		$fields['billing']['billing_first_name'] ?? [],
		[
			'label'       => __( 'Full Name', 'white-sage' ),
			'placeholder' => __( 'Your full name', 'white-sage' ),
			'required'    => true,
			'class'       => [ 'ws-field', 'ws-field--full' ],
			'priority'    => 10,
			'autocomplete' => 'name',
		]
	);

	$fields['billing']['billing_email'] = array_merge(
		$fields['billing']['billing_email'] ?? [],
		[
			'label'       => __( 'Email Address', 'white-sage' ),
			'placeholder' => 'you@email.com',
			'required'    => true,
			'class'       => [ 'ws-field', 'ws-field--full' ],
			'priority'    => 20,
		]
	);

	$fields['billing']['billing_phone'] = array_merge(
		$fields['billing']['billing_phone'] ?? [],
		[
			'label'       => __( 'Phone', 'white-sage' ), // core appends its own "(optional)"
			'placeholder' => '+1 (555) 000-0000',
			'required'    => false,
			'class'       => [ 'ws-field', 'ws-field--full' ],
			'priority'    => 30,
		]
	);

	if ( $needs_address ) {
		$widths = [
			'billing_country'   => 'ws-field--full',
			'billing_address_1' => 'ws-field--full',
			'billing_address_2' => 'ws-field--full',
			'billing_city'      => 'ws-field--half',
			'billing_state'     => 'ws-field--half',
			'billing_postcode'  => 'ws-field--half',
		];

		$priority = 40;
		foreach ( $widths as $key => $width ) {
			if ( ! isset( $fields['billing'][ $key ] ) ) {
				continue;
			}
			$fields['billing'][ $key ]['class']    = [ 'ws-field', $width ];
			$fields['billing'][ $key ]['priority'] = $priority;
			$priority += 10;
		}
	}

	return $fields;
}

/**
 * Rebuild billing_last_name from the single "Full Name" field.
 *
 * @param array $data Posted checkout data.
 * @return array
 */
add_filter( 'woocommerce_checkout_posted_data', 'white_sage_checkout_split_full_name' );
function white_sage_checkout_split_full_name( $data ) {
	if ( empty( $data['billing_first_name'] ) ) {
		return $data;
	}

	$parts = preg_split( '/\s+/', trim( (string) $data['billing_first_name'] ), 2 );

	$data['billing_first_name'] = $parts[0];
	$data['billing_last_name']  = isset( $parts[1] ) ? $parts[1] : '';

	return $data;
}

/**
 * With one address block and no "ship to a different address" toggle, the
 * billing address is the delivery address.
 */
add_filter( 'woocommerce_ship_to_billing_address_only', '__return_true' );

add_action( 'init', function () {
	// The design carries its own promo-code step, so core's "Have a coupon?"
	// toggle at the top of the page is redundant.
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

	// Same for core's privacy paragraph above the button — the design's own
	// footnote says it, and white_sage_checkout_terms_note() links it properly.
	remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20 );
} );

/**
 * Turn the design's "Simulate declined payment" link into a real declined
 * payment, so the failure path can be exercised without a live gateway.
 *
 * Fails closed by design: it can only ever add an error, never let an order
 * through. assets/js/checkout.js sets the hidden field the button targets.
 *
 * @param array    $data   Posted checkout data.
 * @param WP_Error $errors Checkout errors.
 */
add_action( 'woocommerce_after_checkout_validation', 'white_sage_simulate_declined_payment', 10, 2 );
function white_sage_simulate_declined_payment( $data, $errors ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before this runs.
	if ( empty( $_POST['ws_simulate_decline'] ) ) {
		return;
	}

	/*
	 * Show only the decline. A real gateway declines *after* validation passes,
	 * so stacking "Full Name is required" and "Invalid payment method" underneath
	 * it misrepresents what is being simulated. Clearing the other codes is safe:
	 * the error added below still blocks the order.
	 */
	foreach ( $errors->get_error_codes() as $code ) {
		$errors->remove( $code );
	}

	$errors->add(
		'ws_simulated_decline',
		__( 'Your payment was declined (simulated). No charge was attempted — this is the demo decline path.', 'white-sage' )
	);
}

/**
 * Core prefixes every billing label with "Billing" in validation messages
 * ("Billing Full Name is a required field"). This checkout presents those
 * fields as Contact Information and Shipping Address, so the prefix reads
 * wrong — rebuild the notice from the field's own label.
 *
 * @param string $notice      Default notice.
 * @param string $field_label Prefixed label.
 * @param string $key         Field key.
 * @return string
 */
add_filter( 'woocommerce_checkout_required_field_notice', 'white_sage_required_field_notice', 10, 3 );
function white_sage_required_field_notice( $notice, $field_label, $key = '' ) {
	$fields = WC()->checkout()->get_checkout_fields( 'billing' );

	if ( $key && isset( $fields[ $key ]['label'] ) ) {
		/* translators: %s: field name */
		return sprintf( __( '%s is a required field.', 'woocommerce' ), '<strong>' . esc_html( $fields[ $key ]['label'] ) . '</strong>' );
	}

	return $notice;
}

/**
 * The footnote under the Place Order button, with "privacy policy" linked to the
 * real page when one is configured.
 *
 * @return string Safe HTML.
 */
function white_sage_checkout_terms_note() {
	$privacy = get_privacy_policy_url();
	$text    = esc_html_x( 'By placing your order you agree to our terms & privacy policy.', 'checkout footnote', 'white-sage' );

	if ( ! $privacy ) {
		return $text;
	}

	return str_replace(
		esc_html__( 'privacy policy', 'white-sage' ),
		'<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'privacy policy', 'white-sage' ) . '</a>',
		$text
	);
}

/**
 * Figma labels the submit button "Place Order · <total>". payment.php renders
 * it, and WooCommerce re-renders that whole fragment on update_checkout, so the
 * amount stays in step with the cart.
 *
 * @return string
 */
function white_sage_place_order_label() {
	$total = ( function_exists( 'WC' ) && WC()->cart ) ? wp_strip_all_tags( WC()->cart->get_total() ) : '';
	$label = __( 'Place Order', 'white-sage' );

	return $total ? $label . ' · ' . $total : $label;
}


// ─────────────────────────────────────────────────────────────────
// SINGLE PRODUCT TEMPLATE SHORTCODES
// The custom Single Product Elementor template can't reach per-product
// dynamic content (ACF fields, computed availability copy, the custom
// format toggle) through native Woo widgets alone, so it's fed through
// these shortcodes instead. Only ever used inside Text Editor widgets
// on the Single Product template — do_shortcode() runs there, not on
// Heading widgets, which is why these aren't plain dynamic tags.
// ─────────────────────────────────────────────────────────────────

add_shortcode( 'ws_product_title', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	return esc_html( $product->get_name() );
} );

add_shortcode( 'ws_product_subtitle', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	return esc_html( (string) get_field( 'product_subtitle', $product->get_id() ) );
} );

add_shortcode( 'ws_product_availability', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	if ( $product->is_type( 'variable' ) || ( $product->is_virtual() && $product->is_downloadable() ) ) {
		return 0 == $product->get_price() ? 'Digital Download &middot; No Cost' : 'Digital Download &middot; Instant Access';
	}
	return 'Physical &middot; Ships within 3&ndash;5 business days';
} );

add_shortcode( 'ws_product_category', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$terms = get_the_terms( $product->get_id(), 'product_tag' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return esc_html( $terms[0]->name );
	}
	return '';
} );

add_shortcode( 'ws_product_breadcrumb', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$terms    = get_the_terms( $product->get_id(), 'product_tag' );
	$category = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;

	$crumbs   = [];
	$crumbs[] = '<a href="' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '">The Sanctum</a>';
	if ( $category ) {
		$crumbs[] = '<a href="' . esc_url( get_term_link( $category ) ) . '">' . esc_html( $category->name ) . '</a>';
	}
	$crumbs[] = '<span class="ws-breadcrumb-current">' . esc_html( $product->get_name() ) . '</span>';

	return implode( '<span class="ws-breadcrumb-sep">&middot;</span>', $crumbs );
} );

add_shortcode( 'ws_product_format_toggle', function () {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) || ! $product->get_attribute( 'pa_format' ) ) {
		return '';
	}

	$variations = $product->get_available_variations();
	if ( empty( $variations ) ) {
		return '';
	}

	$default_attrs = $product->get_default_attributes();
	$default_slug  = $default_attrs['pa_format'] ?? ( $variations[0]['attributes']['attribute_pa_format'] ?? '' );

	$buttons = '';
	foreach ( $variations as $variation ) {
		$slug  = $variation['attributes']['attribute_pa_format'] ?? '';
		if ( '' === $slug ) {
			continue;
		}
		$term    = get_term_by( 'slug', $slug, 'pa_format' );
		$label   = $term ? $term->name : $slug;
		$active  = ( $slug === $default_slug ) ? ' ws-format-btn--active' : '';
		$buttons .= sprintf(
			'<button type="button" class="ws-format-btn%s" data-format="%s">%s</button>',
			esc_attr( $active ),
			esc_attr( $slug ),
			esc_html( $label )
		);
	}

	$default_term  = get_term_by( 'slug', $default_slug, 'pa_format' );
	$default_label = $default_term ? $default_term->name : $default_slug;

	return '<p class="ws-format-current">Format: <span class="ws-format-current-value">' . esc_html( $default_label ) . '</span></p>'
		. '<div class="ws-format-toggle">' . $buttons . '</div>';
} );

add_shortcode( 'ws_product_specs', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$label = get_field( 'specification_label', $product->get_id() );
	$text  = get_field( 'specification_text', $product->get_id() );
	if ( ! $label && ! $text ) {
		return '';
	}
	$icon = '<svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14"><path d="M12.25 8.75V11.0833C12.25 11.3928 12.1271 11.6895 11.9083 11.9083C11.6895 12.1271 11.3928 12.25 11.0833 12.25H2.91667C2.60725 12.25 2.3105 12.1271 2.09171 11.9083C1.87292 11.6895 1.75 11.3928 1.75 11.0833V8.75" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.08333 5.83333L7 8.75L9.91667 5.83333" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 8.75V1.75" stroke="#B59656" stroke-opacity="0.5" stroke-width="1.16667" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	return '<div class="ws-spec-item"><div class="ws-spec-icon">' . $icon . '</div><div><p class="ws-spec-label">' . esc_html( $label ) . '</p><p class="ws-spec-text">' . esc_html( $text ) . '</p></div></div>';
} );


// ─────────────────────────────────────────────────────────────────
// FORMAT TOGGLE — replaces WooCommerce's default variation <select>
// with the button pair from Figma. Hides the native dropdown/reset
// link via CSS and drives the same hidden <select> via JS so Woo's
// own variation-price/stock logic keeps working untouched.
// ─────────────────────────────────────────────────────────────────

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_product() ) {
		return;
	}

	$css = '
		.variations_form table.variations,
		.variations_form .reset_variations { display: none !important; }
		.quantity { display: none !important; }

		/* Gallery — restyle the native WooCommerce gallery to match the
		   Figma "book floating on a dark backdrop" treatment, without losing
		   the built-in zoom/lightbox behaviour those classes power.
		   WooCommerce/flexslider appends the thumbnail nav (.flex-control-thumbs)
		   as a DIRECT CHILD of .woocommerce-product-gallery__wrapper — the same
		   element the slides live in (confirmed by reading flexslider.js: with
		   no controlsContainer option set, it does `slider.append(controlNavScaffold)`
		   where `slider` is the element .flexslider() was called on, which Woo
		   calls on __wrapper) — so background/min-height on that element paints
		   behind the thumbnails too, however tall the whole thing grows. A flat
		   background can\'t be "shorter than its own content", so the dark box has
		   to be a decorative ::before layer (fixed 750px, absolutely positioned,
		   independent of document flow) instead of a real element background —
		   real content (image, thumbnails) is repositioned via margin on top of it. */
		.woocommerce-product-gallery { position: relative; }
		.woocommerce-product-gallery::before {
			content: "";
			position: absolute;
			top: 0; left: 0; right: 0;
			height: 750px;
			background: #1a1a1a;
			z-index: 0;
			pointer-events: none;
		}
		.woocommerce-product-gallery__wrapper { position: relative; z-index: 1; }
		.woocommerce-product-gallery__wrapper .woocommerce-product-gallery__image img {
			width: 220px !important;
			height: 296px !important;
			max-width: 220px !important;
			max-height: 296px !important;
			object-fit: contain;
			margin: 227px auto 0;
			display: block;
			position: relative;
			z-index: 1;
			box-shadow: 0px 16px 60px 0px rgba(0,0,0,0.7);
		}
		.woocommerce-product-gallery .flex-control-thumbs {
			position: relative;
			z-index: 1;
			display: flex;
			justify-content: flex-start;
			gap: 8px;
			margin: 227px 0 0 !important;
			padding: 12px 0 0 !important;
		}
		.woocommerce-product-gallery .flex-control-thumbs li {
			list-style: none;
			flex: 80 0 0;
			max-width: 80px;
		}
		.woocommerce-product-gallery .flex-control-thumbs img {
			opacity: 0.4 !important;
			cursor: pointer;
			box-shadow: none !important;
			width: 100% !important;
			height: 100px !important;
			object-fit: cover;
			transition: opacity 0.2s ease, box-shadow 0.2s ease;
		}
		.woocommerce-product-gallery .flex-control-thumbs img.flex-active {
			opacity: 1 !important;
			box-shadow: 0 0 0 1px #b59656 !important;
		}
		.woocommerce-product-gallery .flex-control-thumbs img:hover {
			opacity: 1 !important;
			box-shadow: 0 0 0 1px rgba(181,150,86,0.6) !important;
		}

		/* The site-wide global "Buttons" style (Site Settings > Buttons) targets
		   every bare <button> sitewide with a higher-specificity selector
		   (.elementor-kit-13 button) than a single class, so it silently
		   overrides plain-class button styles unless matched or beaten. */
		.ws-format-toggle { display: flex; gap: 8px; }
		.ws-format-toggle .ws-format-btn {
			font-family: "Lato", sans-serif !important;
			font-size: 9px !important;
			letter-spacing: 1.8px !important;
			text-transform: uppercase !important;
			padding: 11px 21px !important;
			background: transparent !important;
			border: 1px solid rgba(181,150,86,0.2) !important;
			color: rgba(239,231,216,0.5) !important;
			cursor: pointer;
		}
		.ws-format-toggle .ws-format-btn.ws-format-btn--active {
			background: rgba(181,150,86,0.1) !important;
			border-color: #b59656 !important;
			color: #b59656 !important;
		}

		/* Buy Now — full width, matching Figma; the widget has no built-in
		   "stretch" control so this is plain CSS on top of its own colors. */
		.cart .single_add_to_cart_button {
			display: block;
			width: 100%;
			text-align: center;
		}

		/* Suppress Hello Elementor\'s own default footer — this project
		   hand-builds footer content per-template instead. Revisit once a
		   proper sitewide Theme Builder Footer template exists. */
		#site-footer.site-footer { display: none; }

		/* Breadcrumb spacing */
		.ws-breadcrumb-sep { margin: 0 8px; }

		/* Format toggle current-value label */
		.ws-format-current {
			font-family: "Lato", sans-serif;
			font-size: 9px;
			letter-spacing: 2.25px;
			text-transform: uppercase;
			color: rgba(239,231,216,0.5);
			margin: 0 0 12px;
		}
		.ws-format-current-value { color: #b59656; }

		/* Buy Now — download icon before the text, exact Figma SVG as a data URI */
		.cart .single_add_to_cart_button {
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 12px;
		}
		.cart .single_add_to_cart_button::before {
			content: "";
			display: inline-block;
			width: 14px;
			height: 14px;
			margin-right: 10px;
			background-image: url("data:image/svg+xml,%3Csvg%20preserveAspectRatio%3D%22none%22%20width%3D%22100%25%22%20height%3D%22100%25%22%20overflow%3D%22visible%22%20style%3D%22display%3A%20block%3B%22%20viewBox%3D%220%200%2014%2014%22%20fill%3D%22none%22%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%3E%0A%3Cg%20id%3D%22Icon%22%3E%0A%3Cpath%20id%3D%22Vector%22%20d%3D%22M12.25%208.75V11.0833C12.25%2011.3928%2012.1271%2011.6895%2011.9083%2011.9083C11.6895%2012.1271%2011.3928%2012.25%2011.0833%2012.25H2.91667C2.60725%2012.25%202.3105%2012.1271%202.09171%2011.9083C1.87292%2011.6895%201.75%2011.3928%201.75%2011.0833V8.75%22%20stroke%3D%22var%28--stroke-0%2C%20%231A1A1A%29%22%20stroke-width%3D%221.16667%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22/%3E%0A%3Cpath%20id%3D%22Vector_2%22%20d%3D%22M4.08333%205.83333L7%208.75L9.91667%205.83333%22%20stroke%3D%22var%28--stroke-0%2C%20%231A1A1A%29%22%20stroke-width%3D%221.16667%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22/%3E%0A%3Cpath%20id%3D%22Vector_3%22%20d%3D%22M7%208.75V1.75%22%20stroke%3D%22var%28--stroke-0%2C%20%231A1A1A%29%22%20stroke-width%3D%221.16667%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22/%3E%0A%3C/g%3E%0A%3C/svg%3E");
			background-size: contain;
			background-repeat: no-repeat;
		}

		/* Details & Specifications — chevron on the right, exact Figma SVG */
		.ws-specs-header { position: relative; }
		.ws-specs-header::after {
			content: "";
			position: absolute;
			right: 0;
			top: 50%;
			transform: translateY(-50%);
			width: 16px;
			height: 16px;
			background-image: url("data:image/svg+xml,%3Csvg%20preserveAspectRatio%3D%22none%22%20width%3D%22100%25%22%20height%3D%22100%25%22%20overflow%3D%22visible%22%20style%3D%22display%3A%20block%3B%22%20viewBox%3D%220%200%2016%2016%22%20fill%3D%22none%22%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%3E%0A%3Cg%20id%3D%22Icon%22%3E%0A%3Cpath%20id%3D%22Vector%22%20d%3D%22M4%206L8%2010L12%206%22%20stroke%3D%22var%28--stroke-0%2C%20%23B59656%29%22%20stroke-opacity%3D%220.5%22%20stroke-width%3D%221.33333%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22/%3E%0A%3C/g%3E%0A%3C/svg%3E");
			background-size: contain;
			background-repeat: no-repeat;
		}

		/* Spec item — icon + label/text column */
		.ws-spec-item { display: flex; gap: 16px; align-items: flex-start; }
		.ws-spec-icon { flex-shrink: 0; margin-top: 2px; }
	';
	wp_add_inline_style( 'white-sage-style', $css );

	$js = '
		( function( $ ) {
			$( document ).on( "click", ".ws-format-btn", function () {
				var value = $( this ).data( "format" );
				var $form = $( ".variations_form" );
				$form.find( "select[name=\'attribute_pa_format\']" ).val( value ).trigger( "change" );
				$( ".ws-format-btn" ).removeClass( "ws-format-btn--active" );
				$( this ).addClass( "ws-format-btn--active" );
				$( ".ws-format-current-value" ).text( $( this ).text() );
			} );
		} )( jQuery );
	';
	wp_add_inline_script( 'jquery', $js );
}, 20 );
