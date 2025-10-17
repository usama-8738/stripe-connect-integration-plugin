<?php
/**
 * Composer autoloader for Stripe Connect Integration Plugin
 * Safe autoloader that doesn't cause output during activation
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if we have the actual Stripe SDK installed
$stripe_sdk_path = __DIR__ . '/stripe/stripe-php/init.php';
if (file_exists($stripe_sdk_path)) {
    require_once $stripe_sdk_path;
} else {
    // Fallback to our compatibility layer
    require_once __DIR__ . '/stripe-php/init.php';
}

// Autoload plugin classes
spl_autoload_register(function ($class) {
    $prefix = 'Stripe_Connect_';
    $base_dir = __DIR__ . '/../includes/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . 'class-' . strtolower(str_replace('_', '-', $relative_class)) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});