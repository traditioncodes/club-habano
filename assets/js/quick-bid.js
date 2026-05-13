(function($) {
    'use strict';

    $(document).ready(function() {
        var $quickBid = $('.cca-quick-bid');
        if (!$quickBid.length) {
            return;
        }

        $quickBid.on('click', '.cca-quick-bid-btn', function(e) {
            e.preventDefault();

            var $btn = $(this);
            var increment = parseFloat($btn.data('increment'));

            // Read the current minimum bid from the custom bid input's min attribute.
            // This value is kept up-to-date by the auction plugin's AJAX response.
            var $bidInput = $('#uwa_bid_value');
            var minBid = parseFloat($bidInput.attr('min')) || 0;
            var newBid = minBid + increment;

            // Round to 2 decimal places.
            newBid = Math.round(newBid * 100) / 100;

            // Set the value in the custom bid input and trigger the existing bid submission.
            $bidInput.val(newBid);
            $('#placebidbutton').trigger('click');
        });
    });
})(jQuery);
