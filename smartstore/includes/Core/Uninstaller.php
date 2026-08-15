<?php
/**
 * Plugin uninstall logic.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

use SmartStore\Analytics\SchemaManager;
use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin uninstall (delete from Plugins screen), invoked by
 * uninstall.php.
 *
 * Deletion is opt-in: the `delete_data_on_uninstall` setting defaults to
 * false, so uninstalling SmartStore never silently destroys data. This
 * only ever removes data SmartStore itself owns:
 * - Plugin options (`smartstore_*`).
 * - Product postmeta with the `_smartstore_` prefix (Phase 4).
 * - Wishlist/compare usermeta (Phase 6/7).
 * - The analytics events table (Phase 11).
 *
 * It never deletes WordPress users, WooCommerce orders/products,
 * WordPress posts, or any other plugin's data.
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
		self::delete_product_meta();
		self::delete_user_meta();
		SchemaManager::drop_events_table();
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

	/**
	 * Deletes SmartStore's product postmeta (brand, condition, warranty,
	 * etc. — all keys share the `_smartstore_` prefix).
	 *
	 * @return void
	 */
	private static function delete_product_meta(): void {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is $wpdb's own property, not user input; the LIKE pattern is passed through prepare()/esc_like().
				$wpdb->esc_like( FieldRegistry::META_PREFIX ) . '%'
			)
		);
	}

	/**
	 * Deletes SmartStore's wishlist/compare usermeta across all users.
	 *
	 * @return void
	 */
	private static function delete_user_meta(): void {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->usermeta} WHERE meta_key IN (%s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is $wpdb's own property, not user input.
				'smartstore_wishlist',
				'smartstore_compare'
			)
		);
	}
}
