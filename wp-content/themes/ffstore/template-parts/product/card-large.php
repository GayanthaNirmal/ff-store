<?php
/**
 * Large account card (home showcase).
 *
 * @package ffstore
 *
 * @var array{product: WC_Product} $args
 */

defined( 'ABSPATH' ) || exit;

$ffs_product = $args['product'] ?? null;
if ( ! $ffs_product instanceof WC_Product ) {
	return;
}

$ffs_stats = ffstore_account_stats( $ffs_product );
$ffs_sold  = ! $ffs_product->is_in_stock();
?>
<article class="acc-card<?php echo $ffs_sold ? ' is-sold' : ''; ?>" data-reveal>
	<a class="acc-card__link" href="<?php echo esc_url( $ffs_product->get_permalink() ); ?>">
		<span class="acc-card__media" data-zoom>
			<?php echo $ffs_product->get_image( 'ffstore-card', array( 'loading' => 'lazy', 'alt' => $ffs_product->get_name() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
		</span>

		<span class="acc-card__top">
			<?php if ( $ffs_stats['level'] ) : ?>
				<span class="pill pill--glass"><?php echo esc_html( sprintf( /* translators: %s level */ __( 'LV %s', 'ffstore' ), $ffs_stats['level'] ) ); ?></span>
			<?php endif; ?>
			<?php if ( $ffs_stats['server'] ) : ?>
				<span class="pill pill--glass"><?php echo esc_html( $ffs_stats['server'] ); ?></span>
			<?php endif; ?>
			<?php if ( $ffs_sold ) : ?>
				<span class="pill pill--sold"><?php esc_html_e( 'Sold', 'ffstore' ); ?></span>
			<?php endif; ?>
		</span>

		<span class="acc-card__bottom">
			<span class="acc-card__info">
				<span class="acc-card__code"><?php echo esc_html( $ffs_product->get_sku() ? $ffs_product->get_sku() : '#' . $ffs_product->get_id() ); ?></span>
				<span class="acc-card__title"><?php echo esc_html( $ffs_product->get_name() ); ?></span>
				<span class="acc-card__stats">
					<?php if ( $ffs_stats['likes'] ) : ?>
						<span><?php ffstore_icon( 'star', 12 ); ?> <?php echo esc_html( $ffs_stats['likes'] ); ?> <?php esc_html_e( 'likes', 'ffstore' ); ?></span>
					<?php endif; ?>
					<?php if ( $ffs_stats['evo'] ) : ?>
						<span><?php ffstore_icon( 'target', 12 ); ?> <?php echo esc_html( $ffs_stats['evo'] ); ?> <?php esc_html_e( 'evo', 'ffstore' ); ?></span>
					<?php endif; ?>
				</span>
			</span>
			<span class="acc-card__price">
				<?php echo wp_kses_post( $ffs_product->get_price_html() ); ?>
				<span class="acc-card__arrow" aria-hidden="true"><?php ffstore_icon( 'arrow-ur', 16 ); ?></span>
			</span>
		</span>
	</a>
	<?php $ffs_atc = function_exists( 'ffstore_add_to_cart_button' ) ? ffstore_add_to_cart_button( $ffs_product, 'card-large' ) : ''; ?>
	<?php if ( $ffs_atc ) : ?>
		<div class="acc-card__atc"><?php echo $ffs_atc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ffstore_add_to_cart_button(). ?></div>
	<?php endif; ?>
</article>
