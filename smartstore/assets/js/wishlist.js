/**
 * SmartStore wishlist — toggle buttons (single product page + product grid
 * cards) plus the dedicated wishlist page grid.
 *
 * Authenticated users: REST API (smartstore/v1/wishlist), server is the
 * source of truth. Guests: localStorage only, no server round trip.
 */
( function () {
	'use strict';

	var config = window.smartStoreWishlistConfig || {};
	var escapeHtml = window.SmartStoreUtils ? window.SmartStoreUtils.escapeHtml : String;
	var GUEST_STORAGE_KEY = 'smartstore_wishlist_guest';

	/** Cache of the authenticated user's wishlist product IDs, fetched once. */
	var authWishlistIds = null;

	function getGuestIds() {
		try {
			var raw = window.localStorage.getItem( GUEST_STORAGE_KEY );
			var ids = raw ? JSON.parse( raw ) : [];
			return Array.isArray( ids ) ? ids.map( Number ) : [];
		} catch ( error ) {
			return [];
		}
	}

	function setGuestIds( ids ) {
		try {
			window.localStorage.setItem( GUEST_STORAGE_KEY, JSON.stringify( ids ) );
		} catch ( error ) {
			// localStorage unavailable (private browsing, quota, etc.) — guest wishlist just won't persist across reloads.
		}
	}

	function updateButtonState( button, isActive ) {
		button.classList.toggle( 'is-active', isActive );
		button.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
		button.textContent = isActive
			? ( config.i18n && config.i18n.remove ? config.i18n.remove : 'Remove from Wishlist' )
			: ( config.i18n && config.i18n.add ? config.i18n.add : 'Add to Wishlist' );
	}

	function toggleGuest( button, productId ) {
		var ids = getGuestIds();
		var index = ids.indexOf( productId );
		var isActive;

		if ( index === -1 ) {
			ids.push( productId );
			isActive = true;
		} else {
			ids.splice( index, 1 );
			isActive = false;
		}

		setGuestIds( ids );
		updateButtonState( button, isActive );
	}

	function toggleAuthenticated( button, productId ) {
		var isActive = button.classList.contains( 'is-active' );
		var isRemoving = isActive;
		var url = isRemoving ? config.restUrl + '/' + productId : config.restUrl;
		var fetchOptions = {
			method: isRemoving ? 'DELETE' : 'POST',
			headers: { 'X-WP-Nonce': config.nonce || '' },
		};

		if ( ! isRemoving ) {
			fetchOptions.headers['Content-Type'] = 'application/json';
			fetchOptions.body = JSON.stringify( { product_id: productId } );
		}

		button.disabled = true;

		fetch( url, fetchOptions )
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

				if ( authWishlistIds !== null ) {
					if ( isRemoving ) {
						authWishlistIds = authWishlistIds.filter( function ( id ) {
							return id !== productId;
						} );
					} else if ( authWishlistIds.indexOf( productId ) === -1 ) {
						authWishlistIds.push( productId );
					}
				}

				updateButtonState( button, ! isRemoving );
			} )
			.catch( function () {
				updateButtonState( button, isActive ); // Revert optimistic-looking state on failure.
			} )
			.finally( function () {
				button.disabled = false;
			} );
	}

	function fetchAuthWishlistIds( callback ) {
		if ( authWishlistIds !== null ) {
			callback( authWishlistIds );
			return;
		}

		fetch( config.restUrl, { headers: { 'X-WP-Nonce': config.nonce || '' } } )
			.then( function ( response ) {
				return response.ok ? response.json() : Promise.reject( new Error( 'failed' ) );
			} )
			.then( function ( json ) {
				authWishlistIds = ( json.data.products || [] ).map( function ( product ) {
					return product.id;
				} );
				callback( authWishlistIds );
			} )
			.catch( function () {
				authWishlistIds = [];
				callback( authWishlistIds );
			} );
	}

	/**
	 * Corrects every wishlist toggle button on the page to reflect actual
	 * wishlist state. Needed because server-rendered buttons only know
	 * this for the single-product page (auth users); grid cards rendered
	 * by filter.js always start in the default "Add" state.
	 */
	function syncButtonStates() {
		var buttons = document.querySelectorAll( '.smartstore-wishlist-toggle[data-product-id]' );

		if ( buttons.length === 0 ) {
			return;
		}

		if ( config.isLoggedIn ) {
			fetchAuthWishlistIds( function ( ids ) {
				buttons.forEach( function ( button ) {
					var id = Number( button.getAttribute( 'data-product-id' ) );
					updateButtonState( button, ids.indexOf( id ) !== -1 );
				} );
			} );
		} else {
			var guestIds = getGuestIds();
			buttons.forEach( function ( button ) {
				var id = Number( button.getAttribute( 'data-product-id' ) );
				updateButtonState( button, guestIds.indexOf( id ) !== -1 );
			} );
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.smartstore-wishlist-toggle' );

		if ( ! button ) {
			return;
		}

		var productId = Number( button.getAttribute( 'data-product-id' ) );

		if ( ! productId ) {
			return;
		}

		if ( config.isLoggedIn ) {
			toggleAuthenticated( button, productId );
		} else {
			toggleGuest( button, productId );
		}
	} );

	syncButtonStates();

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
			var ids = getGuestIds();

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
		syncButtonStates: syncButtonStates,
	};
} )();
