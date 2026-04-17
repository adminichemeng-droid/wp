<?php
/**
 * Analytics Manager Module - Tracks product views, downloads, and sales
 * 
 * @package CustomMarketplace\Modules\Analytics
 * @since 1.0.0
 */

namespace CustomMarketplace\Modules\Analytics;

if (!defined('ABSPATH')) {
    exit;
}

class Analytics_Manager {
    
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
        add_action('custom_marketplace_track_event', array($this, 'track_event'), 10, 4);
        add_action('wp_ajax_cmp_track_event', array($this, 'ajax_track_event'));
        add_action('wp_ajax_nopriv_cmp_track_event', array($this, 'ajax_track_event'));
        
        do_action('custom_marketplace_analytics_manager_initialized');
    }
    
    public function track_event($event_type, $product_id = 0, $user_id = 0, $metadata = array()) {
        global $wpdb;
        
        if (!get_option('cmp_enable_analytics', true)) {
            return;
        }
        
        $table = $wpdb->prefix . 'marketplace_analytics';
        
        $wpdb->insert($table, array(
            'product_id' => intval($product_id),
            'user_id' => intval($user_id),
            'event_type' => sanitize_text_field($event_type),
            'event_date' => current_time('mysql'),
            'metadata' => !empty($metadata) ? wp_json_encode($metadata) : '',
        ));
        
        do_action('custom_marketplace_event_tracked', $event_type, $product_id, $user_id);
    }
    
    public function ajax_track_event() {
        check_ajax_referer('cmp_analytics_nonce', 'nonce');
        
        $event_type = isset($_POST['event_type']) ? $_POST['event_type'] : '';
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $metadata = isset($_POST['metadata']) ? json_decode(stripslashes($_POST['metadata']), true) : array();
        
        if ($event_type) {
            $this->track_event($event_type, $product_id, get_current_user_id(), $metadata);
            wp_send_json_success();
        }
        
        wp_send_json_error();
    }
    
    public function get_product_views($product_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'marketplace_analytics';
        
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND event_type = 'view'",
            $product_id
        )));
    }
    
    public function get_product_downloads($product_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'marketplace_analytics';
        
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND event_type = 'download'",
            $product_id
        )));
    }
    
    public function get_seller_stats($seller_id, $days = 30) {
        global $wpdb;
        $analytics_table = $wpdb->prefix . 'marketplace_analytics';
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        $stats = array(
            'views' => 0,
            'downloads' => 0,
            'sales' => 0,
            'revenue' => 0,
        );
        
        // Get product IDs for seller
        $product_ids = get_posts(array(
            'post_type' => 'marketplace_product',
            'author' => $seller_id,
            'fields' => 'ids',
            'posts_per_page' => -1,
        ));
        
        if (!empty($product_ids)) {
            $ids_str = implode(',', array_map('intval', $product_ids));
            
            $stats['views'] = intval($wpdb->get_var("SELECT COUNT(*) FROM {$analytics_table} WHERE product_id IN ({$ids_str}) AND event_type = 'view' AND event_date >= '{$date_from}'"));
            $stats['downloads'] = intval($wpdb->get_var("SELECT COUNT(*) FROM {$analytics_table} WHERE product_id IN ({$ids_str}) AND event_type = 'download' AND event_date >= '{$date_from}'"));
        }
        
        $sales_data = $wpdb->get_row($wpdb->prepare(
            "SELECT COUNT(*) as count, SUM(net_amount) as total FROM {$earnings_table} WHERE seller_id = %d AND status = 'completed' AND created_at >= %s",
            $seller_id,
            $date_from
        ));
        
        if ($sales_data) {
            $stats['sales'] = intval($sales_data->count);
            $stats['revenue'] = floatval($sales_data->total);
        }
        
        return apply_filters('custom_marketplace_seller_stats', $stats, $seller_id, $days);
    }
}
