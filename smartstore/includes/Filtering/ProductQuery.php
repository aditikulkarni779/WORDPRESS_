<?php
/**
 * Builds and runs product filter queries.
 *
 * @package SmartStore\Filtering
 */

namespace SmartStore\Filtering;

use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Translates sanitized filter parameters into a WooCommerce product query.
 *
 * Uses wc_get_products() (WC's own query API) rather than raw WP_Query, so
 * catalog visibility, product status, and stock handling stay consistent
 * with the rest of WooCommerce. Pagination uses WC's built-in
 * `paginate => true` mode, which returns total/max_num_pages alongside the
 * results in a single query — no separate COUNT(*) round trip.
 */
class ProductQuery {

	/**
	 * Upper bound on requested page size, to keep REST response size and
	 * query cost bounded regardless of what a client requests.
	 */
	public const MAX_PER_PAGE = 50;

	/**
	 * Default page size when the client doesn't specify one.
	 */
	public const DEFAULT_PER_PAGE = 12;

	/**
	 * Runs a filtered, paginated product query.
	 *
	 * wc_get_products() silently discards a 'meta_query' key passed in its
	 * $args (WC_Data_Store_WP::get_wp_query_args() explicitly skips that
	 * key while building its own internal meta_query). Custom meta
	 * filtering (price range, rating, SmartStore fields) is therefore
	 * injected via the `woocommerce_get_wp_query_args` filter instead,
	 * merged with whatever meta_query WC itself already built (e.g. from
	 * `stock_status`), and the filter is removed immediately after so it
	 * never affects unrelated wc_get_products() calls elsewhere.
	 *
	 * @param array<string, mixed> $params Sanitized filter parameters.
	 * @return array{products: \WC_Product[], total: int, pages: int, page: int, per_page: int}
	 */
	public function query( array $params ): array {
		$args       = $this->build_args( $params );
		$meta_query = $this->build_meta_query( $params );

		$injector = null;

		if ( ! empty( $meta_query ) ) {
			$injector = function ( array $wp_query_args ) use ( $meta_query ): array {
				$existing = $wp_query_args['meta_query'] ?? array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

				$wp_query_args['meta_query'] = array_merge( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					$existing,
					array( array_merge( array( 'relation' => 'AND' ), $meta_query ) )
				);

				return $wp_query_args;
			};

			add_filter( 'woocommerce_get_wp_query_args', $injector );
		}

		$result = wc_get_products( $args );

		if ( null !== $injector ) {
			remove_filter( 'woocommerce_get_wp_query_args', $injector );
		}

		return array(
			'products' => $result->products,
			'total'    => $result->total,
			'pages'    => $result->max_num_pages,
			'page'     => $args['page'],
			'per_page' => $args['limit'],
		);
	}

	/**
	 * Builds wc_get_products() arguments from filter parameters.
	 *
	 * @param array<string, mixed> $params Sanitized filter parameters.
	 * @return array<string, mixed>
	 */
	private function build_args( array $params ): array {
		$page     = max( 1, absint( $params['page'] ?? 1 ) );
		$per_page = min( self::MAX_PER_PAGE, max( 1, absint( $params['per_page'] ?? self::DEFAULT_PER_PAGE ) ) );

		$args = array(
			'status'   => 'publish',
			'limit'    => $per_page,
			'page'     => $page,
			'paginate' => true,
			'orderby'  => 'date',
			'order'    => 'DESC',
		);

		if ( ! empty( $params['category'] ) ) {
			$args['category'] = array( sanitize_title( $params['category'] ) );
		}

		if ( ! empty( $params['tag'] ) ) {
			$args['tag'] = array( sanitize_title( $params['tag'] ) );
		}

		if ( ! empty( $params['stock_status'] ) ) {
			$args['stock_status'] = sanitize_key( $params['stock_status'] );
		}

		if ( ! empty( $params['attribute'] ) && ! empty( $params['attribute_term'] ) ) {
			$args['attribute']      = sanitize_title( $params['attribute'] );
			$args['attribute_term'] = array( sanitize_title( $params['attribute_term'] ) );
		}

		if ( ! empty( $params['include'] ) ) {
			$args['include'] = array_map( 'absint', (array) $params['include'] );
		}

		return $args;
	}

	/**
	 * Builds the meta_query clauses for price, rating, and SmartStore fields.
	 *
	 * @param array<string, mixed> $params Sanitized filter parameters.
	 * @return array<int, array<string, mixed>>
	 */
	private function build_meta_query( array $params ): array {
		$clauses = array();

		if ( isset( $params['min_price'] ) || isset( $params['max_price'] ) ) {
			$clauses[] = $this->price_clause( $params );
		}

		if ( isset( $params['min_rating'] ) && '' !== $params['min_rating'] ) {
			$clauses[] = array(
				'key'     => '_wc_average_rating',
				'value'   => (float) $params['min_rating'],
				'type'    => 'DECIMAL(3,2)',
				'compare' => '>=',
			);
		}

		if ( ! empty( $params['brand'] ) ) {
			$clauses[] = array(
				'key'   => FieldRegistry::meta_key( 'brand' ),
				'value' => sanitize_text_field( $params['brand'] ),
			);
		}

		if ( ! empty( $params['condition'] ) ) {
			$clauses[] = array(
				'key'   => FieldRegistry::meta_key( 'condition' ),
				'value' => sanitize_text_field( $params['condition'] ),
			);
		}

		return $clauses;
	}

	/**
	 * Builds the price-range meta_query clause.
	 *
	 * @param array<string, mixed> $params Sanitized filter parameters.
	 * @return array<string, mixed>
	 */
	private function price_clause( array $params ): array {
		$clause = array(
			'key'  => '_price',
			'type' => 'DECIMAL(10,2)',
		);

		$has_min = isset( $params['min_price'] ) && '' !== $params['min_price'];
		$has_max = isset( $params['max_price'] ) && '' !== $params['max_price'];

		if ( $has_min && $has_max ) {
			$clause['value']   = array( (float) $params['min_price'], (float) $params['max_price'] );
			$clause['compare'] = 'BETWEEN';
		} elseif ( $has_min ) {
			$clause['value']   = (float) $params['min_price'];
			$clause['compare'] = '>=';
		} else {
			$clause['value']   = (float) $params['max_price'];
			$clause['compare'] = '<=';
		}

		return $clause;
	}
}
