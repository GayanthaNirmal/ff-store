<?php
/**
 * How it works page: top.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hp-hero', $args ?? null );
?>
	<section class="hp-hero container">
		<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<h1 class="display hp-hero__title">
			<span data-split><?php echo esc_html( $ffs_f['title_1'] ); ?></span>
			<span class="media-pill" data-pill><img src="<?php echo esc_url( $ffs_f['img'] ); ?>" alt="" width="200" height="140"></span>
			<br><span data-split><?php echo esc_html( $ffs_f['title_2'] ); ?></span>
		</h1>
		<p class="hp-hero__sub"><?php echo esc_html( $ffs_f['sub'] ); ?></p>
		<div class="hp-hero__chips">
			<?php foreach ( $ffs_f['chips'] as $ffs_chip ) : ?>
			<span class="chip"><?php ffstore_icon( (string) $ffs_chip['icon'], 12 ); ?> <?php echo esc_html( (string) $ffs_chip['text'] ); ?></span>
			<?php endforeach; ?>
		</div>
	</section>
