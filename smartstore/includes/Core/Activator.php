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
 * Kept intentionally minimal in this phase — records the installed plugin
 * and schema versions so later phases can detect upgrades and run
 * migrations. Default settings, capability setup, and migration handling
 * are added in Phase 3 alongside the full activation/deactivation/uninstall
 * lifecycle.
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
	}
}
