<?php
/**
 * Transforms a WC_Cart into a REST response array.
 *
 * @package SmartStore\Cart
 */

namespace SmartStore\Cart;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the cart summary shape used by every cart endpoint response.
 */
class CartTransformer {

	/**
	 * Converts a cart to its response array.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return array<string, mixed>
	 */
	public static function to_array( \WC_Cart $cart ): array {
		$items = array();

		foreach ( $cart->get_cart() as $key => $item ) {
			/** @var \WC_Product $product */
			$product = $item['data'];

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$items[] = array(
				'cart_item_key' => $key,
				'product_id'    => (int) $item['product_id'],
				'variation_id'  => (int) $item['variation_id'],
				'name'          => $product->get_name(),
				'permalink'     => get_permalink( $item['product_id'] ),
				'image'         => self::image_url( $product ),
				'quantity'      => (int) $item['quantity'],
				'price_html'    => wc_price( $cart->get_product_price( $product ) ),
				'line_subtotal' => (float) $item['line_subtotal'],
				'line_total'    => (float) $item['line_total'],
				'in_stock'      => $product->is_in_stock(),
			);
		}

		return array(
			'items'         => $items,
			'item_count'    => $cart->get_cart_contents_count(),
			'subtotal'      => (float) $cart->get_subtotal(),
			'subtotal_html' => wc_price( $cart->get_subtotal() ),
			'total'         => (float) $cart->get_total( 'edit' ),
			'total_html'    => wc_price( $cart->get_total( 'edit' ) ),
		);
	}

	/**
	 * Resolves a product's thumbnail URL.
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
