<?php
/**
 * How it works page: what you get.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hp-get', $args ?? null );
?>
	<section class="hp-get container" aria-labelledby="hp-get-title">
		<h2 class="display hp-section-title" id="hp-get-title" data-reveal><?php echo esc_html( $ffs_f['title'] ); ?></h2>
		<div class="hp-get__grid">
			<?php foreach ( $ffs_f['items'] as $ffs_item ) : ?>
				<div class="hp-get__card" data-reveal>
					<span class="hp-get__icon"><?php ffstore_icon( (string) $ffs_item['icon'], 18 ); ?></span>
					<h3><?php echo esc_html( (string) $ffs_item['title'] ); ?></h3>
					<p><?php echo esc_html( (string) $ffs_item['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
