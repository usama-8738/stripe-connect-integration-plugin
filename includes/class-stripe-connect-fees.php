<?php
class Stripe_Connect_Fees {
    
    private $commission_percentage;
    private $commission_fixed;
    private $application_percentage;
    private $stripe_percentage;
    private $stripe_fixed;
    private $uber_direct_enabled;
    private $uber_direct_percentage;
    
    public function __construct() {
        $this->commission_percentage = floatval(get_option('sci_commission_fee_percentage', 2.9));
        $this->commission_fixed = floatval(get_option('sci_commission_fee_fixed', 0.30));
        $this->application_percentage = floatval(get_option('sci_application_fee_percentage', 5.0));
        $this->stripe_percentage = floatval(get_option('sci_stripe_fee_percentage', 2.9));
        $this->stripe_fixed = floatval(get_option('sci_stripe_fee_fixed', 0.30));
        $this->uber_direct_enabled = (bool) get_option('sci_enable_uber_direct', false);
        $this->uber_direct_percentage = floatval(get_option('sci_uber_direct_fee_percentage', 2.0));
    }
    
    /**
     * Calculate the fee breakdown for a given amount.
     *
     * @param float $amount Order subtotal (excluding tip unless $include_tip is true)
     * @param bool|array $include_tip Include tip in percentage calculations or pass an options array
     * @param float $tip_amount Explicit tip amount to include
     * @param array $context Additional context (fulfillment_type, include_tip, tip_amount)
     * @return array
     */
    public function calculate_fees($amount, $include_tip = false, $tip_amount = 0, $context = array()) {
        // Allow passing context as the second argument for backward compatibility
        if (is_array($include_tip) && empty($context)) {
            $context = $include_tip;
            $include_tip = isset($context['include_tip']) ? (bool) $context['include_tip'] : false;
            $tip_amount = isset($context['tip_amount']) ? floatval($context['tip_amount']) : 0;
        }

        if (is_array($context)) {
            $include_tip = isset($context['include_tip']) ? (bool) $context['include_tip'] : $include_tip;
            $tip_amount = isset($context['tip_amount']) ? floatval($context['tip_amount']) : $tip_amount;
            $fulfillment = isset($context['fulfillment_type']) ? strtolower($context['fulfillment_type']) : 'delivery';
        } else {
            $fulfillment = 'delivery';
            $context = array();
        }

        $fulfillment = in_array($fulfillment, array('pickup', 'delivery'), true) ? $fulfillment : 'delivery';

        $amount = max(0, floatval($amount));
        $tip_amount = max(0, floatval($tip_amount));
        $total_amount = $include_tip ? ($amount + $tip_amount) : $amount;
        
        $fees = array(
            'base_amount' => round($amount, 2),
            'tip_amount' => round($tip_amount, 2),
            'total_amount' => round($total_amount, 2),
            'commission_fee' => 0,
            'application_fee' => 0,
            'uber_direct_fee' => 0,
            'stripe_fee' => 0,
            'platform_fees' => 0,
            'customer_fees' => 0,
            'charge_amount' => round($total_amount, 2),
            'total_fees' => 0,
            'net_amount' => round($total_amount, 2),
            'fulfillment_type' => $fulfillment,
        );
        
        // Commission fee retained by the platform (percentage + fixed)
        $fees['commission_fee'] = ($total_amount * $this->commission_percentage / 100) + $this->commission_fixed;
        
        // Application fee shown to customers (percentage only)
        $fees['application_fee'] = $total_amount * $this->application_percentage / 100;
        
        // Uber Direct fee only when delivery is selected and feature enabled
        if ($this->uber_direct_enabled && $fulfillment === 'delivery') {
            $fees['uber_direct_fee'] = $total_amount * $this->uber_direct_percentage / 100;
        }
        
        // Stripe processing fee for reporting (percentage + fixed)
        $fees['stripe_fee'] = ($total_amount * $this->stripe_percentage / 100) + $this->stripe_fixed;
        
        // Platform fees exclude Stripe processing (commission + application + uber direct)
        $fees['platform_fees'] = $fees['commission_fee'] + $fees['application_fee'] + $fees['uber_direct_fee'];
        $fees['customer_fees'] = $fees['application_fee'] + $fees['uber_direct_fee'];
        $fees['charge_amount'] = $fees['total_amount'] + $fees['customer_fees'];
        
        // Total deductions include platform fees and Stripe processing fee
        $fees['total_fees'] = $fees['platform_fees'] + $fees['stripe_fee'];
        
        // Net amount paid to vendor after all deductions
        $fees['net_amount'] = max(0, $total_amount - $fees['total_fees']);
        
        foreach ($fees as $key => $value) {
            if (is_numeric($value)) {
                $fees[$key] = round($value, 2);
            }
        }
        
        return $fees;
    }
    
    public function get_fee_breakdown_html($amount, $tip_amount = 0) {
        $fees = $this->calculate_fees($amount, array(
            'include_tip' => true,
            'tip_amount' => $tip_amount,
        ));
        
        $html = '<div class="fee-breakdown">';
        $html .= '<h4>Fee Breakdown</h4>';
        $html .= '<table class="fee-table">';
        $html .= '<tr><td>Order Amount:</td><td>$' . number_format($fees['base_amount'], 2) . '</td></tr>';
        
        if ($fees['tip_amount'] > 0) {
            $html .= '<tr><td>Tip Amount:</td><td>$' . number_format($fees['tip_amount'], 2) . '</td></tr>';
            $html .= '<tr><td><strong>Total Amount:</strong></td><td><strong>$' . number_format($fees['total_amount'], 2) . '</strong></td></tr>';
        }
        
        $html .= '<tr><td>Commission Fee:</td><td>$' . number_format($fees['commission_fee'], 2) . '</td></tr>';
        $html .= '<tr><td>Application Fee:</td><td>$' . number_format($fees['application_fee'], 2) . '</td></tr>';
        
        if ($fees['uber_direct_fee'] > 0) {
            $html .= '<tr><td>Delivery Fee:</td><td>$' . number_format($fees['uber_direct_fee'], 2) . '</td></tr>';
        }
        
        $html .= '<tr><td>Stripe Processing Fee:</td><td>$' . number_format($fees['stripe_fee'], 2) . '</td></tr>';
        $html .= '<tr class="total-row"><td>Platform Fees (Commission + Application + Delivery):</td><td>$' . number_format($fees['platform_fees'], 2) . '</td></tr>';
        $html .= '<tr><td>Total Fees Including Stripe:</td><td>$' . number_format($fees['total_fees'], 2) . '</td></tr>';
        $html .= '<tr><td><strong>Customer Pays:</strong></td><td><strong>$' . number_format($fees['charge_amount'], 2) . '</strong></td></tr>';
        $html .= '<tr class="net-row"><td>Net Amount to Vendor:</td><td>$' . number_format($fees['net_amount'], 2) . '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';
        
        return $html;
    }
}
