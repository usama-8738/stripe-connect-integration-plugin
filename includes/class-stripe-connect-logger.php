    <?php
class Stripe_Connect_Logger {
    
    private $table_name;
    private $enabled;
    private $mode;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'sci_logs';
        $this->enabled = get_option('sci_enable_logging', true);
        $this->mode = get_option('sci_mode', 'test');
    }
    
    public function log($level, $message, $context = array()) {
        if (!$this->enabled) {
            return;
        }
        
        global $wpdb;
        
        $wpdb->insert(
            $this->table_name,
            array(
                'level' => $level,
                'message' => $message,
                'context' => json_encode($context),
                'source' => $this->get_source(),
                'mode' => $this->mode,
                'created_at' => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s')
        );
    }
    
    private function get_source() {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        
        if (isset($backtrace[2])) {
            $caller = $backtrace[2];
            return isset($caller['class']) ? $caller['class'] . '::' . $caller['function'] : $caller['function'];
        }
        
        return 'Unknown';
    }
    
    public function get_logs($filters = array()) {
        global $wpdb;
        
        $where = '1=1';
        $params = array();
        
        if (!empty($filters['level'])) {
            $where .= ' AND level = %s';
            $params[] = $filters['level'];
        }
        
        if (!empty($filters['mode'])) {
            $where .= ' AND mode = %s';
            $params[] = $filters['mode'];
        }
        
        if (!empty($filters['date_from'])) {
            $where .= ' AND created_at >= %s';
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $where .= ' AND created_at <= %s';
            $params[] = $filters['date_to'];
        }
        
        $query = "SELECT * FROM {$this->table_name} WHERE {$where} ORDER BY created_at DESC LIMIT 1000";
        
        if (!empty($params)) {
            $query = $wpdb->prepare($query, $params);
        }
        
        return $wpdb->get_results($query);
    }
    
    public function clear_logs($days_to_keep = null) {
        global $wpdb;
        
        if ($days_to_keep === null) {
            $days_to_keep = get_option('sci_log_retention_days', 30);
        }
        
        if ($days_to_keep === 0) {
            // Clear all logs
            $wpdb->query("TRUNCATE TABLE {$this->table_name}");
        } else {
            // Clear logs older than specified days
            $date = date('Y-m-d H:i:s', strtotime("-{$days_to_keep} days"));
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$this->table_name} WHERE created_at < %s",
                $date
            ));
        }
    }
    
    public function get_log_stats() {
        global $wpdb;
        
        $stats = array();
        
        // Total logs
        $stats['total'] = $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
        
        // Logs by level
        $stats['by_level'] = $wpdb->get_results(
            "SELECT level, COUNT(*) as count FROM {$this->table_name} GROUP BY level"
        );
        
        // Logs by mode
        $stats['by_mode'] = $wpdb->get_results(
            "SELECT mode, COUNT(*) as count FROM {$this->table_name} GROUP BY mode"
        );
        
        // Recent errors
        $stats['recent_errors'] = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} WHERE level = 'error' ORDER BY created_at DESC LIMIT 10"
        );
        
        return $stats;
    }
}