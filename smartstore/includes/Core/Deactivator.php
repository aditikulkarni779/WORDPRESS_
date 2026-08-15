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
 * Settings (`smartstore_settings`), version options, and all SmartStore
 * data (including analytics events) survive deactivation/reactivation
 * intact. Full data removal is only ever performed by uninstall.php, and
 * only when the user has opted in via the `delete_data_on_uninstall`
 * setting.
 *
 * The one thing deactivation does clean up: the analytics retention cron
 * event, since a deactivated plugin's cron callback should not keep
 * firing (`RetentionCron::purge()` is unhooked along with everything
 * else once the plugin isn't loaded, so leaving the schedule active would
 * just be a silently-failing no-op event forever).
 */
class Deactivator {

	/**
	 * Runs on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		\SmartStore\Analytics\RetentionCron::unschedule();
	}
}
