<?php
/**
 * Storefront: mini-cart widget, populated client-side by assets/js/cart.js.
 *
 * @package SmartStore
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="smartstore-cart-widget" class="smartstore-cart-widget">
	<button
		type="button"
		id="smartstore-cart-toggle"
		class="smartstore-cart-widget__toggle"
		aria-expanded="false"
		aria-controls="smartstore-cart-panel"
	>
		<span class="smartstore-cart-widget__label"><?php esc_html_e( 'Cart', 'smartstore' ); ?></span>
		<span class="smartstore-cart-widget__count" id="smartstore-cart-count">0</span>
		<span class="smartstore-cart-widget__subtotal" id="smartstore-cart-subtotal"></span>
	</button>
	<div id="smartstore-cart-panel" class="smartstore-cart-widget__panel" hidden>
		<p id="smartstore-cart-status" class="smartstore-product-status" role="status" aria-live="polite"></p>
		<ul id="smartstore-cart-items" class="smartstore-cart-widget__items"></ul>
	</div>
</div>
