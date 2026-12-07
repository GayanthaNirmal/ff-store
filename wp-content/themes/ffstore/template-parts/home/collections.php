<?php
/**
 * Home: collections (three entry points into the shop).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'collections', $args ?? null );

?>
<section class="collections container" aria-label="<?php esc_attr_e( 'Collections', 'ffstore' ); ?>">
	<?php foreach ( $ffs_f['items'] as $ffs_col ) : ?>
		<a class="collection" href="<?php echo esc_url( (string) $ffs_col['url'] ); ?>" data-reveal>
			<span class="collection__media"><img src="<?php echo esc_url( (string) $ffs_col['img'] ); ?>" alt="" loading="lazy" width="300" height="200"></span>
			<span class="collection__title"><?php echo esc_html( (string) $ffs_col['title'] ); ?></span>
			<span class="collection__tags">
				<?php foreach ( ffstore_tags( $ffs_col['tags'] ) as $ffs_tag ) : ?>
					<span class="chip chip--sm"><?php echo esc_html( $ffs_tag ); ?></span>
				<?php endforeach; ?>
			</span>
		</a>
	<?php endforeach; ?>
</section>
