/**
 * Custom Cigar Auction - Accessories Form JavaScript (Multi-Step)
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

(function($) {
    'use strict';

    var CCA_AccessoriesForm = {

        currentStep: 1,
        totalSteps: 4,

        /**
         * Initialize
         */
        init: function() {
            this.initFeaturedImage();
            this.initGalleryImages();
            this.closeAlerts();
            this.handleProductDelete();
            this.initMultiStep();
            this.initDeliveryPreference();
        },

        /**
         * Initialize multi-step navigation
         */
        initMultiStep: function() {
            var self = this;

            // Next button
            $(document).on('click', '.cca-accessory-form .cca-btn-next', function() {
                var nextStep = parseInt($(this).data('next'));
                if (self.validateCurrentStep()) {
                    self.goToStep(nextStep);
                }
            });

            // Back button
            $(document).on('click', '.cca-accessory-form .cca-btn-prev', function() {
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
            $('.cca-accessory-form .cca-form-step.active').removeClass('active');

            // Show target step
            $('.cca-accessory-form .cca-form-step[data-step="' + step + '"]').addClass('active');

            // Update progress bar
            self.updateProgressBar(step);

            // Update current step tracker
            self.currentStep = step;

            // Scroll to top of form
            $('html, body').animate({
                scrollTop: $('.cca-accessory-form .cca-progress-bar').offset().top - 20
            }, 300);
        },

        /**
         * Update progress bar state
         */
        updateProgressBar: function(activeStep) {
            $('.cca-progress-bar .cca-step').removeClass('active completed');
            $('.cca-progress-bar .cca-step-line').removeClass('completed');

            $('.cca-progress-bar .cca-step').each(function() {
                var stepNum = parseInt($(this).data('step'));
                if (stepNum < activeStep) {
                    $(this).addClass('completed');
                } else if (stepNum === activeStep) {
                    $(this).addClass('active');
                }
            });

            var $lines = $('.cca-progress-bar .cca-step-line');
            $lines.each(function(index) {
                if (index < activeStep - 1) {
                    $(this).addClass('completed');
                }
            });
        },

        /**
         * Validate the current step before proceeding
         */
        validateCurrentStep: function() {
            var self = this;
            var isValid = true;

            if (self.currentStep === 1) {
                var title = $('#cca_accessory_title').val();
                var desc = $('#cca_accessory_description').val();
                var cat = $('#cca_accessory_category').val();
                var brand = $('#cca_accessory_brand').val();
                var loc = $('#cca_product_location').val();

                if (!title) { self.highlightField('#cca_accessory_title'); isValid = false; }
                if (!desc) { self.highlightField('#cca_accessory_description'); isValid = false; }
                if (!cat) { self.highlightField('#cca_accessory_category'); isValid = false; }
                if (!brand) { self.highlightField('#cca_accessory_brand'); isValid = false; }
                if (!loc) { self.highlightField('#cca_product_location'); isValid = false; }

                if (!isValid) {
                    self.showStepError('Please fill in all required fields to continue.');
                }
            }

            if (self.currentStep === 2) {
                // Step 2: At least the featured image is required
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
            $('.cca-step-error').remove();

            var $error = $('<div class="cca-step-error" style="color: #e74c3c; font-size: 13px; margin-top: 12px; padding: 10px; background: #fdf0ef; border-left: 3px solid #e74c3c;">' + message + '</div>');
            $('.cca-accessory-form .cca-form-step.active .cca-step-content').append($error);

            setTimeout(function() {
                $error.fadeOut(300, function() { $(this).remove(); });
            }, 4000);
        },

        /**
         * Initialize delivery preference radio + conditional country pickers
         */
        initDeliveryPreference: function() {
            var $radios = $('input[name="cca_delivery_preference"]');
            var $notAllowedPicker = $('#cca-not-allowed-picker');
            var $allowedPicker = $('#cca-allowed-picker');

            if (!$radios.length) return;

            function togglePickers() {
                var val = $('input[name="cca_delivery_preference"]:checked').val();

                if (val === 'not_allowed') {
                    $notAllowedPicker.slideDown(200);
                    $allowedPicker.slideUp(200);
                    $allowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-allowed-multiselect'));
                } else if (val === 'allowed') {
                    $allowedPicker.slideDown(200);
                    $notAllowedPicker.slideUp(200);
                    $notAllowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-not-allowed-multiselect'));
                } else {
                    $notAllowedPicker.slideUp(200);
                    $allowedPicker.slideUp(200);
                    $notAllowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    $allowedPicker.find('.cca-country-checkbox').prop('checked', false);
                    refreshTags($('#cca-not-allowed-multiselect'));
                    refreshTags($('#cca-allowed-multiselect'));
                }
            }

            $radios.on('change', togglePickers);

            function initPicker($multiselect) {
                var $tagsArea = $multiselect.find('.cca-multiselect-tags');
                var $filter = $multiselect.find('.cca-country-filter');
                var $dropdownList = $multiselect.find('.cca-dropdown-list');

                $tagsArea.on('click', function(e) {
                    if (!$(e.target).hasClass('cca-tag-remove')) {
                        $multiselect.addClass('cca-open');
                        $filter.focus();
                    }
                });

                $dropdownList.on('change', '.cca-country-checkbox', function() {
                    refreshTags($multiselect);
                });

                $tagsArea.on('click', '.cca-tag-remove', function(e) {
                    e.stopPropagation();
                    var val = $(this).parent().data('value');
                    $dropdownList.find('.cca-country-checkbox[value="' + val + '"]').prop('checked', false);
                    refreshTags($multiselect);
                });

                $filter.on('input', function() {
                    var query = $(this).val().toLowerCase();
                    $dropdownList.find('.cca-dropdown-item').each(function() {
                        var country = $(this).data('country') || '';
                        $(this).toggle(country.indexOf(query) > -1);
                    });
                });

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

            initPicker($('#cca-not-allowed-multiselect'));
            initPicker($('#cca-allowed-multiselect'));
            refreshTags($('#cca-not-allowed-multiselect'));
            refreshTags($('#cca-allowed-multiselect'));
        },

        /**
         * Featured image upload using WordPress media uploader
         */
        initFeaturedImage: function() {
            var frame;

            $(document).on('click', '.dokan-feat-image-btn', function(e) {
                e.preventDefault();

                var $container = $(this).closest('.dokan-feat-image-upload');

                if (frame) {
                    frame.open();
                    return;
                }

                frame = wp.media({
                    title: 'Select Product Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });

                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    var imageUrl = attachment.sizes && attachment.sizes.medium
                        ? attachment.sizes.medium.url
                        : attachment.url;

                    $container.find('.dokan-feat-image-id').val(attachment.id);
                    $container.find('.instruction-inside').addClass('dokan-hide');
                    $container.find('.image-wrap')
                        .removeClass('dokan-hide')
                        .find('img')
                        .attr('src', imageUrl);
                });

                frame.open();
            });

            $(document).on('click', '.dokan-remove-feat-image', function(e) {
                e.preventDefault();

                var $container = $(this).closest('.dokan-feat-image-upload');
                $container.find('.dokan-feat-image-id').val('');
                $container.find('.image-wrap').addClass('dokan-hide').find('img').attr('src', '');
                $container.find('.instruction-inside').removeClass('dokan-hide');
            });
        },

        /**
         * Gallery image upload using WordPress media uploader
         */
        initGalleryImages: function() {
            var galleryFrame;

            $(document).on('click', '.add-product-images', function(e) {
                e.preventDefault();

                if (galleryFrame) {
                    galleryFrame.open();
                    return;
                }

                galleryFrame = wp.media({
                    title: 'Add Gallery Images',
                    button: { text: 'Add to gallery' },
                    multiple: true
                });

                galleryFrame.on('select', function() {
                    var attachments = galleryFrame.state().get('selection').toJSON();
                    var $list = $('.product_images');
                    var $input = $('#product_image_gallery');
                    var currentIds = $input.val() ? $input.val().split(',') : [];

                    $.each(attachments, function(i, attachment) {
                        if (currentIds.indexOf(String(attachment.id)) === -1) {
                            currentIds.push(attachment.id);

                            var thumbUrl = attachment.sizes && attachment.sizes.thumbnail
                                ? attachment.sizes.thumbnail.url
                                : attachment.url;

                            var $li = $('<li class="image" data-attachment_id="' + attachment.id + '">' +
                                '<img src="' + thumbUrl + '" />' +
                                '<a href="#" class="action-delete" title="Delete image">&times;</a>' +
                                '</li>');

                            $list.append($li);
                        }
                    });

                    $input.val(currentIds.filter(Boolean).join(','));
                });

                galleryFrame.open();
            });

            $(document).on('click', '.product_images .action-delete', function(e) {
                e.preventDefault();

                var $li = $(this).closest('li');
                var removeId = String($li.data('attachment_id'));
                var $input = $('#product_image_gallery');
                var currentIds = $input.val() ? $input.val().split(',') : [];

                currentIds = currentIds.filter(function(id) {
                    return id !== removeId;
                });

                $input.val(currentIds.join(','));
                $li.fadeOut(200, function() { $(this).remove(); });
            });
        },

        /**
         * Close alert messages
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
         * Handle product delete from listing
         */
        handleProductDelete: function() {
            $(document).on('click', '.cca-delete-product', function(e) {
                e.preventDefault();

                var productId = $(this).data('product-id');
                var $button = $(this);
                var $row = $button.closest('tr');

                if (!confirm('Are you sure you want to delete this accessory? This action cannot be undone.')) {
                    return;
                }

                $button.prop('disabled', true).addClass('loading');

                $.ajax({
                    url: ccaAccessoriesData.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cca_delete_product',
                        product_id: productId,
                        nonce: ccaAccessoriesData.nonce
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
        }
    };

    $(document).ready(function() {
        CCA_AccessoriesForm.init();
    });

})(jQuery);
