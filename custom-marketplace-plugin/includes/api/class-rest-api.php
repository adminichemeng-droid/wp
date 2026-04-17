<?php
/**
 * REST API Class - Custom REST API endpoints
 * 
 * @package CustomMarketplace\API
 * @since 1.0.0
 */

namespace CustomMarketplace\API;

use CustomMarketplace\Helpers\Helper;
use CustomMarketplace\Modules\Products\Product_Manager;
use CustomMarketplace\Modules\Users\User_Manager;
use CustomMarketplace\Modules\Payments\Payment_Manager;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

class REST_API {
    
    private static $instance = null;
    private $namespace = 'custom-marketplace/v1';
    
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
        add_action('rest_api_init', array($this, 'register_routes'));
        
        do_action('custom_marketplace_rest_api_initialized');
    }
    
    public function register_routes() {
        // Products endpoints
        register_rest_route($this->namespace, '/products', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_products'),
            'permission_callback' => '__return_true',
        ));
        
        register_rest_route($this->namespace, '/products/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_product'),
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array('required' => true, 'type' => 'integer'),
            ),
        ));
        
        register_rest_route($this->namespace, '/products', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_product'),
            'permission_callback' => array($this, 'check_seller_permission'),
        ));
        
        register_rest_route($this->namespace, '/products/(?P<id>\d+)', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_product'),
            'permission_callback' => array($this, 'check_product_owner'),
            'args' => array(
                'id' => array('required' => true, 'type' => 'integer'),
            ),
        ));
        
        register_rest_route($this->namespace, '/products/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'delete_product'),
            'permission_callback' => array($this, 'check_product_owner'),
            'args' => array(
                'id' => array('required' => true, 'type' => 'integer'),
            ),
        ));
        
        // User endpoints
        register_rest_route($this->namespace, '/user/profile', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_profile'),
            'permission_callback' => array($this, 'check_logged_in'),
        ));
        
        register_rest_route($this->namespace, '/user/profile', array(
            'methods' => 'PUT',
            'callback' => array($this, 'update_profile'),
            'permission_callback' => array($this, 'check_logged_in'),
        ));
        
        // Orders endpoints
        register_rest_route($this->namespace, '/orders', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_orders'),
            'permission_callback' => array($this, 'check_logged_in'),
        ));
        
        register_rest_route($this->namespace, '/orders', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_order'),
            'permission_callback' => array($this, 'check_logged_in'),
        ));
        
        // Analytics endpoints
        register_rest_route($this->namespace, '/analytics/seller', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_seller_analytics'),
            'permission_callback' => array($this, 'check_seller_permission'),
        ));
        
        // Reviews endpoints
        register_rest_route($this->namespace, '/products/(?P<product_id>\d+)/reviews', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_product_reviews'),
            'permission_callback' => '__return_true',
            'args' => array(
                'product_id' => array('required' => true, 'type' => 'integer'),
            ),
        ));
        
        register_rest_route($this->namespace, '/reviews', array(
            'methods' => 'POST',
            'callback' => array($this, 'submit_review'),
            'permission_callback' => array($this, 'check_logged_in'),
        ));
    }
    
    public function get_products(WP_REST_Request $request) {
        $product_manager = Product_Manager::get_instance();
        
        $args = array(
            'paged' => $request->get_param('page') ?? 1,
            'posts_per_page' => $request->get_param('per_page') ?? 12,
            'category' => $request->get_param('category'),
            'min_price' => $request->get_param('min_price'),
            'max_price' => $request->get_param('max_price'),
            'featured' => $request->get_param('featured'),
            'search' => $request->get_param('search'),
            'orderby' => $request->get_param('orderby') ?? 'date',
            'order' => $request->get_param('order') ?? 'DESC',
        );
        
        $result = $product_manager->get_products($args);
        
        return new WP_REST_Response($result, 200);
    }
    
    public function get_product(WP_REST_Request $request) {
        $product_id = $request->get_param('id');
        $product_manager = Product_Manager::get_instance();
        
        $product = $product_manager->get_product($product_id);
        
        if (!$product) {
            return new WP_Error('not_found', __('Product not found', 'custom-marketplace'), array('status' => 404));
        }
        
        return new WP_REST_Response($product, 200);
    }
    
    public function create_product(WP_REST_Request $request) {
        $product_manager = Product_Manager::get_instance();
        
        $data = array(
            'title' => $request->get_param('title'),
            'description' => $request->get_param('description'),
            'price' => $request->get_param('price'),
            'categories' => $request->get_param('categories'),
            'tags' => $request->get_param('tags'),
            'version' => $request->get_param('version'),
            'preview_link' => $request->get_param('preview_link'),
            'status' => $request->get_param('status') ?? 'pending',
        );
        
        $product_id = $product_manager->create_product($data);
        
        if (is_wp_error($product_id)) {
            return new WP_Error('creation_failed', $product_id->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('id' => $product_id, 'message' => __('Product created successfully', 'custom-marketplace')), 201);
    }
    
    public function update_product(WP_REST_Request $request) {
        $product_id = $request->get_param('id');
        $product_manager = Product_Manager::get_instance();
        
        $data = array(
            'title' => $request->get_param('title'),
            'description' => $request->get_param('description'),
            'price' => $request->get_param('price'),
            'categories' => $request->get_param('categories'),
            'tags' => $request->get_param('tags'),
            'version' => $request->get_param('version'),
            'preview_link' => $request->get_param('preview_link'),
        );
        
        $result = $product_manager->update_product($product_id, $data);
        
        if (is_wp_error($result)) {
            return new WP_Error('update_failed', $result->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('message' => __('Product updated successfully', 'custom-marketplace')), 200);
    }
    
    public function delete_product(WP_REST_Request $request) {
        $product_id = $request->get_param('id');
        $product_manager = Product_Manager::get_instance();
        
        $result = $product_manager->delete_product($product_id);
        
        if (is_wp_error($result)) {
            return new WP_Error('delete_failed', $result->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('message' => __('Product deleted successfully', 'custom-marketplace')), 200);
    }
    
    public function get_user_profile(WP_REST_Request $request) {
        $user_manager = User_Manager::get_instance();
        $profile = $user_manager->get_user_profile(get_current_user_id());
        
        return new WP_REST_Response($profile, 200);
    }
    
    public function update_profile(WP_REST_Request $request) {
        $user_manager = User_Manager::get_instance();
        
        $data = array(
            'display_name' => $request->get_param('display_name'),
            'first_name' => $request->get_param('first_name'),
            'last_name' => $request->get_param('last_name'),
            'bio' => $request->get_param('bio'),
            'website' => $request->get_param('website'),
            'company' => $request->get_param('company'),
            'skills' => $request->get_param('skills'),
        );
        
        $result = $user_manager->update_profile(get_current_user_id(), $data);
        
        if (is_wp_error($result)) {
            return new WP_Error('update_failed', $result->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('message' => __('Profile updated successfully', 'custom-marketplace')), 200);
    }
    
    public function get_user_orders(WP_REST_Request $request) {
        $payment_manager = Payment_Manager::get_instance();
        $orders = $payment_manager->get_user_orders(get_current_user_id());
        
        return new WP_REST_Response($orders, 200);
    }
    
    public function create_order(WP_REST_Request $request) {
        $payment_manager = Payment_Manager::get_instance();
        
        $data = array(
            'product_id' => $request->get_param('product_id'),
            'user_id' => get_current_user_id(),
        );
        
        $order_id = $payment_manager->create_order($data);
        
        if (is_wp_error($order_id)) {
            return new WP_Error('creation_failed', $order_id->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('order_id' => $order_id), 201);
    }
    
    public function get_seller_analytics(WP_REST_Request $request) {
        $analytics_module = \CustomMarketplace\Modules\Analytics\Analytics_Manager::get_instance();
        $days = $request->get_param('days') ?? 30;
        
        $stats = $analytics_module->get_seller_stats(get_current_user_id(), $days);
        
        return new WP_REST_Response($stats, 200);
    }
    
    public function get_product_reviews(WP_REST_Request $request) {
        $product_id = $request->get_param('product_id');
        $limit = $request->get_param('limit') ?? 10;
        
        $review_manager = \CustomMarketplace\Modules\Reviews\Review_Manager::get_instance();
        $reviews = $review_manager->get_product_reviews($product_id, $limit);
        
        return new WP_REST_Response($reviews, 200);
    }
    
    public function submit_review(WP_REST_Request $request) {
        $review_manager = \CustomMarketplace\Modules\Reviews\Review_Manager::get_instance();
        
        $product_id = $request->get_param('product_id');
        $rating = $request->get_param('rating');
        $review_text = $request->get_param('review_text');
        
        $result = $review_manager->submit_review($product_id, $rating, $review_text);
        
        if (is_wp_error($result)) {
            return new WP_Error('submission_failed', $result->get_error_message(), array('status' => 400));
        }
        
        return new WP_REST_Response(array('review_id' => $result, 'message' => __('Review submitted successfully', 'custom-marketplace')), 201);
    }
    
    public function check_logged_in() {
        return is_user_logged_in();
    }
    
    public function check_seller_permission() {
        return is_user_logged_in() && Helper::is_seller();
    }
    
    public function check_product_owner(WP_REST_Request $request) {
        if (!is_user_logged_in()) {
            return false;
        }
        
        $product_id = $request->get_param('id');
        return \CustomMarketplace\Helpers\Validator::owns_product(get_current_user_id(), $product_id);
    }
}
