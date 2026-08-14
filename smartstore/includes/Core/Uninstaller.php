<?php
/**
 * Plugin uninstall logic.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin uninstall (delete from Plugins screen), invoked by
 * uninstall.php.
 *
 * Deletion is opt-in: the `delete_data_on_uninstall` setting defaults to
 * false, so uninstalling SmartStore never silently destroys data. This
 * only ever removes data SmartStore itself owns. It never deletes
 * WordPress users, WooCommerce orders/products, WordPress posts, or any
 * other plugin's data.
 *
 * Currently owned data is limited to plugin options — no custom tables,
 * postmeta, or usermeta exist yet. This method is extended in later
 * phases as product metadata (postmeta), wishlist (usermeta), and
 * analytics (custom table) are implemented, each adding its own cleanup
 * step here.
 */
class Uninstaller {

	/**
	 * Runs on uninstall.
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		$settings = get_option( 'smartstore_settings', array() );

		if ( empty( $settings['delete_data_on_uninstall'] ) ) {
			return;
		}

		self::delete_options();
	}

	/**
	 * Deletes SmartStore's own options.
	 *
	 * @return void
	 */
	private static function delete_options(): void {
		delete_option( 'smartstore_version' );
		delete_option( 'smartstore_db_version' );
		delete_option( 'smartstore_settings' );
	}
}
