<?php
/**
 * Single product page (WooCommerce hooks only — no template overrides).
 *
 * WooCommerce's single-product.php and content-single-product.php stay in
 * use. The theme moves pieces between hooks so plugins that hook into the
 * summary, the add-to-cart form, tabs or related products keep working.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Whether the theme's own gallery is used. Return false (filter) to fall back
 * to WooCommerce's default gallery, e.g. for a gallery/video plugin.
 */
function ffstore_use_custom_gallery(): bool {
	return (bool) apply_filters( 'ffstore_use_custom_gallery', true );
}

// Left info + centre media + bottom bar are printed before the summary.
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
add_action( 'woocommerce_before_single_product_summary', 'ffstore_single_stage', 20 );
add_action(
	'wp',
	static function () {
		if ( ffstore_use_custom_gallery() ) {
			remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		}
		// Product pages print breadcrumbs inside the stage's top row instead.
		if ( function_exists( 'is_product' ) && is_product() ) {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
			remove_action( 'woocommerce_before_main_content', 'ffstore_breadcrumbs', 20 );
		}
	}
);

// Right column (.summary): specs first, then anything plugins add.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
add_action( 'woocommerce_single_product_summary', 'ffstore_single_specs', 5 );

/**
 * Print the stage: top row, info column, media, bottom bar.
 */
function ffstore_single_stage(): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		get_template_part( 'template-parts/single/stage', null, array( 'product' => $product ) );
	}
}

/**
 * Print the right-hand spec column.
 */
function ffstore_single_specs(): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		get_template_part( 'template-parts/single/specs', null, array( 'product' => $product ) );
	}
}

/**
 * All image IDs for a product (featured first).
 *
 * @param WC_Product $product Product.
 * @return int[]
 */
function ffstore_product_image_ids( WC_Product $product ): array {
	$ids = array();
	if ( $product->get_image_id() ) {
		$ids[] = (int) $product->get_image_id();
	}
	foreach ( $product->get_gallery_image_ids() as $id ) {
		$ids[] = (int) $id;
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Parse the account video URL (YouTube or a direct video file).
 *
 * @param string $url Raw URL from product meta.
 * @return array{type:string,src:string}|null
 */
function ffstore_video_data( string $url ): ?array {
	$url = trim( $url );
	if ( '' === $url ) {
		return null;
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return array(
			'type' => 'youtube',
			'src'  => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&playsinline=1',
		);
	}
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( preg_match( '~\.(mp4|webm)$~i', $path ) ) {
		return array(
			'type' => 'file',
			'src'  => esc_url_raw( $url ),
		);
	}
	return null;
}

// Hide "1 in stock" (every account is one of a kind); keep "Out of stock".
add_filter(
	'woocommerce_get_stock_html',
	static function ( $html, $product ) {
		return ( $product instanceof WC_Product && $product->is_in_stock() ) ? '' : $html;
	},
	10,
	2
);

// Button label and related products.
add_filter(
	'woocommerce_product_single_add_to_cart_text',
	static fn() => __( 'Buy this account', 'ffstore' )
);
add_filter(
	'woocommerce_output_related_products_args',
	static function ( array $args ): array {
		$args['posts_per_page'] = 3;
		$args['columns']        = 3;
		return $args;
	}
);
add_filter( 'woocommerce_product_related_products_heading', static fn() => __( 'Similar accounts', 'ffstore' ) );
add_filter( 'woocommerce_product_upsells_products_heading', static fn() => __( 'You may also like', 'ffstore' ) );
