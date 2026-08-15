<?php
/**
 * Wishlist script/style enqueueing.
 *
 * @package SmartStore\Wishlist
 */

namespace SmartStore\Wishlist;

use SmartStore\RestApi\RestApiBootstrap;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the wishlist scripts and localized config.
 *
 * Shared by three call sites that all need wishlist toggle buttons to
 * work — the single product page button, the filter-grid cards, and the
 * dedicated wishlist page — so the enqueue/localize logic lives in one
 * place rather than being copy-pasted three times.
 */
class AssetLoader {

	/**
	 * Enqueues smartstore-utils and smartstore-wishlist, with server
	 * config localized onto the latter. Safe to call multiple times per
	 * request — wp_enqueue_script()/wp_localize_script() are idempotent
	 * per handle.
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
			'smartstore-wishlist',
			SMARTSTORE_PLUGIN_URL . 'assets/js/wishlist.js',
			array( 'smartstore-utils' ),
			SMARTSTORE_VERSION,
			true
		);

		wp_localize_script(
			'smartstore-wishlist',
			'smartStoreWishlistConfig',
			array(
				'restUrl'     => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/wishlist' ) ),
				'productsUrl' => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/products' ) ),
				'trackUrl'    => esc_url_raw( rest_url( RestApiBootstrap::NAMESPACE_NAME . '/analytics/track' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'isLoggedIn'  => is_user_logged_in(),
				'i18n'        => array(
					'add'     => __( 'Add to Wishlist', 'smartstore' ),
					'remove'  => __( 'Remove from Wishlist', 'smartstore' ),
					'error'   => __( 'Something went wrong. Please try again.', 'smartstore' ),
					'empty'   => __( 'Your wishlist is empty.', 'smartstore' ),
					'loading' => __( 'Loading wishlist…', 'smartstore' ),
				),
			)
		);
	}
}
