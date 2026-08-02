<?php
/**
 * Breadcrumb widget — ported from mosharaf-core's mosharaf_breadcrumb().
 *
 * @package WhiteSageElementorWidgets
 */

namespace WhiteSageElementorWidgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Breadcrumb extends Widget_Base {

	public function get_name() {
		return 'mew-breadcrumb';
	}

	public function get_title() {
		return esc_html__( 'Breadcrumb', 'white-sage-elementor-widgets' );
	}

	public function get_icon() {
		return 'eicon-post-navigation';
	}

	public function get_categories() {
		return [ 'white-sage-widgets' ];
	}

	public function get_style_depends() {
		return [ 'mew-breadcrumb' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			[ 'label' => esc_html__( 'Breadcrumb', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'home_label',
			[
				'label'   => esc_html__( 'Home Label', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Home', 'white-sage-elementor-widgets' ),
			]
		);

		$this->add_control(
			'hide_on_front',
			[
				'label'   => esc_html__( 'Hide on Front Page', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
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

		$this->add_control(
			'text_color',
			[
				'label'     => esc_html__( 'Text Color', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .mew-breadcrumb' => 'color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'current_color',
			[
				'label'     => esc_html__( 'Current Page Color', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .mew-breadcrumb__current' => 'color: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		mew_render_breadcrumb(
			[
				'hide_on_front' => 'yes' === $settings['hide_on_front'],
				'home_label'    => $settings['home_label'],
			]
		);
	}
}
