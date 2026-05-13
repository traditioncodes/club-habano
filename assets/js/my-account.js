/**
 * My Account dashboard — client-side behavior.
 *
 * Shell only at this stage. Handles:
 *   - Action dropdown menus on table rows (placeholder toggle)
 *
 * Data wiring (Active Bids, Watchlist, Listings, Recent Orders) lands in
 * follow-up phases.
 *
 * @package Custom_Cigar_Auction
 */

(function ($) {
    'use strict';

    $(function () {
        var $dashboard = $('.cca-myaccount-dashboard');
        if (!$dashboard.length) {
            return;
        }

        // Placeholder action button — closes any other open menus and toggles
        // its own. When data wiring lands, each row gets a real menu populated
        // with section-specific actions (cancel bid, remove from watchlist, etc.).
        $dashboard.on('click', '.cca-myaccount-action', function (e) {
            e.preventDefault();
            var $btn = $(this);
            $dashboard.find('.cca-myaccount-action').not($btn).removeClass('is-open');
            $btn.toggleClass('is-open');
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('.cca-myaccount-action').length) {
                $dashboard.find('.cca-myaccount-action').removeClass('is-open');
            }
        });
    });
})(jQuery);
