/**
 * SmartStore AJAX cart — intercepts WooCommerce's native add-to-cart form
 * submissions site-wide, and drives the [smartstore_cart] mini-cart widget.
 *
 * Reuses WooCommerce's own add-to-cart form markup and variation handling
 * (no custom add-to-cart UI) — this only changes how the submit is sent
 * (fetch instead of full page reload).
 */
( function () {
	'use strict';

	var config = window.smartStoreCartConfig || {};
	var escapeHtml = window.SmartStoreUtils ? window.SmartStoreUtils.escapeHtml : String;

	function dispatchCartUpdated( summary ) {
		document.dispatchEvent( new CustomEvent( 'smartstore:cart-updated', { detail: summary } ) );
	}

	function extractVariationAttributes( formData ) {
		var attributes = {};

		formData.forEach( function ( value, key ) {
			if ( key.indexOf( 'attribute_' ) === 0 ) {
				attributes[ key ] = value;
			}
		} );

		return attributes;
	}

	function postJson( url, method, body ) {
		var fetchOptions = {
			method: method,
			headers: { 'X-WP-Nonce': config.nonce || '' },
		};

		if ( body ) {
			fetchOptions.headers['Content-Type'] = 'application/json';
			fetchOptions.body = JSON.stringify( body );
		}

		return fetch( url, fetchOptions ).then( function ( response ) {
			return response.json().then( function ( json ) {
				return { ok: response.ok, json: json };
			} );
		} );
	}

	// --- Add-to-cart form interception (site-wide) ---

	function handleAddToCartSubmit( form ) {
		var formData = new FormData( form );
		var productIdField = form.querySelector( '[name="add-to-cart"]' );
		var productId = Number( formData.get( 'add-to-cart' ) || ( productIdField ? productIdField.value : 0 ) );
		var quantity = Number( formData.get( 'quantity' ) || 1 );
		var variationId = Number( formData.get( 'variation_id' ) || 0 );
		var variation = extractVariationAttributes( formData );

		if ( ! productId ) {
			return;
		}

		var button = form.querySelector( '.single_add_to_cart_button' ) || form.querySelector( '[type="submit"]' );
		var originalText = button ? button.textContent : '';

		if ( button ) {
			button.disabled = true;
			button.textContent = config.i18n && config.i18n.adding ? config.i18n.adding : 'Adding…';
		}

		postJson( config.restUrl + '/add', 'POST', {
			product_id: productId,
			quantity: quantity,
			variation_id: variationId,
			variation: variation,
		} )
			.then( function ( result ) {
				if ( ! result.ok ) {
					throw new Error( ( result.json && result.json.message ) || 'Request failed' );
				}

				if ( button ) {
					button.textContent = config.i18n && config.i18n.added ? config.i18n.added : 'Added to cart';
				}

				dispatchCartUpdated( result.json.data );
			} )
			.catch( function ( error ) {
				if ( button ) {
					button.textContent = error.message || ( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
				}
			} )
			.finally( function () {
				if ( button ) {
					window.setTimeout( function () {
						button.disabled = false;
						button.textContent = originalText;
					}, 1500 );
				}
			} );
	}

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;

		if ( form.matches && form.matches( 'form.cart' ) && form.querySelector( '[name="add-to-cart"]' ) ) {
			event.preventDefault();
			handleAddToCartSubmit( form );
		}
	} );

	// --- Mini-cart widget ([smartstore_cart]) ---

	function renderCartWidget( summary ) {
		var countEl = document.getElementById( 'smartstore-cart-count' );
		var subtotalEl = document.getElementById( 'smartstore-cart-subtotal' );
		var itemsEl = document.getElementById( 'smartstore-cart-items' );
		var statusEl = document.getElementById( 'smartstore-cart-status' );

		if ( ! itemsEl ) {
			return;
		}

		if ( countEl ) {
			countEl.textContent = String( summary.item_count || 0 );
		}

		if ( subtotalEl ) {
			subtotalEl.innerHTML = summary.subtotal_html || '';
		}

		itemsEl.innerHTML = '';

		if ( ! summary.items || summary.items.length === 0 ) {
			if ( statusEl ) {
				statusEl.textContent = config.i18n && config.i18n.empty ? config.i18n.empty : 'Your cart is empty.';
			}
			return;
		}

		if ( statusEl ) {
			statusEl.textContent = '';
		}

		summary.items.forEach( function ( item ) {
			var li = document.createElement( 'li' );
			li.className = 'smartstore-cart-widget__item';
			li.innerHTML =
				'<a href="' + escapeHtml( item.permalink ) + '">' + escapeHtml( item.name ) + '</a>' +
				'<input type="number" min="1" class="smartstore-cart-widget__qty" value="' + Number( item.quantity ) + '" data-cart-item-key="' + escapeHtml( item.cart_item_key ) + '">' +
				'<span class="smartstore-cart-widget__line-total">' + ( item.price_html || '' ) + '</span>' +
				'<button type="button" class="smartstore-cart-widget__remove" data-cart-item-key="' + escapeHtml( item.cart_item_key ) + '">' +
					escapeHtml( config.i18n && config.i18n.remove ? config.i18n.remove : 'Remove' ) +
				'</button>';
			itemsEl.appendChild( li );
		} );
	}

	function setWidgetStatus( message ) {
		var statusEl = document.getElementById( 'smartstore-cart-status' );

		if ( statusEl ) {
			statusEl.textContent = message || '';
		}
	}

	function fetchCart() {
		setWidgetStatus( config.i18n && config.i18n.loading ? config.i18n.loading : 'Loading…' );

		fetch( config.restUrl, { headers: { 'X-WP-Nonce': config.nonce || '' } } )
			.then( function ( response ) {
				return response.ok ? response.json() : Promise.reject( new Error( 'failed' ) );
			} )
			.then( function ( json ) {
				renderCartWidget( json.data );
			} )
			.catch( function () {
				setWidgetStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
			} );
	}

	document.addEventListener( 'change', function ( event ) {
		var input = event.target;

		if ( ! input.matches || ! input.matches( '.smartstore-cart-widget__qty' ) ) {
			return;
		}

		var key = input.getAttribute( 'data-cart-item-key' );
		var quantity = Math.max( 1, Number( input.value ) || 1 );

		postJson( config.restUrl + '/update', 'POST', { cart_item_key: key, quantity: quantity } )
			.then( function ( result ) {
				if ( ! result.ok ) {
					throw new Error( 'update failed' );
				}
				renderCartWidget( result.json.data );
				dispatchCartUpdated( result.json.data );
			} )
			.catch( function () {
				setWidgetStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
			} );
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.smartstore-cart-widget__remove' );

		if ( ! button ) {
			return;
		}

		var key = button.getAttribute( 'data-cart-item-key' );

		postJson( config.restUrl + '/' + key, 'DELETE' )
			.then( function ( result ) {
				if ( ! result.ok ) {
					throw new Error( 'remove failed' );
				}
				renderCartWidget( result.json.data );
				dispatchCartUpdated( result.json.data );
			} )
			.catch( function () {
				setWidgetStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
			} );
	} );

	var toggleButton = document.getElementById( 'smartstore-cart-toggle' );
	var panel = document.getElementById( 'smartstore-cart-panel' );

	if ( toggleButton && panel ) {
		toggleButton.addEventListener( 'click', function () {
			var expanded = toggleButton.getAttribute( 'aria-expanded' ) === 'true';
			toggleButton.setAttribute( 'aria-expanded', String( ! expanded ) );
			panel.hidden = expanded;
		} );
	}

	document.addEventListener( 'smartstore:cart-updated', function ( event ) {
		renderCartWidget( event.detail );
	} );

	if ( document.getElementById( 'smartstore-cart-widget' ) ) {
		fetchCart();
	}
} )();
