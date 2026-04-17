<?php
/**
 * Review Manager Module - Handles product ratings and reviews
 * 
 * @package CustomMarketplace\Modules\Reviews
 * @since 1.0.0
 */

namespace CustomMarketplace\Modules\Reviews;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

class Review_Manager {
    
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
        add_action('wp_ajax_cmp_submit_review', array($this, 'ajax_submit_review'));
        add_action('wp_ajax_nopriv_cmp_submit_review', array($this, 'ajax_submit_review'));
        
        add_filter('custom_marketplace_product_rating_average', array($this, 'get_rating_average'), 10, 2);
        
        do_action('custom_marketplace_review_manager_initialized');
    }
    
    public function submit_review($product_id, $rating, $review_text, $user_id = null) {
        if (!get_option('cmp_enable_reviews', true)) {
            return new WP_Error('reviews_disabled', __('Reviews are disabled', 'custom-marketplace'));
        }
        
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return new WP_Error('login_required', __('You must be logged in to leave a review', 'custom-marketplace'));
        }
        
        if ($rating < 1 || $rating > 5) {
            return new WP_Error('invalid_rating', __('Rating must be between 1 and 5', 'custom-marketplace'));
        }
        
        // Check if user purchased the product
        global $wpdb;
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $has_purchased = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$orders_table} WHERE user_id = %d AND product_id = %d AND status = 'completed'",
            $user_id,
            $product_id
        ));
        
        if (!$has_purchased) {
            return new WP_Error('purchase_required', __('You must purchase this product to leave a review', 'custom-marketplace'));
        }
        
        // Check for existing review
        $existing = $this->get_user_review($product_id, $user_id);
        
        if ($existing) {
            return new WP_Error('duplicate_review', __('You have already reviewed this product', 'custom-marketplace'));
        }
        
        $comment_data = array(
            'comment_post_ID' => $product_id,
            'comment_author' => get_userdata($user_id)->display_name,
            'comment_author_email' => get_userdata($user_id)->user_email,
            'comment_content' => wp_kses($review_text, array()),
            'comment_type' => 'review',
            'comment_parent' => 0,
            'user_id' => $user_id,
            'comment_approved' => 1,
        );
        
        $comment_id = wp_insert_comment($comment_data);
        
        if ($comment_id) {
            update_comment_meta($comment_id, '_cmp_rating', intval($rating));
            
            do_action('custom_marketplace_review_submitted', $comment_id, $product_id, $user_id);
            
            return $comment_id;
        }
        
        return new WP_Error('review_failed', __('Failed to submit review', 'custom-marketplace'));
    }
    
    public function ajax_submit_review() {
        check_ajax_referer('cmp_review_nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $review_text = isset($_POST['review_text']) ? $_POST['review_text'] : '';
        
        if (!$product_id || !$rating || empty($review_text)) {
            wp_send_json_error(array('message' => __('All fields are required', 'custom-marketplace')));
        }
        
        $result = $this->submit_review($product_id, $rating, $review_text);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('Review submitted successfully', 'custom-marketplace')));
    }
    
    public function get_user_review($product_id, $user_id) {
        $comments = get_comments(array(
            'post_id' => $product_id,
            'user_id' => $user_id,
            'type' => 'review',
            'number' => 1,
        ));
        
        return !empty($comments) ? $comments[0] : false;
    }
    
    public function get_product_reviews($product_id, $limit = 10) {
        $comments = get_comments(array(
            'post_id' => $product_id,
            'type' => 'review',
            'status' => 'approve',
            'number' => $limit,
        ));
        
        $reviews = array();
        
        foreach ($comments as $comment) {
            $reviews[] = array(
                'id' => $comment->comment_ID,
                'author' => $comment->comment_author,
                'content' => $comment->comment_content,
                'rating' => get_comment_meta($comment->comment_ID, '_cmp_rating', true),
                'date' => $comment->comment_date,
                'avatar' => get_avatar_url($comment->user_id),
            );
        }
        
        return $reviews;
    }
    
    public function get_rating_average($average, $product_id) {
        global $wpdb;
        
        $comments_table = $wpdb->comments;
        $meta_table = $wpdb->commentmeta;
        
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT AVG(m.meta_value) as avg_rating, COUNT(*) as count
            FROM {$comments_table} c
            JOIN {$meta_table} m ON c.comment_ID = m.comment_id
            WHERE c.comment_post_ID = %d AND c.comment_type = 'review' AND c.comment_approved = 1 AND m.meta_key = '_cmp_rating'",
            $product_id
        ));
        
        if ($result && $result->count > 0) {
            return round(floatval($result->avg_rating), 2);
        }
        
        return 0;
    }
    
    public function get_rating_count($product_id) {
        global $wpdb;
        
        $comments_table = $wpdb->comments;
        $meta_table = $wpdb->commentmeta;
        
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$comments_table} c
            JOIN {$meta_table} m ON c.comment_ID = m.comment_id
            WHERE c.comment_post_ID = %d AND c.comment_type = 'review' AND c.comment_approved = 1 AND m.meta_key = '_cmp_rating'",
            $product_id
        )));
    }
}
