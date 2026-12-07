<?php
/**
 * WooCommerce integration (hooks only, no template overrides yet).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

// Replace the default content wrappers with the theme's frame.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
add_action( 'woocommerce_before_main_content', 'ffstore_wc_wrapper_start', 10 );
add_action( 'woocommerce_after_main_content', 'ffstore_wc_wrapper_end', 10 );

/**
 * Open the shop wrapper.
 */
function ffstore_wc_wrapper_start(): void {
	echo '<main id="main" class="site-main shop-main container">';
}

/**
 * Close the shop wrapper.
 */
function ffstore_wc_wrapper_end(): void {
	echo '</main>';
}

// Let the SEO plugin breadcrumbs replace WooCommerce's when present.
add_action(
	'init',
	static function () {
		if ( '' !== ffstore_seo_breadcrumbs() ) {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
			add_action( 'woocommerce_before_main_content', 'ffstore_breadcrumbs', 20 );
		}
	}
);

// Sidebar is replaced by the filter panel later (ffstore-core).
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/*
 * ---------------------------------------------------------------------------
 * Shop / category / search archive
 * WooCommerce's own archive-product.php and content-product.php stay in use;
 * the theme only swaps what is hooked into them, so every other plugin hook
 * keeps firing.
 * ---------------------------------------------------------------------------
 */

// Header: our big title + chips + search/sort replace the default header.
remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
add_action( 'woocommerce_shop_loop_header', 'ffstore_shop_header', 10 );

// Result count and sort move into our header bar.
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

// Product card: replace the default loop pieces with one theme card.
remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
add_action( 'woocommerce_before_shop_loop_item', 'ffstore_loop_card', 10 );

add_filter( 'loop_shop_per_page', static fn() => 12, 20 );
add_filter( 'loop_shop_columns', static fn() => 3, 20 );

/**
 * Shop header: big title with count bubble, category chips, search + sort.
 */
function ffstore_shop_header(): void {
	get_template_part( 'template-parts/shop/header' );
}

/**
 * Product card inside WooCommerce's <li class="product">.
 */
function ffstore_loop_card(): void {
	global $product;
	if ( $product instanceof WC_Product ) {
		get_template_part( 'template-parts/product/card', null, array( 'product' => $product ) );
	}
}

/**
 * Title shown in the big archive heading.
 */
function ffstore_shop_title(): string {
	if ( is_search() ) {
		return __( 'Results', 'ffstore' );
	}
	if ( is_product_taxonomy() ) {
		return single_term_title( '', false );
	}
	return __( 'All', 'ffstore' );
}

/**
 * Category chips for the shop header.
 *
 * @return array<int, array{label:string,count:int,url:string,active:bool}>
 */
function ffstore_shop_chips(): array {
	$shop_url  = ffstore_shop_url();
	$current   = is_product_category() ? get_queried_object_id() : 0;
	$all_count = (int) ( wp_count_posts( 'product' )->publish ?? 0 );

	$chips = array(
		array(
			'label'  => __( 'All', 'ffstore' ),
			'count'  => $all_count,
			'url'    => $shop_url,
			'active' => is_shop() && ! is_search(),
		),
	);

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'menu_order',
		)
	);

	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$chips[] = array(
				'label'  => $term->name,
				'count'  => (int) $term->count,
				'url'    => $link,
				'active' => $current === (int) $term->term_id,
			);
		}
	}

	return (array) apply_filters( 'ffstore_shop_chips', $chips );
}

add_filter( 'woocommerce_add_to_cart_fragments', 'ffstore_cart_count_fragment' );

/**
 * Keep the header cart count in sync after AJAX add-to-cart.
 *
 * @param array<string, string> $fragments Fragments.
 * @return array<string, string>
 */
function ffstore_cart_count_fragment( array $fragments ): array {
	$fragments['span.header-cart__count'] = ffstore_cart_count_html();
	return $fragments;
}

/**
 * Header cart count markup.
 */
function ffstore_cart_count_html(): string {
	$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="header-cart__count" aria-live="polite"' . ( $count ? '' : ' data-zero' ) . '>' . esc_html( (string) $count ) . '</span>';
}
