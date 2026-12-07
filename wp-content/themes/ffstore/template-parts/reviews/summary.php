<?php
/**
 * Rating summary: average, stars, count, 5→1 breakdown.
 *
 * @package ffstore
 *
 * @var array{summary: array{avg:float,count:int,breakdown:array<int,int>}} $args
 */

defined( 'ABSPATH' ) || exit;

$ffs_s   = $args['summary'] ?? ffstore_reviews_summary();
$ffs_max = max( 1, max( $ffs_s['breakdown'] ) );
$ffs_cnt = (int) $ffs_s['count'];
?>
<section class="rv-summary" aria-label="<?php esc_attr_e( 'Rating summary', 'ffstore' ); ?>">
	<div class="rv-summary__score">
		<span class="rv-summary__avg display"><?php echo esc_html( $ffs_s['count'] ? number_format_i18n( $ffs_s['avg'], 1 ) : '0.0' ); ?></span>
		<span class="stars rv-summary__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: average rating */ __( '%s out of 5 stars', 'ffstore' ), number_format_i18n( $ffs_s['avg'], 1 ) ) ); ?>">
			<?php for ( $ffs_i = 1; $ffs_i <= 5; $ffs_i++ ) : ?>
				<span class="<?php echo $ffs_i <= round( $ffs_s['avg'] ) ? 'is-on' : ''; ?>"><?php ffstore_icon( 'star', 14 ); ?></span>
			<?php endfor; ?>
		</span>
		<span class="rv-summary__count"><?php echo esc_html( sprintf( /* translators: %s: number of reviews */ _n( 'Based on %s review', 'Based on %s reviews', $ffs_cnt, 'ffstore' ), number_format_i18n( $ffs_cnt ) ) ); ?></span>
	</div>
	<ul class="rv-bars">
		<?php foreach ( $ffs_s['breakdown'] as $ffs_star => $ffs_n ) : ?>
			<li>
				<span class="rv-bars__label"><?php echo esc_html( (string) $ffs_star ); ?> <?php ffstore_icon( 'star', 10 ); ?></span>
				<span class="rv-bars__track"><span class="rv-bars__fill" style="width: <?php echo esc_attr( (string) round( $ffs_n / $ffs_max * 100 ) ); ?>%"></span></span>
				<span class="rv-bars__n"><?php echo esc_html( number_format_i18n( $ffs_n ) ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
