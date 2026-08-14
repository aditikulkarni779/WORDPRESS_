<?php
/**
 * Storefront product filter shortcode.
 *
 * @package SmartStore\Frontend
 */

namespace SmartStore\Frontend;

use SmartStore\Filtering\FilterOptions;
use SmartStore\Filtering\ProductQuery;
use SmartStore\RestApi\RestApiBootstrap;
use SmartStore\Wishlist\AssetLoader as WishlistAssetLoader;
use SmartStore\Compare\AssetLoader as CompareAssetLoader;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the [smartstore_products] shortcode: a filter form plus an empty
 * product grid that assets/js/filter.js populates via the REST API.
 */
class ProductFilterShortcode {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_shortcode( 'smartstore_products', array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode output.
	 *
	 * @return string
	 */
	public function render(): string {
		$this->enqueue_assets();

		$categories = FilterOptions::categories();
		$brands     = FilterOptions::brands();

		ob_start();
		include SMARTSTORE_PLUGIN_DIR . 'templates/product-filters.php';
		include SMARTSTORE_PLUGIN_DIR . 'templates/product-grid.php';

		return (string) ob_get_clean();
	}

	/**
	 * Enqueues the filter script/style and passes server config to JS via
	 * wp_localize_script — REST URL and nonce are never hardcoded in JS.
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

		WishlistAssetLoader::enqueue();
		CompareAssetLoader::enqueue();

		wp_enqueue_script(
			'smartstore-filter',
			SMARTSTORE_PLUGIN_URL . 'assets/js/filter.js',
			array( 'smartstore-utils', 'smartstore-wishlist', 'smartstore-compare' ),
			SMARTSTORE_VERSION,
			true
		);

		wp_localize_script(
			'smartstore-filter',
			'smartStoreFilterConfig',
			array(
				'restUrl' => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/products' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'perPage' => ProductQuery::DEFAULT_PER_PAGE,
				'i18n'    => array(
					'loading' => __( 'Loading products…', 'smartstore' ),
					'empty'   => __( 'No products match your filters.', 'smartstore' ),
					'error'   => __( 'Something went wrong loading products. Please try again.', 'smartstore' ),
				),
			)
		);
	}
}
