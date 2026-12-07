<?php
/**
 * Side cart drawer + AJAX add-to-cart buttons.
 *
 * Built on WooCommerce's own pieces so it stays in sync with the real cart:
 * - the drawer body is WooCommerce's mini-cart inside `div.widget_shopping_cart_content`,
 *   which WooCommerce refreshes through cart fragments after every add/remove;
 * - buttons use WooCommerce's `ajax_add_to_cart` markup, handled by wc-add-to-cart.js;
 * - removing uses WooCommerce's `remove_from_cart_button` links.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Whether the drawer is shown on this request (not on cart / checkout pages,
 * where the full cart is already on screen).
 */
function ffstore_cart_drawer_enabled(): bool {
	$enabled = ! is_admin() && ! is_cart() && ! is_checkout();
	return (bool) apply_filters( 'ffstore_cart_drawer_enabled', $enabled );
}

add_action( 'wp_enqueue_scripts', 'ffstore_cart_scripts', 25 );

/**
 * WooCommerce only loads cart fragments when a mini-cart widget is present,
 * so load them for the drawer (keeps it correct on cached pages too).
 */
function ffstore_cart_scripts(): void {
	if ( ffstore_cart_drawer_enabled() ) {
		wp_enqueue_script( 'wc-cart-fragments' );
		wp_enqueue_script( 'wc-add-to-cart' );
	}
}

add_action( 'wp_footer', 'ffstore_render_cart_drawer', 5 );

/**
 * Print the drawer shell. Its body is WooCommerce's mini-cart.
 */
function ffstore_render_cart_drawer(): void {
	if ( ! ffstore_cart_drawer_enabled() || ! WC()->cart ) {
		return;
	}
	get_template_part( 'template-parts/cart/drawer' );
}

/**
 * Number of items in the cart (for fragments).
 */
function ffstore_cart_count(): int {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

add_filter( 'woocommerce_add_to_cart_fragments', 'ffstore_drawer_count_fragment' );

/**
 * Keep the drawer title count in sync.
 *
 * @param array<string, string> $fragments Fragments.
 * @return array<string, string>
 */
function ffstore_drawer_count_fragment( array $fragments ): array {
	$fragments['span.cart-drawer__count'] = '<span class="cart-drawer__count">(' . esc_html( (string) ffstore_cart_count() ) . ')</span>';
	return $fragments;
}

/*
 * Mini-cart additions (shown inside the drawer).
 */

add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'ffstore_mini_cart_payment_info' );

/**
 * "Payment Info." block above the checkout button.
 */
function ffstore_mini_cart_payment_info(): void {
	?>
	<div class="mini-pay">
		<span class="mini-pay__title"><?php esc_html_e( 'Payment Info.', 'ffstore' ); ?></span>
		<span class="mini-pay__label"><?php esc_html_e( 'Payment method:', 'ffstore' ); ?></span>
		<ul class="mini-pay__methods">
			<li class="is-on"><span class="mini-pay__radio" aria-hidden="true"></span><?php ffstore_icon( 'card', 14 ); ?> <?php esc_html_e( 'Visa / Mastercard', 'ffstore' ); ?></li>
			<li class="is-soon"><span class="mini-pay__radio" aria-hidden="true"></span><?php esc_html_e( 'PayPal', 'ffstore' ); ?> <em><?php esc_html_e( 'Soon', 'ffstore' ); ?></em></li>
			<li class="is-soon"><span class="mini-pay__radio" aria-hidden="true"></span><?php esc_html_e( 'Crypto', 'ffstore' ); ?> <em><?php esc_html_e( 'Soon', 'ffstore' ); ?></em></li>
		</ul>
		<span class="mini-pay__note"><?php ffstore_icon( 'shield', 12 ); ?> <?php esc_html_e( 'Card details are entered securely at checkout.', 'ffstore' ); ?></span>
	</div>
	<?php
}

add_action( 'woocommerce_after_mini_cart', 'ffstore_mini_cart_empty_cta' );

/**
 * Browse button when the cart is empty.
 */
function ffstore_mini_cart_empty_cta(): void {
	if ( WC()->cart && WC()->cart->is_empty() ) {
		printf(
			'<a class="btn btn--dark mini-empty-cta" href="%s">%s</a>',
			esc_url( wc_get_page_permalink( 'shop' ) ),
			esc_html__( 'Browse accounts', 'ffstore' )
		);
	}
}

add_filter( 'woocommerce_cart_item_name', 'ffstore_cart_item_meta_line', 10, 3 );

/**
 * Add the account code + level under the item name (cart, mini-cart, checkout).
 *
 * @param string               $name      Item name HTML.
 * @param array<string, mixed> $cart_item Cart item.
 * @param string               $key       Cart item key.
 */
function ffstore_cart_item_meta_line( $name, $cart_item, $key ) {
	unset( $key );
	$product = $cart_item['data'] ?? null;
	if ( ! $product instanceof WC_Product ) {
		return $name;
	}
	$bits  = array();
	$sku   = $product->get_sku();
	$level = (string) get_post_meta( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), '_ffs_level', true );
	if ( $sku ) {
		$bits[] = $sku;
	}
	if ( '' !== $level ) {
		/* translators: %s: account level */
		$bits[] = sprintf( __( 'LV %s', 'ffstore' ), $level );
	}
	if ( ! $bits ) {
		return $name;
	}
	return $name . '<span class="ffs-item-meta">' . esc_html( implode( ' · ', $bits ) ) . '</span>';
}

/*
 * Add-to-cart button used on every account card.
 */

/**
 * Whether a product is already in the cart.
 *
 * @param WC_Product $product Product.
 */
function ffstore_in_cart( WC_Product $product ): bool {
	if ( ! WC()->cart ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['product_id'] === $product->get_id() || (int) $item['variation_id'] === $product->get_id() ) {
			return true;
		}
	}
	return false;
}

/**
 * AJAX add-to-cart button (WooCommerce markup, theme styling).
 * Sold / non-purchasable accounts get no button.
 *
 * @param WC_Product $product Product.
 * @param string     $context Where it is shown (card, card-large, single).
 */
function ffstore_add_to_cart_button( WC_Product $product, string $context = 'card' ): string {
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return '';
	}

	// Non-simple products keep WooCommerce's own loop button.
	if ( ! $product->is_type( 'simple' ) ) {
		ob_start();
		woocommerce_template_loop_add_to_cart();
		return (string) ob_get_clean();
	}

	$in_cart = ffstore_in_cart( $product );
	$classes = array(
		'button',
		'product_type_simple',
		'add_to_cart_button',
		'ajax_add_to_cart',
		'ffs-atc',
		'ffs-atc--' . sanitize_html_class( $context ),
	);
	if ( $in_cart ) {
		$classes[] = 'is-in-cart';
	}

	$html = sprintf(
		'<a href="%1$s" data-quantity="1" class="%2$s" data-product_id="%3$d" data-product_sku="%4$s" aria-label="%5$s" data-success_message="%6$s" rel="nofollow">' .
			'<span class="ffs-atc__add">%7$s<span>%8$s</span></span>' .
			'<span class="ffs-atc__in">%9$s<span>%10$s</span></span>' .
		'</a>',
		esc_url( $product->add_to_cart_url() ),
		esc_attr( implode( ' ', $classes ) ),
		$product->get_id(),
		esc_attr( $product->get_sku() ),
		/* translators: %s: product name */
		esc_attr( sprintf( __( 'Add “%s” to your cart', 'ffstore' ), $product->get_name() ) ),
		/* translators: %s: product name */
		esc_attr( sprintf( __( '“%s” has been added to your cart', 'ffstore' ), $product->get_name() ) ),
		ffstore_get_icon( 'cart', 14 ),
		esc_html__( 'Add to cart', 'ffstore' ),
		ffstore_get_icon( 'check', 14 ),
		esc_html__( 'In cart', 'ffstore' )
	);

	/** This filter is documented in WooCommerce (loop/add-to-cart.php). */
	return (string) apply_filters( 'woocommerce_loop_add_to_cart_link', $html, $product, array( 'quantity' => 1 ) );
}
