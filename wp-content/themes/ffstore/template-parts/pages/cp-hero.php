<?php
/**
 * Contact page: top.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'cp-hero', $args ?? null );
?>
	<section class="cp-hero container">
		<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<h1 class="display cp-hero__title">
			<span data-split><?php echo esc_html( $ffs_f['title_1'] ); ?></span>
			<span class="media-pill" data-pill><img src="<?php echo esc_url( $ffs_f['img'] ); ?>" alt="" width="200" height="140"></span>
			<span data-split><?php echo esc_html( $ffs_f['title_2'] ); ?></span>
		</h1>
		<p class="cp-hero__sub"><?php echo esc_html( $ffs_f['sub'] ); ?></p>
		<p class="cp-hero__status label"><span class="cp-dot" aria-hidden="true"></span><?php echo esc_html( $ffs_f['status'] ); ?></p>
	</section>
