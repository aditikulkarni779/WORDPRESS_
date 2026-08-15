<?php
/**
 * Storefront mini-cart widget shortcode.
 *
 * @package SmartStore\Cart
 */

namespace SmartStore\Cart;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the [smartstore_cart] shortcode: a collapsible cart widget
 * (count, subtotal, line items with quantity/remove controls) that
 * assets/js/cart.js populates via the REST API.
 */
class MiniCartShortcode {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_shortcode( 'smartstore_cart', array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode output.
	 *
	 * @return string
	 */
	public function render(): string {
		AssetLoader::enqueue();

		ob_start();
		include SMARTSTORE_PLUGIN_DIR . 'templates/mini-cart.php';

		return (string) ob_get_clean();
	}
}
