<?php
/**
 * Sales figures derived from WooCommerce order data.
 *
 * @package SmartStore\Analytics
 */

namespace SmartStore\Analytics;

defined( 'ABSPATH' ) || exit;

/**
 * Source-of-truth decision (Module 12): sales figures are computed live
 * from wc_get_orders() using WooCommerce's own definition of "paid"
 * order statuses (wc_get_is_paid_statuses()), summed in PHP — not read
 * from WooCommerce Admin's Analytics report tables
 * (wp_wc_order_stats). That feature can be disabled, or its population
 * can lag behind real orders via scheduled action, either of which would
 * make these numbers silently wrong or empty on a fresh install. Querying
 * orders directly is always correct regardless of whether Analytics is
 * enabled.
 *
 * Trade-off: less efficient than a pre-aggregated stats table at very
 * large order volumes (every call re-scans matching orders). Acceptable
 * at this project's scale; documented as a known scaling limitation in
 * docs/PERFORMANCE.md.
 */
class SalesAnalytics {

	/**
	 * Returns order count, revenue, and average order value for a period.
	 *
	 * @param string $period One of 'today', 'week', 'month', 'all'.
	 * @return array{order_count: int, revenue: float, average_order_value: float}
	 */
	public function summary_for_period( string $period ): array {
		list( $after, $before ) = $this->range_for_period( $period );
		$orders = $this->orders_in_range( $after, $before );

		$revenue = 0.0;

		foreach ( $orders as $order ) {
			$revenue += (float) $order->get_total();
		}

		$count = count( $orders );

		return array(
			'order_count'         => $count,
			'revenue'             => $revenue,
			'average_order_value' => $count > 0 ? $revenue / $count : 0.0,
		);
	}

	/**
	 * Returns the top-selling products by quantity, derived from order
	 * line items — no separate view/sales tracking table needed, this is
	 * fully computable from data WooCommerce already stores.
	 *
	 * @param int         $limit  Maximum number of products to return.
	 * @param string|null $period Optional period filter (see summary_for_period()).
	 * @return array<int, array{product_id: int, name: string, quantity_sold: int}>
	 */
	public function top_selling_products( int $limit = 5, ?string $period = null ): array {
		list( $after, $before ) = $period ? $this->range_for_period( $period ) : array( null, null );
		$orders = $this->orders_in_range( $after, $before );

		$totals = array();

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$product_id = $item->get_product_id();

				if ( ! $product_id ) {
					continue;
				}

				$totals[ $product_id ] = ( $totals[ $product_id ] ?? 0 ) + $item->get_quantity();
			}
		}

		arsort( $totals );
		$top = array_slice( $totals, 0, $limit, true );

		$rows = array();

		foreach ( $top as $product_id => $qty ) {
			$product = wc_get_product( $product_id );

			if ( ! $product ) {
				continue;
			}

			$rows[] = array(
				'product_id'    => $product_id,
				'name'          => $product->get_name(),
				'quantity_sold' => (int) $qty,
			);
		}

		return $rows;
	}

	/**
	 * Resolves the date range for a named period, in the site's timezone.
	 *
	 * @param string $period One of 'today', 'week', 'month', 'all'.
	 * @return array{0: string|null, 1: string|null}
	 */
	private function range_for_period( string $period ): array {
		$now = new \DateTimeImmutable( 'now', wp_timezone() );

		switch ( $period ) {
			case 'today':
				return array( $now->setTime( 0, 0, 0 )->format( 'Y-m-d H:i:s' ), null );

			case 'week':
				return array( $now->modify( '-6 days' )->setTime( 0, 0, 0 )->format( 'Y-m-d H:i:s' ), null );

			case 'month':
				return array( $now->modify( 'first day of this month' )->setTime( 0, 0, 0 )->format( 'Y-m-d H:i:s' ), null );

			default:
				return array( null, null );
		}
	}

	/**
	 * Fetches paid orders within a date range.
	 *
	 * @param string|null $after  Inclusive lower bound (Y-m-d H:i:s), or null for no lower bound.
	 * @param string|null $before Inclusive upper bound (Y-m-d H:i:s), or null for no upper bound.
	 * @return \WC_Order[]
	 */
	private function orders_in_range( ?string $after, ?string $before ): array {
		$args = array(
			'status' => wc_get_is_paid_statuses(),
			'limit'  => -1,
			'return' => 'objects',
		);

		if ( $after || $before ) {
			$args['date_created'] = ( $after ?? '' ) . '...' . ( $before ?? '' );
		}

		$orders = wc_get_orders( $args );

		return is_array( $orders ) ? $orders : array();
	}
}
