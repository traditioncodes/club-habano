/**
 * Related Accessories Carousel JavaScript
 *
 * Initializes Swiper carousel for related products
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Related Accessories Carousel
     */
    var CCARelatedCarousel = {

        /**
         * Initialize
         */
        init: function() {
            this.initCarousels();
            this.bindEvents();
        },

        /**
         * Initialize all carousels on the page
         */
        initCarousels: function() {
            var self = this;

            $('.cca-related-carousel').each(function() {
                self.initSingleCarousel($(this));
            });
        },

        /**
         * Initialize a single carousel
         */
        initSingleCarousel: function($carousel) {
            var carouselId = $carousel.attr('id');
            var $swiperContainer = $carousel.find('.cca-related-swiper');

            if (!$swiperContainer.length) {
                return;
            }

            // Get settings from data attributes
            var autoplayDelay = parseInt($carousel.data('autoplay')) || 5000;
            var slidesPerView = parseInt($carousel.data('slides-per-view')) || 4;

            // Initialize Swiper
            var swiper = new Swiper($swiperContainer[0], {
                slidesPerView: 1,
                slidesPerGroup: 1,
                spaceBetween: 20,
                loop: false,
                watchOverflow: true,
                autoplay: autoplayDelay > 0 ? {
                    delay: autoplayDelay,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true
                } : false,
                navigation: {
                    nextEl: $carousel.find('.cca-related-next')[0],
                    prevEl: $carousel.find('.cca-related-prev')[0],
                },
                breakpoints: {
                    // >= 480px
                    480: {
                        slidesPerView: 2,
                        slidesPerGroup: 1,
                        spaceBetween: 20
                    },
                    // >= 768px
                    768: {
                        slidesPerView: 3,
                        slidesPerGroup: 1,
                        spaceBetween: 25
                    },
                    // >= 992px
                    992: {
                        slidesPerView: slidesPerView,
                        slidesPerGroup: 1,
                        spaceBetween: 25
                    }
                }
            });

            // Store reference
            $carousel.data('swiper', swiper);
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            var self = this;

            // Add to Cart button click
            $(document).on('click', '.cca-related-tile .cca-accessory-btn', function(e) {
                e.preventDefault();
                self.addToCart($(this));
            });
        },

        /**
         * Add to Cart via AJAX
         */
        addToCart: function($button) {
            var productId = $button.data('product_id');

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
        if ($('.cca-related-carousel').length) {
            CCARelatedCarousel.init();
        }
    });

})(jQuery);
