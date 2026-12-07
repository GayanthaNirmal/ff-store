<?php
/**
 * Template Name: Contact
 *
 * Used automatically for the page with the slug "contact" (created by the
 * theme) and selectable for any page. Each part of the page is a block the
 * admin can edit in the block editor. Channels come from
 * Customizer → Contact & social.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main contact-page">
	<?php
	if ( ffstore_has_section_blocks() ) {
		ffstore_the_section_page();
	} else {
		get_template_part( 'template-parts/pages/cp-hero' );
		get_template_part( 'template-parts/pages/cp-channels' );
		get_template_part( 'template-parts/pages/cp-main' );

		while ( have_posts() ) {
			the_post();
			if ( '' !== trim( get_the_content() ) ) {
				echo '<section class="container"><div class="entry-content cp-extra">';
				the_content();
				echo '</div></section>';
			}
		}
	}
	?>
</main>
<?php
get_footer();
