<?php
/**
 * Comments for blog posts (store reviews use their own drawer and page).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$ffs_count = get_comments_number();
			/* translators: %s: number of comments */
			echo esc_html( sprintf( _n( '%s comment', '%s comments', $ffs_count, 'ffstore' ), number_format_i18n( $ffs_count ) ) );
			?>
		</h2>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
				)
			);
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments muted"><?php esc_html_e( 'Comments are closed.', 'ffstore' ); ?></p>
	<?php endif; ?>

	<?php comment_form(); ?>
</section>
