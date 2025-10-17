<?php
/**
 * Stripe PHP SDK Compatibility Layer
 * Safe compatibility layer that doesn't cause output during activation
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if we have the actual Stripe SDK installed via Composer
if (file_exists(__DIR__ . '/../autoload.php')) {
    require_once __DIR__ . '/../autoload.php';
    
    // Verify that the actual Stripe SDK is loaded
    if (class_exists('\Stripe\Stripe')) {
        // Create compatibility aliases for older PHP versions
        if (!class_exists('Stripe_Stripe')) {
            class_alias('\Stripe\Stripe', 'Stripe_Stripe');
        }
        if (!class_exists('Stripe_PaymentIntent')) {
            class_alias('\Stripe\PaymentIntent', 'Stripe_PaymentIntent');
        }
        if (!class_exists('Stripe_Account')) {
            class_alias('\Stripe\Account', 'Stripe_Account');
        }
        if (!class_exists('Stripe_AccountLink')) {
            class_alias('\Stripe\AccountLink', 'Stripe_AccountLink');
        }
        if (!class_exists('Stripe_Transfer')) {
            class_alias('\Stripe\Transfer', 'Stripe_Transfer');
        }
        if (!class_exists('Stripe_Charge')) {
            class_alias('\Stripe\Charge', 'Stripe_Charge');
        }
        if (!class_exists('Stripe_ApiErrorException')) {
            class_alias('\Stripe\Exception\ApiErrorException', 'Stripe_ApiErrorException');
        }
        return;
    }
}

// Fallback: Create placeholder classes if Stripe SDK is not available
if (!class_exists('Stripe_Stripe')) {
    class Stripe_Stripe {
        public static function setApiKey($key) {
            // Silent operation - no output
        }
        public static function getApiKey() { 
            return null; 
        }
    }
}

if (!class_exists('Stripe_PaymentIntent')) {
    class Stripe_PaymentIntent {
        public static function create($params) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
        public static function retrieve($id) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
    }
}

if (!class_exists('Stripe_Account')) {
    class Stripe_Account {
        public static function create($params) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
        public static function retrieve($id = null) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
    }
}

if (!class_exists('Stripe_AccountLink')) {
    class Stripe_AccountLink {
        public static function create($params) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
    }
}

if (!class_exists('Stripe_Transfer')) {
    class Stripe_Transfer {
        public static function create($params) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
    }
}

if (!class_exists('Stripe_Charge')) {
    class Stripe_Charge {
        public static function all($params) {
            throw new Stripe_ApiErrorException('Stripe SDK not installed. Please install stripe/stripe-php via Composer.');
        }
    }
}

if (!class_exists('Stripe_ApiErrorException')) {
    class Stripe_ApiErrorException extends Exception {}
}

// Also create namespaced aliases for compatibility
if (!class_exists('\Stripe\Stripe')) {
    class_alias('Stripe_Stripe', '\Stripe\Stripe');
}
if (!class_exists('\Stripe\PaymentIntent')) {
    class_alias('Stripe_PaymentIntent', '\Stripe\PaymentIntent');
}
if (!class_exists('\Stripe\Account')) {
    class_alias('Stripe_Account', '\Stripe\Account');
}
if (!class_exists('\Stripe\AccountLink')) {
    class_alias('Stripe_AccountLink', '\Stripe\AccountLink');
}
if (!class_exists('\Stripe\Transfer')) {
    class_alias('Stripe_Transfer', '\Stripe\Transfer');
}
if (!class_exists('\Stripe\Charge')) {
    class_alias('Stripe_Charge', '\Stripe\Charge');
}
if (!class_exists('\Stripe\Exception\ApiErrorException')) {
    class_alias('Stripe_ApiErrorException', '\Stripe\Exception\ApiErrorException');
}