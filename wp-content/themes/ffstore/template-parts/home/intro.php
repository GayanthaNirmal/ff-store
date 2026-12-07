<?php
/**
 * Home: intro row (quick filters, statement, latest drop).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'intro', $args ?? null );

$ffs_latest = ffstore_get_home_products( 1 );
$ffs_latest = $ffs_latest ? $ffs_latest[0] : null;

?>
<section class="intro container" data-reveal-group>
	<div class="intro__tags">
		<?php foreach ( $ffs_f['tags'] as $ffs_tag ) : ?>
			<a class="tag" href="<?php echo esc_url( (string) $ffs_tag['url'] ); ?>" data-reveal>
				<?php ffstore_icon( (string) $ffs_tag['icon'], 13 ); ?>
				<?php echo esc_html( (string) $ffs_tag['text'] ); ?>
			</a>
		<?php endforeach; ?>
	</div>

	<div class="intro__text" data-reveal>
		<span class="label"><?php echo esc_html( $ffs_f['label'] ); ?></span>
		<p><?php echo esc_html( $ffs_f['text'] ); ?></p>
	</div>

	<?php if ( $ffs_latest ) : ?>
		<a class="latest-card" href="<?php echo esc_url( $ffs_latest->get_permalink() ); ?>" data-reveal>
			<span class="latest-card__thumb">
				<?php echo $ffs_latest->get_image( 'ffstore-thumb', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
			</span>
			<span class="latest-card__body">
				<span class="latest-card__title"><?php echo esc_html( $ffs_f['latest_title'] ); ?></span>
				<span class="latest-card__text"><?php echo esc_html( $ffs_latest->get_name() ); ?></span>
			</span>
		</a>
	<?php else : ?>
		<a class="latest-card" href="<?php echo esc_url( ffstore_shop_url() ); ?>" data-reveal>
			<span class="latest-card__thumb"><img src="<?php echo esc_url( ffstore_img( 'home/ff-12.webp' ) ); ?>" alt="" width="64" height="64" loading="lazy"></span>
			<span class="latest-card__body">
				<span class="latest-card__title"><?php echo esc_html( $ffs_f['latest_title'] ); ?></span>
				<span class="latest-card__text"><?php echo esc_html( $ffs_f['latest_empty'] ); ?></span>
			</span>
		</a>
	<?php endif; ?>
</section>
