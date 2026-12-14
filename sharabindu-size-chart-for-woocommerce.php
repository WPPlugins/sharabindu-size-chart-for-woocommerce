<?php
/**
 * Plugin Name: Sharabindu Size Chart for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/sharabindu-size-chart-for-woocommerce/
 * Description: Create size charts with a visual table editor, assign them to products or categories and show them in a popup on the product page.
 * Version: 1.0.0
 * Author: sharabindu
 * Author URI: https://sharabindu.com
 * Text Domain: sharabindu-size-chart-for-woocommerce
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SharabinduSizeChart
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Shows a dismissible notice on the Plugins screen only, to users who can act on it.
 * A closure is used so that a second copy of the plugin cannot cause a "Cannot redeclare" error.
 */
$sscw_notice = function ( $type, $message ) {
	add_action(
		'admin_notices',
		function () use ( $type, $message ) {
			$screen = get_current_screen();
			if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $message() ) );
		}
	);
};

/* Stop if another copy of this plugin is already loaded (for example an old zip left in the plugins folder). */
if ( defined( 'SSCW_VERSION' ) ) {
	$sscw_notice(
		'error',
		function () {
			return __( 'Sharabindu Size Chart for WooCommerce cannot run while another version of the size chart plugin is active. Please deactivate one of them.', 'sharabindu-size-chart-for-woocommerce' );
		}
	);
	return;
}

define( 'SSCW_VERSION', '1.0.0' );
define( 'SSCW_FILE', __FILE__ );
define( 'SSCW_DIR', plugin_dir_path( __FILE__ ) );
define( 'SSCW_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SSCW_FILE, true );
		}
	}
);

require_once SSCW_DIR . 'includes/class-sscw-helpers.php';
require_once SSCW_DIR . 'includes/class-sscw-post-type.php';
require_once SSCW_DIR . 'includes/class-sscw-admin.php';
require_once SSCW_DIR . 'includes/class-sscw-dashboard.php';
require_once SSCW_DIR . 'includes/class-sscw-templates.php';
require_once SSCW_DIR . 'includes/class-sscw-settings.php';
require_once SSCW_DIR . 'includes/class-sscw-frontend.php';

register_activation_hook(
	SSCW_FILE,
	function () {
		SSCW_Post_Type::register();
		SSCW_Helpers::sync_caps();
		update_option( 'apsc_caps_version', SSCW_VERSION );
	}
);

add_action(
	'plugins_loaded',
	function () use ( $sscw_notice ) {
		/*
		 * The Pro plugin ("Advanced Product Size Charts for WooCommerce") uses the same post type,
		 * options and meta keys, so it takes over the same charts and settings. Both must never run
		 * together: when Pro is active this free plugin stays idle and the data is left untouched.
		 */
		if ( defined( 'APSC_VERSION' ) ) {
			$sscw_notice(
				'warning',
				function () {
					return __( 'Advanced Product Size Charts for WooCommerce (Pro) is active, so Sharabindu Size Chart for WooCommerce is paused. Your charts and settings are safe. You can deactivate the free plugin.', 'sharabindu-size-chart-for-woocommerce' );
				}
			);
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			$sscw_notice(
				'error',
				function () {
					return __( 'Sharabindu Size Chart for WooCommerce requires WooCommerce. Please install and activate WooCommerce.', 'sharabindu-size-chart-for-woocommerce' );
				}
			);
			return;
		}

		// "Settings" link on the Plugins screen, added only while the plugin is running.
		add_filter(
			'plugin_action_links_' . plugin_basename( SSCW_FILE ),
			function ( $links ) {
				$url = admin_url( 'edit.php?post_type=apsc_chart&page=apsc-dashboard' );
				array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'sharabindu-size-chart-for-woocommerce' ) . '</a>' );
				return $links;
			}
		);

		SSCW_Post_Type::init();
		SSCW_Admin::init();
		SSCW_Dashboard::init();
		SSCW_Templates::init();
		SSCW_Settings::init();
		SSCW_Frontend::init();
		add_action( 'init', array( 'SSCW_Helpers', 'maybe_sync_caps' ), 20 );
	}
);
