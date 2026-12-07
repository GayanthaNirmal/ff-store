<?php
/**
 * "Edit pages" admin screen: one place to open every page in the block
 * editor, plus the default block layout of each page.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

// Bump when the default page layouts change so existing sites are set up again.
const FFSTORE_BLOCKS_VERSION = 1;

/**
 * Home page section order (each maps to template-parts/home/{name}.php).
 *
 * @return string[]
 */
function ffstore_home_sections(): array {
	$sections = array( 'hero', 'intro', 'strip', 'trust', 'about', 'showcase', 'numbers', 'collections', 'statement', 'badges', 'how', 'budget', 'reviews', 'brand', 'cta' );

	/**
	 * Filter the home page section order.
	 *
	 * @param string[] $sections Section slugs.
	 */
	return (array) apply_filters( 'ffstore_home_sections', $sections );
}

/**
 * Editable pages: key => [label, description, default sections].
 *
 * @return array<string, array{label:string, text:string, sections:string[]}>
 */
function ffstore_editable_pages(): array {
	return array(
		'home'    => array(
			'label'    => __( 'Home', 'ffstore' ),
			'text'     => __( 'Hero, showcase, numbers, collections, how it works, budget cards, reviews and more.', 'ffstore' ),
			'sections' => ffstore_home_sections(),
		),
		'how'     => array(
			'label'    => __( 'How it works', 'ffstore' ),
			'text'     => __( 'Steps, what you get, safety and the questions (FAQ).', 'ffstore' ),
			'sections' => array( 'hp-hero', 'hp-steps', 'hp-get', 'hp-safe', 'hp-faq', 'cta' ),
		),
		'reviews' => array(
			'label'    => __( 'Reviews', 'ffstore' ),
			'text'     => __( 'Page texts and buttons. The reviews themselves are in Store Reviews.', 'ffstore' ),
			'sections' => array( 'rp-hero', 'rp-list', 'cta' ),
		),
		'contact' => array(
			'label'    => __( 'Contact', 'ffstore' ),
			'text'     => __( 'Titles, chat cards, form labels and the info cards. Messages arrive in Messages.', 'ffstore' ),
			'sections' => array( 'cp-hero', 'cp-channels', 'cp-main' ),
		),
		'shop'    => array(
			'label'    => __( 'Shop', 'ffstore' ),
			'text'     => __( 'The big title and small texts at the top of the shop. Accounts are added in Products.', 'ffstore' ),
			'sections' => array( 'shop-head' ),
		),
	);
}

/**
 * Page ID for an editable page key.
 *
 * @param string $key Page key.
 */
function ffstore_editable_page_id( string $key ): int {
	if ( 'home' === $key ) {
		$id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		return $id && get_post( $id ) ? $id : 0;
	}
	if ( 'shop' === $key ) {
		$id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		return $id > 0 && get_post( $id ) ? $id : 0;
	}
	return ffstore_page_id( $key );
}

/**
 * Block markup of a page's default layout.
 *
 * @param string $key Page key.
 */
function ffstore_default_page_content( string $key ): string {
	$pages = ffstore_editable_pages();
	$out   = array();
	foreach ( $pages[ $key ]['sections'] ?? array() as $slug ) {
		$out[] = '<!-- wp:ffstore/' . sanitize_key( $slug ) . ' /-->';
	}
	return implode( "\n\n", $out );
}

/**
 * Put the default blocks in a page, keeping any content it already has.
 * Existing content goes before the closing call-to-action bar (where the
 * classic page showed it).
 *
 * @param string $key Page key.
 * @param int    $id  Page ID.
 */
function ffstore_fill_page_blocks( string $key, int $id ): void {
	$post = get_post( $id );
	if ( ! $post || ffstore_has_section_blocks( $post ) ) {
		return;
	}
	$existing = trim( (string) $post->post_content );
	$default  = ffstore_default_page_content( $key );

	if ( '' === $existing ) {
		$content = $default;
	} elseif ( 'shop' === $key ) {
		$content = $default . "\n\n" . $existing;
	} elseif ( false !== strpos( $default, '<!-- wp:ffstore/cta /-->' ) ) {
		$content = str_replace( '<!-- wp:ffstore/cta /-->', $existing . "\n\n<!-- wp:ffstore/cta /-->", $default );
	} else {
		$content = $default . "\n\n" . $existing;
	}

	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => $content,
		)
	);
}

/**
 * One-time setup: every theme page gets its editable blocks. The home page
 * is created (and set as the front page) when the site shows posts there.
 */
function ffstore_setup_block_pages(): void {
	if ( (int) get_option( 'ffstore_blocks_version' ) >= FFSTORE_BLOCKS_VERSION || ! current_user_can( 'edit_pages' ) ) {
		return;
	}

	if ( ! ffstore_editable_page_id( 'home' ) && 'posts' === get_option( 'show_on_front' ) ) {
		ffstore_create_home_page();
	}

	foreach ( array_keys( ffstore_editable_pages() ) as $key ) {
		$id = ffstore_editable_page_id( $key );
		if ( $id ) {
			ffstore_fill_page_blocks( $key, $id );
		}
	}
	update_option( 'ffstore_blocks_version', FFSTORE_BLOCKS_VERSION, false );
}
add_action( 'after_switch_theme', 'ffstore_setup_block_pages', 20 );
add_action( 'admin_init', 'ffstore_setup_block_pages', 20 );

/**
 * Create the Home page from the default layout and make it the front page.
 */
function ffstore_create_home_page(): int {
	$existing = get_page_by_path( 'home' );
	if ( $existing && '' === trim( (string) $existing->post_content ) ) {
		$id = (int) $existing->ID;
		wp_update_post(
			array(
				'ID'           => $id,
				'post_status'  => 'publish',
				'post_content' => ffstore_default_page_content( 'home' ),
			)
		);
	} else {
		$id = (int) wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Home', 'ffstore' ),
				'post_name'      => 'home',
				'post_content'   => ffstore_default_page_content( 'home' ),
				'comment_status' => 'closed',
			)
		);
	}
	if ( $id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
	}
	return $id;
}

/* -------------------------------------------------------------------------
 * Admin screen.
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'ffstore_edit_pages_menu' );

/**
 * Top-level "Edit pages" menu.
 */
function ffstore_edit_pages_menu(): void {
	add_menu_page(
		__( 'Edit pages', 'ffstore' ),
		__( 'Edit pages', 'ffstore' ),
		'edit_pages',
		'ffstore-pages',
		'ffstore_edit_pages_screen',
		'dashicons-edit-page',
		3
	);
}

/**
 * Render the Edit pages screen.
 */
function ffstore_edit_pages_screen(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$done = isset( $_GET['ffs_done'] ) ? sanitize_key( wp_unslash( $_GET['ffs_done'] ) ) : '';
	?>
	<div class="wrap ffs-pages">
		<h1><?php esc_html_e( 'Edit pages', 'ffstore' ); ?></h1>
		<p class="ffs-pages__intro"><?php esc_html_e( 'Every page is made of sections. Open a page, click any section and change its titles, texts, buttons, links and photos in the panel on the right. Drag sections to reorder them, or add new ones from "FF Store sections" with the + button. Press Save when you are done.', 'ffstore' ); ?></p>

		<?php if ( 'restored' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The page is back to the original design. Your old version is saved in the page\'s Revisions.', 'ffstore' ); ?></p></div>
		<?php elseif ( 'created' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The page is ready to edit.', 'ffstore' ); ?></p></div>
		<?php endif; ?>

		<div class="ffs-pages__grid">
			<?php foreach ( ffstore_editable_pages() as $key => $page ) : ?>
				<?php
				$id      = ffstore_editable_page_id( $key );
				$blocks  = $id && ffstore_has_section_blocks( $id );
				$edit    = $id ? get_edit_post_link( $id ) : '';
				$view    = $id ? get_permalink( $id ) : '';
				$restore = wp_nonce_url( admin_url( 'admin-post.php?action=ffstore_restore_page&page_key=' . $key ), 'ffstore_restore_page_' . $key );
				?>
				<div class="ffs-pages__card">
					<h2><?php echo esc_html( $page['label'] ); ?></h2>
					<p><?php echo esc_html( $page['text'] ); ?></p>
					<p class="ffs-pages__actions">
						<?php if ( $id && $blocks ) : ?>
							<a class="button button-primary" href="<?php echo esc_url( (string) $edit ); ?>"><?php esc_html_e( 'Edit page', 'ffstore' ); ?></a>
							<a class="button" href="<?php echo esc_url( (string) $view ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'ffstore' ); ?></a>
							<a class="ffs-pages__restore" href="<?php echo esc_url( $restore ); ?>" data-ffs-confirm="<?php esc_attr_e( 'Put this page back to the original design? Your current version stays in the page Revisions.', 'ffstore' ); ?>"><?php esc_html_e( 'Restore original design', 'ffstore' ); ?></a>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( $restore ); ?>"><?php esc_html_e( 'Make this page editable', 'ffstore' ); ?></a>
							<?php if ( 'home' === $key && ! $id ) : ?>
								<span class="description"><?php esc_html_e( 'Creates a "Home" page and shows it as the front page.', 'ffstore' ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
					</p>
				</div>
			<?php endforeach; ?>
		</div>

		<h2 class="ffs-pages__more"><?php esc_html_e( 'Other things you can edit', 'ffstore' ); ?></h2>
		<ul class="ffs-pages__list">
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Accounts for sale', 'ffstore' ); ?></a> — <?php esc_html_e( 'Products → FF Account tab', 'ffstore' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Menu links', 'ffstore' ); ?></a> — <?php esc_html_e( 'Appearance → Menus', 'ffstore' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Social links, support email, logo', 'ffstore' ); ?></a> — <?php esc_html_e( 'Appearance → Customize', 'ffstore' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Other pages (policies, terms)', 'ffstore' ); ?></a> — <?php esc_html_e( 'Pages', 'ffstore' ); ?></li>
		</ul>
	</div>
	<style>
		.ffs-pages__intro{max-width:760px;font-size:14px}
		.ffs-pages__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin-top:20px;max-width:1200px}
		.ffs-pages__card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 20px}
		.ffs-pages__card h2{margin:0 0 6px;font-size:17px}
		.ffs-pages__card p{margin:0 0 12px;color:#50575e}
		.ffs-pages__actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0!important}
		.ffs-pages__restore{margin-left:auto;color:#b32d2e;font-size:12px}
		.ffs-pages__more{margin-top:32px}
		.ffs-pages__list{list-style:disc;padding-left:20px}
	</style>
	<script>
		document.addEventListener('click', function (e) {
			var link = e.target.closest('[data-ffs-confirm]');
			if (link && !window.confirm(link.getAttribute('data-ffs-confirm'))) { e.preventDefault(); }
		});
	</script>
	<?php
}

add_action( 'admin_post_ffstore_restore_page', 'ffstore_restore_page' );

/**
 * Set up a page, or put it back to its default layout.
 */
function ffstore_restore_page(): void {
	$key = isset( $_GET['page_key'] ) ? sanitize_key( wp_unslash( $_GET['page_key'] ) ) : '';
	if ( ! isset( ffstore_editable_pages()[ $key ] ) || ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'ffstore' ), 403 );
	}
	check_admin_referer( 'ffstore_restore_page_' . $key );

	$id   = ffstore_editable_page_id( $key );
	$done = 'created';

	if ( ! $id && 'home' === $key ) {
		$id = ffstore_create_home_page();
	} elseif ( ! $id && 'shop' !== $key ) {
		delete_option( 'ffstore_pages_version' );
		ffstore_ensure_pages();
		$id = ffstore_editable_page_id( $key );
	}

	if ( $id && ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'ffstore' ), 403 );
	}

	if ( $id && ffstore_has_section_blocks( $id ) ) {
		$done    = 'restored';
		$content = ffstore_default_page_content( $key );
		if ( 'shop' === $key ) {
			// Keep the shop's own text; reset only the header texts block.
			$rest    = preg_replace( '#<!-- wp:ffstore/shop-head(?:\s[^>]*)?/-->\s*#', '', (string) get_post_field( 'post_content', $id ) );
			$content = trim( $content . "\n\n" . $rest );
		}
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => $content,
			)
		);
	} elseif ( $id ) {
		ffstore_fill_page_blocks( $key, $id );
	}

	wp_safe_redirect( add_query_arg( 'ffs_done', $done, admin_url( 'admin.php?page=ffstore-pages' ) ) );
	exit;
}

add_filter( 'display_post_states', 'ffstore_page_states', 10, 2 );

/**
 * Mark the editable pages in the Pages list.
 *
 * @param string[] $states States.
 * @param WP_Post  $post   Post.
 */
function ffstore_page_states( array $states, WP_Post $post ): array {
	if ( 'page' === $post->post_type && ffstore_has_section_blocks( $post ) ) {
		$states['ffstore_sections'] = __( 'Editable sections', 'ffstore' );
	}
	return $states;
}
