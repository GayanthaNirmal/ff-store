<?php
/**
 * Home: big statement with inline video ("the most accounts sold").
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'statement', $args ?? null );
?>
<section class="statement container" aria-labelledby="statement-title">
	<h2 class="display statement__title" id="statement-title">
		<span data-split><?php echo esc_html( $ffs_f['title_1'] ); ?></span>
		<span class="media-pill media-pill--wide" data-pill>
			<video class="media-pill__video" muted loop playsinline preload="none"
				poster="<?php echo esc_url( FFSTORE_URI . '/assets/video/hero-loop-poster.webp' ); ?>" aria-hidden="true" data-lazy-video>
				<source data-src="<?php echo esc_url( FFSTORE_URI . '/assets/video/hero-loop.mp4' ); ?>" type="video/mp4">
			</video>
		</span>
		<span data-split><?php echo esc_html( $ffs_f['title_2'] ); ?></span><?php foreach ( ffstore_lines( $ffs_f['title_rest'] ) as $ffs_line ) : ?><br>
		<span data-split><?php echo esc_html( $ffs_line ); ?></span><?php endforeach; ?>
	</h2>

	<div class="statement__foot">
		<span class="statement__paren" aria-hidden="true">*(</span>
		<p class="small" data-reveal><?php echo esc_html( $ffs_f['text'] ); ?></p>
		<span class="statement__paren" aria-hidden="true">)</span>
	</div>
	<div class="statement__cta">
		<a class="btn btn--dark btn--sm" href="<?php echo esc_url( $ffs_f['button_url'] ); ?>"><span class="btn__dot" aria-hidden="true"></span><?php echo esc_html( $ffs_f['button_text'] ); ?></a>
	</div>
</section>
