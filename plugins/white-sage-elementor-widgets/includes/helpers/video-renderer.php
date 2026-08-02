<?php
/**
 * Multi-source video renderer — ported from mosharaf-core's
 * mosharaf_render_video() family. Supports self-hosted files, YouTube,
 * Vimeo and a raw CDN URL, each with autoplay / hover / onclick-popup
 * behaviors. CSS/JS are registered (not enqueued) by Plugin::register_assets()
 * and pulled in here only when a video actually renders.
 *
 * @package WhiteSageElementorWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mew_render_video' ) ) {
	/**
	 * @param array $video_data {
	 *     @type string     $source            'self_host' | 'youtube' | 'vimeo' | 'cdn'.
	 *     @type int|array  $self_host_file    Attachment (self_host only).
	 *     @type int|array  $self_host_poster  Attachment (self_host only).
	 *     @type string     $youtube_url       (youtube only).
	 *     @type string     $vimeo_url         (vimeo only).
	 *     @type int|array  $vimeo_poster      (vimeo only).
	 *     @type string     $cdn_url           (cdn only).
	 *     @type int|array  $cdn_poster        (cdn only).
	 * }
	 * @param array $args {
	 *     @type string $behavior           'autoplay' | 'hover' | 'onclick-popup'.
	 *     @type bool   $autoplay
	 *     @type bool   $autoplay_on_scroll Delay playback until the video is ~50% in view (self-hosted/vimeo/cdn only).
	 *     @type bool   $controls
	 *     @type bool   $muted
	 *     @type bool   $loop
	 *     @type string $width
	 *     @type string $height
	 *     @type string $class
	 *     @type string $container_class
	 *     @type bool   $echo
	 * }
	 * @return string|void
	 */
	function mew_render_video( $video_data, $args = [] ) {
		$args = wp_parse_args( $args, [
			'behavior'           => 'autoplay',
			'autoplay'           => true,
			'autoplay_on_scroll' => false,
			'controls'           => true,
			'popup_autoplay'     => true,
			'popup_controls'     => true,
			'muted'              => false,
			'loop'               => false,
			'width'              => '100%',
			'height'             => 'auto',
			'class'              => '',
			'container_class'    => '',
			'echo'               => true,
		] );

		if ( empty( $video_data ) || ! is_array( $video_data ) ) {
			return '';
		}

		$source = $video_data['source'] ?? '';
		if ( empty( $source ) ) {
			return '';
		}

		switch ( $source ) {
			case 'self_host':
				$video_html = mew_render_self_hosted_video( $video_data, $args );
				break;
			case 'youtube':
				$video_html = mew_render_youtube_video( $video_data, $args );
				break;
			case 'vimeo':
				$video_html = mew_render_vimeo_video( $video_data, $args );
				break;
			case 'cdn':
				$video_html = mew_render_cdn_video( $video_data, $args );
				break;
			default:
				$video_html = '';
		}

		if ( empty( $video_html ) ) {
			return '';
		}

		wp_enqueue_style( 'mew-video' );
		wp_enqueue_script( 'mew-video-behaviors' );

		if ( 'onclick-popup' === $args['behavior'] ) {
			wp_enqueue_script( 'mew-video-popup' );
		}

		if ( 'vimeo' === $source && 'onclick-popup' !== $args['behavior'] && false !== strpos( $video_html, 'mew-vimeo-embed' ) ) {
			wp_enqueue_script( 'mew-vimeo-player' );
			wp_enqueue_script( 'mew-vimeo-embed' );
		}

		$container_class = 'mew-video-container';
		if ( $args['container_class'] ) {
			$container_class .= ' ' . esc_attr( $args['container_class'] );
		}

		$html = '<div class="' . $container_class . '" data-behavior="' . esc_attr( $args['behavior'] ) . '">';
		$html .= $video_html;

		if ( 'onclick-popup' === $args['behavior'] ) {
			$html .= '<div class="mew-video-play-overlay">';
			$html .= '<button class="mew-video-play-button" aria-label="' . esc_attr__( 'Play Video', 'white-sage-elementor-widgets' ) . '">';
			$html .= mew_render_video_control_icon( 'play' );
			$html .= '</button>';
			$html .= '</div>';
		}

		if ( 'autoplay' === $args['behavior'] && $args['controls'] && 'youtube' !== $source ) {
			// Fallback shown by JS only if the browser silently blocks the
			// autoplay attempt (autoplay policies vary by browser/context —
			// e.g. inside an iframe without an explicit autoplay permission,
			// such as the Elementor editor's preview). Without this, a
			// blocked autoplay just fails with nothing to click.
			if ( $args['autoplay_on_scroll'] || $args['autoplay'] ) {
				$html .= '<div class="mew-video-low-power-overlay">';
				$html .= '<button class="mew-video-play-button mew-video-low-power-play-btn" aria-label="' . esc_attr__( 'Play Video', 'white-sage-elementor-widgets' ) . '">';
				$html .= mew_render_video_control_icon( 'play' );
				$html .= '</button>';
				$html .= '</div>';
			}

			$html .= mew_render_video_autoplay_controls( [ 'echo' => false ] );
		}

		$html .= '</div>';

		if ( $args['echo'] ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		return $html;
	}
}

if ( ! function_exists( 'mew_resolve_attachment' ) ) {
	/**
	 * Normalise an ID or media-control array into ['id' => int, 'url' => string].
	 *
	 * @param int|array $field
	 * @return array{id:int,url:string}
	 */
	function mew_resolve_attachment( $field ) {
		if ( is_array( $field ) ) {
			$id  = intval( $field['id'] ?? $field['ID'] ?? 0 );
			$url = $field['url'] ?? ( $id ? wp_get_attachment_url( $id ) : '' );
			return [ 'id' => $id, 'url' => $url ];
		}
		if ( is_numeric( $field ) ) {
			$id = intval( $field );
			return [ 'id' => $id, 'url' => wp_get_attachment_url( $id ) ];
		}
		return [ 'id' => 0, 'url' => '' ];
	}
}

if ( ! function_exists( 'mew_video_attrs' ) ) {
	/**
	 * Shared <video> attribute logic across self-hosted / vimeo / cdn sources.
	 *
	 * @return array{autoplay:bool,muted:bool}
	 */
	function mew_video_attrs( $args ) {
		$autoplay = false;
		$muted    = $args['muted'];

		if ( 'autoplay' === $args['behavior'] ) {
			// Always add the autoplay attribute for 'autoplay' behavior so the
			// browser loads the first frame/poster immediately; JS pauses it
			// right away (data-pause-on-load) when neither autoplay nor
			// autoplay_on_scroll actually asked for playback to start.
			$autoplay = true;
			if ( $args['autoplay_on_scroll'] || $args['autoplay'] ) {
				$muted = true; // Browsers require muted for autoplay.
			}
		} elseif ( 'hover' === $args['behavior'] ) {
			$autoplay = false;
			$muted    = true; // Browsers require muted for hover autoplay.
		} elseif ( 'onclick-popup' === $args['behavior'] ) {
			// The trigger never plays before the popup opens — always mute
			// it defensively (there's no "Autoplay" control exposed for
			// this behavior; whether the *popup* autoplays is decided by
			// $args['popup_autoplay'] instead, once the user opens it).
			$autoplay = false;
			$muted    = true;
		}

		return [ 'autoplay' => $autoplay, 'muted' => $muted ];
	}
}

if ( ! function_exists( 'mew_render_video_tag' ) ) {
	/**
	 * Build a <video> tag shared by self-hosted / vimeo / cdn sources.
	 *
	 * @param string $src_url    Source URL.
	 * @param string $mime_type  e.g. 'video/mp4'.
	 * @param string $poster_url Optional poster URL.
	 * @param array  $args       Renderer args (see mew_render_video()).
	 * @return string
	 */
	function mew_render_video_tag( $src_url, $mime_type, $poster_url, $args ) {
		$state = mew_video_attrs( $args );

		$html  = '<video ';
		$html .= 'width="' . esc_attr( $args['width'] ) . '" ';
		$html .= 'height="' . esc_attr( $args['height'] ) . '" ';
		if ( $poster_url ) {
			$html .= 'poster="' . esc_url( $poster_url ) . '" ';
		}
		// Native controls are only ever meaningful outside our two custom-UI
		// behaviors: 'autoplay' gets the custom play/pause/mute overlay, and
		// 'onclick-popup's trigger sits under a play-button overlay (with its
		// own custom controls inside the modal) — a native scrubber under
		// either would just look broken.
		if ( $args['controls'] && ! in_array( $args['behavior'], [ 'autoplay', 'onclick-popup' ], true ) ) {
			$html .= 'controls ';
		}
		if ( $state['autoplay'] ) {
			$html .= 'autoplay ';
		}
		if ( $state['muted'] ) {
			$html .= 'muted ';
		}
		if ( $args['loop'] ) {
			$html .= 'loop ';
		}
		// A deferred/scroll-gated video shouldn't fully download until it's
		// actually about to play — 'metadata' is enough to know dimensions.
		if ( $args['autoplay_on_scroll'] ) {
			$html .= 'preload="metadata" ';
		}
		$html .= 'playsinline ';
		$html .= 'data-behavior="' . esc_attr( $args['behavior'] ) . '" ';
		$html .= 'data-desired-muted="' . ( $args['muted'] ? 'true' : 'false' ) . '" ';
		if ( $args['autoplay_on_scroll'] ) {
			$html .= 'data-autoplay-on-scroll="true" ';
		}
		if ( 'autoplay' === $args['behavior'] && ! $args['autoplay'] && ! $args['autoplay_on_scroll'] ) {
			$html .= 'data-pause-on-load="true" ';
		}
		if ( 'onclick-popup' === $args['behavior'] ) {
			// Read by video-popup.js when it opens the modal — without these,
			// the cloned popup video never autoplays and never gets its
			// custom play/pause/mute controls, regardless of the widget's
			// "Autoplay Inside Popup" / "Show Controls Inside Popup" toggles.
			if ( $args['popup_autoplay'] ) {
				$html .= 'data-popup-autoplay="true" ';
			}
			if ( $args['popup_controls'] ) {
				$html .= 'data-popup-controls="true" ';
			}
		}
		if ( $args['class'] ) {
			$html .= 'class="' . esc_attr( $args['class'] ) . '" ';
		}
		$html .= '>';
		$html .= '<source src="' . esc_url( $src_url ) . '" type="' . esc_attr( $mime_type ) . '">';
		$html .= esc_html__( 'Your browser does not support the video tag.', 'white-sage-elementor-widgets' );
		$html .= '</video>';

		return $html;
	}
}

if ( ! function_exists( 'mew_render_self_hosted_video' ) ) {
	function mew_render_self_hosted_video( $video_data, $args ) {
		$file = mew_resolve_attachment( $video_data['self_host_file'] ?? null );
		if ( empty( $file['url'] ) ) {
			return '';
		}

		$poster    = mew_resolve_attachment( $video_data['self_host_poster'] ?? null );
		$mime_type = $file['id'] ? get_post_mime_type( $file['id'] ) : 'video/mp4';

		return mew_render_video_tag( $file['url'], $mime_type ?: 'video/mp4', $poster['url'], $args );
	}
}

if ( ! function_exists( 'mew_render_vimeo_video' ) ) {
	function mew_render_vimeo_video( $video_data, $args ) {
		$vimeo_url = $video_data['vimeo_url'] ?? '';
		if ( empty( $vimeo_url ) ) {
			return '';
		}

		$poster = mew_resolve_attachment( $video_data['vimeo_poster'] ?? null );

		// A vimeo.com/NNN page URL is a real Vimeo embed; a direct file/CDN
		// URL (e.g. Vimeo's own progressive download link) plays natively.
		if ( preg_match( '#vimeo\.com/(\d+)#', $vimeo_url, $matches ) ) {
			$vimeo_id = $matches[1];

			// onclick-popup: a static poster triggers a plain iframe built on
			// click (see video-popup.js) — the standalone Vimeo player chrome
			// inside that iframe is enough; no need for the JS API there.
			if ( 'onclick-popup' === $args['behavior'] ) {
				$poster_url = $poster['url'] ?: ( $args['poster'] ?? '' );
				return sprintf(
					'<img src="%1$s" alt="%2$s" data-vimeo-id="%3$s"%4$s%5$s style="width:100%%;height:100%%;object-fit:cover;display:block;" />',
					$poster_url ? esc_url( $poster_url ) : 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBTAA7',
					esc_attr__( 'Video thumbnail', 'mosharaf-elementor-widgets' ),
					esc_attr( $vimeo_id ),
					$args['popup_autoplay'] ? ' data-popup-autoplay="true"' : '',
					$args['class'] ? ' class="' . esc_attr( $args['class'] ) . '"' : ''
				);
			}

			// Inline autoplay / hover: use the Vimeo Player JS API (via the
			// bundled jquery.mb.vimeo_player) so the SAME custom play/pause/
			// mute controls that drive a self-hosted <video> can drive Vimeo
			// too — a bare <iframe> has no .play()/.pause()/.muted the
			// controls could call directly.
			$state = mew_video_attrs( $args );
			$attrs  = ' data-vimeo-id="' . esc_attr( $vimeo_id ) . '"';
			$attrs .= ' data-autoplay="' . ( $state['autoplay'] ? 'true' : 'false' ) . '"';
			$attrs .= ' data-muted="' . ( $state['muted'] ? 'true' : 'false' ) . '"';
			$attrs .= ' data-desired-muted="' . ( $args['muted'] ? 'true' : 'false' ) . '"';
			$attrs .= ' data-loop="' . ( $args['loop'] ? 'true' : 'false' ) . '"';
			if ( $args['autoplay_on_scroll'] ) {
				$attrs .= ' data-autoplay-on-scroll="true"';
			}
			$class  = 'mew-vimeo-embed' . ( $args['class'] ? ' ' . esc_attr( $args['class'] ) : '' );

			return '<div class="' . esc_attr( $class ) . '"' . $attrs . '></div>';
		}

		return mew_render_video_tag( $vimeo_url, 'video/mp4', $poster['url'], $args );
	}
}

if ( ! function_exists( 'mew_render_cdn_video' ) ) {
	function mew_render_cdn_video( $video_data, $args ) {
		$cdn_url = $video_data['cdn_url'] ?? '';
		if ( empty( $cdn_url ) ) {
			return '';
		}

		$poster = mew_resolve_attachment( $video_data['cdn_poster'] ?? null );

		return mew_render_video_tag( $cdn_url, 'video/mp4', $poster['url'], $args );
	}
}

if ( ! function_exists( 'mew_render_youtube_video' ) ) {
	function mew_render_youtube_video( $video_data, $args ) {
		$youtube_url = $video_data['youtube_url'] ?? '';
		if ( empty( $youtube_url ) ) {
			return '';
		}

		$video_id = '';
		if ( preg_match( '/youtube\.com\/watch\?v=([^\&\?\/]+)/', $youtube_url, $matches )
			|| preg_match( '/youtube\.com\/embed\/([^\&\?\/]+)/', $youtube_url, $matches )
			|| preg_match( '/youtu\.be\/([^\&\?\/]+)/', $youtube_url, $matches )
		) {
			$video_id = $matches[1];
		}

		if ( empty( $video_id ) ) {
			return '';
		}

		if ( 'onclick-popup' === $args['behavior'] ) {
			$thumbnail_url = 'https://img.youtube.com/vi/' . $video_id . '/maxresdefault.jpg';
			return sprintf(
				'<img src="%s" alt="%s" data-youtube-id="%s"%s%s style="width:100%%;height:auto;display:block;" />',
				esc_url( $thumbnail_url ),
				esc_attr__( 'Video thumbnail', 'white-sage-elementor-widgets' ),
				esc_attr( $video_id ),
				$args['popup_autoplay'] ? ' data-popup-autoplay="true"' : '',
				$args['class'] ? ' class="' . esc_attr( $args['class'] ) . '"' : ''
			);
		}

		$params = [ 'rel=0', 'playsinline=1' ];
		if ( $args['autoplay'] ) {
			$params[] = 'autoplay=1';
		}
		if ( $args['muted'] ) {
			$params[] = 'mute=1';
		}
		if ( $args['loop'] ) {
			$params[] = 'loop=1';
			$params[] = 'playlist=' . $video_id;
		}

		$embed_url = 'https://www.youtube.com/embed/' . $video_id . '?' . implode( '&', $params );

		return sprintf(
			'<iframe width="%s" height="%s" src="%s" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>',
			esc_attr( $args['width'] ),
			esc_attr( $args['height'] ),
			esc_url( $embed_url )
		);
	}
}

if ( ! function_exists( 'mew_render_video_autoplay_controls' ) ) {
	function mew_render_video_autoplay_controls( $args = [] ) {
		$args = wp_parse_args( $args, [ 'class' => '', 'echo' => true ] );

		$class = $args['class'] ? ' ' . esc_attr( $args['class'] ) : '';

		$html  = '<div class="mew-video-controls' . $class . '">';
		$html .= '<button class="mew-video-control-btn mew-video-play-pause-btn" aria-label="' . esc_attr__( 'Play/Pause', 'white-sage-elementor-widgets' ) . '">';
		$html .= mew_render_video_control_icon( 'play' );
		$html .= mew_render_video_control_icon( 'pause' );
		$html .= '</button>';
		$html .= '<button class="mew-video-control-btn mew-video-mute-btn" aria-label="' . esc_attr__( 'Mute/Unmute', 'white-sage-elementor-widgets' ) . '">';
		$html .= mew_render_video_control_icon( 'unmute' );
		$html .= mew_render_video_control_icon( 'mute' );
		$html .= '</button>';
		$html .= '</div>';

		if ( $args['echo'] ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		return $html;
	}
}

if ( ! function_exists( 'mew_render_video_control_icon' ) ) {
	function mew_render_video_control_icon( $icon ) {
		$icons = [
			'play'   => '<svg class="mew-icon-play" xmlns="http://www.w3.org/2000/svg" width="22" height="26" viewBox="0 0 22 26" fill="none"><path d="M4.07991 0.394447C3.25275 -0.114144 2.21321 -0.130911 1.36928 0.344147C0.525358 0.819204 0 1.71343 0 2.6859V22.3589C0 23.3313 0.525358 24.2256 1.36928 24.7006C2.21321 25.1757 3.25275 25.1533 4.07991 24.6503L20.176 14.8138C20.9752 14.3276 21.4614 13.4613 21.4614 12.5224C21.4614 11.5835 20.9752 10.7228 20.176 10.2309L4.07991 0.394447Z" fill="currentColor"/></svg>',
			'pause'  => '<svg class="mew-icon-pause" xmlns="http://www.w3.org/2000/svg" width="21" height="25" viewBox="0 0 21 25" fill="none"><path d="M3.125 0C1.39974 0 0 1.39974 0 3.125V21.875C0 23.6003 1.39974 25 3.125 25H5.20833C6.93359 25 8.33333 23.6003 8.33333 21.875V3.125C8.33333 1.39974 6.93359 0 5.20833 0H3.125ZM15.625 0C13.8997 0 12.5 1.39974 12.5 3.125V21.875C12.5 23.6003 13.8997 25 15.625 25H17.7083C19.4336 25 20.8333 23.6003 20.8333 21.875V3.125C20.8333 1.39974 19.4336 0 17.7083 0H15.625Z" fill="currentColor"/></svg>',
			'mute'   => '<svg class="mew-icon-mute" xmlns="http://www.w3.org/2000/svg" width="25" height="20" viewBox="0 0 25 20" fill="none"><path d="M13.0697 0.120707C13.5689 0.346421 13.8901 0.841256 13.8901 1.38818V18.0563C13.8901 18.6032 13.5689 19.0981 13.0697 19.3238C12.5705 19.5495 11.9845 19.4583 11.5765 19.0937L5.72098 13.8893H2.77802C1.24577 13.8893 0 12.6435 0 11.1112V8.33323C0 6.80098 1.24577 5.55521 2.77802 5.55521H5.72098L11.5765 0.350762C11.9845 -0.0138529 12.5705 -0.100666 13.0697 0.120707ZM18.4478 5.85905L20.8351 8.24641L23.2225 5.85905C23.6305 5.45103 24.2903 5.45103 24.694 5.85905C25.0977 6.26707 25.102 6.92685 24.694 7.33053L22.3066 9.71789L24.694 12.1053C25.102 12.5133 25.102 13.1731 24.694 13.5767C24.286 13.9804 23.6262 13.9848 23.2225 13.5767L20.8351 11.1894L18.4478 13.5767C18.0398 13.9848 17.38 13.9848 16.9763 13.5767C16.5726 13.1687 16.5683 12.5089 16.9763 12.1053L19.3637 9.71789L16.9763 7.33053C16.5683 6.92251 16.5683 6.26273 16.9763 5.85905C17.3843 5.45537 18.0441 5.45103 18.4478 5.85905Z" fill="currentColor"/></svg>',
			'unmute' => '<svg class="mew-icon-unmute" xmlns="http://www.w3.org/2000/svg" width="25" height="21" viewBox="0 0 25 21" fill="none"><path d="M13.8373 0.127797C14.3658 0.366767 14.7059 0.890664 14.7059 1.46971V19.1168C14.7059 19.6958 14.3658 20.2197 13.8373 20.4587C13.3088 20.6977 12.6884 20.6011 12.2564 20.2151L6.05699 14.705H2.94118C1.31893 14.705 0 13.3861 0 11.7638V8.82265C0 7.20041 1.31893 5.88147 2.94118 5.88147H6.05699L12.2564 0.371363C12.6884 -0.0146665 13.3088 -0.106578 13.8373 0.127797ZM21.7417 3.44581C23.727 5.06346 25 7.53129 25 10.2932C25 13.0552 23.727 15.523 21.7417 17.1407C21.2684 17.5267 20.5744 17.4532 20.1884 16.9798C19.8024 16.5065 19.8759 15.8125 20.3493 15.4265C21.8428 14.2133 22.7941 12.3658 22.7941 10.2932C22.7941 8.22063 21.8428 6.3732 20.3493 5.15537C19.8759 4.76934 19.807 4.07541 20.1884 3.60206C20.5699 3.12872 21.2684 3.05978 21.7417 3.44122V3.44581ZM18.9614 6.86952C19.9494 7.67835 20.5882 8.90997 20.5882 10.2932C20.5882 11.6765 19.9494 12.9081 18.9614 13.717C18.4881 14.103 17.7941 14.0295 17.4081 13.5561C17.0221 13.0828 17.0956 12.3888 17.5689 12.0028C18.0653 11.5984 18.3824 10.9826 18.3824 10.2932C18.3824 9.6039 18.0653 8.98809 17.5689 8.57908C17.0956 8.19305 17.0267 7.49912 17.4081 7.02577C17.7895 6.55243 18.4881 6.4835 18.9614 6.86493V6.86952Z" fill="currentColor"/></svg>',
		];

		return $icons[ $icon ] ?? '';
	}
}
