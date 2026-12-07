<?php
/**
 * How it works page: is it safe.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hp-safe', $args ?? null );
?>
	<section class="hp-safe" aria-labelledby="hp-safe-title">
		<div class="hp-safe__inner">
			<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
			<h2 class="display hp-safe__title" id="hp-safe-title"><span data-split><?php echo esc_html( $ffs_f['title'] ); ?></span></h2>
			<div class="hp-safe__cols">
				<?php foreach ( $ffs_f['cols'] as $ffs_col ) : ?>
				<div data-reveal><h3><?php echo esc_html( (string) $ffs_col['title'] ); ?></h3><p><?php echo esc_html( (string) $ffs_col['text'] ); ?></p></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
