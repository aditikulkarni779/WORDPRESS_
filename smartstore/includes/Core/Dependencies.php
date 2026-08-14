<?php
/**
 * Runtime dependency checks.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies the environment SmartStore needs is actually present at runtime.
 *
 * The "Requires Plugins" header blocks activation without WooCommerce on
 * WP 6.5+, but WooCommerce can still be deactivated afterward, so this check
 * runs on every load rather than only at activation time.
 */
class Dependencies {

	/**
	 * Checks whether all runtime dependencies are satisfied.
	 *
	 * @return bool
	 */
	public static function are_satisfied(): bool {
		return self::is_woocommerce_active();
	}

	/**
	 * Checks whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Renders an admin notice explaining why SmartStore is inactive.
	 *
	 * @return void
	 */
	public static function render_missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'SmartStore requires WooCommerce to be installed and active. SmartStore functionality is currently disabled.', 'smartstore' )
		);
	}
}
