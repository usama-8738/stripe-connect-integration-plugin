<?php
class Stripe_Connect_Fees {
    
    private $commission_percentage;
    private $commission_fixed;
    private $application_percentage;
    private $uber_direct_enabled;
    private $uber_direct_percentage;
    
    public function __construct() {
        $this->commission_percentage = floatval(get_option('sci_commission_fee_percentage', 2.9));
        $this->commission_fixed = floatval(get_option('sci_commission_fee_fixed', 0.30));
        $this->application_percentage = floatval(get_option('sci_application_fee_percentage', 5.0));
        $this->uber_direct_enabled = get_option('sci_enable_uber_direct', false);
        $this->uber_direct_percentage = floatval(get_option('sci_uber_direct_fee_percentage', 2.0));
    }
    
    public function calculate_fees($amount, $include_tip = false, $tip_amount = 0) {
        // If including tip, add it to the total amount for percentage-based fee calculations
        $total_amount = $include_tip ? ($amount + $tip_amount) : $amount;
        
        $fees = array(
            'base_amount' => $amount,
            'tip_amount' => $tip_amount,
            'total_amount' => $total_amount,
            'commission_fee' => 0,
            'application_fee' => 0,
            'uber_direct_fee' => 0,
            'total_fees' => 0,
            'net_amount' => $total_amount,
        );
        
        // Calculate commission fee (percentage of total including tip + fixed)
        $fees['commission_fee'] = ($total_amount * $this->commission_percentage / 100) + $this->commission_fixed;
        
        // Calculate application fee (percentage of total including tip)
        $fees['application_fee'] = $total_amount * $this->application_percentage / 100;
        
        // Calculate Uber Direct fee if enabled (percentage of total including tip)
        if ($this->uber_direct_enabled) {
            $fees['uber_direct_fee'] = $total_amount * $this->uber_direct_percentage / 100;
        }
        
        // Calculate total fees
        $fees['total_fees'] = $fees['commission_fee'] + $fees['application_fee'] + $fees['uber_direct_fee'];
        
        // Calculate net amount (total amount minus all fees)
        $fees['net_amount'] = $total_amount - $fees['total_fees'];
        
        // Round to 2 decimal places
        foreach ($fees as $key => $value) {
            $fees[$key] = round($value, 2);
        }
        
        return $fees;
    }
    
    public function get_fee_breakdown_html($amount, $tip_amount = 0) {
        $fees = $this->calculate_fees($amount, true, $tip_amount);
        
        $html = '<div class="fee-breakdown">';
        $html .= '<h4>Fee Breakdown</h4>';
        $html .= '<table class="fee-table">';
        $html .= '<tr><td>Order Amount:</td><td>$' . number_format($amount, 2) . '</td></tr>';
        
        if ($tip_amount > 0) {
            $html .= '<tr><td>Tip Amount:</td><td>$' . number_format($tip_amount, 2) . '</td></tr>';
            $html .= '<tr><td><strong>Total Amount:</strong></td><td><strong>$' . number_format($fees['total_amount'], 2) . '</strong></td></tr>';
        }
        
        $html .= '<tr><td>Commission Fee:</td><td>$' . number_format($fees['commission_fee'], 2) . '</td></tr>';
        $html .= '<tr><td>Application Fee:</td><td>$' . number_format($fees['application_fee'], 2) . '</td></tr>';
        
        if ($this->uber_direct_enabled) {
            $html .= '<tr><td>Uber Direct Fee:</td><td>$' . number_format($fees['uber_direct_fee'], 2) . '</td></tr>';
        }
        
        $html .= '<tr class="total-row"><td>Total Fees:</td><td>$' . number_format($fees['total_fees'], 2) . '</td></tr>';
        $html .= '<tr class="net-row"><td>Net Amount:</td><td>$' . number_format($fees['net_amount'], 2) . '</td></tr>';
        $html .= '</table>';
        $html .= '</div>';
        
        return $html;
    }
}