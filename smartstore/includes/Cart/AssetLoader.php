<?php
/**
 * Cart script/style enqueueing.
 *
 * @package SmartStore\Cart
 */

namespace SmartStore\Cart;

use SmartStore\RestApi\RestApiBootstrap;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the cart scripts and localized config.
 */
class AssetLoader {

	/**
	 * Enqueues smartstore-utils and smartstore-cart, with server config
	 * localized onto the latter. Safe to call multiple times per request.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		wp_enqueue_style(
			'smartstore-filter',
			SMARTSTORE_PLUGIN_URL . 'assets/css/filter.css',
			array(),
			SMARTSTORE_VERSION
		);

		wp_enqueue_script(
			'smartstore-utils',
			SMARTSTORE_PLUGIN_URL . 'assets/js/utils.js',
			array(),
			SMARTSTORE_VERSION,
			true
		);

		wp_enqueue_script(
			'smartstore-cart',
			SMARTSTORE_PLUGIN_URL . 'assets/js/cart.js',
			array( 'smartstore-utils' ),
			SMARTSTORE_VERSION,
			true
		);

		wp_localize_script(
			'smartstore-cart',
			'smartStoreCartConfig',
			array(
				'restUrl' => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/cart' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'adding'  => __( 'Adding…', 'smartstore' ),
					'added'   => __( 'Added to cart', 'smartstore' ),
					'error'   => __( 'Something went wrong. Please try again.', 'smartstore' ),
					'empty'   => __( 'Your cart is empty.', 'smartstore' ),
					'loading' => __( 'Loading cart…', 'smartstore' ),
					'remove'  => __( 'Remove', 'smartstore' ),
				),
			)
		);
	}
}
