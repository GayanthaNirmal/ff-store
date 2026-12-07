<?php
/**
 * Template Name: How it works
 *
 * Used automatically for the page with the slug "how-it-works" (created by
 * the theme) and selectable for any page. Each part of the page is a block
 * the admin can edit in the block editor. A page without those blocks shows
 * the default design, with its editor content under the FAQ.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main how-page">
	<?php
	if ( ffstore_has_section_blocks() ) {
		ffstore_the_section_page();
	} else {
		get_template_part( 'template-parts/pages/hp-hero' );
		get_template_part( 'template-parts/pages/hp-steps' );
		get_template_part( 'template-parts/pages/hp-get' );
		get_template_part( 'template-parts/pages/hp-safe' );
		get_template_part(
			'template-parts/pages/hp-faq',
			null,
			array(
				'after' => static function () {
					while ( have_posts() ) {
						the_post();
						if ( '' !== trim( get_the_content() ) ) {
							echo '<div class="entry-content hp-extra">';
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
