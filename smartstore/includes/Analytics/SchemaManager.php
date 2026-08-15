<?php
/**
 * Analytics events table schema.
 *
 * @package SmartStore\Analytics
 */

namespace SmartStore\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Creates/drops the smartstore_analytics_events table.
 *
 * Custom-table justification (Module 12 decision, made in Phase 0):
 * WordPress/WooCommerce have no native concept of "product view count" or
 * "wishlist/compare add frequency" — there is no existing table or postmeta
 * this could be derived from without inventing a new place to store it.
 * Every other feature in this plugin (wishlist, compare, product metadata)
 * deliberately avoided a custom table because WP/WC APIs already covered
 * the need; this is the one case where they don't.
 */
class SchemaManager {

	/**
	 * Table name, without the WP prefix.
	 */
	private const TABLE = 'smartstore_analytics_events';

	/**
	 * Returns the fully-prefixed table name.
	 *
	 * @return string
	 */
	public static function table_name(): string {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Creates the table (or updates it to match this schema, if it
	 * already exists — dbDelta() handles both via CREATE TABLE syntax).
	 *
	 * Schema:
	 * - id: surrogate primary key.
	 * - event_type: 'product_view' | 'wishlist_add' | 'compare_add'.
	 * - object_id: product ID the event is about.
	 * - user_id: nullable — populated only for logged-in users. Guest
	 *   events intentionally store no identifying information at all
	 *   (see EventTracker) since the features built on this data only
	 *   need aggregate per-product counts, not per-visitor correlation.
	 * - session_hash: reserved for future use if a feature ever needs
	 *   per-guest-session correlation; not populated in this phase.
	 * - created_at: event timestamp (UTC), used both for retention
	 *   cleanup and any future time-windowed reporting.
	 *
	 * Indexes: (event_type, object_id) supports the aggregate "top N
	 * products by event count" queries every dashboard metric runs;
	 * created_at supports the retention purge's range delete.
	 *
	 * @return void
	 */
	public static function create_events_table(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		// dbDelta() is whitespace/format-sensitive (two spaces before
		// "KEY", primary key spacing, etc.) — formatting here follows
		// WordPress core's documented requirements exactly.
		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			event_type VARCHAR(32) NOT NULL,
			object_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NULL,
			session_hash VARCHAR(64) NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY event_type_object_id (event_type, object_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	/**
	 * Drops the table. Only ever called by Uninstaller, and only when the
	 * user has opted into data deletion.
	 *
	 * @return void
	 */
	public static function drop_events_table(): void {
		global $wpdb;

		$table_name = self::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is our own prefix + constant, not user input; DROP TABLE doesn't support placeholders for identifiers.
		$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
	}
}
