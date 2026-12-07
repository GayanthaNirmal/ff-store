<?php
/**
 * Hide the site's technical fingerprints from visitors and scanners:
 * software versions, theme name, admin usernames, email hashes, photo
 * EXIF/GPS data, and server details.
 *
 * SEO meta (title, description, Open Graph, schema) is NOT touched: search
 * engines need it. Logged-in admins keep everything they need in wp-admin.
 * Every part can be switched off with the `ffstore_hardening` filter.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is a hardening part on? Parts: generator, versions, head_links, users,
 * xmlrpc, feeds, headers, uploads, login_errors, body_class, credits.
 *
 * @param string $part Part name.
 */
function ffstore_hardening( string $part ): bool {
	return (bool) apply_filters( 'ffstore_hardening', true, $part );
}

/*
 * ---------------------------------------------------------------------------
 * 1. Software versions: generator tags and ?ver= numbers
 * ---------------------------------------------------------------------------
 */

add_action(
	'init',
	static function () {
		if ( ffstore_hardening( 'generator' ) ) {
			// WordPress + WooCommerce <meta name="generator"> and the feed <generator>.
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string', 99 );
		}
	}
);

add_filter( 'style_loader_src', 'ffstore_hide_asset_version', 9999 );
add_filter( 'script_loader_src', 'ffstore_hide_asset_version', 9999 );

/**
 * Replace "?ver=7.1.5" style numbers with a short hash: browser caches still
 * refresh after updates, but the version itself is never shown.
 *
 * @param string|false $src Asset URL.
 * @return string|false
 */
function ffstore_hide_asset_version( $src ) {
	if ( ! is_string( $src ) || is_admin() || ! ffstore_hardening( 'versions' ) || false === strpos( $src, 'ver=' ) ) {
		return $src;
	}
	$query = (string) wp_parse_url( $src, PHP_URL_QUERY );
	parse_str( $query, $args );
	if ( empty( $args['ver'] ) || ! is_string( $args['ver'] ) ) {
		return $src;
	}
	return add_query_arg( 'ver', substr( wp_hash( $args['ver'] ), 0, 8 ), $src );
}

/*
 * ---------------------------------------------------------------------------
 * 2. Head links and HTTP headers that announce WordPress
 * ---------------------------------------------------------------------------
 */

add_action(
	'after_setup_theme',
	static function () {
		if ( ! ffstore_hardening( 'head_links' ) ) {
			return;
		}
		remove_action( 'wp_head', 'rsd_link' );                         // xmlrpc.php?rsd.
		remove_action( 'wp_head', 'wlwmanifest_link' );                 // Old Windows Live Writer link.
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );             // ?p=123 shortlink.
		remove_action( 'wp_head', 'rest_output_link_wp_head' );         // <link rel="https://api.w.org/">.
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );    // oEmbed discovery.
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
	},
	11
);

add_action( 'send_headers', 'ffstore_security_headers' );

/**
 * Drop the PHP version header; add standard safety headers (only when the
 * server or another plugin has not set them already).
 */
function ffstore_security_headers(): void {
	if ( ! ffstore_hardening( 'headers' ) || headers_sent() ) {
		return;
	}
	if ( function_exists( 'header_remove' ) ) {
		header_remove( 'X-Powered-By' );
		header_remove( 'X-Pingback' );
	}
	$already = array_map( static fn( $h ) => strtolower( (string) strtok( $h, ':' ) ), headers_list() );
	$add     = array(
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options'        => 'SAMEORIGIN',
		'Referrer-Policy'        => 'strict-origin-when-cross-origin',
		'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), interest-cohort=()',
	);
	foreach ( $add as $name => $value ) {
		if ( ! in_array( strtolower( $name ), $already, true ) ) {
			header( $name . ': ' . $value );
		}
	}
}

add_filter(
	'wp_headers',
	static function ( array $headers ): array {
		if ( ffstore_hardening( 'xmlrpc' ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}
);

/*
 * ---------------------------------------------------------------------------
 * 3. XML-RPC: not used by this store; a common target for login attacks
 * ---------------------------------------------------------------------------
 */

add_action(
	'init',
	static function () {
		if ( ffstore_hardening( 'xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
			add_filter( 'pings_open', '__return_false' );
		}
	}
);

/*
 * ---------------------------------------------------------------------------
 * 4. Usernames and email hashes (user enumeration)
 * ---------------------------------------------------------------------------
 */

// ?author=1 → /author/admin/ reveals the login name: send guests a 404 instead.
add_action( 'template_redirect', 'ffstore_block_author_scans', 1 );

/**
 * No author archives or ?author= lookups for visitors (a store has no
 * author pages anyway).
 */
function ffstore_block_author_scans(): void {
	if ( ! ffstore_hardening( 'users' ) || current_user_can( 'list_users' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
	if ( isset( $_GET['author'] ) || is_author() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}

// Stop WordPress turning ?author=1 into a redirect that shows the username.
add_filter(
	'redirect_canonical',
	static function ( $redirect, $requested ) {
		if ( ffstore_hardening( 'users' ) && ! current_user_can( 'list_users' ) && preg_match( '/[?&]author=/i', (string) $requested ) ) {
			return false;
		}
		return $redirect;
	},
	10,
	2
);

// REST: /wp-json/wp/v2/users lists usernames and Gravatar hashes of emails.
add_filter(
	'rest_endpoints',
	static function ( array $endpoints ): array {
		// Writers (block editor author list) keep it; visitors and customers do not.
		if ( ffstore_hardening( 'users' ) && ! current_user_can( 'edit_posts' ) ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) && '/wp/v2/users/me' !== $route ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}
);

// Core sitemap of users (wp-sitemap-users-1.xml).
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, $name ) => ( 'users' === $name && ffstore_hardening( 'users' ) ) ? false : $provider,
	10,
	2
);

// oEmbed data (author name/URL).
add_filter(
	'oembed_response_data',
	static function ( array $data ): array {
		if ( ffstore_hardening( 'users' ) ) {
			unset( $data['author_name'], $data['author_url'] );
		}
		return $data;
	}
);

// Comment CSS classes like "comment-author-admin" leak login names.
add_filter(
	'comment_class',
	static function ( array $classes ): array {
		if ( ! ffstore_hardening( 'users' ) ) {
			return $classes;
		}
		return array_values( array_filter( $classes, static fn( $c ) => 0 !== strpos( (string) $c, 'comment-author-' ) ) );
	}
);

// Media REST responses: no uploader ID or camera details.
add_filter(
	'rest_prepare_attachment',
	static function ( $response ) {
		if ( ffstore_hardening( 'users' ) && $response instanceof WP_REST_Response && ! current_user_can( 'upload_files' ) ) {
			$data = $response->get_data();
			unset( $data['author'] );
			if ( isset( $data['media_details']['image_meta'] ) ) {
				$data['media_details']['image_meta'] = array();
			}
			$response->set_data( $data );
		}
		return $response;
	}
);

/*
 * ---------------------------------------------------------------------------
 * 5. Login errors: never confirm that a username or email exists
 * ---------------------------------------------------------------------------
 */

add_filter( 'authenticate', 'ffstore_generic_login_error', 99 );

/**
 * One message for every wrong login (wp-login.php and WooCommerce My Account).
 *
 * @param WP_User|WP_Error|null $user Result so far.
 * @return WP_User|WP_Error|null
 */
function ffstore_generic_login_error( $user ) {
	if ( ! ffstore_hardening( 'login_errors' ) || ! is_wp_error( $user ) ) {
		return $user;
	}
	$leaky = array( 'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo' );
	if ( array_intersect( $leaky, $user->get_error_codes() ) ) {
		return new WP_Error( 'ffs_login_failed', __( '<strong>Error:</strong> The email/username or password is not correct.', 'ffstore' ) );
	}
	return $user;
}

/*
 * ---------------------------------------------------------------------------
 * 6. Feeds: a store does not need RSS, and feeds list author names
 * ---------------------------------------------------------------------------
 */

add_action(
	'after_setup_theme',
	static function () {
		if ( ffstore_hardening( 'feeds' ) ) {
			remove_theme_support( 'automatic-feed-links' );
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}
	},
	20
);

foreach ( array( 'do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments' ) as $ffstore_feed ) {
	add_action( $ffstore_feed, 'ffstore_disable_feed', 1 );
}
unset( $ffstore_feed );

/**
 * Feeds redirect to the home page.
 */
function ffstore_disable_feed(): void {
	if ( ffstore_hardening( 'feeds' ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}

/*
 * ---------------------------------------------------------------------------
 * 7. Theme / plugin names in page markup
 * ---------------------------------------------------------------------------
 */

add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( ! ffstore_hardening( 'body_class' ) ) {
			return $classes;
		}
		// "wp-theme-ffstore", "theme-ffstore", "page-template-page-contact-php" name files and the theme.
		return array_values(
			array_filter(
				$classes,
				static fn( $c ) => ! preg_match( '/^(wp-theme-|wp-child-theme-|theme-|page-template-)/', (string) $c )
			)
		);
	},
	99
);

add_action(
	'init',
	static function () {
		if ( ! ffstore_hardening( 'credits' ) ) {
			return;
		}
		// SEO / cache plugins that print "optimized by …vX.Y" HTML comments.
		add_filter( 'wpseo_debug_markers', '__return_false' );
		add_filter( 'rank_math/frontend/remove_credit_notice', '__return_true' );
		add_filter( 'rocket_disable_footprint', '__return_true' );
		add_filter( 'litespeed_comment', '__return_false' );
	}
);

/*
 * ---------------------------------------------------------------------------
 * 8. Uploaded photos: remove EXIF/GPS/camera/editing data
 * Phone screenshots and photos can carry location, device and owner info.
 * The picture is rotated upright first, then saved without metadata (the
 * colour profile is kept, so colours do not change).
 * ---------------------------------------------------------------------------
 */

add_filter( 'wp_handle_upload', 'ffstore_strip_upload_metadata', 5 );

/**
 * Clean an uploaded JPEG/PNG/WebP before WordPress makes its sizes.
 *
 * @param array<string, string> $upload Upload result.
 * @return array<string, string>
 */
function ffstore_strip_upload_metadata( array $upload ): array {
	if ( ! ffstore_hardening( 'uploads' ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return $upload;
	}
	$type = (string) ( $upload['type'] ?? '' );
	if ( in_array( $type, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) && is_writable( $upload['file'] ) ) {
		ffstore_strip_image_file( $upload['file'], $type );
	}
	return $upload;
}

/**
 * Remove metadata from one image file in place.
 *
 * @param string $file Path.
 * @param string $type Mime type.
 */
function ffstore_strip_image_file( string $file, string $type ): bool {
	if ( class_exists( 'Imagick' ) ) {
		try {
			$im = new Imagick( $file );
			if ( $im->getNumberImages() > 1 ) { // Animated: leave untouched.
				$im->clear();
				return false;
			}
			switch ( $im->getImageOrientation() ) {
				case Imagick::ORIENTATION_TOPRIGHT:
					$im->flopImage();
					break;
				case Imagick::ORIENTATION_BOTTOMRIGHT:
					$im->rotateImage( '#000', 180 );
					break;
				case Imagick::ORIENTATION_BOTTOMLEFT:
					$im->flipImage();
					break;
				case Imagick::ORIENTATION_LEFTTOP:
					$im->transposeImage();
					break;
				case Imagick::ORIENTATION_RIGHTTOP:
					$im->rotateImage( '#000', 90 );
					break;
				case Imagick::ORIENTATION_RIGHTBOTTOM:
					$im->transverseImage();
					break;
				case Imagick::ORIENTATION_LEFTBOTTOM:
					$im->rotateImage( '#000', -90 );
					break;
			}
			$im->setImageOrientation( Imagick::ORIENTATION_TOPLEFT );
			$icc = null;
			try {
				$profiles = $im->getImageProfiles( 'icc', true );
				$icc      = $profiles['icc'] ?? null;
			} catch ( Exception $e ) {
				$icc = null;
			}
			$im->stripImage();
			if ( $icc ) {
				$im->profileImage( 'icc', $icc );
			}
			if ( 'image/png' !== $type ) {
				$q = (int) $im->getImageCompressionQuality();
				$im->setImageCompressionQuality( $q >= 60 ? $q : 90 );
			}
			$ok = $im->writeImage( $file );
			$im->clear();
			return (bool) $ok;
		} catch ( Exception $e ) {
			// Fall back to GD below.
			unset( $e );
		}
	}

	// GD always writes files without metadata.
	$img = false;
	if ( 'image/jpeg' === $type && function_exists( 'imagecreatefromjpeg' ) ) {
		$img = @imagecreatefromjpeg( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- broken files just stay as they are.
		if ( $img && function_exists( 'exif_read_data' ) ) {
			$exif = @exif_read_data( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$turn = array(
				3 => 180,
				6 => -90,
				8 => 90,
			);
			$o    = (int) ( $exif['Orientation'] ?? 1 );
			if ( isset( $turn[ $o ] ) ) {
				$rotated = imagerotate( $img, $turn[ $o ], 0 );
				if ( $rotated ) {
					imagedestroy( $img );
					$img = $rotated;
				}
			}
		}
		return $img ? imagejpeg( $img, $file, 90 ) : false;
	}
	if ( 'image/png' === $type && function_exists( 'imagecreatefrompng' ) ) {
		$img = @imagecreatefrompng( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $img ) {
			imagealphablending( $img, false );
			imagesavealpha( $img, true );
			return imagepng( $img, $file, 6 );
		}
		return false;
	}
	if ( 'image/webp' === $type && function_exists( 'imagecreatefromwebp' ) ) {
		$img = @imagecreatefromwebp( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- animated WebP fails here and is left as is.
		if ( $img ) {
			imagealphablending( $img, false );
			imagesavealpha( $img, true );
			return imagewebp( $img, $file, 90 );
		}
	}
	return false;
}

// Never store camera, date taken, credit or copyright details for uploads.
add_filter(
	'wp_read_image_metadata',
	static function ( $meta ) {
		if ( ! ffstore_hardening( 'uploads' ) || ! is_array( $meta ) ) {
			return $meta;
		}
		foreach ( array( 'camera', 'created_timestamp', 'credit', 'copyright', 'aperture', 'focal_length', 'iso', 'shutter_speed', 'keywords' ) as $key ) {
			if ( array_key_exists( $key, $meta ) ) {
				$meta[ $key ] = is_array( $meta[ $key ] ) ? array() : ( is_string( $meta[ $key ] ) ? '' : 0 );
			}
		}
		return $meta;
	}
);
