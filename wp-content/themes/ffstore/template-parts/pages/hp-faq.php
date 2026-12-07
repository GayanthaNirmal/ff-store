<?php
/**
 * How it works page: questions. On the classic page, $args['after'] holds
 * the page's own editor content, printed under the questions.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f = ffstore_section_values( 'hp-faq', $args ?? null );
?>
	<section class="hp-faq container" aria-labelledby="hp-faq-title">
		<h2 class="display hp-section-title" id="hp-faq-title" data-reveal><?php echo esc_html( $ffs_f['title'] ); ?></h2>
		<div class="hp-faq__list">
			<?php foreach ( $ffs_f['items'] as $ffs_q ) : ?>
				<details class="hp-faq__item">
					<summary><?php echo esc_html( (string) $ffs_q['q'] ); ?><span class="hp-faq__icon" aria-hidden="true"><?php ffstore_icon( 'plus', 16 ); ?></span></summary>
					<p><?php echo esc_html( (string) $ffs_q['a'] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>

		<?php
		if ( isset( $args['after'] ) && is_callable( $args['after'] ) ) {
			call_user_func( $args['after'] );
		}
		?>
	</section>
