<?php
/**
 * Pages. WooCommerce's own pages (Cart, Checkout, My Account) get the
 * store layout: step bar, big title and a full-width content area, so the
 * pages WooCommerce creates on install work with this theme as they are.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();

$ffs_wc = function_exists( 'ffstore_is_wc_page' ) && ffstore_is_wc_page();
?>
<main id="main" class="site-main container page-main<?php echo $ffs_wc ? ' wc-page' : ' page-content'; ?>">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>

		<?php if ( $ffs_wc ) : ?>
			<?php get_template_part( 'template-parts/wc/page-head' ); ?>
			<div class="wc-page__content">
				<?php the_content(); ?>
			</div>
		<?php else : ?>
			<?php ffstore_breadcrumbs(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
				<h1 class="display page-title"><?php the_title(); ?></h1>
				<div class="entry-content"><?php the_content(); ?></div>
				<?php wp_link_pages(); ?>
			</article>
		<?php endif; ?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
