<?php
/**
 * Records and aggregates SmartStore analytics events.
 *
 * @package SmartStore\Analytics
 */

namespace SmartStore\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Writes rows to the analytics events table and reads them back
 * aggregated ("top N products by event count").
 *
 * Guest events store no identifying information at all — user_id is
 * populated only for logged-in users, and session_hash is left unused
 * (see SchemaManager). This is a deliberate choice, not an oversight:
 * every metric built on this table (most-viewed, wishlist frequency,
 * comparison frequency) only needs an aggregate count per product, never
 * "did this specific visitor do X" — so there's nothing to gain from
 * correlating guest events to a session, and real privacy cost in doing
 * so anyway.
 */
class EventTracker {

	public const TYPE_PRODUCT_VIEW = 'product_view';
	public const TYPE_WISHLIST_ADD = 'wishlist_add';
	public const TYPE_COMPARE_ADD  = 'compare_add';

	/**
	 * Whitelist of recordable event types — prevents this from becoming
	 * an open-ended logging endpoint for arbitrary strings.
	 */
	private const VALID_TYPES = array( self::TYPE_PRODUCT_VIEW, self::TYPE_WISHLIST_ADD, self::TYPE_COMPARE_ADD );

	/**
	 * Checks whether a string is a recordable event type.
	 *
	 * @param string $event_type Event type.
	 * @return bool
	 */
	public static function is_valid_type( string $event_type ): bool {
		return in_array( $event_type, self::VALID_TYPES, true );
	}

	/**
	 * Records one event.
	 *
	 * @param string $event_type One of the TYPE_* constants.
	 * @param int    $object_id  Product ID the event is about.
	 * @return bool
	 */
	public function record( string $event_type, int $object_id ): bool {
		if ( ! self::is_valid_type( $event_type ) || $object_id <= 0 ) {
			return false;
		}

		global $wpdb;

		$user_id = get_current_user_id();

		$inserted = $wpdb->insert(
			SchemaManager::table_name(),
			array(
				'event_type' => $event_type,
				'object_id'  => $object_id,
				'user_id'    => $user_id > 0 ? $user_id : null,
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%d', '%d', '%s' )
		);

		return false !== $inserted;
	}

	/**
	 * Returns the top products by event count for a given type.
	 *
	 * @param string $event_type Event type.
	 * @param int    $limit      Maximum rows to return.
	 * @return array<int, array{product_id: int, name: string, count: int}>
	 */
	public function top_by_event( string $event_type, int $limit = 5 ): array {
		if ( ! self::is_valid_type( $event_type ) ) {
			return array();
		}

		global $wpdb;
		$table = SchemaManager::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name interpolated (our own prefix), all values passed through prepare().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT object_id, COUNT(*) AS event_count
				 FROM {$table}
				 WHERE event_type = %s
				 GROUP BY object_id
				 ORDER BY event_count DESC
				 LIMIT %d",
				$event_type,
				$limit
			)
		);

		$results = array();

		foreach ( $rows as $row ) {
			$product = wc_get_product( (int) $row->object_id );

			if ( ! $product ) {
				continue; // Product since deleted — skip rather than show a broken row.
			}

			$results[] = array(
				'product_id' => (int) $row->object_id,
				'name'       => $product->get_name(),
				'count'      => (int) $row->event_count,
			);
		}

		return $results;
	}

	/**
	 * Returns the total number of events of a given type.
	 *
	 * @param string $event_type Event type.
	 * @return int
	 */
	public function total_count( string $event_type ): int {
		if ( ! self::is_valid_type( $event_type ) ) {
			return 0;
		}

		global $wpdb;
		$table = SchemaManager::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name interpolated (our own prefix), value passed through prepare().
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_type = %s", $event_type )
		);
	}
}
