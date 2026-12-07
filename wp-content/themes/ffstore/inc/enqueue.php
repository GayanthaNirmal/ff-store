<?php
/**
 * Styles, scripts and font preloads.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'ffstore_enqueue_assets', 20 );

/**
 * Enqueue theme assets. Libraries are self-hosted (no third-party CDN).
 */
function ffstore_enqueue_assets(): void {
	$uri = FFSTORE_URI . '/assets';

	// Load after WooCommerce's stylesheet so theme rules win without !important.
	$style_deps = wp_style_is( 'woocommerce-general', 'enqueued' ) ? array( 'woocommerce-general' ) : array();
	wp_enqueue_style( 'ffstore-main', $uri . '/css/main.css', $style_deps, ffstore_asset_ver( 'css/main.css' ) );

	wp_register_script( 'gsap', $uri . '/vendor/gsap.min.js', array(), '3.13.0', array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'gsap-scrolltrigger', $uri . '/vendor/ScrollTrigger.min.js', array( 'gsap' ), '3.13.0', array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'gsap-splittext', $uri . '/vendor/SplitText.min.js', array( 'gsap' ), '3.13.0', array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_register_script( 'lenis', $uri . '/vendor/lenis.min.js', array(), '1.3.4', array( 'in_footer' => true, 'strategy' => 'defer' ) );

	wp_enqueue_script(
		'ffstore-main',
		$uri . '/js/main.js',
		array( 'gsap', 'gsap-scrolltrigger', 'gsap-splittext', 'lenis' ),
		ffstore_asset_ver( 'js/main.js' ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	// Threaded comment replies on blog posts.
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	// Smooth scroll is turned off on pages with payment/account forms.
	$smooth = ! ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) );

	wp_add_inline_script(
		'ffstore-main',
		'window.FFSTORE = ' . wp_json_encode(
			array(
				'smoothScroll' => (bool) apply_filters( 'ffstore_smooth_scroll', $smooth ),
			)
		) . ';',
		'before'
	);
}

/**
 * Cache-busting version from file modification time.
 *
 * @param string $relative Path inside assets/.
 */
function ffstore_asset_ver( string $relative ): string {
	$file = FFSTORE_DIR . '/assets/' . $relative;
	return file_exists( $file ) ? (string) filemtime( $file ) : FFSTORE_VERSION;
}

add_action( 'wp_head', 'ffstore_motion_flag', 0 );

/**
 * Mark <html> before first paint so reveal animations don't flash.
 * Falls back to visible content if the scripts never start (2.5 s).
 */
function ffstore_motion_flag(): void {
	wp_print_inline_script_tag(
		"(function(d){if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)return;d.classList.add('js-motion');setTimeout(function(){if(!window.FFSTORE_MOTION_READY)d.classList.remove('js-motion');},2500);})(document.documentElement);"
	);
}

add_action( 'wp_head', 'ffstore_preload_fonts', 1 );

/**
 * Preload the two fonts used above the fold.
 */
function ffstore_preload_fonts(): void {
	$fonts = array( 'anton-400.woff2', 'inter-var.woff2', 'doto-900.woff2' );
	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( FFSTORE_URI . '/assets/fonts/' . $font )
		);
	}
}

add_filter( 'body_class', 'ffstore_body_classes' );

/**
 * Body classes.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function ffstore_body_classes( array $classes ): array {
	$classes[] = 'ffs';

	// Product page palette (taken from its design reference). The shop uses
	// the main theme palette so it matches the rest of the site.
	if ( function_exists( 'is_product' ) && is_product() ) {
		$classes[] = 'ffs-palette-product';
	}

	return $classes;
}
