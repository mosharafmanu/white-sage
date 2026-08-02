/**
 * Video behaviors — hover play/pause, custom autoplay controls,
 * pause-on-load, and scroll-gated autoplay with a low-power-mode fallback.
 * Ported from mosharaf-core's video-behaviors.js (onclick-popup is handled
 * separately by video-popup.js).
 */
( function () {
	'use strict';

	/**
	 * @param {ParentNode} [root] Scope to (re-)initialize. Defaults to the
	 *   whole document — pass a specific widget wrapper when re-initializing
	 *   just that widget (see the Elementor `frontend/element_ready` hook
	 *   at the bottom of this file).
	 */
	function initializeVideoBehaviors( root ) {
		( root || document ).querySelectorAll( 'video[data-behavior]' ).forEach( function ( video ) {
			switch ( video.getAttribute( 'data-behavior' ) ) {
				case 'hover':
					initializeHoverBehavior( video );
					break;
				case 'autoplay':
					initializeAutoplayControls( video );
					break;
			}
		} );
	}

	function initializeAutoplayControls( video ) {
		const container = video.closest( '.mew-video-container' );
		if ( ! container || video.dataset.mewInitialized ) {
			return;
		}
		video.dataset.mewInitialized = 'true';

		// Flag shared between the pause-on-load handler and the custom
		// controls: lets a real user click override the forced pause.
		let userHasClickedPlay = false;

		// behavior=autoplay but the widget's "Autoplay" toggle is off (and
		// it's not scroll-gated either): the <video autoplay> attribute is
		// still present (to load the first frame/poster), so pause it back
		// immediately and only allow playback once the user clicks the video.
		if ( 'true' === video.getAttribute( 'data-pause-on-load' ) ) {
			if ( ! video.paused ) {
				video.pause();
				video.currentTime = 0;
			}

			video.addEventListener( 'play', function () {
				if ( ! userHasClickedPlay ) {
					video.pause();
					video.currentTime = 0;
				}
			} );

			video.addEventListener( 'click', function () {
				if ( video.paused ) {
					userHasClickedPlay = true;
					video.play();
				}
			} );
		}

		// Scroll-gated autoplay takes priority over — and works independently
		// of — whether custom controls exist below.
		const autoplayOnScroll = 'true' === video.getAttribute( 'data-autoplay-on-scroll' );
		if ( autoplayOnScroll ) {
			initializeAutoplayOnScroll( video );
		}

		const controlsWrapper = container.querySelector( '.mew-video-controls' );
		if ( ! controlsWrapper ) {
			return;
		}

		const playPauseBtn = controlsWrapper.querySelector( '.mew-video-play-pause-btn' );
		const muteBtn = controlsWrapper.querySelector( '.mew-video-mute-btn' );
		if ( ! playPauseBtn || ! muteBtn ) {
			return;
		}

		const desiredMuted = video.getAttribute( 'data-desired-muted' ) === 'true';

		function updatePlayPauseButton() {
			playPauseBtn.classList.toggle( 'is-playing', ! video.paused );
		}

		function updateMuteButton() {
			muteBtn.classList.toggle( 'is-muted', video.muted );
		}

		playPauseBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( video.paused ) {
				userHasClickedPlay = true;
				const playPromise = video.play();
				if ( playPromise !== undefined ) {
					playPromise.catch( function () {} );
				}
			} else {
				video.pause();
			}
		} );

		muteBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			video.muted = ! video.muted;
			updateMuteButton();
		} );

		video.addEventListener( 'play', function () {
			if ( ! desiredMuted && video.muted ) {
				video.muted = false;
			}
			updatePlayPauseButton();
		} );
		video.addEventListener( 'pause', updatePlayPauseButton );
		video.addEventListener( 'volumechange', updateMuteButton );

		updatePlayPauseButton();
		updateMuteButton();
	}

	function initializeHoverBehavior( video ) {
		const trigger = video.closest( '.mew-video-container' ) || video.parentNode;
		if ( ! trigger ) {
			return;
		}

		trigger.addEventListener( 'mouseenter', function () {
			const playPromise = video.play();
			if ( playPromise !== undefined ) {
				playPromise.catch( function () {} );
			}
		} );

		trigger.addEventListener( 'mouseleave', function () {
			video.pause();
			video.currentTime = 0;
		} );
	}

	function initializeAutoplayOnScroll( video ) {
		// The autoplay attribute is present only to prime the first frame —
		// pause it back immediately; playback resumes once ~50% in view.
		if ( ! video.paused ) {
			video.pause();
			video.currentTime = 0;
		}

		let hasEnteredViewport = false;
		video.addEventListener( 'play', function () {
			if ( ! hasEnteredViewport ) {
				video.pause();
				video.currentTime = 0;
			}
		} );

		if ( ! ( 'IntersectionObserver' in window ) ) {
			hasEnteredViewport = true;
			const playPromise = video.play();
			if ( playPromise !== undefined ) {
				playPromise.catch( function () {
					showLowPowerModeControls( video );
				} );
			}
			return;
		}

		let isVideoPlaying = false;

		const observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						hasEnteredViewport = true;
						if ( ! isVideoPlaying ) {
							const playPromise = entry.target.play();
							if ( playPromise !== undefined ) {
								playPromise
									.then( function () {
										isVideoPlaying = true;
										hideLowPowerModeControls( entry.target );
									} )
									.catch( function () {
										isVideoPlaying = false;
										showLowPowerModeControls( entry.target );
									} );
							}
						}
					} else {
						hasEnteredViewport = false;
						if ( isVideoPlaying && ! entry.target.paused ) {
							entry.target.pause();
							entry.target.currentTime = 0;
							isVideoPlaying = false;
						}
					}
				} );
			},
			{ threshold: 0.5, rootMargin: '0px 0px -50px 0px' }
		);

		video.addEventListener( 'play', function () {
			isVideoPlaying = true;
		} );
		video.addEventListener( 'pause', function () {
			isVideoPlaying = false;
		} );
		video.addEventListener( 'ended', function () {
			isVideoPlaying = false;
		} );

		observer.observe( video );
	}

	function showLowPowerModeControls( video ) {
		const container = video.closest( '.mew-video-container' );
		const overlay = container && container.querySelector( '.mew-video-low-power-overlay' );
		if ( ! overlay ) {
			return;
		}

		overlay.classList.add( 'is-visible' );

		const playBtn = overlay.querySelector( '.mew-video-low-power-play-btn' );
		if ( playBtn ) {
			playBtn.addEventListener(
				'click',
				function ( e ) {
					e.stopPropagation();
					video
						.play()
						.then( function () {
							overlay.classList.remove( 'is-visible' );
						} )
						.catch( function () {} );
				},
				{ once: true }
			);
		}
	}

	function hideLowPowerModeControls( video ) {
		const container = video.closest( '.mew-video-container' );
		const overlay = container && container.querySelector( '.mew-video-low-power-overlay' );
		if ( overlay ) {
			overlay.classList.remove( 'is-visible' );
		}
	}

	window.mewReinitializeVideoBehaviors = initializeVideoBehaviors;

	// See the matching comment in video-popup.js: Elementor re-renders a
	// widget's DOM via AJAX on every editor settings change, which a
	// one-time DOMContentLoaded listener never sees.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/mew-video.default', function ( $scope ) {
			initializeVideoBehaviors( $scope[ 0 ] || $scope );
		} );
	} else if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initializeVideoBehaviors();
		} );
	} else {
		initializeVideoBehaviors();
	}
} )();
