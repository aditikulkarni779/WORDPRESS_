<?php
/**
 * REST API route registration.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the smartstore/v1 REST namespace and its controllers.
 *
 * Controllers are added here as later phases implement them (wishlist,
 * compare, inventory, analytics, cart).
 */
class RestApiBootstrap {

	/**
	 * REST namespace shared by all SmartStore endpoints.
	 */
	public const NAMESPACE_NAME = 'smartstore/v1';

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Instantiates each REST controller and registers its routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		( new ProductsController() )->register_routes();
		( new WishlistController() )->register_routes();
		( new CompareController() )->register_routes();
		( new CartController() )->register_routes();
		( new AnalyticsController() )->register_routes();
		( new InventoryController() )->register_routes();
	}
}
