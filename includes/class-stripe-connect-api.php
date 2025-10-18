<?php
class Stripe_Connect_API {
    
    private $mode;
    private $publishable_key;
    private $secret_key;
    private $logger;
    
    public function __construct() {
        $this->mode = get_option('sci_mode', 'test');
        $this->set_api_keys();
        $this->logger = new Stripe_Connect_Logger();
        
        // Check if Stripe SDK is properly loaded
        if (!$this->is_stripe_sdk_loaded()) {
            $this->logger->log('warning', 'Stripe SDK not properly loaded. Please ensure the Stripe PHP SDK is installed.');
        }
    }
    
    private function set_api_keys() {
        if ($this->mode === 'live') {
            $this->publishable_key = get_option('sci_live_publishable_key');
            $this->secret_key = get_option('sci_live_secret_key');
        } else {
            $this->publishable_key = get_option('sci_test_publishable_key');
            $this->secret_key = get_option('sci_test_secret_key');
        }
        
        if ($this->secret_key) {
            if (class_exists('\Stripe\Stripe')) {
            \Stripe\Stripe::setApiKey($this->secret_key);
            } elseif (class_exists('Stripe_Stripe')) {
                Stripe_Stripe::setApiKey($this->secret_key);
            }
        }
    }
    
    /**
     * Check if Stripe SDK is properly loaded
     */
    private function is_stripe_sdk_loaded() {
        return (class_exists('\Stripe\Stripe') && 
                class_exists('\Stripe\PaymentIntent') && 
                class_exists('\Stripe\Account')) ||
               (class_exists('Stripe_Stripe') && 
                class_exists('Stripe_PaymentIntent') && 
                class_exists('Stripe_Account'));
    }
    
    /**
     * Get the appropriate Stripe class name (namespaced or non-namespaced)
     */
    private function get_stripe_class($class_name) {
        $namespaced = "\\Stripe\\{$class_name}";
        $non_namespaced = "Stripe_{$class_name}";
        
        if (class_exists($namespaced)) {
            return $namespaced;
        } elseif (class_exists($non_namespaced)) {
            return $non_namespaced;
        }
        
        return null;
    }
    
    public function create_payment_intent($amount, $currency = 'USD', $metadata = array(), $context = array()) {
        if (!$this->is_stripe_sdk_loaded()) {
            return array(
                'success' => false,
                'error' => 'Stripe SDK not properly loaded. Please ensure the Stripe PHP SDK is installed.',
            );
        }
        
        try {
            $fees = new Stripe_Connect_Fees();
            $fee_breakdown = $fees->calculate_fees($amount, $context);
            
            $charge_amount = isset($context['charge_amount']) ? floatval($context['charge_amount']) : $amount;
            $amount_in_cents = (int) round($charge_amount * 100);
            $application_fee_in_cents = (int) round($fee_breakdown['platform_fees'] * 100);
            $application_fee_in_cents = max(0, min($amount_in_cents, $application_fee_in_cents));
            
            $payment_intent_data = array(
                'amount' => $amount_in_cents,
                'currency' => $currency,
                'metadata' => array_merge($metadata, array(
                    // New namespaced metadata for clarity
                    'sci_commission_fee' => $fee_breakdown['commission_fee'],
                    'sci_application_fee' => $fee_breakdown['application_fee'],
                    'sci_uber_direct_fee' => $fee_breakdown['uber_direct_fee'],
                    'sci_stripe_fee' => $fee_breakdown['stripe_fee'],
                    'sci_platform_fees' => $fee_breakdown['platform_fees'],
                    'sci_total_fees' => $fee_breakdown['total_fees'],
                    'sci_net_amount' => $fee_breakdown['net_amount'],
                    'sci_fulfillment_type' => $fee_breakdown['fulfillment_type'],
                    'sci_tip_amount' => $fee_breakdown['tip_amount'],
                    'sci_total_amount' => $fee_breakdown['total_amount'],
                    'sci_base_amount' => $fee_breakdown['base_amount'],
                    'sci_charge_amount' => $charge_amount,
                    // Legacy keys for backward compatibility
                    'commission_fee' => $fee_breakdown['commission_fee'],
                    'application_fee' => $fee_breakdown['application_fee'],
                    'uber_direct_fee' => $fee_breakdown['uber_direct_fee'],
                    'net_amount' => $fee_breakdown['net_amount'],
                    'total_amount' => $fee_breakdown['total_amount'],
                )),
            );
            
            // Add application fee if configured
            if ($application_fee_in_cents > 0) {
                $payment_intent_data['application_fee_amount'] = $application_fee_in_cents;
            }
            
            $payment_intent_class = $this->get_stripe_class('PaymentIntent');
            $payment_intent = $payment_intent_class::create($payment_intent_data);
            
            $this->logger->log('info', 'Payment Intent created', array(
                'payment_intent_id' => $payment_intent->id,
                'amount' => $amount,
                'fees' => $fee_breakdown,
            ));
            
            return array(
                'success' => true,
                'payment_intent' => $payment_intent,
                'fees' => $fee_breakdown,
            );
            
        } catch (Exception $e) {
            $this->logger->log('error', 'Payment Intent creation failed', array(
                'error' => $e->getMessage(),
                'amount' => $amount,
            ));
            
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function create_account() {
        if (!$this->is_stripe_sdk_loaded()) {
            return array(
                'success' => false,
                'error' => 'Stripe SDK not properly loaded. Please ensure the Stripe PHP SDK is installed.',
            );
        }
        
        try {
            $account_class = $this->get_stripe_class('Account');
            $account = $account_class::create(array(
                'type' => 'express',
                'capabilities' => array(
                    'card_payments' => array('requested' => true),
                    'transfers' => array('requested' => true),
                ),
            ));
            
            $this->logger->log('info', 'Connect account created', array(
                'account_id' => $account->id,
            ));
            
            return array(
                'success' => true,
                'account' => $account,
            );
            
        } catch (Exception $e) {
            $this->logger->log('error', 'Account creation failed', array(
                'error' => $e->getMessage(),
            ));
            
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function create_account_link($account_id, $refresh_url, $return_url) {
        if (!$this->is_stripe_sdk_loaded()) {
            return array(
                'success' => false,
                'error' => 'Stripe SDK not properly loaded. Please ensure the Stripe PHP SDK is installed.',
            );
        }
        
        try {
            $account_link_class = $this->get_stripe_class('AccountLink');
            $account_link = $account_link_class::create(array(
                'account' => $account_id,
                'refresh_url' => $refresh_url,
                'return_url' => $return_url,
                'type' => 'account_onboarding',
            ));
            
            return array(
                'success' => true,
                'url' => $account_link->url,
            );
            
        } catch (Exception $e) {
            $this->logger->log('error', 'Account link creation failed', array(
                'error' => $e->getMessage(),
                'account_id' => $account_id,
            ));
            
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function create_transfer($amount, $destination_account_id, $metadata = array()) {
        try {
            $transfer_class = $this->get_stripe_class('Transfer');
            $transfer = $transfer_class::create(array(
                'amount' => $amount * 100,
                'currency' => get_option('sci_currency', 'USD'),
                'destination' => $destination_account_id,
                'metadata' => $metadata,
            ));
            
            $this->logger->log('info', 'Transfer created', array(
                'transfer_id' => $transfer->id,
                'amount' => $amount,
                'destination' => $destination_account_id,
            ));
            
            return array(
                'success' => true,
                'transfer' => $transfer,
            );
            
        } catch (Exception $e) {
            $this->logger->log('error', 'Transfer creation failed', array(
                'error' => $e->getMessage(),
                'amount' => $amount,
                'destination' => $destination_account_id,
            ));
            
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function retrieve_account($account_id) {
        try {
            $account_class = $this->get_stripe_class('Account');
            $account = $account_class::retrieve($account_id);
            return array(
                'success' => true,
                'account' => $account,
            );
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function list_transactions($limit = 100) {
        try {
            $charge_class = $this->get_stripe_class('Charge');
            $charges = $charge_class::all(array('limit' => $limit));
            return array(
                'success' => true,
                'charges' => $charges,
            );
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    public function test_connection() {
        if (!$this->is_stripe_sdk_loaded()) {
            return array(
                'success' => false,
                'error' => 'Stripe SDK not properly loaded. Please ensure the Stripe PHP SDK is installed.',
            );
        }
        
        try {
            $account_class = $this->get_stripe_class('Account');
            $account = $account_class::retrieve();
            return array(
                'success' => true,
                'message' => 'Successfully connected to Stripe',
                'account_id' => $account->id,
            );
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage(),
            );
        }
    }
    
    /**
     * Fetch payment history from Stripe
     */
    public function get_payment_history($params = array()) {
        if (!$this->is_stripe_sdk_loaded()) {
            return array(
                'success' => false,
                'error' => 'Stripe SDK not properly loaded',
                'data' => array(),
            );
        }
        
        if (!$this->secret_key) {
            return array(
                'success' => false,
                'error' => 'No API key configured',
                'data' => array(),
            );
        }
        
        try {
            $charge_class = $this->get_stripe_class('Charge');
            
            $query = array(
                'limit' => isset($params['limit']) ? (int) $params['limit'] : 100,
            );
            
            if (isset($params['starting_after'])) {
                $query['starting_after'] = $params['starting_after'];
            }
            
            if (isset($params['created'])) {
                $query['created'] = $params['created'];
            }
            
            $charges = $charge_class::all($query);
            
            $payments = array();
            foreach ($charges->data as $charge) {
                $payments[] = array(
                    'id' => $charge->id,
                    'amount' => $charge->amount / 100,
                    'currency' => strtoupper($charge->currency),
                    'status' => $charge->status,
                    'paid' => $charge->paid,
                    'refunded' => $charge->refunded,
                    'customer' => $charge->customer,
                    'description' => $charge->description,
                    'receipt_email' => $charge->receipt_email,
                    'created' => $charge->created,
                    'payment_method' => isset($charge->payment_method_details->type) ? $charge->payment_method_details->type : 'unknown',
                );
            }
            
            return array(
                'success' => true,
                'data' => $payments,
                'has_more' => $charges->has_more,
            );
        } catch (Exception $e) {
            $this->logger->log('error', 'Failed to fetch payment history', array('error' => $e->getMessage()));
            return array(
                'success' => false,
                'error' => $e->getMessage(),
                'data' => array(),
            );
        }
    }
    
    /**
     * Fetch balance from Stripe
     */
    public function get_balance() {
        if (!$this->is_stripe_sdk_loaded()) {
            return array('success' => false, 'error' => 'Stripe SDK not loaded');
        }
        
        try {
            $balance_class = $this->get_stripe_class('Balance');
            $balance = $balance_class::retrieve();
            
            return array(
                'success' => true,
                'available' => $balance->available,
                'pending' => $balance->pending,
            );
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
}
