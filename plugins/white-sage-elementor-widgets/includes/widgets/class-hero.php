<?php
/**
 * Hero widget — full-bleed image hero with overlay, grain texture, ornament
 * divider, and CTA. Built for the homepage hero (Figma: Shannon DiMichele).
 *
 * @package WhiteSageElementorWidgets
 */

namespace WhiteSageElementorWidgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Hero extends Widget_Base {

	public function get_name() {
		return 'mew-hero';
	}

	public function get_title() {
		return esc_html__( 'Hero', 'white-sage-elementor-widgets' );
	}

	public function get_icon() {
		return 'eicon-slider-full-screen';
	}

	public function get_categories() {
		return [ 'white-sage-widgets' ];
	}

	public function get_keywords() {
		return [ 'hero', 'banner', 'header', 'cover' ];
	}

	public function get_style_depends() {
		return [ 'mew-hero-fonts', 'mew-hero' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Content', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'eyebrow_text',
			[
				'label'   => esc_html__( 'Eyebrow Text', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Psychic Medium · Intuitive Mentor · Soul Guide', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'heading_line_1',
			[
				'label'   => esc_html__( 'Heading — Line 1 (italic)', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Remember What Your', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'heading_line_2',
			[
				'label'   => esc_html__( 'Heading — Line 2', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Soul Already Knows', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'subtext',
			[
				'label'   => esc_html__( 'Subtext', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => esc_html__( "Intuition isn't something you learn.\nIt's something you remember.", 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'button_text',
			[
				'label'   => esc_html__( 'Button Text', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Begin Your Journey', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'button_link',
			[
				'label'       => esc_html__( 'Button Link', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::URL,
				'default'     => [ 'url' => '#' ],
				'placeholder' => esc_html__( 'https://your-link.com', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'background_image',
			[
				'label'   => esc_html__( 'Background Image', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => [ 'url' => WSEW_URL . 'assets/images/hero/hero-bg-default.jpg' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => esc_html__( 'Style', 'white-sage-elementor-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'min_height',
			[
				'label'      => esc_html__( 'Minimum Height', 'white-sage-elementor-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'vh', 'px' ],
				'range'      => [
					'vh' => [ 'min' => 40, 'max' => 100 ],
					'px' => [ 'min' => 300, 'max' => 1200 ],
				],
				'default'    => [ 'unit' => 'vh', 'size' => 100 ],
				'selectors'  => [ '{{WRAPPER}} .mew-hero' => 'min-height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'overlay_color',
			[
				'label'     => esc_html__( 'Overlay Color', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#16352e',
				'selectors' => [ '{{WRAPPER}} .mew-hero__overlay' => 'background-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'accent_color',
			[
				'label'     => esc_html__( 'Accent Color', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#b59656',
				'selectors' => [ '{{WRAPPER}} .mew-hero' => '--mew-hero-accent: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		$bg_url = ! empty( $settings['background_image']['url'] ) ? $settings['background_image']['url'] : WSEW_URL . 'assets/images/hero/hero-bg-default.jpg';

		$this->add_render_attribute( 'button', 'class', 'mew-hero__button' );
		if ( ! empty( $settings['button_link']['url'] ) ) {
			$this->add_link_attributes( 'button', $settings['button_link'] );
		}

		$subtext_lines = preg_split( '/\r\n|\r|\n/', trim( (string) $settings['subtext'] ) );
		?>
		<div class="mew-hero">
			<div class="mew-hero__bg" style="background-image:url('<?php echo esc_url( $bg_url ); ?>');"></div>
			<div class="mew-hero__overlay"></div>
			<div class="mew-hero__gradient"></div>
			<div class="mew-hero__grain" style="background-image:url('<?php echo esc_url( WSEW_URL . 'assets/images/hero/grain-overlay.png' ); ?>');"></div>

			<div class="mew-hero__content">
				<?php if ( ! empty( $settings['eyebrow_text'] ) ) : ?>
					<p class="mew-hero__eyebrow"><?php echo esc_html( $settings['eyebrow_text'] ); ?></p>
				<?php endif; ?>

				<div class="mew-hero__divider" aria-hidden="true">
					<span class="mew-hero__divider-line"></span>
					<img class="mew-hero__ornament" src="<?php echo esc_url( WSEW_URL . 'assets/images/hero/star-ornament.svg' ); ?>" alt="" width="10" height="10" />
					<span class="mew-hero__divider-line"></span>
				</div>

				<?php if ( ! empty( $settings['heading_line_1'] ) || ! empty( $settings['heading_line_2'] ) ) : ?>
					<h1 class="mew-hero__heading">
						<?php if ( ! empty( $settings['heading_line_1'] ) ) : ?>
							<span class="mew-hero__heading-line mew-hero__heading-line--italic"><?php echo esc_html( $settings['heading_line_1'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $settings['heading_line_2'] ) ) : ?>
							<span class="mew-hero__heading-line"><?php echo esc_html( $settings['heading_line_2'] ); ?></span>
						<?php endif; ?>
					</h1>
				<?php endif; ?>

				<?php if ( ! empty( $subtext_lines ) ) : ?>
					<div class="mew-hero__subtext">
						<?php foreach ( $subtext_lines as $line ) : ?>
							<?php if ( '' !== trim( $line ) ) : ?>
								<p><?php echo esc_html( $line ); ?></p>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $settings['button_text'] ) ) : ?>
					<a <?php echo $this->get_render_attribute_string( 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						<span><?php echo esc_html( $settings['button_text'] ); ?></span>
					</a>
				<?php endif; ?>
			</div>

			<div class="mew-hero__scroll" aria-hidden="true">
				<img src="<?php echo esc_url( WSEW_URL . 'assets/images/hero/scroll-icon.svg' ); ?>" alt="" width="18" height="18" />
			</div>
		</div>
		<?php
	}
}
