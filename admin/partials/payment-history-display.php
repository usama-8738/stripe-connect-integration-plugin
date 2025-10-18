<?php
$mode = get_option('sci_mode', 'test');
$api = new Stripe_Connect_API();

// Fetch payments from Stripe
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
$result = $api->get_payment_history(array('limit' => $limit));

$payments = $result['success'] ? $result['data'] : array();
$has_error = !$result['success'];
$error_message = $has_error ? $result['error'] : '';
?>

<div class="wrap stripe-connect-wrap sci-payment-history">
    <h1 class="wp-heading-inline">
        <?php _e('Payment History', 'stripe-connect-integration'); ?>
    </h1>
    
    <!-- Mode Indicator -->
    <div class="sci-mode-indicator <?php echo $mode === 'live' ? 'live' : 'test'; ?>">
        <?php echo esc_html(ucfirst($mode)); ?>
    </div>
    
    <hr class="wp-header-end">
    
    <?php if ($has_error): ?>
        <div class="notice notice-error">
            <p><?php echo esc_html($error_message); ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Filters -->
    <div class="sci-section tablenav top">
        <form method="get" action="">
            <input type="hidden" name="page" value="stripe-connect-payment-history">
            
            <div class="alignleft actions">
                <select name="limit" id="limit">
                    <option value="25" <?php selected($limit, 25); ?>>25 payments</option>
                    <option value="50" <?php selected($limit, 50); ?>>50 payments</option>
                    <option value="100" <?php selected($limit, 100); ?>>100 payments</option>
                </select>
                
                <input type="submit" class="button" value="Apply">
            </div>
            
            <div class="alignright">
                <button type="button" class="button" id="refresh-payments">
                    <span class="dashicons dashicons-update"></span> Refresh
                </button>
            </div>
        </form>
    </div>
    
    <!-- Payments Table -->
    <div class="sci-section">
    <table class="wp-list-table widefat fixed striped sci-payments-table">
        <thead>
            <tr>
                <th style="width: 180px;">Payment ID</th>
                <th>Amount</th>
                <th>Customer</th>
                <th>Description</th>
                <th>Payment Method</th>
                <th style="width: 100px;">Status</th>
                <th style="width: 150px;">Date</th>
                <th style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($payments)): ?>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td>
                            <code><?php echo esc_html($payment['id']); ?></code>
                        </td>
                        <td>
                            <strong><?php echo esc_html($payment['currency']); ?> <?php echo number_format($payment['amount'], 2); ?></strong>
                            <?php if ($payment['refunded']): ?>
                                <br><span class="sci-badge refunded">Refunded</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($payment['receipt_email']): ?>
                                <a href="mailto:<?php echo esc_attr($payment['receipt_email']); ?>">
                                    <?php echo esc_html($payment['receipt_email']); ?>
                                </a>
                            <?php elseif ($payment['customer']): ?>
                                <code><?php echo esc_html($payment['customer']); ?></code>
                            <?php else: ?>
                                <em>n/a</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $payment['description'] ? esc_html($payment['description']) : '<em>No description</em>'; ?>
                        </td>
                        <td>
                            <span class="sci-payment-method">
                                <?php echo esc_html(ucfirst(str_replace('_', ' ', $payment['payment_method']))); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $status_class = $payment['paid'] ? 'succeeded' : 'pending';
                            if ($payment['refunded']) $status_class = 'refunded';
                            ?>
                            <span class="status-badge status-<?php echo esc_attr($status_class); ?>">
                                <?php echo esc_html(ucfirst($status_class)); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('Y-m-d H:i', $payment['created']); ?><br>
                            <small><?php echo Stripe_Connect_Helper::time_ago(date('Y-m-d H:i:s', $payment['created'])); ?></small>
                        </td>
                        <td>
                            <button class="button button-small view-stripe-payment" 
                                    data-payment-id="<?php echo esc_attr($payment['id']); ?>">
                                View in Stripe
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="no-data">
                        <?php if ($has_error): ?>
                            Unable to fetch payments from Stripe
                        <?php else: ?>
                            No payments found
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
    
    <div class="sci-section tablenav bottom">
        <p class="description">
            Payments are fetched directly from Stripe. This shows the latest <?php echo count($payments); ?> payments.
        </p>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Refresh payments
    $('#refresh-payments').on('click', function() {
        location.reload();
    });
    
    // View in Stripe
    $('.view-stripe-payment').on('click', function() {
        var paymentId = $(this).data('payment-id');
        var mode = '<?php echo $mode; ?>';
        var url = 'https://dashboard.stripe.com/' + (mode === 'test' ? 'test/' : '') + 'payments/' + paymentId;
        window.open(url, '_blank');
    });
});
</script>

<style>
.stripe-connect-wrap .sci-badge.refunded {
    display: inline-block;
    padding: 2px 6px;
    background: #fee2e2;
    color: #991b1b;
    border-radius: 3px;
    font-size: 11px;
    font-weight: 600;
}

.stripe-connect-wrap .sci-payment-method {
    display: inline-block;
    padding: 3px 8px;
    background: #f3f4f6;
    color: #374151;
    border-radius: 4px;
    font-size: 12px;
}
</style>

