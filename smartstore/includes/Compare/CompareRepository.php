<?php
/**
 * Comparison list storage for authenticated users.
 *
 * @package SmartStore\Compare
 */

namespace SmartStore\Compare;

defined( 'ABSPATH' ) || exit;

/**
 * Persists each user's comparison list as a single usermeta value: an
 * array of product IDs. Same reasoning as WishlistRepository — usermeta
 * fits a small, user-scoped list without justifying a custom table.
 *
 * This class doesn't enforce the max-items cap; that's a configurable
 * business rule (the `compare_max_items` setting), enforced where the
 * request is validated (CompareController), not in the storage layer.
 *
 * Guest comparison lists are handled entirely client-side (localStorage)
 * and never touch this class — see assets/js/compare.js.
 */
class CompareRepository {

	/**
	 * Usermeta key storing the comparison product ID array.
	 */
	private const META_KEY = 'smartstore_compare';

	/**
	 * Returns a user's comparison list product IDs.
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
	 * Adds a product to a user's comparison list, if not already present.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return int[] The resulting comparison list.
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
	 * Removes a product from a user's comparison list.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return int[] The resulting comparison list.
	 */
	public function remove( int $user_id, int $product_id ): array {
		$ids = array_values( array_diff( $this->get( $user_id ), array( $product_id ) ) );
		update_user_meta( $user_id, self::META_KEY, $ids );

		return $ids;
	}

	/**
	 * Checks whether a product is on a user's comparison list.
	 *
	 * @param int $user_id    User ID.
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public function has( int $user_id, int $product_id ): bool {
		return in_array( $product_id, $this->get( $user_id ), true );
	}
}
