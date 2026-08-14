<?php
/**
 * REST controller for the product comparison list.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Compare\CompareRepository;
use SmartStore\Compare\CompareTransformer;

defined( 'ABSPATH' ) || exit;

/**
 * GET/POST /smartstore/v1/compare, DELETE /smartstore/v1/compare/{id}.
 *
 * Authenticated users only — guest comparison lists are handled entirely
 * client-side (localStorage), matching the wishlist's guest/auth split
 * (see WishlistController for the shared nonce-handling rationale).
 */
class CompareController {

	/**
	 * Comparison list storage.
	 *
	 * @var CompareRepository
	 */
	private CompareRepository $repository;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new CompareRepository();
	}

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/compare',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'check_logged_in' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_item' ),
					'permission_callback' => array( $this, 'check_logged_in' ),
					'args'                => array(
						'product_id' => array(
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/compare/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'remove_item' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Permission callback: requires an authenticated user.
	 *
	 * @return bool
	 */
	public function check_logged_in(): bool {
		return is_user_logged_in();
	}

	/**
	 * GET /compare — returns the current user's comparison list.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_items(): \WP_REST_Response {
		$ids = $this->repository->get( get_current_user_id() );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'products'  => $this->hydrate( $ids ),
					'max_items' => $this->max_items(),
				),
			)
		);
	}

	/**
	 * POST /compare — adds a product, enforcing the configured max-items
	 * cap.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function add_item( \WP_REST_Request $request ) {
		$product_id = (int) $request->get_param( 'product_id' );
		$product    = wc_get_product( $product_id );

		if ( ! $product || 'publish' !== get_post_status( $product_id ) ) {
			return new \WP_Error(
				'smartstore_invalid_product',
				__( 'The requested product does not exist.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		$user_id = get_current_user_id();
		$ids     = $this->repository->get( $user_id );
		$max     = $this->max_items();

		if ( ! in_array( $product_id, $ids, true ) && count( $ids ) >= $max ) {
			return new \WP_Error(
				'smartstore_compare_limit_reached',
				sprintf(
					/* translators: %d: maximum number of products that can be compared at once */
					__( 'You can compare up to %d products at a time.', 'smartstore' ),
					$max
				),
				array( 'status' => 400 )
			);
		}

		$ids = $this->repository->add( $user_id, $product_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'products'  => $this->hydrate( $ids ),
					'max_items' => $max,
				),
			)
		);
	}

	/**
	 * DELETE /compare/{id} — removes a product.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function remove_item( \WP_REST_Request $request ): \WP_REST_Response {
		$product_id = (int) $request->get_param( 'id' );
		$ids        = $this->repository->remove( get_current_user_id(), $product_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'products'  => $this->hydrate( $ids ),
					'max_items' => $this->max_items(),
				),
			)
		);
	}

	/**
	 * Reads the configured max comparable items.
	 *
	 * @return int
	 */
	private function max_items(): int {
		$settings = get_option( 'smartstore_settings', array() );

		return isset( $settings['compare_max_items'] ) ? (int) $settings['compare_max_items'] : 4;
	}

	/**
	 * Converts comparison product IDs into full comparison response data.
	 *
	 * @param int[] $ids Product IDs.
	 * @return array<int, array<string, mixed>>
	 */
	private function hydrate( array $ids ): array {
		if ( empty( $ids ) ) {
			return array();
		}

		$products = wc_get_products(
			array(
				'include' => $ids,
				'status'  => 'publish',
				'limit'   => count( $ids ),
			)
		);

		return array_map( array( CompareTransformer::class, 'to_array' ), $products );
	}
}
