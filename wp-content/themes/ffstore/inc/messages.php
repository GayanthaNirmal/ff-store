<?php
/**
 * Contact messages inbox: every contact form message is saved and listed
 * under "Messages" in wp-admin (plus a Dashboard widget), so nothing is lost
 * even when an email fails to send.
 *
 * Listens to the existing `ffstore_contact_submitted` action, which fires
 * after the form passes its nonce, honeypot, rate-limit and field checks.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

const FFSTORE_MSG_TYPE = 'ffs_message';
const FFSTORE_MSG_SPAM = 'ffs_spam';

/**
 * Capability needed to read messages (admins by default).
 */
function ffstore_msg_cap(): string {
	return (string) apply_filters( 'ffstore_messages_capability', 'manage_options' );
}

add_action( 'init', 'ffstore_msg_register' );

/**
 * Private post type: never public, no front-end URL, no REST, not in sitemaps.
 */
function ffstore_msg_register(): void {
	$cap = ffstore_msg_cap();

	register_post_type(
		FFSTORE_MSG_TYPE,
		array(
			'labels'              => array(
				'name'               => __( 'Messages', 'ffstore' ),
				'singular_name'      => __( 'Message', 'ffstore' ),
				'menu_name'          => __( 'Messages', 'ffstore' ),
				'all_items'          => __( 'All messages', 'ffstore' ),
				'edit_item'          => __( 'Message', 'ffstore' ),
				'search_items'       => __( 'Search messages', 'ffstore' ),
				'not_found'          => __( 'No messages yet.', 'ffstore' ),
				'not_found_in_trash' => __( 'No messages in the trash.', 'ffstore' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'menu_position'       => 27,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			'delete_with_user'    => false,
			'map_meta_cap'        => false,
			'capabilities'        => array(
				'edit_post'              => $cap,
				'read_post'              => $cap,
				'delete_post'            => $cap,
				'edit_posts'             => $cap,
				'edit_others_posts'      => $cap,
				'edit_private_posts'     => $cap,
				'edit_published_posts'   => $cap,
				'delete_posts'           => $cap,
				'delete_others_posts'    => $cap,
				'delete_private_posts'   => $cap,
				'delete_published_posts' => $cap,
				'publish_posts'          => $cap,
				'read_private_posts'     => $cap,
				'read'                   => 'read',
				'create_posts'           => 'do_not_allow', // Messages only come from the form.
			),
		)
	);

	// Spam folder: hidden from "All", no email, not counted as unread, auto-deleted.
	register_post_status(
		FFSTORE_MSG_SPAM,
		array(
			'label'                     => _x( 'Spam', 'contact message status', 'ffstore' ),
			'public'                    => false,
			'internal'                  => false,
			'protected'                 => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => false,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of spam messages */
			'label_count'               => _n_noop( 'Spam <span class="count">(%s)</span>', 'Spam <span class="count">(%s)</span>', 'ffstore' ),
		)
	);
}

/*
 * ---------------------------------------------------------------------------
 * Save
 * ---------------------------------------------------------------------------
 */

add_action( 'ffstore_contact_submitted', 'ffstore_msg_store' );
add_action( 'ffstore_contact_spam', 'ffstore_msg_store_spam' );

/**
 * Save a contact form message (fields are already sanitised by the form handler).
 *
 * @param array{name:string,email:string,order:string,topic:string,message:string} $data Message.
 */
function ffstore_msg_store( array $data ): void {
	ffstore_msg_insert( $data, 'publish' );
}

/**
 * Save a message the spam check caught.
 *
 * @param array{name:string,email:string,order:string,topic:string,message:string} $data Message.
 */
function ffstore_msg_store_spam( array $data ): void {
	ffstore_msg_insert( $data, FFSTORE_MSG_SPAM );
}

/**
 * Insert one message.
 *
 * @param array<string, string> $data   Message.
 * @param string                $status 'publish' or spam.
 */
function ffstore_msg_insert( array $data, string $status ): void {
	wp_insert_post(
		array(
			'post_type'      => FFSTORE_MSG_TYPE,
			'post_status'    => $status,
			'post_author'    => 0, // From a visitor, never "Mine".
			'post_title'     => (string) ( $data['name'] ?? '' ),
			'post_content'   => (string) ( $data['message'] ?? '' ),
			// Email in the excerpt too, so the admin search box finds it.
			'post_excerpt'   => (string) ( $data['email'] ?? '' ),
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
			'meta_input'     => array(
				'_ffs_email' => (string) ( $data['email'] ?? '' ),
				'_ffs_order' => (string) ( $data['order'] ?? '' ),
				'_ffs_topic' => (string) ( $data['topic'] ?? 'other' ),
				'_ffs_read'  => '0',
			),
		)
	);
	ffstore_msg_flush_count();
}

/*
 * ---------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------------
 */

/**
 * Whether a message has been opened.
 *
 * @param int $id Post ID.
 */
function ffstore_msg_is_read( int $id ): bool {
	return '1' === (string) get_post_meta( $id, '_ffs_read', true );
}

/**
 * Number of unread messages. Cached, so the admin menu stays fast with
 * thousands of messages; the cache is cleared whenever a message changes.
 */
function ffstore_msg_unread_count(): int {
	$cached = get_transient( 'ffs_msg_unread' );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	$q = new WP_Query(
		array(
			'post_type'              => FFSTORE_MSG_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'meta_key'               => '_ffs_read', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'             => '0', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$count = (int) $q->found_posts;
	set_transient( 'ffs_msg_unread', $count, DAY_IN_SECONDS );
	return $count;
}

/**
 * Forget the cached unread count.
 */
function ffstore_msg_flush_count(): void {
	delete_transient( 'ffs_msg_unread' );
}

/**
 * Set read state (only writes when it changes).
 *
 * @param int  $id   Post ID.
 * @param bool $read Read?
 */
function ffstore_msg_set_read( int $id, bool $read ): void {
	if ( ffstore_msg_is_read( $id ) !== $read ) {
		update_post_meta( $id, '_ffs_read', $read ? '1' : '0' );
		ffstore_msg_flush_count();
	}
}

// Trash, restore, spam, delete: recount.
add_action(
	'transition_post_status',
	static function ( $new_status, $old_status, $post ) {
		if ( $post instanceof WP_Post && FFSTORE_MSG_TYPE === $post->post_type && $new_status !== $old_status ) {
			ffstore_msg_flush_count();
		}
	},
	10,
	3
);
add_action(
	'deleted_post',
	static function ( $post_id, $post = null ) {
		if ( $post instanceof WP_Post && FFSTORE_MSG_TYPE === $post->post_type ) {
			ffstore_msg_flush_count();
		}
	},
	10,
	2
);

/*
 * Daily cleanup: spam older than 30 days is deleted for good, in small
 * batches so it never slows the site. (Trash is emptied by WordPress itself.)
 */
add_action( 'init', 'ffstore_msg_schedule_cleanup' );

/**
 * Schedule the cleanup once.
 */
function ffstore_msg_schedule_cleanup(): void {
	if ( ! wp_next_scheduled( 'ffstore_msg_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ffstore_msg_cleanup' );
	}
}

add_action( 'switch_theme', static fn() => wp_clear_scheduled_hook( 'ffstore_msg_cleanup' ) );
add_action( 'ffstore_msg_cleanup', 'ffstore_msg_cleanup' );

/**
 * Delete old spam (max 200 per run).
 */
function ffstore_msg_cleanup(): void {
	$days = (int) apply_filters( 'ffstore_messages_spam_days', 30 );
	$ids  = get_posts(
		array(
			'post_type'      => FFSTORE_MSG_TYPE,
			'post_status'    => FFSTORE_MSG_SPAM,
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'date_query'     => array( array( 'before' => $days . ' days ago' ) ),
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}
}

/**
 * Readable topic label.
 *
 * @param int $id Post ID.
 */
function ffstore_msg_topic_label( int $id ): string {
	$key    = (string) get_post_meta( $id, '_ffs_topic', true );
	$topics = function_exists( 'ffstore_contact_topics' ) ? ffstore_contact_topics() : array();
	return $topics[ $key ] ?? ucfirst( $key );
}

/**
 * Order number, linked to the WooCommerce order when it exists.
 *
 * @param int $id Post ID.
 */
function ffstore_msg_order_html( int $id ): string {
	$raw = (string) get_post_meta( $id, '_ffs_order', true );
	if ( '' === $raw ) {
		return '—';
	}
	$num   = absint( preg_replace( '/\D+/', '', $raw ) );
	$order = ( $num && function_exists( 'wc_get_order' ) ) ? wc_get_order( $num ) : false;
	if ( $order && method_exists( $order, 'get_edit_order_url' ) ) {
		return sprintf( '<a href="%s">%s</a>', esc_url( $order->get_edit_order_url() ), esc_html( $raw ) );
	}
	return esc_html( $raw );
}

/**
 * Reply link (opens the admin's mail app, addressed to the customer).
 *
 * @param int $id Post ID.
 */
function ffstore_msg_reply_url( int $id ): string {
	$email = (string) get_post_meta( $id, '_ffs_email', true );
	/* translators: %s: message topic */
	$subject = sprintf( __( 'Re: %s', 'ffstore' ), ffstore_msg_topic_label( $id ) );
	return 'mailto:' . rawurlencode( $email ) . '?subject=' . rawurlencode( $subject );
}

/**
 * When the message was received, e.g. "5 mins ago" or a date for older ones.
 *
 * @param int $id Post ID.
 */
function ffstore_msg_when( int $id ): string {
	$time = (int) get_post_time( 'U', true, $id );
	if ( time() - $time < DAY_IN_SECONDS ) {
		/* translators: %s: time difference, e.g. "5 mins" */
		return sprintf( __( '%s ago', 'ffstore' ), human_time_diff( $time ) );
	}
	return (string) get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $id );
}

/*
 * ---------------------------------------------------------------------------
 * Admin: menu bubble, list table, single view
 * ---------------------------------------------------------------------------
 */

add_action( 'admin_menu', 'ffstore_msg_menu_bubble', 99 );

/**
 * Unread count bubble on the "Messages" menu item.
 */
function ffstore_msg_menu_bubble(): void {
	global $menu;
	if ( ! current_user_can( ffstore_msg_cap() ) || ! is_array( $menu ) ) {
		return;
	}
	$unread = ffstore_msg_unread_count();
	if ( ! $unread ) {
		return;
	}
	foreach ( $menu as $i => $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=' . FFSTORE_MSG_TYPE === $item[2] ) {
			$menu[ $i ][0] .= sprintf( ' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $unread ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			break;
		}
	}
}

add_filter( 'manage_' . FFSTORE_MSG_TYPE . '_posts_columns', 'ffstore_msg_columns' );

/**
 * List columns.
 *
 * @param array<string, string> $columns Columns.
 * @return array<string, string>
 */
function ffstore_msg_columns( array $columns ): array {
	return array(
		'cb'           => $columns['cb'] ?? '<input type="checkbox" />',
		'title'        => __( 'From', 'ffstore' ),
		'ffs_email'    => __( 'Email', 'ffstore' ),
		'ffs_topic'    => __( 'Topic', 'ffstore' ),
		'ffs_message'  => __( 'Message', 'ffstore' ),
		'ffs_order'    => __( 'Order', 'ffstore' ),
		'ffs_received' => __( 'Received', 'ffstore' ),
	);
}

add_action( 'manage_' . FFSTORE_MSG_TYPE . '_posts_custom_column', 'ffstore_msg_column', 10, 2 );

/**
 * Column values.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ffstore_msg_column( string $column, int $post_id ): void {
	switch ( $column ) {
		case 'ffs_email':
			$email = (string) get_post_meta( $post_id, '_ffs_email', true );
			printf( '<a href="%s">%s</a>', esc_url( ffstore_msg_reply_url( $post_id ) ), esc_html( $email ) );
			break;
		case 'ffs_topic':
			echo esc_html( ffstore_msg_topic_label( $post_id ) );
			break;
		case 'ffs_message':
			echo esc_html( wp_trim_words( (string) get_post_field( 'post_content', $post_id, 'raw' ), 16 ) );
			break;
		case 'ffs_order':
			echo wp_kses_post( ffstore_msg_order_html( $post_id ) );
			break;
		case 'ffs_received':
			echo esc_html( ffstore_msg_when( $post_id ) );
			break;
	}
}

add_filter( 'manage_edit-' . FFSTORE_MSG_TYPE . '_sortable_columns', 'ffstore_msg_sortable' );

/**
 * Sort by received date.
 *
 * @param array<string, string> $columns Sortable columns.
 * @return array<string, string>
 */
function ffstore_msg_sortable( array $columns ): array {
	$columns['ffs_received'] = 'date';
	return $columns;
}

add_filter( 'post_class', 'ffstore_msg_row_class', 10, 3 );

/**
 * Bold rows for unread messages.
 *
 * @param string[] $classes Classes.
 * @param string[] $_class  Extra classes.
 * @param int      $post_id Post ID.
 * @return string[]
 */
function ffstore_msg_row_class( array $classes, $_class, $post_id ): array {
	if ( is_admin() && FFSTORE_MSG_TYPE === get_post_type( (int) $post_id ) && ! ffstore_msg_is_read( (int) $post_id ) ) {
		$classes[] = 'ffs-unread';
	}
	return $classes;
}

add_filter( 'post_row_actions', 'ffstore_msg_row_actions', 10, 2 );

/**
 * Row actions: Open, Reply, Mark read/unread, Trash.
 *
 * @param array<string, string> $actions Actions.
 * @param WP_Post               $post    Post.
 * @return array<string, string>
 */
function ffstore_msg_row_actions( array $actions, $post ): array {
	if ( ! $post instanceof WP_Post || FFSTORE_MSG_TYPE !== $post->post_type ) {
		return $actions;
	}
	unset( $actions['inline hide-if-no-js'], $actions['view'] );

	$new = array();
	if ( isset( $actions['edit'] ) ) {
		$new['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $post->ID ) ), esc_html__( 'Open', 'ffstore' ) );
	}
	if ( 'publish' === $post->post_status ) {
		$new['reply'] = sprintf( '<a href="%s">%s</a>', esc_url( ffstore_msg_reply_url( $post->ID ) ), esc_html__( 'Reply', 'ffstore' ) );
		$read         = ffstore_msg_is_read( $post->ID );
		$new['ffs_toggle'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( ffstore_msg_toggle_url( $post->ID, ! $read ) ),
			$read ? esc_html__( 'Mark as unread', 'ffstore' ) : esc_html__( 'Mark as read', 'ffstore' )
		);
		$new['ffs_spam'] = sprintf( '<a href="%s">%s</a>', esc_url( ffstore_msg_spam_url( $post->ID, true ) ), esc_html__( 'Spam', 'ffstore' ) );
	} elseif ( FFSTORE_MSG_SPAM === $post->post_status ) {
		$new['ffs_spam'] = sprintf( '<a href="%s">%s</a>', esc_url( ffstore_msg_spam_url( $post->ID, false ) ), esc_html__( 'Not spam', 'ffstore' ) );
	}
	unset( $actions['edit'] );
	return $new + $actions;
}

/**
 * Signed URL to mark one message read/unread.
 *
 * @param int  $id   Post ID.
 * @param bool $read New state.
 */
function ffstore_msg_toggle_url( int $id, bool $read ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'ffstore_msg_toggle',
				'post'   => $id,
				'read'   => $read ? 1 : 0,
			),
			admin_url( 'admin-post.php' )
		),
		'ffstore_msg_toggle_' . $id
	);
}

add_action( 'admin_post_ffstore_msg_toggle', 'ffstore_msg_toggle' );

/**
 * Mark one message read/unread, then go back to the list.
 */
function ffstore_msg_toggle(): void {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'ffstore_msg_toggle_' . $id );
	if ( ! $id || FFSTORE_MSG_TYPE !== get_post_type( $id ) || ! current_user_can( ffstore_msg_cap() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'ffstore' ), 403 );
	}
	ffstore_msg_set_read( $id, ! empty( $_GET['read'] ) );
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . FFSTORE_MSG_TYPE ) );
	exit;
}

/**
 * Signed URL to move one message to / out of Spam.
 *
 * @param int  $id   Post ID.
 * @param bool $spam To spam?
 */
function ffstore_msg_spam_url( int $id, bool $spam ): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'ffstore_msg_spam',
				'post'   => $id,
				'spam'   => $spam ? 1 : 0,
			),
			admin_url( 'admin-post.php' )
		),
		'ffstore_msg_spam_' . $id
	);
}

add_action( 'admin_post_ffstore_msg_spam', 'ffstore_msg_spam_action' );

/**
 * Spam / Not spam for one message.
 */
function ffstore_msg_spam_action(): void {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'ffstore_msg_spam_' . $id );
	if ( ! $id || FFSTORE_MSG_TYPE !== get_post_type( $id ) || ! current_user_can( ffstore_msg_cap() ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'ffstore' ), 403 );
	}
	$spam = ! empty( $_GET['spam'] );
	wp_update_post(
		array(
			'ID'          => $id,
			'post_status' => $spam ? FFSTORE_MSG_SPAM : 'publish',
		)
	);
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . FFSTORE_MSG_TYPE . ( $spam ? '' : '&post_status=' . FFSTORE_MSG_SPAM ) ) );
	exit;
}

add_filter( 'bulk_actions-edit-' . FFSTORE_MSG_TYPE, 'ffstore_msg_bulk_actions' );

/**
 * Bulk actions: mark read/unread (Trash stays). No bulk "Edit".
 *
 * @param array<string, string> $actions Actions.
 * @return array<string, string>
 */
function ffstore_msg_bulk_actions( array $actions ): array {
	unset( $actions['edit'] );
	return array(
		'ffs_mark_read'   => __( 'Mark as read', 'ffstore' ),
		'ffs_mark_unread' => __( 'Mark as unread', 'ffstore' ),
		'ffs_mark_spam'   => __( 'Mark as spam', 'ffstore' ),
		'ffs_not_spam'    => __( 'Not spam', 'ffstore' ),
	) + $actions;
}

add_filter( 'handle_bulk_actions-edit-' . FFSTORE_MSG_TYPE, 'ffstore_msg_handle_bulk', 10, 3 );

/**
 * Apply bulk mark read/unread (WordPress has already checked the nonce).
 *
 * @param string $redirect Redirect URL.
 * @param string $action   Action.
 * @param int[]  $ids      Post IDs.
 */
function ffstore_msg_handle_bulk( string $redirect, string $action, array $ids ): string {
	if ( ! in_array( $action, array( 'ffs_mark_read', 'ffs_mark_unread', 'ffs_mark_spam', 'ffs_not_spam' ), true ) || ! current_user_can( ffstore_msg_cap() ) ) {
		return $redirect;
	}
	foreach ( array_slice( $ids, 0, 500 ) as $id ) {
		$id = (int) $id;
		if ( FFSTORE_MSG_TYPE !== get_post_type( $id ) ) {
			continue;
		}
		if ( 'ffs_mark_read' === $action || 'ffs_mark_unread' === $action ) {
			ffstore_msg_set_read( $id, 'ffs_mark_read' === $action );
		} else {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'ffs_mark_spam' === $action ? FFSTORE_MSG_SPAM : 'publish',
				)
			);
		}
	}
	ffstore_msg_flush_count();
	return $redirect;
}

add_filter( 'views_edit-' . FFSTORE_MSG_TYPE, 'ffstore_msg_views' );

/**
 * List filters: All | Unread | Trash.
 *
 * @param array<string, string> $views Views.
 * @return array<string, string>
 */
function ffstore_msg_views( array $views ): array {
	unset( $views['publish'], $views['mine'] );
	$unread  = ffstore_msg_unread_count();
	$current = ! empty( $_GET['ffs_unread'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
	if ( $current && isset( $views['all'] ) ) {
		$views['all'] = str_replace( ' class="current" aria-current="page"', '', $views['all'] );
	}
	$link   = sprintf(
		'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
		esc_url( admin_url( 'edit.php?post_type=' . FFSTORE_MSG_TYPE . '&ffs_unread=1' ) ),
		$current ? ' class="current" aria-current="page"' : '',
		esc_html__( 'Unread', 'ffstore' ),
		esc_html( number_format_i18n( $unread ) )
	);
	$all    = isset( $views['all'] ) ? array( 'all' => $views['all'] ) : array();
	return $all + array( 'ffs_unread' => $link ) + $views;
}

add_action( 'pre_get_posts', 'ffstore_msg_filter_unread' );

/**
 * "Unread" filter on the list screen.
 *
 * @param WP_Query $query Query.
 */
function ffstore_msg_filter_unread( WP_Query $query ): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
	if ( ! is_admin() || ! $query->is_main_query() || FFSTORE_MSG_TYPE !== $query->get( 'post_type' ) || empty( $_GET['ffs_unread'] ) ) {
		return;
	}
	$query->set( 'meta_key', '_ffs_read' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	$query->set( 'meta_value', '0' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
}

// Runs first on admin_menu (before the bubble below), so the unread count is already up to date.
add_action( 'admin_menu', 'ffstore_msg_mark_read_on_open', 1 );

/**
 * Opening a message marks it as read.
 */
function ffstore_msg_mark_read_on_open(): void {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen.
	if ( 'post.php' !== $pagenow || ( $_GET['action'] ?? '' ) !== 'edit' ) {
		return;
	}
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen.
	if ( $id && FFSTORE_MSG_TYPE === get_post_type( $id ) && current_user_can( ffstore_msg_cap() ) ) {
		ffstore_msg_set_read( $id, true );
	}
}

add_action( 'add_meta_boxes_' . FFSTORE_MSG_TYPE, 'ffstore_msg_meta_boxes' );

/**
 * Single message screen: read-only message box + actions box.
 */
function ffstore_msg_meta_boxes(): void {
	remove_meta_box( 'submitdiv', FFSTORE_MSG_TYPE, 'side' );
	remove_meta_box( 'slugdiv', FFSTORE_MSG_TYPE, 'normal' );
	add_meta_box( 'ffs-msg', __( 'Message', 'ffstore' ), 'ffstore_msg_box', FFSTORE_MSG_TYPE, 'normal', 'high' );
	add_meta_box( 'ffs-msg-actions', __( 'Actions', 'ffstore' ), 'ffstore_msg_actions_box', FFSTORE_MSG_TYPE, 'side', 'high' );
}

/**
 * Message details and text.
 *
 * @param WP_Post $post Post.
 */
function ffstore_msg_box( WP_Post $post ): void {
	$email = (string) get_post_meta( $post->ID, '_ffs_email', true );
	?>
	<table class="ffs-msg-meta">
		<tr><th><?php esc_html_e( 'From', 'ffstore' ); ?></th><td><?php echo esc_html( $post->post_title ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Email', 'ffstore' ); ?></th><td><a href="<?php echo esc_url( ffstore_msg_reply_url( $post->ID ) ); ?>"><?php echo esc_html( $email ); ?></a></td></tr>
		<tr><th><?php esc_html_e( 'Topic', 'ffstore' ); ?></th><td><?php echo esc_html( ffstore_msg_topic_label( $post->ID ) ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Order', 'ffstore' ); ?></th><td><?php echo wp_kses_post( ffstore_msg_order_html( $post->ID ) ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Received', 'ffstore' ); ?></th><td><?php echo esc_html( (string) get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post ) ); ?></td></tr>
	</table>
	<div class="ffs-msg-text"><?php echo nl2br( esc_html( $post->post_content ) ); ?></div>
	<?php
}

/**
 * Reply / mark unread / trash.
 *
 * @param WP_Post $post Post.
 */
function ffstore_msg_actions_box( WP_Post $post ): void {
	?>
	<p><a class="button button-primary button-large" href="<?php echo esc_url( ffstore_msg_reply_url( $post->ID ) ); ?>"><?php esc_html_e( 'Reply by email', 'ffstore' ); ?></a></p>
	<p class="description"><?php esc_html_e( 'Opens your email app with the customer’s address filled in.', 'ffstore' ); ?></p>
	<p><a href="<?php echo esc_url( ffstore_msg_toggle_url( $post->ID, false ) ); ?>"><?php esc_html_e( 'Mark as unread', 'ffstore' ); ?></a></p>
	<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
		<p><a class="submitdelete" style="color:#b32d2e" href="<?php echo esc_url( (string) get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to Trash', 'ffstore' ); ?></a></p>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . FFSTORE_MSG_TYPE ) ); ?>">&larr; <?php esc_html_e( 'All messages', 'ffstore' ); ?></a></p>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * Dashboard widget: latest messages
 * ---------------------------------------------------------------------------
 */

add_action( 'wp_dashboard_setup', 'ffstore_msg_dashboard_widget' );

/**
 * Register the widget for users who can read messages.
 */
function ffstore_msg_dashboard_widget(): void {
	if ( current_user_can( ffstore_msg_cap() ) ) {
		wp_add_dashboard_widget( 'ffs_messages', __( 'Contact messages', 'ffstore' ), 'ffstore_msg_dashboard_render' );
	}
}

/**
 * Latest 5 messages, unread in bold.
 */
function ffstore_msg_dashboard_render(): void {
	$posts  = get_posts(
		array(
			'post_type'      => FFSTORE_MSG_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 5,
		)
	);
	$unread = ffstore_msg_unread_count();
	if ( ! $posts ) {
		echo '<p>' . esc_html__( 'No messages yet. Messages sent from the Contact page show up here.', 'ffstore' ) . '</p>';
		return;
	}
	echo '<ul class="ffs-dash-msgs">';
	foreach ( $posts as $post ) {
		printf(
			'<li class="%1$s"><a href="%2$s"><strong>%3$s</strong> — %4$s</a><span>%5$s</span><p>%6$s</p></li>',
			ffstore_msg_is_read( $post->ID ) ? '' : 'ffs-unread',
			esc_url( (string) get_edit_post_link( $post->ID ) ),
			esc_html( $post->post_title ),
			esc_html( ffstore_msg_topic_label( $post->ID ) ),
			esc_html( ffstore_msg_when( $post->ID ) ),
			esc_html( wp_trim_words( $post->post_content, 14 ) )
		);
	}
	echo '</ul>';
	printf(
		'<p class="ffs-dash-msgs__foot"><a href="%s">%s</a>%s</p>',
		esc_url( admin_url( 'edit.php?post_type=' . FFSTORE_MSG_TYPE ) ),
		esc_html__( 'View all messages', 'ffstore' ),
		$unread ? ' · ' . esc_html( sprintf( /* translators: %d: unread messages */ _n( '%d unread', '%d unread', $unread, 'ffstore' ), $unread ) ) : ''
	);
}

/*
 * ---------------------------------------------------------------------------
 * Admin styles (only on these screens)
 * ---------------------------------------------------------------------------
 */

add_action( 'admin_head', 'ffstore_msg_admin_css' );

/**
 * Small inline styles for the list, single view and dashboard widget.
 */
function ffstore_msg_admin_css(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-' . FFSTORE_MSG_TYPE, FFSTORE_MSG_TYPE, 'dashboard' ), true ) ) {
		return;
	}
	?>
	<style>
		.post-type-ffs_message .page-title-action { display: none; }
		.post-type-ffs_message tr.ffs-unread td, .post-type-ffs_message tr.ffs-unread .row-title { font-weight: 600; }
		.post-type-ffs_message tr.ffs-unread .column-title .row-title::before { content: ""; display: inline-block; width: 8px; height: 8px; margin-right: 6px; border-radius: 50%; background: #d63638; vertical-align: middle; }
		.post-type-ffs_message .column-ffs_message { width: 34%; color: #50575e; }
		.post-type-ffs_message .column-ffs_received { width: 140px; }
		.ffs-msg-meta { border-collapse: collapse; margin-bottom: 16px; }
		.ffs-msg-meta th { padding: 6px 24px 6px 0; text-align: left; color: #646970; font-weight: 500; }
		.ffs-msg-meta td { padding: 6px 0; }
		.ffs-msg-text { padding: 16px; border-radius: 6px; background: #f6f7f7; font-size: 14px; line-height: 1.6; white-space: normal; word-wrap: break-word; }
		.ffs-dash-msgs { margin: 0; }
		.ffs-dash-msgs li { margin: 0; padding: 10px 0; border-bottom: 1px solid #f0f0f1; }
		.ffs-dash-msgs li > span { float: right; color: #8c8f94; font-size: 12px; }
		.ffs-dash-msgs li p { margin: 4px 0 0; color: #50575e; }
		.ffs-dash-msgs li:not(.ffs-unread) strong { font-weight: 500; }
		.ffs-dash-msgs li.ffs-unread a::before { content: ""; display: inline-block; width: 7px; height: 7px; margin-right: 6px; border-radius: 50%; background: #d63638; vertical-align: middle; }
		.ffs-dash-msgs__foot { margin: 12px 0 0; }
	</style>
	<?php
}
