<?php
/**
 * REST controller for analytics.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Analytics\EventTracker;
use SmartStore\Analytics\SalesAnalytics;

defined( 'ABSPATH' ) || exit;

/**
 * POST /smartstore/v1/analytics/track — public event beacon (wishlist/
 * compare adds, called client-side so guest activity is captured too;
 * product views are tracked server-side and don't use this route).
 *
 * GET /smartstore/v1/analytics/summary, GET /analytics/products —
 * admin-only aggregate reporting, used by the Dashboard (Phase 10) and
 * available as a documented API surface in their own right.
 */
class AnalyticsController {

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/analytics/track',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'track' ),
				'permission_callback' => array( $this, 'check_nonce' ),
				'args'                => array(
					'event_type' => array(
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							// Only client-beacon-originated types are accepted here —
							// product_view is server-tracked and deliberately excluded,
							// keeping this endpoint from becoming an arbitrary logging sink.
							return in_array(
								$value,
								array( EventTracker::TYPE_WISHLIST_ADD, EventTracker::TYPE_COMPARE_ADD ),
								true
							);
						},
					),
					'object_id'  => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/analytics/summary',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'summary' ),
				'permission_callback' => array( $this, 'check_admin' ),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/analytics/products',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'products' ),
				'permission_callback' => array( $this, 'check_admin' ),
			)
		);
	}

	/**
	 * Permission callback for the public tracking route: verifies the
	 * wp_rest nonce regardless of login state (same rationale as
	 * CartController — guests need to be able to call this, but it must
	 * still not be forgeable from an arbitrary third-party page).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function check_nonce( \WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error(
				'smartstore_invalid_nonce',
				__( 'Security check failed. Please refresh the page and try again.', 'smartstore' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Permission callback for the admin reporting routes.
	 *
	 * @return bool
	 */
	public function check_admin(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * POST /analytics/track.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function track( \WP_REST_Request $request ) {
		$event_type = (string) $request->get_param( 'event_type' );
		$object_id  = (int) $request->get_param( 'object_id' );

		$product = wc_get_product( $object_id );

		if ( ! $product || 'publish' !== get_post_status( $object_id ) ) {
			return new \WP_Error(
				'smartstore_invalid_product',
				__( 'The requested product does not exist.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		( new EventTracker() )->record( $event_type, $object_id );

		return rest_ensure_response( array( 'success' => true, 'data' => array() ) );
	}

	/**
	 * GET /analytics/summary.
	 *
	 * @return \WP_REST_Response
	 */
	public function summary(): \WP_REST_Response {
		$sales   = new SalesAnalytics();
		$tracker = new EventTracker();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'sales_all_time' => $sales->summary_for_period( 'all' ),
					'product_views'  => $tracker->total_count( EventTracker::TYPE_PRODUCT_VIEW ),
					'wishlist_adds'  => $tracker->total_count( EventTracker::TYPE_WISHLIST_ADD ),
					'compare_adds'   => $tracker->total_count( EventTracker::TYPE_COMPARE_ADD ),
				),
			)
		);
	}

	/**
	 * GET /analytics/products.
	 *
	 * @return \WP_REST_Response
	 */
	public function products(): \WP_REST_Response {
		$tracker = new EventTracker();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'most_viewed'     => $tracker->top_by_event( EventTracker::TYPE_PRODUCT_VIEW, 5 ),
					'most_wishlisted' => $tracker->top_by_event( EventTracker::TYPE_WISHLIST_ADD, 5 ),
					'most_compared'   => $tracker->top_by_event( EventTracker::TYPE_COMPARE_ADD, 5 ),
				),
			)
		);
	}
}
