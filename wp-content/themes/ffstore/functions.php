<?php
/**
 * FF Store theme bootstrap.
 *
 * Presentation only. Account data, filters, credential vault and reviews
 * logic live in the companion plugin (ffstore-core).
 *
 * @package ffstore
 */

defined( 'ABSPATH' ) || exit;

define( 'FFSTORE_VERSION', '0.1.0' );
define( 'FFSTORE_DIR', get_template_directory() );
define( 'FFSTORE_URI', get_template_directory_uri() );

require FFSTORE_DIR . '/inc/setup.php';
require FFSTORE_DIR . '/inc/hardening.php';
require FFSTORE_DIR . '/inc/customizer.php';
require FFSTORE_DIR . '/inc/template-tags.php';
require FFSTORE_DIR . '/inc/icons.php';
require FFSTORE_DIR . '/inc/pages.php';
require FFSTORE_DIR . '/inc/reviews.php';
require FFSTORE_DIR . '/inc/contact.php';
require FFSTORE_DIR . '/inc/messages.php';
require FFSTORE_DIR . '/inc/enqueue.php';
require FFSTORE_DIR . '/inc/woocommerce.php';
require FFSTORE_DIR . '/inc/woocommerce-single.php';
require FFSTORE_DIR . '/inc/woocommerce-cart.php';
require FFSTORE_DIR . '/inc/woocommerce-pages.php';
require FFSTORE_DIR . '/inc/ff-account.php';
require FFSTORE_DIR . '/inc/vault.php';
require FFSTORE_DIR . '/inc/ff-filters.php';
require FFSTORE_DIR . '/inc/blocks.php';
require FFSTORE_DIR . '/inc/edit-pages.php';
