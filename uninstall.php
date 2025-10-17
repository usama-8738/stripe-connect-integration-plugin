<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Stripe_Connect_Integration
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Delete plugin options
$options = array(
    'sci_mode',
    'sci_test_publishable_key',
    'sci_test_secret_key',
    'sci_live_publishable_key',
    'sci_live_secret_key',
    'sci_commission_fee_percentage',
    'sci_commission_fee_fixed',
    'sci_application_fee_percentage',
    'sci_enable_uber_direct',
    'sci_uber_direct_fee_percentage',
    'sci_webhook_endpoint_secret',
    'sci_enable_logging',
    'sci_log_retention_days',
    'sci_currency',
    'sci_statement_descriptor',
);

foreach ($options as $option) {
    delete_option($option);
}

// Delete database tables if user chooses complete removal
// Uncomment these lines if you want to remove all data on uninstall
/*
$tables = array(
    $wpdb->prefix . 'sci_transactions',
    $wpdb->prefix . 'sci_logs',
    $wpdb->prefix . 'sci_connected_accounts',
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}
*/

// Clear any scheduled cron jobs
$timestamp = wp_next_scheduled('sci_cleanup_logs');
if ($timestamp) {
    wp_unschedule_event($timestamp, 'sci_cleanup_logs');
}

$timestamp = wp_next_scheduled('sci_sync_transactions');
if ($timestamp) {
    wp_unschedule_event($timestamp, 'sci_sync_transactions');
}