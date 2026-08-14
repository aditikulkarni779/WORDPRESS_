<?php
/**
 * Compare toggle button on the single product page.
 *
 * @package SmartStore\Compare
 */

namespace SmartStore\Compare;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the "Add to Compare" toggle button on the single product page.
 * Same guest/auth split as WishlistButton: authenticated state is known
 * server-side, guest state lives in localStorage and is corrected
 * client-side by assets/js/compare.js.
 */
class CompareButton {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'render' ), 32 );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Enqueues compare assets on single product pages.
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

		$product_id = $product->get_id();
		$in_compare = is_user_logged_in()
			&& ( new CompareRepository() )->has( get_current_user_id(), $product_id );

		printf(
			'<button type="button" class="smartstore-compare-toggle%s" data-product-id="%d" aria-pressed="%s">%s</button>',
			$in_compare ? ' is-active' : '',
			(int) $product_id,
			$in_compare ? 'true' : 'false',
			$in_compare
				? esc_html__( 'Remove from Compare', 'smartstore' )
				: esc_html__( 'Add to Compare', 'smartstore' )
		);
	}
}
