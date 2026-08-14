<?php
/**
 * Storefront: product grid container, populated client-side by
 * assets/js/filter.js.
 *
 * @package SmartStore
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="smartstore-product-grid-wrapper">
	<p id="smartstore-product-status" class="smartstore-product-status" role="status" aria-live="polite"></p>
	<ul id="smartstore-product-grid" class="smartstore-product-grid" aria-busy="false"></ul>
	<nav id="smartstore-product-pagination" class="smartstore-product-pagination" aria-label="<?php esc_attr_e( 'Product pagination', 'smartstore' ); ?>"></nav>
</div>
