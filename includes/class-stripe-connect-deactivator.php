<?php
class Stripe_Connect_Deactivator {
    
    public static function deactivate() {
        // Clear scheduled cron jobs
        self::clear_scheduled_events();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    private static function clear_scheduled_events() {
        // Clear log cleanup cron job
        $timestamp = wp_next_scheduled('sci_cleanup_logs');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'sci_cleanup_logs');
        }
        
        // Clear any other scheduled events
        $timestamp = wp_next_scheduled('sci_sync_transactions');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'sci_sync_transactions');
        }
    }
}