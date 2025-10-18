<?php
class Stripe_Connect_Public {
    
    private $plugin_name;
    private $version;
    
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }
    
    public function enqueue_styles() {
        // Enqueue public styles if needed
        wp_enqueue_style(
            $this->plugin_name,
            SCI_PLUGIN_URL . 'assets/css/public-style.css',
            array(),
            $this->version,
            'all'
        );
    }
    
    public function enqueue_scripts() {
        // Enqueue Stripe.js
        wp_enqueue_script(
            'stripe-js',
            'https://js.stripe.com/v3/',
            array(),
            null,
            true
        );
        
        // Enqueue public scripts
        wp_enqueue_script(
            $this->plugin_name,
            SCI_PLUGIN_URL . 'assets/js/public-script.js',
            array('jquery', 'stripe-js'),
            $this->version,
            true
        );
        
        // Localize script
        $mode = get_option('sci_mode', 'test');
        $publishable_key = $mode === 'live' ? 
            get_option('sci_live_publishable_key') : 
            get_option('sci_test_publishable_key');
        
        wp_localize_script(
            $this->plugin_name,
            'sci_public',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'stripe_key' => $publishable_key,
                'mode' => $mode,
                'currency' => get_option('sci_currency', 'USD'),
                'nonce' => wp_create_nonce('sci_public_nonce'),
            )
        );
    }
    
    /**
     * Register REST API webhook endpoint
     */
    public function register_webhook_endpoint() {
        register_rest_route('stripe-connect-integration/v1', '/webhook', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_webhook'),
            'permission_callback' => '__return_true',
        ));
    }
    
    /**
     * Handle Stripe webhook
     */
    public function handle_webhook($request) {
        $payload = $request->get_body();
        $sig_header = $request->get_header('stripe-signature');
        $endpoint_secret = get_option('sci_webhook_endpoint_secret');
        
        $logger = new Stripe_Connect_Logger();
        
        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload,
                $sig_header,
                $endpoint_secret
            );
        } catch(\UnexpectedValueException $e) {
            $logger->log('error', 'Invalid webhook payload', array('error' => $e->getMessage()));
            return new WP_Error('invalid_payload', 'Invalid payload', array('status' => 400));
        } catch(\Stripe\Exception\SignatureVerificationException $e) {
            $logger->log('error', 'Invalid webhook signature', array('error' => $e->getMessage()));
            return new WP_Error('invalid_signature', 'Invalid signature', array('status' => 400));
        }
        
        // Handle the event
        switch ($event->type) {
            case 'payment_intent.succeeded':
                $this->handle_payment_success($event->data->object);
                break;
            
            case 'payment_intent.payment_failed':
                $this->handle_payment_failure($event->data->object);
                break;
            
            case 'charge.succeeded':
                $this->handle_charge_success($event->data->object);
                break;
            
            case 'account.updated':
                $this->handle_account_update($event->data->object);
                break;
            
            case 'transfer.created':
                $this->handle_transfer_created($event->data->object);
                break;
            
            default:
                $logger->log('info', 'Unhandled webhook event', array('type' => $event->type));
        }
        
        return new WP_REST_Response('Success', 200);
    }
    
    /**
     * Handle successful payment
     */
    private function handle_payment_success($payment_intent) {
        global $wpdb;
        $table = $wpdb->prefix . 'sci_transactions';
        
        $amount = isset($payment_intent->amount) ? ($payment_intent->amount / 100) : 0;
        $metadata = array();
        $raw_metadata = isset($payment_intent->metadata) ? $payment_intent->metadata : array();
        
        if (is_object($raw_metadata) && method_exists($raw_metadata, 'toArray')) {
            $metadata = $raw_metadata->toArray();
        } elseif (is_array($raw_metadata)) {
            $metadata = $raw_metadata;
        }

        $commission_fee = isset($metadata['sci_commission_fee']) ? floatval($metadata['sci_commission_fee']) : (isset($metadata['commission_fee']) ? floatval($metadata['commission_fee']) : 0);
        $application_fee = isset($metadata['sci_application_fee']) ? floatval($metadata['sci_application_fee']) : (isset($metadata['application_fee']) ? floatval($metadata['application_fee']) : 0);
        $uber_direct_fee = isset($metadata['sci_uber_direct_fee']) ? floatval($metadata['sci_uber_direct_fee']) : (isset($metadata['uber_direct_fee']) ? floatval($metadata['uber_direct_fee']) : 0);
        $stripe_fee = isset($metadata['sci_stripe_fee']) ? floatval($metadata['sci_stripe_fee']) : 0;
        $platform_fee = isset($metadata['sci_platform_fees']) ? floatval($metadata['sci_platform_fees']) : ($commission_fee + $application_fee + $uber_direct_fee);
        $total_fees = isset($metadata['sci_total_fees']) ? floatval($metadata['sci_total_fees']) : ($platform_fee + $stripe_fee);
        $tip_amount = isset($metadata['sci_tip_amount']) ? floatval($metadata['sci_tip_amount']) : 0;
        $base_amount = isset($metadata['sci_base_amount']) ? floatval($metadata['sci_base_amount']) : $amount;
		$charge_amount_meta = isset($metadata['sci_charge_amount']) ? floatval($metadata['sci_charge_amount']) : null;
		$total_amount = ($charge_amount_meta !== null) ? $charge_amount_meta : (isset($metadata['sci_total_amount']) ? floatval($metadata['sci_total_amount']) : ($base_amount + $tip_amount));
        $net_amount = isset($metadata['sci_net_amount']) ? floatval($metadata['sci_net_amount']) : ($total_amount - $total_fees);
        $fulfillment_type = isset($metadata['sci_fulfillment_type']) ? sanitize_text_field($metadata['sci_fulfillment_type']) : 'delivery';
        
        $wpdb->insert(
            $table,
            array(
                'transaction_id' => $payment_intent->id,
                'amount' => $base_amount,
                'tip_amount' => $tip_amount,
                'total_amount' => $total_amount,
                'currency' => strtoupper($payment_intent->currency),
                'status' => 'succeeded',
                'mode' => get_option('sci_mode', 'test'),
                'commission_fee' => $commission_fee,
                'application_fee' => $application_fee,
                'uber_direct_fee' => $uber_direct_fee,
                'stripe_fee' => $stripe_fee,
                'platform_fee' => $platform_fee,
                'net_amount' => $net_amount,
                'fulfillment_type' => $fulfillment_type,
                'customer_email' => $payment_intent->receipt_email,
                'description' => $payment_intent->description,
                'metadata' => json_encode($metadata),
                'created_at' => current_time('mysql'),
            )
        );
        
        $logger = new Stripe_Connect_Logger();
        $logger->log('info', 'Payment succeeded', array(
            'payment_intent_id' => $payment_intent->id,
            'amount' => $base_amount,
            'fees' => array(
                'commission' => $commission_fee,
                'application' => $application_fee,
                'uber_direct' => $uber_direct_fee,
                'stripe' => $stripe_fee,
                'platform' => $platform_fee,
                'total' => $total_fees,
                'net' => $net_amount,
            ),
        ));
    }
    
    /**
     * Handle failed payment
     */
    private function handle_payment_failure($payment_intent) {
        global $wpdb;
        $table = $wpdb->prefix . 'sci_transactions';
        
        $wpdb->insert(
            $table,
            array(
                'transaction_id' => $payment_intent->id,
                'amount' => $payment_intent->amount / 100,
                'currency' => strtoupper($payment_intent->currency),
                'status' => 'failed',
                'mode' => get_option('sci_mode', 'test'),
                'customer_email' => $payment_intent->receipt_email,
                'description' => $payment_intent->description,
                'metadata' => json_encode($payment_intent->metadata),
                'created_at' => current_time('mysql'),
            )
        );
        
        $logger = new Stripe_Connect_Logger();
        $logger->log('error', 'Payment failed', array(
            'payment_intent_id' => $payment_intent->id,
            'error' => $payment_intent->last_payment_error,
        ));
    }
    
    /**
     * Handle successful charge
     */
    private function handle_charge_success($charge) {
        // Update transaction if it exists
        global $wpdb;
        $table = $wpdb->prefix . 'sci_transactions';
        
        $wpdb->update(
            $table,
            array(
                'status' => 'succeeded',
                'updated_at' => current_time('mysql'),
            ),
            array('transaction_id' => $charge->payment_intent)
        );
    }
    
    /**
     * Handle account update
     */
    private function handle_account_update($account) {
        global $wpdb;
        $table = $wpdb->prefix . 'sci_connected_accounts';
        
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$table} WHERE account_id = %s",
            $account->id
        ));
        
        $data = array(
            'account_id' => $account->id,
            'email' => $account->email,
            'business_name' => $account->business_profile->name,
            'status' => $account->charges_enabled ? 'active' : 'pending',
            'capabilities' => json_encode($account->capabilities),
            'metadata' => json_encode($account->metadata),
            'updated_at' => current_time('mysql'),
        );
        
        if ($existing) {
            $wpdb->update($table, $data, array('id' => $existing->id));
        } else {
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
        }
    }
    
    /**
     * Handle transfer created
     */
    private function handle_transfer_created($transfer) {
        $logger = new Stripe_Connect_Logger();
        $logger->log('info', 'Transfer created', array(
            'transfer_id' => $transfer->id,
            'amount' => $transfer->amount / 100,
            'destination' => $transfer->destination,
        ));
    }
    
    /**
     * Render Stripe Connect button shortcode
     */
    public function render_connect_button($atts) {
        $atts = shortcode_atts(array(
            'text' => 'Connect with Stripe',
            'class' => 'stripe-connect-button',
            'redirect_url' => home_url('/stripe-connect-return'),
        ), $atts);
        
        $api = new Stripe_Connect_API();
        $account = $api->create_account();
        
        if ($account['success']) {
            $link = $api->create_account_link(
                $account['account']->id,
                home_url('/stripe-connect-refresh'),
                $atts['redirect_url']
            );
            
            if ($link['success']) {
                return sprintf(
                    '<a href="%s" class="%s">%s</a>',
                    esc_url($link['url']),
                    esc_attr($atts['class']),
                    esc_html($atts['text'])
                );
            }
        }
        
        return '<p>Unable to generate Stripe Connect link.</p>';
    }
    
    /**
     * Render dashboard shortcode
     */
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<p>Please log in to view your dashboard.</p>';
        }
        
        ob_start();
        ?>
        <div class="sci-public-dashboard">
            <h2>Payment Dashboard</h2>
            <div class="dashboard-stats">
                <!-- Dashboard content here -->
                <p>Your payment dashboard will appear here.</p>
            </div>
        </div>
		<?php
		return ob_get_clean();
	}

	public function ajax_calculate_fees() {
		check_ajax_referer('sci_public_nonce', 'nonce');

		$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
		if ($amount <= 0) {
			wp_send_json_error(array('error' => 'Invalid amount.'));
		}

		$context = array(
			'include_tip' => false,
			'tip_amount' => 0,
			'fulfillment_type' => 'delivery',
		);

		if (class_exists('WooCommerce') && function_exists('WC') && WC()->session) {
			$session_data = WC()->session->get('sci_fee_breakdown');
			if ($session_data && isset($session_data['fees'])) {
				$context['include_tip'] = true;
				$context['tip_amount'] = isset($session_data['tip_amount']) ? floatval($session_data['tip_amount']) : 0;
				$context['fulfillment_type'] = isset($session_data['fulfillment_type']) ? $session_data['fulfillment_type'] : 'delivery';
				$amount = isset($session_data['base_amount']) ? floatval($session_data['base_amount']) : $amount;
			}
		}

		$fees = new Stripe_Connect_Fees();
		$breakdown = $fees->calculate_fees($amount, $context);

		wp_send_json_success($breakdown);
	}

	public function ajax_create_payment_intent() {
		check_ajax_referer('sci_public_nonce', 'nonce');

		$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
		if ($amount <= 0) {
			wp_send_json_error(array('error' => 'Invalid amount.'));
		}

		$currency = isset($_POST['currency']) ? sanitize_text_field($_POST['currency']) : get_option('sci_currency', 'USD');

		$context = array(
			'include_tip' => false,
			'tip_amount' => 0,
			'fulfillment_type' => 'delivery',
		);

		if (class_exists('WooCommerce') && function_exists('WC') && WC()->session) {
			$session_data = WC()->session->get('sci_fee_breakdown');
			if ($session_data && isset($session_data['fees'])) {
				$context['include_tip'] = true;
				$context['tip_amount'] = isset($session_data['tip_amount']) ? floatval($session_data['tip_amount']) : 0;
				$context['fulfillment_type'] = isset($session_data['fulfillment_type']) ? $session_data['fulfillment_type'] : 'delivery';
				$amount = isset($session_data['base_amount']) ? floatval($session_data['base_amount']) : $amount;
			}
		}

		$api = new Stripe_Connect_API();
		$result = $api->create_payment_intent($amount, $currency, array(), $context);

		if (!empty($result['success']) && isset($result['payment_intent'])) {
			$payment_intent = $result['payment_intent'];
			wp_send_json_success(array(
				'client_secret' => isset($payment_intent->client_secret) ? $payment_intent->client_secret : '',
				'fees' => $result['fees'],
			));
		}

		wp_send_json_error(array('error' => isset($result['error']) ? $result['error'] : 'Unable to create payment intent.'));
	}

	public function ajax_check_connection_status() {
		check_ajax_referer('sci_public_nonce', 'nonce');

		$api = new Stripe_Connect_API();
		$result = $api->test_connection();

		if (!empty($result['success'])) {
			wp_send_json_success(array(
				'connected' => true,
				'account_id' => isset($result['account_id']) ? $result['account_id'] : '',
			));
		}

		wp_send_json_success(array(
			'connected' => false,
			'error' => isset($result['error']) ? $result['error'] : 'Not connected.',
		));
	}
}