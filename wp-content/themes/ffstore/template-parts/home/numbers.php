<?php
/**
 * Home: the numbers behind the store.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'numbers', $args ?? null );

$ffs_sold      = (int) $ffs_f['sold'];
$ffs_rating    = (string) $ffs_f['rating'];
$ffs_countries = (int) $ffs_f['countries'];
$ffs_delivery  = (int) $ffs_f['delivery'];
$ffs_live      = ffstore_available_count();
?>
<section class="numbers container" aria-labelledby="numbers-title">
	<h2 class="display numbers__title" id="numbers-title" data-reveal>
		<?php echo ffstore_br( $ffs_f['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?>
	</h2>

	<div class="numbers__board framed">
		<?php ffstore_corners(); ?>
		<div class="stat stat--big" data-reveal>
			<span class="stat__value display"><span data-count="<?php echo esc_attr( (string) $ffs_sold ); ?>"><?php echo esc_html( number_format_i18n( $ffs_sold ) ); ?></span>+</span>
			<span class="stat__label"><?php echo esc_html( $ffs_f['sold_label'] ); ?></span>
		</div>
		<div class="stat stat--dark" data-reveal>
			<span class="stat__value display"><?php echo esc_html( $ffs_rating ); ?><?php ffstore_icon( 'star', 26 ); ?></span>
			<span class="stat__label"><?php echo esc_html( $ffs_f['rating_label'] ); ?></span>
		</div>
		<div class="stat" data-reveal>
			<span class="stat__value display"><span data-count="<?php echo esc_attr( (string) $ffs_countries ); ?>"><?php echo esc_html( (string) $ffs_countries ); ?></span>+</span>
			<span class="stat__label"><?php echo esc_html( $ffs_f['countries_label'] ); ?></span>
		</div>
		<div class="stat" data-reveal>
			<span class="stat__value display">&lt;<span data-count="<?php echo esc_attr( (string) $ffs_delivery ); ?>"><?php echo esc_html( (string) $ffs_delivery ); ?></span><small>MIN</small></span>
			<span class="stat__label"><?php echo esc_html( $ffs_f['delivery_label'] ); ?></span>
		</div>
		<div class="stat" data-reveal>
			<span class="stat__value display"><span data-count="<?php echo esc_attr( (string) $ffs_live ); ?>"><?php echo esc_html( (string) $ffs_live ); ?></span></span>
			<span class="stat__label"><?php echo esc_html( $ffs_f['live_label'] ); ?></span>
		</div>
		<div class="numbers__bar">
			<span class="dot-text"><?php echo esc_html( $ffs_f['bar_text'] ); ?></span>
			<span class="label"><?php echo esc_html( $ffs_f['bar_label'] ); ?></span>
		</div>
	</div>
</section>
