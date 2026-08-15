<?php
/**
 * Admin: Dashboard — Sales Analytics tab.
 *
 * @package SmartStore
 *
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;

$periods = array(
	'today' => __( 'Today', 'smartstore' ),
	'week'  => __( 'This Week', 'smartstore' ),
	'month' => __( 'This Month', 'smartstore' ),
);
?>
<div class="smartstore-stat-grid">
	<?php foreach ( $periods as $key => $label ) : ?>
		<div class="smartstore-stat-card">
			<span class="smartstore-stat-card__label"><?php echo esc_html( $label ); ?></span>
			<span class="smartstore-stat-card__value"><?php echo wp_kses_post( wc_price( $data[ $key ]['revenue'] ) ); ?></span>
			<span class="smartstore-stat-card__sub">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: order count, 2: average order value */
						__( '%1$d orders, avg %2$s', 'smartstore' ),
						$data[ $key ]['order_count'],
						wp_strip_all_tags( wc_price( $data[ $key ]['average_order_value'] ) )
					)
				);
				?>
			</span>
		</div>
	<?php endforeach; ?>
</div>

<h2><?php esc_html_e( 'Top-Selling Products', 'smartstore' ); ?></h2>
<?php if ( empty( $data['top'] ) ) : ?>
	<p><?php esc_html_e( 'No completed orders yet.', 'smartstore' ); ?></p>
<?php else : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Product', 'smartstore' ); ?></th>
				<th><?php esc_html_e( 'Units Sold', 'smartstore' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['top'] as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row['name'] ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $row['quantity_sold'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
