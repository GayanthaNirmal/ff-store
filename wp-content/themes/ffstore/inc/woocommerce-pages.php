<?php
/**
 * WooCommerce pages created on install (Cart, Checkout, My Account).
 *
 * Works with both kinds of page WooCommerce can create:
 * - Cart / Checkout blocks (default for new stores),
 * - classic shortcodes ([woocommerce_cart], [woocommerce_checkout], [woocommerce_my_account]).
 * No WooCommerce template overrides: layout comes from page.php + CSS,
 * extra content from WooCommerce hooks.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Is this a WooCommerce cart / checkout / account page?
 */
function ffstore_is_wc_page(): bool {
	return is_cart() || is_checkout() || is_account_page();
}

/**
 * Title, kicker and step for the page header.
 *
 * @return array{title:string,kicker:string,sub:string,step:int}
 */
function ffstore_wc_page_head(): array {
	$head = array(
		'title'  => get_the_title(),
		'kicker' => '',
		'sub'    => '',
		'step'   => 0,
	);

	if ( is_cart() ) {
		$head['title'] = __( 'Cart.', 'ffstore' );
		$head['step']  = 1;
		$head['sub']   = __( 'Every account is one of a kind — check out soon to keep it.', 'ffstore' );
	} elseif ( is_checkout() && is_wc_endpoint_url( 'order-received' ) ) {
		$head['title'] = __( 'Thank you.', 'ffstore' );
		$head['step']  = 3;
		$head['sub']   = __( 'Your order is confirmed. Your login details are shown below and in My Account.', 'ffstore' );
	} elseif ( is_checkout() && is_wc_endpoint_url( 'order-pay' ) ) {
		$head['title'] = __( 'Pay.', 'ffstore' );
		$head['step']  = 2;
	} elseif ( is_checkout() ) {
		$head['title'] = __( 'Checkout.', 'ffstore' );
		$head['step']  = 2;
		$head['sub']   = __( 'Secure card payment. Login details are delivered the moment payment clears.', 'ffstore' );
	} elseif ( is_account_page() ) {
		$endpoint       = WC()->query->get_current_endpoint();
		$head['kicker'] = is_user_logged_in() ? __( 'My account', 'ffstore' ) : __( 'Welcome', 'ffstore' );
		if ( ! is_user_logged_in() ) {
			$head['title'] = __( 'Sign in.', 'ffstore' );
			$head['sub']   = __( 'Sign in to see your accounts and login details.', 'ffstore' );
		} elseif ( $endpoint ) {
			$title         = WC()->query->get_endpoint_title( $endpoint );
			$head['title'] = ( $title ? $title : get_the_title() ) . '.';
		} else {
			$user          = wp_get_current_user();
			/* translators: %s: customer first name or display name */
			$head['title'] = sprintf( __( 'Hi, %s.', 'ffstore' ), $user->first_name ? $user->first_name : $user->display_name );
		}
	}

	return (array) apply_filters( 'ffstore_wc_page_head', $head );
}

// Palette for these pages (white cards + blue action, from the cart reference).
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( ffstore_is_wc_page() ) {
			$classes[] = 'ffs-wc-page';
			$classes[] = 'ffs-palette-cart';
		}
		return $classes;
	}
);

// Classic cart: "Continue shopping" under the table + trust line under totals.
add_action( 'woocommerce_after_cart_table', 'ffstore_cart_continue_link' );
add_action( 'woocommerce_after_cart_totals', 'ffstore_secure_note' );
add_action( 'woocommerce_review_order_after_submit', 'ffstore_secure_note' );

/**
 * "Continue shopping" link.
 */
function ffstore_cart_continue_link(): void {
	printf(
		'<a class="wc-continue" href="%s">%s %s</a>',
		esc_url( wc_get_page_permalink( 'shop' ) ),
		ffstore_get_icon( 'arrow-left', 14 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		esc_html__( 'Continue Shopping', 'ffstore' )
	);
}

/**
 * Small trust line.
 */
function ffstore_secure_note(): void {
	printf(
		'<p class="wc-secure">%s %s</p>',
		ffstore_get_icon( 'shield', 13 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		esc_html__( 'Secure checkout · Visa / Mastercard · Login delivered instantly', 'ffstore' )
	);
}

// Block cart / checkout: same trust line after the block.
add_filter(
	'render_block',
	static function ( string $html, array $block ): string {
		if ( in_array( $block['blockName'] ?? '', array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
			ob_start();
			ffstore_secure_note();
			$html .= (string) ob_get_clean();
		}
		return $html;
	},
	10,
	2
);
