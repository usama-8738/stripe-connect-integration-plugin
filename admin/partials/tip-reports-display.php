<?php
/**
 * Tip Reports Display
 */

// Get filter parameters
$date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : date('Y-m-d');

// Get tip statistics
$stats = Stripe_Connect_Tips::get_tip_stats($date_from . ' 00:00:00', $date_to . ' 23:59:59');

// Get recent tips
global $wpdb;
$tips_table = $wpdb->prefix . 'sci_tips';

// Build query with filters
$where_clauses = array("status = 'completed'");
$where_values = array();

if ($date_from) {
    $where_clauses[] = "created_at >= %s";
    $where_values[] = $date_from . ' 00:00:00';
}

if ($date_to) {
    $where_clauses[] = "created_at <= %s";
    $where_values[] = $date_to . ' 23:59:59';
}

$where = implode(' AND ', $where_clauses);
$query = "SELECT t.*, o.order_id as wc_order_id 
          FROM {$tips_table} t 
          LEFT JOIN {$wpdb->prefix}posts o ON t.order_id = o.ID 
          WHERE {$where} 
          ORDER BY t.created_at DESC 
          LIMIT 500";

if (!empty($where_values)) {
    $query = $wpdb->prepare($query, $where_values);
}

$tips = $wpdb->get_results($query);

// Calculate additional stats
$total_orders_with_tips = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(DISTINCT order_id) FROM {$tips_table} 
     WHERE status = 'completed' AND created_at >= %s AND created_at <= %s",
    $date_from . ' 00:00:00',
    $date_to . ' 23:59:59'
));

// Get tip distribution by percentage
$tip_distribution = $wpdb->get_results($wpdb->prepare(
    "SELECT tip_percentage, COUNT(*) as count, SUM(tip_amount) as total 
     FROM {$tips_table} 
     WHERE status = 'completed' AND tip_percentage IS NOT NULL 
     AND created_at >= %s AND created_at <= %s
     GROUP BY tip_percentage 
     ORDER BY tip_percentage",
    $date_from . ' 00:00:00',
    $date_to . ' 23:59:59'
));
?>

<div class="wrap stripe-connect-wrap sci-tip-reports">
    <h1 class="wp-heading-inline">
        <?php _e('Tip Reports', 'stripe-connect-integration'); ?>
    </h1>
    
    <hr class="wp-header-end">
    
    <!-- Date Filter -->
    <div class="tablenav top">
        <form method="get" action="">
            <input type="hidden" name="page" value="stripe-connect-tip-reports">
            
            <div class="alignleft actions">
                <label>From:</label>
                <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>">
                
                <label>To:</label>
                <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>">
                
                <input type="submit" class="button" value="Filter">
                
                <a href="<?php echo admin_url('admin.php?page=stripe-connect-tip-reports'); ?>" class="button">Reset</a>
            </div>
            
            <div class="alignright">
                <button type="button" class="button button-primary" id="export-tip-report">
                    <span class="dashicons dashicons-download"></span> Export Report
                </button>
            </div>
        </form>
    </div>
    
    <!-- Statistics Cards -->
    <div class="sci-stats-grid">
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #10b981;">
                <span class="dashicons dashicons-money-alt"></span>
            </div>
            <div class="stat-content">
                <h3>Total Tips</h3>
                <p class="stat-value"><?php echo wc_price($stats->total_amount ?: 0); ?></p>
                <span class="stat-label"><?php echo intval($stats->total_tips ?: 0); ?> tips collected</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #3b82f6;">
                <span class="dashicons dashicons-chart-bar"></span>
            </div>
            <div class="stat-content">
                <h3>Average Tip</h3>
                <p class="stat-value"><?php echo wc_price($stats->average_tip ?: 0); ?></p>
                <span class="stat-label">Per order with tip</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #f59e0b;">
                <span class="dashicons dashicons-arrow-up"></span>
            </div>
            <div class="stat-content">
                <h3>Highest Tip</h3>
                <p class="stat-value"><?php echo wc_price($stats->highest_tip ?: 0); ?></p>
                <span class="stat-label">Maximum tip received</span>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #8b5cf6;">
                <span class="dashicons dashicons-cart"></span>
            </div>
            <div class="stat-content">
                <h3>Orders with Tips</h3>
                <p class="stat-value"><?php echo number_format($total_orders_with_tips); ?></p>
                <span class="stat-label">Total orders</span>
            </div>
        </div>
    </div>
    
    <!-- Tip Distribution Chart -->
    <?php if (!empty($tip_distribution)): ?>
    <div class="sci-charts-section">
        <div class="chart-container">
            <h3>Tip Distribution by Percentage</h3>
            <canvas id="tipDistributionChart"></canvas>
        </div>
        
        <div class="chart-container">
            <h3>Daily Tips Trend</h3>
            <canvas id="dailyTipsChart"></canvas>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Tips Table -->
    <h2>Recent Tips</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 80px;">Order ID</th>
                <th>Customer</th>
                <th>Tip Amount</th>
                <th>Tip %</th>
                <th>Type</th>
                <th>Payment Method</th>
                <th>Date</th>
                <th style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($tips): ?>
                <?php foreach ($tips as $tip): ?>
                    <tr>
                        <td>
                            <?php if ($tip->wc_order_id): ?>
                                <a href="<?php echo admin_url('post.php?post=' . $tip->order_id . '&action=edit'); ?>">
                                    #<?php echo esc_html($tip->order_id); ?>
                                </a>
                            <?php else: ?>
                                #<?php echo esc_html($tip->order_id); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo esc_html($tip->customer_name); ?><br>
                            <small><?php echo esc_html($tip->customer_email); ?></small>
                        </td>
                        <td><strong><?php echo wc_price($tip->tip_amount); ?></strong></td>
                        <td>
                            <?php if ($tip->tip_percentage): ?>
                                <span class="tip-percentage-badge"><?php echo esc_html($tip->tip_percentage); ?>%</span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="tip-type-badge <?php echo esc_attr($tip->tip_type); ?>">
                                <?php echo ucfirst(esc_html($tip->tip_type)); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html($tip->payment_method); ?></td>
                        <td>
                            <?php echo date('Y-m-d H:i', strtotime($tip->created_at)); ?><br>
                            <small><?php echo Stripe_Connect_Helper::time_ago($tip->created_at); ?></small>
                        </td>
                        <td>
                            <button class="button button-small view-order" data-order-id="<?php echo esc_attr($tip->order_id); ?>">
                                View Order
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="no-data">No tips found for the selected period</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
jQuery(document).ready(function($) {
    // Tip Distribution Chart
    <?php if (!empty($tip_distribution)): ?>
    const tipDistCtx = document.getElementById('tipDistributionChart');
    if (tipDistCtx) {
        new Chart(tipDistCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return '"' . $d->tip_percentage . '%"'; }, $tip_distribution)); ?>],
                datasets: [{
                    label: 'Number of Tips',
                    data: [<?php echo implode(',', array_map(function($d) { return $d->count; }, $tip_distribution)); ?>],
                    backgroundColor: '#667eea'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Daily Tips Chart
    const dailyTipsCtx = document.getElementById('dailyTipsChart');
    if (dailyTipsCtx) {
        // Get daily data via AJAX or prepare it in PHP
        <?php
        $daily_tips = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, SUM(tip_amount) as total, COUNT(*) as count 
             FROM {$tips_table} 
             WHERE status = 'completed' AND created_at >= %s AND created_at <= %s
             GROUP BY DATE(created_at) 
             ORDER BY date",
            $date_from . ' 00:00:00',
            $date_to . ' 23:59:59'
        ));
        ?>
        
        new Chart(dailyTipsCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return '"' . date('M d', strtotime($d->date)) . '"'; }, $daily_tips)); ?>],
                datasets: [{
                    label: 'Daily Tips',
                    data: [<?php echo implode(',', array_map(function($d) { return $d->total; }, $daily_tips)); ?>],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
    
    // Export Report
    $('#export-tip-report').on('click', function() {
        const params = new URLSearchParams(window.location.search);
        params.set('action', 'sci_export_tip_report');
        params.set('nonce', '<?php echo wp_create_nonce('sci_export_nonce'); ?>');
        
        window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?' + params.toString();
    });
    
    // View Order
    $('.view-order').on('click', function() {
        const orderId = $(this).data('order-id');
        window.open('<?php echo admin_url('post.php?action=edit&post='); ?>' + orderId, '_blank');
    });
});
</script>

<style>
.tip-percentage-badge {
    display: inline-block;
    padding: 3px 8px;
    background: #667eea;
    color: white;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.tip-type-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 600;
}

.tip-type-badge.percentage {
    background: #dbeafe;
    color: #1e40af;
}

.tip-type-badge.fixed {
    background: #d1fae5;
    color: #065f46;
}

.tip-type-badge.custom,
.tip-type-badge.calculated {
    background: #fef3c7;
    color: #92400e;
}

.sci-charts-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 30px 0;
}

.chart-container {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.chart-container canvas {
    max-height: 300px;
}
</style>
