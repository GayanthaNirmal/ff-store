<?php
/**
 * Home: hero.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hero', $args ?? null );
?>
<section class="hero" aria-labelledby="hero-title">
	<div class="hero__side hero__side--left" aria-hidden="true"><span class="plus plus--r"><?php ffstore_icon( 'plus', 14 ); ?></span></div>

	<div class="hero__center framed">
		<?php ffstore_corners(); ?>
		<p class="dot-text hero__dot" aria-hidden="true" data-hero-dot><?php echo esc_html( $ffs_f['dot'] ); ?></p>

		<h1 class="display hero__title" id="hero-title">
			<span class="hero__line">
				<span data-split><?php echo esc_html( $ffs_f['word_1'] ); ?></span>
				<span class="media-pill" data-pill>
					<video class="media-pill__video" autoplay muted loop playsinline preload="metadata"
						poster="<?php echo esc_url( FFSTORE_URI . '/assets/video/hero-loop-poster.webp' ); ?>" aria-hidden="true">
						<source src="<?php echo esc_url( FFSTORE_URI . '/assets/video/hero-loop.mp4' ); ?>" type="video/mp4">
					</video>
				</span>
				<span data-split><?php echo esc_html( $ffs_f['word_2'] ); ?></span>
			</span>
			<span class="hero__line"><span data-split><?php echo esc_html( $ffs_f['word_3'] ); ?></span></span>
		</h1>

		<p class="hero__sub label" data-hero-sub>
			<span><?php echo esc_html( $ffs_f['sub_left'] ); ?></span>
			<span class="hero__diamond"><?php ffstore_icon( 'diamond', 22 ); ?></span>
			<span><?php echo esc_html( $ffs_f['sub_right'] ); ?></span>
		</p>
	</div>

	<div class="hero__side hero__side--right" aria-hidden="true"><span class="plus plus--l"><?php ffstore_icon( 'plus', 14 ); ?></span></div>
</section>
