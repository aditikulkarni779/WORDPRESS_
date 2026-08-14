<?php
/**
 * SmartStore product metadata field definitions.
 *
 * @package SmartStore\ProductMeta
 */

namespace SmartStore\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for SmartStore's custom product fields.
 *
 * AdminUI, SaveHandler, and DisplayHandler all read field definitions from
 * here, so labels/types/options are defined once and can't drift between
 * the edit form, sanitizer, and frontend display.
 *
 * Fields live at the parent-product level only (not per-variation) — they
 * describe the product line as a whole (brand, condition, warranty), which
 * is consistent for both simple and variable products without needing
 * per-variation overrides.
 */
class FieldRegistry {

	/**
	 * Postmeta key prefix. Leading underscore hides these from WordPress's
	 * generic "Custom Fields" UI, matching WooCommerce's own convention.
	 */
	public const META_PREFIX = '_smartstore_';

	/**
	 * Returns all field definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function fields(): array {
		return array(
			'brand'              => array(
				'label' => __( 'Brand', 'smartstore' ),
				'type'  => 'text',
			),
			'warranty_period'    => array(
				'label' => __( 'Warranty Period', 'smartstore' ),
				'type'  => 'text',
				'desc'  => __( 'e.g. "12 months" or "2 years".', 'smartstore' ),
			),
			'condition'          => array(
				'label'   => __( 'Condition', 'smartstore' ),
				'type'    => 'select',
				'options' => array(
					'new'         => __( 'New', 'smartstore' ),
					'used'        => __( 'Used', 'smartstore' ),
					'refurbished' => __( 'Refurbished', 'smartstore' ),
				),
			),
			'featured_spec'      => array(
				'label' => __( 'Featured Specification', 'smartstore' ),
				'type'  => 'text',
				'desc'  => __( 'One key spec highlighted on the product page.', 'smartstore' ),
			),
			'internal_sku_group' => array(
				'label'    => __( 'Internal SKU Group', 'smartstore' ),
				'type'     => 'text',
				'desc'     => __( 'Internal grouping code. Never shown to customers.', 'smartstore' ),
				'internal' => true,
			),
			'min_order_qty'      => array(
				'label'   => __( 'Minimum Order Quantity', 'smartstore' ),
				'type'    => 'number',
				'default' => 1,
				'min'     => 1,
			),
		);
	}

	/**
	 * Builds the full postmeta key for a field.
	 *
	 * @param string $field_key Field key as defined in fields().
	 * @return string
	 */
	public static function meta_key( string $field_key ): string {
		return self::META_PREFIX . $field_key;
	}
}
