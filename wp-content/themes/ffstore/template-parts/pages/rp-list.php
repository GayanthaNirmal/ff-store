<?php
/**
 * Reviews page: the review grid. On the classic page, $args['after'] holds
 * the page's own editor content, printed under the reviews.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f     = ffstore_section_values( 'rp-list', $args ?? null );
$ffs_first = ffstore_reviews_page( 1, 9 );
?>
	<section class="rp-list container" aria-label="<?php esc_attr_e( 'All reviews', 'ffstore' ); ?>">
		<?php if ( $ffs_first['items'] ) : ?>
			<div class="rp-grid" data-rp-grid data-page="1" data-pages="<?php echo esc_attr( (string) $ffs_first['pages'] ); ?>">
				<?php foreach ( $ffs_first['items'] as $ffs_review ) : ?>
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
						<?php if ( $ffs_review['reply'] ) : ?>
							<div class="review-card__reply"><strong><?php esc_html_e( 'Store reply', 'ffstore' ); ?></strong> <?php echo esc_html( $ffs_review['reply'] ); ?></div>
						<?php endif; ?>
						<figcaption class="review-card__name"><?php echo esc_html( $ffs_review['name'] ); ?></figcaption>
					</figure>
				<?php endforeach; ?>
			</div>
			<?php if ( $ffs_first['pages'] > 1 ) : ?>
				<div class="rp-more"><button class="btn btn--outline" type="button" data-rp-more><?php echo esc_html( $ffs_f['more'] ); ?></button></div>
			<?php endif; ?>
		<?php else : ?>
			<p class="rp-empty muted"><?php echo esc_html( $ffs_f['empty'] ); ?></p>
		<?php endif; ?>

		<?php
		if ( isset( $args['after'] ) && is_callable( $args['after'] ) ) {
			call_user_func( $args['after'] );
		}
		?>
	</section>
