/**
 * Admin JS: Cigar Specs Management & Migration
 */
(function ($) {
    'use strict';

    // ---------------------------------------------------------------
    // Packaging Repeater (Add/Edit form)
    // ---------------------------------------------------------------

    $(document).on('click', '#cca-add-packaging', function () {
        var row = $(
            '<div class="cca-packaging-row">' +
                '<input type="text" name="packaging[]" class="regular-text" placeholder="e.g. Dress box of 25 cigars">' +
                '<button type="button" class="button button-small cca-remove-packaging">&times;</button>' +
            '</div>'
        );
        $('#cca-packaging-repeater').append(row);
        row.find('input').focus();
    });

    $(document).on('click', '.cca-remove-packaging', function () {
        var container = $('#cca-packaging-repeater');
        if (container.find('.cca-packaging-row').length > 1) {
            $(this).closest('.cca-packaging-row').remove();
        } else {
            // Keep at least one row, just clear the input.
            $(this).closest('.cca-packaging-row').find('input').val('');
        }
    });

    // ---------------------------------------------------------------
    // Image Picker (Edit form) — uses WP Media Library
    // ---------------------------------------------------------------

    var ccaMediaFrame = null;

    $(document).on('click', '#cca-select-image', function (e) {
        e.preventDefault();

        if (typeof wp === 'undefined' || !wp.media) {
            window.console && console.error('CCA: wp.media is not available. Media library scripts failed to load.');
            alert('Media library failed to load. Please reload the page and try again.');
            return;
        }

        if (ccaMediaFrame) {
            ccaMediaFrame.open();
            return;
        }

        ccaMediaFrame = wp.media({
            title: (ccaAdmin && ccaAdmin.i18n && ccaAdmin.i18n.mediaTitle) || 'Choose Cigar Image',
            button: { text: (ccaAdmin && ccaAdmin.i18n && ccaAdmin.i18n.mediaButton) || 'Use this image' },
            library: { type: 'image' },
            multiple: false
        });

        ccaMediaFrame.on('select', function () {
            var att = ccaMediaFrame.state().get('selection').first().toJSON();
            var url = (att.sizes && att.sizes.medium && att.sizes.medium.url) || att.url;

            $('#cca-image-id').val(att.id);
            $('.cca-image-preview').html('<img src="' + url + '" alt="">');
            $('#cca-select-image').text('Change Image');
            $('#cca-remove-image').show();
            $('.cca-image-picker').attr('data-has-image', '1');
        });

        ccaMediaFrame.open();
    });

    $(document).on('click', '#cca-remove-image', function (e) {
        e.preventDefault();
        $('#cca-image-id').val('');
        $('.cca-image-preview').empty();
        $('#cca-select-image').text('Select Image');
        $(this).hide();
        $('.cca-image-picker').attr('data-has-image', '0');
    });

    // ---------------------------------------------------------------
    // Delete Spec (List page)
    // ---------------------------------------------------------------

    $(document).on('click', '.cca-delete-spec', function () {
        var $btn = $(this);
        var specId = $btn.data('spec-id');

        if (!confirm(ccaAdmin.i18n.confirmDelete)) {
            return;
        }

        $btn.prop('disabled', true).text('...');

        $.post(ccaAdmin.ajaxUrl, {
            action: 'cca_admin_delete_spec',
            nonce: ccaAdmin.nonce,
            spec_id: specId
        }, function (response) {
            if (response.success) {
                $btn.closest('tr').fadeOut(300, function () {
                    $(this).remove();
                });
            } else {
                alert(response.data.message || 'Delete failed.');
                $btn.prop('disabled', false).text('Delete');
            }
        }).fail(function () {
            alert('Request failed.');
            $btn.prop('disabled', false).text('Delete');
        });
    });

    // ---------------------------------------------------------------
    // Run Migration (Migration page)
    // ---------------------------------------------------------------

    $(document).on('click', '#cca-run-migration', function () {
        var $btn = $(this);

        if (!confirm(ccaAdmin.i18n.confirmMigration)) {
            return;
        }

        $btn.prop('disabled', true);
        $('#cca-migration-status').show();
        $('#cca-migration-result').hide();

        $.post(ccaAdmin.ajaxUrl, {
            action: 'cca_admin_run_migration',
            nonce: ccaAdmin.nonce
        }, function (response) {
            $('#cca-migration-status').hide();

            if (response.success) {
                var d = response.data;
                $('#cca-migration-result')
                    .html(
                        '<div class="notice notice-success inline"><p><strong>Migration complete!</strong></p>' +
                        '<ul style="list-style:disc;margin-left:20px;">' +
                        '<li>Brands created: ' + d.brands_created + '</li>' +
                        '<li>Brands already existed: ' + d.brands_existed + '</li>' +
                        '<li>Specs inserted: ' + d.specs_inserted + '</li>' +
                        '<li>Specs skipped (duplicates): ' + d.specs_skipped + '</li>' +
                        '</ul>' +
                        '<p><a href="' + window.location.href + '" class="button">Reload Page</a></p>' +
                        '</div>'
                    )
                    .show();
            } else {
                $('#cca-migration-result')
                    .html('<div class="notice notice-error inline"><p>' + (response.data.message || 'Migration failed.') + '</p></div>')
                    .show();
                $btn.prop('disabled', false);
            }
        }).fail(function () {
            $('#cca-migration-status').hide();
            $('#cca-migration-result')
                .html('<div class="notice notice-error inline"><p>Request failed. Please try again.</p></div>')
                .show();
            $btn.prop('disabled', false);
        });
    });

})(jQuery);
