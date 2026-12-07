<?php
/**
 * Home page. When the home page is built from blocks (Edit pages → Home),
 * those blocks are shown; otherwise the default sections.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main home">
	<?php
	if ( is_page() && ffstore_has_section_blocks( get_queried_object_id() ) ) {
		ffstore_the_section_page( get_queried_object_id() );
	} else {
		foreach ( ffstore_home_sections() as $ffs_section ) {
			get_template_part( 'template-parts/home/' . sanitize_key( $ffs_section ) );
		}
	}
	?>
</main>
<?php
get_footer();
