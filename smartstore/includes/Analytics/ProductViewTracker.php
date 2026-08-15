<?php
/**
 * Server-side product view tracking.
 *
 * @package SmartStore\Analytics
 */

namespace SmartStore\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Records a product_view event on every single-product page load.
 *
 * Tracked server-side (template_redirect) rather than via a client-side
 * beacon like wishlist/compare adds: page views work identically for
 * every visitor without depending on JavaScript running, and there's no
 * "guest vs authenticated" split to bridge here the way there is for
 * wishlist/compare (which live in localStorage for guests) — every
 * visitor who loads the page is equally trackable server-side.
 */
class ProductViewTracker {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_track' ) );
	}

	/**
	 * Records a view if the current request is a single product page.
	 *
	 * @return void
	 */
	public function maybe_track(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$product_id = get_queried_object_id();

		if ( ! $product_id ) {
			return;
		}

		( new EventTracker() )->record( EventTracker::TYPE_PRODUCT_VIEW, $product_id );
	}
}
