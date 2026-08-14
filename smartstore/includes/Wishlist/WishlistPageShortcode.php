<?php
/**
 * Storefront wishlist page shortcode.
 *
 * @package SmartStore\Wishlist
 */

namespace SmartStore\Wishlist;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the [smartstore_wishlist] shortcode: an empty grid container
 * that assets/js/wishlist.js populates — from the REST API for logged-in
 * users, or by hydrating locally-stored product IDs for guests.
 */
class WishlistPageShortcode {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_shortcode( 'smartstore_wishlist', array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode output.
	 *
	 * @return string
	 */
	public function render(): string {
		$this->enqueue_assets();

		ob_start();
		include SMARTSTORE_PLUGIN_DIR . 'templates/wishlist-page.php';

		return (string) ob_get_clean();
	}

	/**
	 * Enqueues wishlist assets and passes server config to JS.
	 *
	 * @return void
	 */
	private function enqueue_assets(): void {
		wp_enqueue_style(
			'smartstore-filter',
			SMARTSTORE_PLUGIN_URL . 'assets/css/filter.css',
			array(),
			SMARTSTORE_VERSION
		);

		AssetLoader::enqueue();
	}
}
