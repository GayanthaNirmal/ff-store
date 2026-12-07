<?php
/**
 * Site footer.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

$ffs_social = ffstore_social_links();
?>
	<footer class="site-footer" id="contact">
		<div class="footer-cta container">
			<h2 class="display footer-cta__title" data-reveal>
				<?php esc_html_e( 'Need help?', 'ffstore' ); ?><br>
				<?php esc_html_e( 'Contact us', 'ffstore' ); ?>
				<a class="circle-btn" href="<?php echo esc_url( ffstore_page_url( 'contact', '#contact' ) ); ?>">
					<?php ffstore_icon( 'arrow-ur', 20 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Contact us', 'ffstore' ); ?></span>
				</a>
			</h2>
		</div>

		<div class="footer-grid container">
			<div class="footer-col footer-col--brand">
				<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="brand__logo" aria-hidden="true"><?php ffstore_icon( 'flame', 16 ); ?></span>
					<span class="brand__name"><?php echo esc_html( ffstore_brand() ); ?></span>
				</a>
				<p class="small muted"><?php esc_html_e( 'Checked Free Fire accounts, instant delivery, secure card payments. Serving players worldwide.', 'ffstore' ); ?></p>
			</div>

			<div class="footer-col">
				<span class="label"><?php esc_html_e( 'Store', 'ffstore' ); ?></span>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'footer-links',
						'depth'          => 1,
						'fallback_cb'    => 'ffstore_fallback_menu',
					)
				);
				?>
			</div>

			<div class="footer-col">
				<span class="label"><?php esc_html_e( 'Legal', 'ffstore' ); ?></span>
				<?php
				if ( has_nav_menu( 'legal' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'legal',
							'container'      => false,
							'menu_class'     => 'footer-links',
							'depth'          => 1,
						)
					);
				} else {
					echo '<ul class="footer-links">';
					$ffs_legal = array(
						'/terms/'                    => __( 'Terms', 'ffstore' ),
						'/privacy-policy/'           => __( 'Privacy policy', 'ffstore' ),
						'/guarantee-refund-policy/'  => __( 'Guarantee & refunds', 'ffstore' ),
						'/disclaimer/'               => __( 'Disclaimer', 'ffstore' ),
					);
					foreach ( $ffs_legal as $ffs_path => $ffs_label ) {
						printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $ffs_path ) ), esc_html( $ffs_label ) );
					}
					echo '</ul>';
				}
				?>
			</div>

			<div class="footer-col">
				<span class="label"><?php esc_html_e( 'Contact', 'ffstore' ); ?></span>
				<ul class="footer-links">
					<?php if ( $ffs_social ) : ?>
						<?php foreach ( $ffs_social as $ffs_link ) : ?>
							<li><a href="<?php echo esc_url( $ffs_link['url'] ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $ffs_link['label'] ); ?></a></li>
						<?php endforeach; ?>
					<?php else : ?>
						<li><span class="muted"><?php esc_html_e( 'Add links in Customizer → Contact & social', 'ffstore' ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>

		<div class="footer-pay container">
			<span class="label"><?php esc_html_e( 'We accept', 'ffstore' ); ?></span>
			<span class="pay-badge"><?php ffstore_icon( 'card', 14 ); ?> Visa</span>
			<span class="pay-badge"><?php ffstore_icon( 'card', 14 ); ?> Mastercard</span>
			<span class="pay-badge pay-badge--soon">Crypto <em><?php esc_html_e( 'Soon', 'ffstore' ); ?></em></span>
			<span class="pay-badge pay-badge--soon">PayPal <em><?php esc_html_e( 'Soon', 'ffstore' ); ?></em></span>
			<span class="pay-badge pay-badge--soon"><?php esc_html_e( 'Bank transfer', 'ffstore' ); ?> <em><?php esc_html_e( 'Soon', 'ffstore' ); ?></em></span>
		</div>

		<div class="footer-giant" aria-hidden="true">
			<span class="dot-text" data-marquee><?php echo esc_html( mb_strtoupper( ffstore_brand() ) ); ?></span>
		</div>

		<div class="footer-bottom container">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( ffstore_brand() ); ?>. <?php esc_html_e( 'All rights reserved.', 'ffstore' ); ?></span>
			<span class="muted"><?php esc_html_e( 'Not affiliated with or endorsed by Garena. Free Fire is a trademark of its owner.', 'ffstore' ); ?></span>
		</div>
	</footer>
</div>

<?php wp_footer(); ?>
</body>
</html>
