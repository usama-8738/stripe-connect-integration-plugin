<?php
class Stripe_Connect_Admin {
    
    private $plugin_name;
    private $version;
    
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }
    
    public function enqueue_styles($hook_suffix) {
        $allowed_pages = array(
            'toplevel_page_stripe-connect',
            'stripe-connect_page_stripe-connect-settings',
            'stripe-connect_page_stripe-connect-transactions',
            'stripe-connect_page_stripe-connect-logs',
            'stripe-connect_page_stripe-connect-payment-history',
            'stripe-connect_page_stripe-connect-analytics',
            'stripe-connect_page_stripe-connect-tip-reports',
        );

        if (!in_array($hook_suffix, $allowed_pages)) {
            return;
        }

        wp_enqueue_style(
            $this->plugin_name . '-material-icons',
            'https://fonts.googleapis.com/icon?family=Material+Icons',
            array(),
            null
        );

        wp_enqueue_style(
            $this->plugin_name . '-material',
            'https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css',
            array(),
            '14.0.0'
        );

        wp_enqueue_style(
            $this->plugin_name . '-admin',
            SCI_PLUGIN_URL . 'assets/css/admin-style.css',
            array($this->plugin_name . '-material'),
            $this->version,
            'all'
        );
        
        wp_enqueue_style(
            $this->plugin_name . '-dashboard',
            SCI_PLUGIN_URL . 'assets/css/dashboard.css',
            array($this->plugin_name . '-material'),
            $this->version,
            'all'
        );
        
        wp_enqueue_style(
            $this->plugin_name . '-datatables',
            SCI_PLUGIN_URL . 'assets/css/datatables.min.css',
            array(),
            $this->version,
            'all'
        );
    }
    
    public function enqueue_scripts($hook_suffix) {
        $allowed_pages = array(
            'toplevel_page_stripe-connect',
            'stripe-connect_page_stripe-connect-settings',
            'stripe-connect_page_stripe-connect-transactions',
            'stripe-connect_page_stripe-connect-logs',
            'stripe-connect_page_stripe-connect-payment-history',
            'stripe-connect_page_stripe-connect-analytics',
            'stripe-connect_page_stripe-connect-tip-reports',
        );

        if (!in_array($hook_suffix, $allowed_pages)) {
            return;
        }

        wp_enqueue_script(
            $this->plugin_name . '-material',
            'https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js',
            array(),
            '14.0.0',
            true
        );

        wp_enqueue_script(
            $this->plugin_name . '-admin',
            SCI_PLUGIN_URL . 'assets/js/admin-script.js',
            array('jquery', $this->plugin_name . '-material'),
            $this->version,
            false
        );
        
        wp_enqueue_script(
            $this->plugin_name . '-dashboard',
            SCI_PLUGIN_URL . 'assets/js/dashboard.js',
            array('jquery', 'chart-js'),
            $this->version,
            false
        );
        
        wp_enqueue_script(
            $this->plugin_name . '-datatables',
            SCI_PLUGIN_URL . 'assets/js/datatables.min.js',
            array('jquery'),
            $this->version,
            false
        );
        
        wp_enqueue_script(
            'chart-js',
            'https://cdn.jsdelivr.net/npm/chart.js',
            array(),
            '3.9.1',
            false
        );
        
        wp_localize_script(
            $this->plugin_name . '-admin',
            'sci_ajax',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('sci_ajax_nonce'),
            )
        );

        // Provide dashboard data only on the dashboard page
        if ($hook_suffix === 'toplevel_page_stripe-connect') {
            global $wpdb;
            $mode = get_option('sci_mode', 'test');
            $currency = get_option('sci_currency', 'USD');

            // Build last 7 days revenue data
            $labels = array();
            $values = array();
            $now_ts = current_time('timestamp');
            $table = $wpdb->prefix . 'sci_transactions';
            for ($i = 6; $i >= 0; $i--) {
                $day_date = gmdate('Y-m-d', strtotime("-{$i} days", $now_ts));
                $labels[] = date_i18n('D', strtotime($day_date));
                $sum = (float) $wpdb->get_var($wpdb->prepare(
                    "SELECT SUM(amount) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) = %s",
                    $mode,
                    $day_date
                ));
                $values[] = round($sum ?: 0, 2);
            }

            // Fee distribution sums
            $fee_commission = (float) $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(commission_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
                $mode
            ));
            $fee_application = (float) $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(application_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
                $mode
            ));
			$fee_uber = (float) $wpdb->get_var($wpdb->prepare(
				"SELECT SUM(uber_direct_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
				$mode
			));
			$fee_stripe = (float) $wpdb->get_var($wpdb->prepare(
				"SELECT SUM(stripe_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
				$mode
			));

            // Log counts
            $logger = new Stripe_Connect_Logger();
            $log_stats = $logger->get_log_stats();
            $info_count = 0; $warning_count = 0; $error_count = 0;
            if (!empty($log_stats['by_level'])) {
                foreach ($log_stats['by_level'] as $level_row) {
                    if ($level_row->level === 'info') { $info_count = (int) $level_row->count; }
                    if ($level_row->level === 'warning') { $warning_count = (int) $level_row->count; }
                    if ($level_row->level === 'error') { $error_count = (int) $level_row->count; }
                }
            }

            // Connected accounts
            $accounts_total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sci_connected_accounts");

            wp_localize_script(
                $this->plugin_name . '-dashboard',
                'sci_dashboard',
                array(
                    'mode' => $mode,
                    'currency' => $currency,
                    'revenueLast7Days' => array(
                        'labels' => $labels,
                        'values' => $values,
                    ),
					'feeDistribution' => array(
						'labels' => array('Commission', 'Application', 'Delivery', 'Stripe'),
						'values' => array(
							round($fee_commission, 2),
							round($fee_application, 2),
							round($fee_uber, 2),
							round($fee_stripe, 2),
						),
					),
                    'logCounts' => array(
                        'info' => $info_count,
                        'warning' => $warning_count,
                        'error' => $error_count,
                    ),
                    'connectedAccounts' => array(
                        'total' => $accounts_total,
                    ),
                )
            );
        }
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Stripe Connect',
            'Stripe Connect',
            'manage_options',
            'stripe-connect',
            array($this, 'display_dashboard'),
            'dashicons-money-alt',
            30
        );
        
        add_submenu_page(
            'stripe-connect',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'stripe-connect',
            array($this, 'display_dashboard')
        );
        
        add_submenu_page(
            'stripe-connect',
            'Settings',
            'Settings',
            'manage_options',
            'stripe-connect-settings',
            array($this, 'display_settings')
        );
        
        add_submenu_page(
            'stripe-connect',
            'Transactions',
            'Transactions',
            'manage_options',
            'stripe-connect-transactions',
            array($this, 'display_transactions')
        );
        
        add_submenu_page(
            'stripe-connect',
            'Logs',
            'Logs',
            'manage_options',
            'stripe-connect-logs',
            array($this, 'display_logs')
        );
        
        add_submenu_page(
            'stripe-connect',
            'Payment History',
            'Payment History',
            'manage_options',
            'stripe-connect-payment-history',
            array($this, 'display_payment_history')
        );
        
        add_submenu_page(
            'stripe-connect',
            'Analytics',
            'Analytics',
            'manage_options',
            'stripe-connect-analytics',
            array($this, 'display_analytics')
        );
        
        // Add tip reports if WooCommerce is active
        if (class_exists('WooCommerce')) {
            add_submenu_page(
                'stripe-connect',
                'Tip Reports',
                'Tip Reports',
                'manage_options',
                'stripe-connect-tip-reports',
                array($this, 'display_tip_reports')
            );
        }
    }
    
    public function display_dashboard() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/dashboard-display.php';
    }
    
    public function display_settings() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/settings-display.php';
    }
    
    public function display_transactions() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/transactions-display.php';
    }
    
    public function display_logs() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/logs-display.php';
    }
    
    public function display_tip_reports() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/tip-reports-display.php';
    }
    
    public function display_payment_history() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/payment-history-display.php';
    }
    
    public function display_analytics() {
        require_once SCI_PLUGIN_DIR . 'admin/partials/analytics-display.php';
    }
    
    public function save_settings() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sci_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        // Save settings
        $settings = array(
            'sci_mode' => sanitize_text_field($_POST['mode']),
            'sci_test_publishable_key' => sanitize_text_field($_POST['test_publishable_key']),
            'sci_test_secret_key' => sanitize_text_field($_POST['test_secret_key']),
            'sci_live_publishable_key' => sanitize_text_field($_POST['live_publishable_key']),
            'sci_live_secret_key' => sanitize_text_field($_POST['live_secret_key']),
			'sci_commission_fee_percentage' => floatval($_POST['commission_fee_percentage']),
			'sci_commission_fee_fixed' => floatval($_POST['commission_fee_fixed']),
			'sci_stripe_fee_percentage' => isset($_POST['stripe_fee_percentage']) ? floatval($_POST['stripe_fee_percentage']) : 0,
			'sci_stripe_fee_fixed' => isset($_POST['stripe_fee_fixed']) ? floatval($_POST['stripe_fee_fixed']) : 0,
			'sci_application_fee_percentage' => floatval($_POST['application_fee_percentage']),
            'sci_enable_uber_direct' => isset($_POST['enable_uber_direct']) ? true : false,
            'sci_uber_direct_fee_percentage' => floatval($_POST['uber_direct_fee_percentage']),
            'sci_currency' => sanitize_text_field($_POST['currency']),
            'sci_enable_logging' => isset($_POST['enable_logging']) ? true : false,
            'sci_log_retention_days' => intval($_POST['log_retention_days']),
            'sci_enable_tips' => isset($_POST['enable_tips']) ? true : false,
            'sci_tip_type' => sanitize_text_field($_POST['tip_type']),
            'sci_tip_percentages' => sanitize_text_field($_POST['tip_percentages']),
            'sci_custom_tip_enabled' => isset($_POST['custom_tip_enabled']) ? true : false,
            'sci_tip_location' => sanitize_text_field($_POST['tip_location']),
            'sci_tip_label' => sanitize_text_field($_POST['tip_label']),
            'sci_tip_thank_you' => sanitize_text_field($_POST['tip_thank_you']),
        );
        
        foreach ($settings as $key => $value) {
            update_option($key, $value);
        }
        
        $logger = new Stripe_Connect_Logger();
        $logger->log('info', 'Settings updated', $settings);
        
        wp_send_json_success(array('message' => 'Settings saved successfully'));
    }
    
    public function test_connection() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sci_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        $api = new Stripe_Connect_API();
        $result = $api->test_connection();
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    public function get_logs() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sci_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        $logger = new Stripe_Connect_Logger();
        $logs = $logger->get_logs($_POST);
        
        wp_send_json_success($logs);
    }
    
    public function clear_logs() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sci_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die('Insufficient permissions');
        }
        
        $logger = new Stripe_Connect_Logger();
        $logger->clear_logs(0);
        
        wp_send_json_success(array('message' => 'Logs cleared successfully'));
    }
    
    public function get_transactions() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'sci_ajax_nonce')) {
            wp_die('Security check failed');
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'sci_transactions';
        
        $transactions = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 100");
        
        wp_send_json_success($transactions);
    }
}
