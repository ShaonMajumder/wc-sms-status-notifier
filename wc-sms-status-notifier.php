<?php
/**
 * Plugin Name: WC SMS Status Notifier
 * Description: Send SMS updates to customers when WooCommerce order statuses change using Infobip.
 * Version: 1.0.0
 * Author: Open Source Community
 * Text Domain: wc-sms-status-notifier
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCSMS_VERSION', '1.0.0' );
define( 'WCSMS_PLUGIN_FILE', __FILE__ );
define( 'WCSMS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once WCSMS_PLUGIN_DIR . 'includes/class-plugin.php';
require_once WCSMS_PLUGIN_DIR . 'includes/class-logger.php';
require_once WCSMS_PLUGIN_DIR . 'includes/Provider/class-infobip.php';
require_once WCSMS_PLUGIN_DIR . 'includes/Jobs/class-retry.php';
require_once WCSMS_PLUGIN_DIR . 'includes/Admin/class-settings.php';

register_activation_hook( __FILE__, array( 'WCSMS\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCSMS\\Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		if ( class_exists( 'WooCommerce' ) ) {
			WCSMS\Plugin::instance()->init();
		}
	}
);
