<?php
/**
 * Validator Class - Data validation utilities
 * 
 * @package CustomMarketplace\Helpers
 * @since 1.0.0
 */

namespace CustomMarketplace\Helpers;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

class Validator {
    
    /**
     * Validate email
     * 
     * @param string $email
     * @return bool
     */
    public static function is_email($email) {
        return is_email($email) !== false;
    }
    
    /**
     * Validate URL
     * 
     * @param string $url
     * @return bool
     */
    public static function is_url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Validate number
     * 
     * @param mixed $value
     * @return bool
     */
    public static function is_number($value) {
        return is_numeric($value);
    }
    
    /**
     * Validate positive number
     * 
     * @param mixed $value
     * @return bool
     */
    public static function is_positive_number($value) {
        return self::is_number($value) && $value > 0;
    }
    
    /**
     * Validate price
     * 
     * @param mixed $value
     * @return bool
     */
    public static function is_price($value) {
        return self::is_positive_number($value) || $value == 0;
    }
    
    /**
     * Validate file extension
     * 
     * @param string $filename
     * @param array $allowed_extensions
     * @return bool
     */
    public static function is_allowed_file_extension($filename, $allowed_extensions = array()) {
        if (empty($allowed_extensions)) {
            $allowed_extensions = explode(',', get_option('cmp_file_types', 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar'));
        }
        
        $extension = Helper::get_file_extension($filename);
        
        return in_array($extension, $allowed_extensions);
    }
    
    /**
     * Validate file size
     * 
     * @param int $size Size in bytes
     * @param int $max_size Max size in MB
     * @return bool
     */
    public static function is_valid_file_size($size, $max_size = null) {
        if ($max_size === null) {
            $max_size = get_option('cmp_max_file_size', 50);
        }
        
        $max_bytes = $max_size * 1024 * 1024;
        
        return $size <= $max_bytes;
    }
    
    /**
     * Validate required field
     * 
     * @param mixed $value
     * @return bool
     */
    public static function is_required($value) {
        return !empty($value) || $value === 0 || $value === '0';
    }
    
    /**
     * Validate minimum length
     * 
     * @param string $value
     * @param int $min_length
     * @return bool
     */
    public static function is_min_length($value, $min_length) {
        return strlen($value) >= $min_length;
    }
    
    /**
     * Validate maximum length
     * 
     * @param string $value
     * @param int $max_length
     * @return bool
     */
    public static function is_max_length($value, $max_length) {
        return strlen($value) <= $max_length;
    }
    
    /**
     * Validate user role
     * 
     * @param string $role
     * @return bool
     */
    public static function is_valid_role($role) {
        $valid_roles = array('seller', 'buyer', 'customer');
        
        return in_array($role, $valid_roles);
    }
    
    /**
     * Validate product data
     * 
     * @param array $data
     * @return bool|WP_Error
     */
    public static function validate_product_data($data) {
        $errors = new WP_Error();
        
        // Validate title
        if (empty($data['title'])) {
            $errors->add('empty_title', __('Product title is required', 'custom-marketplace'));
        } elseif (!self::is_min_length($data['title'], 3)) {
            $errors->add('short_title', __('Product title must be at least 3 characters', 'custom-marketplace'));
        }
        
        // Validate description
        if (empty($data['description'])) {
            $errors->add('empty_description', __('Product description is required', 'custom-marketplace'));
        }
        
        // Validate price
        if (!isset($data['price']) || !self::is_price($data['price'])) {
            $errors->add('invalid_price', __('Invalid price', 'custom-marketplace'));
        }
        
        // Validate file
        if (!empty($data['file_url'])) {
            if (!self::is_url($data['file_url'])) {
                $errors->add('invalid_file_url', __('Invalid file URL', 'custom-marketplace'));
            }
        }
        
        /**
         * Filter to add custom product validation errors
         * 
         * @since 1.0.0
         * @param WP_Error $errors
         * @param array $data
         */
        $errors = apply_filters('custom_marketplace_validate_product_errors', $errors, $data);
        
        if ($errors->has_errors()) {
            return $errors;
        }
        
        return true;
    }
    
    /**
     * Validate user registration data
     * 
     * @param array $data
     * @return bool|WP_Error
     */
    public static function validate_registration_data($data) {
        $errors = new WP_Error();
        
        // Validate username
        if (empty($data['username'])) {
            $errors->add('empty_username', __('Username is required', 'custom-marketplace'));
        }
        
        // Validate email
        if (empty($data['email'])) {
            $errors->add('empty_email', __('Email is required', 'custom-marketplace'));
        } elseif (!self::is_email($data['email'])) {
            $errors->add('invalid_email', __('Invalid email address', 'custom-marketplace'));
        } elseif (email_exists($data['email'])) {
            $errors->add('email_exists', __('Email already exists', 'custom-marketplace'));
        }
        
        // Validate password
        if (empty($data['password'])) {
            $errors->add('empty_password', __('Password is required', 'custom-marketplace'));
        } elseif (!self::is_min_length($data['password'], 6)) {
            $errors->add('short_password', __('Password must be at least 6 characters', 'custom-marketplace'));
        }
        
        // Validate role
        if (!empty($data['role']) && !self::is_valid_role($data['role'])) {
            $errors->add('invalid_role', __('Invalid role', 'custom-marketplace'));
        }
        
        /**
         * Filter to add custom registration validation errors
         * 
         * @since 1.0.0
         * @param WP_Error $errors
         * @param array $data
         */
        $errors = apply_filters('custom_marketplace_validate_registration_errors', $errors, $data);
        
        if ($errors->has_errors()) {
            return $errors;
        }
        
        return true;
    }
    
    /**
     * Validate nonce
     * 
     * @param string $nonce
     * @param string $action
     * @return bool
     */
    public static function verify_nonce($nonce, $action) {
        return wp_verify_nonce($nonce, $action);
    }
    
    /**
     * Validate user capability
     * 
     * @param int $user_id
     * @param string $capability
     * @return bool
     */
    public static function has_capability($user_id, $capability) {
        return user_can($user_id, $capability);
    }
    
    /**
     * Validate purchase ownership
     * 
     * @param int $user_id
     * @param int $order_id
     * @return bool
     */
    public static function owns_order($user_id, $order_id) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $order_user_id = $wpdb->get_var($wpdb->prepare(
            "SELECT user_id FROM {$orders_table} WHERE id = %d",
            $order_id
        ));
        
        return $order_user_id == $user_id;
    }
    
    /**
     * Validate product ownership
     * 
     * @param int $user_id
     * @param int $product_id
     * @return bool
     */
    public static function owns_product($user_id, $product_id) {
        return get_post_field('post_author', $product_id) == $user_id;
    }
}
