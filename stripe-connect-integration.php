<?php
/**
 * Plugin Name: Stripe Connect Integration
 * Plugin URI: https://copixels.com/
 * Description: Complete Stripe Connect integration with commission fees, application fees, and Uber Direct support
 * Version: 1.0.0
 * Author: Muhammad Suleman Afzal
 * License: GPL-2.0+
 * Text Domain: stripe-connect-integration
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Define plugin constants
define('SCI_VERSION', '1.0.0');
define('SCI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SCI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SCI_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Load Composer autoloader if available
if (file_exists(SCI_PLUGIN_DIR . 'vendor/autoload.php')) {
	require_once SCI_PLUGIN_DIR . 'vendor/autoload.php';
}

// Activation hook
register_activation_hook(__FILE__, 'sci_activate');
function sci_activate() {
	ob_start();

	try {
		require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-activator.php';
		Stripe_Connect_Activator::activate();
	} finally {
		$activation_output = ob_get_clean();

		if ($activation_output !== false) {
			$activation_output = trim($activation_output);

			if ($activation_output !== '') {
				error_log(
					sprintf(
						'[Stripe Connect Integration] Activation output suppressed (%d chars): %s',
						strlen($activation_output),
						$activation_output
					)
				);
			}
		}
	}
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'sci_deactivate');
function sci_deactivate() {
	require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-deactivator.php';
	Stripe_Connect_Deactivator::deactivate();
}

// Load the main plugin class
require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-integration.php';

// Initialize the plugin
function run_stripe_connect_integration() {
	$plugin = new Stripe_Connect_Integration();
	$plugin->run();
}
run_stripe_connect_integration();

// Add settings link to plugins page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'sci_add_settings_link');
function sci_add_settings_link($links) {
	$settings_link = '<a href="' . admin_url('admin.php?page=stripe-connect-settings') . '">' . __('Settings', 'stripe-connect-integration') . '</a>';
	array_unshift($links, $settings_link);
	return $links;
}
