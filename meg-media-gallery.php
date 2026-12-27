<?php
/**
 * Plugin Name:          MEG Product Video & Media Gallery for WooCommerce
 * Description:          Adds uploaded videos, click-to-load YouTube and Vimeo videos and 360° views to the product gallery, also per variation, with an optional hover preview in product lists.
 * Version:              1.0.0
 * Requires at least:    7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               MEG Venture
 * Author URI:           https://megventure.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          meg-media-gallery
 * Domain Path:          /languages
 * WC requires at least: 10.0
 * WC tested up to:      11.4
 *
 * @package Megventure\Woo\MediaGallery
 */

namespace Megventure\Woo\MediaGallery;

defined( 'ABSPATH' ) || exit;

define( 'MEGV_MG_VERSION', '1.0.0' );
define( 'MEGV_MG_FILE', __FILE__ );
define( 'MEGV_MG_PATH', plugin_dir_path( __FILE__ ) );

require_once MEGV_MG_PATH . 'includes/class-rules.php';
require_once MEGV_MG_PATH . 'includes/class-media.php';
require_once MEGV_MG_PATH . 'includes/class-storefront.php';
require_once MEGV_MG_PATH . 'includes/class-hover.php';
require_once MEGV_MG_PATH . 'includes/class-structured-data.php';
require_once MEGV_MG_PATH . 'includes/class-settings.php';
require_once MEGV_MG_PATH . 'includes/class-admin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MEGV_MG_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MEGV_MG_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', __NAMESPACE__ . '\\missing_woocommerce_notice' );
			return;
		}

		( new Storefront() )->register();
		( new Hover() )->register();
		( new Structured_Data() )->register();
		( new Settings() )->register();

		if ( is_admin() ) {
			( new Admin() )->register();
		}

		// Duplicated products get their own variations; the media follows them.
		add_action( 'woocommerce_product_duplicate', array( Media::class, 'duplicate' ), 10, 2 );
	}
);

/**
 * Version of a style or script: the plugin version and the time the file last changed, so that a
 * reinstalled file is not served from a browser or CDN cache.
 *
 * @param string $path File, relative to the plugin folder.
 * @return string
 */
function asset_version( $path ) {
	$file = MEGV_MG_PATH . $path;

	return file_exists( $file ) ? MEGV_MG_VERSION . '.' . filemtime( $file ) : MEGV_MG_VERSION;
}

/**
 * Tell administrators that WooCommerce is needed.
 *
 * @return void
 */
function missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'MEG Product Video & Media Gallery for WooCommerce needs WooCommerce to be installed and active.', 'meg-media-gallery' )
	);
}
