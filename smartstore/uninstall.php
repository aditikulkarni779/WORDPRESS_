<?php
/**
 * Fires when the plugin is deleted from the Plugins screen (not on
 * deactivation). WordPress requires this exact filename/location.
 *
 * @package SmartStore
 */

// If uninstall.php is not called by WordPress, exit.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$smartstore_autoloader = __DIR__ . '/vendor/autoload.php';

if ( ! file_exists( $smartstore_autoloader ) ) {
	// Autoloader missing (e.g. plugin was never fully set up) — nothing
	// SmartStore-owned to clean up beyond what WordPress removes on its own.
	return;
}

require_once $smartstore_autoloader;

\SmartStore\Core\Uninstaller::uninstall();
