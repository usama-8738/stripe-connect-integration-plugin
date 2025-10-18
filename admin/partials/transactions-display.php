<?php
global $wpdb;
$mode = get_option('sci_mode', 'test');
$table = $wpdb->prefix . 'sci_transactions';

// Get filter parameters
$filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$filter_date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
$filter_date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

// Build query
$where_clauses = array("mode = %s");
$where_values = array($mode);

if ($filter_status) {
    $where_clauses[] = "status = %s";
    $where_values[] = $filter_status;
}

if ($filter_date_from) {
    $where_clauses[] = "created_at >= %s";
    $where_values[] = $filter_date_from . ' 00:00:00';
}

if ($filter_date_to) {
    $where_clauses[] = "created_at <= %s";
    $where_values[] = $filter_date_to . ' 23:59:59';
}

if ($search) {
    $where_clauses[] = "(transaction_id LIKE %s OR customer_email LIKE %s OR description LIKE %s)";
    $search_term = '%' . $wpdb->esc_like($search) . '%';
    $where_values[] = $search_term;
    $where_values[] = $search_term;
    $where_values[] = $search_term;
}

$where = implode(' AND ', $where_clauses);
$query = $wpdb->prepare(
    "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC LIMIT 500",
    $where_values
);

$transactions = $wpdb->get_results($query);

// Get statistics
$total_revenue = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(amount) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
    $mode
));

$total_fees = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(commission_fee + application_fee + uber_direct_fee + stripe_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
    $mode
));

$total_platform_fees = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(platform_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
    $mode
));

$total_stripe_fees = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(stripe_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
    $mode
));

$total_net = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(net_amount) FROM {$table} WHERE mode = %s AND status = 'succeeded'",
    $mode
));

$transaction_count = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$table} WHERE mode = %s",
    $mode
));

$average_transaction = $total_revenue && $transaction_count > 0 ? $total_revenue / $transaction_count : 0;
?>

<div class="wrap stripe-connect-wrap sci-transactions">
    <h1 class="wp-heading-inline">
        <?php _e('Stripe Transactions', 'stripe-connect-integration'); ?>
    </h1>
    
    <!-- Mode Indicator -->
    <div class="sci-mode-indicator <?php echo $mode === 'live' ? 'live-mode' : 'test-mode'; ?>">
        <span class="mode-badge"><?php echo strtoupper($mode); ?> MODE</span>
    </div>
    
    <hr class="wp-header-end">
    
    <!-- Statistics -->
    <div class="sci-stats-grid" style="margin-bottom: 20px;">
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-chart-line"></span>
            </div>
            <div class="stat-content">
                <h3>Total Revenue</h3>
                <p class="stat-value">$<?php echo number_format($total_revenue ?: 0, 2); ?></p>
                <span class="stat-label"><?php echo number_format($transaction_count); ?> transactions</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-awards"></span>
            </div>
            <div class="stat-content">
                <h3>Platform Fees</h3>
                <p class="stat-value">$<?php echo number_format($total_platform_fees ?: 0, 2); ?></p>
                <span class="stat-label">Commission + application</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-money-alt"></span>
            </div>
            <div class="stat-content">
                <h3>Stripe Fees</h3>
                <p class="stat-value">$<?php echo number_format($total_stripe_fees ?: 0, 2); ?></p>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-bank"></span>
            </div>
            <div class="stat-content">
                <h3>Net Paid to Vendors</h3>
                <p class="stat-value">$<?php echo number_format($total_net ?: 0, 2); ?></p>
                <span class="stat-label">Average $<?php echo number_format($average_transaction, 2); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Filters and Search -->
    <div class="sci-section tablenav top">
        <form method="get" action="">
            <input type="hidden" name="page" value="stripe-connect-transactions">
            
            <div class="alignleft actions">
                <select name="status" id="filter-status">
                    <option value="">All Statuses</option>
                    <?php foreach (Stripe_Connect_Helper::get_transaction_statuses() as $key => $label): ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($filter_status, $key); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <input type="date" name="date_from" value="<?php echo esc_attr($filter_date_from); ?>" placeholder="From date">
                <input type="date" name="date_to" value="<?php echo esc_attr($filter_date_to); ?>" placeholder="To date">
                
                <input type="submit" class="button" value="Filter">
                
                <?php if ($filter_status || $filter_date_from || $filter_date_to || $search): ?>
                    <a href="<?php echo admin_url('admin.php?page=stripe-connect-transactions'); ?>" class="button">Clear Filters</a>
                <?php endif; ?>
            </div>
            
            <div class="alignright">
                <p class="search-box">
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search transactions...">
                    <input type="submit" class="button" value="Search">
                </p>
                
                <button type="button" class="button button-primary" id="export-transactions">
                    <span class="dashicons dashicons-download" style="margin-top: 3px;"></span> Export CSV
                </button>
            </div>
        </form>
    </div>
    
    <!-- Transactions Table -->
    <div class="sci-section">
    <table class="wp-list-table widefat fixed striped transactions-table">
        <thead>
            <tr>
                <th style="width: 200px;">Transaction ID</th>
                <th>Amount</th>
                <th>Fees</th>
                <th>Net Amount</th>
                <th>Customer</th>
                <th>Description</th>
                <th style="width: 100px;">Status</th>
                <th style="width: 150px;">Date</th>
                <th style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($transactions): ?>
                <?php foreach ($transactions as $transaction): ?>
                    <?php 
                    $platform_fees_amount = (isset($transaction->platform_fee) && $transaction->platform_fee > 0)
                        ? $transaction->platform_fee
                        : ($transaction->commission_fee + $transaction->application_fee + $transaction->uber_direct_fee);
                    $stripe_fee_amount = isset($transaction->stripe_fee) ? $transaction->stripe_fee : 0;
                    $total_fees_amount = $platform_fees_amount + $stripe_fee_amount;
                    $fulfillment_label = !empty($transaction->fulfillment_type) ? ucfirst($transaction->fulfillment_type) : 'Delivery';
                    ?>
                    <tr>
                        <td>
                            <code><?php echo esc_html($transaction->transaction_id); ?></code>
                            <div class="row-actions">
                                <span class="view">
                                    <a href="#" class="view-details" data-transaction-id="<?php echo $transaction->id; ?>">View Details</a>
                                </span>
                            </div>
                        </td>
                        <td><?php echo Stripe_Connect_Helper::format_amount($transaction->amount, $transaction->currency); ?></td>
                        <td>
                            <?php echo Stripe_Connect_Helper::format_amount($total_fees_amount, $transaction->currency); ?>
                            <div class="fee-breakdown" style="font-size: 11px; color: #666; margin-top: 3px;">
                                <div>Platform: <?php echo Stripe_Connect_Helper::format_amount($platform_fees_amount, $transaction->currency); ?></div>
                                <div class="indent">Commission: <?php echo Stripe_Connect_Helper::format_amount($transaction->commission_fee, $transaction->currency); ?></div>
                                <div class="indent">Application: <?php echo Stripe_Connect_Helper::format_amount($transaction->application_fee, $transaction->currency); ?></div>
                                <?php if ($transaction->uber_direct_fee > 0): ?>
                                    <div class="indent">Delivery: <?php echo Stripe_Connect_Helper::format_amount($transaction->uber_direct_fee, $transaction->currency); ?></div>
                                <?php endif; ?>
                                <div>Stripe: <?php echo Stripe_Connect_Helper::format_amount($stripe_fee_amount, $transaction->currency); ?></div>
                                <div>Fulfillment: <?php echo esc_html($fulfillment_label); ?></div>
                            </div>
                        </td>
                        <td><?php echo Stripe_Connect_Helper::format_amount($transaction->net_amount, $transaction->currency); ?></td>
                        <td>
                            <?php if ($transaction->customer_email): ?>
                                <a href="mailto:<?php echo esc_attr($transaction->customer_email); ?>">
                                    <?php echo esc_html($transaction->customer_email); ?>
                                </a>
                            <?php else: ?>
                                <em>n/a</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $transaction->description ? esc_html($transaction->description) : '<em>No description</em>'; ?>
                        </td>
                        <td><?php echo Stripe_Connect_Helper::get_status_badge($transaction->status); ?></td>
                        <td>
                            <?php echo date('Y-m-d H:i', strtotime($transaction->created_at)); ?>
                            <br>
                            <small><?php echo Stripe_Connect_Helper::time_ago($transaction->created_at); ?></small>
                        </td>
                        <td>
                            <button class="button button-small view-stripe" data-transaction-id="<?php echo esc_attr($transaction->transaction_id); ?>">
                                View in Stripe
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="no-data">No transactions found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Transaction Details Modal -->
<div id="transaction-modal" class="transaction-modal" style="display: none;">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Transaction Details</h2>
        <div id="transaction-details"></div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // View transaction details
    $('.view-details').on('click', function(e) {
        e.preventDefault();
        var transactionId = $(this).data('transaction-id');
        
        // In production, this would fetch details via AJAX
        $('#transaction-modal').show();
    });
    
    // Close modal
    $('.transaction-modal .close').on('click', function() {
        $('#transaction-modal').hide();
    });
    
    // View in Stripe
    $('.view-stripe').on('click', function() {
        var transactionId = $(this).data('transaction-id');
        var mode = '<?php echo $mode; ?>';
        var url = 'https://dashboard.stripe.com/' + (mode === 'test' ? 'test/' : '') + 'payments/' + transactionId;
        window.open(url, '_blank');
    });
    
    // Export transactions
    $('#export-transactions').on('click', function() {
        var params = new URLSearchParams(window.location.search);
        params.set('action', 'sci_export_transactions');
        params.set('nonce', sci_ajax.nonce);
        
        window.location.href = sci_ajax.ajax_url + '?' + params.toString();
    });
    
    // Initialize DataTables if available
    if ($.fn.DataTable) {
        $('.transactions-table').DataTable({
            pageLength: 50,
            order: [[7, 'desc']],
            responsive: true,
            language: {
                search: "Search transactions:",
                lengthMenu: "Show _MENU_ transactions",
                info: "Showing _START_ to _END_ of _TOTAL_ transactions",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
});
</script>

<style>
.transaction-modal {
    position: fixed;
    z-index: 99999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.4);
}

.transaction-modal .modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 30px;
    border: 1px solid #888;
    width: 80%;
    max-width: 800px;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.transaction-modal .close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.transaction-modal .close:hover,
.transaction-modal .close:focus {
    color: #000;
}

.fee-breakdown {
    line-height: 1.4;
}

.transactions-table .status-badge {
    font-size: 10px;
}
</style>

