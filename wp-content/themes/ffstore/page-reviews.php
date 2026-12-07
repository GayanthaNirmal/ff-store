<?php
/**
 * Template Name: Store reviews
 *
 * Used automatically for the page with the slug "reviews" (created by the
 * theme) and selectable for any page. Each part of the page is a block the
 * admin can edit in the block editor.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main reviews-page">
	<?php
	if ( ffstore_has_section_blocks() ) {
		ffstore_the_section_page();
	} else {
		get_template_part( 'template-parts/pages/rp-hero' );
		get_template_part(
			'template-parts/pages/rp-list',
			null,
			array(
				'after' => static function () {
					while ( have_posts() ) {
						the_post();
						if ( '' !== trim( get_the_content() ) ) {
							echo '<div class="entry-content rp-extra">';
							the_content();
							echo '</div>';
						}
					}
				},
			)
		);
		get_template_part( 'template-parts/home/cta' );
	}
	?>
</main>
<?php
get_footer();
