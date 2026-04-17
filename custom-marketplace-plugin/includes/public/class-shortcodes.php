<?php
/**
 * Shortcodes Class - Frontend shortcodes for marketplace
 * 
 * @package CustomMarketplace\Public_Assets
 * @since 1.0.0
 */

namespace CustomMarketplace\Public_Assets;

use CustomMarketplace\Modules\Products\Product_Manager;
use CustomMarketplace\Helpers\Helper;

if (!defined('ABSPATH')) {
    exit;
}

class Shortcodes {
    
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
        add_shortcode('marketplace', array($this, 'render_marketplace'));
        add_shortcode('marketplace_product', array($this, 'render_product'));
        add_shortcode('seller_dashboard', array($this, 'render_seller_dashboard'));
        add_shortcode('buyer_dashboard', array($this, 'render_buyer_dashboard'));
        
        do_action('custom_marketplace_shortcodes_initialized');
    }
    
    public function render_marketplace($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'per_page' => 12,
            'orderby' => 'date',
            'order' => 'DESC',
        ), $atts);
        
        ob_start();
        
        $product_manager = Product_Manager::get_instance();
        $result = $product_manager->get_products(array(
            'category' => $atts['category'],
            'posts_per_page' => intval($atts['per_page']),
            'orderby' => $atts['orderby'],
            'order' => $atts['order'],
        ));
        
        ?>
        <div class="cmp-container">
            <div class="cmp-marketplace-header" style="margin-bottom: 40px;">
                <h1 style="font-size: 36px; font-weight: 700; color: #1e293b; margin-bottom: 16px;"><?php _e('Digital Marketplace', 'custom-marketplace'); ?></h1>
                <p style="color: #64748b; font-size: 18px;"><?php _e('Discover premium digital products', 'custom-marketplace'); ?></p>
            </div>
            
            <div class="cmp-filters" style="display: flex; gap: 16px; margin-bottom: 32px; flex-wrap: wrap;">
                <select class="cmp-filter-category" style="padding: 10px 16px; border: 1px solid #e2e8f0; border-radius: 8px; min-width: 200px;">
                    <option value=""><?php _e('All Categories', 'custom-marketplace'); ?></option>
                    <?php
                    $categories = get_terms(array('taxonomy' => 'product_category', 'hide_empty' => true));
                    foreach ($categories as $category) {
                        echo '<option value="' . esc_attr($category->slug) . '">' . esc_html($category->name) . '</option>';
                    }
                    ?>
                </select>
                
                <select class="cmp-filter-price" style="padding: 10px 16px; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <option value=""><?php _e('Any Price', 'custom-marketplace'); ?></option>
                    <option value="free"><?php _e('Free', 'custom-marketplace'); ?></option>
                    <option value="0-50">$0 - $50</option>
                    <option value="50-100">$50 - $100</option>
                    <option value="100+">$100+</option>
                </select>
                
                <select class="cmp-filter-sort" style="padding: 10px 16px; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <option value="date"><?php _e('Newest', 'custom-marketplace'); ?></option>
                    <option value="popularity"><?php _e('Popularity', 'custom-marketplace'); ?></option>
                    <option value="price_asc"><?php _e('Price: Low to High', 'custom-marketplace'); ?></option>
                    <option value="price_desc"><?php _e('Price: High to Low', 'custom-marketplace'); ?></option>
                </select>
            </div>
            
            <div class="cmp-grid cmp-grid-3" id="cmp-products-grid">
                <?php foreach ($result['products'] as $product): ?>
                    <?php $this->render_product_card($product); ?>
                <?php endforeach; ?>
            </div>
            
            <?php if ($result['pages'] > 1): ?>
                <div class="cmp-pagination" style="margin-top: 40px; display: flex; justify-content: center; gap: 8px;">
                    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                        <button class="cmp-page-btn <?php echo $i === $result['current_page'] ? 'active' : ''; ?>" data-page="<?php echo $i; ?>" style="padding: 8px 16px; border: 1px solid #e2e8f0; background: <?php echo $i === $result['current_page'] ? '#3b82f6' : '#fff'; ?>; color: <?php echo $i === $result['current_page'] ? '#fff' : '#334155'; ?>; border-radius: 6px; cursor: pointer;"><?php echo $i; ?></button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function render_product_card($product) {
        ?>
        <div class="cmp-card cmp-product-card" data-product-id="<?php echo esc_attr($product['id']); ?>">
            <div class="cmp-card-image" style="height: 200px; background: #f1f5f9; display: flex; align-items: center; justify-content: center;">
                <?php if (has_post_thumbnail($product['id'])): ?>
                    <?php echo get_the_post_thumbnail($product['id'], 'medium', array('style' => 'width: 100%; height: 100%; object-fit: cover;')); ?>
                <?php else: ?>
                    <span style="color: #94a3b8; font-size: 48px;">📦</span>
                <?php endif; ?>
            </div>
            
            <div class="cmp-card-content" style="padding: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                    <h3 style="font-size: 18px; font-weight: 600; color: #1e293b; margin: 0;">
                        <a href="<?php echo esc_url(get_permalink($product['id'])); ?>" style="text-decoration: none; color: inherit;"><?php echo esc_html($product['title']); ?></a>
                    </h3>
                    <?php if ($product['is_featured']): ?>
                        <span class="cmp-badge cmp-badge-success"><?php _e('Featured', 'custom-marketplace'); ?></span>
                    <?php endif; ?>
                </div>
                
                <p style="color: #64748b; font-size: 14px; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"><?php echo wp_trim_words($product['description'], 20); ?></p>
                
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span class="cmp-price"><?php echo Helper::format_price($product['price']); ?></span>
                    <button class="cmp-btn cmp-btn-primary cmp-purchase-btn" data-product-id="<?php echo esc_attr($product['id']); ?>"><?php echo $product['price'] > 0 ? __('Purchase', 'custom-marketplace') : __('Download', 'custom-marketplace'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function render_product($atts) {
        $atts = shortcode_atts(array('id' => 0), $atts);
        
        if (!$atts['id']) {
            return '';
        }
        
        $product_manager = Product_Manager::get_instance();
        $product = $product_manager->get_product(intval($atts['id']));
        
        if (!$product) {
            return '';
        }
        
        ob_start();
        ?>
        <div class="cmp-container">
            <div class="cmp-product-detail" style="display: grid; grid-template-columns: 2fr 1fr; gap: 40px;">
                <div>
                    <h1 style="font-size: 36px; font-weight: 700; color: #1e293b; margin-bottom: 16px;"><?php echo esc_html($product['title']); ?></h1>
                    <div class="cmp-product-meta" style="display: flex; gap: 24px; margin-bottom: 24px; color: #64748b;">
                        <span><?php printf(__('Version %s', 'custom-marketplace'), esc_html($product['version'])); ?></span>
                        <span><?php printf(__('%d sales', 'custom-marketplace'), $product_manager->get_sales_count($product['id'])); ?></span>
                    </div>
                    <div class="cmp-product-content" style="color: #334155; line-height: 1.8;">
                        <?php echo wpautop($product['description']); ?>
                    </div>
                </div>
                
                <div class="cmp-product-sidebar">
                    <div class="cmp-card" style="padding: 24px; position: sticky; top: 20px;">
                        <div class="cmp-price" style="font-size: 36px; margin-bottom: 24px;"><?php echo Helper::format_price($product['price']); ?></div>
                        <button class="cmp-btn cmp-btn-primary" style="width: 100%; margin-bottom: 16px;"><?php echo $product['price'] > 0 ? __('Purchase Now', 'custom-marketplace') : __('Download Now', 'custom-marketplace'); ?></button>
                        
                        <?php if ($product['preview_link']): ?>
                            <a href="<?php echo esc_url($product['preview_link']); ?>" class="cmp-btn cmp-btn-secondary" style="width: 100%; display: block; text-align: center;" target="_blank"><?php _e('View Demo', 'custom-marketplace'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function render_seller_dashboard($atts) {
        if (!is_user_logged_in() || !Helper::is_seller()) {
            return '<p>' . __('You must be a seller to access this page', 'custom-marketplace') . '</p>';
        }
        
        ob_start();
        $analytics = \CustomMarketplace\Modules\Analytics\Analytics_Manager::get_instance();
        $stats = $analytics->get_seller_stats(get_current_user_id());
        
        ?>
        <div class="cmp-container">
            <h1 style="font-size: 32px; font-weight: 700; color: #1e293b; margin-bottom: 32px;"><?php _e('Seller Dashboard', 'custom-marketplace'); ?></h1>
            
            <div class="cmp-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; margin-bottom: 40px;">
                <div class="cmp-stat-card" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="color: #64748b; margin-bottom: 8px;"><?php _e('Total Views', 'custom-marketplace'); ?></p>
                    <p style="font-size: 32px; font-weight: 700; color: #1e293b;"><?php echo number_format($stats['views']); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="color: #64748b; margin-bottom: 8px;"><?php _e('Downloads', 'custom-marketplace'); ?></p>
                    <p style="font-size: 32px; font-weight: 700; color: #1e293b;"><?php echo number_format($stats['downloads']); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="color: #64748b; margin-bottom: 8px;"><?php _e('Sales', 'custom-marketplace'); ?></p>
                    <p style="font-size: 32px; font-weight: 700; color: #1e293b;"><?php echo number_format($stats['sales']); ?></p>
                </div>
                <div class="cmp-stat-card" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <p style="color: #64748b; margin-bottom: 8px;"><?php _e('Revenue', 'custom-marketplace'); ?></p>
                    <p style="font-size: 32px; font-weight: 700; color: #16a34a;"><?php echo Helper::format_price($stats['revenue']); ?></p>
                </div>
            </div>
            
            <div class="cmp-chart-container" style="background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 40px;">
                <canvas id="cmp-sales-chart" height="100"></canvas>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function render_buyer_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('You must be logged in to access this page', 'custom-marketplace') . '</p>';
        }
        
        ob_start();
        $payment_manager = \CustomMarketplace\Modules\Payments\Payment_Manager::get_instance();
        $orders = $payment_manager->get_user_orders(get_current_user_id());
        
        ?>
        <div class="cmp-container">
            <h1 style="font-size: 32px; font-weight: 700; color: #1e293b; margin-bottom: 32px;"><?php _e('My Purchases', 'custom-marketplace'); ?></h1>
            
            <?php if (empty($orders)): ?>
                <p style="color: #64748b;"><?php _e('You haven\'t purchased any products yet.', 'custom-marketplace'); ?></p>
            <?php else: ?>
                <div class="cmp-orders-list">
                    <?php foreach ($orders as $order): ?>
                        <div class="cmp-card cmp-order-item" style="padding: 20px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="font-size: 18px; font-weight: 600; color: #1e293b; margin-bottom: 8px;"><?php echo esc_html($order['product_title']); ?></h3>
                                <p style="color: #64748b; font-size: 14px;"><?php echo date_i18n(get_option('date_format'), strtotime($order['order_date'])); ?></p>
                            </div>
                            <div style="display: flex; align-items: center; gap: 16px;">
                                <span class="cmp-badge <?php echo $order['status'] === 'completed' ? 'cmp-badge-success' : ''; ?>" style="background: <?php echo $order['status'] === 'completed' ? '#dcfce7' : '#fef3c7'; ?>; color: <?php echo $order['status'] === 'completed' ? '#166534' : '#92400e'; ?>;"><?php echo esc_html(ucfirst($order['status'])); ?></span>
                                <span style="font-weight: 600; color: #1e293b;"><?php echo Helper::format_price($order['amount']); ?></span>
                                <?php if ($order['status'] === 'completed'): ?>
                                    <button class="cmp-btn cmp-btn-primary cmp-download-btn" data-order-id="<?php echo esc_attr($order['order_id']); ?>"><?php _e('Download', 'custom-marketplace'); ?></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        return ob_get_clean();
    }
}
