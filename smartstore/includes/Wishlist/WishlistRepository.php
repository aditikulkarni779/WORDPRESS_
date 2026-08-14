<?php
/**
 * Wishlist storage for authenticated users.
 *
 * @package SmartStore\Wishlist
 */

namespace SmartStore\Wishlist;

defined( 'ABSPATH' ) || exit;

/**
 * Persists each user's wishlist as a single usermeta value: an array of
 * product IDs. A dedicated table isn't justified here — usermeta is a
 * proper WP API fit for a small, user-scoped list with no need for
 * cross-user querying.
 *
 * Guest wishlists are handled entirely client-side (localStorage) and
 * never touch this class — see assets/js/wishlist.js.
 */
class WishlistRepository {

	/**
	 * Usermeta key storing the wishlist product ID array.
	 */
	private const META_KEY = 'smartstore_wishlist';

	/**
	 * Returns a user's wishlist product IDs.
	 *
	 * @param int $user_id User ID.
	 * @return int[]
	 */
	public function get( int $user_id ): array {
		$ids = get_user_meta( $user_id, self::META_KEY, true );

		if ( ! is_array( $ids ) ) {
			return array();
		}

		return array_values( array_unique( array_map( 'absint', $ids ) ) );
	}

	/**
	 * Adds a product to a user's wishlist, if not already present.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return int[] The resulting wishlist.
	 */
	public function add( int $user_id, int $product_id ): array {
		$ids = $this->get( $user_id );

		if ( ! in_array( $product_id, $ids, true ) ) {
			$ids[] = $product_id;
			update_user_meta( $user_id, self::META_KEY, $ids );
		}

		return $ids;
	}

	/**
	 * Removes a product from a user's wishlist.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return int[] The resulting wishlist.
	 */
	public function remove( int $user_id, int $product_id ): array {
		$ids = array_values( array_diff( $this->get( $user_id ), array( $product_id ) ) );
		update_user_meta( $user_id, self::META_KEY, $ids );

		return $ids;
	}

	/**
	 * Checks whether a product is on a user's wishlist.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function has( int $user_id, int $product_id ): bool {
		return in_array( $product_id, $this->get( $user_id ), true );
	}
}
