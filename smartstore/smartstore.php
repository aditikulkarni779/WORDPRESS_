<?php
/**
 * Plugin Name:       WooCommerce SmartStore
 * Plugin URI:        https://github.com/your-org/smartstore
 * Description:       Advanced product discovery, wishlist, comparison, inventory monitoring, and analytics for WooCommerce.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * Author:            Your Name
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smartstore
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'SMARTSTORE_VERSION', '1.0.0' );
define( 'SMARTSTORE_DB_VERSION', '1.0.0' );
define( 'SMARTSTORE_PLUGIN_FILE', __FILE__ );
define( 'SMARTSTORE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMARTSTORE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SMARTSTORE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Composer autoloader (PSR-4: SmartStore\ -> includes/). Required — run `composer install` in smartstore/.
$smartstore_autoloader = SMARTSTORE_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! file_exists( $smartstore_autoloader ) ) {
	add_action(
		'admin_notices',
		function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'SmartStore: dependencies not installed. Run "composer install" in the plugin directory.', 'smartstore' )
			);
		}
	);
	return;
}

require_once $smartstore_autoloader;

register_activation_hook( __FILE__, array( \SmartStore\Core\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \SmartStore\Core\Deactivator::class, 'deactivate' ) );

/**
 * Boots the plugin once all plugins have loaded, so WooCommerce's presence
 * can be reliably detected regardless of plugin load order.
 */
add_action( 'plugins_loaded', array( \SmartStore\Core\Plugin::class, 'instance' ) );
