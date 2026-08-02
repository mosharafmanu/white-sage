<?php
/**
 * Featured Product widget — the "Sacred Objects & Guides" card on the homepage.
 *
 * Built from the Figma "Home" frame, node 2:855. Native Elementor cannot
 * express this composition: the card is a single bordered surface split into a
 * 340px image well and a copy column, sitting above a four-cell strip whose
 * dividers must align to the card edge and stay 1px where cells meet. Nested
 * Elementor containers each bring their own box model, so the shared hairlines
 * and the 1278px inner grid drift.
 *
 * Product facts (title, subtitle, price, image, link) come from WooCommerce so
 * they cannot fall out of sync with the shop; the two feature lists and the
 * reassurance copy are widget controls because that copy exists nowhere in
 * WooCommerce.
 *
 * @package WhiteSageElementorWidgets
 */

namespace WhiteSageElementorWidgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Featured_Product extends Widget_Base {

	public function get_name() {
		return 'mew-featured-product';
	}

	public function get_title() {
		return esc_html__( 'Featured Product', 'white-sage-elementor-widgets' );
	}

	public function get_icon() {
		return 'eicon-product-info';
	}

	public function get_categories() {
		return [ 'white-sage-widgets' ];
	}

	public function get_style_depends() {
		return [ 'mew-featured-product' ];
	}

	/**
	 * Purchasable products, for the product picker.
	 *
	 * @return array
	 */
	private function get_product_options() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return [];
		}

		$options  = [ '' => esc_html__( '— Use the featured product —', 'white-sage-elementor-widgets' ) ];
		$products = wc_get_products( [ 'limit' => 100, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ] );

		foreach ( $products as $product ) {
			$options[ $product->get_id() ] = $product->get_name();
		}

		return $options;
	}

	protected function register_controls() {

		$this->start_controls_section(
			'section_product',
			[ 'label' => esc_html__( 'Product', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'product_id',
			[
				'label'       => esc_html__( 'Product', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->get_product_options(),
				'default'     => '',
				'description' => esc_html__( 'Leave empty to follow whichever product is flagged Featured in WooCommerce.', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'eyebrow',
			[
				'label'   => esc_html__( 'Eyebrow', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Featured · Digital Guide', 'white-sage-elementor-widgets' ),
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_details',
			[ 'label' => esc_html__( 'Detail Strip', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'investment_label',
			[
				'label'   => esc_html__( 'Investment Label', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Investment', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'investment_note',
			[
				'label'   => esc_html__( 'Investment Note', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'One-time purchase', 'white-sage-elementor-widgets' ),
			]
		);

		$list = new Repeater();
		$list->add_control(
			'item',
			[
				'label'       => esc_html__( 'Item', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			]
		);

		$this->add_control(
			'inside_label',
			[
				'label'     => esc_html__( "What's Inside — Label", 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( "What's Inside", 'white-sage-elementor-widgets' ),
				'separator' => 'before',
			]
		);

		$this->add_control(
			'inside_items',
			[
				'label'       => esc_html__( "What's Inside — Items", 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $list->get_controls(),
				'title_field' => '{{{ item }}}',
				'default'     => [
					[ 'item' => esc_html__( '68 pages of guided practice', 'white-sage-elementor-widgets' ) ],
					[ 'item' => esc_html__( 'PDF & ePub formats', 'white-sage-elementor-widgets' ) ],
					[ 'item' => esc_html__( 'Lifetime access — no expiry', 'white-sage-elementor-widgets' ) ],
				],
			]
		);

		$this->add_control(
			'delivery_label',
			[
				'label'     => esc_html__( 'Delivery — Label', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Delivery', 'white-sage-elementor-widgets' ),
				'separator' => 'before',
			]
		);

		$this->add_control(
			'delivery_items',
			[
				'label'       => esc_html__( 'Delivery — Items', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $list->get_controls(),
				'title_field' => '{{{ item }}}',
				'default'     => [
					[ 'item' => esc_html__( 'Instant download via email', 'white-sage-elementor-widgets' ) ],
					[ 'item' => esc_html__( 'No physical shipping', 'white-sage-elementor-widgets' ) ],
					[ 'item' => esc_html__( 'Works on any device', 'white-sage-elementor-widgets' ) ],
				],
			]
		);

		$this->add_control(
			'cta_label',
			[
				'label'     => esc_html__( 'CTA — Label', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Ready to begin?', 'white-sage-elementor-widgets' ),
				'separator' => 'before',
			]
		);

		$this->add_control(
			'cta_text',
			[
				'label'       => esc_html__( 'CTA — Button', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Buy Now', 'white-sage-elementor-widgets' ),
				'description' => esc_html__( 'The price is appended automatically.', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'cta_note',
			[
				'label'   => esc_html__( 'CTA — Reassurance', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( '14-day money-back guarantee', 'white-sage-elementor-widgets' ),
			]
		);

		$this->end_controls_section();
	}

	/**
	 * Resolve the product: the explicit pick, else WooCommerce's Featured flag.
	 *
	 * @param array $settings Widget settings.
	 * @return \WC_Product|null
	 */
	private function resolve_product( $settings ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		if ( ! empty( $settings['product_id'] ) ) {
			$product = wc_get_product( (int) $settings['product_id'] );
			if ( $product ) {
				return $product;
			}
		}

		$featured = function_exists( 'wc_get_featured_product_ids' ) ? wc_get_featured_product_ids() : [];

		return $featured ? wc_get_product( reset( $featured ) ) : null;
	}

	/**
	 * Bulleted list cell.
	 *
	 * @param string $label Column label.
	 * @param array  $items Repeater rows.
	 */
	private function render_list_cell( $label, $items ) {
		?>
		<div class="mew-fp__cell">
			<p class="mew-fp__cell-label"><?php echo esc_html( $label ); ?></p>
			<ul class="mew-fp__list">
				<?php foreach ( (array) $items as $row ) : ?>
					<?php if ( ! empty( $row['item'] ) ) : ?>
						<li><?php echo esc_html( $row['item'] ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$product  = $this->resolve_product( $settings );

		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Select a product, or flag one as Featured in WooCommerce.', 'white-sage-elementor-widgets' ) . '</p>';
			}
			return;
		}

		$id       = $product->get_id();
		$link     = get_permalink( $id );
		$subtitle = function_exists( 'get_field' ) ? (string) get_field( 'product_subtitle', $id ) : '';
		$price    = function_exists( 'white_sage_product_price_label' )
			? white_sage_product_price_label( $product )
			: wp_kses_post( wc_price( wc_get_price_to_display( $product ) ) );
		?>
		<section class="mew-fp">
			<div class="mew-fp__top">

				<a class="mew-fp__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo $product->get_image( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>

				<div class="mew-fp__copy">
					<?php if ( ! empty( $settings['eyebrow'] ) ) : ?>
						<p class="mew-fp__eyebrow"><?php echo esc_html( $settings['eyebrow'] ); ?></p>
					<?php endif; ?>

					<span class="mew-fp__rule" aria-hidden="true"></span>

					<h3 class="mew-fp__title">
						<a href="<?php echo esc_url( $link ); ?>">
							<?php
							echo function_exists( 'white_sage_split_display_title' )
								? wp_kses_post( white_sage_split_display_title( get_the_title( $id ) ) )
								: esc_html( get_the_title( $id ) );
							?>
						</a>
					</h3>

					<?php if ( $subtitle ) : ?>
						<p class="mew-fp__subtitle"><?php echo esc_html( $subtitle ); ?></p>
					<?php endif; ?>

					<div class="mew-fp__excerpt"><?php echo wp_kses_post( $product->get_short_description() ); ?></div>
				</div>
			</div>

			<div class="mew-fp__strip">

				<div class="mew-fp__cell mew-fp__cell--investment">
					<p class="mew-fp__cell-label"><?php echo esc_html( $settings['investment_label'] ); ?></p>
					<p class="mew-fp__price"><?php echo wp_kses_post( $price ); ?></p>
					<p class="mew-fp__cell-note"><?php echo esc_html( $settings['investment_note'] ); ?></p>
				</div>

				<?php $this->render_list_cell( $settings['inside_label'], $settings['inside_items'] ); ?>
				<?php $this->render_list_cell( $settings['delivery_label'], $settings['delivery_items'] ); ?>

				<div class="mew-fp__cell mew-fp__cell--cta">
					<p class="mew-fp__cell-label"><?php echo esc_html( $settings['cta_label'] ); ?></p>

					<a class="mew-fp__button" href="<?php echo esc_url( $link ); ?>">
						<svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M10.5 7.5V9.5C10.5 9.76522 10.3946 10.0196 10.2071 10.2071C10.0196 10.3946 9.76522 10.5 9.5 10.5H2.5C2.23478 10.5 1.98043 10.3946 1.79289 10.2071C1.60536 10.0196 1.5 9.76522 1.5 9.5V7.5" stroke="#B59656" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.5 5L6 7.5L8.5 5" stroke="#B59656" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 7.5V1.5" stroke="#B59656" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<span><?php echo esc_html( $settings['cta_text'] ); ?> · <?php echo wp_strip_all_tags( $price ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					</a>

					<?php if ( ! empty( $settings['cta_note'] ) ) : ?>
						<p class="mew-fp__cell-note"><?php echo esc_html( $settings['cta_note'] ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}
}
