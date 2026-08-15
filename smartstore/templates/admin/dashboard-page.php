<?php
/**
 * Admin: SmartStore Dashboard page — tab shell.
 *
 * @package SmartStore
 *
 * @var string               $tab
 * @var array<string, mixed> $data
 */

defined( 'ABSPATH' ) || exit;

$tabs = array(
	'overview'  => __( 'Overview', 'smartstore' ),
	'sales'     => __( 'Sales Analytics', 'smartstore' ),
	'inventory' => __( 'Inventory', 'smartstore' ),
	'products'  => __( 'Product Analytics', 'smartstore' ),
);
?>
<div class="wrap smartstore-dashboard">
	<h1><?php esc_html_e( 'SmartStore Dashboard', 'smartstore' ); ?></h1>

	<h2 class="nav-tab-wrapper">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<a
				href="<?php echo esc_url( add_query_arg( array( 'page' => 'smartstore-dashboard', 'tab' => $key ), admin_url( 'admin.php' ) ) ); ?>"
				class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"
			>
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<div class="smartstore-dashboard__panel">
		<?php include SMARTSTORE_PLUGIN_DIR . 'templates/admin/dashboard-tab-' . $tab . '.php'; ?>
	</div>
</div>
