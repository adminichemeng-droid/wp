# Custom Marketplace Platform

A fully functional digital marketplace platform similar to Eloquens, built entirely on WordPress with a plugin-first architecture.

## Features

### Core Functionality
- **Marketplace System**: Users can register as sellers or buyers
- **Product Management**: Upload and sell digital products (PDF, Excel, templates, etc.)
- **Payment Integration**: Stripe payment gateway integration
- **Download System**: Secure file downloads after purchase
- **Rating & Reviews**: 5-star rating system with reviews
- **Analytics Dashboard**: Track views, downloads, sales, and revenue

### User Roles
- **Seller Dashboard**: Upload products, view sales analytics, earnings overview
- **Buyer Dashboard**: View purchased downloads, order history

### Technical Features
- Custom Post Type: `marketplace_product`
- Custom Taxonomies: Categories and Tags
- REST API Endpoints for all operations
- AJAX-based filtering and search
- Hook-based architecture (actions & filters)
- PSR-4 Autoloading
- WordPress Coding Standards compliant

## Installation

1. Upload the `custom-marketplace-plugin` folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress admin
3. Configure settings under Marketplace → Settings

## Usage

### Shortcodes

Display the marketplace:
```
[marketplace]
[marketplace category="templates" per_page="12"]
```

Display a single product:
```
[marketplace_product id="123"]
```

Seller dashboard:
```
[seller_dashboard]
```

Buyer dashboard:
```
[buyer_dashboard]
```

### REST API Endpoints

Base URL: `/wp-json/custom-marketplace/v1/`

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/products` | GET | List all products |
| `/products/{id}` | GET | Get single product |
| `/products` | POST | Create product (seller only) |
| `/products/{id}` | PUT | Update product (owner only) |
| `/products/{id}` | DELETE | Delete product (owner only) |
| `/user/profile` | GET | Get current user profile |
| `/user/profile` | PUT | Update profile |
| `/orders` | GET | Get user orders |
| `/orders` | POST | Create order |
| `/analytics/seller` | GET | Get seller analytics |
| `/products/{id}/reviews` | GET | Get product reviews |
| `/reviews` | POST | Submit review |

## Plugin Structure

```
/custom-marketplace-plugin
├── custom-marketplace-plugin.php    # Main plugin file
├── README.md                        # Documentation
├── assets/
│   ├── css/
│   │   └── marketplace.css         # Frontend styles
│   ├── js/
│   │   └── marketplace.js          # Frontend JavaScript
│   └── images/
├── includes/
│   ├── helpers/
│   │   ├── class-helper.php        # Utility functions
│   │   ├── class-sanitizer.php     # Data sanitization
│   │   └── class-validator.php     # Data validation
│   ├── modules/
│   │   ├── products/
│   │   │   └── class-product-manager.php
│   │   ├── users/
│   │   │   └── class-user-manager.php
│   │   ├── payments/
│   │   │   └── class-payment-manager.php
│   │   ├── analytics/
│   │   │   └── class-analytics-manager.php
│   │   └── reviews/
│   │       └── class-review-manager.php
│   ├── api/
│   │   └── class-rest-api.php      # REST API endpoints
│   ├── admin/
│   │   ├── class-admin-settings.php
│   │   └── class-admin-menu.php
│   └── public/
│       ├── class-public-assets.php
│       └── class-shortcodes.php
└── languages/                       # Translation files
```

## Hooks & Filters

### Actions

```php
// Plugin lifecycle
do_action('custom_marketplace_initialized');
do_action('custom_marketplace_activated');
do_action('custom_marketplace_deactivated');

// Products
do_action('custom_marketplace_product_created', $product_id, $data);
do_action('custom_marketplace_product_updated', $product_id, $data);
do_action('custom_marketplace_before_delete_product', $product_id);
do_action('custom_marketplace_after_delete_product', $product_id);

// Payments
do_action('custom_marketplace_order_created', $order_id, $data);
do_action('custom_marketplace_payment_completed', $order_id, $payment_method);
do_action('custom_marketplace_product_downloaded', $order_id, $product_id);

// Users
do_action('custom_marketplace_user_registered', $user_id, $data);
do_action('custom_marketplace_profile_updated', $user_id, $data);

// Reviews
do_action('custom_marketplace_review_submitted', $comment_id, $product_id, $user_id);

// Analytics
do_action('custom_marketplace_track_event', $event_type, $product_id, $user_id, $metadata);
do_action('custom_marketplace_event_tracked', $event_type, $product_id, $user_id);
```

### Filters

```php
// Product query
apply_filters('custom_marketplace_product_post_type_args', $args);
apply_filters('custom_marketplace_product_query_args', $query_args, $args);
apply_filters('custom_marketplace_formatted_price', $formatted_price, $price, $currency);

// Validation
apply_filters('custom_marketplace_validate_product_errors', $errors, $data);
apply_filters('custom_marketplace_validate_registration_errors', $errors, $data);

// Payment gateways
apply_filters('custom_marketplace_payment_gateways', $gateways);
apply_filters('custom_marketplace_process_payment_stripe', $result, $order_id, $payment_data);

// Templates
apply_filters('custom_marketplace_located_template', $template, $template_name, $template_path, $default_path);
```

## Configuration

Access settings at: WordPress Admin → Marketplace → Settings

### Available Options

| Option | Default | Description |
|--------|---------|-------------|
| Commission Rate | 20% | Platform commission from each sale |
| Currency | USD | Default currency |
| Max File Size | 50 MB | Maximum upload file size |
| Allowed File Types | pdf,doc,xls,ppt,zip | Comma-separated extensions |
| Enable Reviews | true | Allow product reviews |
| Enable Analytics | true | Track product metrics |
| Stripe Enabled | false | Enable Stripe payments |
| Stripe Public Key | - | Stripe API public key |
| Stripe Secret Key | - | Stripe API secret key |

## Security Features

- Nonce verification on all forms and AJAX requests
- Data sanitization and validation
- Secure file upload handling
- Role-based permissions
- SQL injection prevention via prepared statements
- XSS protection via escaping

## Performance Optimizations

- Custom database tables for orders, analytics, and earnings
- Transient caching for expensive queries
- Lazy loading for images
- Minified CSS and JS ready
- Optimized WP_Query with proper indexes
- Object cache support

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

## License

GPL v2 or later

## Support

For issues and feature requests, please open an issue on the repository.
