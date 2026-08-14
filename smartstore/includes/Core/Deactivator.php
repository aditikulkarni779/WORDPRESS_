<?php
/**
 * Plugin deactivation logic.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin deactivation.
 *
 * Deactivation never deletes customer, order, product, or SmartStore data.
 * Settings (`smartstore_settings`), version options, and all future
 * SmartStore data survive deactivation/reactivation intact. Full data
 * removal is only ever performed by uninstall.php, and only when the user
 * has opted in via the `delete_data_on_uninstall` setting. No scheduled
 * events or transients exist yet, so there is nothing to clear here.
 */
class Deactivator {

	/**
	 * Runs on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {}
}
