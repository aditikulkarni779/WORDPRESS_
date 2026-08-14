<?php
/**
 * Storefront: product filter form.
 *
 * @package SmartStore
 *
 * @var \WP_Term[] $categories
 * @var string[]   $brands
 */

defined( 'ABSPATH' ) || exit;

$condition_options = \SmartStore\ProductMeta\FieldRegistry::fields()['condition']['options'];
?>
<form class="smartstore-filters" id="smartstore-filters" aria-label="<?php esc_attr_e( 'Filter products', 'smartstore' ); ?>">
	<div class="smartstore-filters__field">
		<label for="smartstore-filter-category"><?php esc_html_e( 'Category', 'smartstore' ); ?></label>
		<select id="smartstore-filter-category" name="category">
			<option value=""><?php esc_html_e( 'All categories', 'smartstore' ); ?></option>
			<?php foreach ( $categories as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="smartstore-filters__field">
		<label for="smartstore-filter-min-price"><?php esc_html_e( 'Min price', 'smartstore' ); ?></label>
		<input type="number" id="smartstore-filter-min-price" name="min_price" min="0" step="0.01" inputmode="decimal">
	</div>

	<div class="smartstore-filters__field">
		<label for="smartstore-filter-max-price"><?php esc_html_e( 'Max price', 'smartstore' ); ?></label>
		<input type="number" id="smartstore-filter-max-price" name="max_price" min="0" step="0.01" inputmode="decimal">
	</div>

	<div class="smartstore-filters__field">
		<label for="smartstore-filter-stock"><?php esc_html_e( 'Availability', 'smartstore' ); ?></label>
		<select id="smartstore-filter-stock" name="stock_status">
			<option value=""><?php esc_html_e( 'Any', 'smartstore' ); ?></option>
			<option value="instock"><?php esc_html_e( 'In stock', 'smartstore' ); ?></option>
			<option value="outofstock"><?php esc_html_e( 'Out of stock', 'smartstore' ); ?></option>
			<option value="onbackorder"><?php esc_html_e( 'On backorder', 'smartstore' ); ?></option>
		</select>
	</div>

	<div class="smartstore-filters__field">
		<label for="smartstore-filter-rating"><?php esc_html_e( 'Minimum rating', 'smartstore' ); ?></label>
		<select id="smartstore-filter-rating" name="min_rating">
			<option value=""><?php esc_html_e( 'Any', 'smartstore' ); ?></option>
			<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
				<option value="<?php echo esc_attr( $i ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: minimum star rating */
							__( '%d stars & up', 'smartstore' ),
							$i
						)
					);
					?>
				</option>
			<?php endfor; ?>
		</select>
	</div>

	<?php if ( ! empty( $brands ) ) : ?>
	<div class="smartstore-filters__field">
		<label for="smartstore-filter-brand"><?php esc_html_e( 'Brand', 'smartstore' ); ?></label>
		<select id="smartstore-filter-brand" name="brand">
			<option value=""><?php esc_html_e( 'All brands', 'smartstore' ); ?></option>
			<?php foreach ( $brands as $brand ) : ?>
				<option value="<?php echo esc_attr( $brand ); ?>"><?php echo esc_html( $brand ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<?php endif; ?>

	<div class="smartstore-filters__field">
		<label for="smartstore-filter-condition"><?php esc_html_e( 'Condition', 'smartstore' ); ?></label>
		<select id="smartstore-filter-condition" name="condition">
			<option value=""><?php esc_html_e( 'Any', 'smartstore' ); ?></option>
			<?php foreach ( $condition_options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="smartstore-filters__actions">
		<button type="submit" class="smartstore-filters__submit"><?php esc_html_e( 'Apply filters', 'smartstore' ); ?></button>
		<button type="reset" class="smartstore-filters__reset"><?php esc_html_e( 'Clear', 'smartstore' ); ?></button>
	</div>
</form>
