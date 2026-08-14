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
 * Deactivation never deletes customer, order, product, or SmartStore data —
 * only deactivation is destructive to nothing. Full data removal is only
 * ever performed by uninstall.php, and only when the user opts in (Phase 3).
 * No scheduled events or transients exist yet in this phase, so there is
 * nothing to clear.
 */
class Deactivator {

	/**
	 * Runs on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {}
}
