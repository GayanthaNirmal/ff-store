<?php
/**
 * Header for WooCommerce pages: step bar (cart → checkout → done) and title.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_head = ffstore_wc_page_head();
?>
<header class="wc-head">
	<?php if ( $ffs_head['step'] ) : ?>
		<ol class="wc-steps" aria-label="<?php esc_attr_e( 'Checkout progress', 'ffstore' ); ?>">
			<?php
			$ffs_steps = array(
				1 => array( __( 'Cart', 'ffstore' ), wc_get_cart_url() ),
				2 => array( __( 'Checkout', 'ffstore' ), wc_get_checkout_url() ),
				3 => array( __( 'Get your login', 'ffstore' ), '' ),
			);
			foreach ( $ffs_steps as $ffs_n => $ffs_step ) :
				$ffs_state = $ffs_n < $ffs_head['step'] ? 'is-done' : ( $ffs_n === $ffs_head['step'] ? 'is-current' : '' );
				?>
				<li class="wc-steps__item <?php echo esc_attr( $ffs_state ); ?>"<?php echo $ffs_n === $ffs_head['step'] ? ' aria-current="step"' : ''; ?>>
					<span class="wc-steps__num"><?php echo esc_html( str_pad( (string) $ffs_n, 2, '0', STR_PAD_LEFT ) ); ?></span>
					<?php if ( $ffs_step[1] && $ffs_n < $ffs_head['step'] ) : ?>
						<a href="<?php echo esc_url( $ffs_step[1] ); ?>"><?php echo esc_html( $ffs_step[0] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $ffs_step[0] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php else : ?>
		<span class="label wc-head__kicker"><?php echo esc_html( $ffs_head['kicker'] ); ?></span>
	<?php endif; ?>

	<h1 class="display wc-head__title"><span data-split><?php echo esc_html( $ffs_head['title'] ); ?></span></h1>
	<?php if ( $ffs_head['sub'] ) : ?>
		<p class="wc-head__sub"><?php echo esc_html( $ffs_head['sub'] ); ?></p>
	<?php endif; ?>
</header>
