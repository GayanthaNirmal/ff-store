<?php
/**
 * Fallback template (blog, archives, search, pages until designed).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main container page-content">
	<?php if ( is_singular() ) : ?>
		<?php ffstore_breadcrumbs(); ?>
	<?php elseif ( is_search() ) : ?>
		<h1 class="display page-title"><?php echo esc_html( sprintf( /* translators: %s: query */ __( 'Search: %s', 'ffstore' ), get_search_query() ) ); ?></h1>
	<?php elseif ( is_archive() ) : ?>
		<h1 class="display page-title"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
				<?php if ( is_singular() ) : ?>
					<h1 class="display page-title"><?php the_title(); ?></h1>
					<div class="entry-content"><?php the_content(); ?></div>
					<?php wp_link_pages(); ?>
					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>
				<?php else : ?>
					<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="entry-summary"><?php the_excerpt(); ?></div>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p class="muted"><?php esc_html_e( 'Nothing found.', 'ffstore' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
