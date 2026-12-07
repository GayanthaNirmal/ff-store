<?php
/**
 * Floating "Reviews" button + side drawer (list, write form, sign-in).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_summary  = ffstore_reviews_summary();
$ffs_settings = ffstore_reviews_settings();
$ffs_floating = ffstore_reviews_floating_enabled();
$ffs_back     = home_url( add_query_arg( array() ) );
$ffs_back     = remove_query_arg( 'reviews', $ffs_back );
$ffs_can_reg  = function_exists( 'WC' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only checks whether a drawer form was just posted.
$ffs_posted   = ! is_user_logged_in() && ! empty( $_POST['ffs_rv'] );
?>
<?php if ( $ffs_floating ) : ?>
	<button class="rv-float" type="button" data-rv-open aria-controls="rv-drawer" aria-haspopup="dialog">
		<span class="rv-float__star" aria-hidden="true"><?php ffstore_icon( 'star', 14 ); ?></span>
		<span class="rv-float__avg"><?php echo esc_html( $ffs_summary['count'] ? number_format_i18n( $ffs_summary['avg'], 1 ) : '—' ); ?></span>
		<span class="rv-float__label"><?php esc_html_e( 'Reviews', 'ffstore' ); ?> <span class="rv-float__count">(<?php echo esc_html( number_format_i18n( $ffs_summary['count'] ) ); ?>)</span></span>
	</button>
<?php endif; ?>

<div class="rv-drawer" id="rv-drawer" hidden data-rv-drawer role="dialog" aria-modal="true" aria-labelledby="rv-drawer-title" data-lenis-prevent<?php echo $ffs_posted ? ' data-rv-autoopen="write"' : ''; ?>>
	<div class="rv-drawer__backdrop" data-rv-close></div>
	<aside class="rv-drawer__panel">
		<header class="rv-drawer__head">
			<h2 class="rv-drawer__title" id="rv-drawer-title"><?php esc_html_e( 'Reviews.', 'ffstore' ); ?></h2>
			<button class="rv-drawer__close" type="button" data-rv-close>
				<?php ffstore_icon( 'close', 18 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Close reviews', 'ffstore' ); ?></span>
			</button>
		</header>

		<div class="rv-drawer__body">
			<?php get_template_part( 'template-parts/reviews/summary', null, array( 'summary' => $ffs_summary ) ); ?>

			<div class="rv-actions">
				<button class="btn btn--dark rv-write-btn" type="button" data-rv-write-toggle aria-expanded="false" aria-controls="rv-write">
					<?php ffstore_icon( 'chat', 14 ); ?> <?php esc_html_e( 'Write a review', 'ffstore' ); ?>
				</button>
			</div>

			<div class="rv-write" id="rv-write" hidden data-rv-write>
				<?php if ( is_user_logged_in() ) : ?>
					<form class="rv-form" data-rv-form novalidate>
						<p class="rv-form__note" data-rv-mine hidden></p>
						<fieldset class="rv-stars-input">
							<legend><?php esc_html_e( 'Your rating', 'ffstore' ); ?></legend>
							<?php for ( $ffs_i = 5; $ffs_i >= 1; $ffs_i-- ) : ?>
								<input type="radio" id="rv-star-<?php echo esc_attr( (string) $ffs_i ); ?>" name="rating" value="<?php echo esc_attr( (string) $ffs_i ); ?>"<?php checked( 5, $ffs_i ); ?>>
								<label for="rv-star-<?php echo esc_attr( (string) $ffs_i ); ?>" title="<?php echo esc_attr( (string) $ffs_i ); ?>">
									<?php ffstore_icon( 'star', 22 ); ?>
									<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %d: stars */ _n( '%d star', '%d stars', $ffs_i, 'ffstore' ), $ffs_i ) ); ?></span>
								</label>
							<?php endfor; ?>
						</fieldset>
						<label class="rv-form__label" for="rv-text"><?php esc_html_e( 'Your review', 'ffstore' ); ?></label>
						<textarea id="rv-text" name="text" rows="5" minlength="<?php echo esc_attr( (string) $ffs_settings['min_len'] ); ?>" maxlength="<?php echo esc_attr( (string) $ffs_settings['max_len'] ); ?>" required placeholder="<?php esc_attr_e( 'How was your account and delivery?', 'ffstore' ); ?>"></textarea>
						<span class="rv-form__count" data-rv-count>0 / <?php echo esc_html( (string) $ffs_settings['max_len'] ); ?></span>
						<div class="rv-hp" aria-hidden="true"><label for="rv-website">Website</label><input id="rv-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
						<button class="btn btn--dark rv-form__submit" type="submit"><?php esc_html_e( 'Submit review', 'ffstore' ); ?></button>
						<p class="rv-form__msg" data-rv-msg role="status" aria-live="polite"></p>
						<p class="rv-form__hint"><?php esc_html_e( 'Reviews appear after our team approves them.', 'ffstore' ); ?></p>
					</form>
				<?php elseif ( function_exists( 'woocommerce_login_form' ) ) : ?>
					<div class="rv-auth" data-rv-auth>
						<p class="rv-auth__intro"><?php esc_html_e( 'Sign in to write a review.', 'ffstore' ); ?></p>
						<?php
						if ( $ffs_posted && function_exists( 'wc_print_notices' ) ) {
							wc_print_notices();
						}
						?>
						<?php if ( $ffs_can_reg ) : ?>
						<div class="rv-tabs" role="tablist">
							<button type="button" role="tab" class="rv-tab is-active" aria-selected="true" aria-controls="rv-login" data-rv-tab="rv-login"><?php esc_html_e( 'Log in', 'ffstore' ); ?></button>
								<button type="button" role="tab" class="rv-tab" aria-selected="false" aria-controls="rv-register" data-rv-tab="rv-register"><?php esc_html_e( 'Create account', 'ffstore' ); ?></button>
						</div>
						<?php endif; ?>

						<div id="rv-login" role="tabpanel" class="rv-tabpanel">
							<?php
							woocommerce_login_form(
								array(
									'redirect' => add_query_arg( 'reviews', 'write', $ffs_back ),
									'hidden'   => false,
								)
							);
							?>
						</div>

						<?php if ( $ffs_can_reg ) : ?>
							<div id="rv-register" role="tabpanel" class="rv-tabpanel" hidden>
								<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?>>
									<?php do_action( 'woocommerce_register_form_start' ); ?>
									<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
										<p class="woocommerce-form-row form-row">
											<label for="rv-reg-username"><?php esc_html_e( 'Username', 'ffstore' ); ?>&nbsp;<span class="required">*</span></label>
											<input type="text" class="woocommerce-Input input-text" name="username" id="rv-reg-username" autocomplete="username" required>
										</p>
									<?php endif; ?>
									<p class="woocommerce-form-row form-row">
										<label for="rv-reg-email"><?php esc_html_e( 'Email address', 'ffstore' ); ?>&nbsp;<span class="required">*</span></label>
										<input type="email" class="woocommerce-Input input-text" name="email" id="rv-reg-email" autocomplete="email" required>
									</p>
									<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
										<p class="woocommerce-form-row form-row">
											<label for="rv-reg-password"><?php esc_html_e( 'Password', 'ffstore' ); ?>&nbsp;<span class="required">*</span></label>
											<input type="password" class="woocommerce-Input input-text" name="password" id="rv-reg-password" autocomplete="new-password" required>
										</p>
									<?php else : ?>
										<p class="rv-auth__note"><?php esc_html_e( 'A link to set your password will be sent to your email.', 'ffstore' ); ?></p>
									<?php endif; ?>
									<?php do_action( 'woocommerce_register_form' ); ?>
									<input type="hidden" name="ffs_rv" value="1">
									<input type="hidden" name="ffs_back" value="<?php echo esc_url( $ffs_back ); ?>">
									<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
									<button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit" name="register" value="<?php esc_attr_e( 'Register', 'ffstore' ); ?>"><?php esc_html_e( 'Create account', 'ffstore' ); ?></button>
									<?php do_action( 'woocommerce_register_form_end' ); ?>
								</form>
							</div>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<p><a class="btn btn--dark" href="<?php echo esc_url( wp_login_url( add_query_arg( 'reviews', 'write', $ffs_back ) ) ); ?>"><?php esc_html_e( 'Sign in to write a review', 'ffstore' ); ?></a></p>
				<?php endif; ?>
			</div>

			<ul class="rv-list" data-rv-list aria-live="polite"></ul>
			<button class="btn btn--outline btn--sm rv-more" type="button" data-rv-more hidden><?php esc_html_e( 'Load more', 'ffstore' ); ?></button>
		</div>

		<footer class="rv-drawer__foot">
			<a class="rv-drawer__all" href="<?php echo esc_url( ffstore_page_url( 'reviews', '#reviews' ) ); ?>"><?php esc_html_e( 'See all reviews', 'ffstore' ); ?> <?php ffstore_icon( 'arrow-right', 14 ); ?></a>
		</footer>
	</aside>
</div>
