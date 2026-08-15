<?php
/**
 * Transforms WC_Product objects into lean REST response arrays.
 *
 * @package SmartStore\Filtering
 */

namespace SmartStore\Filtering;

use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Maps a WC_Product to the fields the storefront filter UI actually needs.
 *
 * Deliberately excludes internal-only fields (internal_sku_group) and any
 * WooCommerce internals not needed by the frontend, to keep REST response
 * size proportional to what's displayed.
 */
class ProductTransformer {

	/**
	 * Converts a product to its REST response array.
	 *
	 * @param \WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	public static function to_array( \WC_Product $product ): array {
		return array(
			'id'             => $product->get_id(),
			'name'           => $product->get_name(),
			'permalink'      => get_permalink( $product->get_id() ),
			'image'          => self::image_url( $product ),
			'price_html'     => $product->get_price_html(),
			'regular_price'  => $product->get_regular_price(),
			'sale_price'     => $product->get_sale_price(),
			'in_stock'       => $product->is_in_stock(),
			'stock_status'   => $product->get_stock_status(),
			'average_rating' => (float) $product->get_average_rating(),
			'review_count'   => (int) $product->get_review_count(),
			'brand'          => get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'brand' ), true ),
			'condition'      => get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'condition' ), true ),
			'featured_spec'  => get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'featured_spec' ), true ),
		);
	}

	/**
	 * Converts a product to a richer response array for the single-product
	 * detail endpoint (GET /products/{id}) — adds fields the lean listing
	 * shape deliberately omits (description, SKU, categories, warranty,
	 * min order qty), appropriate here since only one product is returned
	 * per request rather than a page of them.
	 *
	 * @param \WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	public static function to_detailed_array( \WC_Product $product ): array {
		$data = self::to_array( $product );

		$terms = get_the_terms( $product->get_id(), 'product_cat' );

		$data['sku']               = $product->get_sku();
		$data['description']       = wp_kses_post( $product->get_description() );
		$data['short_description'] = wp_kses_post( $product->get_short_description() );
		$data['categories']        = is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
		$data['warranty_period']   = get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'warranty_period' ), true );
		$data['min_order_qty']     = get_post_meta( $product->get_id(), FieldRegistry::meta_key( 'min_order_qty' ), true );

		return $data;
	}

	/**
	 * Resolves the product's thumbnail URL, falling back to WooCommerce's
	 * placeholder image.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function image_url( \WC_Product $product ): string {
		$image_id = $product->get_image_id();

		if ( ! $image_id ) {
			return wc_placeholder_img_src( 'woocommerce_thumbnail' );
		}

		$src = wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );

		return $src ? $src : wc_placeholder_img_src( 'woocommerce_thumbnail' );
	}
}
