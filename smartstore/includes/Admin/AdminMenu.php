<?php
/**
 * SmartStore admin menu registration.
 *
 * @package SmartStore\Admin
 */

namespace SmartStore\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the top-level "SmartStore" admin menu. Dashboard is the
 * landing page; Inventory is a sibling page. Further pages (e.g.
 * Settings) are added here as later phases build them.
 */
class AdminMenu {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Enqueues admin assets only on SmartStore admin pages.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function maybe_enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'smartstore' ) ) {
			return;
		}

		wp_enqueue_style(
			'smartstore-admin',
			SMARTSTORE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SMARTSTORE_VERSION
		);
	}

	/**
	 * Registers the menu and its pages.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'SmartStore', 'smartstore' ),
			__( 'SmartStore', 'smartstore' ),
			'manage_woocommerce',
			'smartstore-dashboard',
			array( $this, 'render_dashboard_page' ),
			'dashicons-store',
			56
		);

		add_submenu_page(
			'smartstore-dashboard',
			__( 'Dashboard', 'smartstore' ),
			__( 'Dashboard', 'smartstore' ),
			'manage_woocommerce',
			'smartstore-dashboard',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'smartstore-dashboard',
			__( 'Inventory', 'smartstore' ),
			__( 'Inventory', 'smartstore' ),
			'manage_woocommerce',
			'smartstore-inventory',
			array( $this, 'render_inventory_page' )
		);
	}

	/**
	 * Renders the Dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard_page(): void {
		( new DashboardPage() )->render();
	}

	/**
	 * Renders the Inventory page.
	 *
	 * @return void
	 */
	public function render_inventory_page(): void {
		( new InventoryPage() )->render();
	}
}
