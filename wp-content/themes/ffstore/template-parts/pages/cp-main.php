<?php
/**
 * Contact page: message form and info cards. The form's security fields
 * (nonce, signed time token, honeypot) are always printed here.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f      = ffstore_section_values( 'cp-main', $args ?? null );
$ffs_notice = ffstore_contact_notice();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- prefill only.
$ffs_prefill_order = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : '';
$ffs_user          = wp_get_current_user();
?>
	<section class="cp-main container" id="contact-form">
		<div class="cp-form-wrap framed">
			<?php ffstore_corners(); ?>
			<h2 class="cp-form__title"><?php echo esc_html( $ffs_f['form_title'] ); ?></h2>

			<?php if ( $ffs_notice ) : ?>
				<p class="cp-notice cp-notice--<?php echo esc_attr( $ffs_notice['type'] ); ?>" role="<?php echo 'err' === $ffs_notice['type'] ? 'alert' : 'status'; ?>"><?php echo esc_html( $ffs_notice['text'] ); ?></p>
			<?php endif; ?>

			<form class="cp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ffstore_contact">
				<?php wp_nonce_field( 'ffstore_contact', 'ffs_contact_nonce' ); ?>
				<input type="hidden" name="ffs_t" value="<?php echo esc_attr( ffstore_contact_token() ); ?>">
				<div class="cp-form__row">
					<p class="cp-field">
						<label for="cp-name"><?php echo esc_html( $ffs_f['name_label'] ); ?> <span class="required">*</span></label>
						<input id="cp-name" name="ffs_name" type="text" maxlength="80" required autocomplete="name" value="<?php echo esc_attr( $ffs_user->exists() ? $ffs_user->display_name : '' ); ?>">
					</p>
					<p class="cp-field">
						<label for="cp-email"><?php echo esc_html( $ffs_f['email_label'] ); ?> <span class="required">*</span></label>
						<input id="cp-email" name="ffs_email" type="email" required autocomplete="email" value="<?php echo esc_attr( $ffs_user->exists() ? $ffs_user->user_email : '' ); ?>">
					</p>
				</div>
				<div class="cp-form__row">
					<p class="cp-field">
						<label for="cp-topic"><?php echo esc_html( $ffs_f['topic_label'] ); ?></label>
						<select id="cp-topic" name="ffs_topic">
							<?php foreach ( ffstore_contact_topics() as $ffs_value => $ffs_label ) : ?>
								<option value="<?php echo esc_attr( $ffs_value ); ?>"><?php echo esc_html( $ffs_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p class="cp-field">
						<label for="cp-order"><?php echo esc_html( $ffs_f['order_label'] ); ?></label>
						<input id="cp-order" name="ffs_order" type="text" maxlength="30" placeholder="#1234" value="<?php echo esc_attr( $ffs_prefill_order ); ?>">
					</p>
				</div>
				<p class="cp-field">
					<label for="cp-message"><?php echo esc_html( $ffs_f['message_label'] ); ?> <span class="required">*</span></label>
					<textarea id="cp-message" name="ffs_message" rows="6" minlength="10" maxlength="3000" required placeholder="<?php echo esc_attr( $ffs_f['message_hint'] ); ?>"></textarea>
				</p>
				<p class="cp-hp" aria-hidden="true"><label for="cp-company">Company</label><input id="cp-company" name="ffs_company" type="text" tabindex="-1" autocomplete="off"></p>
				<button class="btn btn--dark cp-form__submit" type="submit"><span class="btn__dot" aria-hidden="true"></span><?php echo esc_html( $ffs_f['button_text'] ); ?></button>
				<p class="cp-form__privacy"><?php echo esc_html( $ffs_f['privacy'] ); ?></p>
			</form>
		</div>

		<aside class="cp-side">
			<div class="cp-card cp-card--dark" data-reveal>
				<span class="label"><?php echo esc_html( $ffs_f['time_label'] ); ?></span>
				<p class="display cp-card__big"><?php echo esc_html( $ffs_f['time_big'] ); ?><small><?php echo esc_html( $ffs_f['time_small'] ); ?></small></p>
				<p><?php echo esc_html( $ffs_f['time_text'] ); ?></p>
			</div>
			<div class="cp-card" data-reveal>
				<h3><?php echo esc_html( $ffs_f['order_title'] ); ?></h3>
				<p><?php echo esc_html( $ffs_f['order_text'] ); ?></p>
				<?php if ( function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
					<a class="cp-card__link" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php echo esc_html( $ffs_f['order_link'] ); ?> <?php ffstore_icon( 'arrow-right', 14 ); ?></a>
				<?php endif; ?>
			</div>
			<div class="cp-card" data-reveal>
				<h3><?php echo esc_html( $ffs_f['faq_title'] ); ?></h3>
				<p><?php echo esc_html( $ffs_f['faq_text'] ); ?></p>
				<a class="cp-card__link" href="<?php echo esc_url( $ffs_f['faq_url'] ); ?>"><?php echo esc_html( $ffs_f['faq_link'] ); ?> <?php ffstore_icon( 'arrow-right', 14 ); ?></a>
			</div>
		</aside>
	</section>
