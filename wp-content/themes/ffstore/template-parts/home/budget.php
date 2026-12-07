<?php
/**
 * Home: process strip + shop by budget (pricing-style cards).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'budget', $args ?? null );

$ffs_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ) : '$';
?>
<section class="process container" aria-label="<?php esc_attr_e( 'Our promise', 'ffstore' ); ?>">
	<h2 class="display process__title" data-reveal><?php echo ffstore_br( $ffs_f['promise_title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per line. ?></h2>
	<div class="process__cols">
		<?php foreach ( $ffs_f['promise_cols'] as $ffs_col ) : ?>
		<p class="small" data-reveal><strong><?php echo esc_html( (string) $ffs_col['title'] ); ?></strong><br><?php echo esc_html( (string) $ffs_col['text'] ); ?></p>
		<?php endforeach; ?>
	</div>
	<a class="btn btn--outline btn--sm" href="<?php echo esc_url( $ffs_f['promise_url'] ); ?>"><?php echo esc_html( $ffs_f['promise_btn'] ); ?></a>
</section>

<section class="budget container" aria-labelledby="budget-title">
	<h2 class="display budget__title" id="budget-title" data-reveal><?php echo esc_html( $ffs_f['budget_title'] ); ?></h2>
	<div class="budget__grid">
		<?php foreach ( $ffs_f['plans'] as $ffs_plan ) : ?>
			<article class="plan<?php echo $ffs_plan['dark'] ? ' plan--dark' : ''; ?>" data-reveal>
				<div class="plan__head">
					<span class="chip"><?php echo esc_html( (string) $ffs_plan['chip'] ); ?></span>
					<span class="label"><?php echo esc_html( (string) $ffs_plan['note'] ); ?></span>
				</div>
				<h3 class="plan__title"><?php echo esc_html( (string) $ffs_plan['title'] ); ?></h3>
				<p class="plan__price display"><small><?php esc_html_e( 'from', 'ffstore' ); ?></small> <?php echo esc_html( $ffs_symbol . $ffs_plan['from'] ); ?></p>
				<ul class="plan__list">
					<?php foreach ( ffstore_lines( $ffs_plan['list'] ) as $ffs_item ) : ?>
						<li><?php ffstore_icon( 'check', 14 ); ?><?php echo esc_html( $ffs_item ); ?></li>
					<?php endforeach; ?>
				</ul>
				<a class="btn <?php echo $ffs_plan['dark'] ? 'btn--light' : 'btn--dark'; ?>" href="<?php echo esc_url( (string) $ffs_plan['url'] ); ?>">
					<?php echo esc_html( (string) $ffs_plan['button_text'] ); ?> <?php ffstore_icon( 'arrow-right', 14 ); ?>
				</a>
			</article>
		<?php endforeach; ?>
	</div>
</section>
