<?php
/**
 * Sanitizer Class - Data sanitization utilities
 * 
 * @package CustomMarketplace\Helpers
 * @since 1.0.0
 */

namespace CustomMarketplace\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

class Sanitizer {
    
    /**
     * Sanitize text field
     * 
     * @param string $value
     * @return string
     */
    public static function sanitize_text($value) {
        return sanitize_text_field($value);
    }
    
    /**
     * Sanitize textarea
     * 
     * @param string $value
     * @return string
     */
    public static function sanitize_textarea($value) {
        return sanitize_textarea_field($value);
    }
    
    /**
     * Sanitize email
     * 
     * @param string $value
     * @return string
     */
    public static function sanitize_email($value) {
        return sanitize_email($value);
    }
    
    /**
     * Sanitize URL
     * 
     * @param string $value
     * @return string
     */
    public static function sanitize_url($value) {
        return esc_url_raw($value);
    }
    
    /**
     * Sanitize number
     * 
     * @param mixed $value
     * @return float|int
     */
    public static function sanitize_number($value) {
        return floatval($value);
    }
    
    /**
     * Sanitize integer
     * 
     * @param mixed $value
     * @return int
     */
    public static function sanitize_integer($value) {
        return intval($value);
    }
    
    /**
     * Sanitize price
     * 
     * @param mixed $value
     * @return float
     */
    public static function sanitize_price($value) {
        $price = floatval($value);
        
        /**
         * Filter to modify sanitized price
         * 
         * @since 1.0.0
         * @param float $price
         * @param mixed $original_value
         */
        return apply_filters('custom_marketplace_sanitize_price', max(0, $price), $value);
    }
    
    /**
     * Sanitize file name
     * 
     * @param string $filename
     * @return string
     */
    public static function sanitize_filename($filename) {
        return sanitize_file_name($filename);
    }
    
    /**
     * Sanitize file path
     * 
     * @param string $path
     * @return string
     */
    public static function sanitize_file_path($path) {
        return esc_url_raw($path);
    }
    
    /**
     * Sanitize array of values
     * 
     * @param array $data
     * @param array $allowed_fields
     * @return array
     */
    public static function sanitize_array($data, $allowed_fields = array()) {
        if (!is_array($data)) {
            return array();
        }
        
        $sanitized = array();
        
        foreach ($data as $key => $value) {
            // Skip if not in allowed fields
            if (!empty($allowed_fields) && !in_array($key, $allowed_fields)) {
                continue;
            }
            
            if (is_array($value)) {
                $sanitized[$key] = self::sanitize_array($value);
            } elseif (is_numeric($value)) {
                $sanitized[$key] = self::sanitize_number($value);
            } else {
                $sanitized[$key] = self::sanitize_text($value);
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Sanitize HTML content
     * 
     * @param string $content
     * @param array $allowed_tags
     * @return string
     */
    public static function sanitize_html($content, $allowed_tags = array()) {
        if (empty($allowed_tags)) {
            $allowed_tags = array(
                'p' => array(),
                'br' => array(),
                'strong' => array(),
                'em' => array(),
                'a' => array(
                    'href' => array(),
                    'title' => array(),
                    'target' => array(),
                    'rel' => array(),
                ),
                'ul' => array(),
                'ol' => array(),
                'li' => array(),
                'h1' => array(),
                'h2' => array(),
                'h3' => array(),
                'h4' => array(),
                'h5' => array(),
                'h6' => array(),
                'img' => array(
                    'src' => array(),
                    'alt' => array(),
                    'width' => array(),
                    'height' => array(),
                ),
            );
        }
        
        /**
         * Filter to modify allowed HTML tags
         * 
         * @since 1.0.0
         * @param array $allowed_tags
         */
        $allowed_tags = apply_filters('custom_marketplace_allowed_html_tags', $allowed_tags);
        
        return wp_kses($content, $allowed_tags);
    }
    
    /**
     * Sanitize meta data
     * 
     * @param string $key
     * @param mixed $value
     * @return mixed
     */
    public static function sanitize_meta($key, $value) {
        /**
         * Filter to sanitize specific meta keys
         * 
         * @since 1.0.0
         * @param mixed $value
         * @param string $key
         */
        return apply_filters("custom_marketplace_sanitize_meta_{$key}", $value, $key);
    }
}
