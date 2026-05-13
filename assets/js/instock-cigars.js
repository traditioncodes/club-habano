/**
 * Instock Cigars JavaScript
 *
 * Handles AJAX add to cart, brand search, and interactivity
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Instock Cigars functionality
     */
    var CCAInstockCigars = {

        /**
         * Initialize
         */
        init: function() {
            this.createModal();
            this.bindEvents();
            /* Brand search/checkbox handled by shared brand-filter.js */
        },

        /**
         * Create the permission denied modal (hidden by default)
         */
        createModal: function() {
            var modalHtml =
                '<div id="cca-permission-modal" class="cca-modal-overlay" style="display:none;">' +
                    '<div class="cca-modal-content">' +
                        '<button class="cca-modal-close" type="button">&times;</button>' +
                        '<div class="cca-modal-body">' +
                            '<p class="cca-modal-message"></p>' +
                        '</div>' +
                        '<div class="cca-modal-footer">' +
                            '<a href="#" class="cca-modal-btn-primary" style="display:none;">View Memberships</a>' +
                            '<button type="button" class="cca-modal-btn-secondary cca-modal-close-btn">OK</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            $('body').append(modalHtml);
        },

        /**
         * Show modal with a message
         */
        showModal: function(message, linkUrl, linkText) {
            var $modal = $('#cca-permission-modal');
            $modal.find('.cca-modal-message').text(message);

            if (linkUrl) {
                $modal.find('.cca-modal-btn-primary')
                    .attr('href', linkUrl)
                    .text(linkText || 'View Memberships')
                    .show();
            } else {
                $modal.find('.cca-modal-btn-primary').hide();
            }

            $modal.fadeIn(200);
        },

        /**
         * Hide modal
         */
        hideModal: function() {
            $('#cca-permission-modal').fadeOut(200);
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;

            // Load More button click
            $(document).on('click', '.cca-instock-wrapper .cca-load-more-btn', function(e) {
                e.preventDefault();
                self.loadMore($(this));
            });

            // Handle Add to Cart button click - intercept BEFORE WooCommerce
            $(document).on('click', '.cca-instock-wrapper .cca-btn-cart', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation(); // Stop WooCommerce's handler from firing

                var $button = $(this);
                var productId = $button.data('product_id');
                var $row = $button.closest('.cca-product-row');

                // Check permission client-side first
                if (typeof ccaInstockData !== 'undefined') {
                    if (ccaInstockData.isLoggedIn !== 'yes') {
                        self.showModal(
                            'Please sign in or register to purchase cigars.',
                            ccaInstockData.loginUrl,
                            'Sign In'
                        );
                        return false;
                    }

                    if (ccaInstockData.canBuyNow !== 'yes') {
                        self.showModal(
                            'You need a Gentleman or above subscription to add this item to your cart.',
                            ccaInstockData.membershipUrl,
                            'View Memberships'
                        );
                        return false;
                    }
                }

                // Prevent double clicks
                if ($button.hasClass('loading')) {
                    return false;
                }

                $button.addClass('loading');
                var originalText = $button.text();
                $button.text('ADDING...');

                // Use WooCommerce AJAX add to cart
                $.ajax({
                    type: 'POST',
                    url: typeof wc_add_to_cart_params !== 'undefined' ? wc_add_to_cart_params.ajax_url : '/wp-admin/admin-ajax.php',
                    data: {
                        action: 'woocommerce_add_to_cart',
                        product_id: productId,
                        quantity: 1
                    },
                    success: function(response) {
                        if (response.error) {
                            $button.removeClass('loading');
                            $button.text(originalText);

                            // Show error in modal
                            var errorMsg = 'Unable to add item to cart. Please try again.';
                            if (response.notices) {
                                errorMsg = $('<div>').html(response.notices).text();
                            }
                            self.showModal(errorMsg);
                            return;
                        }

                        // Trigger WooCommerce added to cart event
                        $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);

                        // Update button
                        $button.removeClass('loading').addClass('added');
                        $button.text('ADDED!');

                        // Highlight row briefly
                        $row.css('background-color', '#e8f5e9');

                        setTimeout(function() {
                            $button.removeClass('added');
                            $button.text(originalText);
                            $row.css('background-color', '');
                        }, 2000);
                    },
                    error: function() {
                        $button.removeClass('loading');
                        $button.text(originalText);
                        self.showModal('Unable to add item to cart. Please try again.');
                    }
                });

                return false;
            });

            // Modal close handlers
            $(document).on('click', '.cca-modal-close, .cca-modal-close-btn', function(e) {
                e.preventDefault();
                self.hideModal();
            });

            // Close modal on overlay click
            $(document).on('click', '.cca-modal-overlay', function(e) {
                if ($(e.target).hasClass('cca-modal-overlay')) {
                    self.hideModal();
                }
            });

            // Close modal on Escape key
            $(document).on('keydown', function(e) {
                if (e.keyCode === 27) {
                    self.hideModal();
                }
            });

            // Add keyboard navigation for brand labels
            $('.cca-brand-label').on('keydown', function(e) {
                if (e.keyCode === 13 || e.keyCode === 32) {
                    e.preventDefault();
                    var $checkbox = $(this).find('.cca-brand-checkbox');
                    $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
                }
            });

            // Add keyboard navigation for product rows - trigger add to cart
            $(document).on('keydown', '.cca-product-row', function(e) {
                if (e.keyCode === 13) {
                    $(this).find('.cca-btn-cart').trigger('click');
                }
            });
        },

        /**
         * Load More in-stock cigars via AJAX
         */
        loadMore: function($button) {
            var $tbody = $('.cca-instock-table tbody');

            // Get current state from data attributes
            var currentPage = parseInt($tbody.data('page')) || 1;
            var perPage = parseInt($tbody.data('per-page')) || 50;
            var orderby = $tbody.data('orderby') || 'title';
            var brands = $tbody.data('brands') || '';
            var minPrice = $tbody.data('min-price');
            var maxPrice = $tbody.data('max-price');

            // Prevent double clicks
            if ($button.hasClass('loading')) {
                return false;
            }

            // Update button state
            $button.addClass('loading');
            var originalText = $button.text();
            $button.text($button.data('loading-text') || 'Loading...');

            // Make AJAX request
            $.ajax({
                type: 'POST',
                url: ccaInstockData.ajaxurl,
                data: {
                    action: 'cca_load_more_instock',
                    nonce: ccaInstockData.nonce,
                    page: currentPage + 1,
                    per_page: perPage,
                    orderby: orderby,
                    brands: brands,
                    min_price: minPrice !== undefined ? minPrice : '',
                    max_price: maxPrice !== undefined ? maxPrice : ''
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        // Append new rows to tbody
                        $tbody.append(response.data.html);

                        // Update page number
                        $tbody.data('page', currentPage + 1);

                        // Hide button if no more products
                        if (!response.data.has_more) {
                            $button.fadeOut();
                        }
                    } else if (!response.data.has_more) {
                        $button.fadeOut();
                    }

                    // Reset button state
                    $button.removeClass('loading');
                    $button.text(originalText);
                },
                error: function() {
                    // Reset button state on error
                    $button.removeClass('loading');
                    $button.text(originalText);
                    console.error('Error loading more products');
                }
            });

            return false;
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if ($('.cca-instock-wrapper').length) {
            CCAInstockCigars.init();
        }
    });

})(jQuery);
