<?php
$logger = new Stripe_Connect_Logger();
$mode = get_option('sci_mode', 'test');

// Handle log clear action
if (isset($_GET['action']) && $_GET['action'] === 'clear' && wp_verify_nonce($_GET['_wpnonce'], 'clear_logs')) {
    $logger->clear_logs(0);
    echo '<div class="notice notice-success is-dismissible"><p>Logs cleared successfully.</p></div>';
}

// Get filter parameters
$filter_level = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$filter_date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
$filter_date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';

$filters = array(
    'level' => $filter_level,
    'mode' => $mode,
    'date_from' => $filter_date_from,
    'date_to' => $filter_date_to,
);

$logs = $logger->get_logs($filters);
$stats = $logger->get_log_stats();
?>

<div class="wrap stripe-connect-wrap sci-logs">
    <h1 class="wp-heading-inline">
        <?php _e('Stripe Logs', 'stripe-connect-integration'); ?>
    </h1>
    
    <!-- Mode Indicator -->
    <div class="sci-mode-indicator <?php echo $mode === 'live' ? 'live-mode' : 'test-mode'; ?>">
        <span class="mode-badge"><?php echo strtoupper($mode); ?> MODE</span>
    </div>
    
    <hr class="wp-header-end">
    
    <!-- Log Statistics -->
    <div class="sci-stats-grid" style="margin-bottom: 20px;">
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #3b82f6;">
                <span class="dashicons dashicons-info"></span>
            </div>
            <div class="stat-content">
                <h3>Info Logs</h3>
                <p class="stat-value">
                    <?php 
                    $info_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'info') {
                            $info_count = $level->count;
                            break;
                        }
                    }
                    echo $info_count;
                    ?>
                </p>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #f59e0b;">
                <span class="dashicons dashicons-warning"></span>
            </div>
            <div class="stat-content">
                <h3>Warning Logs</h3>
                <p class="stat-value">
                    <?php 
                    $warning_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'warning') {
                            $warning_count = $level->count;
                            break;
                        }
                    }
                    echo $warning_count;
                    ?>
                </p>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #ef4444;">
                <span class="dashicons dashicons-dismiss"></span>
            </div>
            <div class="stat-content">
                <h3>Error Logs</h3>
                <p class="stat-value">
                    <?php 
                    $error_count = 0;
                    foreach ($stats['by_level'] as $level) {
                        if ($level->level === 'error') {
                            $error_count = $level->count;
                            break;
                        }
                    }
                    echo $error_count;
                    ?>
                </p>
            </div>
        </div>
        
        <div class="sci-stat-card">
            <div class="stat-icon" style="background: #6b7280;">
                <span class="dashicons dashicons-chart-bar"></span>
            </div>
            <div class="stat-content">
                <h3>Total Logs</h3>
                <p class="stat-value"><?php echo $stats['total']; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="sci-section tablenav top">
        <form method="get" action="">
            <input type="hidden" name="page" value="stripe-connect-logs">
            
            <div class="alignleft actions">
                <select name="level" id="filter-level">
                    <option value="">All Levels</option>
                    <option value="info" <?php selected($filter_level, 'info'); ?>>Info</option>
                    <option value="warning" <?php selected($filter_level, 'warning'); ?>>Warning</option>
                    <option value="error" <?php selected($filter_level, 'error'); ?>>Error</option>
                </select>
                
                <input type="date" name="date_from" value="<?php echo esc_attr($filter_date_from); ?>" placeholder="From date">
                <input type="date" name="date_to" value="<?php echo esc_attr($filter_date_to); ?>" placeholder="To date">
                
                <input type="submit" class="button" value="Filter">
                
                <?php if ($filter_level || $filter_date_from || $filter_date_to): ?>
                    <a href="<?php echo admin_url('admin.php?page=stripe-connect-logs'); ?>" class="button">Clear Filters</a>
                <?php endif; ?>
            </div>
            
            <div class="alignright">
                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=stripe-connect-logs&action=clear'), 'clear_logs'); ?>" 
                   class="button button-secondary"
                   onclick="return confirm('Are you sure you want to clear all logs?');">
                    <span class="dashicons dashicons-trash" style="margin-top: 3px;"></span> Clear All Logs
                </a>
            </div>
        </form>
    </div>
    
    <!-- Logs Table -->
    <div class="sci-section">
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 50px;">ID</th>
                <th style="width: 80px;">Level</th>
                <th>Message</th>
                <th style="width: 150px;">Source</th>
                <th style="width: 150px;">Date/Time</th>
                <th style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($logs): ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo $log->id; ?></td>
                        <td>
                            <span class="log-level <?php echo esc_attr($log->level); ?>">
                                <?php echo esc_html($log->level); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo esc_html($log->message); ?>
                            <?php if ($log->context): ?>
                                <div class="log-context" style="margin-top: 5px;">
                                    <a href="#" class="toggle-context" data-log-id="<?php echo $log->id; ?>">View Context</a>
                                    <pre class="context-data" id="context-<?php echo $log->id; ?>" style="display: none; margin-top: 10px; background: #f5f5f5; padding: 10px; border-radius: 4px;"><?php echo esc_html(json_encode(json_decode($log->context), JSON_PRETTY_PRINT)); ?></pre>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($log->source); ?></td>
                        <td>
                            <?php echo date('Y-m-d H:i:s', strtotime($log->created_at)); ?>
                            <br>
                            <small><?php echo Stripe_Connect_Helper::time_ago($log->created_at); ?></small>
                        </td>
                        <td>
                            <button class="button button-small copy-log" data-log-id="<?php echo $log->id; ?>">
                                Copy
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="no-data">No logs found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Toggle context view
    $('.toggle-context').on('click', function(e) {
        e.preventDefault();
        var logId = $(this).data('log-id');
        $('#context-' + logId).toggle();
        $(this).text($(this).text() === 'View Context' ? 'Hide Context' : 'View Context');
    });
    
    // Copy log to clipboard
    $('.copy-log').on('click', function() {
        var logId = $(this).data('log-id');
        var logRow = $(this).closest('tr');
        var logText = 'Log ID: ' + logRow.find('td:first').text() + '\\n';
        logText += 'Level: ' + logRow.find('.log-level').text() + '\\n';
        logText += 'Message: ' + logRow.find('td:nth-child(3)').text().trim() + '\\n';
        logText += 'Source: ' + logRow.find('td:nth-child(4)').text() + '\\n';
        logText += 'Date: ' + logRow.find('td:nth-child(5)').text();
        
        // Copy to clipboard
        var temp = $('<textarea>');
        $('body').append(temp);
        temp.val(logText).select();
        document.execCommand('copy');
        temp.remove();
        
        $(this).text('Copied!');
        setTimeout(() => {
            $(this).text('Copy');
        }, 2000);
    });
});
</script>

<style>
.log-level {
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.log-level.info {
    background: #dbeafe;
    color: #1e40af;
}

.log-level.warning {
    background: #fef3c7;
    color: #92400e;
}

.log-level.error {
    background: #fee2e2;
    color: #991b1b;
}

.toggle-context {
    color: #667eea;
    text-decoration: none;
    font-size: 12px;
}

.toggle-context:hover {
    color: #764ba2;
    text-decoration: underline;
}
</style>