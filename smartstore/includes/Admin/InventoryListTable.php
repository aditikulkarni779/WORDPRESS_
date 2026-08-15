<?php
/**
 * Inventory admin list table.
 *
 * @package SmartStore\Admin
 */

namespace SmartStore\Admin;

use SmartStore\Inventory\InventoryService;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Renders the low-stock / out-of-stock product table on the SmartStore
 * Inventory admin page, using WordPress's native WP_List_Table (same
 * pattern as the core Posts/Products list screens) rather than a custom
 * AJAX-driven grid — this is a read-only monitoring screen inside
 * wp-admin, where the native admin table UI (sortable-ready markup,
 * consistent styling, built-in pagination) is the right tool.
 *
 * A single table switches between the two views via a `view` query arg
 * (same technique WP core uses for post status tabs), instead of two
 * separate WP_List_Table instances competing over the same 'paged' query
 * var.
 */
class InventoryListTable extends \WP_List_Table {

	/**
	 * Active low-stock threshold for the current render.
	 *
	 * @var int
	 */
	private int $threshold;

	/**
	 * Constructor.
	 *
	 * @param int $threshold Low-stock threshold.
	 */
	public function __construct( int $threshold ) {
		parent::__construct(
			array(
				'singular' => 'smartstore_inventory_item',
				'plural'   => 'smartstore_inventory_items',
				'ajax'     => false,
			)
		);

		$this->threshold = $threshold;
	}

	/**
	 * Returns the current view ('low_stock' or 'out_of_stock').
	 *
	 * @return string
	 */
	public function current_view(): string {
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'low_stock'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch, no state change.

		return in_array( $view, array( 'low_stock', 'out_of_stock' ), true ) ? $view : 'low_stock';
	}

	/**
	 * Defines the table columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'name'          => __( 'Product', 'smartstore' ),
			'sku'           => __( 'SKU', 'smartstore' ),
			'stock_status'  => __( 'Status', 'smartstore' ),
			'stock_qty'     => __( 'Stock Qty', 'smartstore' ),
			'last_modified' => __( 'Last Updated', 'smartstore' ),
		);
	}

	/**
	 * Defines the view tabs (Low Stock / Out of Stock), each with a count.
	 *
	 * @return array<string, string>
	 */
	protected function get_views(): array {
		$counts     = ( new InventoryService() )->counts( $this->threshold );
		$base_url   = admin_url( 'admin.php?page=smartstore-inventory' );
		$current    = $this->current_view();
		$views      = array();
		$view_specs = array(
			'low_stock'    => __( 'Low Stock', 'smartstore' ),
			'out_of_stock' => __( 'Out of Stock', 'smartstore' ),
		);

		foreach ( $view_specs as $key => $label ) {
			$url           = add_query_arg( 'view', $key, $base_url );
			$class         = $key === $current ? 'current' : '';
			$views[ $key ] = sprintf(
				'<a href="%1$s" class="%2$s">%3$s <span class="count">(%4$d)</span></a>',
				esc_url( $url ),
				esc_attr( $class ),
				esc_html( $label ),
				(int) $counts[ $key ]
			);
		}

		return $views;
	}

	/**
	 * Fetches and prepares the current page of items.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$per_page     = InventoryService::PER_PAGE;
		$current_page = $this->get_pagenum();
		$service      = new InventoryService();

		$result = 'out_of_stock' === $this->current_view()
			? $service->out_of_stock_products( $current_page, $per_page )
			: $service->low_stock_products( $this->threshold, $current_page, $per_page );

		$this->items = $result['products'];

		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => $result['pages'],
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Renders a column for a given product.
	 *
	 * @param \WC_Product $item        Product.
	 * @param string      $column_name Column key.
	 * @return string
	 */
	public function column_default( $item, $column_name ): string {
		switch ( $column_name ) {
			case 'name':
				$edit_link = get_edit_post_link( $item->get_id() );
				return $edit_link
					? sprintf( '<a href="%s">%s</a>', esc_url( $edit_link ), esc_html( $item->get_name() ) )
					: esc_html( $item->get_name() );

			case 'sku':
				$sku = $item->get_sku();
				return $sku ? esc_html( $sku ) : '&#8212;';

			case 'stock_status':
				return $this->render_status_badge( $item->get_stock_status() );

			case 'stock_qty':
				$qty = $item->get_stock_quantity();
				return null === $qty ? '&#8212;' : esc_html( (string) $qty );

			case 'last_modified':
				return esc_html( get_the_modified_date( '', $item->get_id() ) );

			default:
				return '';
		}
	}

	/**
	 * Renders a colored stock-status badge.
	 *
	 * @param string $status WooCommerce stock status slug.
	 * @return string
	 */
	private function render_status_badge( string $status ): string {
		$labels = array(
			'instock'    => __( 'In stock', 'smartstore' ),
			'outofstock' => __( 'Out of stock', 'smartstore' ),
			'onbackorder' => __( 'On backorder', 'smartstore' ),
		);

		$label = $labels[ $status ] ?? $status;

		return sprintf(
			'<span class="smartstore-status-badge smartstore-status-badge--%s">%s</span>',
			esc_attr( $status ),
			esc_html( $label )
		);
	}

	/**
	 * Message shown when there are no items to display.
	 *
	 * @return void
	 */
	public function no_items(): void {
		esc_html_e( 'No products found in this view.', 'smartstore' );
	}
}
