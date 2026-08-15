<?php
/**
 * REST controller for product listing/filtering.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

use SmartStore\Filtering\ProductQuery;
use SmartStore\Filtering\ProductTransformer;
use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * GET /smartstore/v1/products, GET /products/{id}, GET /products/{id}/related
 * — public, read-only catalog data. No authentication required, matching
 * how WooCommerce's own storefront exposes product listings/pages.
 */
class ProductsController {

	/**
	 * Registers routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/products',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => '__return_true',
				'args'                => $this->collection_params(),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/products/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_item' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			RestApiBootstrap::NAMESPACE_NAME,
			'/products/(?P<id>\d+)/related',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_related' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'    => array(
						'sanitize_callback' => 'absint',
					),
					'limit' => array(
						'default'           => 4,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Handles GET /products/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( \WP_REST_Request $request ) {
		$product = $this->find_published_product( (int) $request->get_param( 'id' ) );

		if ( is_wp_error( $product ) ) {
			return $product;
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => ProductTransformer::to_detailed_array( $product ),
			)
		);
	}

	/**
	 * Handles GET /products/{id}/related — uses WooCommerce's own related
	 * products algorithm (category/tag overlap, excludes out-of-stock
	 * when hidden from catalog), not a custom similarity implementation.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_related( \WP_REST_Request $request ) {
		$product = $this->find_published_product( (int) $request->get_param( 'id' ) );

		if ( is_wp_error( $product ) ) {
			return $product;
		}

		$limit       = min( 20, max( 1, (int) $request->get_param( 'limit' ) ) );
		$related_ids = wc_get_related_products( $product->get_id(), $limit );

		$products = array_filter( array_map( 'wc_get_product', $related_ids ) );
		$data     = array_map( array( ProductTransformer::class, 'to_array' ), $products );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array( 'products' => array_values( $data ) ),
			)
		);
	}

	/**
	 * Resolves a product ID to a published WC_Product, or a 404 error.
	 *
	 * @param int $product_id Product ID.
	 * @return \WC_Product|\WP_Error
	 */
	private function find_published_product( int $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product || 'publish' !== $product->get_status() ) {
			return new \WP_Error(
				'smartstore_invalid_product',
				__( 'The requested product does not exist.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		return $product;
	}

	/**
	 * Handles GET /products.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_params();
		$result = ( new ProductQuery() )->query( $params );

		$products = array_map( array( ProductTransformer::class, 'to_array' ), $result['products'] );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'products'   => $products,
					'pagination' => array(
						'page'     => $result['page'],
						'per_page' => $result['per_page'],
						'total'    => $result['total'],
						'pages'    => $result['pages'],
					),
				),
			)
		);
	}

	/**
	 * Defines and validates/sanitizes the collection query parameters.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function collection_params(): array {
		$condition_options = array_keys( FieldRegistry::fields()['condition']['options'] );

		return array(
			'page'           => array(
				'default'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page'       => array(
				'default'           => ProductQuery::DEFAULT_PER_PAGE,
				'sanitize_callback' => 'absint',
			),
			'category'       => array(
				'sanitize_callback' => 'sanitize_title',
			),
			'tag'            => array(
				'sanitize_callback' => 'sanitize_title',
			),
			'min_price'      => array(
				'sanitize_callback' => static function ( $value ) {
					return floatval( $value );
				},
				'validate_callback' => static function ( $value ) {
					return is_numeric( $value ) && $value >= 0;
				},
			),
			'max_price'      => array(
				'sanitize_callback' => static function ( $value ) {
					return floatval( $value );
				},
				'validate_callback' => static function ( $value ) {
					return is_numeric( $value ) && $value >= 0;
				},
			),
			'stock_status'   => array(
				'validate_callback' => static function ( $value ) {
					return in_array( $value, array( 'instock', 'outofstock', 'onbackorder' ), true );
				},
			),
			'min_rating'     => array(
				'validate_callback' => static function ( $value ) {
					return is_numeric( $value ) && $value >= 0 && $value <= 5;
				},
			),
			'attribute'      => array(
				'sanitize_callback' => 'sanitize_title',
			),
			'attribute_term' => array(
				'sanitize_callback' => 'sanitize_title',
			),
			'brand'          => array(
				'sanitize_callback' => 'sanitize_text_field',
			),
			'condition'      => array(
				'validate_callback' => static function ( $value ) use ( $condition_options ) {
					return in_array( $value, $condition_options, true );
				},
			),
			'include'        => array(
				'sanitize_callback' => static function ( $value ) {
					return wp_parse_id_list( $value );
				},
			),
		);
	}
}
