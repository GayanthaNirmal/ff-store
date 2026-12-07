<?php
/**
 * Home: image strip (5 images, staggered heights, parallax).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'strip', $args ?? null );

$ffs_strip = (array) apply_filters(
	'ffstore_home_strip_images',
	array(
		array( $ffs_f['img_1'], '0.06' ),
		array( $ffs_f['img_2'], '-0.04' ),
		array( $ffs_f['img_3'], '0.08' ),
		array( $ffs_f['img_4'], '-0.06' ),
		array( $ffs_f['img_5'], '0.05' ),
	)
);
?>
<section class="strip container" aria-hidden="true">
	<?php foreach ( $ffs_strip as $ffs_i => $ffs_img ) : ?>
		<figure class="strip__item strip__item--<?php echo esc_attr( (string) ( $ffs_i + 1 ) ); ?>" data-parallax="<?php echo esc_attr( $ffs_img[1] ); ?>">
			<img src="<?php echo esc_url( (string) $ffs_img[0] ); ?>" alt="" loading="<?php echo 0 === $ffs_i ? 'eager' : 'lazy'; ?>" decoding="async" width="400" height="560">
		</figure>
	<?php endforeach; ?>
</section>
