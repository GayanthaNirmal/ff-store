<?php
/**
 * 404 page.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main error-page">
	<section class="hero err-hero">
		<div class="hero__side" aria-hidden="true"></div>
		<div class="hero__center framed">
			<?php ffstore_corners(); ?>
			<p class="dot-text hero__dot" aria-hidden="true"><?php esc_html_e( 'ERROR', 'ffstore' ); ?></p>
			<h1 class="display hero__title"><span data-split>404</span></h1>
			<p class="err-hero__text"><?php esc_html_e( 'This page dropped out of the map. Try searching, or browse the accounts.', 'ffstore' ); ?></p>
			<form role="search" method="get" class="shop-search err-hero__search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="err-search"><?php esc_html_e( 'Search accounts', 'ffstore' ); ?></label>
				<input id="err-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search accounts', 'ffstore' ); ?>">
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<button type="submit" class="shop-search__btn"><?php ffstore_icon( 'search', 14 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'ffstore' ); ?></span></button>
			</form>
			<a class="btn btn--dark" href="<?php echo esc_url( ffstore_shop_url() ); ?>"><span class="btn__dot" aria-hidden="true"></span><?php esc_html_e( 'Browse accounts', 'ffstore' ); ?></a>
		</div>
		<div class="hero__side" aria-hidden="true"></div>
	</section>
</main>
<?php
get_footer();
