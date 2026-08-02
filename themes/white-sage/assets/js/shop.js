/*
 * White Sage — Shop archive category filter.
 *
 * Every product is already in the HTML, so filtering is a class-level show/hide
 * rather than a request: instant, no loading state, and the full catalogue stays
 * indexable. The choice is mirrored into the URL so a filtered view can be
 * shared and the back button behaves.
 *
 * No JS means every card stays visible, which is the correct default.
 */
( function () {
	'use strict';

	var shop = document.querySelector( '.ws-shop' );

	if ( ! shop ) {
		return;
	}

	var tabs = Array.prototype.slice.call( shop.querySelectorAll( '.ws-shop__filter' ) );
	var cards = Array.prototype.slice.call( shop.querySelectorAll( '.ws-card' ) );
	var empty = shop.querySelector( '[data-ws-empty]' );

	if ( ! tabs.length || ! cards.length ) {
		return;
	}

	function apply( slug, pushState ) {
		var shown = 0;

		cards.forEach( function ( card ) {
			var cats = ( card.getAttribute( 'data-categories' ) || '' ).split( /\s+/ );
			var match = slug === 'all' || cats.indexOf( slug ) !== -1;

			card.hidden = ! match;
			if ( match ) {
				shown++;
			}
		} );

		tabs.forEach( function ( tab ) {
			tab.setAttribute( 'aria-selected', tab.getAttribute( 'data-filter' ) === slug ? 'true' : 'false' );
		} );

		if ( empty ) {
			empty.hidden = shown > 0;
		}

		if ( pushState && window.history && window.history.pushState ) {
			var url = new URL( window.location.href );

			if ( slug === 'all' ) {
				url.searchParams.delete( 'filter' );
			} else {
				url.searchParams.set( 'filter', slug );
			}

			window.history.pushState( { wsFilter: slug }, '', url );
		}
	}

	function known( slug ) {
		return tabs.some( function ( tab ) {
			return tab.getAttribute( 'data-filter' ) === slug;
		} );
	}

	function fromUrl() {
		var slug = new URL( window.location.href ).searchParams.get( 'filter' );
		return slug && known( slug ) ? slug : 'all';
	}

	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			apply( tab.getAttribute( 'data-filter' ), true );
		} );
	} );

	window.addEventListener( 'popstate', function () {
		apply( fromUrl(), false );
	} );

	// Honour ?filter= on first paint so a shared link opens on the right tab.
	apply( fromUrl(), false );
} )();
