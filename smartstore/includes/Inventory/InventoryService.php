<?php
/**
 * Inventory data access.
 *
 * @package SmartStore\Inventory
 */

namespace SmartStore\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only queries against WooCommerce's own stock data. No duplicate
 * inventory state is stored — every figure here is computed live from
 * `_stock`/`_stock_status` postmeta via wc_get_products().
 *
 * Range comparisons (stock <= threshold) can't be expressed through
 * wc_get_products()'s normal args (it silently discards a raw
 * 'meta_query' key — see Filtering\ProductQuery for the same issue found
 * in Phase 5), so this class reuses the same fix: inject the meta_query
 * via the `woocommerce_get_wp_query_args` filter for the duration of the
 * query, then remove it immediately after.
 */
class InventoryService {

	/**
	 * Default page size for inventory listings.
	 */
	public const PER_PAGE = 20;

	/**
	 * Returns products that are in stock but at or below the given
	 * threshold (and above zero — a stock-managed product at exactly 0
	 * should already be `outofstock` via WooCommerce's own sync, so this
	 * excludes it from "low stock" rather than double-counting it).
	 *
	 * @param int $threshold Low-stock threshold.
	 * @param int $page      Page number, 1-indexed.
	 * @param int $per_page  Page size.
	 * @return array{products: \WC_Product[], total: int, pages: int}
	 */
	public function low_stock_products( int $threshold, int $page = 1, int $per_page = self::PER_PAGE ): array {
		return $this->query_with_meta(
			array(
				'stock_status' => 'instock',
				'manage_stock' => true,
			),
			array(
				array(
					'key'     => '_stock',
					'value'   => 0,
					'type'    => 'NUMERIC',
					'compare' => '>',
				),
				array(
					'key'     => '_stock',
					'value'   => $threshold,
					'type'    => 'NUMERIC',
					'compare' => '<=',
				),
			),
			$page,
			$per_page
		);
	}

	/**
	 * Returns out-of-stock products.
	 *
	 * @param int $page     Page number, 1-indexed.
	 * @param int $per_page Page size.
	 * @return array{products: \WC_Product[], total: int, pages: int}
	 */
	public function out_of_stock_products( int $page = 1, int $per_page = self::PER_PAGE ): array {
		return $this->query( array( 'stock_status' => 'outofstock' ), $page, $per_page );
	}

	/**
	 * Returns low-stock and out-of-stock counts for the given threshold.
	 *
	 * @param int $threshold Low-stock threshold.
	 * @return array{low_stock: int, out_of_stock: int}
	 */
	public function counts( int $threshold ): array {
		return array(
			'low_stock'    => $this->low_stock_products( $threshold, 1, 1 )['total'],
			'out_of_stock' => $this->out_of_stock_products( 1, 1 )['total'],
		);
	}

	/**
	 * Runs a plain wc_get_products() query.
	 *
	 * @param array<string, mixed> $args     Additional wc_get_products() args.
	 * @param int                  $page     Page number, 1-indexed.
	 * @param int                  $per_page Page size.
	 * @return array{products: \WC_Product[], total: int, pages: int}
	 */
	private function query( array $args, int $page, int $per_page ): array {
		$result = wc_get_products(
			array_merge(
				$args,
				array(
					'status'   => 'publish',
					'page'     => max( 1, $page ),
					'limit'    => $per_page,
					'paginate' => true,
					'orderby'  => 'date',
					'order'    => 'DESC',
				)
			)
		);

		return array(
			'products' => $result->products,
			'total'    => $result->total,
			'pages'    => $result->max_num_pages,
		);
	}

	/**
	 * Runs a wc_get_products() query with extra meta_query clauses
	 * injected via the woocommerce_get_wp_query_args filter.
	 *
	 * @param array<string, mixed>            $args         Additional wc_get_products() args.
	 * @param array<int, array<string, mixed>> $meta_clauses Meta query clauses (ANDed).
	 * @param int                              $page         Page number, 1-indexed.
	 * @param int                              $per_page     Page size.
	 * @return array{products: \WC_Product[], total: int, pages: int}
	 */
	private function query_with_meta( array $args, array $meta_clauses, int $page, int $per_page ): array {
		$injector = static function ( array $wp_query_args ) use ( $meta_clauses ): array {
			$existing = $wp_query_args['meta_query'] ?? array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

			$wp_query_args['meta_query'] = array_merge( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				$existing,
				array( array_merge( array( 'relation' => 'AND' ), $meta_clauses ) )
			);

			return $wp_query_args;
		};

		add_filter( 'woocommerce_get_wp_query_args', $injector );
		$result = $this->query( $args, $page, $per_page );
		remove_filter( 'woocommerce_get_wp_query_args', $injector );

		return $result;
	}
}
