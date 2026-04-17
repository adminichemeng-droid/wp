<?php
/**
 * Public Assets Class - Frontend CSS and JS
 * 
 * @package CustomMarketplace\Public_Assets
 * @since 1.0.0
 */

namespace CustomMarketplace\Public_Assets;

if (!defined('ABSPATH')) {
    exit;
}

class Public_Assets {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        
        do_action('custom_marketplace_public_assets_initialized');
    }
    
    public function enqueue_assets() {
        // Register and enqueue CSS
        wp_register_style('custom-marketplace-style', CUSTOM_MARKETPLACE_PLUGIN_URL . 'assets/css/marketplace.css', array(), CUSTOM_MARKETPLACE_VERSION);
        wp_enqueue_style('custom-marketplace-style');
        
        // Inline critical CSS
        wp_add_inline_style('custom-marketplace-style', $this->get_critical_css());
        
        // Register and enqueue JS
        wp_register_script('custom-marketplace-script', CUSTOM_MARKETPLACE_PLUGIN_URL . 'assets/js/marketplace.js', array('jquery'), CUSTOM_MARKETPLACE_VERSION, true);
        wp_enqueue_script('custom-marketplace-script');
        
        // Localize script with data
        wp_localize_script('custom-marketplace-script', 'cmpData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cmp_frontend_nonce'),
            'restUrl' => rest_url('custom-marketplace/v1'),
            'restNonce' => wp_create_nonce('wp_rest'),
            'isUserLoggedIn' => is_user_logged_in(),
            'currentUser' => is_user_logged_in() ? array(
                'id' => get_current_user_id(),
                'role' => \CustomMarketplace\Helpers\Helper::get_user_role(get_current_user_id()),
            ) : null,
            'i18n' => array(
                'addToCart' => __('Add to Cart', 'custom-marketplace'),
                'purchase' => __('Purchase', 'custom-marketplace'),
                'download' => __('Download', 'custom-marketplace'),
                'loading' => __('Loading...', 'custom-marketplace'),
                'error' => __('An error occurred', 'custom-marketplace'),
                'success' => __('Success', 'custom-marketplace'),
            ),
        ));
        
        // Chart.js for analytics
        if (is_user_logged_in()) {
            wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', array(), '4.4.0', true);
        }
    }
    
    private function get_critical_css() {
        return '
            .cmp-container { max-width: 1280px; margin: 0 auto; padding: 0 20px; }
            .cmp-grid { display: grid; gap: 24px; }
            .cmp-grid-3 { grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
            .cmp-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; transition: transform 0.2s, box-shadow 0.2s; }
            .cmp-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px rgba(0,0,0,0.1); }
            .cmp-btn { display: inline-block; padding: 10px 20px; border-radius: 8px; font-weight: 500; text-decoration: none; cursor: pointer; border: none; transition: all 0.2s; }
            .cmp-btn-primary { background: #3b82f6; color: #fff; }
            .cmp-btn-primary:hover { background: #2563eb; }
            .cmp-btn-secondary { background: #f1f5f9; color: #334155; }
            .cmp-badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 500; }
            .cmp-badge-success { background: #dcfce7; color: #166534; }
            .cmp-price { font-size: 24px; font-weight: 700; color: #1e293b; }
            .cmp-rating { display: flex; align-items: center; gap: 4px; color: #fbbf24; }
            .cmp-skeleton { background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 200% 100%; animation: shimmer 1.5s infinite; border-radius: 4px; }
            @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
            .cmp-toast { position: fixed; bottom: 20px; right: 20px; padding: 16px 24px; border-radius: 8px; background: #1e293b; color: #fff; z-index: 9999; transform: translateY(100px); opacity: 0; transition: all 0.3s; }
            .cmp-toast.show { transform: translateY(0); opacity: 1; }
            .cmp-toast.success { background: #16a34a; }
            .cmp-toast.error { background: #dc2626; }
        ';
    }
}
