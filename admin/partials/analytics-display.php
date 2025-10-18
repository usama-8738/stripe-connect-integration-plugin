<?php
global $wpdb;
$mode = get_option('sci_mode', 'test');
$table = $wpdb->prefix . 'sci_transactions';

// Date range (default last 30 days)
$date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : date('Y-m-d');

// Get comprehensive stats
$total_revenue = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(amount) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$total_fees = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(commission_fee + application_fee + uber_direct_fee + stripe_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$total_platform_fees = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(platform_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$total_stripe_fees = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(stripe_fee) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$total_net = (float) $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(net_amount) FROM {$table} WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$transaction_count = (int) $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$table} WHERE mode = %s AND DATE(created_at) >= %s AND DATE(created_at) <= %s",
    $mode, $date_from, $date_to
));

$avg_transaction = $transaction_count > 0 ? $total_revenue / $transaction_count : 0;

// Get daily revenue data
$daily_data = $wpdb->get_results($wpdb->prepare(
    "SELECT DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as count 
     FROM {$table} 
     WHERE mode = %s AND status = 'succeeded' AND DATE(created_at) >= %s AND DATE(created_at) <= %s
     GROUP BY DATE(created_at)
     ORDER BY date ASC",
    $mode, $date_from, $date_to
));

// Get status distribution
$status_data = $wpdb->get_results($wpdb->prepare(
    "SELECT status, COUNT(*) as count 
     FROM {$table} 
     WHERE mode = %s AND DATE(created_at) >= %s AND DATE(created_at) <= %s
     GROUP BY status",
    $mode, $date_from, $date_to
));

// Top customers
$top_customers = $wpdb->get_results($wpdb->prepare(
    "SELECT customer_email, COUNT(*) as transaction_count, SUM(amount) as total_spent 
     FROM {$table} 
     WHERE mode = %s AND customer_email IS NOT NULL AND DATE(created_at) >= %s AND DATE(created_at) <= %s
     GROUP BY customer_email 
     ORDER BY total_spent DESC 
     LIMIT 10",
    $mode, $date_from, $date_to
));
?>

<div class="wrap stripe-connect-wrap sci-analytics">
    <h1 class="wp-heading-inline">
        <?php _e('Analytics & Reports', 'stripe-connect-integration'); ?>
    </h1>
    
    <!-- Mode Indicator -->
    <div class="sci-mode-indicator <?php echo $mode === 'live' ? 'live' : 'test'; ?>">
        <?php echo esc_html(ucfirst($mode)); ?>
    </div>
    
    <hr class="wp-header-end">
    
    <!-- Date Range Filter -->
    <div class="sci-section sci-analytics-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="stripe-connect-analytics">
            
            <label>From:</label>
            <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>">
            
            <label>To:</label>
            <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>">
            
            <button type="submit" class="button">Apply</button>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-analytics'); ?>" class="button">Reset</a>
        </form>
    </div>
    
    <!-- Key Metrics -->
    <div class="sci-stats-grid">
        <div class="sci-stat-card">
            <div class="stat-icon revenue">
                <span class="dashicons dashicons-chart-line"></span>
            </div>
            <div class="stat-content">
                <h3>Total Revenue</h3>
                <p class="stat-value">$<?php echo number_format($total_revenue, 2); ?></p>
                <span class="stat-label"><?php echo date('M d', strtotime($date_from)); ?> - <?php echo date('M d', strtotime($date_to)); ?></span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon fees">
                <span class="dashicons dashicons-awards"></span>
            </div>
            <div class="stat-content">
                <h3>Platform Fees</h3>
                <p class="stat-value">$<?php echo number_format($total_platform_fees, 2); ?></p>
                <span class="stat-label">Commission + application</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon transactions">
                <span class="dashicons dashicons-money-alt"></span>
            </div>
            <div class="stat-content">
                <h3>Stripe Fees</h3>
                <p class="stat-value">$<?php echo number_format($total_stripe_fees, 2); ?></p>
                <span class="stat-label">Processing charges</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon accounts">
                <span class="dashicons dashicons-bank"></span>
            </div>
            <div class="stat-content">
                <h3>Net Paid to Vendors</h3>
                <p class="stat-value">$<?php echo number_format($total_net, 2); ?></p>
                <span class="stat-label"><?php echo number_format($transaction_count); ?> orders · Avg $<?php echo number_format($avg_transaction, 2); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="sci-charts-section">
        <div class="chart-container">
            <h3>Revenue Trend</h3>
            <canvas id="revenueTrendChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>Transaction Status</h3>
            <canvas id="statusChart"></canvas>
        </div>
    </div>
    
    <!-- Top Customers -->
    <?php if (!empty($top_customers)): ?>
    <div class="sci-section sci-top-customers">
        <h2>Top Customers</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Customer Email</th>
                    <th>Transactions</th>
                    <th>Total Spent</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_customers as $customer): ?>
                    <tr>
                        <td><?php echo esc_html($customer->customer_email); ?></td>
                        <td><?php echo number_format($customer->transaction_count); ?></td>
                        <td><strong>$<?php echo number_format($customer->total_spent, 2); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
jQuery(document).ready(function($) {
    // Revenue Trend Chart
    const revenueTrendCtx = document.getElementById('revenueTrendChart');
    if (revenueTrendCtx) {
        const dailyLabels = [<?php echo implode(',', array_map(function($d) { return '"' . date('M d', strtotime($d->date)) . '"'; }, $daily_data)); ?>];
        const dailyRevenue = [<?php echo implode(',', array_map(function($d) { return round($d->revenue, 2); }, $daily_data)); ?>];
        
        new Chart(revenueTrendCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: dailyLabels,
                datasets: [{
                    label: 'Revenue',
                    data: dailyRevenue,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Status Distribution Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        const statusLabels = [<?php echo implode(',', array_map(function($s) { return '"' . ucfirst($s->status) . '"'; }, $status_data)); ?>];
        const statusCounts = [<?php echo implode(',', array_map(function($s) { return $s->count; }, $status_data)); ?>];
        
        new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusCounts,
                    backgroundColor: [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#3b82f6',
                        '#8b5cf6'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
});
</script>

<style>
.stripe-connect-wrap .sci-analytics-filters form {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.stripe-connect-wrap .sci-analytics-filters label {
    font-weight: 500;
    color: var(--sci-text-secondary);
}

.stripe-connect-wrap .stat-icon.revenue {
    background: linear-gradient(135deg, #635bff 0%, #4f46e5 100%);
}

.stripe-connect-wrap .stat-icon.fees {
    background: linear-gradient(135deg, #f59300 0%, #c77700 100%);
}

.stripe-connect-wrap .stat-icon.transactions {
    background: linear-gradient(135deg, #00d924 0%, #00a41a 100%);
}

.stripe-connect-wrap .stat-icon.accounts {
    background: linear-gradient(135deg, #00a9ff 0%, #0086d0 100%);
}

.stripe-connect-wrap .stat-icon .dashicons {
    color: #ffffff;
}
</style>


