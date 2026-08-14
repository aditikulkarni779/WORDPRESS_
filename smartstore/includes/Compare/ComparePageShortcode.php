<?php
/**
 * Storefront comparison page shortcode.
 *
 * @package SmartStore\Compare
 */

namespace SmartStore\Compare;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the [smartstore_compare] shortcode: an empty table container
 * that assets/js/compare.js populates — from the REST API for logged-in
 * users, or by hydrating locally-stored product IDs for guests.
 */
class ComparePageShortcode {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_shortcode( 'smartstore_compare', array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode output.
	 *
	 * @return string
	 */
	public function render(): string {
		AssetLoader::enqueue();

		ob_start();
		include SMARTSTORE_PLUGIN_DIR . 'templates/compare-page.php';

		return (string) ob_get_clean();
	}
}
