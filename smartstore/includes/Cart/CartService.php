<?php
/**
 * Cart operations, wrapping the WooCommerce cart API.
 *
 * @package SmartStore\Cart
 */

namespace SmartStore\Cart;

use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * All cart mutation goes through WC()->cart — never through direct
 * database writes to order/cart tables. Validates inputs before calling
 * WooCommerce, then translates WC's own failure notices into a specific
 * WP_Error rather than a generic "something went wrong".
 */
class CartService {

	/**
	 * Adds a product to the cart.
	 *
	 * @param int   $product_id            Product (or parent, for variations) ID.
	 * @param int   $quantity              Quantity to add.
	 * @param int   $variation_id          Variation ID, 0 for simple products.
	 * @param array $variation_attributes Variation attribute values, keyed by attribute name.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function add( int $product_id, int $quantity, int $variation_id = 0, array $variation_attributes = array() ) {
		$cart = $this->cart();

		if ( is_wp_error( $cart ) ) {
			return $cart;
		}

		if ( $quantity < 1 ) {
			return new \WP_Error(
				'smartstore_invalid_quantity',
				__( 'Quantity must be at least 1.', 'smartstore' ),
				array( 'status' => 400 )
			);
		}

		$product = wc_get_product( $variation_id ?: $product_id );

		if ( ! $product ) {
			return new \WP_Error(
				'smartstore_invalid_product',
				__( 'The requested product does not exist.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		if ( ! $product->is_purchasable() ) {
			return new \WP_Error(
				'smartstore_not_purchasable',
				__( 'This product cannot be purchased.', 'smartstore' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $product->is_in_stock() ) {
			return new \WP_Error(
				'smartstore_out_of_stock',
				__( 'This product is out of stock.', 'smartstore' ),
				array( 'status' => 400 )
			);
		}

		$min_qty = (int) get_post_meta( $product_id, FieldRegistry::meta_key( 'min_order_qty' ), true );

		if ( $min_qty > 1 && $quantity < $min_qty ) {
			return new \WP_Error(
				'smartstore_below_min_order_qty',
				sprintf(
					/* translators: %d: minimum order quantity for this product */
					__( 'The minimum order quantity for this product is %d.', 'smartstore' ),
					$min_qty
				),
				array( 'status' => 400 )
			);
		}

		wc_clear_notices();

		$cart_item_key = $cart->add_to_cart( $product_id, $quantity, $variation_id, $variation_attributes );

		if ( ! $cart_item_key ) {
			$message = $this->latest_error_notice() ?? __( 'Unable to add this product to the cart.', 'smartstore' );
			wc_clear_notices();

			return new \WP_Error( 'smartstore_cart_add_failed', $message, array( 'status' => 400 ) );
		}

		wc_clear_notices();

		return $this->summary();
	}

	/**
	 * Updates the quantity of an existing cart item.
	 *
	 * @param string $cart_item_key Cart item key.
	 * @param int    $quantity      New quantity (must be at least 1).
	 * @return array<string, mixed>|\WP_Error
	 */
	public function update( string $cart_item_key, int $quantity ) {
		$cart = $this->cart();

		if ( is_wp_error( $cart ) ) {
			return $cart;
		}

		if ( ! $cart->get_cart_item( $cart_item_key ) ) {
			return new \WP_Error(
				'smartstore_invalid_cart_item',
				__( 'This item is not in your cart.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		if ( $quantity < 1 ) {
			return new \WP_Error(
				'smartstore_invalid_quantity',
				__( 'Quantity must be at least 1. Use the remove action to delete an item.', 'smartstore' ),
				array( 'status' => 400 )
			);
		}

		wc_clear_notices();

		$updated = $cart->set_quantity( $cart_item_key, $quantity, true );

		if ( ! $updated ) {
			$message = $this->latest_error_notice() ?? __( 'Unable to update the quantity for this item.', 'smartstore' );
			wc_clear_notices();

			return new \WP_Error( 'smartstore_cart_update_failed', $message, array( 'status' => 400 ) );
		}

		wc_clear_notices();

		return $this->summary();
	}

	/**
	 * Removes an item from the cart.
	 *
	 * @param string $cart_item_key Cart item key.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function remove( string $cart_item_key ) {
		$cart = $this->cart();

		if ( is_wp_error( $cart ) ) {
			return $cart;
		}

		if ( ! $cart->get_cart_item( $cart_item_key ) ) {
			return new \WP_Error(
				'smartstore_invalid_cart_item',
				__( 'This item is not in your cart.', 'smartstore' ),
				array( 'status' => 404 )
			);
		}

		$cart->remove_cart_item( $cart_item_key );

		return $this->summary();
	}

	/**
	 * Returns the current cart summary.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public function summary() {
		$cart = $this->cart();

		if ( is_wp_error( $cart ) ) {
			return $cart;
		}

		return CartTransformer::to_array( $cart );
	}

	/**
	 * Resolves WC()->cart, initializing it on demand if needed.
	 *
	 * WooCommerce only auto-loads cart/session for requests it classifies
	 * as "frontend" (see WC_Woocommerce::is_request()), which explicitly
	 * excludes REST API requests — so WC()->cart is null by default on
	 * every REST call, including this plugin's own /cart endpoints. This
	 * mirrors what WooCommerce's own wc_load_cart() does (initialize
	 * session, then cart), called lazily here since REST requests never
	 * get it for free.
	 *
	 * @return \WC_Cart|\WP_Error
	 */
	private function cart() {
		if ( ! function_exists( 'WC' ) ) {
			return new \WP_Error(
				'smartstore_cart_unavailable',
				__( 'The cart is currently unavailable. Please try again.', 'smartstore' ),
				array( 'status' => 503 )
			);
		}

		if ( null === WC()->cart ) {
			WC()->initialize_session();
			WC()->initialize_cart();
		}

		if ( null === WC()->cart ) {
			return new \WP_Error(
				'smartstore_cart_unavailable',
				__( 'The cart is currently unavailable. Please try again.', 'smartstore' ),
				array( 'status' => 503 )
			);
		}

		// WC_Cart::get_cart_item() reads cart_contents directly without
		// triggering session hydration (unlike get_cart(), which does) —
		// calling get_cart() here guarantees cart_contents is populated
		// before any caller uses get_cart_item()/remove_cart_item()/
		// set_quantity(). Cheap: WC_Cart::get_cart() no-ops internally
		// once 'woocommerce_load_cart_from_session' has already fired.
		WC()->cart->get_cart();

		return WC()->cart;
	}

	/**
	 * Reads the most recent WooCommerce error notice as plain text.
	 *
	 * @return string|null
	 */
	private function latest_error_notice(): ?string {
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			return wp_strip_all_tags( $notice['notice'] );
		}

		return null;
	}
}
