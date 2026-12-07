<?php
/**
 * Home: trust icon row.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'trust', $args ?? null );

?>
<section class="trust container">
	<ul class="trust__list">
		<?php foreach ( $ffs_f['items'] as $ffs_item ) : ?>
			<li class="trust__item" title="<?php echo esc_attr( (string) $ffs_item['text'] ); ?>" data-reveal>
				<?php ffstore_icon( (string) $ffs_item['icon'], 22 ); ?>
				<span class="screen-reader-text"><?php echo esc_html( (string) $ffs_item['text'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
