<?php
/**
 * SmartStore Inventory admin page.
 *
 * @package SmartStore\Admin
 */

namespace SmartStore\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the Inventory admin page: a low-stock threshold setting and a
 * low-stock/out-of-stock product table.
 */
class InventoryPage {

	/**
	 * Nonce action for the threshold form.
	 */
	private const NONCE_ACTION = 'smartstore_save_low_stock_threshold';

	/**
	 * Handles the threshold form submission, if present, then renders the
	 * page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smartstore' ) );
		}

		$notice = $this->maybe_save_threshold();

		$settings  = get_option( 'smartstore_settings', array() );
		$threshold = isset( $settings['low_stock_threshold'] ) ? (int) $settings['low_stock_threshold'] : 5;

		$table = new InventoryListTable( $threshold );
		$table->prepare_items();

		include SMARTSTORE_PLUGIN_DIR . 'templates/admin/inventory-page.php';
	}

	/**
	 * Saves the low-stock threshold if a valid, authorized submission is
	 * present.
	 *
	 * @return string|null A notice to display, or null.
	 */
	private function maybe_save_threshold(): ?string {
		if ( ! isset( $_POST['smartstore_low_stock_threshold'] ) ) {
			return null;
		}

		if (
			! isset( $_POST['smartstore_inventory_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['smartstore_inventory_nonce'] ) ), self::NONCE_ACTION )
		) {
			return __( 'Security check failed. Please try again.', 'smartstore' );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return __( 'You do not have permission to change this setting.', 'smartstore' );
		}

		$threshold = absint( wp_unslash( $_POST['smartstore_low_stock_threshold'] ) );
		$settings  = get_option( 'smartstore_settings', array() );

		$settings['low_stock_threshold'] = max( 0, $threshold );
		update_option( 'smartstore_settings', $settings );

		return __( 'Low-stock threshold updated.', 'smartstore' );
	}

	/**
	 * Renders the nonce field for the threshold form.
	 *
	 * @return void
	 */
	public static function nonce_field(): void {
		wp_nonce_field( self::NONCE_ACTION, 'smartstore_inventory_nonce' );
	}
}
