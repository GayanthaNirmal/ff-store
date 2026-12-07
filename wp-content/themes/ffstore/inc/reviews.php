<?php
/**
 * Store reviews: customer reviews of the store (not per product).
 *
 * - Stored as native WordPress comments (type `ffs_store_review`) on the
 *   Reviews page, rating in comment meta. Data stays in WordPress even if the
 *   theme changes (this module can later move to the ffstore-core plugin).
 * - Every customer review is held for approval; bad words are flagged.
 * - Admins manage them in the WordPress Comments screen, filtered to reviews,
 *   under the "Store Reviews" menu, and can add reviews themselves.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

const FFSTORE_REVIEW_TYPE = 'ffs_store_review';

/*
 * ---------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------------
 */

/**
 * Review settings with defaults.
 *
 * @return array{floating:bool,bad_words:string,min_len:int,max_len:int}
 */
function ffstore_reviews_settings(): array {
	$saved = get_option( 'ffstore_reviews_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();
	return array(
		'floating'  => isset( $saved['floating'] ) ? (bool) $saved['floating'] : true,
		'bad_words' => isset( $saved['bad_words'] ) ? (string) $saved['bad_words'] : "scam\nfake\nidiot\nstupid",
		'min_len'   => 20,
		'max_len'   => 1000,
	);
}

/*
 * ---------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------------
 */

/**
 * Post the reviews are attached to (the Reviews page).
 */
function ffstore_reviews_post_id(): int {
	return function_exists( 'ffstore_page_id' ) ? ffstore_page_id( 'reviews' ) : 0;
}

/**
 * Public display name: "Kasun P." style.
 *
 * @param WP_User $user User.
 */
function ffstore_review_display_name( WP_User $user ): string {
	$first = trim( (string) $user->first_name );
	$last  = trim( (string) $user->last_name );
	if ( '' !== $first ) {
		return $first . ( '' !== $last ? ' ' . mb_strtoupper( mb_substr( $last, 0, 1 ) ) . '.' : '' );
	}
	$name = trim( (string) $user->display_name );
	// Never show an email address or the login username (WordPress uses the
	// username as display name by default, and it is half of the login).
	$is_login = 0 === strcasecmp( $name, (string) $user->user_login ) || 0 === strcasecmp( $name, (string) $user->user_nicename );
	if ( '' === $name || $is_login || false !== strpos( $name, '@' ) ) {
		$name = __( 'Verified player', 'ffstore' );
	}
	return $name;
}

/**
 * Has this user a paid order (processing or completed)?
 *
 * @param int $user_id User ID.
 */
function ffstore_user_is_buyer( int $user_id ): bool {
	if ( ! $user_id || ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	$orders = wc_get_orders(
		array(
			'customer_id' => $user_id,
			'status'      => array( 'wc-processing', 'wc-completed' ),
			'limit'       => 1,
			'return'      => 'ids',
		)
	);
	return ! empty( $orders );
}

/**
 * Whether text contains a word from the bad-words list.
 *
 * @param string $text Review text.
 */
function ffstore_review_has_bad_words( string $text ): bool {
	$words = preg_split( '/[\r\n,]+/', ffstore_reviews_settings()['bad_words'] );
	foreach ( (array) $words as $word ) {
		$word = trim( (string) $word );
		if ( '' !== $word && preg_match( '/\b' . preg_quote( $word, '/' ) . '\b/iu', $text ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Rating summary for approved reviews (cached).
 *
 * @return array{avg:float,count:int,breakdown:array<int,int>}
 */
function ffstore_reviews_summary(): array {
	$cached = get_transient( 'ffstore_reviews_summary' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- aggregate query, cached in a transient.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT m.meta_value AS rating, COUNT(*) AS total
			FROM {$wpdb->comments} c
			INNER JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = %s
			WHERE c.comment_type = %s AND c.comment_approved = '1' AND c.comment_parent = 0
			GROUP BY m.meta_value",
			'ffs_rating',
			FFSTORE_REVIEW_TYPE
		)
	);
	$breakdown = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
	$sum       = 0;
	$count     = 0;
	foreach ( (array) $rows as $row ) {
		$r = max( 1, min( 5, (int) $row->rating ) );
		$breakdown[ $r ] += (int) $row->total;
		$sum             += $r * (int) $row->total;
		$count           += (int) $row->total;
	}
	$summary = array(
		'avg'       => $count ? round( $sum / $count, 1 ) : 0.0,
		'count'     => $count,
		'breakdown' => $breakdown,
	);
	set_transient( 'ffstore_reviews_summary', $summary, DAY_IN_SECONDS );
	return $summary;
}

/**
 * Clear caches when a review changes.
 *
 * @param int|WP_Comment $comment Comment or ID.
 */
function ffstore_reviews_flush( $comment = 0 ): void {
	$comment = get_comment( $comment );
	if ( $comment && FFSTORE_REVIEW_TYPE !== $comment->comment_type && ! $comment->comment_parent ) {
		return;
	}
	delete_transient( 'ffstore_reviews_summary' );
	delete_transient( 'ffstore_reviews_pending' );
}

// WordPress's own /wp/v2/comments API must not list store reviews (it would
// show reviewer Gravatar hashes, i.e. hashed emails). The theme's ffs/v1 API
// returns only name, stars and text.
add_filter(
	'rest_comment_query',
	static function ( array $args ): array {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			$args['type__not_in'] = array_merge( (array) ( $args['type__not_in'] ?? array() ), array( FFSTORE_REVIEW_TYPE ) );
		}
		return $args;
	}
);
add_action( 'wp_insert_comment', 'ffstore_reviews_flush' );
add_action( 'edit_comment', 'ffstore_reviews_flush' );
add_action( 'deleted_comment', 'ffstore_reviews_flush' );
add_action( 'trashed_comment', 'ffstore_reviews_flush' );
add_action( 'untrashed_comment', 'ffstore_reviews_flush' );
add_action( 'spammed_comment', 'ffstore_reviews_flush' );
add_action( 'unspammed_comment', 'ffstore_reviews_flush' );
add_action(
	'transition_comment_status',
	static function ( $new, $old, $comment ) {
		ffstore_reviews_flush( $comment );
	},
	10,
	3
);
add_action(
	'updated_comment_meta',
	static function ( $meta_id, $comment_id, $key ) {
		if ( 'ffs_rating' === $key ) {
			ffstore_reviews_flush( (int) $comment_id );
		}
	},
	10,
	3
);

/**
 * Approved reviews for display (no dates, no emails).
 *
 * @param int $page     Page number.
 * @param int $per_page Per page.
 * @return array{items:array<int,array<string,mixed>>,total:int,pages:int}
 */
function ffstore_reviews_page( int $page = 1, int $per_page = 10 ): array {
	$per_page = max( 1, min( 20, $per_page ) );
	$page     = max( 1, $page );
	$base     = array(
		'type'   => FFSTORE_REVIEW_TYPE,
		'status' => 'approve',
		'parent' => 0,
	);
	$total    = (int) get_comments( $base + array( 'count' => true ) );
	$comments = get_comments(
		$base + array(
			'number'  => $per_page,
			'offset'  => ( $page - 1 ) * $per_page,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);

	// All store replies for this page in one query (not one query per review).
	$replies = array();
	if ( $comments ) {
		$reply_rows = get_comments(
			array(
				'parent__in'                => array_map( static fn( $c ) => (int) $c->comment_ID, $comments ),
				'status'                    => 'approve',
				'orderby'                   => 'comment_date_gmt',
				'order'                     => 'ASC',
				'update_comment_meta_cache' => false,
			)
		);
		foreach ( $reply_rows as $r ) {
			$replies[ (int) $r->comment_parent ] = $replies[ (int) $r->comment_parent ] ?? (string) $r->comment_content;
		}
	}

	$items = array();
	foreach ( $comments as $c ) {
		$items[] = array(
			'name'     => (string) $c->comment_author,
			'rating'   => max( 1, min( 5, (int) get_comment_meta( (int) $c->comment_ID, 'ffs_rating', true ) ) ),
			'text'     => (string) $c->comment_content,
			'verified' => (bool) get_comment_meta( (int) $c->comment_ID, 'ffs_verified', true ),
			'reply'    => $replies[ (int) $c->comment_ID ] ?? '',
		);
	}

	return array(
		'items' => $items,
		'total' => $total,
		'pages' => (int) ceil( $total / $per_page ),
	);
}

/**
 * The current user's own review, if any (pending or approved).
 *
 * @return WP_Comment|null
 */
function ffstore_my_review(): ?WP_Comment {
	$uid = get_current_user_id();
	if ( ! $uid ) {
		return null;
	}
	$found = get_comments(
		array(
			'type'    => FFSTORE_REVIEW_TYPE,
			'user_id' => $uid,
			'parent'  => 0,
			'status'  => 'all',
			'number'  => 1,
		)
	);
	return $found ? $found[0] : null;
}

/*
 * ---------------------------------------------------------------------------
 * Moderation safety net: customer reviews are never auto-approved.
 * ---------------------------------------------------------------------------
 */
add_filter(
	'pre_comment_approved',
	static function ( $approved, $data ) {
		if ( FFSTORE_REVIEW_TYPE === ( $data['comment_type'] ?? '' ) && 'spam' !== $approved && 'trash' !== $approved ) {
			return 0;
		}
		return $approved;
	},
	99,
	2
);

/*
 * ---------------------------------------------------------------------------
 * REST API: GET ffs/v1/reviews, GET ffs/v1/reviews/me, POST ffs/v1/reviews
 * ---------------------------------------------------------------------------
 */
add_action( 'rest_api_init', 'ffstore_reviews_rest_routes' );

/**
 * Register routes.
 */
function ffstore_reviews_rest_routes(): void {
	register_rest_route(
		'ffs/v1',
		'/reviews',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'     => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'sanitize_callback' => 'absint' ),
					'per_page' => array( 'type' => 'integer', 'default' => 10, 'minimum' => 1, 'maximum' => 20, 'sanitize_callback' => 'absint' ),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					$data            = ffstore_reviews_page( (int) $req['page'], (int) $req['per_page'] );
					$data['summary'] = ffstore_reviews_summary();
					return rest_ensure_response( $data );
				},
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => static fn() => is_user_logged_in(),
				'args'                => array(
					'rating'  => array( 'type' => 'integer', 'required' => true, 'minimum' => 1, 'maximum' => 5 ),
					'text'    => array( 'type' => 'string', 'required' => true ),
					'website' => array( 'type' => 'string', 'default' => '' ), // Honeypot.
				),
				'callback'            => 'ffstore_reviews_rest_submit',
			),
		)
	);

	register_rest_route(
		'ffs/v1',
		'/reviews/me',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => static fn() => is_user_logged_in(),
			'callback'            => static function () {
				$mine = ffstore_my_review();
				return rest_ensure_response(
					$mine ? array(
						'exists' => true,
						'status' => '1' === (string) $mine->comment_approved ? 'approved' : 'pending',
						'rating' => (int) get_comment_meta( (int) $mine->comment_ID, 'ffs_rating', true ),
						'text'   => (string) $mine->comment_content,
					) : array( 'exists' => false )
				);
			},
		)
	);
}

/**
 * Handle a customer review submission.
 *
 * @param WP_REST_Request $req Request.
 * @return WP_REST_Response|WP_Error
 */
function ffstore_reviews_rest_submit( WP_REST_Request $req ) {
	$settings = ffstore_reviews_settings();
	$user     = wp_get_current_user();

	// Honeypot: pretend success, store nothing.
	if ( '' !== trim( (string) $req['website'] ) ) {
		return rest_ensure_response( array( 'status' => 'pending' ) );
	}

	$text = trim( sanitize_textarea_field( (string) $req['text'] ) );
	$len  = mb_strlen( $text );
	if ( $len < $settings['min_len'] || $len > $settings['max_len'] ) {
		return new WP_Error(
			'ffs_review_length',
			/* translators: 1: min chars, 2: max chars */
			sprintf( __( 'Please write between %1$d and %2$d characters.', 'ffstore' ), $settings['min_len'], $settings['max_len'] ),
			array( 'status' => 400 )
		);
	}

	// Rate limits (fixed hourly windows): 3 per user and 10 per IP.
	$ip     = ffstore_client_ip();
	$u_key  = ffstore_contact_rl_key( 'rvu', (string) $user->ID, HOUR_IN_SECONDS );
	$ip_key = ffstore_contact_rl_key( 'rvip', substr( md5( wp_salt( 'nonce' ) . $ip ), 0, 16 ), HOUR_IN_SECONDS );
	if ( ffstore_contact_rl_over( $u_key, 3 ) || ffstore_contact_rl_over( $ip_key, 10 ) ) {
		return new WP_Error( 'ffs_review_rate', __( 'Too many reviews. Please try again in an hour.', 'ffstore' ), array( 'status' => 429 ) );
	}
	ffstore_contact_rl_add( $u_key, HOUR_IN_SECONDS );
	ffstore_contact_rl_add( $ip_key, HOUR_IN_SECONDS );

	$post_id = ffstore_reviews_post_id();
	if ( ! $post_id ) {
		return new WP_Error( 'ffs_review_setup', __( 'Reviews are not set up yet.', 'ffstore' ), array( 'status' => 500 ) );
	}

	$rating = max( 1, min( 5, (int) $req['rating'] ) );
	$mine   = ffstore_my_review();

	if ( $mine ) {
		// Editing sends the review back to the approval queue.
		wp_update_comment(
			array(
				'comment_ID'       => (int) $mine->comment_ID,
				'comment_content'  => $text,
				'comment_approved' => 0,
			)
		);
		$comment_id = (int) $mine->comment_ID;
	} else {
		$comment_id = (int) wp_insert_comment(
			array(
				'comment_post_ID'      => $post_id,
				'comment_author'       => ffstore_review_display_name( $user ),
				'comment_author_email' => $user->user_email,
				'comment_author_IP'    => $ip,
				'comment_agent'        => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 254 ) : '',
				'comment_content'      => $text,
				'comment_type'         => FFSTORE_REVIEW_TYPE,
				'comment_approved'     => 0,
				'user_id'              => $user->ID,
			)
		);
	}

	if ( ! $comment_id ) {
		return new WP_Error( 'ffs_review_save', __( 'Could not save your review. Please try again.', 'ffstore' ), array( 'status' => 500 ) );
	}

	update_comment_meta( $comment_id, 'ffs_rating', $rating );
	update_comment_meta( $comment_id, 'ffs_verified', ffstore_user_is_buyer( (int) $user->ID ) ? 1 : 0 );
	update_comment_meta( $comment_id, 'ffs_flagged', ffstore_review_has_bad_words( $text ) ? 1 : 0 );

	// WordPress "Disallowed Comment Keys" list: straight to trash.
	$author = ffstore_review_display_name( $user );
	if ( wp_check_comment_disallowed_list( $author, $user->user_email, '', $text, $ip, '' ) ) {
		wp_trash_comment( $comment_id );
	} else {
		wp_notify_moderator( $comment_id );
	}

	ffstore_reviews_flush( $comment_id );

	return rest_ensure_response(
		array(
			'status'  => 'pending',
			'message' => __( 'Thanks! Your review will appear after approval.', 'ffstore' ),
		)
	);
}

/*
 * ---------------------------------------------------------------------------
 * Front end: floating button + drawer, settings for JS
 * ---------------------------------------------------------------------------
 */

/**
 * Whether the floating reviews button is shown on this page.
 */
function ffstore_reviews_floating_enabled(): bool {
	$on = ffstore_reviews_settings()['floating'];
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
		$on = false;
	}
	return (bool) apply_filters( 'ffstore_reviews_floating_enabled', $on );
}

add_action(
	'wp_footer',
	static function () {
		if ( ffstore_reviews_floating_enabled() || ( function_exists( 'is_page' ) && ffstore_reviews_post_id() && is_page( ffstore_reviews_post_id() ) ) ) {
			get_template_part( 'template-parts/reviews/drawer' );
		}
	},
	6
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$settings = ffstore_reviews_settings();
		wp_add_inline_script(
			'ffstore-main',
			'window.FFSTORE_REVIEWS = ' . wp_json_encode(
				array(
					'api'      => esc_url_raw( rest_url( 'ffs/v1/reviews' ) ),
					'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
					'loggedIn' => is_user_logged_in(),
					'minLen'   => $settings['min_len'],
					'maxLen'   => $settings['max_len'],
					'i18n'     => array(
						'verified' => __( 'Verified buyer', 'ffstore' ),
						'reply'    => __( 'Store reply', 'ffstore' ),
						'empty'    => __( 'No reviews yet. Be the first!', 'ffstore' ),
						'error'    => __( 'Something went wrong. Please try again.', 'ffstore' ),
						'pending'  => __( 'Your review is waiting for approval.', 'ffstore' ),
						'approved' => __( 'Your review is live. Editing it sends it back for approval.', 'ffstore' ),
						'stars'    => __( 'out of 5 stars', 'ffstore' ),
					),
				)
			) . ';',
			'before'
		);
	},
	30
);

// After login / sign-up from the drawer, come back with the form open.
add_filter(
	'woocommerce_registration_redirect',
	static function ( $url ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only flag; WooCommerce verified the form nonce.
		if ( ! empty( $_POST['ffs_rv'] ) && ! empty( $_POST['ffs_back'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			return add_query_arg( 'reviews', 'write', wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['ffs_back'] ) ), home_url( '/' ) ) );
		}
		return $url;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Admin: "Store Reviews" menu
 * ---------------------------------------------------------------------------
 */
const FFSTORE_REVIEWS_LIST_SLUG = 'edit-comments.php?comment_type=ffs_store_review';

add_action( 'admin_menu', 'ffstore_reviews_admin_menu' );

/**
 * Menu: All reviews (core Comments screen, filtered), Add review, Settings.
 */
function ffstore_reviews_admin_menu(): void {
	// Cached: cleared by ffstore_reviews_flush() whenever a review changes.
	$pending = get_transient( 'ffstore_reviews_pending' );
	if ( false === $pending ) {
		$pending = (int) get_comments(
			array(
				'type'   => FFSTORE_REVIEW_TYPE,
				'status' => 'hold',
				'count'  => true,
			)
		);
		set_transient( 'ffstore_reviews_pending', $pending, DAY_IN_SECONDS );
	}
	$pending = (int) $pending;
	$bubble  =$pending ? sprintf( ' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $pending ) : '';

	add_menu_page(
		__( 'Store Reviews', 'ffstore' ),
		__( 'Store Reviews', 'ffstore' ) . $bubble,
		'moderate_comments',
		FFSTORE_REVIEWS_LIST_SLUG,
		'',
		'dashicons-star-filled',
		26
	);
	add_submenu_page( FFSTORE_REVIEWS_LIST_SLUG, __( 'All reviews', 'ffstore' ), __( 'All reviews', 'ffstore' ), 'moderate_comments', FFSTORE_REVIEWS_LIST_SLUG );
	add_submenu_page( FFSTORE_REVIEWS_LIST_SLUG, __( 'Add review', 'ffstore' ), __( 'Add review', 'ffstore' ), 'moderate_comments', 'ffstore-add-review', 'ffstore_reviews_add_page' );
	add_submenu_page( FFSTORE_REVIEWS_LIST_SLUG, __( 'Review settings', 'ffstore' ), __( 'Settings', 'ffstore' ), 'manage_options', 'ffstore-review-settings', 'ffstore_reviews_settings_page' );
}

/**
 * Is the Comments screen showing store reviews?
 */
function ffstore_is_reviews_screen(): bool {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
	return 'edit-comments.php' === $pagenow && isset( $_GET['comment_type'] ) && FFSTORE_REVIEW_TYPE === sanitize_key( wp_unslash( $_GET['comment_type'] ) );
}

// Highlight our menu on the filtered Comments screen.
add_filter(
	'parent_file',
	static function ( $parent ) {
		return ffstore_is_reviews_screen() ? FFSTORE_REVIEWS_LIST_SLUG : $parent;
	}
);
add_filter(
	'submenu_file',
	static function ( $submenu ) {
		return ffstore_is_reviews_screen() ? FFSTORE_REVIEWS_LIST_SLUG : $submenu;
	}
);

// Keep store reviews out of the normal Comments screen (they have their own menu).
add_filter(
	'comments_list_table_query_args',
	static function ( array $args ): array {
		if ( empty( $args['type'] ) ) {
			$args['type__not_in'] = array_merge( (array) ( $args['type__not_in'] ?? array() ), array( FFSTORE_REVIEW_TYPE ) );
		}
		return $args;
	}
);

// Columns: rating + badges.
add_filter(
	'manage_edit-comments_columns',
	static function ( array $cols ): array {
		if ( ffstore_is_reviews_screen() ) {
			$new = array();
			foreach ( $cols as $key => $label ) {
				$new[ $key ] = $label;
				if ( 'author' === $key ) {
					$new['ffs_rating'] = __( 'Rating', 'ffstore' );
				}
			}
			$cols = $new;
		}
		return $cols;
	}
);
add_action(
	'manage_comments_custom_column',
	static function ( $column, $comment_id ) {
		if ( 'ffs_rating' !== $column ) {
			return;
		}
		$rating = (int) get_comment_meta( (int) $comment_id, 'ffs_rating', true );
		echo '<span style="color:#f5a623;font-size:15px;letter-spacing:1px">' . esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) ) . '</span><br>';
		if ( get_comment_meta( (int) $comment_id, 'ffs_flagged', true ) ) {
			echo '<span style="display:inline-block;margin-top:4px;padding:1px 6px;border-radius:3px;background:#d63638;color:#fff;font-size:11px">⚠ ' . esc_html__( 'Flagged', 'ffstore' ) . '</span> ';
		}
		if ( get_comment_meta( (int) $comment_id, 'ffs_verified', true ) ) {
			echo '<span style="display:inline-block;margin-top:4px;padding:1px 6px;border-radius:3px;background:#00a32a;color:#fff;font-size:11px">' . esc_html__( 'Verified buyer', 'ffstore' ) . '</span> ';
		}
		if ( get_comment_meta( (int) $comment_id, 'ffs_added_by', true ) ) {
			echo '<span style="display:inline-block;margin-top:4px;padding:1px 6px;border-radius:3px;background:#2271b1;color:#fff;font-size:11px">' . esc_html__( 'Added by admin', 'ffstore' ) . '</span>';
		}
	},
	10,
	2
);

// Edit screen: rating field.
add_action(
	'add_meta_boxes_comment',
	static function ( $comment ) {
		if ( FFSTORE_REVIEW_TYPE !== $comment->comment_type ) {
			return;
		}
		add_meta_box(
			'ffs-rating',
			__( 'Review rating', 'ffstore' ),
			static function ( $comment ) {
				$rating = (int) get_comment_meta( (int) $comment->comment_ID, 'ffs_rating', true );
				wp_nonce_field( 'ffs_rating_' . $comment->comment_ID, 'ffs_rating_nonce' );
				echo '<select name="ffs_rating">';
				for ( $i = 5; $i >= 1; $i-- ) {
					printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $i, selected( $rating, $i, false ), esc_html( str_repeat( '★', $i ) . ' (' . $i . ')' ) );
				}
				echo '</select>';
			},
			'comment',
			'normal'
		);
	}
);
add_action(
	'edit_comment',
	static function ( $comment_id ) {
		if ( ! isset( $_POST['ffs_rating'], $_POST['ffs_rating_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ffs_rating_nonce'] ) ), 'ffs_rating_' . $comment_id ) || ! current_user_can( 'edit_comment', $comment_id ) ) {
			return;
		}
		update_comment_meta( (int) $comment_id, 'ffs_rating', max( 1, min( 5, absint( $_POST['ffs_rating'] ) ) ) );
		update_comment_meta( (int) $comment_id, 'ffs_flagged', ffstore_review_has_bad_words( (string) get_comment_text( $comment_id ) ) ? 1 : 0 );
	}
);

/**
 * "Add review" admin page.
 */
function ffstore_reviews_add_page(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag.
	$added = isset( $_GET['added'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Add review', 'ffstore' ); ?></h1>
		<?php if ( $added ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Review published. It is now visible on the site.', 'ffstore' ); ?></p></div>
		<?php endif; ?>
		<?php if ( function_exists( 'WC' ) && 'yes' !== get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
			<div class="notice notice-warning">
				<p>
					<?php esc_html_e( 'Visitors can sign in to write reviews, but sign-up is off.', 'ffstore' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=account' ) ); ?>"><?php esc_html_e( 'Turn on “Allow customers to create an account on the My account page”', 'ffstore' ); ?></a>
				</p>
			</div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Publishes immediately. Use this for real customer feedback you received elsewhere (WhatsApp, Facebook, Discord…). Made-up reviews are not allowed by consumer law in the US and EU.', 'ffstore' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ffstore_add_review">
			<?php wp_nonce_field( 'ffstore_add_review' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ffs-name"><?php esc_html_e( 'Display name', 'ffstore' ); ?></label></th>
					<td><input id="ffs-name" name="ffs_name" type="text" class="regular-text" maxlength="60" required placeholder="Nimal K."></td>
				</tr>
				<tr>
					<th scope="row"><label for="ffs-stars"><?php esc_html_e( 'Stars', 'ffstore' ); ?></label></th>
					<td>
						<select id="ffs-stars" name="ffs_stars">
							<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
								<option value="<?php echo esc_attr( (string) $i ); ?>"><?php echo esc_html( str_repeat( '★', $i ) . ' (' . $i . ')' ); ?></option>
							<?php endfor; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffs-comment"><?php esc_html_e( 'Comment', 'ffstore' ); ?></label></th>
					<td><textarea id="ffs-comment" name="ffs_comment" rows="5" class="large-text" maxlength="1000" required></textarea></td>
				</tr>
			</table>
			<?php submit_button( __( 'Publish review', 'ffstore' ) ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_ffstore_add_review', 'ffstore_reviews_handle_add' );

/**
 * Save an admin-added review (published immediately).
 */
function ffstore_reviews_handle_add(): void {
	if ( ! current_user_can( 'moderate_comments' ) || ( function_exists( 'WC' ) && ! current_user_can( 'manage_woocommerce' ) ) ) {
		wp_die( esc_html__( 'You are not allowed to add reviews.', 'ffstore' ), 403 );
	}
	check_admin_referer( 'ffstore_add_review' );

	$name    = isset( $_POST['ffs_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['ffs_name'] ) ), 0, 60 ) : '';
	$stars   = isset( $_POST['ffs_stars'] ) ? max( 1, min( 5, absint( $_POST['ffs_stars'] ) ) ) : 5;
	$comment = isset( $_POST['ffs_comment'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['ffs_comment'] ) ), 0, 1000 ) : '';
	$post_id = ffstore_reviews_post_id();

	if ( '' === $name || '' === trim( $comment ) || ! $post_id ) {
		wp_die( esc_html__( 'Please fill in the name and comment.', 'ffstore' ) );
	}

	$id = (int) wp_insert_comment(
		array(
			'comment_post_ID'  => $post_id,
			'comment_author'   => $name,
			'comment_content'  => $comment,
			'comment_type'     => FFSTORE_REVIEW_TYPE,
			'comment_approved' => 1,
			'user_id'          => 0,
		)
	);
	if ( $id ) {
		update_comment_meta( $id, 'ffs_rating', $stars );
		update_comment_meta( $id, 'ffs_added_by', get_current_user_id() );
		ffstore_reviews_flush( $id );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=ffstore-add-review&added=1' ) );
	exit;
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ffstore_reviews',
			'ffstore_reviews_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $input ) {
					$input = is_array( $input ) ? $input : array();
					return array(
						'floating'  => ! empty( $input['floating'] ),
						'bad_words' => sanitize_textarea_field( (string) ( $input['bad_words'] ?? '' ) ),
					);
				},
			)
		);
	}
);

/**
 * Settings page.
 */
function ffstore_reviews_settings_page(): void {
	$s = ffstore_reviews_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Review settings', 'ffstore' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'ffstore_reviews' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Floating button', 'ffstore' ); ?></th>
					<td><label><input type="checkbox" name="ffstore_reviews_settings[floating]" value="1" <?php checked( $s['floating'] ); ?>> <?php esc_html_e( 'Show the “Reviews” button at the top right of every page', 'ffstore' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="ffs-bad-words"><?php esc_html_e( 'Flag these words', 'ffstore' ); ?></label></th>
					<td>
						<textarea id="ffs-bad-words" name="ffstore_reviews_settings[bad_words]" rows="8" class="large-text code"><?php echo esc_textarea( $s['bad_words'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One word per line. Reviews containing them get a red “Flagged” label. Every customer review always waits for your approval.', 'ffstore' ); ?></p>
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to Discussion settings */
								esc_html__( 'Words that should send a review straight to the trash go in %s.', 'ffstore' ),
								'<a href="' . esc_url( admin_url( 'options-discussion.php#disallowed_keys' ) ) . '">' . esc_html__( 'Settings → Discussion → Disallowed Comment Keys', 'ffstore' ) . '</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
