<?php
/**
 * Home: what our players say (approved store reviews, no dates).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'reviews', $args ?? null );

$ffs_reviews = ffstore_get_store_reviews( 9 );
?>
<section class="reviews container" id="reviews" aria-labelledby="reviews-title">
	<div class="reviews__head">
		<h2 class="display reviews__title" id="reviews-title" data-reveal><?php echo ffstore_br( $ffs_f['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></h2>
		<?php if ( count( $ffs_reviews ) > 3 ) : ?>
			<div class="reviews__nav">
				<button class="circle-btn circle-btn--sm" type="button" data-reviews-prev><?php ffstore_icon( 'arrow-left', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous reviews', 'ffstore' ); ?></span></button>
				<button class="circle-btn circle-btn--sm" type="button" data-reviews-next><?php ffstore_icon( 'arrow-right', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next reviews', 'ffstore' ); ?></span></button>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $ffs_reviews ) : ?>
		<div class="reviews__track" data-reviews-track tabindex="0" aria-label="<?php esc_attr_e( 'Customer reviews', 'ffstore' ); ?>">
			<?php foreach ( $ffs_reviews as $ffs_review ) : ?>
				<figure class="review-card" data-reveal>
					<div class="review-card__top">
						<span class="avatar" aria-hidden="true"><?php echo esc_html( ffstore_initials( $ffs_review['name'] ) ); ?></span>
						<span class="stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rating */ __( '%d out of 5 stars', 'ffstore' ), $ffs_review['rating'] ) ); ?>">
							<?php for ( $ffs_s = 1; $ffs_s <= 5; $ffs_s++ ) : ?>
								<span class="<?php echo $ffs_s <= $ffs_review['rating'] ? 'is-on' : ''; ?>"><?php ffstore_icon( 'star', 12 ); ?></span>
							<?php endfor; ?>
						</span>
						<?php if ( $ffs_review['verified'] ) : ?>
							<span class="chip chip--sm"><?php esc_html_e( 'Verified buyer', 'ffstore' ); ?></span>
						<?php endif; ?>
					</div>
					<blockquote class="review-card__text"><?php echo esc_html( $ffs_review['text'] ); ?></blockquote>
					<figcaption class="review-card__name"><?php echo esc_html( $ffs_review['name'] ); ?></figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="muted"><?php echo esc_html( $ffs_f['empty'] ); ?></p>
	<?php endif; ?>
</section>
