/**
 * Custom Marketplace Platform - Frontend JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    const CMP = {
        init: function() {
            this.bindEvents();
            this.initTooltips();
        },

        bindEvents: function() {
            // Product purchase buttons
            $(document).on('click', '.cmp-purchase-btn', this.handlePurchase);
            
            // Download buttons
            $(document).on('click', '.cmp-download-btn', this.handleDownload);
            
            // Filter changes
            $(document).on('change', '.cmp-filter-category, .cmp-filter-price, .cmp-filter-sort', this.handleFilter);
            
            // Pagination
            $(document).on('click', '.cmp-page-btn', this.handlePagination);
            
            // Modal close
            $(document).on('click', '.cmp-modal-close, .cmp-modal-overlay', this.closeModal);
        },

        handlePurchase: function(e) {
            e.preventDefault();
            
            const productId = $(this).data('product-id');
            
            if (!cmpData.isUserLoggedIn) {
                CMP.showToast('Please login to purchase', 'error');
                return;
            }
            
            // Create order via AJAX
            $.ajax({
                url: cmpData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cmp_create_order',
                    nonce: cmpData.nonce,
                    product_id: productId
                },
                success: function(response) {
                    if (response.success) {
                        CMP.showToast('Order created! Redirecting to payment...', 'success');
                        // Redirect to checkout or open payment modal
                        window.location.href = '/checkout?order_id=' + response.data.order_id;
                    } else {
                        CMP.showToast(response.data.message || 'Error creating order', 'error');
                    }
                },
                error: function() {
                    CMP.showToast('An error occurred', 'error');
                }
            });
        },

        handleDownload: function(e) {
            e.preventDefault();
            
            const orderId = $(this).data('order-id');
            
            $.ajax({
                url: cmpData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cmp_download_product',
                    nonce: cmpData.nonce,
                    order_id: orderId
                },
                success: function(response) {
                    if (response.success) {
                        window.open(response.data.download_url, '_blank');
                        CMP.showToast('Download started', 'success');
                    } else {
                        CMP.showToast(response.data.message || 'Download failed', 'error');
                    }
                },
                error: function() {
                    CMP.showToast('An error occurred', 'error');
                }
            });
        },

        handleFilter: function() {
            const category = $('.cmp-filter-category').val();
            const price = $('.cmp-filter-price').val();
            const sort = $('.cmp-filter-sort').val();
            
            let args = {
                page: 1
            };
            
            if (category) args.category = category;
            if (price) args.price = price;
            if (sort) args.sort = sort;
            
            CMP.loadProducts(args);
        },

        handlePagination: function(e) {
            e.preventDefault();
            
            const page = $(this).data('page');
            
            CMP.loadProducts({ page: page });
        },

        loadProducts: function(args) {
            $('#cmp-products-grid').addClass('loading');
            
            $.ajax({
                url: cmpData.restUrl + 'products',
                type: 'GET',
                data: args,
                headers: {
                    'X-WP-Nonce': cmpData.restNonce
                },
                success: function(response) {
                    let html = '';
                    
                    response.products.forEach(function(product) {
                        html += CMP.renderProductCard(product);
                    });
                    
                    $('#cmp-products-grid').html(html).removeClass('loading');
                    
                    // Update pagination
                    CMP.updatePagination(response.pages, response.current_page);
                },
                error: function() {
                    CMP.showToast('Failed to load products', 'error');
                    $('#cmp-products-grid').removeClass('loading');
                }
            });
        },

        renderProductCard: function(product) {
            const priceLabel = product.price > 0 ? 'Purchase' : 'Download';
            const featuredBadge = product.is_featured ? '<span class="cmp-badge cmp-badge-success">Featured</span>' : '';
            
            return `
                <div class="cmp-card cmp-product-card" data-product-id="${product.id}">
                    <div class="cmp-card-image" style="height: 200px; background: #f1f5f9; display: flex; align-items: center; justify-content: center;">
                        ${product.thumbnail ? `<img src="${product.thumbnail}" style="width: 100%; height: 100%; object-fit: cover;" />` : '<span style="color: #94a3b8; font-size: 48px;">📦</span>'}
                    </div>
                    <div class="cmp-card-content" style="padding: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <h3 style="font-size: 18px; font-weight: 600; color: #1e293b; margin: 0;">
                                <a href="${product.url}" style="text-decoration: none; color: inherit;">${product.title}</a>
                            </h3>
                            ${featuredBadge}
                        </div>
                        <p style="color: #64748b; font-size: 14px; margin-bottom: 16px;">${product.excerpt}</p>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span class="cmp-price">$${product.price.toFixed(2)}</span>
                            <button class="cmp-btn cmp-btn-primary cmp-purchase-btn" data-product-id="${product.id}">${priceLabel}</button>
                        </div>
                    </div>
                </div>
            `;
        },

        updatePagination: function(totalPages, currentPage) {
            let html = '';
            
            for (let i = 1; i <= totalPages; i++) {
                const activeClass = i === currentPage ? 'active' : '';
                html += `<button class="cmp-page-btn ${activeClass}" data-page="${i}">${i}</button>`;
            }
            
            $('.cmp-pagination').html(html);
        },

        showToast: function(message, type = 'info') {
            const toast = $('<div class="cmp-toast">' + message + '</div>');
            
            if (type === 'success') toast.addClass('success');
            if (type === 'error') toast.addClass('error');
            
            $('body').append(toast);
            
            setTimeout(function() {
                toast.addClass('show');
            }, 10);
            
            setTimeout(function() {
                toast.removeClass('show');
                setTimeout(function() {
                    toast.remove();
                }, 300);
            }, 3000);
        },

        initTooltips: function() {
            // Initialize any tooltips if needed
        },

        closeModal: function() {
            $('.cmp-modal-overlay').removeClass('active');
        },

        openModal: function(content) {
            $('.cmp-modal-body').html(content);
            $('.cmp-modal-overlay').addClass('active');
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        CMP.init();
    });

    // Expose to global scope
    window.CMP = CMP;

})(jQuery);
