<?php
/**
 * Contact form: posts to admin-post.php, emails the store, redirects back.
 * Nonce, honeypot, per-IP rate limit, header-injection safe fields.
 * Works with SMTP plugins (it uses wp_mail) and fires an action for others.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Topics shown in the form (value => label).
 *
 * @return array<string, string>
 */
function ffstore_contact_topics(): array {
	return (array) apply_filters(
		'ffstore_contact_topics',
		array(
			'order'    => __( 'Help with my order', 'ffstore' ),
			'account'  => __( 'Problem with an account I bought', 'ffstore' ),
			'presale'  => __( 'Question before buying', 'ffstore' ),
			'sell'     => __( 'I want to sell my account', 'ffstore' ),
			'other'    => __( 'Something else', 'ffstore' ),
		)
	);
}

/**
 * Where messages go: Customizer support email, else the site admin email.
 */
function ffstore_contact_recipient(): string {
	$email = sanitize_email( ffstore_opt( 'support_email' ) );
	return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
}

/*
 * ---------------------------------------------------------------------------
 * Protection helpers
 * Layers, cheapest first: POST only → same-site Origin/Referer → nonce →
 * honeypot → signed time token (too fast = bot) → rate limits (per IP,
 * per email, whole site) → field checks → duplicate check → spam check.
 * Spam is kept in a Spam folder without an email; the sender still sees
 * "sent", so bots learn nothing.
 * ---------------------------------------------------------------------------
 */

/**
 * Limits (filterable). Windows are fixed (per clock hour / day).
 *
 * @return array{ip_hour:int,ip_day:int,email_hour:int,site_hour:int,min_seconds:int,max_age:int,max_links:int}
 */
function ffstore_contact_limits(): array {
	return (array) apply_filters(
		'ffstore_contact_limits',
		array(
			'ip_hour'     => 5,    // Messages per visitor IP per hour.
			'ip_day'      => 15,   // Messages per visitor IP per day.
			'email_hour'  => 3,    // Messages per email address per hour.
			'site_hour'   => 100,  // All messages per hour (flood guard for the database).
			'min_seconds' => 3,    // Faster than this after the page loaded = bot.
			'max_age'     => DAY_IN_SECONDS, // Form older than this must be reloaded.
			'max_links'   => 2,    // More links than this = spam.
		)
	);
}

/**
 * Visitor IP. Behind Cloudflare or a proxy, restore the real IP at server
 * level, or filter this; never trust X-Forwarded-For blindly (it can be faked).
 */
function ffstore_client_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = (string) apply_filters( 'ffstore_client_ip', $ip );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * Signed "page loaded at" token for the form. Cannot be forged without the
 * site's secret salt.
 */
function ffstore_contact_token(): string {
	$t = time();
	return $t . '.' . substr( hash_hmac( 'sha256', 'ffs_contact|' . $t, wp_salt( 'nonce' ) ), 0, 24 );
}

/**
 * Seconds since the form was loaded, or null when the token is missing/forged.
 *
 * @param string $token Token from the form.
 */
function ffstore_contact_token_age( string $token ): ?int {
	$parts = explode( '.', $token );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return null;
	}
	$expected = substr( hash_hmac( 'sha256', 'ffs_contact|' . $parts[0], wp_salt( 'nonce' ) ), 0, 24 );
	if ( ! hash_equals( $expected, $parts[1] ) ) {
		return null;
	}
	return time() - (int) $parts[0];
}

/**
 * The request was sent from a page on this site (blocks other sites and
 * scripts that do not send a matching Origin/Referer header).
 */
function ffstore_contact_same_site(): bool {
	$src = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
	if ( '' === $src ) {
		$src = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
	}
	$host = strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return false;
	}
	$allowed = array_filter(
		array(
			strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			strtolower( (string) wp_parse_url( site_url(), PHP_URL_HOST ) ),
		)
	);
	return in_array( $host, $allowed, true );
}

/**
 * Rate-limit counter key for the current fixed window.
 *
 * @param string $name   Counter name.
 * @param string $who    Hashed subject ('' for whole site).
 * @param int    $window Window length in seconds.
 */
function ffstore_contact_rl_key( string $name, string $who, int $window ): string {
	return 'ffs_rl_' . $name . '_' . $who . '_' . (int) floor( time() / $window );
}

/**
 * Over the limit?
 *
 * @param string $key Counter key.
 * @param int    $max Limit.
 */
function ffstore_contact_rl_over( string $key, int $max ): bool {
	return (int) get_transient( $key ) >= $max;
}

/**
 * Count one message.
 *
 * @param string $key    Counter key.
 * @param int    $window Window length in seconds.
 */
function ffstore_contact_rl_add( string $key, int $window ): void {
	set_transient( $key, (int) get_transient( $key ) + 1, $window );
}

/**
 * Spam check: too many links, WordPress "Disallowed Comment Keys"
 * (Settings → Discussion), then Akismet when it is active with a key.
 *
 * @param array{name:string,email:string,order:string,topic:string,message:string} $data Message.
 * @param string                                                                     $ip   Visitor IP.
 */
function ffstore_contact_is_spam( array $data, string $ip ): bool {
	$links = preg_match_all( '~https?://|www\.|\[url~i', $data['name'] . ' ' . $data['message'] );
	if ( $links > ffstore_contact_limits()['max_links'] ) {
		return true;
	}

	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
	if ( function_exists( 'wp_check_comment_disallowed_list' ) && wp_check_comment_disallowed_list( $data['name'], $data['email'], '', $data['message'], $ip, $agent ) ) {
		return true;
	}

	if ( class_exists( 'Akismet' ) && is_callable( array( 'Akismet', 'get_api_key' ) ) && is_callable( array( 'Akismet', 'http_post' ) ) && Akismet::get_api_key() ) {
		$query    = http_build_query(
			array(
				'blog'                 => home_url(),
				'user_ip'              => $ip,
				'user_agent'           => $agent,
				'comment_type'         => 'contact-form',
				'comment_author'       => $data['name'],
				'comment_author_email' => $data['email'],
				'comment_content'      => $data['message'],
				'blog_lang'            => get_locale(),
				'blog_charset'         => get_option( 'blog_charset' ),
			)
		);
		$response = Akismet::http_post( $query, 'comment-check' );
		if ( is_array( $response ) && isset( $response[1] ) && 'true' === trim( (string) $response[1] ) ) {
			return true;
		}
	}

	return (bool) apply_filters( 'ffstore_contact_is_spam', false, $data );
}

// Keep the contact page out of page caches, so its nonce and token stay fresh.
add_action(
	'template_redirect',
	static function () {
		$id = function_exists( 'ffstore_page_id' ) ? (int) ffstore_page_id( 'contact' ) : 0;
		if ( $id && is_page( $id ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}
);

add_action( 'admin_post_nopriv_ffstore_contact', 'ffstore_contact_handle' );
add_action( 'admin_post_ffstore_contact', 'ffstore_contact_handle' );

/**
 * Handle a contact form submission.
 */
function ffstore_contact_handle(): void {
	$home = ffstore_page_url( 'contact', '#contact' );
	$back = wp_validate_redirect( (string) wp_get_referer(), $home );
	$back = remove_query_arg( array( 'sent', 'err' ), $back );
	$fail = static function ( string $code ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'err', $code, $back ) . '#contact-form' );
		exit;
	};
	// Bots get the same "sent" page as people, so they learn nothing.
	$fake_ok = static function () use ( $back ) {
		wp_safe_redirect( add_query_arg( 'sent', '1', $back ) . '#contact-form' );
		exit;
	};
	$limits = ffstore_contact_limits();

	// 1. Only form posts (no GET links, no other methods).
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '' ) ) {
		wp_safe_redirect( $home );
		exit;
	}

	// 2. Sent from this site (Postman-style requests without a matching Origin/Referer stop here).
	if ( ! ffstore_contact_same_site() ) {
		$fail( 'expired' );
	}

	// 3. Valid nonce from the form.
	if ( ! isset( $_POST['ffs_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ffs_contact_nonce'] ) ), 'ffstore_contact' ) ) {
		$fail( 'expired' );
	}

	// 4. Honeypot: bots fill every field.
	if ( ! empty( $_POST['ffs_company'] ) ) {
		$fake_ok();
	}

	// 5. Signed time token: forged/missing/old = reload; too fast = bot.
	$age = ffstore_contact_token_age( isset( $_POST['ffs_t'] ) ? sanitize_text_field( wp_unslash( $_POST['ffs_t'] ) ) : '' );
	if ( null === $age || $age > $limits['max_age'] ) {
		$fail( 'expired' );
	}
	if ( $age < $limits['min_seconds'] ) {
		$fake_ok();
	}

	// 6. Rate limits: per IP (hour + day) and for the whole site.
	$ip      = ffstore_client_ip();
	$ip_hash = substr( md5( wp_salt( 'nonce' ) . $ip ), 0, 16 );
	$k_ip_h  = ffstore_contact_rl_key( 'iph', $ip_hash, HOUR_IN_SECONDS );
	$k_ip_d  = ffstore_contact_rl_key( 'ipd', $ip_hash, DAY_IN_SECONDS );
	$k_site  = ffstore_contact_rl_key( 'site', 'all', HOUR_IN_SECONDS );
	if ( ffstore_contact_rl_over( $k_ip_h, $limits['ip_hour'] ) || ffstore_contact_rl_over( $k_ip_d, $limits['ip_day'] ) ) {
		$fail( 'rate' );
	}
	if ( ffstore_contact_rl_over( $k_site, $limits['site_hour'] ) ) {
		$fail( 'busy' );
	}

	$name    = isset( $_POST['ffs_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['ffs_name'] ) ), 0, 80 ) : '';
	$email   = isset( $_POST['ffs_email'] ) ? sanitize_email( wp_unslash( $_POST['ffs_email'] ) ) : '';
	$order   = isset( $_POST['ffs_order'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['ffs_order'] ) ), 0, 30 ) : '';
	$topic   = isset( $_POST['ffs_topic'] ) ? sanitize_key( wp_unslash( $_POST['ffs_topic'] ) ) : 'other';
	$message = isset( $_POST['ffs_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['ffs_message'] ) ), 0, 3000 ) : '';
	$topics  = ffstore_contact_topics();

	if ( '' === $name || ! is_email( $email ) || mb_strlen( trim( $message ) ) < 10 ) {
		$fail( 'fields' );
	}
	if ( ! isset( $topics[ $topic ] ) ) {
		$topic = 'other';
	}

	// 7. Per email address.
	$k_mail = ffstore_contact_rl_key( 'mail', substr( md5( strtolower( $email ) ), 0, 16 ), HOUR_IN_SECONDS );
	if ( ffstore_contact_rl_over( $k_mail, $limits['email_hour'] ) ) {
		$fail( 'rate' );
	}

	// 8. Same message again within a day (double click, resend, bot loop): keep one.
	$k_dup = 'ffs_dup_' . md5( strtolower( $email ) . '|' . trim( $message ) );
	if ( get_transient( $k_dup ) ) {
		$fake_ok();
	}

	foreach ( array( $k_ip_h, $k_site, $k_mail ) as $k ) {
		ffstore_contact_rl_add( $k, HOUR_IN_SECONDS );
	}
	ffstore_contact_rl_add( $k_ip_d, DAY_IN_SECONDS );
	set_transient( $k_dup, 1, DAY_IN_SECONDS );

	$data = compact( 'name', 'email', 'order', 'topic', 'message' );

	// 9. Spam: saved in the Spam folder, no email, sender sees "sent".
	if ( ffstore_contact_is_spam( $data, $ip ) ) {
		do_action( 'ffstore_contact_spam', $data );
		$fake_ok();
	}

	// Strip line breaks from anything that goes into headers / subject.
	$safe_name = str_replace( array( "\r", "\n" ), ' ', $name );
	/* translators: 1: topic, 2: customer name */
	$subject = sprintf( __( '[Contact] %1$s — %2$s', 'ffstore' ), $topics[ $topic ], $safe_name );
	$body    = implode(
		"\n",
		array(
			__( 'Name:', 'ffstore' ) . ' ' . $name,
			__( 'Email:', 'ffstore' ) . ' ' . $email,
			__( 'Order number:', 'ffstore' ) . ' ' . ( '' !== $order ? $order : '—' ),
			__( 'Topic:', 'ffstore' ) . ' ' . $topics[ $topic ],
			'',
			$message,
			'',
			'— ' . home_url( '/' ),
		)
	);
	$headers = array( 'Reply-To: ' . $safe_name . ' <' . $email . '>' );

	do_action( 'ffstore_contact_submitted', $data );

	$sent = wp_mail( ffstore_contact_recipient(), $subject, $body, $headers );
	if ( ! $sent ) {
		$fail( 'mail' );
	}

	wp_safe_redirect( add_query_arg( 'sent', '1', $back ) . '#contact-form' );
	exit;
}

/**
 * Message shown above the form after a redirect.
 *
 * @return array{type:string,text:string}|null
 */
function ffstore_contact_notice(): ?array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only flags.
	if ( isset( $_GET['sent'] ) ) {
		return array(
			'type' => 'ok',
			'text' => __( 'Thanks! Your message has been sent. We usually reply within an hour.', 'ffstore' ),
		);
	}
	$err = isset( $_GET['err'] ) ? sanitize_key( wp_unslash( $_GET['err'] ) ) : '';
	// phpcs:enable
	$map = array(
		'fields'  => __( 'Please add your name, a valid email and a message (10+ characters).', 'ffstore' ),
		'rate'    => __( 'Too many messages. Please try again in an hour, or message us on WhatsApp.', 'ffstore' ),
		'busy'    => __( 'We are getting a lot of messages right now. Please try again a little later, or message us on WhatsApp.', 'ffstore' ),
		'expired' => __( 'The form expired. Please send it again.', 'ffstore' ),
		'mail'    => __( 'We could not send your message right now. Please message us on WhatsApp or Discord.', 'ffstore' ),
	);
	return isset( $map[ $err ] ) ? array( 'type' => 'err', 'text' => $map[ $err ] ) : null;
}
