<?php
/**
 * Home: floating badge cards over giant dotted brand text.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'badges', $args ?? null );
?>
<section class="badges" aria-label="<?php esc_attr_e( 'Why buy from us', 'ffstore' ); ?>" data-badges>
	<p class="dot-text badges__giant" aria-hidden="true"><?php echo esc_html( $ffs_f['giant'] ); ?></p>

	<div class="badges__stack">
		<div class="badge-card badge-card--dark" data-badge="-8">
			<span class="badge-card__icon"><?php ffstore_icon( 'bolt', 18 ); ?></span>
			<span class="display badge-card__title"><?php echo ffstore_br( $ffs_f['card_1'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></span>
		</div>
		<div class="badge-card badge-card--img" data-badge="4">
			<img src="<?php echo esc_url( $ffs_f['img_2'] ); ?>" alt="" loading="lazy" width="200" height="280">
			<span class="display badge-card__title"><?php echo ffstore_br( $ffs_f['card_2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></span>
		</div>
		<div class="badge-card badge-card--dark" data-badge="10">
			<span class="badge-card__icon"><?php ffstore_icon( 'shield', 18 ); ?></span>
			<span class="display badge-card__title"><?php echo ffstore_br( $ffs_f['card_3'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></span>
		</div>
		<div class="badge-card badge-card--light" data-badge="-4">
			<span class="badge-card__icon"><?php ffstore_icon( 'card', 18 ); ?></span>
			<span class="display badge-card__title"><?php echo ffstore_br( $ffs_f['card_4'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></span>
		</div>
	</div>
</section>
