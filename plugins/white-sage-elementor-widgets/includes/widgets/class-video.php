<?php
/**
 * Video widget — self-hosted / YouTube / Vimeo / CDN, with hover,
 * autoplay-with-custom-controls, and onclick-popup behaviors.
 *
 * Ported from mosharaf-core's mosharaf_render_video() family.
 *
 * @package WhiteSageElementorWidgets
 */

namespace WhiteSageElementorWidgets\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Widget_Video extends Widget_Base {

	public function get_name() {
		return 'mew-video';
	}

	public function get_title() {
		return esc_html__( 'Video (Multi-source)', 'white-sage-elementor-widgets' );
	}

	public function get_icon() {
		return 'eicon-video-camera';
	}

	public function get_categories() {
		return [ 'white-sage-widgets' ];
	}

	public function get_keywords() {
		return [ 'video', 'youtube', 'vimeo', 'autoplay', 'popup' ];
	}

	public function get_style_depends() {
		return [ 'mew-video' ];
	}

	/**
	 * Must stay static — Elementor calls this on the widget's registered
	 * prototype instance (no real element settings attached) during the
	 * editor panel's initial script pass, not just per placed instance.
	 * Referencing $this->get_settings_for_display() here throws, since
	 * that instance's settings are null. The Vimeo-only scripts are instead
	 * conditionally wp_enqueue_script()'d at render time in
	 * mew_render_vimeo_video() / mew_render_video(), which runs per real
	 * instance — safe for scripts (unlike styles) since footer-scoped
	 * scripts still flush correctly even when enqueued late.
	 */
	public function get_script_depends() {
		return [ 'mew-video-behaviors', 'mew-video-popup' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_source',
			[ 'label' => esc_html__( 'Source', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'source',
			[
				'label'   => esc_html__( 'Video Source', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'self_host',
				'options' => [
					'self_host' => esc_html__( 'Self-hosted file', 'white-sage-elementor-widgets' ),
					'youtube'   => esc_html__( 'YouTube', 'white-sage-elementor-widgets' ),
					'vimeo'     => esc_html__( 'Vimeo', 'white-sage-elementor-widgets' ),
					'cdn'       => esc_html__( 'CDN / direct URL', 'white-sage-elementor-widgets' ),
				],
			]
		);

		$this->add_control(
			'self_host_file',
			[
				'label'      => esc_html__( 'Video File', 'white-sage-elementor-widgets' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'condition'  => [ 'source' => 'self_host' ],
			]
		);

		$this->add_control(
			'self_host_poster',
			[
				'label'     => esc_html__( 'Poster Image', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'source' => 'self_host' ],
			]
		);

		$this->add_control(
			'youtube_url',
			[
				'label'       => esc_html__( 'YouTube URL', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://www.youtube.com/watch?v=...',
				'condition'   => [ 'source' => 'youtube' ],
			]
		);

		$this->add_control(
			'vimeo_url',
			[
				'label'       => esc_html__( 'Vimeo URL', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://vimeo.com/123456789',
				'description' => esc_html__( 'A vimeo.com/ID page URL embeds via iframe; a direct file URL plays natively.', 'white-sage-elementor-widgets' ),
				'condition'   => [ 'source' => 'vimeo' ],
			]
		);

		$this->add_control(
			'vimeo_poster',
			[
				'label'     => esc_html__( 'Poster Image', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'source' => 'vimeo' ],
			]
		);

		$this->add_control(
			'cdn_url',
			[
				'label'       => esc_html__( 'CDN Video URL', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://cdn.example.com/video.mp4',
				'condition'   => [ 'source' => 'cdn' ],
			]
		);

		$this->add_control(
			'cdn_poster',
			[
				'label'     => esc_html__( 'Poster Image', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [ 'source' => 'cdn' ],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_behavior',
			[ 'label' => esc_html__( 'Playback Behavior', 'white-sage-elementor-widgets' ) ]
		);

		$this->add_control(
			'behavior',
			[
				'label'   => esc_html__( 'Behavior', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'autoplay',
				'options' => [
					'autoplay'      => esc_html__( 'Autoplay (with custom controls)', 'white-sage-elementor-widgets' ),
					'hover'         => esc_html__( 'Play on hover', 'white-sage-elementor-widgets' ),
					'onclick-popup' => esc_html__( 'Open in popup on click', 'white-sage-elementor-widgets' ),
				],
			]
		);

		$this->add_control(
			'autoplay',
			[
				'label'     => esc_html__( 'Autoplay', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				// Not shown for onclick-popup: the trigger video never plays
				// before the popup opens regardless, so this control would
				// only affect a barely-visible detail (whether the hidden
				// trigger is pre-muted). "Autoplay Inside Popup" below is
				// the control that actually matters for popup behavior.
				'condition' => [ 'behavior' => 'autoplay' ],
			]
		);

		$this->add_control(
			'autoplay_on_scroll',
			[
				'label'       => esc_html__( 'Only Autoplay When Scrolled Into View', 'white-sage-elementor-widgets' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Delays playback until the video is ~50% visible — saves bandwidth on videos below the fold. Not supported for YouTube.', 'white-sage-elementor-widgets' ),
				'condition'   => [ 'behavior' => 'autoplay' ],
			]
		);

		$this->add_control(
			'controls',
			[
				'label'     => esc_html__( 'Show Custom Controls', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'behavior' => 'autoplay' ],
			]
		);

		$this->add_control(
			'popup_autoplay',
			[
				'label'     => esc_html__( 'Autoplay Inside Popup', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'behavior' => 'onclick-popup' ],
			]
		);

		$this->add_control(
			'popup_controls',
			[
				'label'     => esc_html__( 'Show Controls Inside Popup', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => [ 'behavior' => 'onclick-popup' ],
			]
		);

		$this->add_control(
			'muted',
			[
				'label'   => esc_html__( 'Muted', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->add_control(
			'loop',
			[
				'label'   => esc_html__( 'Loop', 'white-sage-elementor-widgets' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_video_style',
			[
				'label' => esc_html__( 'Style', 'white-sage-elementor-widgets' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'height',
			[
				'label'      => esc_html__( 'Height', 'white-sage-elementor-widgets' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'vh' ],
				'range'      => [
					'px' => [ 'min' => 100, 'max' => 1000 ],
					'vh' => [ 'min' => 10, 'max' => 100 ],
				],
				'default'    => [ 'unit' => 'px', 'size' => 400 ],
				'selectors'  => [ '{{WRAPPER}} .mew-video-container' => 'height: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'accent_color',
			[
				'label'     => esc_html__( 'Controls Accent Color', 'white-sage-elementor-widgets' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => [ '{{WRAPPER}} .mew-video-container' => '--mew-accent: {{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$source   = $settings['source'];

		$video_data = [ 'source' => $source ];

		switch ( $source ) {
			case 'self_host':
				$video_data['self_host_file']   = $settings['self_host_file'];
				$video_data['self_host_poster'] = $settings['self_host_poster'];
				break;
			case 'youtube':
				$video_data['youtube_url'] = $settings['youtube_url'];
				break;
			case 'vimeo':
				$video_data['vimeo_url']    = $settings['vimeo_url'];
				$video_data['vimeo_poster'] = $settings['vimeo_poster'];
				break;
			case 'cdn':
				$video_data['cdn_url']    = $settings['cdn_url'];
				$video_data['cdn_poster'] = $settings['cdn_poster'];
				break;
		}

		mew_render_video(
			$video_data,
			[
				'behavior'           => $settings['behavior'],
				'autoplay'           => 'yes' === $settings['autoplay'],
				'autoplay_on_scroll' => 'yes' === $settings['autoplay_on_scroll'],
				'controls'           => 'yes' === $settings['controls'],
				'popup_autoplay'     => 'yes' === $settings['popup_autoplay'],
				'popup_controls'     => 'yes' === $settings['popup_controls'],
				'muted'              => 'yes' === $settings['muted'],
				'loop'               => 'yes' === $settings['loop'],
			]
		);
	}
}
