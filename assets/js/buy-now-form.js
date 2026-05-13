/**
 * Buy Now Cigars Form
 *
 * Multi-step navigation, cascading dropdowns, delivery picker, validation.
 * Reuses the same AJAX endpoints as the auction form (cca_get_brands, etc).
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

(function($) {
    'use strict';

    var CCA_BuyNowForm = {

        currentStep: 1,
        totalSteps: 4,

        /**
         * Initialize the form
         */
        init: function() {
            var self = this;

            this.initMultiStep();
            this.prepareCascadingDropdowns();
            this.loadBrands();
            this.initDeliveryPreference();
        },

        // -----------------------------------------------
        // Multi-Step Navigation
        // -----------------------------------------------

        initMultiStep: function() {
            var self = this;

            $(document).on('click', '.cca-btn-next', function() {
                var nextStep = parseInt($(this).data('next'));
                if (self.validateCurrentStep()) {
                    self.goToStep(nextStep);
                }
            });

            $(document).on('click', '.cca-btn-prev', function() {
                var prevStep = parseInt($(this).data('prev'));
                self.goToStep(prevStep);
            });
        },

        goToStep: function(step) {
            if (step < 1 || step > this.totalSteps) {
                return;
            }

            this.currentStep = step;

            // Hide all steps, show target
            $('.cca-form-step').removeClass('active');
            $('.cca-form-step-' + step).addClass('active');

            // Update progress bar
            this.updateProgressBar(step);

            // Scroll to top of form
            $('html, body').animate({
                scrollTop: $('.cca-auction-form-area').offset().top - 100
            }, 300);
        },

        updateProgressBar: function(step) {
            $('.cca-progress-bar .cca-step').each(function() {
                var stepNum = parseInt($(this).data('step'));
                $(this).removeClass('active completed');

                if (stepNum < step) {
                    $(this).addClass('completed');
                } else if (stepNum === step) {
                    $(this).addClass('active');
                }
            });
        },

        // -----------------------------------------------
        // Validation
        // -----------------------------------------------

        validateCurrentStep: function() {
            var step = this.currentStep;

            switch (step) {
                case 1:
                    if (!$('#cca_brand').val()) {
                        this.showStepError('Please select a Brand.');
                        this.highlightField('#cca_brand');
                        return false;
                    }
                    if (!$('#cca_vitola').val()) {
                        this.showStepError('Please select a Vitola.');
                        this.highlightField('#cca_vitola');
                        return false;
                    }
                    if (!$('#cca_packaging').val()) {
                        this.showStepError('Please select a Packaging option.');
                        this.highlightField('#cca_packaging');
                        return false;
                    }
                    break;

                case 2:
                    if (!$('#cca_year').val()) {
                        this.showStepError('Please select a Year.');
                        this.highlightField('#cca_year');
                        return false;
                    }
                    break;

                case 4:
                    var price = parseFloat($('#cca_buy_now_price').val());
                    if (!price || price <= 0) {
                        this.showStepError('Please enter a valid price.');
                        this.highlightField('#cca_buy_now_price');
                        return false;
                    }
                    var qty = parseInt($('#cca_stock_qty').val());
                    if (!qty || qty < 1) {
                        this.showStepError('Please enter a stock quantity of at least 1.');
                        this.highlightField('#cca_stock_qty');
                        return false;
                    }
                    break;
            }

            // Clear any previous error
            $('.cca-step-error').remove();
            return true;
        },

        highlightField: function(selector) {
            var $field = $(selector);
            $field.css('border-color', '#dc3545');
            setTimeout(function() {
                $field.css('border-color', '');
            }, 3000);
        },

        showStepError: function(message) {
            $('.cca-step-error').remove();
            var $error = $('<div class="cca-step-error dokan-alert dokan-alert-danger" style="margin-bottom: 15px;">' + message + '</div>');
            $('.cca-form-step.active .cca-step-content').prepend($error);
        },

        // -----------------------------------------------
        // Cascading Dropdowns (Brand → Vitola → Packaging)
        // -----------------------------------------------

        prepareCascadingDropdowns: function() {
            var self = this;

            $('#cca_brand').on('change', function() {
                var brand = $(this).val();
                if (brand) {
                    self.loadVitolas(brand);
                } else {
                    $('#cca_vitola').html('<option value="">Select a Brand first</option>').prop('disabled', true);
                    $('#cca_packaging').html('<option value="">Select a Vitola first</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                }
            });

            $('#cca_vitola').on('change', function() {
                var brand = $('#cca_brand').val();
                var vitola = $(this).val();
                if (brand && vitola) {
                    self.loadCigarData(brand, vitola);
                } else {
                    $('#cca_packaging').html('<option value="">Select a Vitola first</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                }
            });
        },

        loadBrands: function() {
            var self = this;
            var $brand = $('#cca_brand');
            var currentValue = $brand.data('current-value') || '';

            $.ajax({
                url: ccaBuyNowData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_brands',
                    nonce: ccaBuyNowData.nonce
                },
                success: function(response) {
                    if (response.success && response.data.brands) {
                        var brands = response.data.brands;
                        var html = '<option value="">Select a Brand</option>';
                        $.each(brands, function(i, brand) {
                            var selected = (brand === currentValue) ? ' selected' : '';
                            html += '<option value="' + brand + '"' + selected + '>' + brand + '</option>';
                        });
                        $brand.html(html);

                        // If edit mode, trigger vitola load
                        if (currentValue) {
                            self.loadVitolas(currentValue);
                        }
                    } else {
                        $brand.html('<option value="">No brands found</option>');
                    }
                },
                error: function() {
                    $brand.html('<option value="">Error loading brands</option>');
                }
            });
        },

        loadVitolas: function(brand) {
            var self = this;
            var $vitola = $('#cca_vitola');
            var currentValue = $vitola.data('current-value') || '';

            $vitola.html('<option value="">Loading...</option>').prop('disabled', true);
            $('#cca_packaging').html('<option value="">Select a Vitola first</option>').prop('disabled', true);

            $.ajax({
                url: ccaBuyNowData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_vitolas',
                    nonce: ccaBuyNowData.nonce,
                    brand: brand
                },
                success: function(response) {
                    if (response.success && response.data.vitolas && response.data.vitolas.length > 0) {
                        var vitolas = response.data.vitolas;
                        var html = '<option value="">Select a Vitola</option>';
                        $.each(vitolas, function(i, vitola) {
                            var selected = (vitola === currentValue) ? ' selected' : '';
                            html += '<option value="' + vitola + '"' + selected + '>' + vitola + '</option>';
                        });
                        $vitola.html(html).prop('disabled', false);

                        // If edit mode, trigger packaging load
                        if (currentValue) {
                            self.loadCigarData(brand, currentValue);
                        }
                    } else {
                        $vitola.html('<option value="">No vitolas found</option>');
                    }
                },
                error: function() {
                    $vitola.html('<option value="">Error loading vitolas</option>');
                }
            });
        },

        loadCigarData: function(brand, vitola) {
            var $packaging = $('#cca_packaging');
            var currentValue = $packaging.data('current-value') || '';

            $packaging.html('<option value="">Loading...</option>').prop('disabled', true);

            $.ajax({
                url: ccaBuyNowData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_cigar_data',
                    nonce: ccaBuyNowData.nonce,
                    brand: brand,
                    vitola: vitola
                },
                success: function(response) {
                    if (response.success && response.data) {
                        // Fill ring gauge and length
                        if (response.data.ring_gauge) {
                            $('#cca_ring_gauge').val(response.data.ring_gauge);
                        }
                        if (response.data.length) {
                            $('#cca_length').val(response.data.length);
                        }

                        // Fill packaging
                        if (response.data.packaging && response.data.packaging.length > 0) {
                            var html = '<option value="">Select Packaging</option>';
                            $.each(response.data.packaging, function(i, pkg) {
                                var selected = (pkg === currentValue) ? ' selected' : '';
                                html += '<option value="' + pkg + '"' + selected + '>' + pkg + '</option>';
                            });
                            $packaging.html(html).prop('disabled', false);
                        } else {
                            $packaging.html('<option value="">No packaging options</option>');
                        }
                    }
                },
                error: function() {
                    $packaging.html('<option value="">Error loading data</option>');
                }
            });
        },

        // -----------------------------------------------
        // Delivery Preference (country pickers)
        // -----------------------------------------------

        initDeliveryPreference: function() {
            var self = this;

            // Toggle pickers based on radio selection
            function togglePickers() {
                var val = $('input[name="cca_delivery_preference"]:checked').val();

                $('#cca-not-allowed-picker').hide();
                $('#cca-allowed-picker').hide();

                if (val === 'not_allowed') {
                    $('#cca-not-allowed-picker').show();
                } else if (val === 'allowed') {
                    $('#cca-allowed-picker').show();
                }
            }

            $('input[name="cca_delivery_preference"]').on('change', togglePickers);

            // Country search filtering
            $(document).on('input', '.cca-country-filter', function() {
                var query = $(this).val().toLowerCase();
                var $list = $(this).closest('.cca-multiselect').find('.cca-dropdown-list');

                $list.find('.cca-dropdown-item').each(function() {
                    var country = $(this).data('country') || '';
                    if (!query || country.indexOf(query) !== -1) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });

            // Toggle dropdown on input focus/click
            $(document).on('focus click', '.cca-country-filter', function(e) {
                e.stopPropagation();
                $(this).closest('.cca-multiselect').addClass('cca-open');
            });

            // Close dropdown on outside click
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.cca-multiselect').length) {
                    $('.cca-multiselect').removeClass('cca-open');
                }
            });

            // Country checkbox change → add/remove tag
            $(document).on('change', '.cca-country-checkbox', function() {
                var $checkbox = $(this);
                var code = $checkbox.val();
                var name = $checkbox.closest('.cca-dropdown-item').find('span').text();
                var $tags = $checkbox.closest('.cca-multiselect').find('.cca-multiselect-tags');

                if ($checkbox.is(':checked')) {
                    var tag = '<span class="cca-tag" data-value="' + code + '">' + name + '<button type="button" class="cca-tag-remove">&times;</button></span>';
                    $tags.find('.cca-country-filter').before(tag);
                } else {
                    $tags.find('.cca-tag[data-value="' + code + '"]').remove();
                }
            });

            // Remove tag → uncheck checkbox
            $(document).on('click', '.cca-tag-remove', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $tag = $(this).closest('.cca-tag');
                var code = $tag.data('value');
                var $multiselect = $tag.closest('.cca-multiselect');

                $multiselect.find('.cca-country-checkbox[value="' + code + '"]').prop('checked', false);
                $tag.remove();
            });
        }
    };

    /**
     * Document ready
     */
    $(document).ready(function() {
        if ($('.cca-auction-form').length && $('input[name="cca_item_type"][value="buy_now_cigar"]').length) {
            CCA_BuyNowForm.init();
        }
    });

})(jQuery);
