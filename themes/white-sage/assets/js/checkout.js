/*
 * White Sage — Checkout behaviour.
 *
 * The design puts the promo-code field inside the checkout form as step 02.
 * WooCommerce's own coupon UI is a separate <form class="checkout_coupon">, and
 * a nested form is invalid HTML that the parser silently drops — so the markup
 * uses a plain div and this file posts to the very same wc-ajax apply_coupon
 * endpoint core's handler uses, including its nonce. Removal still goes through
 * core's a.woocommerce-remove-coupon handler untouched.
 */
( function ( $ ) {
	'use strict';

	if ( typeof wc_checkout_params === 'undefined' ) {
		return;
	}

	var endpoint = function ( name ) {
		return wc_checkout_params.wc_ajax_url.toString().replace( '%%endpoint%%', name );
	};

	var clearNotices = function () {
		$(
			'.woocommerce-error, .woocommerce-message, .woocommerce-info, .ws-checkout__notice'
		).remove();
	};

	var applyCoupon = function () {
		var $input = $( '#ws_coupon_code' );
		var code = $.trim( $input.val() );

		if ( ! code ) {
			return;
		}

		var $section = $( '.ws-checkout__section--promo' );
		$section.addClass( 'is-busy' );

		$.ajax( {
			type: 'POST',
			url: endpoint( 'apply_coupon' ),
			data: {
				security: wc_checkout_params.apply_coupon_nonce,
				coupon_code: code,
			},
			dataType: 'html',
			success: function ( html ) {
				clearNotices();

				if ( html ) {
					$( 'form.checkout' ).before( html );
				}

				$input.val( '' );
				$( document.body ).trigger( 'update_checkout', {
					update_shipping_method: false,
				} );
			},
			complete: function () {
				$section.removeClass( 'is-busy' );
			},
		} );
	};

	$( function () {
		$( document ).on( 'click', '.ws-checkout__promo-apply', function ( e ) {
			e.preventDefault();
			applyCoupon();
		} );

		/*
		 * WooCommerce serialises the checkout form itself, and jQuery's
		 * .serialize() never includes the clicked submit button — so the demo
		 * "decline" flag has to travel in a hidden field instead. It is cleared
		 * again on a normal Place Order click so a real submit is never tainted.
		 */
		$( document ).on( 'click', '.ws-payment__simulate', function () {
			$( '#ws_simulate_decline' ).val( '1' );
		} );

		$( document ).on( 'click', '#place_order', function () {
			$( '#ws_simulate_decline' ).val( '' );
		} );

		// Enter inside the promo field must apply the code, never submit the order.
		$( document ).on( 'keydown', '#ws_coupon_code', function ( e ) {
			if ( e.key === 'Enter' || e.keyCode === 13 ) {
				e.preventDefault();
				applyCoupon();
			}
		} );
	} );
} )( jQuery );
