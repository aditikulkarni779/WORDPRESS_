<?php
/**
 * Admin product-edit UI for SmartStore metadata.
 *
 * @package SmartStore\ProductMeta
 */

namespace SmartStore\ProductMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a "SmartStore" tab to WooCommerce's product data metabox and renders
 * the field inputs inside it, reusing WooCommerce's own form (and nonce)
 * rather than creating a separate admin screen.
 */
class AdminUI {

	/**
	 * Registers hooks.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
	}

	/**
	 * Adds the SmartStore tab to the product data panel tab list.
	 *
	 * @param array<string, array<string, mixed>> $tabs Existing tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_tab( array $tabs ): array {
		$tabs['smartstore'] = array(
			'label'    => __( 'SmartStore', 'smartstore' ),
			'target'   => 'smartstore_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 90,
		);

		return $tabs;
	}

	/**
	 * Renders the SmartStore fields panel.
	 *
	 * @return void
	 */
	public function render_panel(): void {
		global $post;

		if ( ! $post ) {
			return;
		}

		$product_id = $post->ID;

		echo '<div id="smartstore_product_data" class="panel woocommerce_options_panel">';

		foreach ( FieldRegistry::fields() as $key => $field ) {
			$this->render_field( $product_id, $key, $field );
		}

		echo '</div>';
	}

	/**
	 * Renders a single field using WooCommerce's own input helpers, which
	 * handle output escaping internally.
	 *
	 * @param int                  $product_id Product post ID.
	 * @param string               $key        Field key.
	 * @param array<string, mixed> $field      Field definition.
	 * @return void
	 */
	private function render_field( int $product_id, string $key, array $field ): void {
		$meta_key = FieldRegistry::meta_key( $key );
		$value    = get_post_meta( $product_id, $meta_key, true );

		if ( 'select' === $field['type'] ) {
			woocommerce_wp_select(
				array(
					'id'      => $meta_key,
					'label'   => $field['label'],
					'options' => array( '' => __( '&mdash; Select &mdash;', 'smartstore' ) ) + $field['options'],
					'value'   => $value,
				)
			);
			return;
		}

		if ( 'number' === $field['type'] ) {
			woocommerce_wp_text_input(
				array(
					'id'                => $meta_key,
					'label'             => $field['label'],
					'type'              => 'number',
					'custom_attributes' => array(
						'min'  => $field['min'] ?? 0,
						'step' => 1,
					),
					'value'             => '' !== $value ? $value : ( $field['default'] ?? '' ),
					'description'       => $field['desc'] ?? '',
					'desc_tip'          => ! empty( $field['desc'] ),
				)
			);
			return;
		}

		woocommerce_wp_text_input(
			array(
				'id'          => $meta_key,
				'label'       => $field['label'],
				'value'       => $value,
				'description' => $field['desc'] ?? '',
				'desc_tip'    => ! empty( $field['desc'] ),
			)
		);
	}
}
