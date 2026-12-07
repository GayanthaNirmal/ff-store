<?php
/**
 * Theme supports, menus, image sizes.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'ffstore_setup' );

/**
 * Register theme features.
 */
function ffstore_setup(): void {
	load_theme_textdomain( 'ffstore', FFSTORE_DIR . '/languages' );

	// SEO plugins (Rank Math / Yoast) own the <title>, meta and schema.
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 64,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// WooCommerce.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_rows'    => 4,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	// Rank Math breadcrumbs (rendered via ffstore_breadcrumbs()).
	add_theme_support( 'rank-math-breadcrumbs' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'ffstore' ),
			'footer'  => __( 'Footer menu', 'ffstore' ),
			'legal'   => __( 'Footer legal menu', 'ffstore' ),
		)
	);

	add_image_size( 'ffstore-card', 800, 1000, true );
	add_image_size( 'ffstore-thumb', 160, 160, true );
}

/**
 * Content width for embeds.
 */
add_action(
	'after_setup_theme',
	static function () {
		$GLOBALS['content_width'] = 1280;
	},
	0
);
