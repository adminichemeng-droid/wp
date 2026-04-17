<?php
/**
 * Admin Settings Class - Plugin settings page
 * 
 * @package CustomMarketplace\Admin
 * @since 1.0.0
 */

namespace CustomMarketplace\Admin;

if (!defined('ABSPATH')) {
    exit;
}

class Admin_Settings {
    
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
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    public function add_settings_page() {
        add_submenu_page(
            'edit.php?post_type=marketplace_product',
            __('Settings', 'custom-marketplace'),
            __('Settings', 'custom-marketplace'),
            'manage_options',
            'cmp-settings',
            array($this, 'render_settings_page')
        );
    }
    
    public function register_settings() {
        register_setting('cmp_settings_group', 'cmp_commission_rate');
        register_setting('cmp_settings_group', 'cmp_currency');
        register_setting('cmp_settings_group', 'cmp_enable_reviews');
        register_setting('cmp_settings_group', 'cmp_enable_analytics');
        register_setting('cmp_settings_group', 'cmp_download_limit');
        register_setting('cmp_settings_group', 'cmp_file_types');
        register_setting('cmp_settings_group', 'cmp_max_file_size');
        register_setting('cmp_settings_group', 'cmp_stripe_enabled');
        register_setting('cmp_settings_group', 'cmp_stripe_public_key');
        register_setting('cmp_settings_group', 'cmp_stripe_secret_key');
    }
    
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Marketplace Settings', 'custom-marketplace'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('cmp_settings_group'); ?>
                <?php do_settings_sections('cmp_settings_group'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Commission Rate (%)', 'custom-marketplace'); ?></th>
                        <td>
                            <input type="number" name="cmp_commission_rate" value="<?php echo esc_attr(get_option('cmp_commission_rate', 20)); ?>" class="small-text" min="0" max="100" />
                            <p class="description"><?php _e('Platform commission percentage from each sale', 'custom-marketplace'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Currency', 'custom-marketplace'); ?></th>
                        <td>
                            <select name="cmp_currency">
                                <option value="USD" <?php selected(get_option('cmp_currency'), 'USD'); ?>>USD ($)</option>
                                <option value="EUR" <?php selected(get_option('cmp_currency'), 'EUR'); ?>>EUR (€)</option>
                                <option value="GBP" <?php selected(get_option('cmp_currency'), 'GBP'); ?>>GBP (£)</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Max File Size (MB)', 'custom-marketplace'); ?></th>
                        <td>
                            <input type="number" name="cmp_max_file_size" value="<?php echo esc_attr(get_option('cmp_max_file_size', 50)); ?>" class="small-text" min="1" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Allowed File Types', 'custom-marketplace'); ?></th>
                        <td>
                            <input type="text" name="cmp_file_types" value="<?php echo esc_attr(get_option('cmp_file_types', 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar')); ?>" class="large-text" />
                            <p class="description"><?php _e('Comma-separated list of allowed file extensions', 'custom-marketplace'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Enable Reviews', 'custom-marketplace'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmp_enable_reviews" value="1" <?php checked(get_option('cmp_enable_reviews', true), 1); ?> />
                                <?php _e('Allow buyers to leave reviews', 'custom-marketplace'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Enable Analytics', 'custom-marketplace'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmp_enable_analytics" value="1" <?php checked(get_option('cmp_enable_analytics', true), 1); ?> />
                                <?php _e('Track product views and downloads', 'custom-marketplace'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Stripe Enabled', 'custom-marketplace'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="cmp_stripe_enabled" value="1" <?php checked(get_option('cmp_stripe_enabled'), 1); ?> />
                                <?php _e('Enable Stripe payment gateway', 'custom-marketplace'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Stripe Public Key', 'custom-marketplace'); ?></th>
                        <td>
                            <input type="text" name="cmp_stripe_public_key" value="<?php echo esc_attr(get_option('cmp_stripe_public_key')); ?>" class="large-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Stripe Secret Key', 'custom-marketplace'); ?></th>
                        <td>
                            <input type="password" name="cmp_stripe_secret_key" value="<?php echo esc_attr(get_option('cmp_stripe_secret_key')); ?>" class="large-text" />
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    public function enqueue_assets($hook) {
        if ($hook !== 'marketplace_product_page_cmp-settings') {
            return;
        }
        
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }
}
