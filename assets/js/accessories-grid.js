/**
 * Accessories Grid JavaScript
 *
 * Handles Load More AJAX and Add to Cart functionality
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Accessories Grid functionality
     */
    var CCAAccessoriesGrid = {

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;

            // Accordion toggle click
            $(document).on('click', '.cca-accordion-toggle', function(e) {
                e.preventDefault();
                self.toggleAccordion($(this));
            });

            // Load More button click
            $(document).on('click', '.cca-load-more-btn', function(e) {
                e.preventDefault();
                self.loadMore($(this));
            });

            // Add to Cart button click (exclude VIEW buttons)
            $(document).on('click', '.cca-accessories-wrapper .cca-accessory-btn:not(.cca-accessory-btn-view)', function(e) {
                e.preventDefault();
                self.addToCart($(this));
            });
        },

        /**
         * Toggle accordion open/close
         */
        toggleAccordion: function($button) {
            var $header = $button.closest('.cca-accordion-header');
            var $content = $header.next('.cca-accordion-content');
            var isExpanded = $button.attr('aria-expanded') === 'true';

            // Toggle state
            if (isExpanded) {
                $button.attr('aria-expanded', 'false');
                $header.removeClass('expanded');
                $content.removeClass('open');
            } else {
                $button.attr('aria-expanded', 'true');
                $header.addClass('expanded');
                $content.addClass('open');
            }
        },

        /* Brand search/checkbox handled by shared brand-filter.js */

        /**
         * Load More products via AJAX
         */
        loadMore: function($button) {
            var self = this;
            var $grid = $('.cca-accessories-grid');

            // Get current state
            var currentPage = parseInt($grid.data('page')) || 1;
            var perPage = parseInt($grid.data('per-page')) || 12;
            var orderby = $grid.data('orderby') || 'menu_order';
            var category = parseInt($grid.data('category')) || 0;
            var brands = $grid.data('brands') || '';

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
                url: ccaAccessories.ajaxurl,
                data: {
                    action: 'cca_load_more_accessories',
                    nonce: ccaAccessories.nonce,
                    page: currentPage + 1,
                    per_page: perPage,
                    orderby: orderby,
                    category: category,
                    brands: brands
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        // Append new products to grid
                        $grid.append(response.data.html);

                        // Update page number
                        $grid.data('page', currentPage + 1);

                        // Hide button if no more products
                        if (!response.data.has_more) {
                            $button.fadeOut();
                        }
                    } else if (!response.data.has_more) {
                        // No more products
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
        },

        /**
         * Add to Cart via AJAX
         */
        addToCart: function($button) {
            var productId = $button.data('product_id');
            var $tile = $button.closest('.cca-accessory-tile');

            // Prevent double clicks
            if ($button.hasClass('loading')) {
                return false;
            }

            // Update button state
            $button.addClass('loading');
            var originalText = $button.text();
            $button.text('ADDING...');

            // Make AJAX request
            $.ajax({
                type: 'POST',
                url: typeof wc_add_to_cart_params !== 'undefined' ? wc_add_to_cart_params.ajax_url : '/wp-admin/admin-ajax.php',
                data: {
                    action: 'woocommerce_add_to_cart',
                    product_id: productId,
                    quantity: 1
                },
                success: function(response) {
                    if (response.error && response.product_url) {
                        // Product requires options, redirect to product page
                        window.location = response.product_url;
                    } else {
                        // Trigger WooCommerce added to cart event
                        $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);

                        // Update button
                        $button.removeClass('loading').addClass('added');
                        $button.text('ADDED!');

                        // Reset after delay
                        setTimeout(function() {
                            $button.removeClass('added');
                            $button.text(originalText);
                        }, 2000);
                    }
                },
                error: function() {
                    // Fallback: redirect to add-to-cart URL
                    window.location.href = $button.attr('href');
                }
            });

            return false;
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if ($('.cca-accessories-wrapper').length) {
            CCAAccessoriesGrid.init();
        }
    });

})(jQuery);
