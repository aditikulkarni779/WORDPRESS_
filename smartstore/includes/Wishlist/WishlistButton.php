<?php
/**
 * Wishlist toggle button on the single product page.
 *
 * @package SmartStore\Wishlist
 */

namespace SmartStore\Wishlist;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the wishlist toggle button on the single product page.
 *
 * For authenticated users, the initial active/inactive state is known
 * server-side. For guests, the wishlist lives in localStorage, which PHP
 * can't read — the button renders in its default "Add" state and
 * assets/js/wishlist.js corrects it client-side on load.
 */
class WishlistButton {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'render' ), 31 );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Enqueues wishlist assets on single product pages.
	 *
	 * @return void
	 */
	public function maybe_enqueue_assets(): void {
		if ( function_exists( 'is_product' ) && is_product() ) {
			AssetLoader::enqueue();
		}
	}

	/**
	 * Renders the button for the current global $product.
	 *
	 * @return void
	 */
	public function render(): void {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$product_id  = $product->get_id();
		$in_wishlist = is_user_logged_in()
			&& ( new WishlistRepository() )->has( get_current_user_id(), $product_id );

		printf(
			'<button type="button" class="smartstore-wishlist-toggle%s" data-product-id="%d" aria-pressed="%s">%s</button>',
			$in_wishlist ? ' is-active' : '',
			(int) $product_id,
			$in_wishlist ? 'true' : 'false',
			$in_wishlist
				? esc_html__( 'Remove from Wishlist', 'smartstore' )
				: esc_html__( 'Add to Wishlist', 'smartstore' )
		);
	}
}
