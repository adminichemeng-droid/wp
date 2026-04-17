<?php
/**
 * Helper Class - General utility functions
 * 
 * @package CustomMarketplace\Helpers
 * @since 1.0.0
 */

namespace CustomMarketplace\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

class Helper {
    
    /**
     * Get plugin version
     * 
     * @return string
     */
    public static function get_version() {
        return CUSTOM_MARKETPLACE_VERSION;
    }
    
    /**
     * Get plugin directory URL
     * 
     * @param string $path Optional path to append
     * @return string
     */
    public static function get_plugin_url($path = '') {
        return CUSTOM_MARKETPLACE_PLUGIN_URL . ltrim($path, '/');
    }
    
    /**
     * Get plugin directory path
     * 
     * @param string $path Optional path to append
     * @return string
     */
    public static function get_plugin_dir($path = '') {
        return CUSTOM_MARKETPLACE_PLUGIN_DIR . ltrim($path, '/');
    }
    
    /**
     * Format price
     * 
     * @param float $price
     * @return string
     */
    public static function format_price($price) {
        $currency = get_option('cmp_currency', 'USD');
        $symbol = self::get_currency_symbol($currency);
        
        /**
         * Filter to modify formatted price
         * 
         * @since 1.0.0
         * @param string $formatted_price
         * @param float $price
         * @param string $currency
         */
        return apply_filters('custom_marketplace_formatted_price', $symbol . number_format($price, 2), $price, $currency);
    }
    
    /**
     * Get currency symbol
     * 
     * @param string $currency
     * @return string
     */
    public static function get_currency_symbol($currency) {
        $symbols = array(
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            'AUD' => 'A$',
            'CAD' => 'C$',
            'INR' => '₹',
        );
        
        return isset($symbols[$currency]) ? $symbols[$currency] : $currency . ' ';
    }
    
    /**
     * Get user role
     * 
     * @param int $user_id
     * @return string|false
     */
    public static function get_user_role($user_id) {
        $user = get_userdata($user_id);
        
        if (!$user) {
            return false;
        }
        
        $roles = $user->roles;
        
        if (in_array('seller', $roles)) {
            return 'seller';
        } elseif (in_array('buyer', $roles)) {
            return 'buyer';
        }
        
        return 'customer';
    }
    
    /**
     * Check if user is seller
     * 
     * @param int $user_id
     * @return bool
     */
    public static function is_seller($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }
        
        return self::get_user_role($user_id) === 'seller';
    }
    
    /**
     * Check if user is buyer
     * 
     * @param int $user_id
     * @return bool
     */
    public static function is_buyer($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }
        
        return self::get_user_role($user_id) === 'buyer';
    }
    
    /**
     * Get dashboard URL
     * 
     * @param string $type Type of dashboard (seller or buyer)
     * @return string
     */
    public static function get_dashboard_url($type = 'seller') {
        $page_id = get_option('cmp_' . $type . '_dashboard_page');
        
        if ($page_id) {
            return get_permalink($page_id);
        }
        
        return home_url('/dashboard/' . $type);
    }
    
    /**
     * Get product URL
     * 
     * @param int $product_id
     * @return string
     */
    public static function get_product_url($product_id) {
        return get_permalink($product_id);
    }
    
    /**
     * Generate unique token
     * 
     * @param int $length
     * @return string
     */
    public static function generate_token($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Get file extension
     * 
     * @param string $filename
     * @return string
     */
    public static function get_file_extension($filename) {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }
    
    /**
     * Get human readable file size
     * 
     * @param int $bytes
     * @return string
     */
    public static function format_file_size($bytes) {
        $units = array('B', 'KB', 'MB', 'GB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * Time ago format
     * 
     * @param string $datetime
     * @return string
     */
    public static function time_ago($datetime) {
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;
        
        if ($diff < 60) {
            return sprintf(__('%d seconds ago', 'custom-marketplace'), $diff);
        } elseif ($diff < 3600) {
            return sprintf(__('%d minutes ago', 'custom-marketplace'), floor($diff / 60));
        } elseif ($diff < 86400) {
            return sprintf(__('%d hours ago', 'custom-marketplace'), floor($diff / 3600));
        } elseif ($diff < 604800) {
            return sprintf(__('%d days ago', 'custom-marketplace'), floor($diff / 86400));
        } else {
            return date_i18n(get_option('date_format'), $timestamp);
        }
    }
    
    /**
     * Include template file
     * 
     * @param string $template_name
     * @param array $args
     * @param string $template_path
     * @param string $default_path
     */
    public static function get_template_part($template_name, $args = array(), $template_path = '', $default_path = '') {
        if (!empty($args) && is_array($args)) {
            extract($args);
        }
        
        $located = self::locate_template($template_name, $template_path, $default_path);
        
        if (!file_exists($located)) {
            /* translators: %s template name */
            _doing_it_wrong(__FUNCTION__, sprintf(__('Template %s not found', 'custom-marketplace'), $template_name), '1.0.0');
            return;
        }
        
        /**
         * Action hook fired before including a template
         * 
         * @since 1.0.0
         * @param string $template_name
         * @param string $located
         * @param array $args
         */
        do_action('custom_marketplace_before_template_part', $template_name, $located, $args);
        
        include($located);
        
        /**
         * Action hook fired after including a template
         * 
         * @since 1.0.0
         * @param string $template_name
         * @param string $located
         * @param array $args
         */
        do_action('custom_marketplace_after_template_part', $template_name, $located, $args);
    }
    
    /**
     * Locate template file
     * 
     * @param string $template_name
     * @param string $template_path
     * @param string $default_path
     * @return string
     */
    public static function locate_template($template_name, $template_path = '', $default_path = '') {
        if (!$template_path) {
            $template_path = 'custom-marketplace/';
        }
        
        if (!$default_path) {
            $default_path = CUSTOM_MARKETPLACE_PLUGIN_DIR . 'includes/templates/';
        }
        
        // Look within passed path within the theme
        $template = locate_template(array(
            trailingslashit($template_path) . $template_name,
            $template_name
        ));
        
        // Get default template
        if (!$template && file_exists($default_path . $template_name)) {
            $template = $default_path . $template_name;
        }
        
        /**
         * Filter to modify located template
         * 
         * @since 1.0.0
         * @param string $template
         * @param string $template_name
         * @param string $template_path
         * @param string $default_path
         */
        return apply_filters('custom_marketplace_located_template', $template, $template_name, $template_path, $default_path);
    }
}
