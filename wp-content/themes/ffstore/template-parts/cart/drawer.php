<?php
/**
 * Side cart drawer shell. The body is WooCommerce's mini-cart, which
 * WooCommerce re-renders through the `div.widget_shopping_cart_content` fragment.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="cart-drawer" id="cart-drawer" hidden data-cart-drawer role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" data-lenis-prevent>
	<div class="cart-drawer__backdrop" data-cart-close></div>

	<aside class="cart-drawer__panel">
		<header class="cart-drawer__head">
			<h2 class="cart-drawer__title" id="cart-drawer-title">
				<?php esc_html_e( 'Shopping Cart.', 'ffstore' ); ?>
				<span class="cart-drawer__count">(<?php echo esc_html( (string) ffstore_cart_count() ); ?>)</span>
			</h2>
			<button class="cart-drawer__close" type="button" data-cart-close>
				<?php ffstore_icon( 'close', 18 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close cart', 'ffstore' ); ?></span>
			</button>
		</header>

		<div class="cart-drawer__labels" aria-hidden="true">
			<span><?php esc_html_e( 'Account', 'ffstore' ); ?></span>
			<span><?php esc_html_e( 'Total Price', 'ffstore' ); ?></span>
		</div>

		<div class="cart-drawer__body">
			<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
		</div>

		<footer class="cart-drawer__foot">
			<button class="cart-drawer__continue" type="button" data-cart-close>
				<?php ffstore_icon( 'arrow-left', 14 ); ?>
				<?php esc_html_e( 'Continue Shopping', 'ffstore' ); ?>
			</button>
		</footer>
	</aside>
</div>
