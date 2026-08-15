<?php
/**
 * Admin: SmartStore Inventory page.
 *
 * @package SmartStore
 *
 * @var string|null                            $notice
 * @var int                                    $threshold
 * @var \SmartStore\Admin\InventoryListTable    $table
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap smartstore-inventory-page">
	<h1><?php esc_html_e( 'SmartStore Inventory', 'smartstore' ); ?></h1>

	<?php if ( ! empty( $notice ) ) : ?>
		<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>

	<form method="post" class="smartstore-threshold-form">
		<?php \SmartStore\Admin\InventoryPage::nonce_field(); ?>
		<label for="smartstore_low_stock_threshold">
			<?php esc_html_e( 'Low-stock threshold', 'smartstore' ); ?>
		</label>
		<input
			type="number"
			id="smartstore_low_stock_threshold"
			name="smartstore_low_stock_threshold"
			min="0"
			step="1"
			value="<?php echo esc_attr( (string) $threshold ); ?>"
			class="small-text"
		>
		<?php submit_button( __( 'Save threshold', 'smartstore' ), 'secondary', 'submit', false ); ?>
		<p class="description">
			<?php esc_html_e( 'Products with stock at or below this number (and above zero) appear under "Low Stock" below.', 'smartstore' ); ?>
		</p>
	</form>

	<form method="get">
		<input type="hidden" name="page" value="smartstore-inventory">
		<?php
		$table->views();
		$table->display();
		?>
	</form>
</div>
