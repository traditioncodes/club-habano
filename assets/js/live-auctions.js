/**
 * Live Auctions Archive JavaScript
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Initialize live auctions functionality
     */
    var CCALiveAuctions = {

        /**
         * Initialize
         */
        init: function() {
            this.initCountdowns();
            this.bindEvents();
        },

        /**
         * Initialize countdown timers
         */
        initCountdowns: function() {
            var self = this;

            // Update countdowns immediately
            self.updateCountdowns();

            // Update countdowns every second for real-time updates
            setInterval(function() {
                self.updateCountdowns();
            }, 1000);
        },

        /**
         * Update all countdown timers
         */
        updateCountdowns: function() {
            var self = this;

            $('.cca-time-remaining').each(function() {
                var $this = $(this);
                var endTimestamp = parseInt($this.attr('data-end-timestamp'));
                var timezoneOffset = parseInt($this.attr('data-timezone-offset')) || 0;

                // Skip if no timestamp
                if (!endTimestamp) {
                    return;
                }

                // Calculate remaining time using site's timezone
                // Get UTC timestamp and add timezone offset to match site time
                var nowTimestamp = Math.floor(Date.now() / 1000) + timezoneOffset;
                var remainingSeconds = endTimestamp - nowTimestamp;

                // Format and update display
                var formattedTime = self.formatTimeRemaining(remainingSeconds);
                $this.text(formattedTime);
            });
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;

            // Add keyboard navigation support
            $('.cca-auction-item').on('keydown', function(e) {
                // Enter key on card navigates to product
                if (e.keyCode === 13) {
                    var link = $(this).find('.cca-auction-title a').attr('href');
                    if (link) {
                        window.location.href = link;
                    }
                }
            });

            // Add loading state when clicking Bid button
            $('.cca-btn-primary').on('click', function() {
                $(this).closest('.cca-auction-item').addClass('loading');
            });

            // Handle Buy Now (Add to Cart) button
            $(document).on('click', '.cca-add-to-cart', function(e) {
                e.preventDefault();
                var $button = $(this);
                var productId = $button.data('product_id');
                var $card = $button.closest('.cca-auction-item');

                // Prevent double clicks
                if ($button.hasClass('loading')) {
                    return false;
                }

                $button.addClass('loading');
                $card.addClass('loading');

                // Use WooCommerce AJAX add to cart
                $.ajax({
                    type: 'POST',
                    url: wc_add_to_cart_params ? wc_add_to_cart_params.ajax_url : '/wp-admin/admin-ajax.php',
                    data: {
                        action: 'woocommerce_add_to_cart',
                        product_id: productId,
                        quantity: 1
                    },
                    success: function(response) {
                        if (response.error && response.product_url) {
                            // Redirect to product page if there's an issue
                            window.location = response.product_url;
                        } else {
                            // Trigger WooCommerce added to cart event
                            $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);

                            // Update button text temporarily
                            var originalText = $button.text();
                            $button.text('Added!');

                            setTimeout(function() {
                                $button.text(originalText);
                                $button.removeClass('loading');
                                $card.removeClass('loading');
                            }, 1500);
                        }
                    },
                    error: function() {
                        // Fallback: redirect to add-to-cart URL
                        window.location.href = $button.attr('href');
                    }
                });

                return false;
            });
        },

        /**
         * Format time remaining with 2-unit display
         * Shows Days+Hours, Hours+Minutes, or Minutes+Seconds
         *
         * @param {number} totalSeconds Seconds remaining
         * @return {string} Formatted time string
         */
        formatTimeRemaining: function(totalSeconds) {
            if (totalSeconds <= 0) {
                return 'Ended';
            }

            var days = Math.floor(totalSeconds / 86400);
            var hours = Math.floor((totalSeconds % 86400) / 3600);
            var minutes = Math.floor((totalSeconds % 3600) / 60);
            var seconds = totalSeconds % 60;

            // Format with 2 units based on time scale
            if (days > 0) {
                // Show Days + Hours
                return days + ' ' + (days === 1 ? 'Day' : 'Days') + ' ' +
                       hours + ' ' + (hours === 1 ? 'Hour' : 'Hours') + ' remaining';
            } else if (hours > 0) {
                // Show Hours + Minutes
                return hours + ' ' + (hours === 1 ? 'Hour' : 'Hours') + ' ' +
                       minutes + ' ' + (minutes === 1 ? 'Minute' : 'Minutes') + ' remaining';
            } else {
                // Show Minutes + Seconds
                return minutes + ' ' + (minutes === 1 ? 'Minute' : 'Minutes') + ' ' +
                       seconds + ' ' + (seconds === 1 ? 'Second' : 'Seconds') + ' remaining';
            }
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        // Only initialize if auction grid exists
        if ($('.cca-auctions-grid').length) {
            CCALiveAuctions.init();
        }
    });

})(jQuery);
