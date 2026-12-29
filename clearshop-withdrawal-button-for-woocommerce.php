<?php
/**
 * Plugin Name:       ClearShop Withdrawal Button for WooCommerce
 * Description:       Adds the EU withdrawal button, the legal guarantee notice and the 30-day lowest price to your WooCommerce store.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Clear Data Tools
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clearshop-withdrawal-button-for-woocommerce
 * WC requires at least: 8.2
 * WC tested up to:   11.4
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

define( 'CSEUC_VERSION', '1.0.0' );
define( 'CSEUC_FILE', __FILE__ );
define( 'CSEUC_DIR', plugin_dir_path( __FILE__ ) );

foreach ( array( 'labels', 'options', 'install', 'withdrawals', 'form', 'guarantee', 'lowest-price', 'privacy', 'admin' ) as $cseuc_part ) {
	require_once CSEUC_DIR . 'includes/class-cseuc-' . $cseuc_part . '.php';
}

register_activation_hook( __FILE__, array( 'CSEUC_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CSEUC_Install', 'deactivate' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		CSEUC_Install::maybe_upgrade();
		CSEUC_Withdrawals::init();
		CSEUC_Form::init();
		CSEUC_Guarantee::init();
		CSEUC_Lowest_Price::init();
		CSEUC_Privacy::init();
		if ( is_admin() ) {
			CSEUC_Admin::init();
		}
		do_action( 'cseuc_loaded' );
	}
);
