<?php
/**
 * Shop archive header: framed hero (title + count), category chips, search and sort.
 * Uses the same frame language as the home hero (stripes, corner squares, dot text).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_total = (int) wc_get_loop_prop( 'total', 0 );
$ffs_chips = ffstore_shop_chips();
$ffs_head  = ffstore_shop_head_values();
$ffs_dot   = is_search() ? __( 'Search', 'ffstore' ) : ( is_product_taxonomy() ? __( 'Collection', 'ffstore' ) : (string) $ffs_head['dot'] );
?>
<header class="shop-head">
	<div class="shop-hero">
		<div class="shop-hero__side" aria-hidden="true"></div>
		<div class="shop-hero__center framed">
			<?php ffstore_corners(); ?>
			<p class="dot-text shop-hero__dot" aria-hidden="true"><?php echo esc_html( mb_strtoupper( $ffs_dot ) ); ?></p>
			<div class="shop-head__top">
				<?php $ffs_title = is_search() || is_product_taxonomy() ? ffstore_shop_title() : (string) $ffs_head['title']; ?>
				<h1 class="display shop-head__title<?php echo mb_strlen( $ffs_title ) > 8 ? ' shop-head__title--long' : ''; ?>">
					<span data-split><?php echo esc_html( $ffs_title ); ?></span>
					<?php if ( is_shop() && ! is_search() ) : ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Free Fire accounts', 'ffstore' ); ?></span>
					<?php endif; ?>
				</h1>
				<span class="shop-head__count" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of accounts */ _n( '%d account', '%d accounts', $ffs_total, 'ffstore' ), $ffs_total ) ); ?>" data-count-pop><?php echo esc_html( (string) $ffs_total ); ?></span>
			</div>
			<p class="shop-hero__sub label">
				<?php if ( is_search() ) : ?>
					<?php
					/* translators: %s: search query */
					echo esc_html( sprintf( __( 'Results for “%s”', 'ffstore' ), get_search_query() ) );
					?>
				<?php else : ?>
					<span><?php echo esc_html( (string) $ffs_head['sub_left'] ); ?></span>
					<span class="hero__diamond"><?php ffstore_icon( 'diamond', 16 ); ?></span>
					<span><?php echo esc_html( (string) $ffs_head['sub_right'] ); ?></span>
				<?php endif; ?>
			</p>
			<div class="shop-head__desc">
				<?php do_action( 'woocommerce_archive_description' ); ?>
			</div>
		</div>
		<div class="shop-hero__side" aria-hidden="true"></div>
	</div>

	<div class="shop-head__bar">
		<nav class="shop-chips" aria-label="<?php esc_attr_e( 'Account categories', 'ffstore' ); ?>">
			<?php foreach ( $ffs_chips as $ffs_chip ) : ?>
				<a class="shop-chip<?php echo $ffs_chip['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ffs_chip['url'] ); ?>"<?php echo $ffs_chip['active'] ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $ffs_chip['label'] ); ?>
					<span class="shop-chip__count">(<?php echo esc_html( (string) $ffs_chip['count'] ); ?>)</span>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="shop-tools">
			<?php $ffs_active = function_exists( 'ffstore_filter_active_count' ) ? ffstore_filter_active_count() : 0; ?>
			<?php if ( function_exists( 'ffstore_filter_active_count' ) ) : ?>
				<a class="shop-filter-btn<?php echo $ffs_active ? ' is-active' : ''; ?>" href="#filter-drawer" data-filter-open aria-controls="filter-drawer" aria-haspopup="dialog">
					<?php ffstore_icon( 'filter', 14 ); ?>
					<span><?php esc_html_e( 'Filters', 'ffstore' ); ?></span>
					<?php if ( $ffs_active ) : ?>
						<span class="shop-filter-btn__count"><?php echo esc_html( (string) $ffs_active ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<form role="search" method="get" class="shop-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="shop-search-input"><?php esc_html_e( 'Search accounts', 'ffstore' ); ?></label>
				<input id="shop-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search', 'ffstore' ); ?>">
				<input type="hidden" name="post_type" value="product">
				<button type="submit" class="shop-search__btn">
					<?php ffstore_icon( 'search', 14 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search', 'ffstore' ); ?></span>
				</button>
			</form>
			<?php woocommerce_catalog_ordering(); ?>
		</div>
	</div>

	<?php $ffs_fchips = function_exists( 'ffstore_filter_chips' ) ? ffstore_filter_chips() : array(); ?>
	<?php if ( $ffs_fchips ) : ?>
		<div class="shop-active" aria-label="<?php esc_attr_e( 'Active filters', 'ffstore' ); ?>">
			<?php foreach ( $ffs_fchips as $ffs_fchip ) : ?>
				<a class="shop-active__chip" href="<?php echo esc_url( $ffs_fchip['url'] ); ?>">
					<?php echo esc_html( $ffs_fchip['label'] ); ?>
					<?php ffstore_icon( 'close', 12 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Remove filter', 'ffstore' ); ?></span>
				</a>
			<?php endforeach; ?>
			<a class="shop-active__clear" href="<?php echo esc_url( ffstore_filter_base_url() ); ?>"><?php esc_html_e( 'Clear all', 'ffstore' ); ?></a>
		</div>
	<?php endif; ?>
</header>
