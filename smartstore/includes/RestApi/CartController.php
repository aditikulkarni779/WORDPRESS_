<?php
/**
 * REST controller for the shopping cart.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Cart\CartService;

defined( 'ABSPATH' ) || exit;

/**
 * GET /smartstore/v1/cart, POST /cart/add, POST /cart/update,
 * DELETE /cart/{key}.
 *
 * Cart access is public (guests have carts too — WooCommerce sessions
 * don't require a WordPress account), so permission_callback doesn't
 * check is_user_logged_in() here. Write routes instead manually verify
 * the `wp_rest` nonce: WordPress core's automatic cookie-auth nonce
 * check (`rest_cookie_check_errors`) only runs for logged-in requests,
 * which would leave guest cart mutation endpoints with no CSRF
 * protection at all if left to that default.
 */
class CartController {

	use NonceGuardTrait;

	/**
	 * Cart service.
	 *
	 * @var CartService
	 */
	private CartService $service;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->service = new CartService();
	}

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/cart',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_cart' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/cart/add',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add' ),
				'permission_callback' => array( $this, 'check_nonce' ),
				'args'                => array(
					'product_id'   => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'quantity'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'variation_id' => array(
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'variation'    => array(
						'default'           => array(),
						'sanitize_callback' => array( $this, 'sanitize_variation' ),
					),
				),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/cart/update',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update' ),
				'permission_callback' => array( $this, 'check_nonce' ),
				'args'                => array(
					'cart_item_key' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'quantity'      => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/cart/(?P<key>[a-f0-9]{32})',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'remove' ),
				'permission_callback' => array( $this, 'check_nonce' ),
				'args'                => array(
					'key' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Sanitizes the variation attributes map to a flat string => string
	 * array. WooCommerce's own add_to_cart() validates the *values*
	 * against the product's real variation attributes (rejecting bogus
	 * combinations via its own notice system, already handled by
	 * CartService), but without this the raw client-supplied structure —
	 * potentially nested arrays or non-string values — would reach that
	 * code unchanged, which is unnecessary surface for a REST param.
	 *
	 * @param mixed $value Raw 'variation' param value.
	 * @return array<string, string>
	 */
	public function sanitize_variation( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$sanitized = array();

		foreach ( $value as $key => $attribute_value ) {
			if ( ! is_string( $key ) || is_array( $attribute_value ) ) {
				continue;
			}

			$sanitized[ sanitize_key( $key ) ] = sanitize_text_field( (string) $attribute_value );
		}

		return $sanitized;
	}

	/**
	 * GET /cart.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_cart() {
		return $this->respond( $this->service->summary() );
	}

	/**
	 * POST /cart/add.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function add( \WP_REST_Request $request ) {
		return $this->respond(
			$this->service->add(
				(int) $request->get_param( 'product_id' ),
				(int) $request->get_param( 'quantity' ),
				(int) $request->get_param( 'variation_id' ),
				(array) $request->get_param( 'variation' )
			)
		);
	}

	/**
	 * POST /cart/update.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( \WP_REST_Request $request ) {
		return $this->respond(
			$this->service->update(
				(string) $request->get_param( 'cart_item_key' ),
				(int) $request->get_param( 'quantity' )
			)
		);
	}

	/**
	 * DELETE /cart/{key}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function remove( \WP_REST_Request $request ) {
		return $this->respond( $this->service->remove( (string) $request->get_param( 'key' ) ) );
	}

	/**
	 * Wraps a service result in the standard success envelope, or passes
	 * a WP_Error straight through.
	 *
	 * @param array<string, mixed>|\WP_Error $result Service result.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function respond( $result ) {
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $result,
			)
		);
	}
}
