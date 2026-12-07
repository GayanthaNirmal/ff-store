<?php
/**
 * Single product stage: top row, info column, media, bottom action bar.
 * Printed on `woocommerce_before_single_product_summary`.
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

$ffs_custom  = ffstore_use_custom_gallery();
$ffs_ids     = ffstore_product_image_ids( $ffs_product );
$ffs_total   = count( $ffs_ids );
$ffs_name    = $ffs_product->get_name();
$ffs_code    = $ffs_product->get_sku() ? $ffs_product->get_sku() : '#' . $ffs_product->get_id();
$ffs_sold    = ! $ffs_product->is_in_stock();
$ffs_video   = ffstore_video_data( (string) get_post_meta( $ffs_product->get_id(), '_ffs_video_url', true ) );
$ffs_thumbs  = 3; // Visible thumbnails before the "+N" tile (as in the reference).
$ffs_excerpt = apply_filters( 'woocommerce_short_description', $ffs_product->get_short_description() );
$ffs_back    = wc_get_page_permalink( 'shop' );
?>
<div class="pp-top">
	<div class="pp-top__crumbs"><?php ffstore_breadcrumbs(); ?></div>
	<a class="pp-back label" href="<?php echo esc_url( $ffs_back ); ?>" data-pp-back>
		<?php ffstore_icon( 'arrow-left', 14 ); ?>
		<?php esc_html_e( 'Back', 'ffstore' ); ?>
	</a>
	<span class="pp-top__code label"><?php echo esc_html( $ffs_code ); ?></span>
</div>

<div class="pp-info">
	<span class="pp-kicker label"><?php echo esc_html( $ffs_code ); ?> <span aria-hidden="true">—</span></span>
	<h1 class="product_title entry-title pp-title"><?php echo esc_html( $ffs_name ); ?></h1>

	<?php if ( $ffs_excerpt ) : ?>
		<div class="pp-excerpt woocommerce-product-details__short-description"><?php echo wp_kses_post( $ffs_excerpt ); ?></div>
	<?php endif; ?>

	<?php if ( $ffs_custom && $ffs_total > 1 ) : ?>
		<div class="pp-thumbs" role="group" aria-label="<?php esc_attr_e( 'Screenshots', 'ffstore' ); ?>">
			<?php foreach ( array_slice( $ffs_ids, 0, $ffs_thumbs ) as $ffs_i => $ffs_id ) : ?>
				<button class="pp-thumb<?php echo 0 === $ffs_i ? ' is-active' : ''; ?>" type="button" data-pp-thumb="<?php echo esc_attr( (string) $ffs_i ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: screenshot number */ __( 'Show screenshot %d', 'ffstore' ), $ffs_i + 1 ) ); ?>"<?php echo 0 === $ffs_i ? ' aria-current="true"' : ''; ?>>
					<?php echo wp_get_attachment_image( $ffs_id, 'ffstore-thumb', false, array( 'alt' => '', 'loading' => 'eager', 'decoding' => 'async' ) ); ?>
				</button>
			<?php endforeach; ?>
			<?php if ( $ffs_total > $ffs_thumbs ) : ?>
				<button class="pp-thumb pp-thumb--more" type="button" data-pp-open="<?php echo esc_attr( (string) $ffs_thumbs ); ?>">
					+<?php echo esc_html( (string) ( $ffs_total - $ffs_thumbs ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'more screenshots', 'ffstore' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

<?php if ( $ffs_custom ) : ?>
	<div class="pp-media" data-pp-gallery data-total="<?php echo esc_attr( (string) $ffs_total ); ?>">
		<div class="pp-media__stage" tabindex="0" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Account screenshots', 'ffstore' ); ?>">
			<?php if ( $ffs_ids ) : ?>
				<?php foreach ( $ffs_ids as $ffs_i => $ffs_id ) : ?>
					<?php $ffs_full = wp_get_attachment_image_url( $ffs_id, 'full' ); ?>
					<figure class="pp-slide<?php echo 0 === $ffs_i ? ' is-active' : ''; ?>" data-pp-slide="<?php echo esc_attr( (string) $ffs_i ); ?>" data-full="<?php echo esc_url( (string) $ffs_full ); ?>"<?php echo 0 === $ffs_i ? '' : ' aria-hidden="true"'; ?>>
						<?php
						echo wp_get_attachment_image(
							$ffs_id,
							'woocommerce_single',
							false,
							array(
								'alt'           => 0 === $ffs_i ? $ffs_name : '',
								'loading'       => 0 === $ffs_i ? 'eager' : 'lazy',
								'fetchpriority' => 0 === $ffs_i ? 'high' : 'auto',
								'sizes'         => '(max-width: 1100px) 100vw, 60vw',
							)
						);
						?>
					</figure>
				<?php endforeach; ?>
			<?php else : ?>
				<figure class="pp-slide is-active"><?php echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup. ?></figure>
			<?php endif; ?>

			<button class="pp-zoom" type="button" data-pp-open="current" aria-label="<?php esc_attr_e( 'View full screen', 'ffstore' ); ?>">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg>
			</button>
		</div>

		<span class="pp-media__badges">
			<?php if ( $ffs_sold ) : ?>
				<span class="pill pill--sold"><?php esc_html_e( 'Sold', 'ffstore' ); ?></span>
			<?php elseif ( $ffs_product->is_on_sale() ) : ?>
				<span class="pill pill--accent"><?php esc_html_e( 'Sale', 'ffstore' ); ?></span>
			<?php endif; ?>
		</span>

		<?php if ( $ffs_total > 1 ) : ?>
			<div class="pp-media__nav" aria-hidden="true">
				<button type="button" class="pp-arrow pp-arrow--overlay" data-pp-prev tabindex="-1"><?php ffstore_icon( 'arrow-left', 16 ); ?></button>
				<span class="pp-media__count"><span data-pp-current>01</span> / <?php echo esc_html( str_pad( (string) $ffs_total, 2, '0', STR_PAD_LEFT ) ); ?></span>
				<button type="button" class="pp-arrow pp-arrow--overlay" data-pp-next tabindex="-1"><?php ffstore_icon( 'arrow-right', 16 ); ?></button>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<div class="pp-bar">
	<div class="pp-bar__left">
		<?php if ( $ffs_video ) : ?>
			<button class="pp-play" type="button" data-pp-video data-type="<?php echo esc_attr( $ffs_video['type'] ); ?>" data-src="<?php echo esc_url( $ffs_video['src'] ); ?>">
				<span class="pp-play__icon"><?php ffstore_icon( 'play', 10 ); ?></span>
				<?php esc_html_e( 'Play Video', 'ffstore' ); ?>
			</button>
		<?php elseif ( $ffs_custom && $ffs_total > 0 ) : ?>
			<button class="pp-play" type="button" data-pp-open="0">
				<span class="pp-play__icon"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M14 4h6v6M10 20H4v-6"/></svg></span>
				<?php
				/* translators: %d: number of screenshots */
				echo esc_html( sprintf( _n( 'View %d screenshot', 'View all %d screenshots', $ffs_total, 'ffstore' ), $ffs_total ) );
				?>
			</button>
		<?php endif; ?>
	</div>

	<?php if ( $ffs_custom && $ffs_total > 1 ) : ?>
		<div class="pp-bar__arrows">
			<button type="button" class="pp-arrow" data-pp-prev><?php ffstore_icon( 'arrow-left', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous screenshot', 'ffstore' ); ?></span></button>
			<button type="button" class="pp-arrow" data-pp-next><?php ffstore_icon( 'arrow-right', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next screenshot', 'ffstore' ); ?></span></button>
		</div>
		<div class="pp-bar__progress" aria-hidden="true">
			<span data-pp-current>01</span>
			<span class="pp-progress"><span class="pp-progress__fill" data-pp-progress style="transform: scaleX(<?php echo esc_attr( (string) round( 1 / max( 1, $ffs_total ), 4 ) ); ?>)"></span></span>
			<span><?php echo esc_html( str_pad( (string) $ffs_total, 2, '0', STR_PAD_LEFT ) ); ?></span>
		</div>
	<?php endif; ?>

	<div class="pp-bar__buy">
		<span class="pp-bar__price"><?php echo wp_kses_post( $ffs_product->get_price_html() ); ?></span>
		<?php echo ffstore_add_to_cart_button( $ffs_product, 'single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ffstore_add_to_cart_button(). ?>
		<?php woocommerce_template_single_add_to_cart(); ?>
		<?php // YITH Wishlist places its own button unless its position is set to "Use shortcode" — only then show it here, so it never appears twice. ?>
		<?php if ( shortcode_exists( 'yith_wcwl_add_to_wishlist' ) && 'shortcode' === get_option( 'yith_wcwl_button_position' ) ) : ?>
			<span class="pp-wish"><?php echo do_shortcode( '[yith_wcwl_add_to_wishlist]' ); ?></span>
		<?php endif; ?>
		<?php do_action( 'ffstore_single_bar_actions', $ffs_product ); ?>
	</div>
</div>

<?php if ( $ffs_custom ) : ?>
	<div class="pp-lightbox" hidden data-pp-lightbox role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Screenshots', 'ffstore' ); ?>" data-lenis-prevent>
		<div class="pp-lightbox__media" data-pp-lightbox-media></div>
		<div class="pp-lightbox__ui">
			<span class="pp-lightbox__count label"><span data-pp-lb-current>01</span> / <?php echo esc_html( str_pad( (string) $ffs_total, 2, '0', STR_PAD_LEFT ) ); ?></span>
			<div class="pp-lightbox__arrows">
				<button type="button" class="pp-arrow pp-arrow--light" data-pp-lb-prev><?php ffstore_icon( 'arrow-left', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous', 'ffstore' ); ?></span></button>
				<button type="button" class="pp-arrow pp-arrow--light" data-pp-lb-next><?php ffstore_icon( 'arrow-right', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next', 'ffstore' ); ?></span></button>
			</div>
			<button type="button" class="pp-arrow pp-arrow--light" data-pp-lb-close><?php ffstore_icon( 'close', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'ffstore' ); ?></span></button>
		</div>
	</div>
<?php endif; ?>
