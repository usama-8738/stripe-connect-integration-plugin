<?php
class Stripe_Connect_Helper {
    
    /**
     * Format amount for display
     */
    public static function format_amount($amount, $currency = 'USD') {
        $symbol = self::get_currency_symbol($currency);
        return $symbol . number_format($amount, 2);
    }
    
    /**
     * Get currency symbol
     */
    public static function get_currency_symbol($currency = 'USD') {
        $symbols = array(
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'CAD' => 'C$',
            'AUD' => 'A$',
            'JPY' => '¥',
            'CHF' => 'Fr',
            'CNY' => '¥',
            'INR' => '₹',
        );
        
        return isset($symbols[$currency]) ? $symbols[$currency] : $currency . ' ';
    }
    
    /**
     * Convert amount to cents for Stripe
     */
    public static function amount_to_cents($amount) {
        return intval($amount * 100);
    }
    
    /**
     * Convert cents to amount
     */
    public static function cents_to_amount($cents) {
        return $cents / 100;
    }
    
    /**
     * Generate a unique transaction ID
     */
    public static function generate_transaction_id() {
        return 'txn_' . wp_generate_password(16, false);
    }
    
    /**
     * Get mode badge HTML
     */
    public static function get_mode_badge($mode = null) {
        if (!$mode) {
            $mode = get_option('sci_mode', 'test');
        }
        
        $class = $mode === 'live' ? 'live-mode' : 'test-mode';
        return '<span class="mode-badge ' . $class . '">' . strtoupper($mode) . '</span>';
    }
    
    /**
     * Get status badge HTML
     */
    public static function get_status_badge($status) {
        $class = 'status-' . sanitize_html_class($status);
        return '<span class="status-badge ' . $class . '">' . esc_html($status) . '</span>';
    }
    
    /**
     * Sanitize and validate API key
     */
    public static function validate_api_key($key, $type = 'secret') {
        if (empty($key)) {
            return false;
        }
        
        if ($type === 'secret') {
            // Secret keys start with sk_test_ or sk_live_
            return preg_match('/^sk_(test|live)_[a-zA-Z0-9]{24,}$/', $key);
        } else {
            // Publishable keys start with pk_test_ or pk_live_
            return preg_match('/^pk_(test|live)_[a-zA-Z0-9]{24,}$/', $key);
        }
    }
    
    /**
     * Get webhook endpoint URL
     */
    public static function get_webhook_endpoint_url() {
        return rest_url('stripe-connect-integration/v1/webhook');
    }
    
    /**
     * Log debug information
     */
    public static function debug_log($message, $data = null) {
        // Only log if WP_DEBUG is enabled and we're not in activation context
        if (!defined('WP_DEBUG') || !WP_DEBUG || defined('DOING_CRON') || defined('DOING_AJAX')) {
            return;
        }
        
        // Check if we're in activation context
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        foreach ($backtrace as $trace) {
            if (isset($trace['function']) && strpos($trace['function'], 'activate') !== false) {
                return; // Don't log during activation
            }
        }
        
        $log_message = '[Stripe Connect Integration] ' . $message;
        if ($data !== null) {
            $log_message .= ' - Data: ' . print_r($data, true);
        }
        
        error_log($log_message);
    }
    
    /**
     * Get transaction status options
     */
    public static function get_transaction_statuses() {
        return array(
            'pending' => __('Pending', 'stripe-connect-integration'),
            'processing' => __('Processing', 'stripe-connect-integration'),
            'succeeded' => __('Succeeded', 'stripe-connect-integration'),
            'failed' => __('Failed', 'stripe-connect-integration'),
            'canceled' => __('Canceled', 'stripe-connect-integration'),
            'refunded' => __('Refunded', 'stripe-connect-integration'),
        );
    }
    
    /**
     * Export data to CSV
     */
    public static function export_to_csv($data, $filename = 'export.csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        if (!empty($data)) {
            // Add headers
            fputcsv($output, array_keys((array) $data[0]));
            
            // Add data rows
            foreach ($data as $row) {
                fputcsv($output, (array) $row);
            }
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Check if user has required capabilities
     */
    public static function user_can_manage() {
        return current_user_can('manage_options');
    }
    
    /**
     * Get relative time string
     */
    public static function time_ago($datetime) {
        $time = strtotime($datetime);
        $now = current_time('timestamp');
        $diff = $now - $time;
        
        if ($diff < 60) {
            return __('Just now', 'stripe-connect-integration');
        } elseif ($diff < 3600) {
            $mins = round($diff / 60);
            return sprintf(_n('%d minute ago', '%d minutes ago', $mins, 'stripe-connect-integration'), $mins);
        } elseif ($diff < 86400) {
            $hours = round($diff / 3600);
            return sprintf(_n('%d hour ago', '%d hours ago', $hours, 'stripe-connect-integration'), $hours);
        } elseif ($diff < 604800) {
            $days = round($diff / 86400);
            return sprintf(_n('%d day ago', '%d days ago', $days, 'stripe-connect-integration'), $days);
        } else {
            return date_i18n(get_option('date_format'), $time);
        }
    }
}
