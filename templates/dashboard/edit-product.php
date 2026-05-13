<?php
/**
 * Edit Cigar Auction Product Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get product ID
$product_id = isset( $product_id ) ? absint( $product_id ) : 0;

if ( ! $product_id ) {
    echo '<div class="dokan-alert dokan-alert-danger">';
    echo esc_html__( 'Invalid product ID.', 'custom-cigar-auction' );
    echo '</div>';
    return;
}

// Check if user owns this product
$post = get_post( $product_id );
if ( ! $post || $post->post_author != get_current_user_id() ) {
    echo '<div class="dokan-alert dokan-alert-danger">';
    echo esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' );
    echo '</div>';
    return;
}

// Load existing product data
$product = wc_get_product( $product_id );
$edit_data = array(
    'product_id'        => $product_id,
    'title'             => get_the_title( $product_id ),
    'short_description' => $post->post_excerpt,
    'description'       => $post->post_content,
    'featured_image'    => get_post_thumbnail_id( $product_id ),
    'gallery_images'    => get_post_meta( $product_id, '_product_image_gallery', true ),
    'product_status'    => $post->post_status,

    // Cigar-specific fields
    'item_type'         => get_post_meta( $product_id, '_cca_item_type', true ),
    'maker'             => get_post_meta( $product_id, '_cca_maker', true ),
    'maker_country'     => get_post_meta( $product_id, '_cca_maker_country', true ),
    'cigar_country'     => get_post_meta( $product_id, '_cca_cigar_country', true ),
    'year'              => get_post_meta( $product_id, '_cca_year', true ),
    'unknown_year'      => get_post_meta( $product_id, '_cca_unknown_year', true ),
    'brand'             => get_post_meta( $product_id, '_cca_brand', true ),
    'vitola'            => get_post_meta( $product_id, '_cca_vitola', true ),
    'ring_gauge'        => get_post_meta( $product_id, '_cca_ring_gauge', true ),
    'length'            => get_post_meta( $product_id, '_cca_length', true ),
    'packaging'         => get_post_meta( $product_id, '_cca_packaging', true ),
    'listing_type'      => get_post_meta( $product_id, '_cca_listing_type', true ),
    'box_code'          => get_post_meta( $product_id, '_cca_box_code', true ),
    'serial_number'     => get_post_meta( $product_id, '_cca_serial_number', true ),
    'storage_conditions' => get_post_meta( $product_id, '_cca_storage_conditions', true ),

    // Source and storage fields
    'cigar_source'      => get_post_meta( $product_id, '_cca_cigar_source', true ),
    'box_location'      => get_post_meta( $product_id, '_cca_box_location', true ),
    'current_location'  => get_post_meta( $product_id, '_cca_current_location', true ),
    'cigar_storage'     => get_post_meta( $product_id, '_cca_cigar_storage', true ),

    // Delivery fields
    'standard_delivery'  => ( ( $sd_terms = wp_get_post_terms( $product_id, 'pa_standard-delivery-included', array( 'fields' => 'names' ) ) ) && ! is_wp_error( $sd_terms ) && ! empty( $sd_terms ) ) ? ( strtolower( $sd_terms[0] ) === 'yes' ? 'yes' : 'no' ) : 'no',
    'delivery_countries' => get_post_meta( $product_id, '_cca_delivery_countries', true ) ?: array(),

    // Auction settings
    'auction_type'      => get_post_meta( $product_id, 'woo_ua_auction_type', true ),
    'opening_price'     => get_post_meta( $product_id, 'woo_ua_opening_price', true ),
    'lowest_price'      => get_post_meta( $product_id, 'woo_ua_lowest_price', true ),
    'bid_increment'     => get_post_meta( $product_id, 'woo_ua_bid_increment', true ),

    // Pricing
    'buy_now_price'     => get_post_meta( $product_id, '_uwa_auction_buy_it_now_price', true ) ?: get_post_meta( $product_id, '_regular_price', true ),
    'enable_buy_now'    => get_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', true ) === 'yes' ? 'yes' : 'no',
    'proxy_bidding'     => get_post_meta( $product_id, 'uwa_auction_proxy', true ) ?: ( get_post_meta( $product_id, '_auction_proxy', true ) ?: 'yes' ),

    // Other options
    'visibility'        => get_post_meta( $product_id, '_visibility', true ),
    'purchase_note'     => get_post_meta( $product_id, '_purchase_note', true ),
    'enable_reviews'    => $post->comment_status,
);

// Pass edit data to the form
global $cca_edit_mode, $cca_edit_data;
$cca_edit_mode = true;
$cca_edit_data = $edit_data;

// Debug logging
error_log( '=== CCA EDIT MODE DEBUG ===' );
error_log( 'Product ID: ' . $product_id );
error_log( 'Edit Mode: ' . ( $cca_edit_mode ? 'TRUE' : 'FALSE' ) );
error_log( 'Edit Data Keys: ' . implode( ', ', array_keys( $edit_data ) ) );
error_log( 'Sample Values:' );
error_log( '  - Brand: ' . $edit_data['brand'] );
error_log( '  - Vitola: ' . $edit_data['vitola'] );
error_log( '  - Year: ' . $edit_data['year'] );
error_log( '  - Item Type: ' . $edit_data['item_type'] );
error_log( '  - Featured Image ID: ' . $edit_data['featured_image'] );
error_log( '=========================' );

// Include the form (same form handles both add and edit)
include CCA_PLUGIN_DIR . 'templates/custom-auction-form.php';
