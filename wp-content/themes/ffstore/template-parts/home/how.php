<?php
/**
 * Home: how it works (dark section).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'how', $args ?? null );

?>
<section class="how" id="how" aria-labelledby="how-title">
	<div class="how__inner">
		<span class="label how__label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<h2 class="display how__title" id="how-title"><?php echo implode( '<br>', array_map( static function ( $ffs_line ) { return '<span data-split>' . esc_html( $ffs_line ) . '</span>'; }, ffstore_lines( $ffs_f['title'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></h2>

		<?php foreach ( $ffs_f['steps'] as $ffs_i => $ffs_step ) : ?>
			<article class="how-card how-card--<?php echo esc_attr( (string) ( $ffs_i + 1 ) ); ?>" data-how-card>
				<span class="label"><?php echo esc_html( sprintf( /* translators: %s: step number */ __( 'Step %s', 'ffstore' ), str_pad( (string) ( $ffs_i + 1 ), 2, '0', STR_PAD_LEFT ) ) ); ?></span>
				<h3 class="display how-card__title"><?php echo esc_html( (string) $ffs_step['title'] ); ?></h3>
				<p class="how-card__text"><?php echo esc_html( (string) $ffs_step['text'] ); ?></p>
				<span class="how-card__tags">
					<?php foreach ( ffstore_tags( $ffs_step['tags'] ) as $ffs_tag ) : ?>
						<span class="chip chip--dark"><?php echo esc_html( $ffs_tag ); ?></span>
					<?php endforeach; ?>
				</span>
			</article>
		<?php endforeach; ?>
	</div>
</section>
