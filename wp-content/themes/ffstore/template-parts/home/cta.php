<?php
/**
 * Home: dark call-to-action bar.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'cta', $args ?? null );
?>
<section class="cta-bar container" aria-labelledby="cta-title">
	<div class="cta-bar__inner" data-reveal>
		<div>
			<h2 class="display cta-bar__title" id="cta-title"><?php echo esc_html( $ffs_f['title'] ); ?></h2>
			<p class="small"><?php echo esc_html( $ffs_f['text'] ); ?></p>
		</div>
		<a class="btn btn--light" href="<?php echo esc_url( $ffs_f['button_url'] ); ?>"><?php echo esc_html( $ffs_f['button_text'] ); ?> <?php ffstore_icon( 'arrow-right', 14 ); ?></a>
	</div>
</section>
