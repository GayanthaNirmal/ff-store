<?php
/**
 * Home: giant brand name with an inline image.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'brand', $args ?? null );

$ffs_words = preg_split( '/\s+/', trim( (string) $ffs_f['text'] ) );
$ffs_words = is_array( $ffs_words ) && $ffs_words ? $ffs_words : array( 'FF', 'STORE' );
$ffs_first = array_shift( $ffs_words );
$ffs_rest  = implode( ' ', $ffs_words );
?>
<section class="brand-giant container" aria-hidden="true">
	<p class="display brand-giant__text">
		<span data-split><?php echo esc_html( $ffs_first ); ?></span>
		<span class="media-pill media-pill--img" data-pill><img src="<?php echo esc_url( $ffs_f['img'] ); ?>" alt="" loading="lazy" width="200" height="200"></span>
		<?php if ( '' !== $ffs_rest ) : ?>
			<span data-split><?php echo esc_html( $ffs_rest ); ?></span>
		<?php endif; ?>
	</p>
	<p class="brand-giant__sub small"><?php echo esc_html( $ffs_f['sub'] ); ?></p>
</section>
