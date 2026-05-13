<?php
/**
 * Edit Accessory Dashboard Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// $product_id is passed from CCA_Dashboard::load_template() via extract()
if ( empty( $product_id ) ) {
    echo '<div class="dokan-alert dokan-alert-danger">';
    echo esc_html__( 'Invalid product ID.', 'custom-cigar-auction' );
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

$is_edit = true;

include CCA_PLUGIN_DIR . 'templates/accessories-form.php';
