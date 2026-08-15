<?php
/**
 * Admin: Dashboard — Product Analytics tab.
 *
 * @package SmartStore
 *
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'smartstore_render_product_count_table' ) ) {
	/**
	 * Renders a "product / count" table, or an honest empty-state message
	 * — never a fabricated number. Zero rows here means zero matching
	 * events have been recorded, not that tracking is missing.
	 *
	 * @param array<int, array{name: string, count?: int, quantity_sold?: int}> $rows          Rows to render.
	 * @param string                                                            $count_key     Which count field to display.
	 * @param string                                                            $count_label   Column header for the count.
	 * @param string                                                            $empty_message Message shown when there are no rows.
	 * @return void
	 */
	function smartstore_render_product_count_table( array $rows, string $count_key, string $count_label, string $empty_message ): void {
		if ( empty( $rows ) ) {
			echo '<p>' . esc_html( $empty_message ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Product', 'smartstore' ); ?></th>
					<th><?php echo esc_html( $count_label ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['name'] ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $row[ $count_key ] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
?>
<h2><?php esc_html_e( 'Top-Selling Products', 'smartstore' ); ?></h2>
<?php smartstore_render_product_count_table( $data['top_selling'], 'quantity_sold', __( 'Units Sold', 'smartstore' ), __( 'No completed orders yet.', 'smartstore' ) ); ?>

<h2><?php esc_html_e( 'Most Viewed Products', 'smartstore' ); ?></h2>
<?php smartstore_render_product_count_table( $data['most_viewed'], 'count', __( 'Views', 'smartstore' ), __( 'No product views recorded yet.', 'smartstore' ) ); ?>

<h2><?php esc_html_e( 'Wishlist Frequency', 'smartstore' ); ?></h2>
<?php smartstore_render_product_count_table( $data['most_wishlisted'], 'count', __( 'Times Wishlisted', 'smartstore' ), __( 'No wishlist activity recorded yet.', 'smartstore' ) ); ?>

<h2><?php esc_html_e( 'Comparison Frequency', 'smartstore' ); ?></h2>
<?php smartstore_render_product_count_table( $data['most_compared'], 'count', __( 'Times Compared', 'smartstore' ), __( 'No comparison activity recorded yet.', 'smartstore' ) ); ?>
