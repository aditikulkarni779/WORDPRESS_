/**
 * SmartStore wishlist — toggle buttons (single product page + product grid
 * cards) plus the dedicated wishlist page grid.
 *
 * Toggle button behavior (guest localStorage / authenticated REST / state
 * sync) is shared with compare.js via SmartStoreUtils.createToggleController.
 * This file only adds what's wishlist-specific: config, the "Add"/"Remove"
 * labels, and rendering the dedicated wishlist page grid.
 */
( function () {
	'use strict';

	var config = window.smartStoreWishlistConfig || {};
	var escapeHtml = window.SmartStoreUtils ? window.SmartStoreUtils.escapeHtml : String;

	var controller = window.SmartStoreUtils.createToggleController( {
		selector: '.smartstore-wishlist-toggle',
		guestStorageKey: 'smartstore_wishlist_guest',
		restUrl: config.restUrl,
		nonce: config.nonce,
		isLoggedIn: config.isLoggedIn,
		i18n: config.i18n,
		trackEventType: 'wishlist_add',
		trackUrl: config.trackUrl,
	} );

	// --- Dedicated wishlist page ([smartstore_wishlist]) ---

	function renderWishlistCard( product ) {
		var li = document.createElement( 'li' );
		li.className = 'smartstore-product-card';
		li.innerHTML =
			'<a class="smartstore-product-card__link" href="' + escapeHtml( product.permalink ) + '">' +
				'<img class="smartstore-product-card__image" src="' + escapeHtml( product.image ) + '" alt="' + escapeHtml( product.name ) + '" loading="lazy">' +
				'<h3 class="smartstore-product-card__name">' + escapeHtml( product.name ) + '</h3>' +
			'</a>' +
			'<div class="smartstore-product-card__price">' + product.price_html + '</div>' +
			'<button type="button" class="smartstore-wishlist-toggle is-active" data-product-id="' + product.id + '" aria-pressed="true">' +
				escapeHtml( config.i18n && config.i18n.remove ? config.i18n.remove : 'Remove from Wishlist' ) +
			'</button>';
		return li;
	}

	function loadWishlistPage() {
		var grid = document.getElementById( 'smartstore-wishlist-grid' );
		var status = document.getElementById( 'smartstore-wishlist-status' );

		if ( ! grid ) {
			return;
		}

		function setStatus( message ) {
			if ( status ) {
				status.textContent = message || '';
			}
		}

		function renderList( products ) {
			grid.innerHTML = '';

			if ( products.length === 0 ) {
				setStatus( config.i18n && config.i18n.empty ? config.i18n.empty : 'Your wishlist is empty.' );
				return;
			}

			setStatus( '' );
			products.forEach( function ( product ) {
				grid.appendChild( renderWishlistCard( product ) );
			} );

			// Removing an item from this page's own grid should update the
			// button back out of the "in wishlist" list immediately.
			grid.querySelectorAll( '.smartstore-wishlist-toggle' ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					window.setTimeout( function () {
						if ( ! button.classList.contains( 'is-active' ) ) {
							button.closest( 'li' ).remove();

							if ( grid.children.length === 0 ) {
								setStatus( config.i18n && config.i18n.empty ? config.i18n.empty : 'Your wishlist is empty.' );
							}
						}
					}, 0 );
				} );
			} );
		}

		setStatus( config.i18n && config.i18n.loading ? config.i18n.loading : 'Loading…' );
		grid.setAttribute( 'aria-busy', 'true' );

		var request;

		if ( config.isLoggedIn ) {
			request = fetch( config.restUrl, { headers: { 'X-WP-Nonce': config.nonce || '' } } );
		} else {
			var ids = controller.getGuestIds();

			if ( ids.length === 0 ) {
				renderList( [] );
				grid.setAttribute( 'aria-busy', 'false' );
				return;
			}

			request = fetch(
				config.productsUrl + '?include=' + ids.join( ',' ) + '&per_page=' + ids.length,
				{ headers: { 'X-WP-Nonce': config.nonce || '' } }
			);
		}

		request
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( 'Request failed with status ' + response.status );
				}
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json.success ) {
					throw new Error( 'Unexpected response' );
				}
				renderList( json.data.products || [] );
			} )
			.catch( function () {
				setStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
			} )
			.finally( function () {
				grid.setAttribute( 'aria-busy', 'false' );
			} );
	}

	loadWishlistPage();

	window.smartStoreWishlist = {
		syncButtonStates: controller.syncButtonStates,
	};
} )();
