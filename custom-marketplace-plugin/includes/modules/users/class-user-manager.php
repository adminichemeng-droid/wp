<?php
/**
 * User Manager Module - Handles user registration, roles, and profiles
 * 
 * @package CustomMarketplace\Modules\Users
 * @since 1.0.0
 */

namespace CustomMarketplace\Modules\Users;

use CustomMarketplace\Helpers\Helper;
use CustomMarketplace\Helpers\Sanitizer;
use CustomMarketplace\Helpers\Validator;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

class User_Manager {
    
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
        add_action('init', array($this, 'add_custom_roles'));
        add_action('user_register', array($this, 'setup_new_user'), 10, 1);
        
        // Profile fields
        add_action('show_user_profile', array($this, 'render_profile_fields'));
        add_action('edit_user_profile', array($this, 'render_profile_fields'));
        add_action('personal_options_update', array($this, 'save_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_profile_fields'));
        
        // AJAX handlers
        add_action('wp_ajax_cmp_register_user', array($this, 'ajax_register_user'));
        add_action('wp_ajax_nopriv_cmp_register_user', array($this, 'ajax_register_user'));
        
        /**
         * Action hook fired after user manager is initialized
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_user_manager_initialized');
    }
    
    /**
     * Add custom user roles
     */
    public function add_custom_roles() {
        // Seller role
        add_role('seller', __('Seller', 'custom-marketplace'), array(
            'read' => true,
            'upload_files' => true,
            'edit_posts' => false,
            'delete_posts' => false,
        ));
        
        // Buyer role
        add_role('buyer', __('Buyer', 'custom-marketplace'), array(
            'read' => true,
        ));
        
        /**
         * Action hook to modify custom roles
         * 
         * @since 1.0.0
         */
        do_action('custom_marketplace_roles_added');
    }
    
    /**
     * Setup new user with default role
     * 
     * @param int $user_id
     */
    public function setup_new_user($user_id) {
        $user = get_userdata($user_id);
        
        if (!$user || count($user->roles) > 1) {
            return;
        }
        
        // Default to buyer role if no role specified
        if (empty($user->roles)) {
            $user = new \WP_User($user_id);
            $user->set_role('buyer');
        }
        
        /**
         * Action hook fired after setting up new user
         * 
         * @since 1.0.0
         * @param int $user_id
         */
        do_action('custom_marketplace_new_user_setup', $user_id);
    }
    
    /**
     * Render additional profile fields
     * 
     * @param \WP_User $user
     */
    public function render_profile_fields($user) {
        if (!current_user_can('edit_user', $user->ID)) {
            return;
        }
        
        $bio = get_the_author_meta('cmp_bio', $user->ID);
        $website = get_the_author_meta('cmp_website', $user->ID);
        $company = get_the_author_meta('cmp_company', $user->ID);
        $skills = get_the_author_meta('cmp_skills', $user->ID);
        
        ?>
        <h3><?php _e('Marketplace Profile', 'custom-marketplace'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="cmp_bio"><?php _e('Bio', 'custom-marketplace'); ?></label></th>
                <td>
                    <textarea name="cmp_bio" id="cmp_bio" rows="5" class="regular-text"><?php echo esc_textarea($bio); ?></textarea>
                    <p class="description"><?php _e('Tell us about yourself', 'custom-marketplace'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="cmp_website"><?php _e('Website', 'custom-marketplace'); ?></label></th>
                <td>
                    <input type="url" name="cmp_website" id="cmp_website" value="<?php echo esc_url($website); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="cmp_company"><?php _e('Company', 'custom-marketplace'); ?></label></th>
                <td>
                    <input type="text" name="cmp_company" id="cmp_company" value="<?php echo esc_attr($company); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th><label for="cmp_skills"><?php _e('Skills', 'custom-marketplace'); ?></label></th>
                <td>
                    <input type="text" name="cmp_skills" id="cmp_skills" value="<?php echo esc_attr($skills); ?>" class="regular-text" />
                    <p class="description"><?php _e('Comma-separated list of skills', 'custom-marketplace'); ?></p>
                </td>
            </tr>
        </table>
        <?php
        
        /**
         * Action hook to add custom profile fields
         * 
         * @since 1.0.0
         * @param \WP_User $user
         */
        do_action('custom_marketplace_additional_profile_fields', $user);
    }
    
    /**
     * Save profile fields
     * 
     * @param int $user_id
     */
    public function save_profile_fields($user_id) {
        if (!current_user_can('edit_user', $user_id)) {
            return;
        }
        
        if (isset($_POST['cmp_bio'])) {
            update_user_meta($user_id, 'cmp_bio', Sanitizer::sanitize_textarea($_POST['cmp_bio']));
        }
        
        if (isset($_POST['cmp_website'])) {
            update_user_meta($user_id, 'cmp_website', Sanitizer::sanitize_url($_POST['cmp_website']));
        }
        
        if (isset($_POST['cmp_company'])) {
            update_user_meta($user_id, 'cmp_company', Sanitizer::sanitize_text($_POST['cmp_company']));
        }
        
        if (isset($_POST['cmp_skills'])) {
            update_user_meta($user_id, 'cmp_skills', Sanitizer::sanitize_text($_POST['cmp_skills']));
        }
        
        /**
         * Action hook fired after saving profile fields
         * 
         * @since 1.0.0
         * @param int $user_id
         */
        do_action('custom_marketplace_saved_profile_fields', $user_id);
    }
    
    /**
     * AJAX user registration handler
     */
    public function ajax_register_user() {
        check_ajax_referer('cmp_register_nonce', 'nonce');
        
        $data = array(
            'username' => isset($_POST['username']) ? $_POST['username'] : '',
            'email' => isset($_POST['email']) ? $_POST['email'] : '',
            'password' => isset($_POST['password']) ? $_POST['password'] : '',
            'role' => isset($_POST['role']) ? $_POST['role'] : 'buyer',
        );
        
        // Validate data
        $validation = Validator::validate_registration_data($data);
        
        if (is_wp_error($validation)) {
            wp_send_json_error(array('message' => $validation->get_error_message()));
        }
        
        // Create user
        $user_id = wp_create_user($data['username'], $data['password'], $data['email']);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error(array('message' => $user_id->get_error_message()));
        }
        
        // Set role
        $user = new \WP_User($user_id);
        $user->set_role($data['role']);
        
        // Update meta
        update_user_meta($user_id, 'cmp_registered_via', 'marketplace');
        
        /**
         * Action hook fired after user registration via AJAX
         * 
         * @since 1.0.0
         * @param int $user_id
         * @param array $data
         */
        do_action('custom_marketplace_user_registered', $user_id, $data);
        
        wp_send_json_success(array(
            'user_id' => $user_id,
            'message' => __('Registration successful', 'custom-marketplace'),
        ));
    }
    
    /**
     * Register a new user programmatically
     * 
     * @param array $data
     * @return int|WP_Error
     */
    public function register_user($data) {
        $validation = Validator::validate_registration_data($data);
        
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        $user_id = wp_create_user($data['username'], $data['password'], $data['email']);
        
        if (is_wp_error($user_id)) {
            return $user_id;
        }
        
        $user = new \WP_User($user_id);
        $user->set_role(isset($data['role']) ? $data['role'] : 'buyer');
        
        do_action('custom_marketplace_user_registered', $user_id, $data);
        
        return $user_id;
    }
    
    /**
     * Get user profile data
     * 
     * @param int $user_id
     * @return array|null
     */
    public function get_user_profile($user_id) {
        $user = get_userdata($user_id);
        
        if (!$user) {
            return null;
        }
        
        return array(
            'id' => $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'role' => Helper::get_user_role($user_id),
            'registered_date' => $user->user_registered,
            'bio' => get_the_author_meta('cmp_bio', $user_id),
            'website' => get_the_author_meta('cmp_website', $user_id),
            'company' => get_the_author_meta('cmp_company', $user_id),
            'skills' => get_the_author_meta('cmp_skills', $user_id),
            'avatar_url' => get_avatar_url($user_id),
        );
    }
    
    /**
     * Update user profile
     * 
     * @param int $user_id
     * @param array $data
     * @return bool|WP_Error
     */
    public function update_profile($user_id, $data) {
        if (!current_user_can('edit_user', $user_id)) {
            return new WP_Error('unauthorized', __('You do not have permission to edit this profile', 'custom-marketplace'));
        }
        
        $user_data = array('ID' => $user_id);
        
        if (isset($data['display_name'])) {
            $user_data['display_name'] = Sanitizer::sanitize_text($data['display_name']);
        }
        
        if (isset($data['first_name'])) {
            $user_data['first_name'] = Sanitizer::sanitize_text($data['first_name']);
        }
        
        if (isset($data['last_name'])) {
            $user_data['last_name'] = Sanitizer::sanitize_text($data['last_name']);
        }
        
        $result = wp_update_user($user_data);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        // Update custom meta
        if (isset($data['bio'])) {
            update_user_meta($user_id, 'cmp_bio', Sanitizer::sanitize_textarea($data['bio']));
        }
        
        if (isset($data['website'])) {
            update_user_meta($user_id, 'cmp_website', Sanitizer::sanitize_url($data['website']));
        }
        
        if (isset($data['company'])) {
            update_user_meta($user_id, 'cmp_company', Sanitizer::sanitize_text($data['company']));
        }
        
        if (isset($data['skills'])) {
            update_user_meta($user_id, 'cmp_skills', Sanitizer::sanitize_text($data['skills']));
        }
        
        do_action('custom_marketplace_profile_updated', $user_id, $data);
        
        return true;
    }
    
    /**
     * Get seller products count
     * 
     * @param int $user_id
     * @return int
     */
    public function get_seller_products_count($user_id) {
        return count_user_posts($user_id, 'marketplace_product');
    }
    
    /**
     * Get seller earnings
     * 
     * @param int $user_id
     * @return float
     */
    public function get_seller_earnings($user_id) {
        global $wpdb;
        
        $earnings_table = $wpdb->prefix . 'marketplace_earnings';
        
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(net_amount) FROM {$earnings_table} WHERE seller_id = %d AND status = 'completed'",
            $user_id
        ));
        
        return floatval($total);
    }
    
    /**
     * Get buyer purchases count
     * 
     * @param int $user_id
     * @return int
     */
    public function get_buyer_purchases_count($user_id) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$orders_table} WHERE user_id = %d AND status = 'completed'",
            $user_id
        ));
        
        return intval($count);
    }
}
