/**
 * Price Range Slider
 *
 * Dual-handle price slider for In Stock Cigars sidebar.
 * Reads data attributes from .cca-price-filter container.
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var CCAPriceSlider = {

        init: function() {
            var $container = $('.cca-price-filter');
            if (!$container.length) {
                return;
            }

            this.$container = $container;
            this.baseUrl    = $container.data('base-url');
            this.params     = $container.data('params') || '';
            this.rangeMin   = parseFloat($container.data('range-min')) || 0;
            this.rangeMax   = parseFloat($container.data('range-max')) || 0;

            this.$minInput  = $container.find('.cca-price-range-min');
            this.$maxInput  = $container.find('.cca-price-range-max');
            this.$fill      = $container.find('.cca-price-slider-fill');
            this.$valMin    = $container.find('.cca-price-val-min');
            this.$valMax    = $container.find('.cca-price-val-max');
            this.$applyBtn  = $container.find('.cca-price-apply-btn');

            // Store initial values to detect changes
            this.initialMin = parseFloat(this.$minInput.val());
            this.initialMax = parseFloat(this.$maxInput.val());

            this.bindEvents();
            this.updateSlider();
        },

        bindEvents: function() {
            var self = this;

            this.$minInput.on('input', function() {
                var minVal = parseFloat(self.$minInput.val());
                var maxVal = parseFloat(self.$maxInput.val());

                // Clamp: min handle can't exceed max
                if (minVal > maxVal) {
                    self.$minInput.val(maxVal);
                }

                self.updateSlider();
            });

            this.$maxInput.on('input', function() {
                var minVal = parseFloat(self.$minInput.val());
                var maxVal = parseFloat(self.$maxInput.val());

                // Clamp: max handle can't go below min
                if (maxVal < minVal) {
                    self.$maxInput.val(minVal);
                }

                self.updateSlider();
            });

            this.$applyBtn.on('click', function() {
                self.navigateWithPrice();
            });
        },

        updateSlider: function() {
            var minVal = parseFloat(this.$minInput.val());
            var maxVal = parseFloat(this.$maxInput.val());
            var range  = this.rangeMax - this.rangeMin;

            if (range <= 0) {
                return;
            }

            // Calculate fill bar position (percentage)
            var leftPct  = ((minVal - this.rangeMin) / range) * 100;
            var rightPct = ((maxVal - this.rangeMin) / range) * 100;

            this.$fill.css({
                left:  leftPct + '%',
                width: (rightPct - leftPct) + '%'
            });

            // Update displayed values
            this.$valMin.text('$' + Math.round(minVal).toLocaleString('en-US'));
            this.$valMax.text('$' + Math.round(maxVal).toLocaleString('en-US'));

            // Pulse the Apply button when values differ from initial state
            if (minVal !== this.initialMin || maxVal !== this.initialMax) {
                this.$applyBtn.addClass('cca-price-changed');
            } else {
                this.$applyBtn.removeClass('cca-price-changed');
            }
        },

        navigateWithPrice: function() {
            var minVal = parseFloat(this.$minInput.val());
            var maxVal = parseFloat(this.$maxInput.val());

            var url = this.baseUrl;
            var params = [];

            // Start with existing params (orderby etc.)
            if (this.params) {
                params.push(this.params);
            }

            // Re-include current brand selection from URL
            var currentUrl = new URL(window.location.href);
            var brands = currentUrl.searchParams.get('brands');
            if (brands) {
                params.push('brands=' + encodeURIComponent(brands));
            }

            // Add price params (omit if at range extremes for clean URLs)
            if (minVal > this.rangeMin) {
                params.push('min_price=' + Math.round(minVal));
            }
            if (maxVal < this.rangeMax) {
                params.push('max_price=' + Math.round(maxVal));
            }

            if (params.length > 0) {
                url += '?' + params.join('&');
            }

            window.location.href = url;
        }
    };

    $(document).ready(function() {
        CCAPriceSlider.init();
    });

})(jQuery);
