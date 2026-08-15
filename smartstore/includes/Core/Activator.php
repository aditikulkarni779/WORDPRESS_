<?php
/**
 * Plugin activation logic.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin activation.
 *
 * Initializes version tracking and default settings, then runs any pending
 * migrations. Deliberately avoids expensive operations (no rewrite flush —
 * nothing in the plugin registers rewrite rules; no capability provisioning
 * — the plugin relies entirely on WooCommerce's existing `manage_woocommerce`
 * capability rather than defining its own roles/caps).
 */
class Activator {

	/**
	 * Runs on activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		add_option( 'smartstore_version', SMARTSTORE_VERSION );
		add_option( 'smartstore_db_version', SMARTSTORE_DB_VERSION );
		add_option( 'smartstore_settings', self::default_settings() );

		Migrator::maybe_migrate();

		\SmartStore\Analytics\RetentionCron::schedule();
	}

	/**
	 * Returns the default settings applied on first activation.
	 *
	 * Each key is owned by the module that reads it:
	 * - low_stock_threshold: Inventory module (Phase 9).
	 * - compare_max_items: Comparison module (Phase 7).
	 * - analytics_retention_days: Analytics event retention (Phase 11/12).
	 * - delete_data_on_uninstall: Uninstaller — opt-in, defaults to false
	 *   so uninstalling never silently destroys data (Module 4 requirement).
	 *
	 * @return array<string, mixed>
	 */
	public static function default_settings(): array {
		return array(
			'low_stock_threshold'      => 5,
			'compare_max_items'        => 4,
			'analytics_retention_days' => 90,
			'delete_data_on_uninstall' => false,
		);
	}
}
