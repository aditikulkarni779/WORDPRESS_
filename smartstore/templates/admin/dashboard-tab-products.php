<?php
/**
 * Admin: Dashboard — Product Analytics tab.
 *
 * @package SmartStore
 *
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;
?>
<h2><?php esc_html_e( 'Top-Selling Products', 'smartstore' ); ?></h2>
<?php if ( empty( $data['top_selling'] ) ) : ?>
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
			<?php foreach ( $data['top_selling'] as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row['name'] ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $row['quantity_sold'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<h2><?php esc_html_e( 'Most Viewed Products', 'smartstore' ); ?></h2>
<p class="description smartstore-not-tracked">
	<?php esc_html_e( 'Not available yet. Product view tracking is added by SmartStore\'s Analytics module in a later phase — no fabricated numbers are shown here.', 'smartstore' ); ?>
</p>

<h2><?php esc_html_e( 'Wishlist Frequency', 'smartstore' ); ?></h2>
<p class="description smartstore-not-tracked">
	<?php esc_html_e( 'Not available yet. Wishlist-add event tracking is added by SmartStore\'s Analytics module in a later phase — no fabricated numbers are shown here.', 'smartstore' ); ?>
</p>

<h2><?php esc_html_e( 'Comparison Frequency', 'smartstore' ); ?></h2>
<p class="description smartstore-not-tracked">
	<?php esc_html_e( 'Not available yet. Comparison-add event tracking is added by SmartStore\'s Analytics module in a later phase — no fabricated numbers are shown here.', 'smartstore' ); ?>
</p>
