<?php
/**
 * Shortcode Wrapper - Replaces Dokan's new-product template
 *
 * This template is loaded instead of Dokan's default new-product.php
 * and simply outputs our custom shortcode
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Output the custom shortcode
echo do_shortcode( '[cca_add_auction_product]' );
