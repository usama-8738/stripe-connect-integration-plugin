<?php
class Stripe_Connect_Integration {
    
    protected $loader;
    protected $plugin_name;
    protected $version;
    
    public function __construct() {
        $this->version = SCI_VERSION;
        $this->plugin_name = 'stripe-connect-integration';
        
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }
    
    private function load_dependencies() {
        // Load core classes first
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-helper.php';
        
        // Load Stripe PHP SDK
        if (file_exists(SCI_PLUGIN_DIR . 'vendor/stripe-php/init.php')) {
            require_once SCI_PLUGIN_DIR . 'vendor/stripe-php/init.php';
            
            // Verify Stripe SDK is properly loaded (check both namespaced and non-namespaced versions)
            if (class_exists('\Stripe\Stripe') || class_exists('Stripe_Stripe')) {
                Stripe_Connect_Helper::debug_log('Stripe PHP SDK loaded successfully');
            } else {
                Stripe_Connect_Helper::debug_log('Warning: Stripe PHP SDK failed to load properly');
            }
        } else {
            Stripe_Connect_Helper::debug_log('Error: Stripe PHP SDK not found at expected location');
        }
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-api.php';
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-fees.php';
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-logger.php';
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-tips.php';
        require_once SCI_PLUGIN_DIR . 'includes/class-stripe-connect-orders.php';
        
        // Load admin classes
        require_once SCI_PLUGIN_DIR . 'admin/class-stripe-connect-admin.php';
        
        // Load public classes
        require_once SCI_PLUGIN_DIR . 'public/class-stripe-connect-public.php';
        
        $this->loader = new Stripe_Connect_Loader();
    }
    
    private function set_locale() {
        add_action('plugins_loaded', array($this, 'load_plugin_textdomain'));
    }
    
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'stripe-connect-integration',
            false,
            dirname(dirname(plugin_basename(__FILE__))) . '/languages/'
        );
    }
    
    private function define_admin_hooks() {
        $plugin_admin = new Stripe_Connect_Admin($this->get_plugin_name(), $this->get_version());
        
        // Pass the hook_suffix to the enqueue methods
        add_action('admin_enqueue_scripts', array($plugin_admin, 'enqueue_styles'), 10, 1);
        add_action('admin_enqueue_scripts', array($plugin_admin, 'enqueue_scripts'), 10, 1);
        
        add_action('admin_menu', array($plugin_admin, 'add_admin_menu'));
        
        // AJAX handlers
        add_action('wp_ajax_sci_save_settings', array($plugin_admin, 'save_settings'));
        add_action('wp_ajax_sci_test_connection', array($plugin_admin, 'test_connection'));
        add_action('wp_ajax_sci_get_logs', array($plugin_admin, 'get_logs'));
        add_action('wp_ajax_sci_clear_logs', array($plugin_admin, 'clear_logs'));
        add_action('wp_ajax_sci_get_transactions', array($plugin_admin, 'get_transactions'));
    }
    
    private function define_public_hooks() {
        $plugin_public = new Stripe_Connect_Public($this->get_plugin_name(), $this->get_version());
        
        add_action('wp_enqueue_scripts', array($plugin_public, 'enqueue_styles'));
        add_action('wp_enqueue_scripts', array($plugin_public, 'enqueue_scripts'));
        
        // Webhook handler
        add_action('rest_api_init', array($plugin_public, 'register_webhook_endpoint'));
        
        // Shortcodes
        add_shortcode('stripe_connect_button', array($plugin_public, 'render_connect_button'));
        add_shortcode('stripe_connect_dashboard', array($plugin_public, 'render_dashboard'));
        
        // Initialize Tips if WooCommerce is active (delayed loading)
        add_action('woocommerce_loaded', array($this, 'init_woocommerce_features'));
        add_action('plugins_loaded', array($this, 'init_woocommerce_features_late'));
    }
    
    /**
     * Initialize WooCommerce-dependent features
     */
    public function init_woocommerce_features() {
        if (class_exists('WooCommerce')) {
            new Stripe_Connect_Tips();
            new Stripe_Connect_Orders();
        }
    }
    
    /**
     * Initialize WooCommerce-dependent features (fallback)
     */
    public function init_woocommerce_features_late() {
        if (class_exists('WooCommerce') && !wp_next_scheduled('woocommerce_loaded')) {
            $this->init_woocommerce_features();
        }
    }
    
    public function run() {
        if (class_exists('Stripe_Connect_Loader')) {
            $this->loader->run();
        }
    }
    
    public function get_plugin_name() {
        return $this->plugin_name;
    }
    
    public function get_version() {
        return $this->version;
    }
}

class Stripe_Connect_Loader {
    
    protected $actions;
    protected $filters;
    
    public function __construct() {
        $this->actions = array();
        $this->filters = array();
    }
    
    public function add_action($hook, $component, $callback, $priority = 10, $accepted_args = 1) {
        $this->actions = $this->add($this->actions, $hook, $component, $callback, $priority, $accepted_args);
    }
    
    public function add_filter($hook, $component, $callback, $priority = 10, $accepted_args = 1) {
        $this->filters = $this->add($this->filters, $hook, $component, $callback, $priority, $accepted_args);
    }
    
    private function add($hooks, $hook, $component, $callback, $priority, $accepted_args) {
        $hooks[] = array(
            'hook' => $hook,
            'component' => $component,
            'callback' => $callback,
            'priority' => $priority,
            'accepted_args' => $accepted_args
        );
        
        return $hooks;
    }
    
    public function run() {
        foreach ($this->filters as $hook) {
            add_filter($hook['hook'], array($hook['component'], $hook['callback']), $hook['priority'], $hook['accepted_args']);
        }
        
        foreach ($this->actions as $hook) {
            add_action($hook['hook'], array($hook['component'], $hook['callback']), $hook['priority'], $hook['accepted_args']);
        }
    }
}

