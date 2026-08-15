/**
 * Small shared helpers used by more than one SmartStore frontend script.
 * Loaded as a script dependency (`smartstore-utils`) by filter.js and
 * wishlist.js, so there's exactly one place that does HTML-escaping.
 */
window.SmartStoreUtils = ( function () {
	'use strict';

	/**
	 * Encodes a value for safe insertion into HTML text/attribute content.
	 *
	 * @param {*} value
	 * @return {string}
	 */
	function escapeHtml( value ) {
		var div = document.createElement( 'div' );
		div.textContent = value === null || value === undefined ? '' : String( value );
		return div.innerHTML;
	}

	/**
	 * Builds a toggle-button controller for a "list of product IDs" feature
	 * (wishlist, compare): guest state in localStorage, authenticated state
	 * via a REST resource, click-to-toggle on any `[data-product-id]`
	 * button matching `selector`. Both SmartStore list features share this
	 * exact shape, so the logic lives here once instead of being
	 * duplicated per feature.
	 *
	 * @param {Object}   options
	 * @param {string}   options.selector        CSS selector for toggle buttons.
	 * @param {string}   options.guestStorageKey  localStorage key for guest state.
	 * @param {string}   options.restUrl          Collection REST URL (e.g. .../wishlist).
	 * @param {string}   options.nonce            X-WP-Nonce value.
	 * @param {boolean}  options.isLoggedIn       Whether the current visitor is authenticated.
	 * @param {Object}   options.i18n             { add, remove } button label strings.
	 * @param {Function} [options.getMaxItems]    Returns the max allowed items, or falsy for unlimited.
	 * @param {string}   [options.limitErrorCode] REST error `code` that signals the cap was hit server-side.
	 * @param {Function} [options.onLimitReached] Called with (max) when an add is blocked by the cap.
	 * @param {string}   [options.trackEventType] Analytics event type to beacon on a successful add (e.g. 'wishlist_add').
	 * @param {string}   [options.trackUrl]       Analytics track endpoint URL. Required if trackEventType is set.
	 * @return {{syncButtonStates: Function, getGuestIds: Function}}
	 */
	function createToggleController( options ) {
		var authIds = null;

		/**
		 * Fires a fire-and-forget analytics beacon after a successful add.
		 * Covers both guest and authenticated adds through the same call,
		 * since it's the only way to capture guest wishlist/compare
		 * activity at all — those never reach PHP otherwise.
		 *
		 * @param {number} productId
		 */
		function trackAdd( productId ) {
			if ( ! options.trackEventType || ! options.trackUrl ) {
				return;
			}

			fetch( options.trackUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': options.nonce || '',
				},
				body: JSON.stringify( { event_type: options.trackEventType, object_id: productId } ),
			} ).catch( function () {
				// A failed analytics beacon must never surface as a user-facing error.
			} );
		}

		function getGuestIds() {
			try {
				var raw = window.localStorage.getItem( options.guestStorageKey );
				var ids = raw ? JSON.parse( raw ) : [];
				return Array.isArray( ids ) ? ids.map( Number ) : [];
			} catch ( error ) {
				return [];
			}
		}

		function setGuestIds( ids ) {
			try {
				window.localStorage.setItem( options.guestStorageKey, JSON.stringify( ids ) );
			} catch ( error ) {
				// localStorage unavailable (private browsing, quota, etc.) — guest state just won't persist across reloads.
			}
		}

		function updateButtonState( button, isActive ) {
			button.classList.toggle( 'is-active', isActive );
			button.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
			button.textContent = isActive
				? ( options.i18n && options.i18n.remove ? options.i18n.remove : 'Remove' )
				: ( options.i18n && options.i18n.add ? options.i18n.add : 'Add' );
		}

		function toggleGuest( button, productId ) {
			var ids = getGuestIds();
			var index = ids.indexOf( productId );

			if ( index === -1 ) {
				var max = options.getMaxItems ? options.getMaxItems() : 0;

				if ( max && ids.length >= max ) {
					if ( options.onLimitReached ) {
						options.onLimitReached( max );
					}
					return;
				}

				ids.push( productId );
				setGuestIds( ids );
				updateButtonState( button, true );
				trackAdd( productId );
			} else {
				ids.splice( index, 1 );
				setGuestIds( ids );
				updateButtonState( button, false );
			}
		}

		function toggleAuthenticated( button, productId ) {
			var isRemoving = button.classList.contains( 'is-active' );
			var url = isRemoving ? options.restUrl + '/' + productId : options.restUrl;
			var fetchOptions = {
				method: isRemoving ? 'DELETE' : 'POST',
				headers: { 'X-WP-Nonce': options.nonce || '' },
			};

			if ( ! isRemoving ) {
				fetchOptions.headers['Content-Type'] = 'application/json';
				fetchOptions.body = JSON.stringify( { product_id: productId } );
			}

			button.disabled = true;

			fetch( url, fetchOptions )
				.then( function ( response ) {
					return response.json().then( function ( json ) {
						return { ok: response.ok, json: json };
					} );
				} )
				.then( function ( result ) {
					if ( ! result.ok ) {
						if ( options.limitErrorCode && result.json && result.json.code === options.limitErrorCode && options.onLimitReached ) {
							options.onLimitReached( options.getMaxItems ? options.getMaxItems() : 0 );
						}
						throw new Error( 'Request failed' );
					}

					if ( authIds !== null ) {
						if ( isRemoving ) {
							authIds = authIds.filter( function ( id ) {
								return id !== productId;
							} );
						} else if ( authIds.indexOf( productId ) === -1 ) {
							authIds.push( productId );
						}
					}

					updateButtonState( button, ! isRemoving );

					if ( ! isRemoving ) {
						trackAdd( productId );
					}
				} )
				.catch( function () {
					updateButtonState( button, isRemoving ); // Revert optimistic-looking state on failure.
				} )
				.finally( function () {
					button.disabled = false;
				} );
		}

		function fetchAuthIds( callback ) {
			if ( authIds !== null ) {
				callback( authIds );
				return;
			}

			fetch( options.restUrl, { headers: { 'X-WP-Nonce': options.nonce || '' } } )
				.then( function ( response ) {
					return response.ok ? response.json() : Promise.reject( new Error( 'failed' ) );
				} )
				.then( function ( json ) {
					authIds = ( json.data.products || [] ).map( function ( product ) {
						return product.id;
					} );
					callback( authIds );
				} )
				.catch( function () {
					authIds = [];
					callback( authIds );
				} );
		}

		function syncButtonStates() {
			var buttons = document.querySelectorAll( options.selector + '[data-product-id]' );

			if ( buttons.length === 0 ) {
				return;
			}

			if ( options.isLoggedIn ) {
				fetchAuthIds( function ( ids ) {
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
			var button = event.target.closest( options.selector );

			if ( ! button ) {
				return;
			}

			var productId = Number( button.getAttribute( 'data-product-id' ) );

			if ( ! productId ) {
				return;
			}

			if ( options.isLoggedIn ) {
				toggleAuthenticated( button, productId );
			} else {
				toggleGuest( button, productId );
			}
		} );

		syncButtonStates();

		return {
			syncButtonStates: syncButtonStates,
			getGuestIds: getGuestIds,
		};
	}

	return {
		escapeHtml: escapeHtml,
		createToggleController: createToggleController,
	};
} )();
