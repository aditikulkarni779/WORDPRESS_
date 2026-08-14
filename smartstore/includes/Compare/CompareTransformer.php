<?php
/**
 * Transforms products for comparison responses.
 *
 * @package SmartStore\Compare
 */

namespace SmartStore\Compare;

use SmartStore\Filtering\ProductTransformer;
use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Extends the shared ProductTransformer with the extra fields a
 * side-by-side comparison table needs (warranty, min order qty) that the
 * lean filter-grid shape deliberately omits.
 */
class CompareTransformer {

	/**
	 * Converts a product to its comparison response array.
	 *
	 * @param \WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	public static function to_array( \WC_Product $product ): array {
		$data = ProductTransformer::to_array( $product );

		$data['warranty_period'] = get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'warranty_period' ), true );
		$data['min_order_qty']   = get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'min_order_qty' ), true );

		return $data;
	}
}
