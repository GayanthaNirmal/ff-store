<?php
/**
 * Page sections as block-editor (Gutenberg) blocks.
 *
 * Every section of the Home, How it works, Reviews and Contact pages is a
 * dynamic block. The block only stores the texts, links and images the admin
 * changed; the HTML still comes from the same template part, so the design
 * is identical. Blocks with nothing changed show the default texts below.
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Field helpers (used only to describe the sections).
 * ---------------------------------------------------------------------- */

/**
 * One editable field.
 *
 * @param string $type    text|textarea|url|image|number|icon|toggle|list.
 * @param string $label   Label shown in the editor sidebar.
 * @param mixed  $default Default value.
 * @param array  $extra   Extra keys (help, fields, item).
 */
function ffstore_field( string $type, string $label, $default = '', array $extra = array() ): array {
	return array_merge(
		array(
			'type'    => $type,
			'label'   => $label,
			'default' => $default,
		),
		$extra
	);
}

/**
 * Repeating group of fields (steps, cards, questions...).
 *
 * @param string $label   Panel label.
 * @param string $item    Name of one item ("Step").
 * @param array  $fields  Sub fields: key => field.
 * @param array  $default Default items.
 */
function ffstore_field_list( string $label, string $item, array $fields, array $default ): array {
	return ffstore_field( 'list', $label, $default, array( 'item' => $item, 'fields' => $fields ) );
}

/**
 * "EST / 2025" style label from the Customizer year.
 *
 * @param string $format Format with %s.
 */
function ffstore_year_label( string $format ): string {
	return sprintf( $format, ffstore_opt( 'est_year' ) );
}

/* -------------------------------------------------------------------------
 * Section registry.
 * ---------------------------------------------------------------------- */

/**
 * All sections: slug => [title, description, icon, template, fields].
 *
 * @return array<string, array>
 */
function ffstore_sections(): array {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}

	$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ) : '$';
	$shop   = ffstore_shop_url();
	$year   = (int) ffstore_opt( 'est_year' );
	$title  = __( 'Title', 'ffstore' );
	$text   = __( 'Text', 'ffstore' );
	$btn    = __( 'Button text', 'ffstore' );
	$link   = __( 'Button link', 'ffstore' );
	$lines  = __( 'Each new line is shown on its own line.', 'ffstore' );

	$sections = array(
		/* ---------------- Home ---------------- */
		'hero'          => array(
			'title'    => __( 'Home: Hero', 'ffstore' ),
			'icon'     => 'cover-image',
			'template' => 'template-parts/home/hero',
			'fields'   => array(
				'dot'       => ffstore_field( 'text', __( 'Small dotted text', 'ffstore' ), ffstore_opt( 'hero_dot' ) ),
				'word_1'    => ffstore_field( 'text', __( 'Big word 1 (before the video)', 'ffstore' ), ffstore_opt( 'hero_word_1' ) ),
				'word_2'    => ffstore_field( 'text', __( 'Big word 2 (after the video)', 'ffstore' ), ffstore_opt( 'hero_word_2' ) ),
				'word_3'    => ffstore_field( 'text', __( 'Big word 3 (second line)', 'ffstore' ), ffstore_opt( 'hero_word_3' ) ),
				'sub_left'  => ffstore_field( 'text', __( 'Bottom text (left)', 'ffstore' ), ffstore_opt( 'hero_sub_left' ) ),
				'sub_right' => ffstore_field( 'text', __( 'Bottom text (right)', 'ffstore' ), ffstore_opt( 'hero_sub_right' ) ),
			),
		),
		'intro'         => array(
			'title'    => __( 'Home: Intro', 'ffstore' ),
			'icon'     => 'text',
			'template' => 'template-parts/home/intro',
			'fields'   => array(
				'tags'         => ffstore_field_list(
					__( 'Tag buttons', 'ffstore' ),
					__( 'Tag', 'ffstore' ),
					array(
						'icon' => ffstore_field( 'icon', __( 'Icon', 'ffstore' ), 'target' ),
						'text' => ffstore_field( 'text', $text, '' ),
						'url'  => ffstore_field( 'url', __( 'Link', 'ffstore' ), '' ),
					),
					array(
						array( 'icon' => 'target', 'text' => __( 'Evo Guns', 'ffstore' ), 'url' => ffstore_filter_url( array( 'evo_min' => 1 ) ) ),
						array( 'icon' => 'gift', 'text' => __( 'Rare Bundles', 'ffstore' ), 'url' => ffstore_filter_url( array( 'bundle_min' => 1 ) ) ),
						array( 'icon' => 'chart', 'text' => __( 'Level 70+', 'ffstore' ), 'url' => ffstore_filter_url( array( 'level_min' => 70 ) ) ),
					)
				),
				'label'        => ffstore_field( 'text', __( 'Small label', 'ffstore' ), ffstore_year_label( __( 'EST / %s', 'ffstore' ) ) ),
				'text'         => ffstore_field( 'textarea', $text, ffstore_opt( 'intro_text' ) ),
				'latest_title' => ffstore_field( 'text', __( 'Latest account card: title', 'ffstore' ), __( 'Latest Drop', 'ffstore' ) ),
				'latest_empty' => ffstore_field( 'text', __( 'Latest account card: text when no account is for sale', 'ffstore' ), __( 'New accounts are added every day.', 'ffstore' ) ),
			),
		),
		'strip'         => array(
			'title'    => __( 'Home: Photo strip', 'ffstore' ),
			'icon'     => 'format-gallery',
			'template' => 'template-parts/home/strip',
			'fields'   => array(
				'img_1' => ffstore_field( 'image', __( 'Photo 1', 'ffstore' ), ffstore_img( 'home/ff-04.webp' ) ),
				'img_2' => ffstore_field( 'image', __( 'Photo 2', 'ffstore' ), ffstore_img( 'home/ff-12.webp' ) ),
				'img_3' => ffstore_field( 'image', __( 'Photo 3', 'ffstore' ), ffstore_img( 'home/ff-05.webp' ) ),
				'img_4' => ffstore_field( 'image', __( 'Photo 4', 'ffstore' ), ffstore_img( 'home/ff-13.webp' ) ),
				'img_5' => ffstore_field( 'image', __( 'Photo 5', 'ffstore' ), ffstore_img( 'home/ff-08.webp' ) ),
			),
		),
		'trust'         => array(
			'title'    => __( 'Home: Trust icons', 'ffstore' ),
			'icon'     => 'shield',
			'template' => 'template-parts/home/trust',
			'fields'   => array(
				'items' => ffstore_field_list(
					__( 'Icons', 'ffstore' ),
					__( 'Icon', 'ffstore' ),
					array(
						'icon' => ffstore_field( 'icon', __( 'Icon', 'ffstore' ), 'star' ),
						'text' => ffstore_field( 'text', __( 'Text (shown on hover and to screen readers)', 'ffstore' ), '' ),
					),
					array(
						array( 'icon' => 'bolt', 'text' => __( 'Instant delivery', 'ffstore' ) ),
						array( 'icon' => 'shield', 'text' => __( 'Checked accounts', 'ffstore' ) ),
						array( 'icon' => 'card', 'text' => __( 'Secure card pay', 'ffstore' ) ),
						array( 'icon' => 'globe', 'text' => __( 'Worldwide', 'ffstore' ) ),
						array( 'icon' => 'star', 'text' => __( 'Top rated', 'ffstore' ) ),
					)
				),
			),
		),
		'about'         => array(
			'title'    => __( 'Home: About us', 'ffstore' ),
			'icon'     => 'groups',
			'template' => 'template-parts/home/about',
			'fields'   => array(
				'label'  => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'About us', 'ffstore' ) ),
				'text'   => ffstore_field( 'textarea', $text, ffstore_opt( 'about_text' ) ),
				'social' => ffstore_field( 'text', __( 'Social label', 'ffstore' ), __( 'Social', 'ffstore' ), array( 'help' => __( 'The social links come from Appearance → Customize → Contact & social.', 'ffstore' ) ) ),
			),
		),
		'showcase'      => array(
			'title'    => __( 'Home: Accounts showcase', 'ffstore' ),
			'icon'     => 'grid-view',
			'template' => 'template-parts/home/showcase',
			'fields'   => array(
				'label'       => ffstore_field( 'text', __( 'Small label', 'ffstore' ), ffstore_year_label( __( 'EST / %s', 'ffstore' ) ) ),
				'title'       => ffstore_field( 'text', $title, __( 'Accounts Showcase', 'ffstore' ) ),
				'dots'        => ffstore_field( 'text', __( 'Dotted text under the title', 'ffstore' ), $year ? $year . '—' . ( $year + 1 ) : 'HOT DROPS' ),
				'count'       => ffstore_field( 'number', __( 'How many accounts to show (newest first)', 'ffstore' ), 4 ),
				'empty'       => ffstore_field( 'text', __( 'Text when no account is for sale', 'ffstore' ), __( 'New accounts are dropping soon. Check back in a few minutes.', 'ffstore' ) ),
				'button_text' => ffstore_field( 'text', $btn, __( 'All accounts', 'ffstore' ) ),
				'button_url'  => ffstore_field( 'url', $link, $shop ),
			),
		),
		'numbers'       => array(
			'title'    => __( 'Home: Numbers', 'ffstore' ),
			'icon'     => 'chart-bar',
			'template' => 'template-parts/home/numbers',
			'fields'   => array(
				'title'           => ffstore_field( 'textarea', $title, __( 'The numbers', 'ffstore' ) . "\n" . __( 'behind our store', 'ffstore' ), array( 'help' => $lines ) ),
				'sold'            => ffstore_field( 'number', __( 'Accounts sold', 'ffstore' ), (int) ffstore_opt( 'stat_sold' ) ),
				'sold_label'      => ffstore_field( 'text', __( 'Accounts sold: text', 'ffstore' ), __( 'Free Fire accounts sold — the most of any store', 'ffstore' ) ),
				'rating'          => ffstore_field( 'text', __( 'Rating', 'ffstore' ), ffstore_opt( 'stat_rating' ) ),
				'rating_label'    => ffstore_field( 'text', __( 'Rating: text', 'ffstore' ), __( 'Average player rating', 'ffstore' ) ),
				'countries'       => ffstore_field( 'number', __( 'Countries', 'ffstore' ), (int) ffstore_opt( 'stat_countries' ) ),
				'countries_label' => ffstore_field( 'text', __( 'Countries: text', 'ffstore' ), __( 'Countries served', 'ffstore' ) ),
				'delivery'        => ffstore_field( 'number', __( 'Delivery time (minutes)', 'ffstore' ), (int) ffstore_opt( 'stat_delivery' ) ),
				'delivery_label'  => ffstore_field( 'text', __( 'Delivery time: text', 'ffstore' ), __( 'Average delivery time', 'ffstore' ) ),
				'live_label'      => ffstore_field( 'text', __( 'Accounts for sale: text (the number is counted automatically)', 'ffstore' ), __( 'Accounts for sale right now', 'ffstore' ) ),
				'bar_text'        => ffstore_field( 'text', __( 'Bottom dotted text', 'ffstore' ), __( '#1 FREE FIRE ACCOUNT STORE', 'ffstore' ) ),
				'bar_label'       => ffstore_field( 'text', __( 'Bottom label', 'ffstore' ), ffstore_year_label( __( 'Since %s', 'ffstore' ) ) ),
			),
		),
		'collections'   => array(
			'title'    => __( 'Home: Collections', 'ffstore' ),
			'icon'     => 'screenoptions',
			'template' => 'template-parts/home/collections',
			'fields'   => array(
				'items' => ffstore_field_list(
					__( 'Collections', 'ffstore' ),
					__( 'Collection', 'ffstore' ),
					array(
						'img'   => ffstore_field( 'image', __( 'Image', 'ffstore' ), '' ),
						'title' => ffstore_field( 'text', $title, '' ),
						'tags'  => ffstore_field( 'text', __( 'Tags (separate with commas)', 'ffstore' ), '' ),
						'url'   => ffstore_field( 'url', __( 'Link', 'ffstore' ), '' ),
					),
					array(
						array( 'img' => ffstore_img( 'home/ff-07.webp' ), 'title' => __( 'Evo Gun Accounts', 'ffstore' ), 'tags' => __( 'Evo AK', 'ffstore' ) . ', ' . __( 'Evo MP40', 'ffstore' ), 'url' => ffstore_filter_url( array( 'evo_min' => 1 ) ) ),
						array( 'img' => ffstore_img( 'home/ff-03.webp' ), 'title' => __( 'Old / OG Accounts', 'ffstore' ), 'tags' => __( 'Elite Pass', 'ffstore' ) . ', ' . __( '5+ years', 'ffstore' ), 'url' => ffstore_filter_url( array( 'age_min' => 5 ) ) ),
						array( 'img' => ffstore_img( 'home/ff-09.webp' ), 'title' => __( 'Budget Accounts', 'ffstore' ), 'tags' => __( 'Under $50', 'ffstore' ) . ', ' . __( 'Starter', 'ffstore' ), 'url' => ffstore_filter_url( array( 'max_price' => 50 ) ) ),
					)
				),
			),
		),
		'statement'     => array(
			'title'    => __( 'Home: Statement', 'ffstore' ),
			'icon'     => 'editor-quote',
			'template' => 'template-parts/home/statement',
			'fields'   => array(
				'title_1'     => ffstore_field( 'text', __( 'Title: before the video', 'ffstore' ), __( 'The store', 'ffstore' ) ),
				'title_2'     => ffstore_field( 'text', __( 'Title: after the video', 'ffstore' ), __( 'that sold', 'ffstore' ) ),
				'title_rest'  => ffstore_field( 'textarea', __( 'Title: next lines', 'ffstore' ), __( 'the most Free Fire', 'ffstore' ) . "\n" . __( 'accounts', 'ffstore' ), array( 'help' => $lines ) ),
				'text'        => ffstore_field( 'textarea', $text, __( 'Every account on our shelf is checked by our team before it goes live. Screenshots and videos show exactly what you get, and your login arrives the moment your payment clears.', 'ffstore' ) ),
				'button_text' => ffstore_field( 'text', $btn, __( 'Start browsing', 'ffstore' ) ),
				'button_url'  => ffstore_field( 'url', $link, $shop ),
			),
		),
		'badges'        => array(
			'title'    => __( 'Home: Badges', 'ffstore' ),
			'icon'     => 'awards',
			'template' => 'template-parts/home/badges',
			'fields'   => array(
				'giant'  => ffstore_field( 'text', __( 'Big dotted background text', 'ffstore' ), mb_strtoupper( ffstore_brand() ) ),
				'card_1' => ffstore_field( 'textarea', __( 'Card 1 (dark)', 'ffstore' ), __( 'Instant', 'ffstore' ) . "\n" . __( 'Delivery', 'ffstore' ), array( 'help' => $lines ) ),
				'card_2' => ffstore_field( 'textarea', __( 'Card 2 (photo)', 'ffstore' ), __( 'Rare', 'ffstore' ) . "\n" . __( 'Bundles', 'ffstore' ) ),
				'img_2'  => ffstore_field( 'image', __( 'Card 2 photo', 'ffstore' ), ffstore_img( 'home/ff-11.webp' ) ),
				'card_3' => ffstore_field( 'textarea', __( 'Card 3 (dark)', 'ffstore' ), __( 'Checked', 'ffstore' ) . "\n" . __( 'Accounts', 'ffstore' ) ),
				'card_4' => ffstore_field( 'textarea', __( 'Card 4 (light)', 'ffstore' ), __( 'Secure', 'ffstore' ) . "\n" . __( 'Card Pay', 'ffstore' ) ),
			),
		),
		'how'           => array(
			'title'    => __( 'Home: How it works', 'ffstore' ),
			'icon'     => 'list-view',
			'template' => 'template-parts/home/how',
			'fields'   => array(
				'label' => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'Process', 'ffstore' ) ),
				'title' => ffstore_field( 'textarea', $title, __( 'How it', 'ffstore' ) . "\n" . __( 'works', 'ffstore' ), array( 'help' => $lines ) ),
				'steps' => ffstore_field_list(
					__( 'Steps', 'ffstore' ),
					__( 'Step', 'ffstore' ),
					array(
						'title' => ffstore_field( 'text', $title, '' ),
						'text'  => ffstore_field( 'textarea', $text, '' ),
						'tags'  => ffstore_field( 'text', __( 'Tags (separate with commas)', 'ffstore' ), '' ),
					),
					array(
						array( 'title' => __( 'Pick your account', 'ffstore' ), 'text' => __( 'Search by level, likes, server, evo guns or bundle name. Every listing has real screenshots and video.', 'ffstore' ), 'tags' => __( 'Filters', 'ffstore' ) . ', ' . __( 'Video', 'ffstore' ) ),
						array( 'title' => __( 'Pay securely', 'ffstore' ), 'text' => __( 'Check out with Visa or Mastercard. 3-D Secure protects every payment.', 'ffstore' ), 'tags' => 'Visa, Mastercard' ),
						array( 'title' => __( 'Get your login', 'ffstore' ), 'text' => __( 'Your login details appear right after payment, and stay saved in My Account.', 'ffstore' ), 'tags' => __( 'Instant', 'ffstore' ) . ', ' . __( 'Encrypted', 'ffstore' ) ),
						array( 'title' => __( 'Make it yours', 'ffstore' ), 'text' => __( 'Follow our checklist to change the password and bind it to your own email.', 'ffstore' ), 'tags' => __( 'Guarantee', 'ffstore' ) . ', ' . __( 'Support', 'ffstore' ) ),
					)
				),
			),
		),
		'budget'        => array(
			'title'    => __( 'Home: Promise and Shop by budget', 'ffstore' ),
			'icon'     => 'money-alt',
			'template' => 'template-parts/home/budget',
			'fields'   => array(
				'promise_title' => ffstore_field( 'textarea', __( 'Promise: title', 'ffstore' ), __( 'From pick to play,', 'ffstore' ) . "\n" . __( 'every step is safe', 'ffstore' ), array( 'help' => $lines ) ),
				'promise_cols'  => ffstore_field_list(
					__( 'Promise: columns', 'ffstore' ),
					__( 'Column', 'ffstore' ),
					array(
						'title' => ffstore_field( 'text', $title, '' ),
						'text'  => ffstore_field( 'textarea', $text, '' ),
					),
					array(
						array( 'title' => __( 'Checked', 'ffstore' ), 'text' => __( 'We log in and verify every item before listing.', 'ffstore' ) ),
						array( 'title' => __( 'Encrypted', 'ffstore' ), 'text' => __( 'Login details are encrypted and shown only to you.', 'ffstore' ) ),
						array( 'title' => __( 'Guaranteed', 'ffstore' ), 'text' => __( 'Not as described? Report it and we make it right.', 'ffstore' ) ),
					)
				),
				'promise_btn'   => ffstore_field( 'text', __( 'Promise: button text', 'ffstore' ), __( 'Our guarantee', 'ffstore' ) ),
				'promise_url'   => ffstore_field( 'url', __( 'Promise: button link', 'ffstore' ), home_url( '/guarantee-refund-policy/' ) ),
				'budget_title'  => ffstore_field( 'text', __( 'Budget: title', 'ffstore' ), __( 'Shop by budget', 'ffstore' ) ),
				'plans'         => ffstore_field_list(
					__( 'Budget: cards', 'ffstore' ),
					__( 'Card', 'ffstore' ),
					array(
						'chip'        => ffstore_field( 'text', __( 'Small tag', 'ffstore' ), '' ),
						'note'        => ffstore_field( 'text', __( 'Note (top right)', 'ffstore' ), '' ),
						'title'       => ffstore_field( 'text', $title, '' ),
						'from'        => ffstore_field( 'text', __( 'Price "from" (number only)', 'ffstore' ), '' ),
						'list'        => ffstore_field( 'textarea', __( 'Checklist (one item per line)', 'ffstore' ), '' ),
						'button_text' => ffstore_field( 'text', $btn, '' ),
						'url'         => ffstore_field( 'url', $link, '' ),
						'dark'        => ffstore_field( 'toggle', __( 'Dark card', 'ffstore' ), false ),
					),
					array(
						array(
							'chip'        => __( 'Budget', 'ffstore' ),
							/* translators: %s: currency symbol */
							'note'        => sprintf( __( 'Under %s50', 'ffstore' ), $symbol ),
							'title'       => __( 'Starter accounts', 'ffstore' ),
							'from'        => '19',
							'list'        => implode( "\n", array( __( 'Level 40–60', 'ffstore' ), __( 'Good starter bundles', 'ffstore' ), __( 'Instant delivery', 'ffstore' ), __( 'Full guarantee', 'ffstore' ) ) ),
							'button_text' => __( 'Browse accounts', 'ffstore' ),
							'url'         => ffstore_filter_url( array( 'max_price' => 50 ) ),
							'dark'        => false,
						),
						array(
							'chip'        => __( 'Stacked', 'ffstore' ),
							/* translators: %s: currency symbol */
							'note'        => sprintf( __( '%s50 and up', 'ffstore' ), $symbol ),
							'title'       => __( 'Premium accounts', 'ffstore' ),
							'from'        => '50',
							'list'        => implode( "\n", array( __( 'Level 60+ and high likes', 'ffstore' ), __( 'Evo guns and rare bundles', 'ffstore' ), __( 'Old Elite Pass items', 'ffstore' ), __( 'Priority support', 'ffstore' ) ) ),
							'button_text' => __( 'Browse accounts', 'ffstore' ),
							'url'         => ffstore_filter_url( array( 'min_price' => 50 ) ),
							'dark'        => true,
						),
					)
				),
			),
		),
		'reviews'       => array(
			'title'    => __( 'Home: Reviews', 'ffstore' ),
			'icon'     => 'testimonial',
			'template' => 'template-parts/home/reviews',
			'fields'   => array(
				'title' => ffstore_field( 'textarea', $title, __( 'What our', 'ffstore' ) . "\n" . __( 'players say', 'ffstore' ), array( 'help' => __( 'Reviews themselves are managed in Store Reviews.', 'ffstore' ) ) ),
				'empty' => ffstore_field( 'text', __( 'Text when there are no reviews', 'ffstore' ), __( 'Reviews from our players will appear here.', 'ffstore' ) ),
			),
		),
		'brand'         => array(
			'title'    => __( 'Home: Big brand name', 'ffstore' ),
			'icon'     => 'editor-textcolor',
			'template' => 'template-parts/home/brand',
			'fields'   => array(
				'text' => ffstore_field( 'text', __( 'Big text (first word comes before the photo)', 'ffstore' ), mb_strtoupper( ffstore_brand() ) ),
				'img'  => ffstore_field( 'image', __( 'Photo', 'ffstore' ), ffstore_img( 'home/ff-10.webp' ) ),
				'sub'  => ffstore_field( 'textarea', __( 'Small text', 'ffstore' ), __( 'Great accounts come from the smallest details, checked until everything feels right.', 'ffstore' ) ),
			),
		),
		'cta'           => array(
			'title'    => __( 'Call to action bar', 'ffstore' ),
			'icon'     => 'megaphone',
			'template' => 'template-parts/home/cta',
			'fields'   => array(
				'title'       => ffstore_field( 'text', $title, __( 'Ready to drop in?', 'ffstore' ) ),
				'text'        => ffstore_field( 'textarea', $text, __( 'Find your next account in under a minute. Login details arrive the moment you pay.', 'ffstore' ) ),
				'button_text' => ffstore_field( 'text', $btn, __( 'Browse all accounts', 'ffstore' ) ),
				'button_url'  => ffstore_field( 'url', $link, $shop ),
			),
		),

		/* ---------------- How it works page ---------------- */
		'hp-hero'       => array(
			'title'    => __( 'How it works: Top', 'ffstore' ),
			'icon'     => 'cover-image',
			'template' => 'template-parts/pages/hp-hero',
			'fields'   => array(
				'label'   => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'Process', 'ffstore' ) ),
				'title_1' => ffstore_field( 'text', __( 'Title: before the photo', 'ffstore' ), __( 'How it', 'ffstore' ) ),
				'img'     => ffstore_field( 'image', __( 'Photo in the title', 'ffstore' ), ffstore_img( 'home/ff-01.webp' ) ),
				'title_2' => ffstore_field( 'text', __( 'Title: second line', 'ffstore' ), __( 'works.', 'ffstore' ) ),
				'sub'     => ffstore_field( 'textarea', $text, __( 'From picking an account to playing it — four simple steps, all protected.', 'ffstore' ) ),
				'chips'   => ffstore_field_list(
					__( 'Small tags', 'ffstore' ),
					__( 'Tag', 'ffstore' ),
					array(
						'icon' => ffstore_field( 'icon', __( 'Icon', 'ffstore' ), 'check' ),
						'text' => ffstore_field( 'text', $text, '' ),
					),
					array(
						array( 'icon' => 'bolt', 'text' => __( 'Instant', 'ffstore' ) ),
						array( 'icon' => 'card', 'text' => __( 'Secure card pay', 'ffstore' ) ),
						array( 'icon' => 'shield', 'text' => __( 'Guaranteed', 'ffstore' ) ),
					)
				),
			),
		),
		'hp-steps'      => array(
			'title'    => __( 'How it works: Steps', 'ffstore' ),
			'icon'     => 'editor-ol',
			'template' => 'template-parts/pages/hp-steps',
			'fields'   => array(
				'steps' => ffstore_field_list(
					__( 'Steps', 'ffstore' ),
					__( 'Step', 'ffstore' ),
					array(
						'img'   => ffstore_field( 'image', __( 'Photo', 'ffstore' ), '' ),
						'title' => ffstore_field( 'text', $title, '' ),
						'text'  => ffstore_field( 'textarea', $text, '' ),
						'list'  => ffstore_field( 'textarea', __( 'Checklist (one item per line)', 'ffstore' ), '' ),
					),
					array(
						array( 'img' => ffstore_img( 'home/ff-12.webp' ), 'title' => __( 'Pick your account', 'ffstore' ), 'text' => __( 'Browse every account with real screenshots and video. Filter by level, likes, server, evo guns or bundle name until you find the one you want.', 'ffstore' ), 'list' => implode( "\n", array( __( 'Every screenshot is from that exact account', 'ffstore' ), __( 'Search by bundle name, e.g. “Cobra”', 'ffstore' ), __( 'Sold accounts are marked straight away', 'ffstore' ) ) ) ),
						array( 'img' => ffstore_img( 'home/ff-05.webp' ), 'title' => __( 'Pay securely', 'ffstore' ), 'text' => __( 'Check out with Visa or Mastercard. Payments are protected by 3-D Secure and processed by our payment partner — we never see your card number.', 'ffstore' ), 'list' => implode( "\n", array( __( 'Prices in USD, worldwide', 'ffstore' ), __( 'More payment methods coming soon', 'ffstore' ), __( 'Your account is reserved while you pay', 'ffstore' ) ) ) ),
						array( 'img' => ffstore_img( 'home/ff-13.webp' ), 'title' => __( 'Get your login instantly', 'ffstore' ), 'text' => __( 'As soon as your payment clears, the login details appear on the order page and stay saved in My Account. Only you can see them.', 'ffstore' ), 'list' => implode( "\n", array( __( 'Login email and password', 'ffstore' ), __( 'Linked email access where included', 'ffstore' ), __( 'Details stored encrypted', 'ffstore' ) ) ) ),
						array( 'img' => ffstore_img( 'home/ff-11.webp' ), 'title' => __( 'Make it yours', 'ffstore' ), 'text' => __( 'Follow our step-by-step checklist to change the password and bind the account to your own email. Our team is on hand if you get stuck.', 'ffstore' ), 'list' => implode( "\n", array( __( 'Secure-your-account checklist', 'ffstore' ), __( 'Support on WhatsApp, Discord and email', 'ffstore' ), __( 'Covered by our guarantee', 'ffstore' ) ) ) ),
					)
				),
			),
		),
		'hp-get'        => array(
			'title'    => __( 'How it works: What you get', 'ffstore' ),
			'icon'     => 'yes-alt',
			'template' => 'template-parts/pages/hp-get',
			'fields'   => array(
				'title' => ffstore_field( 'text', $title, __( 'What you get', 'ffstore' ) ),
				'items' => ffstore_field_list(
					__( 'Cards', 'ffstore' ),
					__( 'Card', 'ffstore' ),
					array(
						'icon'  => ffstore_field( 'icon', __( 'Icon', 'ffstore' ), 'check' ),
						'title' => ffstore_field( 'text', $title, '' ),
						'text'  => ffstore_field( 'textarea', $text, '' ),
					),
					array(
						array( 'icon' => 'user', 'title' => __( 'Full access', 'ffstore' ), 'text' => __( 'The account login plus the linked email when the listing says so.', 'ffstore' ) ),
						array( 'icon' => 'bolt', 'title' => __( 'Instant delivery', 'ffstore' ), 'text' => __( 'Most logins arrive within minutes of payment.', 'ffstore' ) ),
						array( 'icon' => 'shield', 'title' => __( 'Checked by our team', 'ffstore' ), 'text' => __( 'We log in and confirm every item before listing.', 'ffstore' ) ),
						array( 'icon' => 'check', 'title' => __( 'Guarantee', 'ffstore' ), 'text' => __( 'Not as described? Report it and we make it right.', 'ffstore' ) ),
					)
				),
			),
		),
		'hp-safe'       => array(
			'title'    => __( 'How it works: Is it safe?', 'ffstore' ),
			'icon'     => 'lock',
			'template' => 'template-parts/pages/hp-safe',
			'fields'   => array(
				'label' => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'Protection', 'ffstore' ) ),
				'title' => ffstore_field( 'text', $title, __( 'Is it safe?', 'ffstore' ) ),
				'cols'  => ffstore_field_list(
					__( 'Columns', 'ffstore' ),
					__( 'Column', 'ffstore' ),
					array(
						'title' => ffstore_field( 'text', $title, '' ),
						'text'  => ffstore_field( 'textarea', $text, '' ),
					),
					array(
						array( 'title' => __( 'Encrypted delivery', 'ffstore' ), 'text' => __( 'Login details are stored encrypted and shown only to the buyer who paid.', 'ffstore' ) ),
						array( 'title' => __( 'Checked accounts', 'ffstore' ), 'text' => __( 'Every account is verified by our team before it goes on sale.', 'ffstore' ) ),
						array( 'title' => __( 'Real support', 'ffstore' ), 'text' => __( 'Message us any time — we help you secure the account and fix any problem.', 'ffstore' ) ),
					)
				),
			),
		),
		'hp-faq'        => array(
			'title'    => __( 'How it works: Questions (FAQ)', 'ffstore' ),
			'icon'     => 'editor-help',
			'template' => 'template-parts/pages/hp-faq',
			'fields'   => array(
				'title' => ffstore_field( 'text', $title, __( 'Questions', 'ffstore' ) ),
				'items' => ffstore_field_list(
					__( 'Questions', 'ffstore' ),
					__( 'Question', 'ffstore' ),
					array(
						'q' => ffstore_field( 'text', __( 'Question', 'ffstore' ), '' ),
						'a' => ffstore_field( 'textarea', __( 'Answer', 'ffstore' ), '' ),
					),
					array(
						array( 'q' => __( 'How fast do I get the account?', 'ffstore' ), 'a' => __( 'Usually within minutes. The login details appear on your order page right after payment, and in My Account → Orders. A few high-value orders are checked by hand first, which can take a little longer.', 'ffstore' ) ),
						array( 'q' => __( 'Is it safe to buy a Free Fire account?', 'ffstore' ), 'a' => __( 'We check every account before listing it, deliver logins encrypted, and give you a checklist to secure the account. Note that Garena’s terms do not allow account trading, so there is always some risk from the game side.', 'ffstore' ) ),
						array( 'q' => __( 'Which login types do you sell?', 'ffstore' ), 'a' => __( 'Each listing shows its login type (Google, Facebook, VK, X and more) and what is included, such as the linked email.', 'ffstore' ) ),
						array( 'q' => __( 'Can I see the account before buying?', 'ffstore' ), 'a' => __( 'Yes — every listing has the real screenshots of that account, and many have a video. Use the full-screen gallery to check every item.', 'ffstore' ) ),
						array( 'q' => __( 'What if the account is not as described?', 'ffstore' ), 'a' => __( 'Use “Report a problem” on your order within the guarantee window. We will fix it, replace the account or refund you.', 'ffstore' ) ),
						array( 'q' => __( 'Which payment methods do you accept?', 'ffstore' ), 'a' => __( 'Visa and Mastercard today. PayPal, crypto and bank transfer are coming soon.', 'ffstore' ) ),
					)
				),
			),
		),

		/* ---------------- Reviews page ---------------- */
		'rp-hero'       => array(
			'title'    => __( 'Reviews page: Top', 'ffstore' ),
			'icon'     => 'star-filled',
			'template' => 'template-parts/pages/rp-hero',
			'fields'   => array(
				'label'       => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'What players say', 'ffstore' ) ),
				'title'       => ffstore_field( 'text', $title, __( 'Reviews.', 'ffstore' ) ),
				'sub'         => ffstore_field( 'textarea', $text, __( 'Real feedback from players who bought their accounts here. Every review is checked by our team before it goes live.', 'ffstore' ) ),
				'button_text' => ffstore_field( 'text', $btn, __( 'Write a review', 'ffstore' ) ),
			),
		),
		'rp-list'       => array(
			'title'    => __( 'Reviews page: All reviews', 'ffstore' ),
			'icon'     => 'testimonial',
			'template' => 'template-parts/pages/rp-list',
			'fields'   => array(
				'more'  => ffstore_field( 'text', __( '"Load more" button text', 'ffstore' ), __( 'Load more reviews', 'ffstore' ) ),
				'empty' => ffstore_field( 'text', __( 'Text when there are no reviews', 'ffstore' ), __( 'No reviews yet. Be the first to share your experience!', 'ffstore' ), array( 'help' => __( 'Reviews themselves are managed in Store Reviews.', 'ffstore' ) ) ),
			),
		),

		/* ---------------- Contact page ---------------- */
		'cp-hero'       => array(
			'title'    => __( 'Contact page: Top', 'ffstore' ),
			'icon'     => 'email-alt',
			'template' => 'template-parts/pages/cp-hero',
			'fields'   => array(
				'label'   => ffstore_field( 'text', __( 'Label', 'ffstore' ), __( 'Support', 'ffstore' ) ),
				'title_1' => ffstore_field( 'text', __( 'Title: before the photo', 'ffstore' ), __( 'Contact', 'ffstore' ) ),
				'img'     => ffstore_field( 'image', __( 'Photo in the title', 'ffstore' ), ffstore_img( 'home/ff-06.webp' ) ),
				'title_2' => ffstore_field( 'text', __( 'Title: after the photo', 'ffstore' ), __( 'us.', 'ffstore' ) ),
				'sub'     => ffstore_field( 'textarea', $text, __( 'Questions before buying, help with an order, or a problem with an account — a real person replies, usually within the hour.', 'ffstore' ) ),
				'status'  => ffstore_field( 'text', __( 'Status line (green dot)', 'ffstore' ), __( 'Support online · replies in under 1 hour', 'ffstore' ) ),
			),
		),
		'cp-channels'   => array(
			'title'    => __( 'Contact page: Chat channels', 'ffstore' ),
			'icon'     => 'share',
			'template' => 'template-parts/pages/cp-channels',
			'fields'   => array(
				'whatsapp_text'  => ffstore_field( 'text', __( 'WhatsApp: text', 'ffstore' ), __( 'Fastest reply — usually within minutes.', 'ffstore' ), array( 'help' => __( 'The links come from Appearance → Customize → Contact & social. A card shows only when its link is filled in.', 'ffstore' ) ) ),
				'whatsapp_cta'   => ffstore_field( 'text', __( 'WhatsApp: button', 'ffstore' ), __( 'Open WhatsApp', 'ffstore' ) ),
				'discord_text'   => ffstore_field( 'text', __( 'Discord: text', 'ffstore' ), __( 'Join the server for drops and support.', 'ffstore' ) ),
				'discord_cta'    => ffstore_field( 'text', __( 'Discord: button', 'ffstore' ), __( 'Open Discord', 'ffstore' ) ),
				'telegram_text'  => ffstore_field( 'text', __( 'Telegram: text', 'ffstore' ), __( 'Message us any time.', 'ffstore' ) ),
				'telegram_cta'   => ffstore_field( 'text', __( 'Telegram: button', 'ffstore' ), __( 'Open Telegram', 'ffstore' ) ),
				'instagram_text' => ffstore_field( 'text', __( 'Instagram: text', 'ffstore' ), __( 'New accounts and giveaways.', 'ffstore' ) ),
				'instagram_cta'  => ffstore_field( 'text', __( 'Instagram: button', 'ffstore' ), __( 'Open Instagram', 'ffstore' ) ),
				'email_text'     => ffstore_field( 'text', __( 'Email: text', 'ffstore' ), __( 'For anything that needs details or files.', 'ffstore' ) ),
				'email_cta'      => ffstore_field( 'text', __( 'Email: button', 'ffstore' ), __( 'Send an email', 'ffstore' ) ),
			),
		),
		'cp-main'       => array(
			'title'    => __( 'Contact page: Form and info cards', 'ffstore' ),
			'icon'     => 'feedback',
			'template' => 'template-parts/pages/cp-main',
			'fields'   => array(
				'form_title'     => ffstore_field( 'text', __( 'Form title', 'ffstore' ), __( 'Send a message.', 'ffstore' ), array( 'help' => __( 'Messages arrive in Messages in the admin menu.', 'ffstore' ) ) ),
				'name_label'     => ffstore_field( 'text', __( 'Label: name', 'ffstore' ), __( 'Your name', 'ffstore' ) ),
				'email_label'    => ffstore_field( 'text', __( 'Label: email', 'ffstore' ), __( 'Email', 'ffstore' ) ),
				'topic_label'    => ffstore_field( 'text', __( 'Label: topic', 'ffstore' ), __( 'Topic', 'ffstore' ) ),
				'order_label'    => ffstore_field( 'text', __( 'Label: order number', 'ffstore' ), __( 'Order number (optional)', 'ffstore' ) ),
				'message_label'  => ffstore_field( 'text', __( 'Label: message', 'ffstore' ), __( 'Message', 'ffstore' ) ),
				'message_hint'   => ffstore_field( 'text', __( 'Message box hint', 'ffstore' ), __( 'How can we help?', 'ffstore' ) ),
				'button_text'    => ffstore_field( 'text', __( 'Send button', 'ffstore' ), __( 'Send message', 'ffstore' ) ),
				'privacy'        => ffstore_field( 'text', __( 'Note under the button', 'ffstore' ), __( 'Never send passwords or card numbers in this form.', 'ffstore' ) ),
				'time_label'     => ffstore_field( 'text', __( 'Dark card: label', 'ffstore' ), __( 'Response time', 'ffstore' ) ),
				'time_big'       => ffstore_field( 'text', __( 'Dark card: big text', 'ffstore' ), '<1' ),
				'time_small'     => ffstore_field( 'text', __( 'Dark card: small word after the big text', 'ffstore' ), __( 'hour', 'ffstore' ) ),
				'time_text'      => ffstore_field( 'textarea', __( 'Dark card: text', 'ffstore' ), __( 'Every day, 9am – 12am. Messages outside these hours are answered first thing.', 'ffstore' ) ),
				'order_title'    => ffstore_field( 'text', __( 'Order card: title', 'ffstore' ), __( 'Have an order?', 'ffstore' ) ),
				'order_text'     => ffstore_field( 'textarea', __( 'Order card: text', 'ffstore' ), __( 'Your login details are always in My Account → Orders. Add the order number above so we can help faster.', 'ffstore' ) ),
				'order_link'     => ffstore_field( 'text', __( 'Order card: link text', 'ffstore' ), __( 'Go to my orders', 'ffstore' ) ),
				'faq_title'      => ffstore_field( 'text', __( 'FAQ card: title', 'ffstore' ), __( 'Quick answers', 'ffstore' ) ),
				'faq_text'       => ffstore_field( 'textarea', __( 'FAQ card: text', 'ffstore' ), __( 'Delivery times, safety, login types and our guarantee.', 'ffstore' ) ),
				'faq_link'       => ffstore_field( 'text', __( 'FAQ card: link text', 'ffstore' ), __( 'Read the FAQ', 'ffstore' ) ),
				'faq_url'        => ffstore_field( 'url', __( 'FAQ card: link', 'ffstore' ), ffstore_page_url( 'how', '#how' ) ),
			),
		),

		/* ---------------- Shop page ---------------- */
		'shop-head'     => array(
			'title'       => __( 'Shop: Header texts', 'ffstore' ),
			'icon'        => 'store',
			'template'    => '',
			'inserter'    => false,
			'description' => __( 'Texts at the top of the shop page. The account list, filters and search are added automatically.', 'ffstore' ),
			'fields'      => array(
				'dot'       => ffstore_field( 'text', __( 'Small dotted text', 'ffstore' ), __( 'Free Fire', 'ffstore' ) ),
				'title'     => ffstore_field( 'text', __( 'Big title', 'ffstore' ), __( 'All', 'ffstore' ) ),
				'sub_left'  => ffstore_field( 'text', __( 'Bottom text (left)', 'ffstore' ), __( 'Checked accounts', 'ffstore' ) ),
				'sub_right' => ffstore_field( 'text', __( 'Bottom text (right)', 'ffstore' ), __( 'Instant delivery', 'ffstore' ) ),
			),
		),
	);

	/**
	 * Filter the editable sections.
	 *
	 * @param array $sections Sections.
	 */
	$sections = (array) apply_filters( 'ffstore_sections', $sections );
	return $sections;
}

/**
 * Values for a section: what the admin saved, else the defaults.
 *
 * @param string     $slug Section slug.
 * @param array|null $args Template args (holds 'attrs' when rendered as a block).
 * @return array<string, mixed>
 */
function ffstore_section_values( string $slug, $args = null ): array {
	$sections = ffstore_sections();
	$fields   = $sections[ $slug ]['fields'] ?? array();
	$attrs    = is_array( $args ) && isset( $args['attrs'] ) && is_array( $args['attrs'] ) ? $args['attrs'] : array();
	$values   = array();

	foreach ( $fields as $key => $field ) {
		$value = array_key_exists( $key, $attrs ) ? $attrs[ $key ] : $field['default'];

		if ( 'list' === $field['type'] ) {
			$value = is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
			foreach ( $value as $i => $item ) {
				foreach ( $field['fields'] as $sub_key => $sub ) {
					$item[ $sub_key ] = $item[ $sub_key ] ?? $sub['default'];
				}
				$value[ $i ] = $item;
			}
		} elseif ( 'toggle' === $field['type'] ) {
			$value = (bool) $value;
		} elseif ( ! is_scalar( $value ) ) {
			$value = $field['default'];
		}
		$values[ $key ] = $value;
	}
	return $values;
}

/**
 * Non-empty lines of a textarea value.
 *
 * @param mixed $text Text.
 * @return string[]
 */
function ffstore_lines( $text ): array {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', (array) $lines ), 'strlen' ) );
}

/**
 * Escaped text where each line is separated by <br>.
 *
 * @param mixed $text Text.
 */
function ffstore_br( $text ): string {
	return implode( '<br>', array_map( 'esc_html', ffstore_lines( $text ) ) );
}

/**
 * Comma separated tags as an array.
 *
 * @param mixed $text Text.
 * @return string[]
 */
function ffstore_tags( $text ): array {
	return array_values( array_filter( array_map( 'trim', explode( ',', (string) $text ) ), 'strlen' ) );
}

/**
 * Icon names offered in the editor.
 *
 * @return string[]
 */
function ffstore_icon_choices(): array {
	return array( 'bolt', 'shield', 'card', 'globe', 'star', 'check', 'target', 'gift', 'chart', 'flame', 'play', 'user', 'chat', 'mail', 'cart', 'search', 'lock', 'eye', 'filter', 'diamond', 'plus', 'arrow-right', 'arrow-ur' );
}

/* -------------------------------------------------------------------------
 * Block registration.
 * ---------------------------------------------------------------------- */

add_action( 'init', 'ffstore_register_section_blocks', 20 );

/**
 * Register one dynamic block per section.
 */
function ffstore_register_section_blocks(): void {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'ffstore-blocks',
		FFSTORE_URI . '/assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-data', 'wp-i18n' ),
		ffstore_asset_ver( 'js/blocks-editor.js' ),
		true
	);

	foreach ( ffstore_sections() as $slug => $section ) {
		$attributes = array();
		foreach ( $section['fields'] as $key => $field ) {
			$types              = array(
				'list'   => 'array',
				'toggle' => 'boolean',
				'number' => 'number',
			);
			$attributes[ $key ] = array(
				'type'    => $types[ $field['type'] ] ?? 'string',
				'default' => $field['default'],
			);
		}

		register_block_type(
			'ffstore/' . $slug,
			array(
				'api_version'     => 3,
				'title'           => $section['title'],
				'category'        => 'ffstore',
				'icon'            => $section['icon'],
				'description'     => $section['description'] ?? __( 'Click the section, then change its texts in the panel on the right.', 'ffstore' ),
				'attributes'      => $attributes,
				'supports'        => array(
					'html'            => false,
					'className'       => false,
					'customClassName' => false,
					'inserter'        => $section['inserter'] ?? true,
					'multiple'        => 'shop-head' !== $slug,
				),
				'editor_script'   => 'ffstore-blocks',
				'render_callback' => 'ffstore_render_section_block',
			)
		);
	}
}

/**
 * Render a section block with its template part.
 *
 * @param array    $attrs   Block attributes.
 * @param string   $content Inner content (unused).
 * @param WP_Block $block   Block instance.
 */
function ffstore_render_section_block( $attrs, $content = '', $block = null ): string {
	$slug     = $block instanceof WP_Block ? substr( $block->name, strlen( 'ffstore/' ) ) : '';
	$sections = ffstore_sections();
	if ( ! isset( $sections[ $slug ] ) ) {
		return '';
	}

	// The shop header block only stores texts; the shop page itself prints them.
	if ( 'shop-head' === $slug ) {
		return ffstore_is_block_preview() ? ffstore_shop_head_preview( (array) $attrs ) : '';
	}

	ob_start();
	get_template_part( $sections[ $slug ]['template'], null, array( 'attrs' => (array) $attrs ) );
	return (string) ob_get_clean();
}

/**
 * True while the block editor asks for a section preview.
 */
function ffstore_is_block_preview(): bool {
	return defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in();
}

/**
 * Editor-only preview of the shop header (the real one needs the product loop).
 *
 * @param array $attrs Block attributes.
 */
function ffstore_shop_head_preview( array $attrs ): string {
	$v = ffstore_section_values( 'shop-head', array( 'attrs' => $attrs ) );
	ob_start();
	?>
	<header class="shop-head">
		<div class="shop-hero">
			<div class="shop-hero__side" aria-hidden="true"></div>
			<div class="shop-hero__center framed">
				<?php ffstore_corners(); ?>
				<p class="dot-text shop-hero__dot"><?php echo esc_html( mb_strtoupper( (string) $v['dot'] ) ); ?></p>
				<div class="shop-head__top">
					<h1 class="display shop-head__title<?php echo mb_strlen( (string) $v['title'] ) > 8 ? ' shop-head__title--long' : ''; ?>"><span><?php echo esc_html( (string) $v['title'] ); ?></span></h1>
					<span class="shop-head__count"><?php echo esc_html( (string) ffstore_available_count() ); ?></span>
				</div>
				<p class="shop-hero__sub label">
					<span><?php echo esc_html( (string) $v['sub_left'] ); ?></span>
					<span class="hero__diamond"><?php ffstore_icon( 'diamond', 16 ); ?></span>
					<span><?php echo esc_html( (string) $v['sub_right'] ); ?></span>
				</p>
			</div>
			<div class="shop-hero__side" aria-hidden="true"></div>
		</div>
		<p class="ffs-editor-note"><?php esc_html_e( 'The accounts, filters and search appear here on the live shop page. Text you add below this block shows under the title.', 'ffstore' ); ?></p>
	</header>
	<?php
	return (string) ob_get_clean();
}

/**
 * Shop header texts saved in the Shop page (block "Shop: Header texts").
 *
 * @return array<string, mixed>
 */
function ffstore_shop_head_values(): array {
	static $values = null;
	if ( null !== $values ) {
		return $values;
	}
	$attrs   = array();
	$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
	$shop    = $shop_id > 0 ? get_post( $shop_id ) : null;
	if ( $shop && has_block( 'ffstore/shop-head', $shop ) ) {
		foreach ( parse_blocks( $shop->post_content ) as $block ) {
			if ( 'ffstore/shop-head' === $block['blockName'] ) {
				$attrs = (array) $block['attrs'];
				break;
			}
		}
	}
	$values = ffstore_section_values( 'shop-head', array( 'attrs' => $attrs ) );
	return $values;
}

add_filter( 'block_categories_all', 'ffstore_block_category' );

/**
 * "FF Store sections" group at the top of the block inserter.
 *
 * @param array $categories Categories.
 */
function ffstore_block_category( array $categories ): array {
	array_unshift(
		$categories,
		array(
			'slug'  => 'ffstore',
			'title' => __( 'FF Store sections', 'ffstore' ),
			'icon'  => null,
		)
	);
	return $categories;
}

add_action( 'enqueue_block_editor_assets', 'ffstore_block_editor_data' );

/**
 * Field descriptions for the editor sidebar.
 */
function ffstore_block_editor_data(): void {
	$blocks = array();
	foreach ( ffstore_sections() as $slug => $section ) {
		$blocks[ $slug ] = array(
			'title'  => $section['title'],
			'fields' => $section['fields'],
		);
	}
	wp_add_inline_script(
		'ffstore-blocks',
		'window.FFSTORE_BLOCKS = ' . wp_json_encode(
			array(
				'blocks' => $blocks,
				'icons'  => ffstore_icon_choices(),
			)
		) . ';',
		'before'
	);
}

add_action( 'enqueue_block_assets', 'ffstore_block_canvas_styles' );

/**
 * The real site stylesheet inside the editor canvas, so sections look the same.
 */
function ffstore_block_canvas_styles(): void {
	if ( ! is_admin() ) {
		return;
	}
	wp_enqueue_style( 'ffstore-main', FFSTORE_URI . '/assets/css/main.css', array(), ffstore_asset_ver( 'css/main.css' ) );
	wp_add_inline_style(
		'ffstore-main',
		'.editor-styles-wrapper .wp-block[data-type^="ffstore/"]{max-width:none;margin-left:0;margin-right:0;}'
		. '.editor-styles-wrapper .wp-block[data-type^="ffstore/"] a{pointer-events:none;}'
		. '.editor-styles-wrapper .ffs-editor-note{margin:12px auto 0;max-width:640px;text-align:center;font-size:13px;color:#8a8a8a;}'
		. '.editor-styles-wrapper .ffs-block-loading{min-height:120px;display:grid;place-items:center;color:#8a8a8a;font-size:13px;}'
	);
}

/* -------------------------------------------------------------------------
 * Page rendering.
 * ---------------------------------------------------------------------- */

/**
 * Does this page use the editable section blocks?
 *
 * @param WP_Post|int|null $post Page.
 */
function ffstore_has_section_blocks( $post = null ): bool {
	$post = get_post( $post );
	return $post instanceof WP_Post && false !== strpos( $post->post_content, '<!-- wp:ffstore/' );
}

/**
 * Print a page built from blocks. Section blocks print as they are; any other
 * blocks the admin adds (paragraphs, images...) are wrapped in the content
 * column so they line up with the design.
 *
 * @param WP_Post|int|null $post Page.
 */
function ffstore_the_section_page( $post = null ): void {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	$open = false;
	$html = '';
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		$is_section = is_string( $block['blockName'] ) && 0 === strpos( $block['blockName'], 'ffstore/' );
		if ( null === $block['blockName'] && '' === trim( (string) $block['innerHTML'] ) ) {
			continue;
		}
		if ( $is_section && $open ) {
			$html .= '</div></section>';
			$open  = false;
		} elseif ( ! $is_section && ! $open ) {
			$html .= '<section class="container"><div class="entry-content ffs-extra">';
			$open  = true;
		}
		$html .= render_block( $block );
	}
	if ( $open ) {
		$html .= '</div></section>';
	}

	echo do_shortcode( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block output.
}
