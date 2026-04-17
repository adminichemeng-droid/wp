<?php
/**
 * Admin Menu Class - Custom admin menu structure
 * 
 * @package CustomMarketplace\Admin
 * @since 1.0.0
 */

namespace CustomMarketplace\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Admin_Menu {
    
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
        add_action('admin_menu', array($this, 'customize_admin_menu'), 999);
        add_filter('admin_head', array($this, 'custom_admin_styles'));
    }
    
    public function customize_admin_menu() {
        // Remove default marketplace submenu if needed
        remove_submenu_page('edit.php?post_type=marketplace_product', 'edit.php?post_type=cmp_order');
        
        // Add custom submenus
        add_submenu_page(
            'edit.php?post_type=marketplace_product',
            __('Reports', 'custom-marketplace'),
            __('Reports', 'custom-marketplace'),
            'manage_options',
            'cmp-reports',
            array($this, 'render_reports_page')
        );
    }
    
    public function render_reports_page() {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        
        $total_sales = $wpdb->get_var("SELECT COUNT(*) FROM {$orders_table} WHERE status = 'completed'");
        $total_revenue = $wpdb->get_var("SELECT SUM(amount) FROM {$orders_table} WHERE status = 'completed'");
        $total_products = wp_count_posts('marketplace_product')->publish;
        $total_sellers = count_users()['total_users'];
        
        ?>
        <div class="wrap">
            <h1><?php _e('Marketplace Reports', 'custom-marketplace'); ?></h1>
            
            <div class="cmp-stats-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin: 20px 0;">
                <div class="cmp-stat-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
                    <h3><?php _e('Total Sales', 'custom-marketplace'); ?></h3>
                    <p style="font-size: 2em; margin: 10px 0;"><?php echo number_format($total_sales); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
                    <h3><?php _e('Total Revenue', 'custom-marketplace'); ?></h3>
                    <p style="font-size: 2em; margin: 10px 0;"><?php echo Helper::format_price($total_revenue); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
                    <h3><?php _e('Products', 'custom-marketplace'); ?></h3>
                    <p style="font-size: 2em; margin: 10px 0;"><?php echo number_format($total_products); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
                    <h3><?php _e('Users', 'custom-marketplace'); ?></h3>
                    <p style="font-size: 2em; margin: 10px 0;"><?php echo number_format($total_sellers); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function custom_admin_styles() {
        ?>
        <style>
            .cmp-stat-card h3 { margin: 0 0 10px 0; color: #64748b; font-size: 14px; font-weight: 500; }
            .cmp-stat-card p { margin: 0; color: #1e293b; }
        </style>
        <?php
    }
}
