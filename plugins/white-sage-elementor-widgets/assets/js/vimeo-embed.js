/**
 * Inline Vimeo embeds (autoplay / hover behaviors) via jquery.mb.vimeo_player,
 * bridged to the same custom play/pause/mute controls used for self-hosted
 * <video> elements — an <iframe> has no .play()/.pause()/.muted the controls
 * in video-behaviors.js could call directly, so this drives the Vimeo Player
 * JS API instead. The onclick-popup case doesn't need this: it builds a
 * plain iframe on demand (see video-popup.js) using the standalone Vimeo
 * player's own chrome.
 */
( function ( $ ) {
	'use strict';

	if ( ! $ || ! $.fn.vimeo_player ) {
		return;
	}

	/**
	 * @param {Element|jQuery} [root] Scope to (re-)initialize. Defaults to
	 *   the whole document — see the matching comment in video-behaviors.js.
	 */
	function initializeVimeoEmbeds( root ) {
		const $scope = $( root || document );
		const $embeds = $scope.find( '.mew-vimeo-embed[data-vimeo-id]' ).add( $scope.filter( '.mew-vimeo-embed[data-vimeo-id]' ) );

		$embeds.each( function () {
			const $embed = $( this );
			if ( $embed.data( 'mewInitialized' ) ) {
				return;
			}
			$embed.data( 'mewInitialized', true );

			const $container = $embed.closest( '.mew-video-container' );
			const behavior = $container.attr( 'data-behavior' ) || 'autoplay';
			const autoplayOnScroll = 'true' === $embed.attr( 'data-autoplay-on-scroll' );

			$embed.vimeo_player( {
				videoURL: $embed.attr( 'data-vimeo-id' ),
				containment: 'self',
				autoPlay: 'hover' !== behavior && ! autoplayOnScroll && 'true' === $embed.attr( 'data-autoplay' ),
				mute: 'true' === $embed.attr( 'data-muted' ),
				loop: 'true' === $embed.attr( 'data-loop' ),
				showControls: false,
				playOnMobile: true,
			} );

			if ( 'hover' === behavior ) {
				initializeHover( $embed, $container );
			} else if ( 'autoplay' === behavior ) {
				if ( autoplayOnScroll ) {
					initializeAutoplayOnScroll( $embed );
				}
				initializeControls( $embed, $container );
			}
		} );
	}

	function initializeAutoplayOnScroll( $embed ) {
		if ( ! ( 'IntersectionObserver' in window ) ) {
			$embed.v_play();
			return;
		}

		const observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						$embed.v_play();
					} else {
						$embed.v_pause();
					}
				} );
			},
			{ threshold: 0.5, rootMargin: '0px 0px -50px 0px' }
		);

		observer.observe( $embed.get( 0 ) );
	}

	function initializeHover( $embed, $container ) {
		$container.on( 'mouseenter', function () {
			$embed.v_play();
		} );
		$container.on( 'mouseleave', function () {
			$embed.v_pause();
		} );
	}

	function initializeControls( $embed, $container ) {
		const $controlsWrapper = $container.find( '.mew-video-controls' ).first();
		if ( ! $controlsWrapper.length ) {
			return;
		}

		const $playPauseBtn = $controlsWrapper.find( '.mew-video-play-pause-btn' );
		const $muteBtn = $controlsWrapper.find( '.mew-video-mute-btn' );
		const desiredMuted = 'true' === $embed.attr( 'data-desired-muted' );

		$playPauseBtn.on( 'click', function ( e ) {
			e.preventDefault();
			$embed.v_toggle_play();
		} );

		$muteBtn.on( 'click', function ( e ) {
			e.preventDefault();
			$embed.v_toggle_volume();
			$muteBtn.toggleClass( 'is-muted', !! $embed.get( 0 ).isMute );
		} );

		$embed.on( 'VPPlay', function () {
			$playPauseBtn.addClass( 'is-playing' );
			if ( ! desiredMuted && $embed.get( 0 ).isMute ) {
				$embed.v_unmute();
				$muteBtn.removeClass( 'is-muted' );
			}
		} );

		$embed.on( 'VPPause', function () {
			$playPauseBtn.removeClass( 'is-playing' );
		} );
	}

	window.mewReinitializeVimeoEmbeds = initializeVimeoEmbeds;

	// See the matching comment in video-behaviors.js: Elementor re-renders a
	// widget's DOM via AJAX on every editor settings change, which a
	// one-time DOMContentLoaded listener never sees.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/mew-video.default', function ( $scope ) {
			initializeVimeoEmbeds( $scope[ 0 ] || $scope );
		} );
	} else if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initializeVimeoEmbeds();
		} );
	} else {
		initializeVimeoEmbeds();
	}
} )( window.jQuery );
