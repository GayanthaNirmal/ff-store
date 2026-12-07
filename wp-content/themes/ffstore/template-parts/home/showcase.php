<?php
/**
 * Home: accounts showcase (latest available accounts).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'showcase', $args ?? null );

$ffs_products = ffstore_get_home_products( max( 1, min( 24, (int) $ffs_f['count'] ) ) );
?>
<section class="showcase" id="accounts" aria-labelledby="showcase-title">
	<header class="section-head container">
		<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<h2 class="display section-head__title" id="showcase-title">
			<span class="plus plus--inline" aria-hidden="true"><?php ffstore_icon( 'plus', 14 ); ?></span>
			<span data-split><?php echo esc_html( $ffs_f['title'] ); ?></span>
			<span class="plus plus--inline" aria-hidden="true"><?php ffstore_icon( 'plus', 14 ); ?></span>
		</h2>
		<p class="dot-text section-head__dots" aria-hidden="true"><?php echo esc_html( $ffs_f['dots'] ); ?></p>
	</header>

	<?php if ( $ffs_products ) : ?>
		<div class="showcase__grid container">
			<?php foreach ( $ffs_products as $ffs_product ) : ?>
				<?php get_template_part( 'template-parts/product/card-large', null, array( 'product' => $ffs_product ) ); ?>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="showcase__empty container muted"><?php echo esc_html( $ffs_f['empty'] ); ?></p>
	<?php endif; ?>

	<div class="showcase__more container">
		<a class="btn btn--dark" href="<?php echo esc_url( $ffs_f['button_url'] ); ?>">
			<span class="btn__dot" aria-hidden="true"></span>
			<?php echo esc_html( $ffs_f['button_text'] ); ?>
		</a>
	</div>
</section>
