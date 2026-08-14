/**
 * SmartStore product filter — fetches filtered/paginated products from the
 * REST API and updates the grid without a full page reload.
 */
( function () {
	'use strict';

	var config = window.smartStoreFilterConfig || {};
	var form = document.getElementById( 'smartstore-filters' );
	var grid = document.getElementById( 'smartstore-product-grid' );
	var status = document.getElementById( 'smartstore-product-status' );
	var pagination = document.getElementById( 'smartstore-product-pagination' );

	if ( ! form || ! grid || ! status || ! pagination ) {
		return;
	}

	var escapeHtml = window.SmartStoreUtils ? window.SmartStoreUtils.escapeHtml : String;

	function setStatus( message, isError ) {
		status.textContent = message || '';
		status.classList.toggle( 'smartstore-product-status--error', Boolean( isError ) );
	}

	function buildQuery( page ) {
		var params = new URLSearchParams( new FormData( form ) );
		params.set( 'page', String( page ) );
		params.set( 'per_page', String( config.perPage || 12 ) );

		Array.from( params.keys() ).forEach( function ( key ) {
			if ( params.get( key ) === '' ) {
				params.delete( key );
			}
		} );

		return params;
	}

	function stockLabel( stockStatus ) {
		if ( stockStatus === 'instock' ) {
			return 'In stock';
		}
		if ( stockStatus === 'onbackorder' ) {
			return 'On backorder';
		}
		return 'Out of stock';
	}

	function renderProducts( products ) {
		grid.innerHTML = '';

		products.forEach( function ( product ) {
			var li = document.createElement( 'li' );
			li.className = 'smartstore-product-card';
			li.innerHTML =
				'<a class="smartstore-product-card__link" href="' + escapeHtml( product.permalink ) + '">' +
					'<img class="smartstore-product-card__image" src="' + escapeHtml( product.image ) + '" alt="' + escapeHtml( product.name ) + '" loading="lazy">' +
					'<h3 class="smartstore-product-card__name">' + escapeHtml( product.name ) + '</h3>' +
				'</a>' +
				'<div class="smartstore-product-card__price">' + product.price_html + '</div>' +
				( product.brand ? '<div class="smartstore-product-card__brand">' + escapeHtml( product.brand ) + '</div>' : '' ) +
				'<div class="smartstore-product-card__stock smartstore-product-card__stock--' + escapeHtml( product.stock_status ) + '">' +
					escapeHtml( stockLabel( product.stock_status ) ) +
				'</div>' +
				'<button type="button" class="smartstore-wishlist-toggle" data-product-id="' + product.id + '" aria-pressed="false">' +
					escapeHtml( wishlistAddLabel() ) +
				'</button>' +
				'<button type="button" class="smartstore-compare-toggle" data-product-id="' + product.id + '" aria-pressed="false">' +
					escapeHtml( compareAddLabel() ) +
				'</button>';
			grid.appendChild( li );
		} );

		if ( window.smartStoreWishlist && typeof window.smartStoreWishlist.syncButtonStates === 'function' ) {
			window.smartStoreWishlist.syncButtonStates();
		}

		if ( window.smartStoreCompare && typeof window.smartStoreCompare.syncButtonStates === 'function' ) {
			window.smartStoreCompare.syncButtonStates();
		}
	}

	function wishlistAddLabel() {
		var wishlistConfig = window.smartStoreWishlistConfig;
		return wishlistConfig && wishlistConfig.i18n && wishlistConfig.i18n.add ? wishlistConfig.i18n.add : 'Add to Wishlist';
	}

	function compareAddLabel() {
		var compareConfig = window.smartStoreCompareConfig;
		return compareConfig && compareConfig.i18n && compareConfig.i18n.add ? compareConfig.i18n.add : 'Add to Compare';
	}

	function renderPagination( pageInfo ) {
		pagination.innerHTML = '';

		if ( ! pageInfo || pageInfo.pages <= 1 ) {
			return;
		}

		for ( var i = 1; i <= pageInfo.pages; i++ ) {
			( function ( pageNumber ) {
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.textContent = String( pageNumber );
				btn.className = 'smartstore-product-pagination__page' + ( pageNumber === pageInfo.page ? ' is-active' : '' );
				btn.setAttribute( 'aria-current', pageNumber === pageInfo.page ? 'page' : 'false' );
				btn.addEventListener( 'click', function () {
					fetchProducts( pageNumber, true );
				} );
				pagination.appendChild( btn );
			} )( i );
		}
	}

	function fetchProducts( page, updateUrl ) {
		var params = buildQuery( page );

		setStatus( config.i18n && config.i18n.loading ? config.i18n.loading : 'Loading…', false );
		grid.setAttribute( 'aria-busy', 'true' );

		fetch( config.restUrl + '?' + params.toString(), {
			headers: { 'X-WP-Nonce': config.nonce || '' },
		} )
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

				var products = json.data.products || [];

				if ( products.length === 0 ) {
					grid.innerHTML = '';
					pagination.innerHTML = '';
					setStatus( config.i18n && config.i18n.empty ? config.i18n.empty : 'No products found.', false );
					return;
				}

				renderProducts( products );
				renderPagination( json.data.pagination );
				setStatus( '', false );

				if ( updateUrl && window.history && window.history.pushState ) {
					var url = new URL( window.location.href );
					url.search = params.toString();
					window.history.pushState( { smartStorePage: page }, '', url.toString() );
				}
			} )
			.catch( function () {
				setStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.', true );
			} )
			.finally( function () {
				grid.setAttribute( 'aria-busy', 'false' );
			} );
	}

	function applyParamsToForm( params ) {
		Array.from( form.elements ).forEach( function ( el ) {
			if ( el.name && params.has( el.name ) ) {
				el.value = params.get( el.name );
			}
		} );
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		fetchProducts( 1, true );
	} );

	form.addEventListener( 'reset', function () {
		window.setTimeout( function () {
			fetchProducts( 1, true );
		}, 0 );
	} );

	window.addEventListener( 'popstate', function () {
		var params = new URLSearchParams( window.location.search );
		applyParamsToForm( params );
		fetchProducts( parseInt( params.get( 'page' ), 10 ) || 1, false );
	} );

	// Initial load: honor any filter/page state already present in the URL
	// (makes filtered views bookmarkable/shareable).
	( function initFromUrl() {
		var params = new URLSearchParams( window.location.search );
		var hasState = Array.from( form.elements ).some( function ( el ) {
			return el.name && params.has( el.name );
		} );

		applyParamsToForm( params );
		fetchProducts( parseInt( params.get( 'page' ), 10 ) || 1, hasState );
	} )();
} )();
