<?php
/**
 * Frontend display of SmartStore product metadata.
 *
 * @package SmartStore\ProductMeta
 */

namespace SmartStore\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Renders SmartStore field values on the single product page.
 */
class DisplayHandler {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'render' ), 25 );
	}

	/**
	 * Renders the SmartStore product details block, if any fields are set.
	 *
	 * @return void
	 */
	public function render(): void {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$values = $this->collect_values( $product->get_id() );

		if ( empty( $values ) ) {
			return;
		}

		include SMARTSTORE_PLUGIN_DIR . 'templates/product-meta.php';
	}

	/**
	 * Collects populated, customer-facing field values for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, array{label: string, value: string}>
	 */
	private function collect_values( int $product_id ): array {
		$values = array();

		foreach ( FieldRegistry::fields() as $key => $field ) {
			if ( ! empty( $field['internal'] ) ) {
				continue; // Internal-only fields (e.g. SKU group) are never shown to customers.
			}

			$raw = get_post_meta( $product_id, FieldRegistry::meta_key( $key ), true );

			if ( '' === $raw || null === $raw ) {
				continue;
			}

			$display_value = ( 'select' === $field['type'] && isset( $field['options'][ $raw ] ) )
				? $field['options'][ $raw ]
				: $raw;

			$values[ $key ] = array(
				'label' => $field['label'],
				'value' => (string) $display_value,
			);
		}

		return $values;
	}
}
