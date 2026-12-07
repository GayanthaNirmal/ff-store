<?php
/**
 * How it works page: steps.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hp-steps', $args ?? null );
?>
	<section class="hp-steps container" aria-label="<?php esc_attr_e( 'Steps', 'ffstore' ); ?>">
		<?php foreach ( $ffs_f['steps'] as $ffs_i => $ffs_step ) : ?>
			<article class="hp-step<?php echo $ffs_i % 2 ? ' hp-step--flip' : ''; ?>">
				<div class="hp-step__text" data-reveal>
					<span class="dot-text hp-step__num"><?php echo esc_html( str_pad( (string) ( $ffs_i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h2 class="display hp-step__title"><?php echo esc_html( (string) $ffs_step['title'] ); ?></h2>
					<p><?php echo esc_html( (string) $ffs_step['text'] ); ?></p>
					<ul class="hp-step__list">
						<?php foreach ( ffstore_lines( $ffs_step['list'] ) as $ffs_li ) : ?>
							<li><?php ffstore_icon( 'check', 14 ); ?> <?php echo esc_html( $ffs_li ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<figure class="hp-step__media" data-parallax="<?php echo esc_attr( $ffs_i % 2 ? '-0.04' : '0.04' ); ?>">
					<img src="<?php echo esc_url( (string) $ffs_step['img'] ); ?>" alt="" loading="lazy" width="600" height="700">
				</figure>
			</article>
		<?php endforeach; ?>
	</section>
