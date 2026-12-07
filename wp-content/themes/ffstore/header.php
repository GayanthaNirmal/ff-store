<?php
/**
 * Site header.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ffstore' ); ?></a>

<div class="page-frame">
	<header class="site-header" data-header>
		<div class="site-header__inner">
			<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php if ( has_custom_logo() ) : ?>
					<span class="brand__logo brand__logo--img"><?php echo wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'ffstore-thumb', false, array( 'alt' => '' ) ); ?></span>
				<?php else : ?>
					<span class="brand__logo" aria-hidden="true"><?php ffstore_icon( 'flame', 16 ); ?></span>
				<?php endif; ?>
				<span class="brand__name"><?php echo esc_html( ffstore_brand() ); ?></span>
			</a>

			<nav class="nav" aria-label="<?php esc_attr_e( 'Primary', 'ffstore' ); ?>" data-nav>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'nav__list',
						'depth'          => 1,
						'fallback_cb'    => 'ffstore_fallback_menu',
					)
				);
				?>
			</nav>

			<div class="header-actions">
				<button class="icon-btn" type="button" data-search-open aria-controls="search-overlay" aria-expanded="false">
					<?php ffstore_icon( 'search', 18 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search accounts', 'ffstore' ); ?></span>
				</button>
				<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
					<a class="icon-btn" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
						<?php ffstore_icon( 'user', 18 ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'My account', 'ffstore' ); ?></span>
					</a>
					<a class="icon-btn header-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-cart-open aria-controls="cart-drawer">
						<?php ffstore_icon( 'cart', 18 ); ?>
						<?php echo ffstore_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'ffstore' ); ?></span>
					</a>
				<?php endif; ?>
				<a class="btn btn--dark btn--sm header-cta" href="<?php echo esc_url( ffstore_shop_url() ); ?>">
					<span class="btn__dot" aria-hidden="true"></span>
					<?php esc_html_e( 'Browse Accounts', 'ffstore' ); ?>
				</a>
				<button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav">
					<?php ffstore_icon( 'menu', 20 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'ffstore' ); ?></span>
				</button>
			</div>
		</div>

		<div class="mobile-nav" id="mobile-nav" hidden data-mobile-nav>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'nav__list',
					'depth'          => 1,
					'fallback_cb'    => 'ffstore_fallback_menu',
				)
			);
			?>
			<a class="btn btn--dark" href="<?php echo esc_url( ffstore_shop_url() ); ?>"><span class="btn__dot" aria-hidden="true"></span><?php esc_html_e( 'Browse Accounts', 'ffstore' ); ?></a>
		</div>
	</header>

	<div class="search-overlay" id="search-overlay" hidden data-search-overlay role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search accounts', 'ffstore' ); ?>">
		<div class="search-overlay__panel">
			<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="ffs-search"><?php esc_html_e( 'Search accounts', 'ffstore' ); ?></label>
				<?php ffstore_icon( 'search', 20 ); ?>
				<input id="ffs-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search level, bundle, evo gun, server…', 'ffstore' ); ?>" autocomplete="off" data-search-input>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<button class="btn btn--dark btn--sm" type="submit"><?php esc_html_e( 'Search', 'ffstore' ); ?></button>
			</form>
			<div class="search-overlay__chips">
				<span class="label"><?php esc_html_e( 'Popular', 'ffstore' ); ?></span>
				<?php
				$ffs_popular = array( 'Cobra', 'Evo AK', 'Level 70', 'India', 'Google login' );
				foreach ( $ffs_popular as $ffs_term ) {
					printf(
						'<a class="chip" href="%s">%s</a>',
						esc_url( add_query_arg( array( 's' => $ffs_term, 'post_type' => 'product' ), home_url( '/' ) ) ),
						esc_html( $ffs_term )
					);
				}
				?>
			</div>
			<button class="icon-btn search-overlay__close" type="button" data-search-close>
				<?php ffstore_icon( 'close', 20 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close search', 'ffstore' ); ?></span>
			</button>
		</div>
	</div>
