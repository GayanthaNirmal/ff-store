<?php
/**
 * Theme pages created automatically (How it works, Reviews) + link helpers.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

// Bump when a new theme page is added so existing sites create it too.
const FFSTORE_PAGES_VERSION = 3;

/**
 * Pages the theme needs: key => [slug, title].
 *
 * @return array<string, array{0:string,1:string}>
 */
function ffstore_theme_pages(): array {
	return array(
		'how'     => array( 'how-it-works', __( 'How it works', 'ffstore' ) ),
		'reviews' => array( 'reviews', __( 'Reviews', 'ffstore' ) ),
		'contact' => array( 'contact', __( 'Contact', 'ffstore' ) ),
	);
}

/**
 * Create missing theme pages (once per version). Existing pages with the
 * same slug are reused, never duplicated.
 */
function ffstore_ensure_pages(): void {
	if ( (int) get_option( 'ffstore_pages_version' ) >= FFSTORE_PAGES_VERSION || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	foreach ( ffstore_theme_pages() as $key => $page ) {
		$existing = get_page_by_path( $page[0] );
		$id       = $existing ? (int) $existing->ID : (int) wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => $page[1],
				'post_name'      => $page[0],
				'post_content'   => '',
				'comment_status' => 'closed',
			)
		);
		if ( $id ) {
			// Autoloaded: read on every page (menu, contact form), so no extra query.
			update_option( 'ffstore_page_' . $key, $id, true );
			if ( function_exists( 'wp_set_option_autoload' ) ) {
				wp_set_option_autoload( 'ffstore_page_' . $key, true );
			}
		}
	}
	update_option( 'ffstore_pages_version', FFSTORE_PAGES_VERSION, false );
}
add_action( 'after_switch_theme', 'ffstore_ensure_pages' );
add_action( 'admin_init', 'ffstore_ensure_pages' );

/**
 * Page ID for a theme page key ('how', 'reviews').
 *
 * @param string $key Page key.
 */
function ffstore_page_id( string $key ): int {
	$id = (int) get_option( 'ffstore_page_' . $key );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	$pages = ffstore_theme_pages();
	if ( isset( $pages[ $key ] ) ) {
		$page = get_page_by_path( $pages[ $key ][0] );
		if ( $page && 'publish' === $page->post_status ) {
			return (int) $page->ID;
		}
	}
	return 0;
}

/**
 * URL of a theme page, with a home-page anchor fallback.
 *
 * @param string $key      Page key.
 * @param string $fallback Anchor on the home page.
 */
function ffstore_page_url( string $key, string $fallback = '' ): string {
	$id = ffstore_page_id( $key );
	return $id ? (string) get_permalink( $id ) : home_url( '/' . $fallback );
}
