<?php
class Stripe_Connect_Activator {

	public static function activate() {
		// Create database tables
		self::create_tables();

		// Set default options
		self::set_default_options();

		// Schedule cron jobs
		self::schedule_cron_jobs();

		// Clear rewrite rules
		flush_rewrite_rules();
	}

	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Transactions table
		$table_transactions = $wpdb->prefix . 'sci_transactions';
		$sql_transactions = "CREATE TABLE IF NOT EXISTS $table_transactions (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            transaction_id varchar(255) NOT NULL,
            order_id bigint(20) DEFAULT NULL,
            amount decimal(10,2) NOT NULL,
            tip_amount decimal(10,2) DEFAULT 0,
            total_amount decimal(10,2) NOT NULL,
            currency varchar(3) NOT NULL,
            status varchar(50) NOT NULL,
            mode varchar(10) NOT NULL,
            commission_fee decimal(10,2) DEFAULT 0,
            application_fee decimal(10,2) DEFAULT 0,
            uber_direct_fee decimal(10,2) DEFAULT 0,
            stripe_fee decimal(10,2) DEFAULT 0,
            platform_fee decimal(10,2) DEFAULT 0,
            net_amount decimal(10,2) DEFAULT 0,
            fulfillment_type varchar(20) DEFAULT 'delivery',
            customer_email varchar(255),
            description text,
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY transaction_id (transaction_id),
            KEY order_id (order_id),
            KEY status (status),
            KEY mode (mode),
            KEY created_at (created_at)
        ) $charset_collate;";

		// Logs table
		$table_logs = $wpdb->prefix . 'sci_logs';
		$sql_logs = "CREATE TABLE IF NOT EXISTS $table_logs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            level varchar(20) NOT NULL,
            message text NOT NULL,
            context longtext,
            source varchar(255),
            mode varchar(10),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY level (level),
            KEY created_at (created_at)
        ) $charset_collate;";

		// Connected accounts table
		$table_accounts = $wpdb->prefix . 'sci_connected_accounts';
		$sql_accounts = "CREATE TABLE IF NOT EXISTS $table_accounts (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            account_id varchar(255) NOT NULL,
            email varchar(255),
            business_name varchar(255),
            status varchar(50),
            capabilities longtext,
            metadata longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY account_id (account_id),
            KEY status (status)
        ) $charset_collate;";

		// Tips table
		$table_tips = $wpdb->prefix . 'sci_tips';
		$sql_tips = "CREATE TABLE IF NOT EXISTS $table_tips (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            order_id bigint(20) NOT NULL,
            tip_amount decimal(10,2) NOT NULL,
            tip_percentage decimal(5,2) DEFAULT NULL,
            tip_type varchar(50) DEFAULT 'fixed',
            customer_name varchar(255),
            customer_email varchar(255),
            payment_method varchar(50),
            status varchar(50) DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		dbDelta($sql_transactions);
		dbDelta($sql_logs);
		dbDelta($sql_accounts);
		dbDelta($sql_tips);
	}

	private static function set_default_options() {
		$default_options = array(
			'sci_mode' => 'test',
			'sci_test_publishable_key' => '',
			'sci_test_secret_key' => '',
			'sci_live_publishable_key' => '',
			'sci_live_secret_key' => '',
			'sci_commission_fee_percentage' => 2.9,
			'sci_commission_fee_fixed' => 0.30,
			'sci_stripe_fee_percentage' => 2.9,
			'sci_stripe_fee_fixed' => 0.30,
			'sci_application_fee_percentage' => 5.0,
			'sci_enable_uber_direct' => false,
			'sci_uber_direct_fee_percentage' => 2.0,
			'sci_webhook_endpoint_secret' => '',
			'sci_enable_logging' => true,
			'sci_log_retention_days' => 30,
			'sci_currency' => 'USD',
			'sci_statement_descriptor' => '',
			'sci_enable_tips' => true,
			'sci_tip_type' => 'both',
			'sci_tip_percentages' => '10,15,18,20,25',
			'sci_custom_tip_enabled' => true,
			'sci_tip_location' => 'both',
			'sci_tip_label' => 'Add a tip for excellent service',
			'sci_tip_thank_you' => 'Thank you for your generous tip!',
		);

		foreach ($default_options as $key => $value) {
			if (get_option($key) === false) {
				add_option($key, $value);
			}
		}
	}

	private static function schedule_cron_jobs() {
		if (!wp_next_scheduled('sci_cleanup_logs')) {
			wp_schedule_event(time(), 'daily', 'sci_cleanup_logs');
		}
	}
}
