/**
 * Auction Grid & Carousel - Timer Initialization
 *
 * Handles countdown timers for auction tiles (grid and carousel)
 *
 * @package Custom_Cigar_Auction
 * @version 1.1.0
 */

(function($) {
    'use strict';

    /**
     * Initialize countdown timers for auction grid and carousel
     */
    function initCountdownTimers() {
        // Support both grid and carousel wrappers
        $('.cca-auction-grid-wrapper .cca-time-remaining, .cca-carousel-wrapper .cca-time-remaining').each(function() {
            var $timer = $(this);
            var endTimestamp = parseInt($timer.data('end-timestamp'), 10);
            var timezoneOffset = parseInt($timer.data('timezone-offset'), 10) || 0;

            if (!endTimestamp) {
                return;
            }

            function updateTimer() {
                var now = Math.floor(Date.now() / 1000);
                var diff = endTimestamp - now;

                if (diff <= 0) {
                    $timer.text('Auction Ended');
                    return;
                }

                var days = Math.floor(diff / 86400);
                var hours = Math.floor((diff % 86400) / 3600);
                var minutes = Math.floor((diff % 3600) / 60);
                var seconds = diff % 60;

                var timeString;
                if (days > 0) {
                    timeString = days + ' D ' + hours + ' HR';
                } else if (hours > 0) {
                    timeString = hours + ' HR ' + minutes + ' M';
                } else {
                    timeString = minutes + ' M ' + seconds + ' S';
                }

                $timer.text(timeString);
            }

            // Initial update
            updateTimer();

            // Update every second
            setInterval(updateTimer, 1000);
        });
    }

    /**
     * Document ready
     */
    $(document).ready(function() {
        initCountdownTimers();
    });

    // Re-initialize on AJAX content load (for infinite scroll, etc.)
    $(document).on('ajaxComplete', function() {
        initCountdownTimers();
    });

})(jQuery);
