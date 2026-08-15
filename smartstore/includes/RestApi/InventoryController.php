<?php
/**
 * REST controller for inventory data.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Filtering\ProductTransformer;
use SmartStore\Inventory\InventoryService;

defined( 'ABSPATH' ) || exit;

/**
 * GET /smartstore/v1/inventory — admin-only. The Phase 9 admin screen
 * (WP_List_Table) is the primary UI for this data; this endpoint exposes
 * the same InventoryService data as a documented API surface (e.g. for
 * an external dashboard or integration), reusing the identical service
 * rather than re-implementing the stock queries.
 */
class InventoryController {

	/**
	 * Registers the route.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/inventory',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_inventory' ),
				'permission_callback' => array( $this, 'check_admin' ),
				'args'                => array(
					'view'     => array(
						'default'           => 'low_stock',
						'validate_callback' => static function ( $value ) {
							return in_array( $value, array( 'low_stock', 'out_of_stock' ), true );
						},
					),
					'page'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'per_page' => array(
						'default'           => InventoryService::PER_PAGE,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Permission callback: requires manage_woocommerce, matching the
	 * admin screen this data also powers.
	 *
	 * @return bool
	 */
	public function check_admin(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Handles GET /inventory.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_inventory( \WP_REST_Request $request ): \WP_REST_Response {
		$service   = new InventoryService();
		$settings  = get_option( 'smartstore_settings', array() );
		$threshold = isset( $settings['low_stock_threshold'] ) ? (int) $settings['low_stock_threshold'] : 5;

		$view     = (string) $request->get_param( 'view' );
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 50, max( 1, (int) $request->get_param( 'per_page' ) ) );

		$result = 'out_of_stock' === $view
			? $service->out_of_stock_products( $page, $per_page )
			: $service->low_stock_products( $threshold, $page, $per_page );

		$products = array_map( array( ProductTransformer::class, 'to_array' ), $result['products'] );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'view'       => $view,
					'threshold'  => $threshold,
					'counts'     => $service->counts( $threshold ),
					'products'   => $products,
					'pagination' => array(
						'page'     => $page,
						'per_page' => $per_page,
						'total'    => $result['total'],
						'pages'    => $result['pages'],
					),
				),
			)
		);
	}
}
