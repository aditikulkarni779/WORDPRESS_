<?php
/**
 * Site-wide cart asset loading.
 *
 * @package SmartStore\Cart
 */

namespace SmartStore\Cart;

defined( 'ABSPATH' ) || exit;

/**
 * Loads cart.js on every frontend request. Unlike wishlist/compare (only
 * needed on specific pages), the add-to-cart form WooCommerce renders can
 * appear almost anywhere — single product pages, shop/category loops,
 * cross-sells, related products — so cart.js's site-wide form-submit
 * listener needs to be present broadly rather than gated per template.
 */
class CartAssets {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues cart assets.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		AssetLoader::enqueue();
	}
}
