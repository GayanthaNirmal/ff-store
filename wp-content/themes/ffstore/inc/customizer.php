<?php
/**
 * Customizer: editable home page texts, numbers and contact links.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for every theme option.
 *
 * @return array<string, string>
 */
function ffstore_option_defaults(): array {
	return array(
		'hero_dot'        => 'FREE FIRE',
		'hero_word_1'     => 'BUY',
		'hero_word_2'     => 'STACKED',
		'hero_word_3'     => 'ACCOUNTS',
		'hero_sub_left'   => 'INSTANT DELIVERY',
		'hero_sub_right'  => 'WORLDWIDE',
		'est_year'        => '2025',
		'intro_text'      => 'The store that has sold the most Free Fire accounts. Every account is checked by hand, delivered instantly and covered by our guarantee.',
		'about_text'      => 'We have sold more Free Fire accounts than any other store, and every one is real, checked and ready to play the moment you pay.',
		'stat_sold'       => '5000',
		'stat_rating'     => '4.9',
		'stat_countries'  => '40',
		'stat_delivery'   => '5',
		'whatsapp_url'    => '',
		'discord_url'     => '',
		'telegram_url'    => '',
		'instagram_url'   => '',
		'support_email'   => '',
	);
}

/**
 * Read a theme option with its default.
 *
 * @param string $key Option key.
 */
function ffstore_opt( string $key ): string {
	$defaults = ffstore_option_defaults();
	$value    = get_theme_mod( 'ffstore_' . $key, $defaults[ $key ] ?? '' );
	return is_scalar( $value ) ? (string) $value : '';
}

add_action( 'customize_register', 'ffstore_customize_register' );

/**
 * Register Customizer controls.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function ffstore_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'ffstore_home',
		array(
			'title'    => __( 'Home page', 'ffstore' ),
			'priority' => 30,
		)
	);
	$wp_customize->add_section(
		'ffstore_contact',
		array(
			'title'    => __( 'Contact & social', 'ffstore' ),
			'priority' => 31,
		)
	);

	$text_fields = array(
		'hero_dot'       => __( 'Hero dotted word', 'ffstore' ),
		'hero_word_1'    => __( 'Hero word 1 (before video)', 'ffstore' ),
		'hero_word_2'    => __( 'Hero word 2 (after video)', 'ffstore' ),
		'hero_word_3'    => __( 'Hero second line', 'ffstore' ),
		'hero_sub_left'  => __( 'Hero tagline left', 'ffstore' ),
		'hero_sub_right' => __( 'Hero tagline right', 'ffstore' ),
		'est_year'       => __( 'Established year', 'ffstore' ),
	);
	foreach ( $text_fields as $key => $label ) {
		ffstore_add_control( $wp_customize, $key, $label, 'ffstore_home', 'text', 'sanitize_text_field' );
	}

	ffstore_add_control( $wp_customize, 'intro_text', __( 'Intro text', 'ffstore' ), 'ffstore_home', 'textarea', 'sanitize_textarea_field' );
	ffstore_add_control( $wp_customize, 'about_text', __( 'About text', 'ffstore' ), 'ffstore_home', 'textarea', 'sanitize_textarea_field' );

	$number_fields = array(
		'stat_sold'      => __( 'Accounts sold (number)', 'ffstore' ),
		'stat_rating'    => __( 'Average rating (e.g. 4.9)', 'ffstore' ),
		'stat_countries' => __( 'Countries served', 'ffstore' ),
		'stat_delivery'  => __( 'Average delivery time (minutes)', 'ffstore' ),
	);
	foreach ( $number_fields as $key => $label ) {
		ffstore_add_control( $wp_customize, $key, $label, 'ffstore_home', 'text', 'ffstore_sanitize_number' );
	}

	$url_fields = array(
		'whatsapp_url'  => __( 'WhatsApp link', 'ffstore' ),
		'discord_url'   => __( 'Discord link', 'ffstore' ),
		'telegram_url'  => __( 'Telegram link', 'ffstore' ),
		'instagram_url' => __( 'Instagram link', 'ffstore' ),
	);
	foreach ( $url_fields as $key => $label ) {
		ffstore_add_control( $wp_customize, $key, $label, 'ffstore_contact', 'url', 'esc_url_raw' );
	}
	ffstore_add_control( $wp_customize, 'support_email', __( 'Support email', 'ffstore' ), 'ffstore_contact', 'email', 'sanitize_email' );
}

/**
 * Helper to add a setting + control pair.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 * @param string               $key          Option key without prefix.
 * @param string               $label        Label.
 * @param string               $section      Section id.
 * @param string               $type         Control type.
 * @param callable|string      $sanitize     Sanitize callback.
 */
function ffstore_add_control( WP_Customize_Manager $wp_customize, string $key, string $label, string $section, string $type, $sanitize ): void {
	$defaults = ffstore_option_defaults();
	$wp_customize->add_setting(
		'ffstore_' . $key,
		array(
			'default'           => $defaults[ $key ] ?? '',
			'sanitize_callback' => $sanitize,
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'ffstore_' . $key,
		array(
			'label'   => $label,
			'section' => $section,
			'type'    => $type,
		)
	);
}

/**
 * Keep only digits and one dot.
 *
 * @param mixed $value Raw value.
 */
function ffstore_sanitize_number( $value ): string {
	$value = preg_replace( '/[^0-9.]/', '', (string) $value );
	return is_string( $value ) ? $value : '';
}
