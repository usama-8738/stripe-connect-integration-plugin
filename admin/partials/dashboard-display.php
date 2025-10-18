<?php
$mode = get_option('sci_mode', 'test');
$api = new Stripe_Connect_API();
$logger = new Stripe_Connect_Logger();
$stats = $logger->get_log_stats();

// Get recent transactions
global $wpdb;
$transactions_table = $wpdb->prefix . 'sci_transactions';
$recent_transactions = $wpdb->get_results(
    "SELECT * FROM {$transactions_table} WHERE mode = '{$mode}' ORDER BY created_at DESC LIMIT 10"
);

$total_revenue = $wpdb->get_var(
    "SELECT SUM(amount) FROM {$transactions_table} WHERE mode = '{$mode}' AND status = 'succeeded'"
);

$total_fees = $wpdb->get_var(
    "SELECT SUM(commission_fee + application_fee + uber_direct_fee + stripe_fee) FROM {$transactions_table} WHERE mode = '{$mode}' AND status = 'succeeded'"
);

$total_platform_fees = $wpdb->get_var(
    "SELECT SUM(platform_fee) FROM {$transactions_table} WHERE mode = '{$mode}' AND status = 'succeeded'"
);

$total_stripe_fees = $wpdb->get_var(
    "SELECT SUM(stripe_fee) FROM {$transactions_table} WHERE mode = '{$mode}' AND status = 'succeeded'"
);

$total_net = $wpdb->get_var(
    "SELECT SUM(net_amount) FROM {$transactions_table} WHERE mode = '{$mode}' AND status = 'succeeded'"
);

$total_transactions = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$transactions_table} WHERE mode = '{$mode}'"
);

$average_transaction = ($total_transactions && $total_transactions > 0)
    ? ($total_revenue / $total_transactions)
    : 0;
?>

<div class="wrap stripe-connect-wrap sci-dashboard">
    <h1 class="wp-heading-inline">
        <?php _e('Stripe Connect Dashboard', 'stripe-connect-integration'); ?>
    </h1>
    
    <!-- Mode Indicator -->
    <div class="sci-mode-indicator <?php echo esc_attr(get_option('sci_mode', 'test')); ?>">
        <?php echo esc_html(ucfirst(get_option('sci_mode', 'test'))); ?>
    </div>
    
    <hr class="wp-header-end">
    
    <!-- Statistics Cards -->
<div class="sci-stats-grid">
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-chart-line"></span>
            </div>
            <div class="stat-content">
                <h3>Total Revenue</h3>
                <p class="stat-value">$<?php echo number_format($total_revenue ?: 0, 2); ?></p>
                <span class="stat-label"><?php echo number_format($total_transactions); ?> transactions</span>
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

    <!-- Secondary Stats Row -->
    <div class="sci-stats-grid secondary">
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-admin-tools"></span>
            </div>
            <div class="stat-content">
                <h3>System Status</h3>
                <p class="stat-value status-indicator">
                    <span class="status-dot active"></span> Active
                </p>
                <span class="stat-label">Connection status</span>
            </div>
        </div>
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-admin-users"></span>
            </div>
            <div class="stat-content">
                <h3>Connected Accounts</h3>
                <p class="stat-value"><?php echo number_format((int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sci_connected_accounts")); ?></p>
                <span class="stat-label">Total connected</span>
            </div>
        </div>
        <div class="sci-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <div class="stat-content">
                <h3>Recent Errors (7d)</h3>
                <p class="stat-value">
                    <?php 
                    $seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days', current_time('timestamp')));
                    $recent_errors = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}sci_logs WHERE level = 'error' AND created_at >= %s", $seven_days_ago));
                    echo number_format($recent_errors);
                    ?>
                </p>
                <span class="stat-label">System logs</span>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="sci-section sci-quick-actions">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <button class="button button-primary" id="test-connection">
                <span class="dashicons dashicons-admin-plugins"></span> Test Connection
            </button>
            <button class="button" id="sync-transactions">
                <span class="dashicons dashicons-update"></span> Sync Transactions
            </button>
            <button class="button" id="export-data">
                <span class="dashicons dashicons-download"></span> Export Data
            </button>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-settings'); ?>" class="button">
                <span class="dashicons dashicons-admin-settings"></span> Settings
            </a>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="sci-charts-section">
        <div class="chart-container">
            <h3>Revenue Overview (Last 7 Days)</h3>
            <canvas id="revenueChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>Fee Distribution</h3>
            <canvas id="feeChart"></canvas>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="sci-section sci-recent-transactions">
        <h2>Recent Transactions</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Fees</th>
                    <th>Net Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recent_transactions): ?>
                    <?php foreach ($recent_transactions as $transaction): ?>
                        <?php
                        $platform_fees = (isset($transaction->platform_fee) && $transaction->platform_fee > 0)
                            ? $transaction->platform_fee
                            : ($transaction->commission_fee + $transaction->application_fee + $transaction->uber_direct_fee);
                        $stripe_fee = isset($transaction->stripe_fee) ? $transaction->stripe_fee : 0;
                        $total_fee = $platform_fees + $stripe_fee;
                        $fulfillment = !empty($transaction->fulfillment_type) ? ucfirst($transaction->fulfillment_type) : 'Delivery';
                        ?>
                        <tr>
                            <td>
                                <code><?php echo esc_html($transaction->transaction_id); ?></code>
                            </td>
                            <td>$<?php echo number_format($transaction->amount, 2); ?></td>
                            <td>
                                $<?php echo number_format($total_fee, 2); ?>
                                <div class="fee-breakdown" style="font-size: 11px; color: #666; margin-top: 3px;">
                                    <div>Platform: $<?php echo number_format($platform_fees, 2); ?></div>
                                    <div class="indent">Commission: $<?php echo number_format($transaction->commission_fee, 2); ?></div>
                                    <div class="indent">Application: $<?php echo number_format($transaction->application_fee, 2); ?></div>
                                    <?php if ($transaction->uber_direct_fee > 0): ?>
                                        <div class="indent">Delivery: $<?php echo number_format($transaction->uber_direct_fee, 2); ?></div>
                                    <?php endif; ?>
                                    <div>Stripe: $<?php echo number_format($stripe_fee, 2); ?></div>
                                    <div>Fulfillment: <?php echo esc_html($fulfillment); ?></div>
                                </div>
                            </td>
                            <td>$<?php echo number_format($transaction->net_amount, 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($transaction->status); ?>">
                                    <?php echo esc_html($transaction->status); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html($transaction->created_at); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="no-data">No transactions found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
                <p class="view-all">
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-transactions'); ?>" class="button button-secondary view-all-link">
                View All Transactions >>
            </a>
        </p>
    </div>
    
    <!-- System Logs Summary -->
    <div class="sci-section sci-logs-summary">
        <h2>System Logs Summary</h2>
        <div class="logs-stats">
            <div class="log-stat">
                                <span class="log-level info">
                    <span class="material-icons" aria-hidden="true">info</span>
                    Info
                </span>
                <span class="log-count">
                    <?php 
                    $info_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'info') { $info_count = $level->count; break; }
                    }
                    echo $info_count;
                    ?>
                </span>
            </div>
            <div class="log-stat">
                                <span class="log-level warning">
                    <span class="material-icons" aria-hidden="true">warning</span>
                    Warning
                </span>
                <span class="log-count">
                    <?php 
                    $warning_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'warning') { $warning_count = $level->count; break; }
                    }
                    echo $warning_count;
                    ?>
                </span>
            </div>
            <div class="log-stat">
                                <span class="log-level error">
                    <span class="material-icons" aria-hidden="true">error_outline</span>
                    Error
                </span>
                <span class="log-count">
                    <?php 
                    $error_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'error') { $error_count = $level->count; break; }
                    }
                    echo $error_count;
                    ?>
                </span>
            </div>
        </div>
                <p class="view-all">
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-logs'); ?>" class="button button-secondary view-all-link">
                View All Logs >>
            </a>
        </p>
    </div>
</div>





