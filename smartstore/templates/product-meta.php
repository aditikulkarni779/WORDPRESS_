<?php
/**
 * Single product page: SmartStore product details block.
 *
 * @package SmartStore
 *
 * @var array<string, array{label: string, value: string}> $values
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smartstore-product-meta">
	<h3 class="smartstore-product-meta__heading"><?php esc_html_e( 'Product Details', 'smartstore' ); ?></h3>
	<ul class="smartstore-product-meta__list">
		<?php foreach ( $values as $key => $item ) : ?>
			<li class="smartstore-product-meta__item smartstore-product-meta__item--<?php echo esc_attr( $key ); ?>">
				<span class="smartstore-product-meta__label"><?php echo esc_html( $item['label'] ); ?>:</span>
				<span class="smartstore-product-meta__value"><?php echo esc_html( $item['value'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
