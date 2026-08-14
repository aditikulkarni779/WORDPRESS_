<?php
/**
 * REST controller for the wishlist.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Filtering\ProductTransformer;
use SmartStore\Wishlist\WishlistRepository;

defined( 'ABSPATH' ) || exit;

/**
 * GET/POST /smartstore/v1/wishlist, DELETE /smartstore/v1/wishlist/{id}.
 *
 * Authenticated users only — guest wishlists are handled entirely
 * client-side (localStorage) and never reach the server, so there's
 * nothing for these routes to do for a logged-out request.
 *
 * Security: permission_callback checks is_user_logged_in(). No separate
 * nonce check is added here because WordPress's REST cookie
 * authentication (`rest_cookie_check_errors`, wired in by core) already
 * rejects any cookie-authenticated request with a missing or invalid
 * X-WP-Nonce header before permission_callback ever runs.
 */
class WishlistController {

	/**
	 * Wishlist storage.
	 *
	 * @var WishlistRepository
	 */
	private WishlistRepository $repository;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new WishlistRepository();
	}

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/wishlist',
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
			'/wishlist/(?P<id>\d+)',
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
	 * GET /wishlist — returns the current user's wishlist, hydrated with
	 * product data.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_items(): \WP_REST_Response {
		$ids = $this->repository->get( get_current_user_id() );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array( 'products' => $this->hydrate( $ids ) ),
			)
		);
	}

	/**
	 * POST /wishlist — adds a product.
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

		$ids = $this->repository->add( get_current_user_id(), $product_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array( 'products' => $this->hydrate( $ids ) ),
			)
		);
	}

	/**
	 * DELETE /wishlist/{id} — removes a product.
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
				'data'    => array( 'products' => $this->hydrate( $ids ) ),
			)
		);
	}

	/**
	 * Converts wishlist product IDs into full product response data.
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

		return array_map( array( ProductTransformer::class, 'to_array' ), $products );
	}
}
