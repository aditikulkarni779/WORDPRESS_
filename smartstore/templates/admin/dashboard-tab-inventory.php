<?php
/**
 * Admin: Dashboard — Inventory tab.
 *
 * @package SmartStore
 *
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smartstore-stat-grid">
	<div class="smartstore-stat-card smartstore-stat-card--warning">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Low Stock', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['counts']['low_stock'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card smartstore-stat-card--danger">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Out of Stock', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['counts']['out_of_stock'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Low-Stock Threshold', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['threshold'] ) ); ?></span>
	</div>
</div>

<h2><?php esc_html_e( 'Low-Stock Products', 'smartstore' ); ?></h2>
<?php if ( empty( $data['low_stock'] ) ) : ?>
	<p><?php esc_html_e( 'No products are currently low on stock.', 'smartstore' ); ?></p>
<?php else : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Product', 'smartstore' ); ?></th>
				<th><?php esc_html_e( 'Stock Qty', 'smartstore' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['low_stock'] as $product ) : ?>
				<tr>
					<td><?php echo esc_html( $product->get_name() ); ?></td>
					<td><?php echo esc_html( (string) $product->get_stock_quantity() ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>

<p>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=smartstore-inventory' ) ); ?>">
		<?php esc_html_e( 'View full inventory', 'smartstore' ); ?> &rarr;
	</a>
</p>
