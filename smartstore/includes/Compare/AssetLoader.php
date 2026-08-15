<?php
/**
 * Compare script/style enqueueing.
 *
 * @package SmartStore\Compare
 */

namespace SmartStore\Compare;

use SmartStore\RestApi\RestApiBootstrap;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the compare scripts and localized config. Shared by the single
 * product page button, the filter-grid cards, and the dedicated compare
 * page — same rationale as Wishlist\AssetLoader.
 */
class AssetLoader {

	/**
	 * Enqueues smartstore-utils and smartstore-compare, with server config
	 * localized onto the latter. Safe to call multiple times per request.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		wp_enqueue_script(
			'smartstore-utils',
			SMARTSTORE_PLUGIN_URL . 'assets/js/utils.js',
			array(),
			SMARTSTORE_VERSION,
			true
		);

		wp_enqueue_script(
			'smartstore-compare',
			SMARTSTORE_PLUGIN_URL . 'assets/js/compare.js',
			array( 'smartstore-utils' ),
			SMARTSTORE_VERSION,
			true
		);

		$settings  = get_option( 'smartstore_settings', array() );
		$max_items = isset( $settings['compare_max_items'] ) ? (int) $settings['compare_max_items'] : 4;

		wp_localize_script(
			'smartstore-compare',
			'smartStoreCompareConfig',
			array(
				'restUrl'     => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/compare' ) ),
				'productsUrl' => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/products' ) ),
				'trackUrl'    => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/analytics/track' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'isLoggedIn'  => is_user_logged_in(),
				'maxItems'    => $max_items,
				'i18n'        => array(
					'add'          => __( 'Add to Compare', 'smartstore' ),
					'remove'       => __( 'Remove from Compare', 'smartstore' ),
					'error'        => __( 'Something went wrong. Please try again.', 'smartstore' ),
					'empty'        => __( 'No products selected for comparison.', 'smartstore' ),
					'loading'      => __( 'Loading comparison…', 'smartstore' ),
					/* translators: %d: maximum number of products that can be compared at once */
					'limitReached' => __( 'You can compare up to %d products at a time.', 'smartstore' ),
				),
			)
		);
	}
}
