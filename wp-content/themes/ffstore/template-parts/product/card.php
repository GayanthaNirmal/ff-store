<?php
/**
 * Shop grid card (rendered inside WooCommerce's <li class="product">).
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

$ffs_link    = $ffs_product->get_permalink();
$ffs_name    = $ffs_product->get_name();
$ffs_stats   = ffstore_account_stats( $ffs_product );
$ffs_sold    = ! $ffs_product->is_in_stock();
$ffs_gallery = $ffs_product->get_gallery_image_ids();
$ffs_shots   = ( $ffs_product->get_image_id() ? 1 : 0 ) + count( $ffs_gallery );
$ffs_hover   = $ffs_gallery ? (int) $ffs_gallery[0] : 0;
$ffs_video   = (string) get_post_meta( $ffs_product->get_id(), '_ffs_video_url', true );
?>
<div class="p-card<?php echo $ffs_sold ? ' is-sold' : ''; ?>" data-reveal>
	<a class="p-card__media" href="<?php echo esc_url( $ffs_link ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		echo $ffs_product->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
			'woocommerce_single',
			array(
				'class'   => 'p-card__img',
				'alt'     => '',
				'loading' => 'lazy',
			)
		);
		if ( $ffs_hover ) {
			echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				$ffs_hover,
				'woocommerce_single',
				false,
				array(
					'class'   => 'p-card__img p-card__img--hover',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
		}
		?>

		<span class="p-card__badges">
			<?php if ( $ffs_sold ) : ?>
				<span class="pill pill--sold"><?php esc_html_e( 'Sold', 'ffstore' ); ?></span>
			<?php elseif ( $ffs_product->is_on_sale() ) : ?>
				<span class="pill pill--accent"><?php esc_html_e( 'Sale', 'ffstore' ); ?></span>
			<?php endif; ?>
			<?php if ( $ffs_stats['server'] ) : ?>
				<span class="pill pill--glass"><?php echo esc_html( $ffs_stats['server'] ); ?></span>
			<?php endif; ?>
		</span>

		<span class="p-card__media-meta">
			<?php if ( $ffs_video ) : ?>
				<span class="pill pill--glass"><?php ffstore_icon( 'play', 10 ); ?> <?php esc_html_e( 'Video', 'ffstore' ); ?></span>
			<?php endif; ?>
			<?php if ( $ffs_shots > 1 ) : ?>
				<span class="pill pill--glass">
					<?php
					/* translators: %d: number of screenshots */
					echo esc_html( sprintf( _n( '%d shot', '%d shots', $ffs_shots, 'ffstore' ), $ffs_shots ) );
					?>
				</span>
			<?php endif; ?>
		</span>
	</a>

	<div class="p-card__body">
		<div class="p-card__row">
			<h2 class="woocommerce-loop-product__title p-card__title">
				<a href="<?php echo esc_url( $ffs_link ); ?>"><?php echo esc_html( $ffs_name ); ?></a>
			</h2>
			<a class="p-card__go" href="<?php echo esc_url( $ffs_link ); ?>" tabindex="-1" aria-hidden="true">
				<?php ffstore_icon( 'arrow-ur', 16 ); ?>
			</a>
		</div>
		<div class="p-card__meta">
			<span class="p-card__price"><?php echo wp_kses_post( $ffs_product->get_price_html() ); ?></span>
			<span class="p-card__stats">
				<?php if ( $ffs_stats['level'] ) : ?>
					<span><?php echo esc_html( sprintf( /* translators: %s: level */ __( 'LV %s', 'ffstore' ), $ffs_stats['level'] ) ); ?></span>
				<?php endif; ?>
				<?php if ( $ffs_stats['likes'] ) : ?>
					<span><?php echo esc_html( sprintf( /* translators: %s: likes */ __( '%s likes', 'ffstore' ), $ffs_stats['likes'] ) ); ?></span>
				<?php endif; ?>
				<?php if ( $ffs_stats['evo'] ) : ?>
					<span><?php echo esc_html( sprintf( /* translators: %s: evo gun count */ __( '%s evo', 'ffstore' ), $ffs_stats['evo'] ) ); ?></span>
				<?php endif; ?>
			</span>
		</div>
		<?php $ffs_atc = ffstore_add_to_cart_button( $ffs_product, 'card' ); ?>
		<?php if ( $ffs_atc ) : ?>
			<div class="p-card__actions"><?php echo $ffs_atc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ffstore_add_to_cart_button(). ?></div>
		<?php endif; ?>
	</div>
</div>
