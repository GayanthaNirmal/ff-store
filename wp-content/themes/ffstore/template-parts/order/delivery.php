<?php
/**
 * Buyer's account login card(s): thank-you page and My Account → View order.
 *
 * @package ffstore
 *
 * @var array{cards: array<int, array{name:string,state:string,data:array{login:string,password:string,notes:string}|null}>} $args
 */

defined( 'ABSPATH' ) || exit;

$ffs_cards = $args['cards'] ?? array();
if ( ! $ffs_cards ) {
	return;
}
?>
<section class="ffs-delivery" aria-labelledby="ffs-delivery-title">
	<h2 class="ffs-delivery__title" id="ffs-delivery-title"><?php ffstore_icon( 'lock', 18 ); ?> <?php esc_html_e( 'Your account login', 'ffstore' ); ?></h2>

	<?php foreach ( $ffs_cards as $ffs_n => $ffs_card ) : ?>
		<div class="ffs-delivery__card ffs-delivery__card--<?php echo esc_attr( $ffs_card['state'] ); ?>">
			<p class="ffs-delivery__name"><?php echo esc_html( $ffs_card['name'] ); ?></p>

			<?php if ( 'ready' === $ffs_card['state'] && $ffs_card['data'] ) : ?>
				<?php $ffs_d = $ffs_card['data']; ?>
				<dl class="ffs-delivery__rows">
					<?php if ( '' !== $ffs_d['login'] ) : ?>
						<div class="ffs-delivery__row">
							<dt><?php esc_html_e( 'Login', 'ffstore' ); ?></dt>
							<dd>
								<input class="ffs-delivery__value" type="text" readonly value="<?php echo esc_attr( $ffs_d['login'] ); ?>" id="ffs-login-<?php echo esc_attr( (string) $ffs_n ); ?>" aria-label="<?php esc_attr_e( 'Login', 'ffstore' ); ?>">
								<button class="ffs-delivery__btn" type="button" data-ffs-copy="ffs-login-<?php echo esc_attr( (string) $ffs_n ); ?>"><?php ffstore_icon( 'copy', 14 ); ?><span><?php esc_html_e( 'Copy', 'ffstore' ); ?></span></button>
							</dd>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $ffs_d['password'] ) : ?>
						<div class="ffs-delivery__row">
							<dt><?php esc_html_e( 'Password', 'ffstore' ); ?></dt>
							<dd>
								<input class="ffs-delivery__value" type="password" readonly value="<?php echo esc_attr( $ffs_d['password'] ); ?>" id="ffs-pass-<?php echo esc_attr( (string) $ffs_n ); ?>" aria-label="<?php esc_attr_e( 'Password', 'ffstore' ); ?>" autocomplete="off">
								<button class="ffs-delivery__btn" type="button" data-ffs-show="ffs-pass-<?php echo esc_attr( (string) $ffs_n ); ?>" aria-pressed="false"><?php ffstore_icon( 'eye', 14 ); ?><span><?php esc_html_e( 'Show', 'ffstore' ); ?></span></button>
								<button class="ffs-delivery__btn" type="button" data-ffs-copy="ffs-pass-<?php echo esc_attr( (string) $ffs_n ); ?>"><?php ffstore_icon( 'copy', 14 ); ?><span><?php esc_html_e( 'Copy', 'ffstore' ); ?></span></button>
							</dd>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $ffs_d['notes'] ) : ?>
						<div class="ffs-delivery__row ffs-delivery__row--notes">
							<dt><?php esc_html_e( 'Details', 'ffstore' ); ?></dt>
							<dd><?php echo nl2br( esc_html( $ffs_d['notes'] ) ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
			<?php elseif ( 'held' === $ffs_card['state'] ) : ?>
				<p class="ffs-delivery__wait"><span class="ffs-delivery__dot"></span><?php esc_html_e( 'We are checking your payment. Your login appears here and in your email as soon as it is approved.', 'ffstore' ); ?></p>
			<?php elseif ( 'unpaid' === $ffs_card['state'] ) : ?>
				<p class="ffs-delivery__wait"><span class="ffs-delivery__dot"></span><?php esc_html_e( 'Your login appears here once the payment is confirmed.', 'ffstore' ); ?></p>
			<?php else : ?>
				<p class="ffs-delivery__wait"><span class="ffs-delivery__dot"></span><?php esc_html_e( 'We are preparing this account. You will get an email as soon as the login is ready.', 'ffstore' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<ul class="ffs-delivery__tips">
		<li><?php esc_html_e( 'Log in now, then change the password and link your own email / phone.', 'ffstore' ); ?></li>
		<li><?php esc_html_e( 'Never share these details. Our team will never ask for them.', 'ffstore' ); ?></li>
	</ul>
</section>
