/**
 * Live Auctions Grid JavaScript
 *
 * Handles countdown timers, Load More AJAX, and interactivity for the auction grid
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

(function($) {
    'use strict';

    /**
     * Live Auctions Grid functionality
     */
    var CCALiveAuctionsGrid = {

        /**
         * Storage key for view preference
         */
        storageKey: 'cca_auctions_view',

        /**
         * Set of visible timer elements (for performance)
         */
        visibleTimers: new Set(),

        /**
         * Initialize
         */
        init: function() {
            this.initCountdowns();
            this.initViewSwitcher();
            this.bindEvents();
        },

        /**
         * Initialize view switcher
         */
        initViewSwitcher: function() {
            var self = this;
            var savedView = localStorage.getItem(self.storageKey) || 'grid';

            // Migrate old view preferences
            if (savedView === 'grid-large' || savedView === 'grid-small') {
                savedView = 'grid';
            }

            // Apply saved view on load
            self.setView(savedView);
        },

        /**
         * Set the current view mode
         */
        setView: function(viewMode) {
            var self = this;
            var $grid = $('.cca-grid');
            var $buttons = $('.cca-view-btn');

            // Remove all view mode classes
            $grid.removeClass('cca-view-mode-list cca-view-mode-grid');

            // Add the selected view mode class
            $grid.addClass('cca-view-mode-' + viewMode);

            // Update button active states
            $buttons.removeClass('active');
            $buttons.filter('[data-view="' + viewMode + '"]').addClass('active');

            // Save preference to localStorage
            localStorage.setItem(self.storageKey, viewMode);
        },

        /**
         * Initialize countdown timers with IntersectionObserver for performance
         */
        initCountdowns: function() {
            var self = this;

            // Use IntersectionObserver to only update visible timers
            if ('IntersectionObserver' in window) {
                self.timerObserver = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            self.visibleTimers.add(entry.target);
                        } else {
                            self.visibleTimers.delete(entry.target);
                        }
                    });
                }, { rootMargin: '100px' });

                // Observe all existing timers
                $('.cca-grid-wrapper .cca-time-remaining').each(function() {
                    self.timerObserver.observe(this);
                });
            }

            // Update countdowns immediately
            self.updateCountdowns();

            // Update countdowns every second for real-time updates
            setInterval(function() {
                self.updateCountdowns();
            }, 1000);
        },

        /**
         * Observe new timer elements (called after Load More appends tiles)
         */
        observeNewTimers: function($container) {
            var self = this;
            if (self.timerObserver) {
                $container.find('.cca-time-remaining').each(function() {
                    self.timerObserver.observe(this);
                });
            }
        },

        /**
         * Update countdown timers (only visible ones when observer is active)
         */
        updateCountdowns: function() {
            var self = this;

            // If IntersectionObserver is available, only update visible timers
            var timers;
            if (self.timerObserver && self.visibleTimers.size > 0) {
                timers = self.visibleTimers;
            } else {
                // Fallback: update all timers
                timers = [];
                $('.cca-grid-wrapper .cca-time-remaining').each(function() {
                    timers.push(this);
                });
            }

            timers.forEach(function(el) {
                var $this = $(el);
                var endTimestamp = parseInt($this.attr('data-end-timestamp'));
                var timezoneOffset = parseInt($this.attr('data-timezone-offset')) || 0;

                // Skip if no timestamp
                if (!endTimestamp) {
                    return;
                }

                // Calculate remaining time using site's timezone
                var nowTimestamp = Math.floor(Date.now() / 1000) + timezoneOffset;
                var remainingSeconds = endTimestamp - nowTimestamp;

                // Format and update display
                var formattedTime = self.formatTimeRemaining(remainingSeconds);
                $this.text(formattedTime);

                // Add urgency class if less than 1 hour
                var $timer = $this.closest('.cca-carousel-timer');
                if (remainingSeconds <= 3600 && remainingSeconds > 0) {
                    $timer.addClass('cca-timer-urgent');
                } else {
                    $timer.removeClass('cca-timer-urgent');
                }
            });
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;

            // View switcher click handler
            $('.cca-view-btn').on('click', function(e) {
                e.preventDefault();
                var viewMode = $(this).data('view');
                self.setView(viewMode);
            });

            // Load More button click
            $(document).on('click', '.cca-grid-wrapper .cca-load-more-btn', function(e) {
                e.preventDefault();
                self.loadMore($(this));
            });

            // Add keyboard navigation support
            $(document).on('keydown', '.cca-grid-tile .cca-carousel-card', function(e) {
                if (e.keyCode === 13) {
                    var link = $(this).find('.cca-carousel-title a').attr('href');
                    if (link) {
                        window.location.href = link;
                    }
                }
            });

            // Add loading state when clicking Bid button
            $(document).on('click', '.cca-carousel-btn-bid', function() {
                $(this).closest('.cca-carousel-card').addClass('loading');
            });

            // Handle Buy Now (Add to Cart) button
            $(document).on('click', '.cca-grid-wrapper .cca-carousel-btn-buy', function(e) {
                e.preventDefault();
                var $button = $(this);
                var productId = $button.data('product_id');
                var $card = $button.closest('.cca-carousel-card');

                // Prevent double clicks
                if ($button.hasClass('loading')) {
                    return false;
                }

                $button.addClass('loading');
                $card.addClass('loading');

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
                        if (response.error && response.product_url) {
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
         * Load More auctions via AJAX
         */
        loadMore: function($button) {
            var self = this;
            var $grid = $('.cca-grid');

            // Get current state from data attributes
            var currentPage = parseInt($grid.data('page')) || 1;
            var perPage = parseInt($grid.data('per-page')) || 12;
            var orderby = $grid.data('orderby') || 'date';
            var brands = $grid.data('brands') || '';
            var ringGauge = $grid.data('ring-gauge') || '';
            var length = $grid.data('length') || '';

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
                url: ccaLiveAuctions.ajaxurl,
                data: {
                    action: 'cca_load_more_auctions',
                    nonce: ccaLiveAuctions.nonce,
                    page: currentPage + 1,
                    per_page: perPage,
                    orderby: orderby,
                    brands: brands,
                    ring_gauge: ringGauge,
                    length: length
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        // Create a temporary container to hold new tiles
                        var $newTiles = $(response.data.html);

                        // Append new tiles to grid
                        $grid.append($newTiles);

                        // Update page number
                        $grid.data('page', currentPage + 1);

                        // Observe new timers for IntersectionObserver
                        $newTiles.each(function() {
                            self.observeNewTimers($(this));
                        });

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
                    console.error('Error loading more auctions');
                }
            });

            return false;
        },

        /**
         * Format time remaining with compact display
         *
         * @param {number} totalSeconds Seconds remaining
         * @return {string} Formatted time string
         */
        formatTimeRemaining: function(totalSeconds) {
            if (totalSeconds <= 0) {
                return 'Auction Ended';
            }

            var days = Math.floor(totalSeconds / 86400);
            var hours = Math.floor((totalSeconds % 86400) / 3600);
            var minutes = Math.floor((totalSeconds % 3600) / 60);
            var seconds = totalSeconds % 60;

            // Format with 2 units based on time scale
            if (days > 0) {
                return days + ' ' + (days === 1 ? 'Day' : 'Days') + ' ' +
                       hours + ' ' + (hours === 1 ? 'Hr' : 'Hrs') + ' Remaining';
            } else if (hours > 0) {
                return hours + ' ' + (hours === 1 ? 'Hr' : 'Hrs') + ' ' +
                       minutes + ' ' + (minutes === 1 ? 'Min' : 'Mins') + ' Remaining';
            } else {
                return minutes + ' ' + (minutes === 1 ? 'Min' : 'Mins') + ' ' +
                       seconds + ' ' + (seconds === 1 ? 'Sec' : 'Secs') + ' Remaining';
            }
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if ($('.cca-grid-wrapper').length) {
            CCALiveAuctionsGrid.init();
        }
    });

})(jQuery);
