/*
 * White Sage — Cart page behaviour.
 *
 * The Figma design has no visible "Update cart" button, so a quantity change has
 * to commit itself. WooCommerce's own cart.js already does the AJAX work; it
 * just waits for that button to be clicked. This clicks it on the customer's
 * behalf, which keeps the whole update path (nonce, totals refresh, notices)
 * exactly as WooCommerce built it.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $form = $( '.woocommerce-cart-form' );

		if ( ! $form.length ) {
			return;
		}

		var timer = null;

		$( document ).on( 'change', '.ws-cart__row input.qty', function () {
			window.clearTimeout( timer );

			// Debounced so holding the stepper does not fire a request per tick.
			timer = window.setTimeout( function () {
				$form
					.find( 'button[name="update_cart"]' )
					.prop( 'disabled', false )
					.trigger( 'click' );
			}, 500 );
		} );
	} );
} )( jQuery );
