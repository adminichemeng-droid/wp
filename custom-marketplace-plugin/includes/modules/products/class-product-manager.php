<?php
/**
 * Product Manager Module - Handles all product-related functionality
 * 
 * @package CustomMarketplace\Modules\Products
 * @since 1.0.0
 */

namespace CustomMarketplace\Modules\Products;

use CustomMarketplace\Helpers\Helper;
use CustomMarketplace\Helpers\Sanitizer;
use CustomMarketplace\Helpers\Validator;
use WP_Error;
use WP_Post;

if (!defined('ABSPATH')) {
    exit;
}

class Product_Manager {
    
    private static $instance = null;
    private $post_type = 'marketplace_product';
    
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
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomies'));
        
        // Meta boxes
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_' . $this->post_type, array($this, 'save_meta_boxes'), 10, 2);
        
        // File upload handling
        add_action('wp_ajax_cmp_upload_file', array($this, 'ajax_upload_file'));
        add_action('wp_ajax_nopriv_cmp_upload_file', array($this, 'ajax_upload_file'));
        
        // Product actions
        add_action('custom_marketplace_product_created', array($this, 'track_product_creation'), 10, 2);
        add_action('custom_marketplace_product_updated', array($this, 'track_product_update'), 10, 2);
        
        /**
         * Action hook fired after product manager is initialized
         * 
         * @since 1.0.0
         * @param Product_Manager $this
         */
        do_action('custom_marketplace_product_manager_initialized', $this);
    }
    
    /**
     * Register custom post type for products
     */
    public function register_post_type() {
        $labels = array(
            'name' => __('Products', 'custom-marketplace'),
            'singular_name' => __('Product', 'custom-marketplace'),
            'menu_name' => __('Marketplace', 'custom-marketplace'),
            'add_new' => __('Add New', 'custom-marketplace'),
            'add_new_item' => __('Add New Product', 'custom-marketplace'),
            'edit_item' => __('Edit Product', 'custom-marketplace'),
            'new_item' => __('New Product', 'custom-marketplace'),
            'view_item' => __('View Product', 'custom-marketplace'),
            'search_items' => __('Search Products', 'custom-marketplace'),
            'not_found' => __('No products found', 'custom-marketplace'),
            'not_found_in_trash' => __('No products found in trash', 'custom-marketplace'),
            'all_items' => __('All Products', 'custom-marketplace'),
        );
        
        $args = array(
            'labels' => $labels,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'product'),
            'capability_type' => 'post',
            'has_archive' => true,
            'hierarchical' => false,
            'menu_position' => 20,
            'menu_icon' => 'dashicons-download',
            'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'comments'),
            'show_in_rest' => true,
        );
        
        /**
         * Filter to modify product post type arguments
         * 
         * @since 1.0.0
         * @param array $args
         */
        $args = apply_filters('custom_marketplace_product_post_type_args', $args);
        
        register_post_type($this->post_type, $args);
    }
    
    /**
     * Register custom taxonomies
     */
    public function register_taxonomies() {
        // Product Categories
        $category_labels = array(
            'name' => __('Product Categories', 'custom-marketplace'),
            'singular_name' => __('Product Category', 'custom-marketplace'),
            'search_items' => __('Search Categories', 'custom-marketplace'),
            'all_items' => __('All Categories', 'custom-marketplace'),
            'edit_item' => __('Edit Category', 'custom-marketplace'),
            'update_item' => __('Update Category', 'custom-marketplace'),
            'add_new_item' => __('Add New Category', 'custom-marketplace'),
            'new_item_name' => __('New Category Name', 'custom-marketplace'),
            'parent_item' => __('Parent Category', 'custom-marketplace'),
            'parent_item_colon' => __('Parent Category:', 'custom-marketplace'),
        );
        
        $category_args = array(
            'labels' => $category_labels,
            'hierarchical' => true,
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud' => true,
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'product-category'),
        );
        
        /**
         * Filter to modify product category taxonomy arguments
         * 
         * @since 1.0.0
         * @param array $category_args
         */
        $category_args = apply_filters('custom_marketplace_product_category_args', $category_args);
        
        register_taxonomy('product_category', array($this->post_type), $category_args);
        
        // Product Tags
        $tag_labels = array(
            'name' => __('Product Tags', 'custom-marketplace'),
            'singular_name' => __('Product Tag', 'custom-marketplace'),
            'search_items' => __('Search Tags', 'custom-marketplace'),
            'all_items' => __('All Tags', 'custom-marketplace'),
            'edit_item' => __('Edit Tag', 'custom-marketplace'),
            'update_item' => __('Update Tag', 'custom-marketplace'),
            'add_new_item' => __('Add New Tag', 'custom-marketplace'),
            'new_item_name' => __('New Tag Name', 'custom-marketplace'),
        );
        
        $tag_args = array(
            'labels' => $tag_labels,
            'hierarchical' => false,
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_tagcloud' => true,
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'product-tag'),
        );
        
        /**
         * Filter to modify product tag taxonomy arguments
         * 
         * @since 1.0.0
         * @param array $tag_args
         */
        $tag_args = apply_filters('custom_marketplace_product_tag_args', $tag_args);
        
        register_taxonomy('product_tag', array($this->post_type), $tag_args);
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'cmp_product_details',
            __('Product Details', 'custom-marketplace'),
            array($this, 'render_product_details_meta_box'),
            $this->post_type,
            'normal',
            'high'
        );
        
        add_meta_box(
            'cmp_product_files',
            __('Product Files', 'custom-marketplace'),
            array($this, 'render_product_files_meta_box'),
            $this->post_type,
            'side',
            'default'
        );
        
        /**
         * Action hook to add custom meta boxes
         * 
         * @since 1.0.0
         * @param string $post_type
         */
        do_action('custom_marketplace_add_product_meta_boxes', $this->post_type);
    }
    
    /**
     * Render product details meta box
     * 
     * @param WP_Post $post
     */
    public function render_product_details_meta_box($post) {
        wp_nonce_field('cmp_save_product_details', 'cmp_product_details_nonce');
        
        $price = get_post_meta($post->ID, '_cmp_price', true);
        $version = get_post_meta($post->ID, '_cmp_version', true);
        $preview_link = get_post_meta($post->ID, '_cmp_preview_link', true);
        $download_limit = get_post_meta($post->ID, '_cmp_download_limit', true);
        $is_featured = get_post_meta($post->ID, '_cmp_is_featured', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="cmp_price"><?php _e('Price', 'custom-marketplace'); ?></label>
                </th>
                <td>
                    <input type="number" name="cmp_price" id="cmp_price" value="<?php echo esc_attr($price); ?>" step="0.01" min="0" class="regular-text" />
                    <p class="description"><?php _e('Set to 0 for free products', 'custom-marketplace'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="cmp_version"><?php _e('Version', 'custom-marketplace'); ?></label>
                </th>
                <td>
                    <input type="text" name="cmp_version" id="cmp_version" value="<?php echo esc_attr($version); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="cmp_preview_link"><?php _e('Preview Link', 'custom-marketplace'); ?></label>
                </th>
                <td>
                    <input type="url" name="cmp_preview_link" id="cmp_preview_link" value="<?php echo esc_url($preview_link); ?>" class="large-text" />
                    <p class="description"><?php _e('URL to a live preview or demo', 'custom-marketplace'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="cmp_download_limit"><?php _e('Download Limit', 'custom-marketplace'); ?></label>
                </th>
                <td>
                    <input type="number" name="cmp_download_limit" id="cmp_download_limit" value="<?php echo esc_attr($download_limit); ?>" min="0" class="small-text" />
                    <p class="description"><?php _e('Number of times customer can download (0 for unlimited)', 'custom-marketplace'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label><?php _e('Featured Product', 'custom-marketplace'); ?></label>
                </th>
                <td>
                    <label>
                        <input type="checkbox" name="cmp_is_featured" value="1" <?php checked($is_featured, 1); ?> />
                        <?php _e('Mark as featured product', 'custom-marketplace'); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
        
        /**
         * Action hook to add custom fields to product details meta box
         * 
         * @since 1.0.0
         * @param WP_Post $post
         */
        do_action('custom_marketplace_product_details_meta_box', $post);
    }
    
    /**
     * Render product files meta box
     * 
     * @param WP_Post $post
     */
    public function render_product_files_meta_box($post) {
        $file_url = get_post_meta($post->ID, '_cmp_file_url', true);
        $file_name = get_post_meta($post->ID, '_cmp_file_name', true);
        $file_size = get_post_meta($post->ID, '_cmp_file_size', true);
        
        ?>
        <div id="cmp-file-upload-container">
            <?php if ($file_url): ?>
                <div class="cmp-current-file">
                    <p><strong><?php _e('Current File:', 'custom-marketplace'); ?></strong></p>
                    <p><?php echo esc_html($file_name); ?> (<?php echo Helper::format_file_size($file_size); ?>)</p>
                    <p>
                        <a href="<?php echo esc_url($file_url); ?>" class="button" target="_blank"><?php _e('Download', 'custom-marketplace'); ?></a>
                        <button type="button" class="button cmp-remove-file"><?php _e('Remove', 'custom-marketplace'); ?></button>
                    </p>
                    <input type="hidden" name="cmp_file_url" id="cmp_file_url" value="<?php echo esc_url($file_url); ?>" />
                    <input type="hidden" name="cmp_file_name" id="cmp_file_name" value="<?php echo esc_attr($file_name); ?>" />
                    <input type="hidden" name="cmp_file_size" id="cmp_file_size" value="<?php echo esc_attr($file_size); ?>" />
                </div>
            <?php else: ?>
                <div class="cmp-upload-file">
                    <p><?php _e('Upload product file', 'custom-marketplace'); ?></p>
                    <button type="button" class="button cmp-upload-file-button"><?php _e('Upload File', 'custom-marketplace'); ?></button>
                    <input type="hidden" name="cmp_file_url" id="cmp_file_url" value="" />
                    <input type="hidden" name="cmp_file_name" id="cmp_file_name" value="" />
                    <input type="hidden" name="cmp_file_size" id="cmp_file_size" value="" />
                    <p class="description"><?php printf(__('Allowed: %s', 'custom-marketplace'), get_option('cmp_file_types')); ?></p>
                    <p class="description"><?php printf(__('Max size: %s MB', 'custom-marketplace'), get_option('cmp_max_file_size')); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        /**
         * Action hook to add custom fields to product files meta box
         * 
         * @since 1.0.0
         * @param WP_Post $post
         */
        do_action('custom_marketplace_product_files_meta_box', $post);
    }
    
    /**
     * Save meta box data
     * 
     * @param int $post_id
     * @param WP_Post $post
     */
    public function save_meta_boxes($post_id, $post) {
        // Verify nonce
        if (!isset($_POST['cmp_product_details_nonce']) || !wp_verify_nonce($_POST['cmp_product_details_nonce'], 'cmp_save_product_details')) {
            return;
        }
        
        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save product details
        if (isset($_POST['cmp_price'])) {
            update_post_meta($post_id, '_cmp_price', Sanitizer::sanitize_price($_POST['cmp_price']));
        }
        
        if (isset($_POST['cmp_version'])) {
            update_post_meta($post_id, '_cmp_version', Sanitizer::sanitize_text($_POST['cmp_version']));
        }
        
        if (isset($_POST['cmp_preview_link'])) {
            update_post_meta($post_id, '_cmp_preview_link', Sanitizer::sanitize_url($_POST['cmp_preview_link']));
        }
        
        if (isset($_POST['cmp_download_limit'])) {
            update_post_meta($post_id, '_cmp_download_limit', intval($_POST['cmp_download_limit']));
        }
        
        if (isset($_POST['cmp_is_featured'])) {
            update_post_meta($post_id, '_cmp_is_featured', 1);
        } else {
            delete_post_meta($post_id, '_cmp_is_featured');
        }
        
        // Save file information
        if (isset($_POST['cmp_file_url'])) {
            update_post_meta($post_id, '_cmp_file_url', Sanitizer::sanitize_url($_POST['cmp_file_url']));
        }
        
        if (isset($_POST['cmp_file_name'])) {
            update_post_meta($post_id, '_cmp_file_name', Sanitizer::sanitize_filename($_POST['cmp_file_name']));
        }
        
        if (isset($_POST['cmp_file_size'])) {
            update_post_meta($post_id, '_cmp_file_size', intval($_POST['cmp_file_size']));
        }
        
        /**
         * Action hook fired after saving product meta boxes
         * 
         * @since 1.0.0
         * @param int $post_id
         * @param WP_Post $post
         */
        do_action('custom_marketplace_saved_product_meta', $post_id, $post);
    }
    
    /**
     * AJAX file upload handler
     */
    public function ajax_upload_file() {
        // Verify nonce
        check_ajax_referer('cmp_upload_file_nonce', 'nonce');
        
        // Check permissions
        if (!current_user_can('upload_files')) {
            wp_send_json_error(array('message' => __('You do not have permission to upload files', 'custom-marketplace')));
        }
        
        if (empty($_FILES['file'])) {
            wp_send_json_error(array('message' => __('No file uploaded', 'custom-marketplace')));
        }
        
        $file = $_FILES['file'];
        
        // Validate file extension
        if (!Validator::is_allowed_file_extension($file['name'])) {
            wp_send_json_error(array('message' => __('File type not allowed', 'custom-marketplace')));
        }
        
        // Validate file size
        if (!Validator::is_valid_file_size($file['size'])) {
            wp_send_json_error(array('message' => __('File size exceeds limit', 'custom-marketplace')));
        }
        
        // Upload file
        $upload_overrides = array('test_form' => false);
        $uploaded = wp_handle_upload($file, $upload_overrides);
        
        if (isset($uploaded['error'])) {
            wp_send_json_error(array('message' => $uploaded['error']));
        }
        
        wp_send_json_success(array(
            'url' => $uploaded['url'],
            'name' => $file['name'],
            'size' => $file['size'],
        ));
    }
    
    /**
     * Create a new product
     * 
     * @param array $data
     * @return int|WP_Error
     */
    public function create_product($data) {
        // Validate data
        $validation = Validator::validate_product_data($data);
        
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        $post_data = array(
            'post_title' => Sanitizer::sanitize_text($data['title']),
            'post_content' => Sanitizer::sanitize_html($data['description']),
            'post_status' => isset($data['status']) ? $data['status'] : 'pending',
            'post_type' => $this->post_type,
            'post_author' => isset($data['author_id']) ? $data['author_id'] : get_current_user_id(),
        );
        
        $post_id = wp_insert_post($post_data);
        
        if (is_wp_error($post_id)) {
            return $post_id;
        }
        
        // Set meta data
        update_post_meta($post_id, '_cmp_price', Sanitizer::sanitize_price($data['price']));
        
        if (!empty($data['version'])) {
            update_post_meta($post_id, '_cmp_version', Sanitizer::sanitize_text($data['version']));
        }
        
        if (!empty($data['preview_link'])) {
            update_post_meta($post_id, '_cmp_preview_link', Sanitizer::sanitize_url($data['preview_link']));
        }
        
        // Set taxonomy terms
        if (!empty($data['categories'])) {
            wp_set_object_terms($post_id, $data['categories'], 'product_category');
        }
        
        if (!empty($data['tags'])) {
            wp_set_object_terms($post_id, $data['tags'], 'product_tag');
        }
        
        /**
         * Action hook fired after creating a product
         * 
         * @since 1.0.0
         * @param int $post_id
         * @param array $data
         */
        do_action('custom_marketplace_product_created', $post_id, $data);
        
        return $post_id;
    }
    
    /**
     * Update an existing product
     * 
     * @param int $product_id
     * @param array $data
     * @return bool|WP_Error
     */
    public function update_product($product_id, $data) {
        $post = get_post($product_id);
        
        if (!$post || $post->post_type !== $this->post_type) {
            return new WP_Error('invalid_product', __('Invalid product', 'custom-marketplace'));
        }
        
        // Validate ownership
        if (!Validator::owns_product(get_current_user_id(), $product_id) && !current_user_can('edit_posts')) {
            return new WP_Error('unauthorized', __('You do not have permission to edit this product', 'custom-marketplace'));
        }
        
        $post_data = array(
            'ID' => $product_id,
            'post_title' => Sanitizer::sanitize_text($data['title']),
            'post_content' => Sanitizer::sanitize_html($data['description']),
        );
        
        if (isset($data['status'])) {
            $post_data['post_status'] = $data['status'];
        }
        
        $result = wp_update_post($post_data);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        // Update meta data
        if (isset($data['price'])) {
            update_post_meta($product_id, '_cmp_price', Sanitizer::sanitize_price($data['price']));
        }
        
        if (isset($data['version'])) {
            update_post_meta($product_id, '_cmp_version', Sanitizer::sanitize_text($data['version']));
        }
        
        if (isset($data['preview_link'])) {
            update_post_meta($product_id, '_cmp_preview_link', Sanitizer::sanitize_url($data['preview_link']));
        }
        
        // Update taxonomy terms
        if (isset($data['categories'])) {
            wp_set_object_terms($product_id, $data['categories'], 'product_category');
        }
        
        if (isset($data['tags'])) {
            wp_set_object_terms($product_id, $data['tags'], 'product_tag');
        }
        
        /**
         * Action hook fired after updating a product
         * 
         * @since 1.0.0
         * @param int $product_id
         * @param array $data
         */
        do_action('custom_marketplace_product_updated', $product_id, $data);
        
        return true;
    }
    
    /**
     * Get product by ID
     * 
     * @param int $product_id
     * @return array|null
     */
    public function get_product($product_id) {
        $post = get_post($product_id);
        
        if (!$post || $post->post_type !== $this->post_type) {
            return null;
        }
        
        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'description' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'status' => $post->post_status,
            'author_id' => $post->post_author,
            'price' => get_post_meta($post->ID, '_cmp_price', true),
            'version' => get_post_meta($post->ID, '_cmp_version', true),
            'preview_link' => get_post_meta($post->ID, '_cmp_preview_link', true),
            'file_url' => get_post_meta($post->ID, '_cmp_file_url', true),
            'file_name' => get_post_meta($post->ID, '_cmp_file_name', true),
            'file_size' => get_post_meta($post->ID, '_cmp_file_size', true),
            'download_limit' => get_post_meta($post->ID, '_cmp_download_limit', true),
            'is_featured' => get_post_meta($post->ID, '_cmp_is_featured', true),
            'categories' => wp_get_object_terms($post->ID, 'product_category', array('fields' => 'ids')),
            'tags' => wp_get_object_terms($post->ID, 'product_tag', array('fields' => 'ids')),
            'created_at' => $post->post_date,
            'updated_at' => $post->post_modified,
        );
    }
    
    /**
     * Get products with filters
     * 
     * @param array $args
     * @return array
     */
    public function get_products($args = array()) {
        $defaults = array(
            'post_type' => $this->post_type,
            'post_status' => 'publish',
            'posts_per_page' => 12,
            'paged' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
        );
        
        $query_args = wp_parse_args($args, $defaults);
        
        // Filter by category
        if (!empty($args['category'])) {
            $query_args['tax_query'][] = array(
                'taxonomy' => 'product_category',
                'field' => 'slug',
                'terms' => $args['category'],
            );
        }
        
        // Filter by price
        if (isset($args['min_price']) || isset($args['max_price'])) {
            $query_args['meta_query'][] = array(
                'key' => '_cmp_price',
                'value' => array(
                    isset($args['min_price']) ? floatval($args['min_price']) : 0,
                    isset($args['max_price']) ? floatval($args['max_price']) : 999999,
                ),
                'type' => 'NUMERIC',
                'compare' => 'BETWEEN',
            );
        }
        
        // Featured products only
        if (!empty($args['featured'])) {
            $query_args['meta_query'][] = array(
                'key' => '_cmp_is_featured',
                'value' => '1',
            );
        }
        
        /**
         * Filter to modify product query arguments
         * 
         * @since 1.0.0
         * @param array $query_args
         * @param array $args
         */
        $query_args = apply_filters('custom_marketplace_product_query_args', $query_args, $args);
        
        $query = new \WP_Query($query_args);
        
        $products = array();
        
        while ($query->have_posts()) {
            $query->the_post();
            $products[] = $this->get_product(get_the_ID());
        }
        
        wp_reset_postdata();
        
        return array(
            'products' => $products,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $query_args['paged'],
        );
    }
    
    /**
     * Delete a product
     * 
     * @param int $product_id
     * @return bool|WP_Error
     */
    public function delete_product($product_id) {
        $post = get_post($product_id);
        
        if (!$post || $post->post_type !== $this->post_type) {
            return new WP_Error('invalid_product', __('Invalid product', 'custom-marketplace'));
        }
        
        // Check permissions
        if (!current_user_can('delete_post', $product_id)) {
            return new WP_Error('unauthorized', __('You do not have permission to delete this product', 'custom-marketplace'));
        }
        
        /**
         * Action hook fired before deleting a product
         * 
         * @since 1.0.0
         * @param int $product_id
         */
        do_action('custom_marketplace_before_delete_product', $product_id);
        
        $result = wp_delete_post($product_id, true);
        
        if (!$result) {
            return new WP_Error('delete_failed', __('Failed to delete product', 'custom-marketplace'));
        }
        
        /**
         * Action hook fired after deleting a product
         * 
         * @since 1.0.0
         * @param int $product_id
         */
        do_action('custom_marketplace_after_delete_product', $product_id);
        
        return true;
    }
    
    /**
     * Track product creation analytics
     * 
     * @param int $product_id
     * @param array $data
     */
    public function track_product_creation($product_id, $data) {
        if (!get_option('cmp_enable_analytics', true)) {
            return;
        }
        
        // This will be handled by Analytics Manager
        do_action('custom_marketplace_track_event', 'product_created', $product_id, get_current_user_id(), array(
            'product_title' => $data['title'],
        ));
    }
    
    /**
     * Track product update analytics
     * 
     * @param int $product_id
     * @param array $data
     */
    public function track_product_update($product_id, $data) {
        if (!get_option('cmp_enable_analytics', true)) {
            return;
        }
        
        // This will be handled by Analytics Manager
        do_action('custom_marketplace_track_event', 'product_updated', $product_id, get_current_user_id());
    }
    
    /**
     * Get product sales count
     * 
     * @param int $product_id
     * @return int
     */
    public function get_sales_count($product_id) {
        global $wpdb;
        
        $orders_table = $wpdb->prefix . 'marketplace_orders';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$orders_table} WHERE product_id = %d AND status = 'completed'",
            $product_id
        ));
        
        /**
         * Filter to modify product sales count
         * 
         * @since 1.0.0
         * @param int $count
         * @param int $product_id
         */
        return apply_filters('custom_marketplace_product_sales_count', intval($count), $product_id);
    }
    
    /**
     * Get product rating average
     * 
     * @param int $product_id
     * @return float
     */
    public function get_rating_average($product_id) {
        // This will be handled by Review Manager
        return apply_filters('custom_marketplace_product_rating_average', 0, $product_id);
    }
}
