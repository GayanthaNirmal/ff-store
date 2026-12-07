<?php
/**
 * Account login vault + delivery.
 *
 * - Logins are encrypted with XChaCha20-Poly1305 (libsodium, built into PHP and
 *   WordPress). The key lives in wp-config.php (FFSTORE_VAULT_KEY), never in the
 *   database, so a stolen database alone cannot reveal any login.
 * - Each encrypted value is bound to its product / order item (additional data),
 *   so it cannot be copied onto another order.
 * - After payment, "automatic" accounts are copied onto the order item and the
 *   order is completed. "Manual" accounts (and orders held for review) wait for
 *   the shop manager in the order's "Account delivery" box.
 * - The buyer sees the login on the thank-you page and in My Account → Orders,
 *   only for their own order. Emails carry a link (login only if enabled).
 * - Every reveal / delivery is written to order notes or the product log.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/*
 * ---------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------------
 */

/**
 * Delivery settings with defaults.
 *
 * @return array{hold_over:float,email_details:bool}
 */
function ffstore_vault_settings(): array {
	$s = get_option( 'ffstore_delivery', array() );
	$s = is_array( $s ) ? $s : array();
	return array(
		'hold_over'     => isset( $s['hold_over'] ) ? max( 0, (float) $s['hold_over'] ) : 100.0,
		'email_details' => ! empty( $s['email_details'] ),
	);
}

/*
 * ---------------------------------------------------------------------------
 * Crypto
 * ---------------------------------------------------------------------------
 */

/**
 * Raw 32-byte key from wp-config.php, or null.
 */
function ffstore_vault_key(): ?string {
	if ( ! defined( 'FFSTORE_VAULT_KEY' ) || ! is_string( FFSTORE_VAULT_KEY ) ) {
		return null;
	}
	$raw = base64_decode( FFSTORE_VAULT_KEY, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- key encoding.
	return ( is_string( $raw ) && SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES === strlen( $raw ) ) ? $raw : null;
}

/**
 * Can logins be encrypted / read on this site?
 */
function ffstore_vault_ready(): bool {
	return function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) && null !== ffstore_vault_key();
}

/**
 * Additional data that ties a value to one product or order item.
 *
 * @param string $kind 'product' or 'item'.
 * @param int    $id   ID.
 */
function ffstore_vault_ad( string $kind, int $id ): string {
	return 'ffs:' . $kind . ':' . $id;
}

/**
 * Encrypt login data.
 *
 * @param array<string, string> $data Login data.
 * @param string                $ad   Additional data.
 * @return string "v1:base64" or '' on failure.
 */
function ffstore_vault_encrypt( array $data, string $ad ): string {
	$key = ffstore_vault_key();
	if ( null === $key ) {
		return '';
	}
	try {
		$nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
		$ct    = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( (string) wp_json_encode( $data ), $ad, $nonce, $key );
		if ( ! get_option( 'ffstore_vault_fp' ) ) {
			update_option( 'ffstore_vault_fp', ffstore_vault_fingerprint(), false );
		}
		return 'v1:' . base64_encode( $nonce . $ct ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary to text.
	} catch ( Exception $e ) {
		return '';
	}
}

/**
 * Decrypt login data.
 *
 * @param string $blob Stored value.
 * @param string $ad   Additional data.
 * @return array{login:string,password:string,notes:string}|null
 */
function ffstore_vault_decrypt( string $blob, string $ad ): ?array {
	$key = ffstore_vault_key();
	if ( null === $key || 0 !== strpos( $blob, 'v1:' ) ) {
		return null;
	}
	$raw = base64_decode( substr( $blob, 3 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	$len = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
	if ( ! is_string( $raw ) || strlen( $raw ) <= $len ) {
		return null;
	}
	try {
		$plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $raw, $len ), $ad, substr( $raw, 0, $len ), $key );
	} catch ( Exception $e ) {
		return null;
	}
	$data = is_string( $plain ) ? json_decode( $plain, true ) : null;
	if ( ! is_array( $data ) ) {
		return null;
	}
	return array(
		'login'    => (string) ( $data['login'] ?? '' ),
		'password' => (string) ( $data['password'] ?? '' ),
		'notes'    => (string) ( $data['notes'] ?? '' ),
	);
}

/**
 * Short fingerprint of the current key (to warn if the key was changed).
 */
function ffstore_vault_fingerprint(): string {
	$key = ffstore_vault_key();
	return null === $key ? '' : substr( hash( 'sha256', 'ffs-fp|' . $key ), 0, 16 );
}

/**
 * Read login fields from $_POST (passwords keep every character; only
 * invisible control characters are removed).
 *
 * @param string $login_key    Field name.
 * @param string $password_key Field name.
 * @param string $notes_key    Field name.
 * @param array<string, mixed>|null $source Source array (default $_POST).
 * @return array{login:string,password:string,notes:string}|null Null when all empty.
 */
function ffstore_vault_input( string $login_key, string $password_key, string $notes_key, ?array $source = null ): ?array {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers verify nonces.
	$src   = null === $source ? $_POST : $source;
	$clean = static function ( $v, int $max, bool $multiline ): string {
		$v = is_scalar( $v ) ? wp_unslash( (string) $v ) : '';
		$v = (string) preg_replace( $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', '', $v );
		return mb_substr( trim( $v ), 0, $max );
	};
	$data = array(
		'login'    => $clean( $src[ $login_key ] ?? '', 200, false ),
		'password' => $clean( $src[ $password_key ] ?? '', 200, false ),
		'notes'    => $clean( $src[ $notes_key ] ?? '', 2000, true ),
	);
	return ( '' === $data['login'] && '' === $data['password'] && '' === $data['notes'] ) ? null : $data;
}

/**
 * Product's saved login, decrypted.
 *
 * @param int $product_id Product ID.
 * @return array{login:string,password:string,notes:string}|null
 */
function ffstore_vault_product_data( int $product_id ): ?array {
	$blob = (string) get_post_meta( $product_id, '_ffs_vault', true );
	return '' === $blob ? null : ffstore_vault_decrypt( $blob, ffstore_vault_ad( 'product', $product_id ) );
}

/**
 * Add an entry to a product's vault log (last 50 kept).
 *
 * @param int    $product_id Product ID.
 * @param string $action     What happened.
 */
function ffstore_vault_log( int $product_id, string $action ): void {
	$log   = get_post_meta( $product_id, '_ffs_vault_log', true );
	$log   = is_array( $log ) ? $log : array();
	$log[] = array(
		't'    => time(),
		'user' => get_current_user_id(),
		'what' => sanitize_key( $action ),
	);
	update_post_meta( $product_id, '_ffs_vault_log', array_slice( $log, -50 ) );
}

/*
 * ---------------------------------------------------------------------------
 * Delivery
 * ---------------------------------------------------------------------------
 */

/**
 * Account lines of an order and their state.
 *
 * @param WC_Order $order Order.
 * @return array<int, array{item:WC_Order_Item_Product,product_id:int,state:string}> state: ready|waiting|held
 */
function ffstore_vault_order_rows( WC_Order $order ): array {
	$rows = array();
	$held = 'yes' === $order->get_meta( '_ffs_hold' );
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$pid = (int) $item->get_product_id();
		if ( ! $item->get_meta( '_ffs_vault' ) && ! ffstore_is_ff_account( $pid ) ) {
			continue;
		}
		$state             = $item->get_meta( '_ffs_vault' ) ? 'ready' : ( $held ? 'held' : 'waiting' );
		$rows[ (int) $item_id ] = array(
			'item'       => $item,
			'product_id' => $pid,
			'state'      => $state,
		);
	}
	return $rows;
}

/**
 * Put a login on an order item.
 *
 * @param WC_Order              $order Order.
 * @param WC_Order_Item_Product $item  Line item.
 * @param array<string, string> $data  Login data.
 * @param string                $how   'auto' or 'manual'.
 */
function ffstore_vault_attach_item( WC_Order $order, WC_Order_Item_Product $item, array $data, string $how ): bool {
	$blob = ffstore_vault_encrypt( $data, ffstore_vault_ad( 'item', (int) $item->get_id() ) );
	if ( '' === $blob ) {
		return false;
	}
	$item->update_meta_data( '_ffs_vault', $blob );
	$item->update_meta_data( '_ffs_delivered_at', (string) time() );
	$item->update_meta_data( '_ffs_delivered_by', 'manual' === $how ? 'manual:' . get_current_user_id() : 'auto' );
	$item->save();
	$order->add_order_note(
		sprintf(
			/* translators: 1: product name, 2: automatic/manual */
			__( 'Account login delivered for “%1$s” (%2$s).', 'ffstore' ),
			$item->get_name(),
			'manual' === $how ? __( 'manual', 'ffstore' ) : __( 'automatic', 'ffstore' )
		)
	);
	return true;
}

/**
 * Complete the order when every account line has its login.
 *
 * @param WC_Order $order Order.
 */
function ffstore_vault_maybe_complete( WC_Order $order ): void {
	$rows = ffstore_vault_order_rows( $order );
	if ( ! $rows || $order->has_status( 'completed' ) ) {
		return;
	}
	foreach ( $rows as $row ) {
		if ( 'ready' !== $row['state'] ) {
			return;
		}
	}
	// Do not auto-complete orders that also contain physical products.
	foreach ( $order->get_items() as $item ) {
		if ( $item instanceof WC_Order_Item_Product ) {
			$p = $item->get_product();
			if ( $p && ! $p->is_virtual() ) {
				return;
			}
		}
	}
	$order->update_status( 'completed', __( 'All account logins delivered.', 'ffstore' ) );
}

add_action( 'woocommerce_payment_complete', 'ffstore_vault_deliver_order', 20 );
add_action( 'woocommerce_order_status_processing', 'ffstore_vault_deliver_order', 20 );
add_action( 'woocommerce_order_status_completed', 'ffstore_vault_deliver_order', 20 );

/**
 * Deliver "automatic" accounts of a paid order (safe to call many times).
 *
 * @param int|WC_Order $order_id Order or ID.
 * @param bool         $approved Skip the review hold (shop manager approved).
 */
function ffstore_vault_deliver_order( $order_id, bool $approved = false ): void {
	static $running = array();
	$order = $order_id instanceof WC_Order ? $order_id : wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || isset( $running[ $order->get_id() ] ) || ! $order->is_paid() ) {
		return;
	}
	$running[ $order->get_id() ] = true;

	$settings  = ffstore_vault_settings();
	$approved  = $approved || 'yes' === $order->get_meta( '_ffs_approved' );
	$big       = $settings['hold_over'] > 0 && (float) $order->get_total() >= $settings['hold_over'];
	$delivered = 0;
	$need_hold = false;

	foreach ( ffstore_vault_order_rows( $order ) as $row ) {
		if ( 'ready' === $row['state'] ) {
			continue;
		}
		$pid = $row['product_id'];
		if ( 'manual' === get_post_meta( $pid, '_ffs_delivery', true ) || '' === (string) get_post_meta( $pid, '_ffs_vault', true ) ) {
			continue; // The shop manager adds it in the order screen.
		}
		if ( $big && ! $approved ) {
			$need_hold = true;
			continue;
		}
		$data = ffstore_vault_product_data( $pid );
		if ( null === $data ) {
			$order->add_order_note( sprintf( /* translators: %s: product name */ __( 'Could not read the saved login for “%s” (encryption key missing or changed). Deliver it manually.', 'ffstore' ), $row['item']->get_name() ) );
			continue;
		}
		if ( ffstore_vault_attach_item( $order, $row['item'], $data, 'auto' ) ) {
			++$delivered;
		}
	}

	if ( $need_hold && 'yes' !== $order->get_meta( '_ffs_hold' ) ) {
		$order->update_meta_data( '_ffs_hold', 'yes' );
		$order->save();
		$order->add_order_note(
			sprintf(
				/* translators: %s: amount */
				__( 'Held for review: order total is %s or more. Check the payment, then click “Approve & deliver” in the Account delivery box.', 'ffstore' ),
				wp_strip_all_tags( wc_price( $settings['hold_over'] ) )
			)
		);
	}

	if ( $delivered ) {
		ffstore_vault_maybe_complete( $order );
	}
	unset( $running[ $order->get_id() ] );
}

/*
 * ---------------------------------------------------------------------------
 * Buyer view: thank-you page + My Account → Orders → View
 * ---------------------------------------------------------------------------
 */

/**
 * Is the current visitor the buyer of this order?
 *
 * @param WC_Order $order Order.
 */
function ffstore_vault_customer_can_view( WC_Order $order ): bool {
	$customer = (int) $order->get_customer_id();
	if ( $customer ) {
		return get_current_user_id() === $customer;
	}
	// Guest order: only on the order-received page with the secret order key.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key is the secret.
	$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
	return function_exists( 'is_order_received_page' ) && is_order_received_page() && is_string( $key ) && '' !== $key && hash_equals( $order->get_order_key(), $key );
}

add_action( 'woocommerce_order_details_before_order_table', 'ffstore_vault_customer_block', 5 );

/**
 * Login card(s) above the order details table.
 *
 * @param WC_Order $order Order.
 */
function ffstore_vault_customer_block( $order ): void {
	if ( ! $order instanceof WC_Order || ! ffstore_vault_customer_can_view( $order ) ) {
		return;
	}
	$rows = ffstore_vault_order_rows( $order );
	if ( ! $rows ) {
		return;
	}
	$paid  = $order->is_paid();
	$cards = array();
	foreach ( $rows as $item_id => $row ) {
		$card = array(
			'name'  => $row['item']->get_name(),
			'state' => $paid ? $row['state'] : 'unpaid',
			'data'  => null,
		);
		if ( $paid && 'ready' === $row['state'] ) {
			$card['data'] = ffstore_vault_decrypt( (string) $row['item']->get_meta( '_ffs_vault' ), ffstore_vault_ad( 'item', $item_id ) );
			if ( null === $card['data'] ) {
				$card['state'] = 'waiting';
			} elseif ( ! $row['item']->get_meta( '_ffs_viewed_at' ) ) {
				$row['item']->update_meta_data( '_ffs_viewed_at', (string) time() );
				$row['item']->save();
				$order->add_order_note( sprintf( /* translators: %s: product name */ __( 'Buyer opened the login for “%s”.', 'ffstore' ), $row['item']->get_name() ) );
			}
		}
		$cards[] = $card;
	}
	get_template_part( 'template-parts/order/delivery', null, array( 'cards' => $cards ) );
}

// Instant delivery completes the order straight away: send only the
// "completed" email (it carries the login link), not "processing" as well.
add_filter(
	'woocommerce_email_enabled_customer_processing_order',
	static function ( $enabled, $order ) {
		if ( $enabled && $order instanceof WC_Order ) {
			$fresh = wc_get_order( $order->get_id() );
			if ( $fresh instanceof WC_Order && $fresh->has_status( 'completed' ) && ffstore_vault_order_rows( $fresh ) ) {
				return false;
			}
		}
		return $enabled;
	},
	10,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Emails: link to the login (and the login itself only if enabled)
 * ---------------------------------------------------------------------------
 */

/**
 * Where the buyer views the login.
 *
 * @param WC_Order $order Order.
 */
function ffstore_vault_view_url( WC_Order $order ): string {
	return $order->get_customer_id() ? $order->get_view_order_url() : $order->get_checkout_order_received_url();
}

add_action( 'woocommerce_email_before_order_table', 'ffstore_vault_email_block', 5, 4 );

/**
 * Add the delivery status / link to customer emails.
 *
 * @param WC_Order $order         Order.
 * @param bool     $sent_to_admin Admin email?
 * @param bool     $plain_text    Plain text?
 * @param mixed    $email         Email object.
 */
function ffstore_vault_email_block( $order, $sent_to_admin, $plain_text, $email = null ): void {
	unset( $email );
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! $order->is_paid() ) {
		return;
	}
	$rows = ffstore_vault_order_rows( $order );
	if ( ! $rows ) {
		return;
	}
	$ready = array_filter( $rows, static fn( $r ) => 'ready' === $r['state'] );
	$url   = ffstore_vault_view_url( $order );
	$all   = count( $ready ) === count( $rows );

	if ( $all ) {
		$title = __( 'Your account is ready', 'ffstore' );
		$text  = __( 'Open your order to see the login. Change the password and link your own email right away.', 'ffstore' );
	} else {
		$title = __( 'We are preparing your account', 'ffstore' );
		$text  = __( 'We are checking your order. You will get another email as soon as your login is ready.', 'ffstore' );
	}

	$details = array();
	if ( $all && ffstore_vault_settings()['email_details'] ) {
		foreach ( $ready as $item_id => $row ) {
			$data = ffstore_vault_decrypt( (string) $row['item']->get_meta( '_ffs_vault' ), ffstore_vault_ad( 'item', (int) $item_id ) );
			if ( $data ) {
				$details[] = array( $row['item']->get_name(), $data );
			}
		}
	}

	if ( $plain_text ) {
		echo "\n" . esc_html( mb_strtoupper( $title ) ) . "\n" . esc_html( $text ) . "\n";
		if ( $all ) {
			echo esc_html__( 'View login:', 'ffstore' ) . ' ' . esc_url_raw( $url ) . "\n";
		}
		foreach ( $details as $d ) {
			echo "\n" . esc_html( $d[0] ) . "\n" . esc_html__( 'Login:', 'ffstore' ) . ' ' . esc_html( $d[1]['login'] ) . "\n" . esc_html__( 'Password:', 'ffstore' ) . ' ' . esc_html( $d[1]['password'] ) . "\n" . ( '' !== $d[1]['notes'] ? esc_html( $d[1]['notes'] ) . "\n" : '' );
		}
		echo "\n";
		return;
	}
	?>
	<div style="margin:0 0 24px;padding:18px 20px;border-radius:8px;background:#f5f5f7;border:1px solid #e5e5ea;">
		<h2 style="margin:0 0 6px;font-size:18px;"><?php echo esc_html( $title ); ?></h2>
		<p style="margin:0 0 12px;"><?php echo esc_html( $text ); ?></p>
		<?php if ( $all ) : ?>
			<p style="margin:0;"><a href="<?php echo esc_url( $url ); ?>" style="display:inline-block;padding:10px 18px;border-radius:6px;background:#1c1d20;color:#ffffff;text-decoration:none;font-weight:600;"><?php esc_html_e( 'View your login', 'ffstore' ); ?></a></p>
		<?php endif; ?>
		<?php foreach ( $details as $d ) : ?>
			<p style="margin:14px 0 0;font-family:Consolas,Monaco,monospace;">
				<strong><?php echo esc_html( $d[0] ); ?></strong><br>
				<?php esc_html_e( 'Login:', 'ffstore' ); ?> <?php echo esc_html( $d[1]['login'] ); ?><br>
				<?php esc_html_e( 'Password:', 'ffstore' ); ?> <?php echo esc_html( $d[1]['password'] ); ?>
				<?php if ( '' !== $d[1]['notes'] ) : ?>
					<br><?php echo nl2br( esc_html( $d[1]['notes'] ) ); ?>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
	</div>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * Admin: order screen "Account delivery" box
 * ---------------------------------------------------------------------------
 */

add_action(
	'add_meta_boxes',
	static function () {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'ffs-delivery', __( 'Account delivery', 'ffstore' ), 'ffstore_vault_order_box', $screen, 'normal', 'high' );
	}
);

/**
 * Order box: state per account, Show login, manual delivery, approve.
 *
 * @param WP_Post|WC_Order $object Order (HPOS) or post (legacy).
 */
function ffstore_vault_order_box( $object ): void {
	$order = $object instanceof WC_Order ? $object : wc_get_order( $object->ID ?? 0 );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$rows = ffstore_vault_order_rows( $order );
	echo '<div class="ffs-order-box">';
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'No game accounts in this order.', 'ffstore' ) . '</p></div>';
		return;
	}
	if ( ! ffstore_vault_ready() ) {
		echo '<p class="ffs-admin-warn">' . esc_html__( 'The encryption key is not set up, so logins cannot be delivered.', 'ffstore' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=ffstore-delivery' ) ) . '">' . esc_html__( 'Set it up', 'ffstore' ) . '</a></p>';
	}
	if ( 'yes' === $order->get_meta( '_ffs_hold' ) ) {
		$approve = wp_nonce_url( admin_url( 'admin-post.php?action=ffstore_vault_approve&order=' . $order->get_id() ), 'ffstore_vault_approve_' . $order->get_id() );
		echo '<p><span class="ffs-tag ffs-tag--hold">' . esc_html__( 'Held for review', 'ffstore' ) . '</span> ' . esc_html__( 'Check the payment first.', 'ffstore' ) . ' <a class="button button-primary" href="' . esc_url( $approve ) . '">' . esc_html__( 'Approve & deliver', 'ffstore' ) . '</a></p>';
	}
	wp_nonce_field( 'ffs_vault_order', 'ffs_vault_order_nonce' );
	echo '<table><thead><tr><th>' . esc_html__( 'Account', 'ffstore' ) . '</th><th>' . esc_html__( 'Status', 'ffstore' ) . '</th><th>' . esc_html__( 'Login', 'ffstore' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $item_id => $row ) {
		$item = $row['item'];
		echo '<tr><td><strong>' . esc_html( $item->get_name() ) . '</strong><br><span class="description">' . esc_html( 'manual' === get_post_meta( $row['product_id'], '_ffs_delivery', true ) ? __( 'Manual delivery', 'ffstore' ) : __( 'Automatic delivery', 'ffstore' ) ) . '</span></td><td>';
		if ( 'ready' === $row['state'] ) {
			$at     = (int) $item->get_meta( '_ffs_delivered_at' );
			$viewed = (int) $item->get_meta( '_ffs_viewed_at' );
			echo '<span class="ffs-tag ffs-tag--ok">' . esc_html__( 'Delivered', 'ffstore' ) . '</span><br><span class="description">' . esc_html( $at ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $at ) : '' ) . '</span>';
			echo '<br><span class="description">' . esc_html( $viewed ? sprintf( /* translators: %s: date */ __( 'Buyer opened it %s', 'ffstore' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $viewed ) ) : __( 'Buyer has not opened it yet', 'ffstore' ) ) . '</span>';
			echo '</td><td><button type="button" class="button button-small" data-ffs-reveal="item" data-id="' . esc_attr( (string) $item_id ) . '">' . esc_html__( 'Show', 'ffstore' ) . '</button></td></tr>';
		} else {
			echo '<span class="ffs-tag ' . ( 'held' === $row['state'] ? 'ffs-tag--hold' : 'ffs-tag--wait' ) . '">' . esc_html( 'held' === $row['state'] ? __( 'Held', 'ffstore' ) : __( 'Waiting', 'ffstore' ) ) . '</span></td><td class="ffs-manual">';
			if ( ffstore_vault_ready() && $order->is_paid() ) {
				$n = 'ffs_manual[' . (int) $item_id . ']';
				echo '<input type="text" name="' . esc_attr( $n . '[login]' ) . '" placeholder="' . esc_attr__( 'Login (email / ID)', 'ffstore' ) . '" autocomplete="off">';
				echo '<input type="text" name="' . esc_attr( $n . '[password]' ) . '" placeholder="' . esc_attr__( 'Password', 'ffstore' ) . '" autocomplete="new-password">';
				echo '<textarea name="' . esc_attr( $n . '[notes]' ) . '" rows="2" placeholder="' . esc_attr__( 'Extra details (optional)', 'ffstore' ) . '"></textarea>';
				echo '<span class="description">' . esc_html__( 'Fill in and click “Update” to deliver. The buyer gets an email.', 'ffstore' ) . '</span>';
			} else {
				echo '<span class="description">' . esc_html__( 'Available after the order is paid.', 'ffstore' ) . '</span>';
			}
			echo '</td></tr>';
		}
	}
	echo '</tbody></table></div>';
}

add_action( 'woocommerce_process_shop_order_meta', 'ffstore_vault_save_manual', 60 );

/**
 * Save manually entered logins from the order screen.
 *
 * @param int $order_id Order ID.
 */
function ffstore_vault_save_manual( $order_id ): void {
	if ( empty( $_POST['ffs_manual'] ) || ! is_array( $_POST['ffs_manual'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	if ( ! isset( $_POST['ffs_vault_order_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ffs_vault_order_nonce'] ) ), 'ffs_vault_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || ! $order->is_paid() || ! ffstore_vault_ready() ) {
		return;
	}
	$done = 0;
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is cleaned in ffstore_vault_input().
	foreach ( (array) $_POST['ffs_manual'] as $item_id => $fields ) {
		$item = $order->get_item( absint( $item_id ) );
		if ( ! $item instanceof WC_Order_Item_Product || $item->get_meta( '_ffs_vault' ) || ! is_array( $fields ) ) {
			continue;
		}
		$data = ffstore_vault_input( 'login', 'password', 'notes', $fields );
		if ( $data && ffstore_vault_attach_item( $order, $item, $data, 'manual' ) ) {
			++$done;
		}
	}
	if ( $done ) {
		$order->update_meta_data( '_ffs_hold', 'no' );
		$order->update_meta_data( '_ffs_approved', 'yes' );
		$order->save();
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order ) {
			ffstore_vault_maybe_complete( $order );
		}
	}
}

add_action( 'admin_post_ffstore_vault_approve', 'ffstore_vault_approve' );

/**
 * "Approve & deliver" for a held order.
 */
function ffstore_vault_approve(): void {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	check_admin_referer( 'ffstore_vault_approve_' . $order_id );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'ffstore' ), 403 );
	}
	$order = wc_get_order( $order_id );
	if ( $order instanceof WC_Order ) {
		$order->update_meta_data( '_ffs_hold', 'no' );
		$order->update_meta_data( '_ffs_approved', 'yes' );
		$order->save();
		$order->add_order_note( sprintf( /* translators: %s: user name */ __( 'Review hold approved by %s.', 'ffstore' ), wp_get_current_user()->display_name ) );
		ffstore_vault_deliver_order( $order, true );
		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=wc-orders' ) );
	exit;
}

add_action( 'wp_ajax_ffstore_vault_reveal', 'ffstore_vault_reveal' );

/**
 * Admin "Show" button for a product's or an order line's login. Logged.
 */
function ffstore_vault_reveal(): void {
	check_ajax_referer( 'ffstore_vault_reveal' );
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( __( 'Not allowed.', 'ffstore' ), 403 );
	}
	$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$data = null;
	if ( 'product' === $type && 'product' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
		$data = ffstore_vault_product_data( $id );
		ffstore_vault_log( $id, 'shown' );
	} elseif ( 'item' === $type ) {
		$order_id = (int) wc_get_order_id_by_order_item_id( $id );
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		$item     = $order ? $order->get_item( $id ) : false;
		if ( $item instanceof WC_Order_Item_Product ) {
			$data = ffstore_vault_decrypt( (string) $item->get_meta( '_ffs_vault' ), ffstore_vault_ad( 'item', $id ) );
			$order->add_order_note( sprintf( /* translators: %s: user name */ __( 'Login viewed in admin by %s.', 'ffstore' ), wp_get_current_user()->display_name ) );
		}
	}
	if ( null === $data ) {
		wp_send_json_error( __( 'Could not read this login (encryption key missing or changed).', 'ffstore' ) );
	}
	wp_send_json_success( $data );
}

/*
 * ---------------------------------------------------------------------------
 * Admin: WooCommerce → Account delivery (key + settings)
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'woocommerce', __( 'Account delivery', 'ffstore' ), __( 'Account delivery', 'ffstore' ), 'manage_woocommerce', 'ffstore-delivery', 'ffstore_vault_settings_page' );
	},
	60
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ffstore_delivery',
			'ffstore_delivery',
			array(
				'type'              => 'array',
				'sanitize_callback' => static function ( $in ) {
					$in = is_array( $in ) ? $in : array();
					return array(
						'hold_over'     => max( 0, (float) wc_format_decimal( $in['hold_over'] ?? 0 ) ),
						'email_details' => ! empty( $in['email_details'] ),
					);
				},
			)
		);
	}
);

// Shop managers may save these settings too.
add_filter( 'option_page_capability_ffstore_delivery', static fn() => 'manage_woocommerce' );

/**
 * Settings page.
 */
function ffstore_vault_settings_page(): void {
	$s      = ffstore_vault_settings();
	$ready  = ffstore_vault_ready();
	$fp     = (string) get_option( 'ffstore_vault_fp' );
	$change = $ready && '' !== $fp && ! hash_equals( $fp, ffstore_vault_fingerprint() );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flags.
	$msg = isset( $_GET['ffs_key'] ) ? sanitize_key( wp_unslash( $_GET['ffs_key'] ) ) : '';
	$line = get_transient( 'ffstore_vault_key_line_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Account delivery', 'ffstore' ); ?></h1>

		<h2><?php esc_html_e( 'Encryption key', 'ffstore' ); ?></h2>
		<?php if ( 'written' === $msg ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Key created and added to wp-config.php. Download a backup of wp-config.php now and keep it safe.', 'ffstore' ); ?></p></div>
		<?php elseif ( 'manual' === $msg && $line ) : ?>
			<div class="notice notice-warning">
				<p><?php esc_html_e( 'wp-config.php could not be changed automatically. Add this line above “That’s all, stop editing!”, then reload this page:', 'ffstore' ); ?></p>
				<p><code style="user-select:all"><?php echo esc_html( (string) $line ); ?></code></p>
			</div>
		<?php endif; ?>

		<?php if ( $change ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'The key in wp-config.php is different from the one used before. Logins saved with the old key cannot be read. Put the old key back from your backup.', 'ffstore' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $ready ) : ?>
			<p><span style="color:#008a20;font-weight:600">&#10003; <?php esc_html_e( 'Ready.', 'ffstore' ); ?></span> <?php esc_html_e( 'Logins are encrypted with the key in wp-config.php (FFSTORE_VAULT_KEY).', 'ffstore' ); ?></p>
			<p class="description"><?php esc_html_e( 'Back up wp-config.php. If the key is lost, saved logins can never be read again. Never change or delete it.', 'ffstore' ); ?></p>
		<?php elseif ( ! function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) ) : ?>
			<p><?php esc_html_e( 'This server is missing the sodium encryption functions. Ask your host to enable the PHP sodium extension.', 'ffstore' ); ?></p>
		<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
			<p><?php esc_html_e( 'Create the key once. It is stored in wp-config.php, not in the database.', 'ffstore' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ffstore_vault_create_key">
				<?php wp_nonce_field( 'ffstore_vault_create_key' ); ?>
				<?php submit_button( __( 'Create encryption key', 'ffstore' ), 'primary', 'submit', false ); ?>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'Ask the site administrator to create the encryption key here.', 'ffstore' ); ?></p>
		<?php endif; ?>

		<h2 style="margin-top:32px"><?php esc_html_e( 'Settings', 'ffstore' ); ?></h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'ffstore_delivery' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ffs-hold"><?php esc_html_e( 'Hold big orders for review', 'ffstore' ); ?></label></th>
					<td>
						<input id="ffs-hold" type="number" min="0" step="0.01" name="ffstore_delivery[hold_over]" value="<?php echo esc_attr( (string) $s['hold_over'] ); ?>" class="small-text"> <?php echo esc_html( get_woocommerce_currency() ); ?>
						<p class="description"><?php esc_html_e( 'Orders of this total or more wait for your “Approve & deliver” before the login is shown (protects against stolen cards). 0 = deliver every order instantly.', 'ffstore' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Login in email', 'ffstore' ); ?></th>
					<td>
						<label><input type="checkbox" name="ffstore_delivery[email_details]" value="1" <?php checked( $s['email_details'] ); ?>> <?php esc_html_e( 'Also put the login and password in the email', 'ffstore' ); ?></label>
						<p class="description"><?php esc_html_e( 'Off (recommended): the email only has a secure link to the order, because email inboxes are often hacked.', 'ffstore' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_ffstore_vault_create_key', 'ffstore_vault_create_key' );

/**
 * Create the key and add it to wp-config.php (or show the line to add).
 */
function ffstore_vault_create_key(): void {
	check_admin_referer( 'ffstore_vault_create_key' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'ffstore' ), 403 );
	}
	$back = admin_url( 'admin.php?page=ffstore-delivery' );
	if ( ffstore_vault_ready() ) {
		wp_safe_redirect( $back );
		exit;
	}
	$key  = base64_encode( random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	$line = "define( 'FFSTORE_VAULT_KEY', '" . $key . "' ); // FF Store: encrypts account logins. Back it up, never change it.";

	$path = file_exists( ABSPATH . 'wp-config.php' ) ? ABSPATH . 'wp-config.php' : dirname( ABSPATH ) . '/wp-config.php';
	$ok   = false;
	if ( is_file( $path ) && wp_is_writable( $path ) ) {
		$src = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( false === strpos( $src, 'FFSTORE_VAULT_KEY' ) ) {
			$anchors = array( "/* That's all, stop editing!", "require_once ABSPATH . 'wp-settings.php'", 'require_once(ABSPATH . \'wp-settings.php\')' );
			foreach ( $anchors as $anchor ) {
				$pos = strpos( $src, $anchor );
				if ( false !== $pos ) {
					$new = substr( $src, 0, $pos ) . $line . "\n\n" . substr( $src, $pos );
					// Written the same way as WordPress's own installer (wp-admin/setup-config.php).
					// phpcs:disable WordPress.WP.AlternativeFunctions
					$handle = fopen( $path, 'w' );
					if ( $handle ) {
						$ok = false !== fwrite( $handle, $new );
						fclose( $handle );
					}
					// phpcs:enable
					break;
				}
			}
		}
	}
	if ( $ok ) {
		delete_option( 'ffstore_vault_fp' );
		wp_safe_redirect( add_query_arg( 'ffs_key', 'written', $back ) );
		exit;
	}
	set_transient( 'ffstore_vault_key_line_' . get_current_user_id(), $line, 15 * MINUTE_IN_SECONDS );
	wp_safe_redirect( add_query_arg( 'ffs_key', 'manual', $back ) );
	exit;
}

// Reminder in wp-admin until the key exists.
add_action(
	'admin_notices',
	static function () {
		if ( ffstore_vault_ready() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'woocommerce_page_ffstore-delivery' === $screen->id ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Account delivery is not set up.', 'ffstore' ) . '</strong> ' . esc_html__( 'Create the encryption key so logins can be saved and delivered.', 'ffstore' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=ffstore-delivery' ) ) . '">' . esc_html__( 'Set it up', 'ffstore' ) . '</a></p></div>';
	}
);
