/**
 * Instock Cigars Carousel (Rare Lots)
 *
 * Swiper carousel for in-stock cigar products.
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var CCAInstockCarousel = {

        init: function() {
            this.initCarousels();
            this.bindEvents();
        },

        initCarousels: function() {
            var self = this;
            $('.cca-instock-carousel-wrapper').each(function() {
                self.initSingleCarousel($(this));
            });
        },

        initSingleCarousel: function($carousel) {
            var $swiperContainer = $carousel.find('.cca-instock-swiper');
            if (!$swiperContainer.length) {
                return;
            }

            var autoplayDelay = parseInt($carousel.data('autoplay'), 10) || 0;
            var slidesPerView = parseInt($carousel.data('slides-per-view'), 10) || 3;

            var swiper = new Swiper($swiperContainer[0], {
                slidesPerView: 1,
                slidesPerGroup: 1,
                spaceBetween: 16,
                loop: false,
                watchOverflow: true,
                autoplay: autoplayDelay > 0 ? {
                    delay: autoplayDelay,
                    disableOnInteraction: false,
                    pauseOnMouseEnter: true
                } : false,
                navigation: {
                    nextEl: $carousel.find('.cca-instock-next')[0],
                    prevEl: $carousel.find('.cca-instock-prev')[0]
                },
                breakpoints: {
                    576: {
                        slidesPerView: 2,
                        slidesPerGroup: 1,
                        spaceBetween: 16
                    },
                    992: {
                        slidesPerView: slidesPerView,
                        slidesPerGroup: 1,
                        spaceBetween: 20
                    }
                }
            });

            $carousel.data('swiper', swiper);
        },

        bindEvents: function() {
            var self = this;
            $(document).on('click', '.cca-instock-btn-cart', function(e) {
                e.preventDefault();
                self.addToCart($(this));
            });
        },

        addToCart: function($button) {
            var productId = $button.data('product_id');
            if ($button.hasClass('loading')) {
                return false;
            }

            $button.addClass('loading');
            var originalText = $button.text();
            $button.text('ADDING...');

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
                        $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);
                        $button.removeClass('loading').addClass('added');
                        $button.text('ADDED!');
                        setTimeout(function() {
                            $button.removeClass('added');
                            $button.text(originalText);
                        }, 2000);
                    }
                },
                error: function() {
                    window.location.href = $button.attr('href');
                }
            });

            return false;
        }
    };

    $(document).ready(function() {
        if ($('.cca-instock-carousel-wrapper').length) {
            CCAInstockCarousel.init();
        }
    });

})(jQuery);
