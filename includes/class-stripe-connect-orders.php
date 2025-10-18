<?php
class Stripe_Connect_Orders {

    /**
     * @var Stripe_Connect_Fees
     */
    private $fees;

    public function __construct() {
        if (!class_exists('WooCommerce') || !function_exists('WC')) {
            return;
        }

        $this->fees = new Stripe_Connect_Fees();

        add_action('woocommerce_cart_calculate_fees', array($this, 'apply_platform_fees'), 30);
        add_action('woocommerce_checkout_create_order', array($this, 'store_fee_breakdown'), 20, 2);
        add_action('woocommerce_checkout_order_processed', array($this, 'clear_fee_breakdown'));
        add_action('woocommerce_cart_emptied', array($this, 'clear_fee_breakdown'));
    }

    /**
     * Apply application and delivery fees to the cart totals and persist breakdown for checkout.
     *
     * @param WC_Cart $cart
     */
    public function apply_platform_fees($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        if (!$cart || 0 === $cart->get_cart_contents_count()) {
            $this->clear_fee_breakdown();
            return;
        }

        $base_amount = max(0, $cart->get_subtotal() - $cart->get_discount_total());
        $tip_amount = WC()->session ? floatval(WC()->session->get('tip_amount', 0)) : 0;
        $fulfillment_type = $this->determine_fulfillment_type();

        $context = array(
            'include_tip' => true,
            'tip_amount' => $tip_amount,
            'fulfillment_type' => $fulfillment_type,
        );

        $fee_breakdown = $this->fees->calculate_fees($base_amount, $context);

        if ($fee_breakdown['application_fee'] > 0) {
            $cart->add_fee(
                __('Application Fee', 'stripe-connect-integration'),
                $fee_breakdown['application_fee'],
                false
            );
        }

        if ($fulfillment_type === 'delivery' && $fee_breakdown['uber_direct_fee'] > 0) {
            $cart->add_fee(
                __('Delivery Fee', 'stripe-connect-integration'),
                $fee_breakdown['uber_direct_fee'],
                false
            );
        }

        if (WC()->session) {
            WC()->session->set('sci_fee_breakdown', array(
                'base_amount' => $base_amount,
                'tip_amount' => $tip_amount,
                'fulfillment_type' => $fulfillment_type,
                'fees' => $fee_breakdown,
            ));
        }
    }

    /**
     * Persist the fee breakdown to the order meta for downstream processing and reporting.
     *
     * @param WC_Order $order
     * @param array    $data
     */
    public function store_fee_breakdown($order, $data) {
        $session_data = WC()->session ? WC()->session->get('sci_fee_breakdown') : null;

        if (!$session_data) {
            $base_amount = max(0, $order->get_subtotal() - $order->get_discount_total());
            $tip_amount = floatval($order->get_meta('_tip_amount', true));
            $fulfillment_type = $this->determine_fulfillment_type($order);
            $context = array(
                'include_tip' => true,
                'tip_amount' => $tip_amount,
                'fulfillment_type' => $fulfillment_type,
            );
            $fee_breakdown = $this->fees->calculate_fees($base_amount, $context);
        } else {
            $base_amount = $session_data['base_amount'];
            $tip_amount = $session_data['tip_amount'];
            $fulfillment_type = $session_data['fulfillment_type'];
            $fee_breakdown = $session_data['fees'];
        }

        $order->update_meta_data('_sci_base_amount', $base_amount);
        $order->update_meta_data('_sci_tip_amount', $tip_amount);
        $order->update_meta_data('_sci_fee_breakdown', $fee_breakdown);
        $order->update_meta_data('_sci_fulfillment_type', $fulfillment_type);
        $order->update_meta_data('_sci_platform_fee', $fee_breakdown['platform_fees']);
        $order->update_meta_data('_sci_stripe_fee', $fee_breakdown['stripe_fee']);
        $order->update_meta_data('_sci_total_fees', $fee_breakdown['total_fees']);
        $order->update_meta_data('_sci_net_amount', $fee_breakdown['net_amount']);
    }

    /**
     * Clear cached fee breakdown data from the session.
     */
    public function clear_fee_breakdown($order_id = null) {
        if (WC()->session) {
            WC()->session->set('sci_fee_breakdown', null);
        }
    }

    /**
     * Determine whether the current checkout is pickup or delivery.
     *
     * @param WC_Order|null $order
     * @return string pickup|delivery
     */
    private function determine_fulfillment_type($order = null) {
        $type = 'delivery';
        $methods = array();

        if ($order instanceof WC_Order) {
            $shipping_methods = $order->get_shipping_methods();
            foreach ($shipping_methods as $method) {
                $methods[] = $method->get_method_id();
            }
        } elseif (WC()->session) {
            $methods = (array) WC()->session->get('chosen_shipping_methods', array());
        }

        foreach ($methods as $method) {
            if (stripos($method, 'pickup') !== false) {
                $type = 'pickup';
                break;
            }
        }

        /**
         * Filter the detected fulfillment type.
         *
         * @param string $type
         * @param array  $methods
         */
        return apply_filters('sci_fulfillment_type', $type, $methods);
    }
}
