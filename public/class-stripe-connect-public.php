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
        
        $fees = new Stripe_Connect_Fees();
        $amount = $payment_intent->amount / 100;
        $fee_breakdown = $fees->calculate_fees($amount);
        
        $wpdb->insert(
            $table,
            array(
                'transaction_id' => $payment_intent->id,
                'amount' => $amount,
                'currency' => strtoupper($payment_intent->currency),
                'status' => 'succeeded',
                'mode' => get_option('sci_mode', 'test'),
                'commission_fee' => $fee_breakdown['commission_fee'],
                'application_fee' => $fee_breakdown['application_fee'],
                'uber_direct_fee' => $fee_breakdown['uber_direct_fee'],
                'net_amount' => $fee_breakdown['net_amount'],
                'customer_email' => $payment_intent->receipt_email,
                'description' => $payment_intent->description,
                'metadata' => json_encode($payment_intent->metadata),
                'created_at' => current_time('mysql'),
            )
        );
        
        $logger = new Stripe_Connect_Logger();
        $logger->log('info', 'Payment succeeded', array(
            'payment_intent_id' => $payment_intent->id,
            'amount' => $amount,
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
}