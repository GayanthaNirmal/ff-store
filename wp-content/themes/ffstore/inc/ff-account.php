<?php
/**
 * "FF Account" tab on the product edit screen: level, likes, evo guns,
 * server, login type, bundles, video, delivery mode and the encrypted login.
 *
 * Storage (chosen for fast filtering):
 * - Level / Likes / Evo gun count: numeric post meta (_ffs_level, _ffs_likes, _ffs_evo_count).
 * - Server / Login type / Evo guns / Bundles: global WooCommerce attributes
 *   (pa_server, pa_login, pa_evogun, pa_bundle), so WooCommerce, SEO and
 *   filter plugins all understand them.
 * - Login details: encrypted (see inc/vault.php).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Account attributes: slug => [label, multiple values?].
 *
 * @return array<string, array{label:string,multi:bool}>
 */
function ffstore_ff_attributes(): array {
	return array(
		'server' => array(
			'label' => __( 'Server', 'ffstore' ),
			'multi' => false,
		),
		'login'  => array(
			'label' => __( 'Login type', 'ffstore' ),
			'multi' => false,
		),
		'evogun' => array(
			'label' => __( 'Evo guns', 'ffstore' ),
			'multi' => true,
		),
		'bundle' => array(
			'label' => __( 'Bundles', 'ffstore' ),
			'multi' => true,
		),
	);
}

/**
 * Create the global attributes once (and again if one is deleted).
 */
function ffstore_ff_ensure_attributes(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_create_attribute' ) ) {
		return;
	}
	if ( 1 === (int) get_option( 'ffstore_attrs_version' ) ) {
		return;
	}
	foreach ( ffstore_ff_attributes() as $slug => $cfg ) {
		if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
			wc_create_attribute(
				array(
					'name'         => $cfg['label'],
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'name',
					'has_archives' => false,
				)
			);
		}
	}
	update_option( 'ffstore_attrs_version', 1, false );
}
add_action( 'admin_init', 'ffstore_ff_ensure_attributes' );
add_action( 'after_switch_theme', 'ffstore_ff_ensure_attributes' );

// If an attribute is deleted in Products → Attributes, recreate it next time.
add_action( 'woocommerce_attribute_deleted', static fn() => delete_option( 'ffstore_attrs_version' ) );

/**
 * Make sure an attribute taxonomy is registered in this request (WooCommerce
 * registers new attributes only from the next page load).
 *
 * @param string $taxonomy pa_* name.
 */
function ffstore_ff_ensure_taxonomy( string $taxonomy ): void {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			'product',
			array(
				'hierarchical' => false,
				'show_ui'      => false,
				'query_var'    => false,
				'rewrite'      => false,
			)
		);
	}
}

/**
 * Term names of one account attribute.
 *
 * @param int    $product_id Product ID.
 * @param string $slug       Attribute slug (server, login, evogun, bundle).
 * @return string[]
 */
function ffstore_ff_terms( int $product_id, string $slug ): array {
	$tax = 'pa_' . $slug;
	if ( ! taxonomy_exists( $tax ) ) {
		return array();
	}
	$names = wc_get_product_terms( $product_id, $tax, array( 'fields' => 'names' ) );
	return is_array( $names ) ? array_map( 'strval', $names ) : array();
}

/**
 * Is this product a game account (has account settings saved)?
 *
 * @param int $product_id Product ID.
 */
function ffstore_is_ff_account( int $product_id ): bool {
	return '' !== (string) get_post_meta( $product_id, '_ffs_delivery', true ) || '' !== (string) get_post_meta( $product_id, '_ffs_vault', true );
}

/*
 * ---------------------------------------------------------------------------
 * Product edit screen: the tab
 * ---------------------------------------------------------------------------
 */

add_filter(
	'woocommerce_product_data_tabs',
	static function ( array $tabs ): array {
		$tabs['ffs_account'] = array(
			'label'    => __( 'FF Account', 'ffstore' ),
			'target'   => 'ffs_account_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 5,
		);
		return $tabs;
	}
);

add_action( 'woocommerce_product_data_panels', 'ffstore_ff_panel' );

/**
 * Tab content.
 */
function ffstore_ff_panel(): void {
	global $post;
	$id       = $post ? (int) $post->ID : 0;
	$level    = (string) get_post_meta( $id, '_ffs_level', true );
	$likes    = (string) get_post_meta( $id, '_ffs_likes', true );
	$evo      = (string) get_post_meta( $id, '_ffs_evo_count', true );
	$video    = (string) get_post_meta( $id, '_ffs_video_url', true );
	$delivery = (string) get_post_meta( $id, '_ffs_delivery', true );
	$delivery = in_array( $delivery, array( 'auto', 'manual' ), true ) ? $delivery : 'auto';
	$ready    = function_exists( 'ffstore_vault_ready' ) && ffstore_vault_ready();
	$saved    = '' !== (string) get_post_meta( $id, '_ffs_vault', true );
	?>
	<div id="ffs_account_data" class="panel woocommerce_options_panel hidden">
		<input type="hidden" name="ffs_account_tab" value="1">

		<div class="options_group">
			<p class="ffs-admin-intro"><?php esc_html_e( 'These details show on the account card and product page, and power the shop filters.', 'ffstore' ); ?></p>
			<?php
			woocommerce_wp_text_input(
				array(
					'id'                => 'ffs_level',
					'label'             => __( 'Level', 'ffstore' ),
					'type'              => 'number',
					'value'             => '0' === $level ? '' : $level,
					'custom_attributes' => array(
						'min'  => '1',
						'max'  => '100',
						'step' => '1',
					),
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'                => 'ffs_likes',
					'label'             => __( 'Likes', 'ffstore' ),
					'type'              => 'number',
					'value'             => '0' === $likes ? '' : $likes,
					'placeholder'       => '12400',
					'custom_attributes' => array(
						'min'  => '0',
						'step' => '1',
					),
				)
			);
			woocommerce_wp_text_input(
				array(
					'id'                => 'ffs_evo_count',
					'label'             => __( 'Evo guns (number)', 'ffstore' ),
					'type'              => 'number',
					'value'             => '0' === $evo ? '' : $evo,
					'placeholder'       => __( 'Auto: counts the list below', 'ffstore' ),
					'custom_attributes' => array(
						'min'  => '0',
						'step' => '1',
					),
				)
			);
			?>
		</div>

		<div class="options_group">
			<?php
			foreach ( ffstore_ff_attributes() as $slug => $cfg ) {
				$current = implode( $cfg['multi'] ? "\n" : ', ', ffstore_ff_terms( $id, $slug ) );
				$all     = taxonomy_exists( 'pa_' . $slug ) ? get_terms(
					array(
						'taxonomy'   => 'pa_' . $slug,
						'hide_empty' => false,
						'fields'     => 'names',
						'number'     => 300,
					)
				) : array();
				$all     = is_array( $all ) ? $all : array();
				if ( $cfg['multi'] ) {
					woocommerce_wp_textarea_input(
						array(
							'id'          => 'ffs_attr_' . $slug,
							'label'       => $cfg['label'],
							'value'       => $current,
							'rows'        => 4,
							'placeholder' => 'evogun' === $slug ? "Evo AK\nEvo M1887" : "Cobra Bundle\nHip Hop Bundle",
							'description' => __( 'One per line (or separated by commas).', 'ffstore' ),
							'desc_tip'    => true,
						)
					);
				} else {
					woocommerce_wp_text_input(
						array(
							'id'                => 'ffs_attr_' . $slug,
							'label'             => $cfg['label'],
							'value'             => $current,
							'placeholder'       => 'server' === $slug ? 'India' : 'Google',
							'custom_attributes' => array( 'list' => 'ffs-list-' . $slug ),
						)
					);
				}
				if ( $all ) {
					echo '<datalist id="ffs-list-' . esc_attr( $slug ) . '">';
					foreach ( $all as $name ) {
						echo '<option value="' . esc_attr( (string) $name ) . '"></option>';
					}
					echo '</datalist>';
					if ( $cfg['multi'] ) {
						echo '<p class="form-field ffs-suggest"><span class="description">' . esc_html__( 'Used before:', 'ffstore' ) . ' ';
						foreach ( array_slice( $all, 0, 40 ) as $name ) {
							echo '<button type="button" class="button-link" data-ffs-add="ffs_attr_' . esc_attr( $slug ) . '">' . esc_html( (string) $name ) . '</button> ';
						}
						echo '</span></p>';
					}
				}
			}
			woocommerce_wp_text_input(
				array(
					'id'          => 'ffs_video_url',
					'label'       => __( 'Video link', 'ffstore' ),
					'type'        => 'url',
					'value'       => $video,
					'placeholder' => 'https://youtu.be/… or a .mp4 link',
				)
			);
			?>
		</div>

		<div class="options_group ffs-vault-group">
			<p class="ffs-admin-intro"><strong><?php esc_html_e( 'Delivery after payment', 'ffstore' ); ?></strong></p>
			<?php
			woocommerce_wp_radio(
				array(
					'id'      => 'ffs_delivery',
					'label'   => __( 'Delivery', 'ffstore' ),
					'value'   => $delivery,
					'options' => array(
						'auto'   => __( 'Automatic: the customer sees the login right after paying', 'ffstore' ),
						'manual' => __( 'Manual: I add the login to the order myself', 'ffstore' ),
					),
				)
			);
			?>
			<?php if ( ! $ready ) : ?>
				<p class="ffs-admin-warn">
					<?php esc_html_e( 'Login details can be saved after the encryption key is set up.', 'ffstore' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=ffstore-delivery' ) ); ?>"><?php esc_html_e( 'Set it up', 'ffstore' ); ?></a>
				</p>
			<?php else : ?>
				<p class="ffs-admin-status">
					<?php if ( $saved ) : ?>
						<span class="ffs-ok">&#128274; <?php esc_html_e( 'Login saved (encrypted).', 'ffstore' ); ?></span>
						<button type="button" class="button button-small" data-ffs-reveal="product" data-id="<?php echo esc_attr( (string) $id ); ?>"><?php esc_html_e( 'Show', 'ffstore' ); ?></button>
						<span class="description"><?php esc_html_e( 'Leave the fields empty to keep it.', 'ffstore' ); ?></span>
					<?php else : ?>
						<span class="description"><?php esc_html_e( 'No login saved yet.', 'ffstore' ); ?></span>
					<?php endif; ?>
				</p>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => 'ffs_vault_login',
						'label'             => __( 'Login (email / ID)', 'ffstore' ),
						'value'             => '',
						'custom_attributes' => array( 'autocomplete' => 'off' ),
					)
				);
				woocommerce_wp_text_input(
					array(
						'id'                => 'ffs_vault_password',
						'label'             => __( 'Password', 'ffstore' ),
						'value'             => '',
						'custom_attributes' => array( 'autocomplete' => 'new-password' ),
					)
				);
				woocommerce_wp_textarea_input(
					array(
						'id'          => 'ffs_vault_notes',
						'label'       => __( 'Extra details', 'ffstore' ),
						'value'       => '',
						'rows'        => 3,
						'placeholder' => __( 'Recovery email, backup codes, steps for the buyer…', 'ffstore' ),
					)
				);
				if ( $saved ) {
					woocommerce_wp_checkbox(
						array(
							'id'          => 'ffs_vault_clear',
							'label'       => __( 'Remove saved login', 'ffstore' ),
							'description' => __( 'Delete the saved login when I update.', 'ffstore' ),
						)
					);
				}
				?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

add_action( 'woocommerce_admin_process_product_object', 'ffstore_ff_save', 20 );

/**
 * Save the tab (WooCommerce has already checked the nonce and edit rights).
 *
 * @param WC_Product $product Product being saved.
 */
function ffstore_ff_save( WC_Product $product ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce (woocommerce_meta_nonce) before this hook.
	if ( empty( $_POST['ffs_account_tab'] ) || ! $product->is_type( 'simple' ) ) {
		return;
	}

	$num = static function ( string $key ): int {
		return isset( $_POST[ $key ] ) ? absint( wp_unslash( $_POST[ $key ] ) ) : 0;
	};

	// Attributes (server, login, evo guns, bundles).
	$attrs   = $product->get_attributes();
	$evo_cnt = 0;
	$pos     = count( $attrs );
	foreach ( ffstore_ff_attributes() as $slug => $cfg ) {
		$tax   = 'pa_' . $slug;
		$raw   = isset( $_POST[ 'ffs_attr_' . $slug ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ 'ffs_attr_' . $slug ] ) ) : '';
		$names = array_values( array_unique( array_filter( array_map( static fn( $n ) => mb_substr( trim( $n ), 0, 60 ), preg_split( '/[\r\n,]+/', $raw ) ) ) ) );
		if ( ! $cfg['multi'] ) {
			$names = array_slice( $names, 0, 1 );
		}
		if ( 'evogun' === $slug ) {
			$evo_cnt = count( $names );
		}
		if ( ! $names ) {
			unset( $attrs[ $tax ] );
			continue;
		}
		ffstore_ff_ensure_taxonomy( $tax );
		$term_ids = array();
		foreach ( $names as $name ) {
			$found = term_exists( $name, $tax );
			if ( ! $found ) {
				$found = wp_insert_term( $name, $tax );
			}
			if ( is_array( $found ) && ! empty( $found['term_id'] ) ) {
				$term_ids[] = (int) $found['term_id'];
			}
		}
		$attr = new WC_Product_Attribute();
		$attr->set_id( (int) wc_attribute_taxonomy_id_by_name( $slug ) );
		$attr->set_name( $tax );
		$attr->set_options( $term_ids );
		$attr->set_visible( true );
		$attr->set_variation( false );
		$attr->set_position( isset( $attrs[ $tax ] ) ? $attrs[ $tax ]->get_position() : $pos++ );
		$attrs[ $tax ] = $attr;
	}
	$product->set_attributes( $attrs );

	// Numbers ("0" when empty, so sorting by them includes every account).
	$evo = $num( 'ffs_evo_count' );
	$product->update_meta_data( '_ffs_level', (string) min( 100, $num( 'ffs_level' ) ) );
	$product->update_meta_data( '_ffs_likes', (string) $num( 'ffs_likes' ) );
	$product->update_meta_data( '_ffs_evo_count', (string) ( $evo ? $evo : $evo_cnt ) );

	$video = isset( $_POST['ffs_video_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['ffs_video_url'] ) ), array( 'http', 'https' ) ) : '';
	$product->update_meta_data( '_ffs_video_url', $video );

	$mode = isset( $_POST['ffs_delivery'] ) && 'manual' === sanitize_key( wp_unslash( $_POST['ffs_delivery'] ) ) ? 'manual' : 'auto';
	$product->update_meta_data( '_ffs_delivery', $mode );

	// Every account is one of a kind: no shipping, one per order, stock of one.
	$product->set_virtual( true );
	$product->set_sold_individually( true );
	if ( ! $product->get_manage_stock() ) {
		$product->set_manage_stock( true );
		$product->set_stock_quantity( 1 );
	}

	// Login details (encrypted). Shop managers and admins only.
	if ( function_exists( 'ffstore_vault_ready' ) && ffstore_vault_ready() && current_user_can( 'manage_woocommerce' ) ) {
		if ( ! empty( $_POST['ffs_vault_clear'] ) ) {
			$product->delete_meta_data( '_ffs_vault' );
			ffstore_vault_log( $product->get_id(), 'removed' );
		} else {
			$data = ffstore_vault_input( 'ffs_vault_login', 'ffs_vault_password', 'ffs_vault_notes' );
			if ( $data ) {
				$blob = ffstore_vault_encrypt( $data, ffstore_vault_ad( 'product', $product->get_id() ) );
				if ( '' !== $blob ) {
					$product->update_meta_data( '_ffs_vault', $blob );
					ffstore_vault_log( $product->get_id(), 'saved' );
				}
			}
		}
	}
	// phpcs:enable
}

/*
 * ---------------------------------------------------------------------------
 * Admin styles + small script for the tab ("Used before" buttons, Show)
 * ---------------------------------------------------------------------------
 */

add_action( 'admin_footer', 'ffstore_ff_admin_assets' );

/**
 * Print once on product and order edit screens.
 */
function ffstore_ff_admin_assets(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$order  = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
	if ( ! $screen || ! in_array( $screen->id, array( 'product', $order, 'shop_order' ), true ) ) {
		return;
	}
	?>
	<style>
		#woocommerce-product-data ul.wc-tabs li.ffs_account_options a::before { content: "\f160"; }
		.ffs-admin-intro { margin: 12px 12px 0 !important; padding: 0 !important; color: #50575e; }
		.ffs-admin-warn { margin: 9px 12px !important; padding: 10px 12px !important; border-left: 4px solid #dba617; background: #fcf9e8; }
		.ffs-admin-status { margin: 9px 12px !important; padding: 0 !important; }
		.ffs-ok { color: #008a20; font-weight: 600; margin-right: 6px; }
		.ffs-suggest .button-link { margin: 0 6px 4px 0; text-decoration: none; }
		.ffs-reveal-out { display: block; margin-top: 8px; padding: 8px 10px; border-radius: 4px; background: #f6f7f7; font-family: Consolas, Monaco, monospace; white-space: pre-wrap; word-break: break-all; }
		.ffs-order-box table { width: 100%; border-collapse: collapse; }
		.ffs-order-box th, .ffs-order-box td { padding: 8px 6px; border-bottom: 1px solid #f0f0f1; text-align: left; vertical-align: top; }
		.ffs-order-box .ffs-tag { display: inline-block; padding: 1px 7px; border-radius: 3px; font-size: 11px; color: #fff; }
		.ffs-tag--ok { background: #00a32a; } .ffs-tag--wait { background: #dba617; } .ffs-tag--hold { background: #d63638; }
		.ffs-manual input, .ffs-manual textarea { width: 100%; margin: 2px 0 6px; }
	</style>
	<script>
	( function () {
		document.addEventListener( 'click', function ( e ) {
			var add = e.target.closest( '[data-ffs-add]' );
			if ( add ) {
				var field = document.getElementById( add.getAttribute( 'data-ffs-add' ) );
				if ( field ) {
					var have = field.value.split( /[\n,]+/ ).map( function ( s ) { return s.trim().toLowerCase(); } );
					if ( have.indexOf( add.textContent.trim().toLowerCase() ) === -1 ) {
						field.value = ( field.value.trim() ? field.value.trim() + '\n' : '' ) + add.textContent.trim();
					}
				}
				return;
			}
			var btn = e.target.closest( '[data-ffs-reveal]' );
			if ( ! btn ) { return; }
			e.preventDefault();
			var out = btn.parentNode.querySelector( '.ffs-reveal-out' );
			if ( out ) { out.remove(); btn.textContent = <?php echo wp_json_encode( __( 'Show', 'ffstore' ) ); ?>; return; }
			btn.disabled = true;
			var body = new FormData();
			body.append( 'action', 'ffstore_vault_reveal' );
			body.append( 'type', btn.getAttribute( 'data-ffs-reveal' ) );
			body.append( 'id', btn.getAttribute( 'data-id' ) );
			body.append( '_wpnonce', <?php echo wp_json_encode( wp_create_nonce( 'ffstore_vault_reveal' ) ); ?> );
			fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					btn.disabled = false;
					var box = document.createElement( 'span' );
					box.className = 'ffs-reveal-out';
					if ( res && res.success ) {
						box.textContent = 'Login: ' + res.data.login + '\nPassword: ' + res.data.password + ( res.data.notes ? '\n' + res.data.notes : '' );
						btn.textContent = <?php echo wp_json_encode( __( 'Hide', 'ffstore' ) ); ?>;
					} else {
						box.textContent = ( res && res.data ) ? res.data : 'Error';
					}
					btn.parentNode.appendChild( box );
				} )
				.catch( function () { btn.disabled = false; } );
		} );
	}() );
	</script>
	<?php
}
