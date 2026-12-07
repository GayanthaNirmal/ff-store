<?php
/**
 * Reviews page: top with the rating summary.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'rp-hero', $args ?? null );
?>
	<section class="rp-hero container">
		<div class="rp-hero__text">
			<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
			<h1 class="display rp-hero__title"><span data-split><?php echo esc_html( $ffs_f['title'] ); ?></span></h1>
			<p class="rp-hero__sub"><?php echo esc_html( $ffs_f['sub'] ); ?></p>
			<button class="btn btn--dark" type="button" data-rv-open="write">
				<?php ffstore_icon( 'chat', 14 ); ?> <?php echo esc_html( $ffs_f['button_text'] ); ?>
			</button>
		</div>
		<div class="rp-hero__summary framed">
			<?php ffstore_corners(); ?>
			<?php get_template_part( 'template-parts/reviews/summary', null, array( 'summary' => ffstore_reviews_summary() ) ); ?>
		</div>
	</section>
