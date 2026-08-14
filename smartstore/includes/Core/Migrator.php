<?php
/**
 * Schema/version migration dispatcher.
 *
 * @package SmartStore\Core
 */

namespace SmartStore\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs version-gated migration steps.
 *
 * No schema changes exist yet in this initial release — this class exists
 * as the real dispatch point future phases (e.g. the Phase 12 analytics
 * event table) hook into, so schema changes are never applied ad hoc.
 */
class Migrator {

	/**
	 * Runs pending migrations if the installed DB version is behind.
	 *
	 * Safe to call on every request: a single cached get_option() read,
	 * short-circuits when already current.
	 *
	 * @return void
	 */
	public static function maybe_migrate(): void {
		$installed_version = get_option( 'smartstore_db_version', '0' );

		if ( version_compare( $installed_version, SMARTSTORE_DB_VERSION, '>=' ) ) {
			return;
		}

		self::run_migrations( $installed_version );

		update_option( 'smartstore_db_version', SMARTSTORE_DB_VERSION );
		update_option( 'smartstore_version', SMARTSTORE_VERSION );
	}

	/**
	 * Runs each migration step needed to reach the current schema version.
	 *
	 * @param string $from_version The previously installed DB version.
	 * @return void
	 */
	private static function run_migrations( string $from_version ): void {
		// No migration steps yet — first release, nothing to upgrade from.
		// Future steps are added here as version-gated blocks, e.g.:
		// if ( version_compare( $from_version, '1.1.0', '<' ) ) { ... }
	}
}
