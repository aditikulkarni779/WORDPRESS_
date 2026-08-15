/**
 * SmartStore compare — toggle buttons (single product page + product grid
 * cards) plus the dedicated comparison table page.
 *
 * Toggle button behavior is shared with wishlist.js via
 * SmartStoreUtils.createToggleController. This file adds what's
 * compare-specific: config, the max-items cap (client-side mirror of the
 * server-enforced limit), and rendering the side-by-side comparison table.
 */
( function () {
	'use strict';

	var config = window.smartStoreCompareConfig || {};
	var escapeHtml = window.SmartStoreUtils ? window.SmartStoreUtils.escapeHtml : String;

	function showLimitMessage( max ) {
		var status = document.getElementById( 'smartstore-compare-status' ) || document.getElementById( 'smartstore-product-status' );
		var template = config.i18n && config.i18n.limitReached ? config.i18n.limitReached : 'You can compare up to %d products at a time.';
		var message = template.replace( '%d', String( max ) );

		if ( status ) {
			status.textContent = message;
		} else {
			window.alert( message ); // eslint-disable-line no-alert -- only reached when no status region exists on the current page (e.g. bare grid without the compare page container).
		}
	}

	var controller = window.SmartStoreUtils.createToggleController( {
		selector: '.smartstore-compare-toggle',
		guestStorageKey: 'smartstore_compare_guest',
		restUrl: config.restUrl,
		nonce: config.nonce,
		isLoggedIn: config.isLoggedIn,
		i18n: config.i18n,
		getMaxItems: function () {
			return config.maxItems || 0;
		},
		limitErrorCode: 'smartstore_compare_limit_reached',
		onLimitReached: showLimitMessage,
		trackEventType: 'compare_add',
		trackUrl: config.trackUrl,
	} );

	// --- Dedicated compare page ([smartstore_compare]) ---

	var ROWS = [
		{ key: 'image', label: null },
		{ key: 'name', label: null },
		{ key: 'price_html', label: 'Price', html: true },
		{ key: 'stock_status', label: 'Availability' },
		{ key: 'average_rating', label: 'Rating' },
		{ key: 'brand', label: 'Brand' },
		{ key: 'condition', label: 'Condition' },
		{ key: 'warranty_period', label: 'Warranty' },
		{ key: 'featured_spec', label: 'Featured Spec' },
		{ key: 'min_order_qty', label: 'Min. Order Qty' },
		{ key: 'remove', label: null },
	];

	function cellValue( product, row ) {
		switch ( row.key ) {
			case 'image':
				return '<a href="' + escapeHtml( product.permalink ) + '"><img class="smartstore-compare-table__image" src="' + escapeHtml( product.image ) + '" alt="' + escapeHtml( product.name ) + '" loading="lazy"></a>';
			case 'name':
				return '<a href="' + escapeHtml( product.permalink ) + '">' + escapeHtml( product.name ) + '</a>';
			case 'price_html':
				return product.price_html || '';
			case 'stock_status':
				return escapeHtml( product.stock_status === 'instock' ? 'In stock' : ( product.stock_status === 'onbackorder' ? 'On backorder' : 'Out of stock' ) );
			case 'average_rating':
				return escapeHtml( product.average_rating ? product.average_rating + ' / 5' : '—' );
			case 'remove':
				return '<button type="button" class="smartstore-compare-toggle is-active" data-product-id="' + product.id + '" aria-pressed="true">' +
					escapeHtml( config.i18n && config.i18n.remove ? config.i18n.remove : 'Remove from Compare' ) +
				'</button>';
			default:
				return product[ row.key ] ? escapeHtml( product[ row.key ] ) : '—';
		}
	}

	function renderTable( products ) {
		var table = document.getElementById( 'smartstore-compare-table' );

		if ( ! table ) {
			return;
		}

		var html = '';

		ROWS.forEach( function ( row ) {
			html += '<tr class="smartstore-compare-table__row smartstore-compare-table__row--' + row.key + '">';
			html += '<th scope="row">' + ( row.label ? escapeHtml( row.label ) : '' ) + '</th>';

			products.forEach( function ( product ) {
				html += '<td>' + cellValue( product, row ) + '</td>';
			} );

			html += '</tr>';
		} );

		table.innerHTML = html;

		table.querySelectorAll( '.smartstore-compare-toggle' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				window.setTimeout( function () {
					if ( ! button.classList.contains( 'is-active' ) ) {
						loadComparePage(); // eslint-disable-line no-use-before-define -- hoisted function declaration, defined below.
					}
				}, 0 );
			} );
		} );
	}

	function loadComparePage() {
		var table = document.getElementById( 'smartstore-compare-table' );
		var status = document.getElementById( 'smartstore-compare-status' );

		if ( ! table ) {
			return;
		}

		function setStatus( message ) {
			if ( status ) {
				status.textContent = message || '';
			}
		}

		function handleProducts( products ) {
			if ( products.length === 0 ) {
				table.innerHTML = '';
				setStatus( config.i18n && config.i18n.empty ? config.i18n.empty : 'No products selected for comparison.' );
				return;
			}

			setStatus( '' );
			renderTable( products );
		}

		setStatus( config.i18n && config.i18n.loading ? config.i18n.loading : 'Loading…' );
		table.setAttribute( 'aria-busy', 'true' );

		var request;

		if ( config.isLoggedIn ) {
			request = fetch( config.restUrl, { headers: { 'X-WP-Nonce': config.nonce || '' } } );
		} else {
			var ids = controller.getGuestIds();

			if ( ids.length === 0 ) {
				handleProducts( [] );
				table.setAttribute( 'aria-busy', 'false' );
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
				handleProducts( json.data.products || [] );
			} )
			.catch( function () {
				setStatus( config.i18n && config.i18n.error ? config.i18n.error : 'Something went wrong.' );
			} )
			.finally( function () {
				table.setAttribute( 'aria-busy', 'false' );
			} );
	}

	if ( document.getElementById( 'smartstore-compare-table' ) ) {
		loadComparePage();
	}

	window.smartStoreCompare = {
		syncButtonStates: controller.syncButtonStates,
	};
} )();
