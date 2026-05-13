<?php
/**
 * Custom Product Form Wrapper
 * Replaces Dokan's product add/edit template completely
 *
 * This handles BOTH adding new products (product_id=0) and editing existing products
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get product ID from URL
$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;

error_log( 'CCA: Custom form wrapper loaded. Product ID: ' . $product_id );

// Check if user is a seller
if ( ! dokan_is_user_seller( get_current_user_id() ) ) {
    echo '<div class="dokan-alert dokan-alert-danger">' .
         esc_html__( 'You must be a vendor to access this page.', 'custom-cigar-auction' ) .
         '</div>';
    return;
}

if ( ! dokan_is_seller_enabled( get_current_user_id() ) ) {
    echo '<div class="dokan-alert dokan-alert-danger">' .
         esc_html__( 'Your account is not enabled for selling.', 'custom-cigar-auction' ) .
         '</div>';
    return;
}

// Check if editing and user owns the product
if ( $product_id > 0 ) {
    $post = get_post( $product_id );
    if ( ! $post || $post->post_author != get_current_user_id() ) {
        echo '<div class="dokan-alert dokan-alert-danger">' .
             esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' ) .
             '</div>';
        return;
    }
}

// Include the appropriate form
if ( $product_id > 0 ) {
    // Editing existing product
    error_log( 'CCA: Loading EDIT form for product ' . $product_id );
    // TODO: Create edit form later
    echo '<div class="dokan-alert dokan-alert-info">';
    echo '<strong>Edit Mode:</strong> Custom edit form coming soon. Product ID: ' . $product_id;
    echo '</div>';
    // For now, show the add form with data pre-filled
    include CCA_PLUGIN_DIR . 'templates/custom-auction-form.php';
} else {
    // Adding new product
    error_log( 'CCA: Loading ADD form (new product)' );
    include CCA_PLUGIN_DIR . 'templates/custom-auction-form.php';
}
