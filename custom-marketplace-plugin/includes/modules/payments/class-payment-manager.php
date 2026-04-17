<?php
/**
 * Payment Manager Module - Handles payments, orders, and downloads
 * 
 * @package CustomMarketplace\Modules\Payments
 * @since 1.0.0
 */

namespace CustomMarketplace\Modules\Payments;

use CustomMarketplace\Helpers\Helper;
use CustomMarketplace\Helpers\Sanitizer;
use CustomMarketplace\Helpers\Validator;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

class Payment_Manager {
    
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
        add_action('init', array($this, 'register_order_post_type'));
        
        // AJAX handlers
        add_action('wp_ajax_cmp_create_order', array($this, 'ajax_create_order'));
        add_action('wp_ajax_nopriv_cmp_create_order', array($this, 'ajax_create_order'));
        
        add_action('wp_ajax_cmp_process_payment', array($this, 'ajax_process_payment'));
        add_action('wp_ajax_nopriv_cmp_process_payment', array($this, 'ajax_process_payment'));
        
        add_action('wp_ajax_cmp_download_product', array($this, 'ajax_download_product'));
        add_action('wp_ajax_nopriv_cmp_download_product', array($this, 'ajax_download_product'));
        
        // Payment gateways
        add_filter('custom_marketplace_payment_gateways', array($this, 'register_stripe_gateway'));
        
        /**
         * Action hook fired after payment manager is initialized
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_payment_manager_initialized');
    }
    
    /**
     * Register order post type for tracking
     */
    public function register_order_post_type() {
        $args = array(
            'labels' => array(
                'name' => __('Orders', 'custom-marketplace'),
                'singular_name' => __('Order', 'custom-marketplace'),
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => 'edit.php?post_type=marketplace_product',
            'capability_type' => 'post',
            'hierarchical' => false,
            'supports' => array('title'),
        );
        
        register_post_type('cmp_order', $args);
    }
    
    /**
     * Register Stripe payment gateway
     * 
     * @param array $gateways
     * @return array
     */
    public function register_stripe_gateway($gateways) {
        $gateways['stripe'] = array(
            'id' => 'stripe',
            'title' => __('Credit Card (Stripe)', 'custom-marketplace'),
            'description' => __('Pay securely with credit card', 'custom-marketplace'),
            'enabled' => get_option('cmp_stripe_enabled', false),
            'public_key' => get_option('cmp_stripe_public_key', ''),
            'secret_key' => get_option('cmp_stripe_secret_key', ''),
        );
        
        return $gateways;
    }
    
    /**
     * Get available payment gateways
     * 
     * @return array
     */
    public function get_payment_gateways() {
        $gateways = array(
            'stripe' => array(
                'id' => 'stripe',
                'title' => __('Credit Card (Stripe)', 'custom-marketplace'),
                'description' => __('Pay securely with credit card', 'custom-marketplace'),
                'enabled' => get_option('cmp_stripe_enabled', false),
            ),
        );
        
        /**
         * Filter to modify available payment gateways
         * 
         * @since 1.0.0
         * @param array $gateways
         */
        return apply_filters('custom_marketplace_payment_gateways', $gateways);
    }
    
    /**
     * Create a new order
     * 
     * @param array $data
     * @return int|WP_Error
     */
    public function create_order($data) {
        global $wpdb;
        
        $user_id = isset($data['user_id']) ? $data['user_id'] : get_current_user_id();
        
        if (!$user_id) {
            return new WP_Error('no_user', __('User ID required', 'custom-marketplace'));
        }
        
        $product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
        
        if (!$product_id) {
            return new WP_Error('no_product', __('Product ID required', 'custom-marketplace'));
        }
        
        $product = get_post($product_id);
        
        if (!$product || $product->post_type !== 'marketplace_product') {
            return new WP_Error('invalid_product', __('Invalid product', 'custom-marketplace'));
        }
        
        $price = get_post_meta($product_id, '_cmp_price', true);
        $amount = isset($data['amount']) ? floatval($data['amount']) : floatval($price);
        
        // Calculate commission
        $commission_rate = get_option('cmp_commission_rate', 20);
        $commission = ($amount * $commission_rate) / 100;
        $net_amount = $amount - $commission;
        
        // Insert order
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $result = $wpdb->insert($orders_table, array(
            'user_id' => $user_id,
            'product_id' => $product_id,
            'status' => 'pending',
            'amount' => $amount,
            'payment_method' => isset($data['payment_method']) ? $data['payment_method'] : '',
            'order_date' => current_time('mysql'),
        ));
        
        if ($result === false) {
            return new WP_Error('order_failed', __('Failed to create order', 'custom-marketplace'));
        }
        
        $order_id = $wpdb->insert_id;
        
        // Create earnings record for seller
        $seller_id = $product->post_author;
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        
        $wpdb->insert($earnings_table, array(
            'seller_id' => $seller_id,
            'order_id' => $order_id,
            'amount' => $amount,
            'commission' => $commission,
            'net_amount' => $net_amount,
            'status' => 'pending',
            'created_at' => current_time('mysql'),
        ));
        
        /**
         * Action hook fired after creating an order
         * 
         * @since 1.0.0
         * @param int $order_id
         * @param array $data
         */
        do_action('custom_marketplace_order_created', $order_id, $data);
        
        return $order_id;
    }
    
    /**
     * Process payment
     * 
     * @param int $order_id
     * @param string $payment_method
     * @param array $payment_data
     * @return bool|WP_Error
     */
    public function process_payment($order_id, $payment_method, $payment_data = array()) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$orders_table} WHERE id = %d",
            $order_id
        ));
        
        if (!$order) {
            return new WP_Error('invalid_order', __('Invalid order', 'custom-marketplace'));
        }
        
        if ($order->status !== 'pending') {
            return new WP_Error('order_not_pending', __('Order is not pending', 'custom-marketplace'));
        }
        
        /**
         * Filter to process payment through specific gateway
         * 
         * @since 1.0.0
         * @param bool|WP_Error $result
         * @param int $order_id
         * @param string $payment_method
         * @param array $payment_data
         */
        $result = apply_filters('custom_marketplace_process_payment_' . $payment_method, false, $order_id, $payment_data);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        if ($result) {
            // Update order status
            $wpdb->update($orders_table, array(
                'status' => 'completed',
                'transaction_id' => isset($payment_data['transaction_id']) ? $payment_data['transaction_id'] : '',
            ), array('id' => $order_id));
            
            // Update earnings status
            $earnings_table = $wpdb->prefix . 'marketplace_earnings';
            $wpdb->update($earnings_table, array(
                'status' => 'completed',
            ), array('order_id' => $order_id));
            
            /**
             * Action hook fired after successful payment
             * 
             * @since 1.0.0
             * @param int $order_id
             * @param string $payment_method
             */
            do_action('custom_marketplace_payment_completed', $order_id, $payment_method);
            
            return true;
        }
        
        return new WP_Error('payment_failed', __('Payment processing failed', 'custom-marketplace'));
    }
    
    /**
     * AJAX create order handler
     */
    public function ajax_create_order() {
        check_ajax_referer('cmp_checkout_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to purchase', 'custom-marketplace')));
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(array('message' => __('Product ID required', 'custom-marketplace')));
        }
        
        $order_id = $this->create_order(array(
            'product_id' => $product_id,
            'user_id' => get_current_user_id(),
        ));
        
        if (is_wp_error($order_id)) {
            wp_send_json_error(array('message' => $order_id->get_error_message()));
        }
        
        wp_send_json_success(array(
            'order_id' => $order_id,
            'message' => __('Order created successfully', 'custom-marketplace'),
        ));
    }
    
    /**
     * AJAX process payment handler
     */
    public function ajax_process_payment() {
        check_ajax_referer('cmp_payment_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to make a payment', 'custom-marketplace')));
        }
        
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
        
        if (!$order_id) {
            wp_send_json_error(array('message' => __('Order ID required', 'custom-marketplace')));
        }
        
        if (!$payment_method) {
            wp_send_json_error(array('message' => __('Payment method required', 'custom-marketplace')));
        }
        
        $result = $this->process_payment($order_id, $payment_method, $_POST);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => __('Payment completed successfully', 'custom-marketplace'),
        ));
    }
    
    /**
     * Download product
     * 
     * @param int $order_id
     * @return string|WP_Error
     */
    public function download_product($order_id) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        // Verify ownership
        if (!Validator::owns_order(get_current_user_id(), $order_id)) {
            return new WP_Error('unauthorized', __('You do not have permission to download this product', 'custom-marketplace'));
        }
        
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$orders_table} WHERE id = %d",
            $order_id
        ));
        
        if (!$order || $order->status !== 'completed') {
            return new WP_Error('invalid_order', __('Invalid or incomplete order', 'custom-marketplace'));
        }
        
        $product_id = $order->product_id;
        $file_url = get_post_meta($product_id, '_cmp_file_url', true);
        
        if (!$file_url) {
            return new WP_Error('no_file', __('No file available for this product', 'custom-marketplace'));
        }
        
        // Check download limit
        $download_limit = get_post_meta($product_id, '_cmp_download_limit', true);
        
        if ($download_limit > 0 && $order->download_count >= $download_limit) {
            return new WP_Error('limit_reached', __('Download limit reached', 'custom-marketplace'));
        }
        
        // Increment download count
        $wpdb->query($wpdb->prepare(
            "UPDATE {$orders_table} SET download_count = download_count + 1 WHERE id = %d",
            $order_id
        ));
        
        /**
         * Action hook fired when product is downloaded
         * 
         * @since 1.0.0
         * @param int $order_id
         * @param int $product_id
         */
        do_action('custom_marketplace_product_downloaded', $order_id, $product_id);
        
        return $file_url;
    }
    
    /**
     * AJAX download product handler
     */
    public function ajax_download_product() {
        check_ajax_referer('cmp_download_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to download', 'custom-marketplace')));
        }
        
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        if (!$order_id) {
            wp_send_json_error(array('message' => __('Order ID required', 'custom-marketplace')));
        }
        
        $file_url = $this->download_product($order_id);
        
        if (is_wp_error($file_url)) {
            wp_send_json_error(array('message' => $file_url->get_error_message()));
        }
        
        wp_send_json_success(array(
            'download_url' => $file_url,
            'message' => __('Download ready', 'custom-marketplace'),
        ));
    }
    
    /**
     * Get user orders
     * 
     * @param int $user_id
     * @return array
     */
    public function get_user_orders($user_id) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$orders_table} WHERE user_id = %d ORDER BY order_date DESC",
            $user_id
        ));
        
        $result = array();
        
        foreach ($orders as $order) {
            $product = get_post($order->product_id);
            
            $result[] = array(
                'order_id' => $order->id,
                'product_id' => $order->product_id,
                'product_title' => $product ? $product->post_title : '',
                'amount' => $order->amount,
                'status' => $order->status,
                'order_date' => $order->order_date,
                'download_count' => $order->download_count,
            );
        }
        
        return $result;
    }
    
    /**
     * Get seller sales
     * 
     * @param int $seller_id
     * @return array
     */
    public function get_seller_sales($seller_id) {
        global $wpdb;
        
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $sales = $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, o.product_id, o.order_date
            FROM {$earnings_table} e
            JOIN {$orders_table} o ON e.order_id = o.id
            WHERE e.seller_id = %d
            ORDER BY o.order_date DESC",
            $seller_id
        ));
        
        return $sales;
    }
}
