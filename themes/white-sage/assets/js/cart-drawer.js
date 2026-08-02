/*
 * White Sage — side cart drawer.
 *
 * Progressive enhancement: the header cart icon is a plain link to /cart/, so
 * with JavaScript off it still works. This intercepts the click and opens the
 * drawer instead, and opens it automatically whenever something is added —
 * either on WooCommerce's added_to_cart event (AJAX adds from the shop cards)
 * or via a server-set flag on the next load (the single product Buy Now button
 * is an ordinary form POST). Never auto-opens on Cart or Checkout.
 */
( function ( $ ) {
	'use strict';

	var root = document.querySelector( '[data-ws-drawer]' );

	if ( ! root ) {
		return;
	}

	var drawer = root.querySelector( '.ws-drawer' );
	var scrim = root.querySelector( '.ws-drawer__scrim' );
	var noAutoOpen = root.hasAttribute( 'data-ws-no-autoopen' );
	var lastFocused = null;

	var FOCUSABLE =
		'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

	function isOpen() {
		return root.classList.contains( 'is-open' );
	}

	function open() {
		if ( isOpen() ) {
			return;
		}

		lastFocused = document.activeElement;

		scrim.hidden = false;
		drawer.hidden = false;
		drawer.setAttribute( 'aria-hidden', 'false' );

		// Next frame, so the transition has a from-state to animate out of.
		window.requestAnimationFrame( function () {
			root.classList.add( 'is-open' );
			document.body.classList.add( 'ws-drawer-open' );
		} );

		var first = drawer.querySelector( FOCUSABLE );
		if ( first ) {
			first.focus();
		}
	}

	function close() {
		if ( ! isOpen() ) {
			return;
		}

		root.classList.remove( 'is-open' );
		document.body.classList.remove( 'ws-drawer-open' );
		drawer.setAttribute( 'aria-hidden', 'true' );

		// Wait for the slide-out before removing it from the a11y tree.
		window.setTimeout( function () {
			if ( ! isOpen() ) {
				drawer.hidden = true;
				scrim.hidden = true;
			}
		}, 300 );

		if ( lastFocused && document.contains( lastFocused ) ) {
			lastFocused.focus();
		}
	}

	// Keep tabbing inside the drawer while it is open.
	function trapFocus( e ) {
		if ( e.key !== 'Tab' || ! isOpen() ) {
			return;
		}

		var items = Array.prototype.filter.call(
			drawer.querySelectorAll( FOCUSABLE ),
			function ( el ) {
				return el.offsetParent !== null;
			}
		);

		if ( ! items.length ) {
			return;
		}

		var first = items[ 0 ];
		var last = items[ items.length - 1 ];

		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			close();
		}
		trapFocus( e );
	} );

	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-ws-drawer-close]' ) ) {
			e.preventDefault();
			close();
		}
	} );

	// The header cart icon: an <a href="/cart/"> rendered by Elementor. Matching
	// on the href keeps this working if the widget is ever rebuilt.
	$( document ).on( 'click', '.elementor-location-header a[href*="/cart"]', function ( e ) {
		// Let modified clicks (new tab, etc.) behave normally.
		if ( e.metaKey || e.ctrlKey || e.shiftKey || e.which === 2 ) {
			return;
		}

		e.preventDefault();
		open();
	} );

	/*
	 * Give every header cart icon a live count badge to hang the cart fragment
	 * on. There is more than one — Elementor renders separate desktop and mobile
	 * icons — and WooCommerce's fragment replacement updates all matches, so
	 * every icon has to carry a badge or they fall out of step.
	 */
	function ensureBadge() {
		var icons = document.querySelectorAll( '.elementor-location-header a[href*="/cart"]' );

		if ( ! icons.length ) {
			return;
		}

		var source = document.querySelector( '.ws-drawer__count' );
		var count = source ? parseInt( source.textContent, 10 ) || 0 : 0;

		Array.prototype.forEach.call( icons, function ( icon ) {
			if ( icon.querySelector( '.ws-cart-count' ) ) {
				return;
			}

			var badge = document.createElement( 'span' );
			badge.className = 'ws-cart-count' + ( count ? '' : ' ws-cart-count--empty' );
			badge.setAttribute( 'data-count', count );
			badge.textContent = count;
			icon.appendChild( badge );
		} );
	}

	// AJAX adds from the shop cards.
	$( document.body ).on( 'added_to_cart', function () {
		ensureBadge();
		if ( ! noAutoOpen ) {
			open();
		}
	} );

	// Fragments replace the badge wholesale; re-create it if it ever goes missing.
	$( document.body ).on( 'wc_fragments_refreshed wc_fragments_loaded', ensureBadge );

	// Removing the last item should not leave a stale drawer behind.
	$( document ).on( 'click', '.ws-drawer__remove', function ( e ) {
		e.preventDefault();

		var $link = $( this );
		var key = $link.data( 'cart_item_key' );

		$link.closest( '.ws-drawer__item' ).addClass( 'is-busy' );

		$.post(
			woocommerce_params.wc_ajax_url.toString().replace( '%%endpoint%%', 'remove_from_cart' ),
			{ cart_item_key: key },
			function ( data ) {
				if ( data && data.fragments ) {
					$.each( data.fragments, function ( key, value ) {
						$( key ).replaceWith( value );
					} );
					$( document.body ).trigger( 'wc_fragments_refreshed' );
				} else {
					window.location.href = $link.attr( 'href' );
				}
			}
		).fail( function () {
			window.location.href = $link.attr( 'href' );
		} );
	} );

	ensureBadge();

	// Server said this page load followed a non-AJAX add.
	if ( root.hasAttribute( 'data-ws-open-now' ) && ! noAutoOpen ) {
		open();
	}
} )( jQuery );
