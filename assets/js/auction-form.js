/**
 * Custom Cigar Auction - Form JavaScript (Multi-Step)
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

(function($) {
    'use strict';

    var CCA_AuctionForm = {

        currentStep: 1,
        totalSteps: 7,

        /**
         * Initialize
         */
        init: function() {
            this.dokanImageUpload();
            this.autoGenerateTitle();
            this.closeAlerts();
            this.prepareCascadingDropdowns();
            this.loadExistingImages();
            this.handleProductDelete();
            this.handleListingTypeChange();
            this.initMultiStep();
            this.initCharCounters();
            this.initDeliveryPreference();
            this.initBuyNowToggle();
        },

        /**
         * Initialize multi-step navigation
         */
        initMultiStep: function() {
            var self = this;

            // Next button
            $(document).on('click', '.cca-btn-next', function() {
                var nextStep = parseInt($(this).data('next'));
                if (self.validateCurrentStep()) {
                    self.goToStep(nextStep);
                }
            });

            // Back button
            $(document).on('click', '.cca-btn-prev', function() {
                var prevStep = parseInt($(this).data('prev'));
                self.goToStep(prevStep);
            });
        },

        /**
         * Navigate to a specific step
         */
        goToStep: function(step) {
            var self = this;

            // Hide current step
            $('.cca-form-step.active').removeClass('active');

            // Show target step
            $('.cca-form-step[data-step="' + step + '"]').addClass('active');

            // Update progress bar
            self.updateProgressBar(step);

            // Update current step tracker
            self.currentStep = step;

            // Scroll to top of form
            $('html, body').animate({
                scrollTop: $('.cca-progress-bar').offset().top - 20
            }, 300);
        },

        /**
         * Update progress bar state
         */
        updateProgressBar: function(activeStep) {
            // Reset all steps
            $('.cca-progress-bar .cca-step').removeClass('active completed');
            $('.cca-progress-bar .cca-step-line').removeClass('completed');

            // Set completed and active states
            $('.cca-progress-bar .cca-step').each(function() {
                var stepNum = parseInt($(this).data('step'));
                if (stepNum < activeStep) {
                    $(this).addClass('completed');
                } else if (stepNum === activeStep) {
                    $(this).addClass('active');
                }
            });

            // Set completed lines (lines between completed steps)
            var $lines = $('.cca-progress-bar .cca-step-line');
            $lines.each(function(index) {
                if (index < activeStep - 1) {
                    $(this).addClass('completed');
                }
            });
        },

        /**
         * Initialize character counters for textareas with maxlength
         */
        initCharCounters: function() {
            $('textarea[maxlength]').each(function() {
                var $textarea = $(this);
                var id = $textarea.attr('id');
                var $counter = $('#' + id + '_count');
                var maxLen = parseInt($textarea.attr('maxlength'));

                if ($counter.length) {
                    // Set initial count
                    $counter.text($textarea.val().length);

                    // Update on input
                    $textarea.on('input', function() {
                        var len = $(this).val().length;
                        $counter.text(len);
                        if (len >= maxLen) {
                            $counter.closest('.cca-char-count').addClass('cca-char-limit');
                        } else {
                            $counter.closest('.cca-char-count').removeClass('cca-char-limit');
                        }
                    });
                }
            });
        },

        /**
         * Toggle Buy Now price field and set listing type
         */
        initBuyNowToggle: function() {
            var $buyNowRow = $('#cca-buy-now-price-row');
            var $listingType = $('#cca_listing_type');

            function updateBuyNow() {
                var val = $('input[name="cca_enable_buy_now"]:checked').val();
                if (val === 'yes') {
                    $buyNowRow.show();
                    $listingType.val('both');
                } else {
                    $buyNowRow.hide();
                    $listingType.val('auction');
                    $('#cca_buy_now_price').val('');
                }
            }

            $('input[name="cca_enable_buy_now"]').on('change', updateBuyNow);
            updateBuyNow(); // Set initial state
        },

        /**
         * Initialize delivery preference radio + conditional country pickers
         */
        initDeliveryPreference: function() {
            var $radios = $('input[name="cca_delivery_preference"]');
            var $notAllowedPicker = $('#cca-not-allowed-picker');
            var $allowedPicker = $('#cca-allowed-picker');

            if (!$radios.length) return;

            // Show/hide conditional pickers based on radio selection
            function togglePickers() {
                var val = $('input[name="cca_delivery_preference"]:checked').val();

                if (val === 'not_allowed') {
                    $notAllowedPicker.slideDown(200);
                    $allowedPicker.slideUp(200);
                    // Clear allowed checkboxes
                    $allowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-allowed-multiselect'));
                } else if (val === 'allowed') {
                    $allowedPicker.slideDown(200);
                    $notAllowedPicker.slideUp(200);
                    // Clear not-allowed checkboxes
                    $notAllowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-not-allowed-multiselect'));
                } else {
                    $notAllowedPicker.slideUp(200);
                    $allowedPicker.slideUp(200);
                    // Clear both sets of checkboxes
                    $notAllowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    $allowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-not-allowed-multiselect'));
                    refreshTags($('#cca-allowed-multiselect'));
                }
            }

            $radios.on('change', togglePickers);

            // --- Multi-select dropdown logic for each picker ---
            function initPicker($multiselect) {
                var $tagsArea = $multiselect.find('.cca-multiselect-tags');
                var $filter = $multiselect.find('.cca-country-filter');
                var $dropdownList = $multiselect.find('.cca-dropdown-list');

                // Open dropdown
                $tagsArea.on('click', function(e) {
                    if (!$(e.target).hasClass('cca-tag-remove')) {
                        $multiselect.addClass('cca-open');
                        $filter.focus();
                    }
                });

                // Country checkbox change
                $dropdownList.on('change', '.cca-country-checkbox', function() {
                    refreshTags($multiselect);
                });

                // Remove tag
                $tagsArea.on('click', '.cca-tag-remove', function(e) {
                    e.stopPropagation();
                    var val = $(this).parent().data('value');
                    $dropdownList.find('.cca-country-checkbox[value="' + val + '"]').prop('checked', false);
                    refreshTags($multiselect);
                });

                // Search filter
                $filter.on('input', function() {
                    var query = $(this).val().toLowerCase();
                    $dropdownList.find('.cca-dropdown-item').each(function() {
                        var country = $(this).data('country') || '';
                        $(this).toggle(country.indexOf(query) > -1);
                    });
                });

                // Prevent close when clicking filter
                $filter.on('click', function(e) {
                    e.stopPropagation();
                    $multiselect.addClass('cca-open');
                });
            }

            function refreshTags($multiselect) {
                var $tagsArea = $multiselect.find('.cca-multiselect-tags');
                var $filter = $multiselect.find('.cca-country-filter');
                $tagsArea.find('.cca-tag').remove();

                $multiselect.find('.cca-country-checkbox:checked').each(function() {
                    var val = $(this).val();
                    var label = $(this).closest('.cca-dropdown-item').find('span').text();
                    var $tag = $('<span class="cca-tag" data-value="' + val + '">' +
                        label + '<button type="button" class="cca-tag-remove">&times;</button></span>');
                    $filter.before($tag);
                });

                var count = $tagsArea.find('.cca-tag').length;
                $filter.attr('placeholder', count ? '' : 'Search countries...');
            }

            // Close all dropdowns on outside click
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.cca-multiselect').length) {
                    $('.cca-multiselect').removeClass('cca-open');
                    $('.cca-country-filter').val('');
                    $('.cca-dropdown-list .cca-dropdown-item').show();
                }
            });

            // Init both pickers
            initPicker($('#cca-not-allowed-multiselect'));
            initPicker($('#cca-allowed-multiselect'));

            // Build initial tags
            refreshTags($('#cca-not-allowed-multiselect'));
            refreshTags($('#cca-allowed-multiselect'));
        },

        /**
         * Validate the current step before proceeding
         */
        validateCurrentStep: function() {
            var self = this;
            var isValid = true;

            if (self.currentStep === 1) {
                // Step 1: Brand, Vitola, and Packaging are required
                var brand = $('#cca_brand').val();
                var vitola = $('#cca_vitola').val();
                var packaging = $('#cca_packaging').val();

                if (!brand) {
                    self.highlightField('#cca_brand');
                    isValid = false;
                }
                if (!vitola) {
                    self.highlightField('#cca_vitola');
                    isValid = false;
                }
                if (!packaging) {
                    self.highlightField('#cca_packaging');
                    isValid = false;
                }

                if (!isValid) {
                    self.showStepError('Please select a Brand, Vitola, and Packaging to continue.');
                }
            }

            if (self.currentStep === 3) {
                // Step 3: At least the featured image is required
                var featImageId = $('.dokan-feat-image-id').val();
                if (!featImageId || featImageId === '0' || featImageId === '') {
                    isValid = false;
                    self.showStepError('Please upload at least one photo to continue.');
                }
            }

            return isValid;
        },

        /**
         * Highlight a field with an error state
         */
        highlightField: function(selector) {
            var $field = $(selector);
            $field.css('border-color', '#e74c3c');
            setTimeout(function() {
                $field.css('border-color', '');
            }, 3000);
        },

        /**
         * Show a temporary error message for step validation
         */
        showStepError: function(message) {
            // Remove any existing step errors
            $('.cca-step-error').remove();

            var $error = $('<div class="cca-step-error" style="color: #e74c3c; font-size: 13px; margin-top: 12px; padding: 10px; background: #fdf0ef; border-left: 3px solid #e74c3c;">' + message + '</div>');
            $('.cca-form-step.active .cca-step-content').append($error);

            setTimeout(function() {
                $error.fadeOut(300, function() { $(this).remove(); });
            }, 4000);
        },

        /**
         * Use Dokan's existing image upload functionality
         */
        dokanImageUpload: function() {
            console.log('CCA: Using Dokan image upload functionality');
        },

        /**
         * Auto-generate product title from Year + Brand + Vitola
         */
        autoGenerateTitle: function() {
            var updateTitle = function() {
                var year = $('#cca_year').val();
                var brand = $('#cca_brand').val();
                var vitola = $('#cca_vitola').val();

                if (year && brand && vitola) {
                    var title = year + ' ' + brand + ' ' + vitola;
                    $('#cca_product_title_preview').val(title);
                } else {
                    $('#cca_product_title_preview').val('');
                }
            };

            $('#cca_year, #cca_brand, #cca_vitola').on('change', updateTitle);
            updateTitle();
        },

        /**
         * Prepare cascading dropdowns
         */
        prepareCascadingDropdowns: function() {
            var self = this;

            // Load brands on page load
            self.loadBrands();

            // Brand change -> Load Vitolas
            $('#cca_brand').on('change', function() {
                var brand = $(this).val();

                if (brand) {
                    console.log('CCA: Brand changed to ' + brand);
                    self.loadVitolas(brand);
                } else {
                    $('#cca_vitola').html('<option value="">Select Vitola</option>').prop('disabled', true);
                    $('#cca_packaging').html('<option value="">Select Packaging</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                }
            });

            // Vitola change -> Load Packaging and fill Ring Gauge/Length
            $('#cca_vitola').on('change', function() {
                var brand = $('#cca_brand').val();
                var vitola = $(this).val();

                if (brand && vitola) {
                    console.log('CCA: Vitola changed to ' + vitola);
                    self.loadCigarData(brand, vitola);
                } else {
                    $('#cca_packaging').html('<option value="">Select Packaging</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                }
            });
        },

        /**
         * Load all brands from CSV data
         */
        loadBrands: function() {
            var $brandSelect = $('#cca_brand');
            var currentBrand = $brandSelect.data('current-value') || $brandSelect.val();

            console.log('CCA: Loading brands...');

            $.ajax({
                url: ccaCigarData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_brands',
                    nonce: ccaCigarData.nonce
                },
                beforeSend: function() {
                    $brandSelect.prop('disabled', true);
                },
                success: function(response) {
                    if (response.success && response.data.brands) {
                        var brands = response.data.brands;
                        var options = '<option value="">Select Brand</option>';

                        $.each(brands, function(index, brand) {
                            var selected = (brand === currentBrand) ? ' selected' : '';
                            options += '<option value="' + brand + '"' + selected + '>' + brand + '</option>';
                        });

                        $brandSelect.html(options).prop('disabled', false);
                        console.log('CCA: Loaded ' + brands.length + ' brands');

                        if (currentBrand) {
                            $brandSelect.trigger('change');
                        }
                    } else {
                        console.error('CCA: Failed to load brands');
                    }
                },
                error: function() {
                    console.error('CCA: AJAX error loading brands');
                    $brandSelect.prop('disabled', false);
                }
            });
        },

        /**
         * Load vitolas for a brand
         */
        loadVitolas: function(brand) {
            var $vitolaSelect = $('#cca_vitola');
            var currentVitola = $vitolaSelect.data('current-value') || $vitolaSelect.val();

            console.log('CCA: Loading vitolas for ' + brand);

            $.ajax({
                url: ccaCigarData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_vitolas',
                    brand: brand,
                    nonce: ccaCigarData.nonce
                },
                beforeSend: function() {
                    $vitolaSelect.html('<option value="">Loading...</option>').prop('disabled', true);
                    $('#cca_packaging').html('<option value="">Select Packaging</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                },
                success: function(response) {
                    if (response.success && response.data.vitolas) {
                        var vitolas = response.data.vitolas;
                        var options = '<option value="">Select Vitola</option>';

                        $.each(vitolas, function(index, vitola) {
                            var selected = (vitola === currentVitola) ? ' selected' : '';
                            options += '<option value="' + vitola + '"' + selected + '>' + vitola + '</option>';
                        });

                        $vitolaSelect.html(options).prop('disabled', false);
                        console.log('CCA: Loaded ' + vitolas.length + ' vitolas');

                        if (currentVitola) {
                            $vitolaSelect.trigger('change');
                        }
                    } else {
                        $vitolaSelect.html('<option value="">No vitolas found</option>');
                        console.error('CCA: Failed to load vitolas');
                    }
                },
                error: function() {
                    console.error('CCA: AJAX error loading vitolas');
                    $vitolaSelect.html('<option value="">Error loading vitolas</option>');
                }
            });
        },

        /**
         * Load cigar data (ring gauge, length, packaging options)
         */
        loadCigarData: function(brand, vitola) {
            var $packagingSelect = $('#cca_packaging');
            var currentPackaging = $packagingSelect.data('current-value') || $packagingSelect.val();

            console.log('CCA: Loading cigar data for ' + brand + ' ' + vitola);

            $.ajax({
                url: ccaCigarData.ajaxurl,
                type: 'POST',
                data: {
                    action: 'cca_get_cigar_data',
                    brand: brand,
                    vitola: vitola,
                    nonce: ccaCigarData.nonce
                },
                beforeSend: function() {
                    $packagingSelect.html('<option value="">Loading...</option>').prop('disabled', true);
                    $('#cca_ring_gauge').val('Loading...');
                    $('#cca_length').val('Loading...');
                },
                success: function(response) {
                    if (response.success && response.data) {
                        var data = response.data;

                        $('#cca_ring_gauge').val(data.ring_gauge || '');
                        $('#cca_length').val(data.length || '');

                        if (data.packaging && data.packaging.length > 0) {
                            var options = '<option value="">Select Packaging</option>';

                            $.each(data.packaging, function(index, packaging) {
                                var selected = (packaging === currentPackaging) ? ' selected' : '';
                                options += '<option value="' + packaging + '"' + selected + '>' + packaging + '</option>';
                            });

                            $packagingSelect.html(options).prop('disabled', false);
                            console.log('CCA: Loaded ' + data.packaging.length + ' packaging options');
                        } else {
                            $packagingSelect.html('<option value="">No packaging options found</option>').prop('disabled', true);
                        }

                        console.log('CCA: Ring Gauge: ' + data.ring_gauge + ', Length: ' + data.length);
                    } else {
                        console.error('CCA: Failed to load cigar data');
                        $('#cca_ring_gauge').val('');
                        $('#cca_length').val('');
                        $packagingSelect.html('<option value="">No data found</option>');
                    }
                },
                error: function() {
                    console.error('CCA: AJAX error loading cigar data');
                    $('#cca_ring_gauge').val('');
                    $('#cca_length').val('');
                    $packagingSelect.html('<option value="">Error loading data</option>');
                }
            });
        },

        /**
         * Load existing images in edit mode
         */
        loadExistingImages: function() {
            var featImageId = $('.dokan-feat-image-id').val();
            if (featImageId && featImageId !== '0') {
                var $container = $('.dokan-feat-image-upload');

                if (typeof wp !== 'undefined' && wp.media) {
                    var attachment = wp.media.attachment(featImageId);
                    attachment.fetch().done(function() {
                        var imageUrl = attachment.get('url');
                        if (imageUrl) {
                            $container.find('.instruction-inside').addClass('dokan-hide');
                            $container.find('.image-wrap')
                                .removeClass('dokan-hide')
                                .find('img')
                                .attr('src', imageUrl);
                            console.log('CCA: Featured image loaded: ' + imageUrl);
                        }
                    });
                } else {
                    $.ajax({
                        url: '/wp-json/wp/v2/media/' + featImageId,
                        type: 'GET',
                        success: function(response) {
                            if (response.source_url) {
                                $container.find('.instruction-inside').addClass('dokan-hide');
                                $container.find('.image-wrap')
                                    .removeClass('dokan-hide')
                                    .find('img')
                                    .attr('src', response.source_url);
                                console.log('CCA: Featured image loaded via REST API');
                            }
                        },
                        error: function() {
                            console.log('CCA: Could not load featured image');
                        }
                    });
                }
            }

            var galleryIds = $('#product_image_gallery').val();
            if (galleryIds) {
                console.log('CCA: Gallery images present: ' + galleryIds);
            }
        },

        /**
         * Close alerts
         */
        closeAlerts: function() {
            $(document).on('click', '.dokan-close', function(e) {
                e.preventDefault();
                $(this).closest('.dokan-alert').fadeOut(300, function() {
                    $(this).remove();
                });
            });
        },

        /**
         * Handle product delete
         */
        handleProductDelete: function() {
            $(document).on('click', '.cca-delete-product', function(e) {
                e.preventDefault();

                var productId = $(this).data('product-id');
                var $button = $(this);
                var $row = $button.closest('tr');

                if (!confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                    return;
                }

                $button.prop('disabled', true).addClass('loading');

                $.ajax({
                    url: ccaAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cca_delete_product',
                        product_id: productId,
                        nonce: ccaAjax.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            $row.fadeOut(300, function() {
                                $(this).remove();

                                if ($('.product-listing-table tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        } else {
                            alert('Error: ' + (response.data.message || 'Could not delete product'));
                            $button.prop('disabled', false).removeClass('loading');
                        }
                    },
                    error: function() {
                        alert('Error: Could not delete product. Please try again.');
                        $button.prop('disabled', false).removeClass('loading');
                    }
                });
            });
        },

        /**
         * Handle listing type change to show/hide Buy Now price field
         */
        handleListingTypeChange: function() {
            var $listingType = $('#cca_listing_type');
            var $auctionFields = $('#cca-auction-fields');
            var $buyNowPriceField = $('#cca-buy-now-price-field');

            var toggleFields = function() {
                var listingType = $listingType.val();

                if (listingType === 'auction') {
                    $buyNowPriceField.slideUp(300);
                    $auctionFields.slideDown(300);
                    $('#cca_buy_now_price').prop('required', false);
                } else if (listingType === 'both') {
                    $buyNowPriceField.slideDown(300);
                    $auctionFields.slideDown(300);
                    $('#cca_buy_now_price').prop('required', true);
                } else {
                    $buyNowPriceField.hide();
                    $auctionFields.hide();
                    $('#cca_buy_now_price').prop('required', false);
                }
            };

            $listingType.on('change', toggleFields);
            toggleFields();
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        CCA_AuctionForm.init();
    });

})(jQuery);
