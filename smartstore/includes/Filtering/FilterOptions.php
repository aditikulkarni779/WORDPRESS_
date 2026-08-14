<?php
/**
 * Facet value sources for the product filter panel.
 *
 * @package SmartStore\Filtering
 */

namespace SmartStore\Filtering;

use SmartStore\ProductMeta\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Supplies the dropdown option values shown in the filter UI (categories,
 * brands). Brand values require a direct query since no WP/WC helper
 * returns distinct postmeta values — the result is cached to avoid running
 * that query on every filter panel render.
 */
class FilterOptions {

	/**
	 * Transient key for the cached brand list.
	 */
	private const BRANDS_CACHE_KEY = 'smartstore_filter_brands';

	/**
	 * Cache lifetime: brand values change only when products are edited,
	 * so an hour is a reasonable staleness window that also self-heals via
	 * the invalidation hooks below.
	 */
	private const BRANDS_CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Registers cache invalidation hooks.
	 */
	public function __construct() {
		add_action( 'save_post_product', array( self::class, 'clear_brands_cache' ) );
		add_action( 'deleted_post', array( self::class, 'clear_brands_cache' ) );
	}

	/**
	 * Clears the cached brand list.
	 *
	 * @return void
	 */
	public static function clear_brands_cache(): void {
		delete_transient( self::BRANDS_CACHE_KEY );
	}

	/**
	 * Returns product category terms that have at least one product.
	 *
	 * @return \WP_Term[]
	 */
	public static function categories(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
			)
		);

		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Returns the distinct, non-empty brand values across published
	 * products.
	 *
	 * Query notes (Module 16 documentation):
	 * - Purpose: populate the brand filter dropdown facet.
	 * - Expected result size: small — one row per distinct brand value,
	 *   not per product.
	 * - Index usage: the postmeta lookup uses the meta_key index;
	 *   meta_value itself is unindexed. Acceptable at portfolio catalog
	 *   scale; noted as a scaling limitation in docs/PERFORMANCE.md.
	 * - Security: no user input reaches this query — the meta key is a
	 *   plugin constant, still passed through prepare() for consistency.
	 *
	 * @return string[]
	 */
	public static function brands(): array {
		$cached = get_transient( self::BRANDS_CACHE_KEY );

		if ( false !== $cached ) {
			return $cached;
		}

		global $wpdb;

		$meta_key = FieldRegistry::meta_key( 'brand' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WP/WC API returns distinct postmeta values; result is cached via transient above.
		$brands = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = %s
				   AND pm.meta_value != ''
				   AND p.post_type = 'product'
				   AND p.post_status = 'publish'
				 ORDER BY pm.meta_value ASC",
				$meta_key
			)
		);
		// phpcs:enable

		set_transient( self::BRANDS_CACHE_KEY, $brands, self::BRANDS_CACHE_TTL );

		return $brands;
	}
}
