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

	return {
		escapeHtml: escapeHtml,
	};
} )();
