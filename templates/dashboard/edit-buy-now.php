<?php
/**
 * Edit Buy Now Cigar Product Template
 *
 * Loads existing product data and passes it to the form for editing.
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Product ID should be passed via $args
$product_id = isset( $product_id ) ? absint( $product_id ) : 0;

if ( ! $product_id ) {
    echo '<div class="dokan-alert dokan-alert-danger">';
    echo esc_html__( 'Product not found.', 'custom-cigar-auction' );
    echo '</div>';
    return;
}

// Verify ownership
$post = get_post( $product_id );
if ( ! $post || (int) $post->post_author !== get_current_user_id() ) {
    echo '<div class="dokan-alert dokan-alert-danger">';
    echo esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' );
    echo '</div>';
    return;
}

// Set edit mode
global $cca_edit_mode, $cca_edit_data;
$cca_edit_mode = true;

// Get delivery countries
$delivery_countries = get_post_meta( $product_id, '_cca_delivery_countries', true );
if ( ! is_array( $delivery_countries ) ) {
    $delivery_countries = array();
}

// Load product data into the edit data array
$cca_edit_data = array(
    'product_id'          => $product_id,
    'brand'               => get_post_meta( $product_id, '_cca_brand', true ),
    'vitola'              => get_post_meta( $product_id, '_cca_vitola', true ),
    'packaging'           => get_post_meta( $product_id, '_cca_packaging', true ),
    'ring_gauge'          => get_post_meta( $product_id, '_cca_ring_gauge', true ),
    'length'              => get_post_meta( $product_id, '_cca_length', true ),
    'year'                => get_post_meta( $product_id, '_cca_year', true ),
    'price'               => get_post_meta( $product_id, '_regular_price', true ),
    'stock_qty'           => get_post_meta( $product_id, '_stock', true ),
    'standard_delivery'   => get_post_meta( $product_id, '_cca_standard_delivery', true ),
    'delivery_preference' => get_post_meta( $product_id, '_cca_delivery_preference', true ),
    'delivery_countries'  => $delivery_countries,
);

// Include the form (it checks $cca_edit_mode)
include CCA_PLUGIN_DIR . 'templates/buy-now-form.php';
