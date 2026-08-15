<?php
/**
 * Analytics event retention (scheduled cleanup).
 *
 * @package SmartStore\Analytics
 */

namespace SmartStore\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Purges analytics events older than the configured retention window.
 *
 * Data retention strategy (Module 12): event rows are useful for
 * aggregate reporting (top products, frequency counts) but have no
 * long-term value individually, and accumulate indefinitely otherwise.
 * A daily cron job deletes rows older than `analytics_retention_days`
 * (default 90, configurable — see Activator's default settings).
 */
class RetentionCron {

	/**
	 * Cron hook name.
	 */
	public const HOOK = 'smartstore_purge_old_analytics_events';

	/**
	 * Registers the cron callback.
	 */
	public function __construct() {
		add_action( self::HOOK, array( $this, 'purge' ) );
	}

	/**
	 * Schedules the daily cron event, if not already scheduled.
	 *
	 * @return void
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::HOOK );
		}
	}

	/**
	 * Removes the scheduled cron event.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}
	}

	/**
	 * Deletes events older than the configured retention window.
	 *
	 * @return void
	 */
	public function purge(): void {
		$settings = get_option( 'smartstore_settings', array() );
		$days     = isset( $settings['analytics_retention_days'] ) ? (int) $settings['analytics_retention_days'] : 90;

		if ( $days <= 0 ) {
			return;
		}

		global $wpdb;
		$table  = SchemaManager::table_name();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name interpolated (our own prefix), value passed through prepare().
		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff )
		);
	}
}
