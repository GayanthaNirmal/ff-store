<?php
/**
 * Template helpers.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of a bundled theme image.
 *
 * @param string $file File inside assets/images/.
 */
function ffstore_img( string $file ): string {
	return FFSTORE_URI . '/assets/images/' . ltrim( $file, '/' );
}

/**
 * Site name used in big display text.
 */
function ffstore_brand(): string {
	$name = get_bloginfo( 'name' );
	return '' !== $name ? $name : 'FF Store';
}

/**
 * Shop page URL (falls back to home when WooCommerce is off).
 */
function ffstore_shop_url(): string {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	return home_url( '/' );
}

/**
 * Shop URL with filter parameters (handled by ffstore-core filters).
 *
 * @param array<string, string|int> $args Query args.
 */
function ffstore_filter_url( array $args ): string {
	return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args ) ), ffstore_shop_url() );
}

/**
 * 12400 => 12.4K.
 *
 * @param float|int|string $number Number.
 */
function ffstore_compact_number( $number ): string {
	$n = (float) $number;
	if ( $n >= 1000000 ) {
		return rtrim( rtrim( number_format_i18n( $n / 1000000, 1 ), '0' ), '.' ) . 'M';
	}
	if ( $n >= 1000 ) {
		return rtrim( rtrim( number_format_i18n( $n / 1000, 1 ), '0' ), '.' ) . 'K';
	}
	return number_format_i18n( $n );
}

/**
 * Key account stats for cards. The core plugin can replace these via the
 * `ffstore_account_stats` filter.
 *
 * @param WC_Product $product Product.
 * @return array{level:string,likes:string,evo:string,server:string}
 */
function ffstore_account_stats( $product ): array {
	$id    = $product->get_id();
	$level = (string) get_post_meta( $id, '_ffs_level', true );
	$likes = (string) get_post_meta( $id, '_ffs_likes', true );
	$evo   = (string) get_post_meta( $id, '_ffs_evo_count', true );

	$stats = array(
		'level'  => $level,
		'likes'  => '' !== $likes ? ffstore_compact_number( $likes ) : '',
		'evo'    => $evo,
		'server' => (string) $product->get_attribute( 'pa_server' ),
	);

	return (array) apply_filters( 'ffstore_account_stats', $stats, $product );
}

/**
 * Available accounts for the home page.
 *
 * @param int $limit Number of products.
 * @return WC_Product[]
 */
function ffstore_get_home_products( int $limit = 4 ): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$products = wc_get_products(
		array(
			'status'       => 'publish',
			'limit'        => $limit,
			'stock_status' => 'instock',
			'orderby'      => 'date',
			'order'        => 'DESC',
			'visibility'   => 'catalog',
		)
	);

	return is_array( $products ) ? $products : array();
}

/**
 * Number of accounts currently for sale.
 */
function ffstore_available_count(): int {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return 0;
	}
	$cached = get_transient( 'ffstore_available_count' );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	// Count only (limit 1 + paginate): never loads every product ID.
	$result = wc_get_products(
		array(
			'status'       => 'publish',
			'limit'        => 1,
			'stock_status' => 'instock',
			'return'       => 'ids',
			'paginate'     => true,
		)
	);
	$count  = is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0;
	set_transient( 'ffstore_available_count', $count, HOUR_IN_SECONDS );
	return $count;
}

/**
 * Forget the cached "accounts for sale" number when products or stock change.
 */
function ffstore_flush_available_count(): void {
	delete_transient( 'ffstore_available_count' );
}
add_action( 'save_post_product', 'ffstore_flush_available_count' );
add_action( 'woocommerce_product_set_stock_status', 'ffstore_flush_available_count' );
add_action( 'woocommerce_variation_set_stock_status', 'ffstore_flush_available_count' );
add_action( 'deleted_post', 'ffstore_flush_available_count' );
add_action( 'trashed_post', 'ffstore_flush_available_count' );

/**
 * Approved store reviews (comment type registered by ffstore-core).
 *
 * @param int $limit Number of reviews.
 * @return array<int, array{name:string,rating:int,text:string,verified:bool}>
 */
function ffstore_get_store_reviews( int $limit = 9 ): array {
	$comments = get_comments(
		array(
			'type'   => 'ffs_store_review',
			'status' => 'approve',
			'number' => $limit,
			'order'  => 'DESC',
		)
	);

	$reviews = array();
	foreach ( $comments as $comment ) {
		$rating    = (int) get_comment_meta( (int) $comment->comment_ID, 'ffs_rating', true );
		$reviews[] = array(
			'name'     => (string) $comment->comment_author,
			'rating'   => max( 1, min( 5, $rating ? $rating : 5 ) ),
			'text'     => (string) $comment->comment_content,
			'verified' => (bool) get_comment_meta( (int) $comment->comment_ID, 'ffs_verified', true ),
		);
	}

	return (array) apply_filters( 'ffstore_store_reviews', $reviews, $limit );
}

/**
 * Initials for a review avatar.
 *
 * @param string $name Display name.
 */
function ffstore_initials( string $name ): string {
	$parts    = preg_split( '/\s+/', trim( $name ) );
	$initials = '';
	foreach ( (array) $parts as $part ) {
		if ( '' !== $part ) {
			$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
		}
		if ( mb_strlen( $initials ) >= 2 ) {
			break;
		}
	}
	return '' !== $initials ? $initials : '?';
}

/**
 * Breadcrumbs: Rank Math, then Yoast, then WooCommerce. Never two at once.
 */
function ffstore_breadcrumbs(): void {
	$seo = ffstore_seo_breadcrumbs();
	if ( 'rankmath' === $seo ) {
		rank_math_the_breadcrumbs();
		return;
	}
	if ( 'yoast' === $seo ) {
		yoast_breadcrumb( '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'ffstore' ) . '">', '</nav>' );
		return;
	}
	if ( function_exists( 'woocommerce_breadcrumb' ) ) {
		woocommerce_breadcrumb();
	}
}

/**
 * Which SEO plugin's breadcrumbs are switched on: 'rankmath', 'yoast' or ''.
 * Only then does the theme hand breadcrumbs over to the plugin; otherwise
 * WooCommerce's breadcrumbs stay, so a page never ends up with none.
 */
function ffstore_seo_breadcrumbs(): string {
	// Rank Math: the theme declares support, which keeps its breadcrumbs on.
	if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		return 'rankmath';
	}
	// Yoast: breadcrumbs are off by default; respect its setting.
	if ( function_exists( 'yoast_breadcrumb' ) && class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'breadcrumbs-enable' ) ) {
		return 'yoast';
	}
	return '';
}

/**
 * Social / contact links that have a value.
 *
 * @return array<string, array{url:string,label:string,icon:string}>
 */
function ffstore_social_links(): array {
	$map   = array(
		'whatsapp_url'  => array( 'WhatsApp', 'chat' ),
		'discord_url'   => array( 'Discord', 'chat' ),
		'telegram_url'  => array( 'Telegram', 'chat' ),
		'instagram_url' => array( 'Instagram', 'globe' ),
	);
	$links = array();
	foreach ( $map as $key => $meta ) {
		$url = ffstore_opt( $key );
		if ( '' !== $url ) {
			$links[ $key ] = array(
				'url'   => $url,
				'label' => $meta[0],
				'icon'  => $meta[1],
			);
		}
	}
	$email = ffstore_opt( 'support_email' );
	if ( '' !== $email ) {
		$links['email'] = array(
			'url'   => 'mailto:' . $email,
			'label' => 'Email',
			'icon'  => 'mail',
		);
	}
	return $links;
}

/**
 * Fallback primary menu when no menu is assigned.
 *
 * @param array $args wp_nav_menu() arguments (the header says "Buy accounts", the footer "Accounts").
 */
function ffstore_fallback_menu( $args = array() ): void {
	$is_header = is_array( $args ) && isset( $args['theme_location'] ) && 'primary' === $args['theme_location'];
	$items     = array(
		home_url( '/' )      => __( 'Home', 'ffstore' ),
		ffstore_shop_url()   => $is_header ? __( 'Buy accounts', 'ffstore' ) : __( 'Accounts', 'ffstore' ),
		ffstore_page_url( 'how', '#how' ) => __( 'How it works', 'ffstore' ),
		ffstore_page_url( 'reviews', '#reviews' ) => __( 'Reviews', 'ffstore' ),
		ffstore_page_url( 'contact', '#contact' ) => __( 'Contact', 'ffstore' ),
	);
	$current = home_url( add_query_arg( array() ) );
	echo '<ul class="nav__list">';
	foreach ( $items as $url => $label ) {
		$is = untrailingslashit( strtok( $current, '?' ) ) === untrailingslashit( $url ) && false === strpos( $url, '#' );
		printf( '<li%s><a href="%s"%s>%s</a></li>', $is ? ' class="current-menu-item"' : '', esc_url( $url ), $is ? ' aria-current="page"' : '', esc_html( $label ) );
	}
	echo '</ul>';
}

/**
 * Corner squares used on framed blocks.
 */
function ffstore_corners(): void {
	echo '<span class="corner corner--tl" aria-hidden="true"></span><span class="corner corner--tr" aria-hidden="true"></span><span class="corner corner--bl" aria-hidden="true"></span><span class="corner corner--br" aria-hidden="true"></span>';
}
