<?php
/**
 * Home: about block.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'about', $args ?? null );

$ffs_social = ffstore_social_links();
?>
<section class="about" aria-labelledby="about-title">
	<div class="about__side" aria-hidden="true"></div>
	<div class="about__center framed">
		<?php ffstore_corners(); ?>
		<span class="label-box" id="about-title"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<p class="about__text" data-split-lines><?php echo esc_html( $ffs_f['text'] ); ?></p>
		<div class="about__social label">
			<span><?php echo esc_html( $ffs_f['social'] ); ?> +</span>
			<?php foreach ( $ffs_social as $ffs_link ) : ?>
				<a href="<?php echo esc_url( $ffs_link['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $ffs_link['label'] ); ?>"><?php ffstore_icon( $ffs_link['icon'], 14 ); ?></a>
			<?php endforeach; ?>
			<?php if ( ! $ffs_social ) : ?>
				<?php ffstore_icon( 'chat', 14 ); ?><?php ffstore_icon( 'globe', 14 ); ?><?php ffstore_icon( 'mail', 14 ); ?>
			<?php endif; ?>
		</div>
	</div>
	<div class="about__side" aria-hidden="true"></div>
</section>
