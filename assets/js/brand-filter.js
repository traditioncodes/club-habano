/**
 * Shared Brand Filter - Multi-Select Dropdown
 *
 * Standardized brand filter used across all archive pages
 * (Live Auctions, Accessories, In Stock Cigars)
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var CCABrandFilter = {

        /**
         * Initialize all multiselect filter dropdowns on the page
         */
        init: function() {
            var self = this;

            $('.cca-brand-filter .cca-multiselect').each(function() {
                self.initDropdown($(this));
            });

            // Close dropdowns when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.cca-multiselect').length) {
                    $('.cca-multiselect').removeClass('open');
                }
            });

            // Close on Escape key
            $(document).on('keydown', function(e) {
                if (e.keyCode === 27) {
                    $('.cca-multiselect').removeClass('open');
                }
            });
        },

        /**
         * Initialize a single dropdown instance
         */
        initDropdown: function($dropdown) {
            var self = this;
            var $trigger = $dropdown.find('.cca-multiselect-trigger');
            var $text = $dropdown.find('.cca-multiselect-text');
            var $search = $dropdown.find('.cca-multiselect-search-input');
            var $checkboxes = $dropdown.find('.cca-multiselect-checkbox');
            var $brandFilter = $dropdown.closest('.cca-brand-filter');
            var baseUrl = $brandFilter.data('base-url');
            var existingParams = $brandFilter.data('params') || '';
            var filterKey = $brandFilter.data('filter-key') || 'brands';

            // Store default text before updateTriggerText modifies it
            $dropdown.data('defaultText', $text.text().trim());

            // Toggle dropdown on trigger click
            $trigger.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                var wasOpen = $dropdown.hasClass('open');

                // Close all other dropdowns
                $('.cca-multiselect').not($dropdown).removeClass('open');

                // Toggle this one
                $dropdown.toggleClass('open');

                // Focus search when opening
                if (!wasOpen) {
                    setTimeout(function() {
                        $search.focus();
                    }, 50);
                }
            });

            // Search filtering
            $search.on('input', function() {
                var query = $(this).val().toLowerCase().trim();

                $dropdown.find('.cca-multiselect-item').each(function() {
                    var name = $(this).data('filter-name') || '';
                    if (!query || name.indexOf(query) !== -1) {
                        $(this).removeClass('cca-ms-hidden');
                    } else {
                        $(this).addClass('cca-ms-hidden');
                    }
                });
            });

            // Prevent search clicks from closing the dropdown
            $search.on('click', function(e) {
                e.stopPropagation();
            });

            // Checkbox change - navigate with updated filters
            $checkboxes.on('change', function() {
                var $checkbox = $(this);
                var $item = $checkbox.closest('.cca-multiselect-item');

                if ($checkbox.is(':checked')) {
                    $item.addClass('active');
                } else {
                    $item.removeClass('active');
                }

                // Update trigger text
                self.updateTriggerText($dropdown);

                // Navigate after short delay for multi-selection
                clearTimeout(window.ccaBrandFilterTimeout);
                window.ccaBrandFilterTimeout = setTimeout(function() {
                    self.navigateWithFilters($brandFilter, baseUrl, existingParams, filterKey);
                }, 600);
            });

            // Update trigger text on load
            self.updateTriggerText($dropdown);
        },

        /**
         * Update the trigger button text based on selected items
         */
        updateTriggerText: function($dropdown) {
            var $checked = $dropdown.find('.cca-multiselect-checkbox:checked');
            var $text = $dropdown.find('.cca-multiselect-text');
            var defaultText = $dropdown.data('defaultText') || 'Select';
            var count = $checked.length;

            if (count === 0) {
                $text.text(defaultText);
            } else if (count === 1) {
                var name = $checked.first().closest('.cca-multiselect-item').find('.cca-multiselect-name').text();
                $text.text(name);
            } else {
                $text.text(count + ' selected');
            }
        },

        /**
         * Build URL with filter params and navigate
         */
        navigateWithFilters: function($brandFilter, baseUrl, existingParams, filterKey) {
            var selected = [];
            $brandFilter.find('.cca-multiselect-checkbox:checked').each(function() {
                selected.push($(this).val());
            });

            var url = baseUrl;
            var params = [];

            if (existingParams) {
                params.push(existingParams);
            }

            if (selected.length > 0) {
                params.push(filterKey + '=' + selected.join(','));
            }

            // Preserve price filter params from current URL
            var currentUrl = new URL(window.location.href);
            var minPrice = currentUrl.searchParams.get('min_price');
            var maxPrice = currentUrl.searchParams.get('max_price');
            if (minPrice) {
                params.push('min_price=' + encodeURIComponent(minPrice));
            }
            if (maxPrice) {
                params.push('max_price=' + encodeURIComponent(maxPrice));
            }

            if (params.length > 0) {
                url += '?' + params.join('&');
            }

            window.location.href = url;
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if ($('.cca-brand-filter').length) {
            CCABrandFilter.init();
        }
    });

})(jQuery);
