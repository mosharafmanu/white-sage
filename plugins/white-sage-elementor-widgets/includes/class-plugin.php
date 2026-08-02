<?php
/**
 * Plugin bootstrap: dependency checks, widget registration, asset handles.
 *
 * @package WhiteSageElementorWidgets
 */

namespace WhiteSageElementorWidgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/**
	 * @var Plugin|null
	 */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		if ( ! $this->has_valid_dependencies() ) {
			return;
		}

		require_once WSEW_PATH . 'includes/helpers/video-renderer.php';
		require_once WSEW_PATH . 'includes/helpers/breadcrumb.php';

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
	}

	/**
	 * Verify Elementor is active and both it and PHP meet the minimum
	 * version this plugin was written against. Shows an admin notice and
	 * bails (rather than fatal-erroring) when a check fails.
	 *
	 * @return bool
	 */
	private function has_valid_dependencies() {
		if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_elementor' ] );
			return false;
		}

		if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, WSEW_MIN_ELEMENTOR_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_minimum_elementor_version' ] );
			return false;
		}

		if ( version_compare( PHP_VERSION, WSEW_MIN_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_minimum_php_version' ] );
			return false;
		}

		return true;
	}

	public function notice_missing_elementor() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$this->render_notice(
			esc_html__( '"White Sage Elementor Widgets" requires Elementor to be installed and activated.', 'white-sage-elementor-widgets' )
		);
	}

	public function notice_minimum_elementor_version() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$this->render_notice(
			sprintf(
				/* translators: %s: required Elementor version */
				esc_html__( '"White Sage Elementor Widgets" requires Elementor version %s or greater.', 'white-sage-elementor-widgets' ),
				WSEW_MIN_ELEMENTOR_VERSION
			)
		);
	}

	public function notice_minimum_php_version() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$this->render_notice(
			sprintf(
				/* translators: %s: required PHP version */
				esc_html__( '"White Sage Elementor Widgets" requires PHP version %s or greater.', 'white-sage-elementor-widgets' ),
				WSEW_MIN_PHP_VERSION
			)
		);
	}

	private function render_notice( $message ) {
		printf( '<div class="notice notice-warning"><p>%s</p></div>', $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add a dedicated "White Sage Widgets" category so the custom widgets
	 * don't get lost among Elementor's own panel groups.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager
	 */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'white-sage-widgets',
			[
				'title' => esc_html__( 'White Sage Widgets', 'white-sage-elementor-widgets' ),
				'icon'  => 'eicon-apps',
			]
		);
	}

	/**
	 * Register every widget class with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager
	 */
	public function register_widgets( $widgets_manager ) {
		$widget_files = [
			'video'      => 'Widget_Video',
			'breadcrumb' => 'Widget_Breadcrumb',
			'hero'       => 'Widget_Hero',
			'featured-product' => 'Widget_Featured_Product',
		];

		foreach ( $widget_files as $file => $class ) {
			$path = WSEW_PATH . 'includes/widgets/class-' . $file . '.php';
			if ( ! file_exists( $path ) ) {
				continue;
			}
			require_once $path;
			$fqcn = __NAMESPACE__ . '\\Widgets\\' . $class;
			if ( class_exists( $fqcn ) ) {
				$widgets_manager->register( new $fqcn() );
			}
		}
	}

	/**
	 * Register (not enqueue) every front-end stylesheet the widgets can
	 * declare via get_style_depends(), so a page without a given widget
	 * ships none of its CSS. Widgets must NOT call wp_enqueue_style()
	 * themselves from render() — by the time a widget renders, wp_head
	 * has already printed the page's styles, so a late enqueue_style()
	 * silently never outputs. get_style_depends() is Elementor's own hook
	 * for this: it enqueues declared handles during the builder's content
	 * pass, before wp_head fires.
	 */
	/**
	 * Cache-busting version for a plugin asset — the file's modification time, so
	 * an edited stylesheet is never served from a stale browser cache while
	 * WSEW_VERSION stays put.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	private function asset_version( $relative ) {
		$path = WSEW_PATH . ltrim( $relative, '/' );

		return file_exists( $path ) ? (string) filemtime( $path ) : WSEW_VERSION;
	}

	public function register_styles() {
		wp_register_style( 'mew-breadcrumb', WSEW_URL . 'assets/css/breadcrumb.css', [], $this->asset_version( 'assets/css/breadcrumb.css' ) );
		wp_register_style( 'mew-video', WSEW_URL . 'assets/css/video.css', [], $this->asset_version( 'assets/css/video.css' ) );

		wp_register_style(
			'mew-hero-fonts',
			'https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital@0;1&family=Lato:wght@300;400&display=swap',
			[],
			WSEW_VERSION
		);
		wp_register_style( 'mew-hero', WSEW_URL . 'assets/css/hero.css', [ 'mew-hero-fonts' ], $this->asset_version( 'assets/css/hero.css' ) );

		// Shares the hero's Google Fonts handle — same Libre Baskerville + Lato pair.
		wp_register_style( 'mew-featured-product', WSEW_URL . 'assets/css/featured-product.css', [ 'mew-hero-fonts' ], $this->asset_version( 'assets/css/featured-product.css' ) );
	}

	/**
	 * Register (not enqueue) every front-end script the widgets can
	 * declare via get_script_depends().
	 */
	public function register_scripts() {
		// 'elementor-frontend' is a dependency (not just jQuery) so these
		// load AFTER Elementor's own frontend.js — they register a
		// frontend/element_ready listener at execution time, which only
		// works if window.elementorFrontend already exists by then.
		wp_register_script( 'mew-video-behaviors', WSEW_URL . 'assets/js/video-behaviors.js', [ 'jquery', 'elementor-frontend' ], WSEW_VERSION, true );
		wp_register_script( 'mew-video-popup', WSEW_URL . 'assets/js/video-popup.js', [ 'jquery', 'elementor-frontend' ], WSEW_VERSION, true );

		// Vimeo Player JS API wrapper (jquery.mb.vimeo_player) — only pulled
		// in by Widget_Video when the source is Vimeo with an inline
		// autoplay/hover behavior; the onclick-popup case doesn't need it.
		wp_register_script( 'mew-vimeo-player', WSEW_URL . 'assets/js/jquery.mb.vimeo_player.min.js', [ 'jquery' ], WSEW_VERSION, true );
		wp_register_script( 'mew-vimeo-embed', WSEW_URL . 'assets/js/vimeo-embed.js', [ 'jquery', 'elementor-frontend', 'mew-vimeo-player' ], WSEW_VERSION, true );
	}
}
