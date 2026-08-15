<?php
/**
 * Admin: Dashboard — Overview tab.
 *
 * @package SmartStore
 *
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smartstore-stat-grid">
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Total Products', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['total_products'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Published Products', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['published_products'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card smartstore-stat-card--warning">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Low Stock', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['inventory_counts']['low_stock'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card smartstore-stat-card--danger">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Out of Stock', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['inventory_counts']['out_of_stock'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Orders (all time)', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo esc_html( number_format_i18n( $data['orders'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Revenue (all time)', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo wp_kses_post( wc_price( $data['revenue'] ) ); ?></span>
	</div>
	<div class="smartstore-stat-card">
		<span class="smartstore-stat-card__label"><?php esc_html_e( 'Average Order Value', 'smartstore' ); ?></span>
		<span class="smartstore-stat-card__value"><?php echo wp_kses_post( wc_price( $data['average_order_value'] ) ); ?></span>
	</div>
</div>
<p>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=smartstore-inventory' ) ); ?>">
		<?php esc_html_e( 'View full inventory', 'smartstore' ); ?> &rarr;
	</a>
</p>
