<?php
/**
 * Contact page: chat channel cards (links from Customizer → Contact & social).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_f     = ffstore_section_values( 'cp-channels', $args ?? null );
$ffs_links = ffstore_social_links();
$ffs_meta  = array(
	'whatsapp_url'  => array( 'chat', $ffs_f['whatsapp_text'], $ffs_f['whatsapp_cta'] ),
	'discord_url'   => array( 'chat', $ffs_f['discord_text'], $ffs_f['discord_cta'] ),
	'telegram_url'  => array( 'chat', $ffs_f['telegram_text'], $ffs_f['telegram_cta'] ),
	'instagram_url' => array( 'globe', $ffs_f['instagram_text'], $ffs_f['instagram_cta'] ),
	'email'         => array( 'mail', $ffs_f['email_text'], $ffs_f['email_cta'] ),
);
?>
	<?php if ( $ffs_links ) : ?>
		<section class="cp-channels container" aria-label="<?php esc_attr_e( 'Ways to reach us', 'ffstore' ); ?>">
			<?php foreach ( $ffs_links as $ffs_key => $ffs_link ) : ?>
				<?php $ffs_m = $ffs_meta[ $ffs_key ] ?? array( 'chat', '', __( 'Open', 'ffstore' ) ); ?>
				<a class="cp-channel<?php echo 'whatsapp_url' === $ffs_key ? ' cp-channel--main' : ''; ?>" href="<?php echo esc_url( $ffs_link['url'] ); ?>" <?php echo 'email' === $ffs_key ? '' : 'target="_blank" rel="noopener"'; ?> data-reveal>
					<span class="cp-channel__icon"><?php ffstore_icon( $ffs_m[0], 18 ); ?></span>
					<span class="cp-channel__name display"><?php echo esc_html( $ffs_link['label'] ); ?></span>
					<span class="cp-channel__text"><?php echo esc_html( (string) $ffs_m[1] ); ?></span>
					<span class="cp-channel__cta"><?php echo esc_html( (string) $ffs_m[2] ); ?> <?php ffstore_icon( 'arrow-ur', 14 ); ?></span>
				</a>
			<?php endforeach; ?>
		</section>
	<?php elseif ( current_user_can( 'edit_theme_options' ) ) : ?>
		<p class="container cp-admin-note"><?php esc_html_e( 'Admin note: add WhatsApp, Discord, Telegram, Instagram or a support email in Appearance → Customize → Contact & social and they appear here as cards.', 'ffstore' ); ?></p>
	<?php endif; ?>
