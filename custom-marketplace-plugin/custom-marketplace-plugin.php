<?php
/**
 * Plugin Name: Custom Marketplace Platform
 * Plugin URI: https://example.com/custom-marketplace
 * Description: A fully functional digital marketplace platform similar to Eloquens, built with a plugin-first architecture.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: custom-marketplace
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CUSTOM_MARKETPLACE_VERSION', '1.0.0');
define('CUSTOM_MARKETPLACE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CUSTOM_MARKETPLACE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CUSTOM_MARKETPLACE_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'CustomMarketplace\\';
    $base_dir = CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', strtolower($relative_class)) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Main Plugin Class
final class Custom_Marketplace_Plugin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init'), 0);
        add_action('init', array($this, 'load_textdomain'));
    }
    
    public function load_dependencies() {
        // Core files
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/helpers/class-helper.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/helpers/class-sanitizer.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/helpers/class-validator.php';
        
        // Modules
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/modules/products/class-product-manager.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/modules/users/class-user-manager.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/modules/payments/class-payment-manager.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/modules/analytics/class-analytics-manager.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/modules/reviews/class-review-manager.php';
        
        // API
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/api/class-rest-api.php';
        
        // Admin
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/admin/class-admin-settings.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/admin/class-admin-menu.php';
        
        // Public
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/public/class-public-assets.php';
        require_once CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/public/class-shortcodes.php';
    }
    
    public function init() {
        // Initialize modules
        CustomMarketplace\Modules\Products\Product_Manager::get_instance();
        CustomMarketplace\Modules\Users\User_Manager::get_instance();
        CustomMarketplace\Modules\Payments\Payment_Manager::get_instance();
        CustomMarketplace\Modules\Analytics\Analytics_Manager::get_instance();
        CustomMarketplace\Modules\Reviews\Review_Manager::get_instance();
        
        // Initialize API
        CustomMarketplace\API\REST_API::get_instance();
        
        // Initialize Admin
        if (is_admin()) {
            CustomMarketplace\Admin\Admin_Settings::get_instance();
            CustomMarketplace\Admin\Admin_Menu::get_instance();
        }
        
        // Initialize Public
        CustomMarketplace\Public_Assets\Public_Assets::get_instance();
        CustomMarketplace\Public_Assets\Shortcodes::get_instance();
        
        /**
         * Action hook fired after the plugin is initialized
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_initialized');
    }
    
    public function activate() {
        // Create custom tables
        $this->create_tables();
        
        // Register custom post types and taxonomies
        $this->register_post_types();
        
        // Set default options
        $this->set_default_options();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        /**
         * Action hook fired on plugin activation
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_activated');
    }
    
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        /**
         * Action hook fired on plugin deactivation
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_deactivated');
    }
    
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Orders table
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        $sql_orders = "CREATE TABLE $orders_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            product_id bigint(20) NOT NULL,
            order_date datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(20) NOT NULL DEFAULT 'pending',
            amount decimal(10,2) NOT NULL,
            payment_method varchar(50) DEFAULT '',
            transaction_id varchar(255) DEFAULT '',
            download_count int(11) DEFAULT 0,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY product_id (product_id),
            KEY status (status)
        ) $charset_collate;";
        
        // Product analytics table
        $analytics_table = $wpdb->prefix . 'marketplace_analytics';
        $sql_analytics = "CREATE TABLE $analytics_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            product_id bigint(20) NOT NULL,
            user_id bigint(20) DEFAULT 0,
            event_type varchar(50) NOT NULL,
            event_date datetime DEFAULT CURRENT_TIMESTAMP,
            metadata longtext,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            KEY event_type (event_type),
            KEY event_date (event_date)
        ) $charset_collate;";
        
        // Earnings table
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        $sql_earnings = "CREATE TABLE $earnings_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            seller_id bigint(20) NOT NULL,
            order_id bigint(20) NOT NULL,
            amount decimal(10,2) NOT NULL,
            commission decimal(10,2) NOT NULL,
            net_amount decimal(10,2) NOT NULL,
            status varchar(20) DEFAULT 'pending',
            payout_date datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY seller_id (seller_id),
            KEY order_id (order_id),
            KEY status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_orders);
        dbDelta($sql_analytics);
        dbDelta($sql_earnings);
    }
    
    private function register_post_types() {
        // This will be handled by the Product Manager module
    }
    
    private function set_default_options() {
        $defaults = array(
            'cmp_commission_rate' => 20,
            'cmp_currency' => 'USD',
            'cmp_enable_reviews' => true,
            'cmp_enable_analytics' => true,
            'cmp_download_limit' => 5,
            'cmp_file_types' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar',
            'cmp_max_file_size' => 50,
        );
        
        foreach ($defaults as $option => $value) {
            if (get_option($option) === false) {
                add_option($option, $value);
            }
        }
    }
    
    public function load_textdomain() {
        load_plugin_textdomain('custom-marketplace', false, dirname(CUSTOM_MARKETPLACE_PLUGIN_BASENAME) . '/languages');
    }
}

// Initialize the plugin
function custom_marketplace_init() {
    return Custom_Marketplace_Plugin::get_instance();
}

custom_marketplace_init();
