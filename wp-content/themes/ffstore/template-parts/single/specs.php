<?php
/**
 * Right-hand spec column (inside WooCommerce's .summary).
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

$ffs_stats   = ffstore_account_stats( $ffs_product );
$ffs_servers = array_filter( array_map( 'trim', explode( ',', $ffs_stats['server'] ) ) );
$ffs_rating  = (float) ffstore_opt( 'stat_rating' );
$ffs_shots   = count( ffstore_product_image_ids( $ffs_product ) );
$ffs_sold    = ! $ffs_product->is_in_stock();
?>
<dl class="pp-specs">
	<div class="pp-spec">
		<dt class="label"><?php esc_html_e( 'Server', 'ffstore' ); ?></dt>
		<dd class="pp-spec__chips">
			<?php if ( $ffs_servers ) : ?>
				<?php foreach ( $ffs_servers as $ffs_i => $ffs_server ) : ?>
					<span class="pp-circle<?php echo 0 === $ffs_i ? ' is-on' : ''; ?>"><?php echo esc_html( $ffs_server ); ?></span>
				<?php endforeach; ?>
			<?php else : ?>
				<span class="pp-circle is-on"><?php esc_html_e( 'Global', 'ffstore' ); ?></span>
			<?php endif; ?>
		</dd>
	</div>

	<div class="pp-spec pp-spec--grid">
		<?php if ( $ffs_stats['level'] ) : ?>
			<div><dt class="label"><?php esc_html_e( 'Level', 'ffstore' ); ?></dt><dd class="pp-spec__value"><?php echo esc_html( $ffs_stats['level'] ); ?></dd></div>
		<?php endif; ?>
		<?php if ( $ffs_stats['likes'] ) : ?>
			<div><dt class="label"><?php esc_html_e( 'Likes', 'ffstore' ); ?></dt><dd class="pp-spec__value"><?php echo esc_html( $ffs_stats['likes'] ); ?></dd></div>
		<?php endif; ?>
		<?php if ( $ffs_stats['evo'] ) : ?>
			<div><dt class="label"><?php esc_html_e( 'Evo guns', 'ffstore' ); ?></dt><dd class="pp-spec__value"><?php echo esc_html( $ffs_stats['evo'] ); ?></dd></div>
		<?php endif; ?>
		<div><dt class="label"><?php esc_html_e( 'Screenshots', 'ffstore' ); ?></dt><dd class="pp-spec__value"><?php echo esc_html( (string) $ffs_shots ); ?></dd></div>
	</div>

	<?php if ( $ffs_rating > 0 ) : ?>
		<div class="pp-spec pp-spec--row">
			<dt class="label"><?php esc_html_e( 'Reviews', 'ffstore' ); ?></dt>
			<dd>
				<span class="stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: rating */ __( 'Store rating %s out of 5', 'ffstore' ), $ffs_rating ) ); ?>">
					<?php for ( $ffs_s = 1; $ffs_s <= 5; $ffs_s++ ) : ?>
						<span class="<?php echo $ffs_s <= round( $ffs_rating ) ? 'is-on' : ''; ?>"><?php ffstore_icon( 'star', 11 ); ?></span>
					<?php endfor; ?>
				</span>
			</dd>
		</div>
	<?php endif; ?>

	<div class="pp-spec pp-spec--row">
		<dt class="label"><?php esc_html_e( 'Price', 'ffstore' ); ?></dt>
		<dd class="pp-spec__price price"><?php echo wp_kses_post( $ffs_product->get_price_html() ); ?></dd>
	</div>

	<div class="pp-spec">
		<dt class="label"><?php esc_html_e( 'Status', 'ffstore' ); ?></dt>
		<dd class="pp-spec__status">
			<?php if ( $ffs_sold ) : ?>
				<span class="pp-status"><span class="pp-dot pp-dot--ink"></span><?php esc_html_e( 'Sold', 'ffstore' ); ?></span>
			<?php else : ?>
				<span class="pp-status"><span class="pp-dot pp-dot--blue"></span><?php esc_html_e( 'Available', 'ffstore' ); ?></span>
				<span class="pp-status"><span class="pp-dot pp-dot--orange"></span><?php esc_html_e( 'Instant delivery', 'ffstore' ); ?></span>
			<?php endif; ?>
		</dd>
	</div>
</dl>
