<?php
/**
 * SmartStore Dashboard admin page.
 *
 * @package SmartStore\Admin
 */

namespace SmartStore\Admin;

use SmartStore\Analytics\EventTracker;
use SmartStore\Analytics\SalesAnalytics;
use SmartStore\Inventory\InventoryService;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the tabbed Dashboard: Overview, Sales Analytics, Inventory,
 * Product Analytics. Every figure shown is either computed live from
 * WooCommerce data or, where the underlying tracking doesn't exist yet
 * (product views, wishlist/comparison frequency — added in a later
 * Analytics phase), explicitly labeled as unavailable rather than shown
 * as a fabricated number.
 */
class DashboardPage {

	/**
	 * Valid tab keys.
	 *
	 * @var string[]
	 */
	private const TABS = array( 'overview', 'sales', 'inventory', 'products' );

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smartstore' ) );
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab switch, no state change.
		$tab = in_array( $tab, self::TABS, true ) ? $tab : 'overview';

		$data = $this->data_for_tab( $tab );

		include SMARTSTORE_PLUGIN_DIR . 'templates/admin/dashboard-page.php';
	}

	/**
	 * Builds the data needed for a given tab.
	 *
	 * @param string $tab Tab key.
	 * @return array<string, mixed>
	 */
	private function data_for_tab( string $tab ): array {
		$sales     = new SalesAnalytics();
		$inventory = new InventoryService();
		$settings  = get_option( 'smartstore_settings', array() );
		$threshold = isset( $settings['low_stock_threshold'] ) ? (int) $settings['low_stock_threshold'] : 5;

		switch ( $tab ) {
			case 'sales':
				return array(
					'today' => $sales->summary_for_period( 'today' ),
					'week'  => $sales->summary_for_period( 'week' ),
					'month' => $sales->summary_for_period( 'month' ),
					'top'   => $sales->top_selling_products( 5 ),
				);

			case 'inventory':
				return array(
					'counts'    => $inventory->counts( $threshold ),
					'low_stock' => $inventory->low_stock_products( $threshold, 1, 5 )['products'],
					'threshold' => $threshold,
				);

			case 'products':
				$tracker = new EventTracker();

				return array(
					'top_selling'     => $sales->top_selling_products( 5 ),
					'most_viewed'     => $tracker->top_by_event( EventTracker::TYPE_PRODUCT_VIEW, 5 ),
					'most_wishlisted' => $tracker->top_by_event( EventTracker::TYPE_WISHLIST_ADD, 5 ),
					'most_compared'   => $tracker->top_by_event( EventTracker::TYPE_COMPARE_ADD, 5 ),
				);

			default:
				$all_time      = $sales->summary_for_period( 'all' );
				$product_count = wp_count_posts( 'product' );

				return array(
					'total_products'      => (int) $product_count->publish + (int) $product_count->draft + (int) $product_count->pending + (int) $product_count->private,
					'published_products'  => (int) $product_count->publish,
					'inventory_counts'    => $inventory->counts( $threshold ),
					'orders'              => $all_time['order_count'],
					'revenue'             => $all_time['revenue'],
					'average_order_value' => $all_time['average_order_value'],
				);
		}
	}
}
