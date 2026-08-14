<?php
/**
 * Saves SmartStore product metadata.
 *
 * @package SmartStore\ProductMeta
 */

namespace SmartStore\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Validates, sanitizes, and persists SmartStore field values submitted from
 * the product edit screen.
 *
 * Security: `woocommerce_process_product_meta` only fires after
 * WC_Meta_Box_Product_Data::save() has already verified the
 * `woocommerce_meta_nonce` nonce, but the nonce is re-checked here as
 * defense-in-depth rather than relying solely on caller behavior, plus an
 * explicit capability check before writing any data.
 */
class SaveHandler {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_process_product_meta', array( $this, 'save' ) );
	}

	/**
	 * Saves all SmartStore fields for a product.
	 *
	 * @param int $product_id Product post ID.
	 * @return void
	 */
	public function save( int $product_id ): void {
		if (
			! isset( $_POST['woocommerce_meta_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' )
		) {
			return;
		}

		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}

		foreach ( FieldRegistry::fields() as $key => $field ) {
			$meta_key = FieldRegistry::meta_key( $key );

			if ( ! isset( $_POST[ $meta_key ] ) ) {
				continue;
			}

			$raw       = wp_unslash( $_POST[ $meta_key ] );
			$sanitized = $this->sanitize_field( $raw, $field );

			update_post_meta( $product_id, $meta_key, $sanitized );
		}
	}

	/**
	 * Sanitizes a raw field value according to its declared type.
	 *
	 * @param mixed                $raw   Raw POST value.
	 * @param array<string, mixed> $field Field definition.
	 * @return string|int
	 */
	private function sanitize_field( $raw, array $field ) {
		if ( 'select' === $field['type'] ) {
			return array_key_exists( $raw, $field['options'] ) ? $raw : '';
		}

		if ( 'number' === $field['type'] ) {
			$min = (int) ( $field['min'] ?? 0 );
			return max( absint( $raw ), $min );
		}

		return sanitize_text_field( $raw );
	}
}
