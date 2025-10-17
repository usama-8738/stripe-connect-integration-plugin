<?php
/**
 * Tips functionality for WooCommerce orders
 */
class Stripe_Connect_Tips {
    
    private $enabled;
    private $tip_type;
    private $tip_percentages;
    private $custom_tip_enabled;
    private $tip_location;
    private $tip_label;
    
    public function __construct() {
        // Only initialize if WooCommerce is available and active
        if (!$this->is_woocommerce_available()) {
            return;
        }
        
        $this->enabled = get_option('sci_enable_tips', true);
        $this->tip_type = get_option('sci_tip_type', 'both');
        $this->tip_percentages = explode(',', get_option('sci_tip_percentages', '10,15,18,20,25'));
        $this->custom_tip_enabled = get_option('sci_custom_tip_enabled', true);
        $this->tip_location = get_option('sci_tip_location', 'both');
        $this->tip_label = get_option('sci_tip_label', 'Add a tip for excellent service');
        
        if ($this->enabled) {
            $this->init_hooks();
        }
    }
    
    /**
     * Check if WooCommerce is available and loaded
     */
    private function is_woocommerce_available() {
        return class_exists('WooCommerce') && 
               function_exists('WC') && 
               function_exists('wc_price') && 
               function_exists('is_cart') && 
               function_exists('is_checkout');
    }
    
    /**
     * Initialize WooCommerce hooks
     */
    private function init_hooks() {
        // Add tip form to cart
        if ($this->tip_location === 'cart' || $this->tip_location === 'both') {
            add_action('woocommerce_cart_totals_before_order_total', array($this, 'display_tip_form_cart'));
            add_action('woocommerce_before_cart_totals', array($this, 'display_tip_notice'));
        }
        
        // Add tip form to checkout
        if ($this->tip_location === 'checkout' || $this->tip_location === 'both') {
            add_action('woocommerce_review_order_before_order_total', array($this, 'display_tip_form_checkout'));
            add_action('woocommerce_checkout_before_order_review', array($this, 'display_tip_notice'));
        }
        
        // AJAX handlers
        add_action('wp_ajax_sci_add_tip', array($this, 'ajax_add_tip'));
        add_action('wp_ajax_nopriv_sci_add_tip', array($this, 'ajax_add_tip'));
        add_action('wp_ajax_sci_remove_tip', array($this, 'ajax_remove_tip'));
        add_action('wp_ajax_nopriv_sci_remove_tip', array($this, 'ajax_remove_tip'));
        
        // Add tip to order
        add_action('woocommerce_checkout_create_order', array($this, 'add_tip_to_order'), 10, 2);
        add_action('woocommerce_cart_calculate_fees', array($this, 'add_tip_fee'));
        
        // Display tip in order details
        add_action('woocommerce_admin_order_totals_after_tax', array($this, 'display_tip_in_admin_order'));
        add_action('woocommerce_order_details_after_order_table', array($this, 'display_tip_in_order_details'));
        
        // Save tip data on order completion
        add_action('woocommerce_payment_complete', array($this, 'save_tip_data'));
        add_action('woocommerce_order_status_completed', array($this, 'save_tip_data'));
        
        // Enqueue scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * Enqueue tip scripts and styles
     */
    public function enqueue_scripts() {
        if (!$this->is_woocommerce_available()) {
            return;
        }
        
        if (is_cart() || is_checkout()) {
            wp_enqueue_script(
                'sci-tips',
                SCI_PLUGIN_URL . 'assets/js/tips.js',
                array('jquery'),
                SCI_VERSION,
                true
            );
            
            wp_localize_script('sci-tips', 'sci_tips', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('sci_tips_nonce'),
                'currency' => get_woocommerce_currency_symbol(),
            ));
            
            wp_enqueue_style(
                'sci-tips',
                SCI_PLUGIN_URL . 'assets/css/tips.css',
                array(),
                SCI_VERSION
            );
        }
    }
    
    /**
     * Display tip notice
     */
    public function display_tip_notice() {
        if (!$this->is_woocommerce_available() || !WC()) {
            return;
        }
        
        if (WC()->session->get('tip_amount')) {
            echo '<div class="sci-tip-notice woocommerce-info">' . 
                 esc_html(get_option('sci_tip_thank_you', 'Thank you for your generous tip!')) . 
                 '</div>';
        }
    }
    
    /**
     * Display tip form in cart
     */
    public function display_tip_form_cart() {
        if (!$this->is_woocommerce_available() || !WC()) {
            return;
        }
        
        $this->render_tip_form('cart');
    }
    
    /**
     * Display tip form in checkout
     */
    public function display_tip_form_checkout() {
        if (!$this->is_woocommerce_available() || !WC()) {
            return;
        }
        
        $this->render_tip_form('checkout');
    }
    
    /**
     * Render tip form
     */
    private function render_tip_form($location) {
        if (!$this->is_woocommerce_available() || !WC() || !WC()->cart) {
            return;
        }
        
        $cart_total = WC()->cart->get_subtotal();
        $current_tip = WC()->session->get('tip_amount', 0);
        $tip_type = WC()->session->get('tip_type', 'percentage');
        ?>
        <tr class="sci-tip-row">
            <th><?php echo esc_html($this->tip_label); ?></th>
            <td>
                <div class="sci-tip-form" data-location="<?php echo esc_attr($location); ?>">
                    <?php if ($this->tip_type === 'percentage' || $this->tip_type === 'both'): ?>
                        <div class="tip-percentage-options">
                            <?php foreach ($this->tip_percentages as $percentage): 
                                $percentage = trim($percentage);
                                $tip_amount = $cart_total * ($percentage / 100);
                            ?>
                                <button type="button" class="tip-percentage-btn" data-percentage="<?php echo esc_attr($percentage); ?>" data-amount="<?php echo esc_attr($tip_amount); ?>">
                                    <?php echo esc_html($percentage); ?>%
                                    <span class="tip-amount"><?php echo wc_price($tip_amount); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($this->tip_type === 'fixed' || $this->tip_type === 'both'): ?>
                        <div class="tip-fixed-options">
                            <?php if ($this->custom_tip_enabled): ?>
                                <div class="custom-tip-input">
                                    <label><?php esc_html_e('Custom tip amount:', 'stripe-connect-integration'); ?></label>
                                    <input type="number" 
                                           id="custom-tip-amount" 
                                           min="0" 
                                           step="0.01" 
                                           placeholder="0.00"
                                           value="<?php echo $tip_type === 'fixed' ? esc_attr($current_tip) : ''; ?>">
                                    <button type="button" class="button add-custom-tip">
                                        <?php esc_html_e('Add Tip', 'stripe-connect-integration'); ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($current_tip > 0): ?>
                        <div class="current-tip">
                            <p>
                                <?php echo sprintf(__('Current tip: %s', 'stripe-connect-integration'), wc_price($current_tip)); ?>
                                <a href="#" class="remove-tip"><?php esc_html_e('Remove', 'stripe-connect-integration'); ?></a>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="tip-message"></div>
                </div>
            </td>
        </tr>
        <?php
    }
    
    /**
     * AJAX handler to add tip
     */
    public function ajax_add_tip() {
        check_ajax_referer('sci_tips_nonce', 'nonce');
        
        if (!$this->is_woocommerce_available() || !WC() || !WC()->cart) {
            wp_send_json_error(array('message' => 'WooCommerce is not available.'));
            return;
        }
        
        $tip_amount = isset($_POST['tip_amount']) ? floatval($_POST['tip_amount']) : 0;
        $tip_type = isset($_POST['tip_type']) ? sanitize_text_field($_POST['tip_type']) : 'fixed';
        $tip_percentage = isset($_POST['tip_percentage']) ? floatval($_POST['tip_percentage']) : 0;
        
        if ($tip_amount > 0) {
            WC()->session->set('tip_amount', $tip_amount);
            WC()->session->set('tip_type', $tip_type);
            WC()->session->set('tip_percentage', $tip_percentage);
            
            // Recalculate cart
            WC()->cart->calculate_totals();
            
            wp_send_json_success(array(
                'message' => __('Tip added successfully!', 'stripe-connect-integration'),
                'tip_amount' => $tip_amount,
                'formatted_tip' => wc_price($tip_amount),
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Please enter a valid tip amount.', 'stripe-connect-integration'),
            ));
        }
    }
    
    /**
     * AJAX handler to remove tip
     */
    public function ajax_remove_tip() {
        check_ajax_referer('sci_tips_nonce', 'nonce');
        
        if (!$this->is_woocommerce_available() || !WC() || !WC()->cart) {
            wp_send_json_error(array('message' => 'WooCommerce is not available.'));
            return;
        }
        
        WC()->session->set('tip_amount', 0);
        WC()->session->set('tip_type', null);
        WC()->session->set('tip_percentage', null);
        
        // Recalculate cart
        WC()->cart->calculate_totals();
        
        wp_send_json_success(array(
            'message' => __('Tip removed.', 'stripe-connect-integration'),
        ));
    }
    
    /**
     * Add tip as fee to cart
     */
    public function add_tip_fee() {
        if (!$this->is_woocommerce_available() || !WC() || !WC()->cart) {
            return;
        }
        
        $tip_amount = WC()->session->get('tip_amount', 0);
        
        if ($tip_amount > 0) {
            WC()->cart->add_fee(__('Tip', 'stripe-connect-integration'), $tip_amount, true);
        }
    }
    
    /**
     * Add tip to order
     */
    public function add_tip_to_order($order, $data) {
        if (!$this->is_woocommerce_available() || !WC()) {
            return;
        }
        
        $tip_amount = WC()->session->get('tip_amount', 0);
        
        if ($tip_amount > 0) {
            $order->add_meta_data('_tip_amount', $tip_amount);
            $order->add_meta_data('_tip_type', WC()->session->get('tip_type'));
            $order->add_meta_data('_tip_percentage', WC()->session->get('tip_percentage'));
            
            // Clear session
            WC()->session->set('tip_amount', 0);
            WC()->session->set('tip_type', null);
            WC()->session->set('tip_percentage', null);
        }
    }
    
    /**
     * Save tip data to database
     */
    public function save_tip_data($order_id) {
        $order = wc_get_order($order_id);
        $tip_amount = $order->get_meta('_tip_amount');
        
        if ($tip_amount > 0) {
            global $wpdb;
            $table = $wpdb->prefix . 'sci_tips';
            
            $wpdb->insert(
                $table,
                array(
                    'order_id' => $order_id,
                    'tip_amount' => $tip_amount,
                    'tip_percentage' => $order->get_meta('_tip_percentage'),
                    'tip_type' => $order->get_meta('_tip_type'),
                    'customer_name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                    'customer_email' => $order->get_billing_email(),
                    'payment_method' => $order->get_payment_method(),
                    'status' => 'completed',
                    'created_at' => current_time('mysql'),
                )
            );
        }
    }
    
    /**
     * Display tip in admin order
     */
    public function display_tip_in_admin_order($order_id) {
        $order = wc_get_order($order_id);
        $tip_amount = $order->get_meta('_tip_amount');
        
        if ($tip_amount > 0) {
            ?>
            <tr>
                <td class="label"><?php esc_html_e('Tip:', 'stripe-connect-integration'); ?></td>
                <td width="1%"></td>
                <td class="total">
                    <?php echo wc_price($tip_amount, array('currency' => $order->get_currency())); ?>
                </td>
            </tr>
            <?php
        }
    }
    
    /**
     * Display tip in order details
     */
    public function display_tip_in_order_details($order) {
        $tip_amount = $order->get_meta('_tip_amount');
        
        if ($tip_amount > 0) {
            ?>
            <div class="sci-order-tip">
                <h2><?php esc_html_e('Tip Information', 'stripe-connect-integration'); ?></h2>
                <table class="woocommerce-table">
                    <tr>
                        <th><?php esc_html_e('Tip Amount:', 'stripe-connect-integration'); ?></th>
                        <td><?php echo wc_price($tip_amount, array('currency' => $order->get_currency())); ?></td>
                    </tr>
                    <?php if ($order->get_meta('_tip_percentage')): ?>
                        <tr>
                            <th><?php esc_html_e('Tip Percentage:', 'stripe-connect-integration'); ?></th>
                            <td><?php echo esc_html($order->get_meta('_tip_percentage')); ?>%</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
            <?php
        }
    }
    
    /**
     * Get tip statistics
     */
    public static function get_tip_stats($date_from = null, $date_to = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'sci_tips';
        
        $where = "WHERE status = 'completed'";
        $params = array();
        
        if ($date_from) {
            $where .= " AND created_at >= %s";
            $params[] = $date_from;
        }
        
        if ($date_to) {
            $where .= " AND created_at <= %s";
            $params[] = $date_to;
        }
        
        $query = "SELECT 
                    COUNT(*) as total_tips,
                    SUM(tip_amount) as total_amount,
                    AVG(tip_amount) as average_tip,
                    MAX(tip_amount) as highest_tip,
                    MIN(tip_amount) as lowest_tip
                  FROM {$table} {$where}";
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        return $wpdb->get_row($query);
    }
    
    /**
     * Get recent tips
     */
    public static function get_recent_tips($limit = 10) {
        global $wpdb;
        $table = $wpdb->prefix . 'sci_tips';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} 
             WHERE status = 'completed' 
             ORDER BY created_at DESC 
             LIMIT %d",
            $limit
        ));
    }
}
