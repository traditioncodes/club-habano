<?php
/**
 * Form Processor - Handles form submission and product creation
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CCA Form Processor Class
 */
class CCA_Form_Processor {

    /**
     * Instance
     *
     * @var CCA_Form_Processor
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return CCA_Form_Processor
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Handle form submissions
        add_action( 'template_redirect', array( $this, 'handle_form_submission' ) );
        add_action( 'template_redirect', array( $this, 'handle_accessory_submission' ) );
        add_action( 'template_redirect', array( $this, 'handle_buy_now_submission' ) );

        // Handle AJAX delete
        add_action( 'wp_ajax_cca_delete_product', array( $this, 'ajax_delete_product' ) );
    }

    /**
     * Handle form submission
     */
    public function handle_form_submission() {
        // Check if form is submitted
        if ( ! isset( $_POST['cca_add_auction_product_nonce'] ) ) {
            return;
        }

        // Verify nonce
        if ( ! wp_verify_nonce( $_POST['cca_add_auction_product_nonce'], 'cca_add_auction_product' ) ) {
            wp_die( esc_html__( 'Security check failed', 'custom-cigar-auction' ) );
        }

        // Check if user is a seller
        if ( ! dokan_is_user_seller( get_current_user_id() ) ) {
            wp_die( esc_html__( 'You do not have permission to add products', 'custom-cigar-auction' ) );
        }

        // Check auction listing permission.
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_list_auctions = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_list_auctions' );
            if ( ! $can_list_auctions ) {
                wp_die( esc_html__( 'Listing auctions requires a Connoisseur tier subscription or higher.', 'custom-cigar-auction' ) );
            }
        }

        // Verify disclaimer acceptance.
        if ( empty( $_POST['cca_disclaimer_accepted'] ) ) {
            wp_die( esc_html__( 'You must accept the listing disclaimer before submitting.', 'custom-cigar-auction' ) );
        }

        // Check if this is an edit or create
        $editing_product_id = isset( $_POST['cca_product_id'] ) ? absint( $_POST['cca_product_id'] ) : 0;
        $is_edit = $editing_product_id > 0;

        // Block editing live auctions
        if ( $is_edit && function_exists( 'cca_is_active_auction' ) && cca_is_active_auction( $editing_product_id ) ) {
            wp_die( esc_html__( 'This auction is currently live and cannot be edited.', 'custom-cigar-auction' ) );
        }

        // Validate and sanitize form data
        $errors = array();
        $form_data = $this->sanitize_form_data( $_POST, $errors );

        // If there are validation errors, redirect back with errors
        if ( ! empty( $errors ) ) {
            set_transient( 'cca_form_errors_' . get_current_user_id(), $errors, 60 );
            set_transient( 'cca_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit ? CCA_Dashboard::get_edit_url( $editing_product_id ) : CCA_Dashboard::get_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Create or update the auction product
        if ( $is_edit ) {
            $product_id = $this->update_auction_product( $editing_product_id, $form_data );
            $success_message = 'product_updated';
            error_log( 'CCA: Product updated successfully! ID: ' . $product_id );
        } else {
            $product_id = $this->create_auction_product( $form_data );
            $success_message = 'product_added';
            error_log( 'CCA: Product created successfully! ID: ' . $product_id );
        }

        if ( is_wp_error( $product_id ) ) {
            set_transient( 'cca_form_errors_' . get_current_user_id(), array( $product_id->get_error_message() ), 60 );
            set_transient( 'cca_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit ? CCA_Dashboard::get_edit_url( $editing_product_id ) : CCA_Dashboard::get_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Success! Redirect to Products landing page
        $redirect_url = add_query_arg(
            array(
                'message' => $success_message,
            ),
            CCA_Dashboard::get_products_url()
        );
        error_log( 'CCA: Redirecting to Products landing: ' . $redirect_url );
        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Sanitize form data
     *
     * @param array $post_data
     * @param array &$errors
     * @return array
     */
    private function sanitize_form_data( $post_data, &$errors ) {
        $data = array();

        // Listing Type - default to auction (no longer user-selectable on form)
        $data['listing_type'] = isset( $post_data['cca_listing_type'] ) ? sanitize_text_field( $post_data['cca_listing_type'] ) : 'auction';

        // Box Type (Full Box / Partial Box)
        $data['box_type'] = isset( $post_data['cca_box_type'] ) ? sanitize_text_field( $post_data['cca_box_type'] ) : 'full_box';

        // Item Type
        $data['item_type'] = isset( $post_data['cca_item_type'] ) ? sanitize_text_field( $post_data['cca_item_type'] ) : '';
        if ( empty( $data['item_type'] ) ) {
            $errors[] = __( 'Item Type is required', 'custom-cigar-auction' );
        }

        // Maker - set default value (field removed from form)
        $data['maker'] = 'habanos';

        // Countries (read-only but include)
        $data['maker_country'] = 'Cuba';
        $data['cigar_country'] = 'Cuba';

        // Year
        $data['year'] = isset( $post_data['cca_year'] ) ? absint( $post_data['cca_year'] ) : '';
        if ( empty( $data['year'] ) ) {
            $errors[] = __( 'Year is required', 'custom-cigar-auction' );
        }

        // Unknown Year checkbox
        $data['unknown_year'] = isset( $post_data['cca_unknown_year'] ) ? 'yes' : 'no';

        // Brand/Marca
        $data['brand'] = isset( $post_data['cca_brand'] ) ? sanitize_text_field( $post_data['cca_brand'] ) : '';
        if ( empty( $data['brand'] ) ) {
            $errors[] = __( 'Brand is required', 'custom-cigar-auction' );
        }

        // Vitola
        $data['vitola'] = isset( $post_data['cca_vitola'] ) ? sanitize_text_field( $post_data['cca_vitola'] ) : '';
        if ( empty( $data['vitola'] ) ) {
            $errors[] = __( 'Vitola is required', 'custom-cigar-auction' );
        }

        // Ring Gauge & Length (read-only but capture)
        $data['ring_gauge'] = isset( $post_data['cca_ring_gauge'] ) ? sanitize_text_field( $post_data['cca_ring_gauge'] ) : '';
        $data['length'] = isset( $post_data['cca_length'] ) ? sanitize_text_field( $post_data['cca_length'] ) : '';

        // Packaging
        $data['packaging'] = isset( $post_data['cca_packaging'] ) ? sanitize_text_field( $post_data['cca_packaging'] ) : '';
        if ( empty( $data['packaging'] ) ) {
            $errors[] = __( 'Packaging is required', 'custom-cigar-auction' );
        }

        // Box Code and Serial Number (sanitize to prevent XSS)
        $data['box_code'] = isset( $post_data['cca_box_code'] ) ? sanitize_text_field( $post_data['cca_box_code'] ) : '';
        $data['serial_number'] = isset( $post_data['cca_serial_number'] ) ? sanitize_text_field( $post_data['cca_serial_number'] ) : '';
        $data['storage_conditions'] = isset( $post_data['cca_storage_conditions'] ) ? sanitize_textarea_field( substr( $post_data['cca_storage_conditions'], 0, 200 ) ) : '';

        // Source and storage fields
        $data['cigar_source'] = isset( $post_data['cca_cigar_source'] ) ? sanitize_text_field( $post_data['cca_cigar_source'] ) : '';
        $data['box_location'] = isset( $post_data['cca_box_location'] ) ? sanitize_text_field( $post_data['cca_box_location'] ) : '';
        $data['current_location'] = isset( $post_data['cca_current_location'] ) ? sanitize_text_field( $post_data['cca_current_location'] ) : '';
        $data['cigar_storage'] = isset( $post_data['cca_cigar_storage'] ) ? sanitize_text_field( $post_data['cca_cigar_storage'] ) : '';

        // Enable Buy Now - determines listing type
        $data['enable_buy_now'] = isset( $post_data['cca_enable_buy_now'] ) ? sanitize_text_field( $post_data['cca_enable_buy_now'] ) : 'no';
        if ( $data['enable_buy_now'] === 'yes' ) {
            $data['listing_type'] = 'both';
        }

        // Proxy Bidding
        $data['proxy_bidding'] = isset( $post_data['cca_proxy_bidding'] ) ? 'yes' : 'no';

        // Delivery fields
        $data['standard_delivery'] = isset( $post_data['cca_standard_delivery'] ) ? sanitize_text_field( $post_data['cca_standard_delivery'] ) : 'no';
        $data['delivery_preference'] = isset( $post_data['cca_delivery_preference'] ) ? sanitize_text_field( $post_data['cca_delivery_preference'] ) : 'worldwide';
        $data['delivery_countries'] = array();
        if ( isset( $post_data['cca_delivery_countries'] ) && is_array( $post_data['cca_delivery_countries'] ) ) {
            $data['delivery_countries'] = array_map( 'sanitize_text_field', $post_data['cca_delivery_countries'] );
        }

        // Pricing & Auction Settings
        $data['buy_now_price'] = isset( $post_data['cca_buy_now_price'] ) ? floatval( $post_data['cca_buy_now_price'] ) : '';

        // Always set product condition to 'new'
        $data['product_condition'] = 'new';

        $data['auction_type'] = isset( $post_data['cca_auction_type'] ) ? sanitize_text_field( $post_data['cca_auction_type'] ) : 'normal';
        $data['opening_price'] = isset( $post_data['cca_opening_price'] ) ? floatval( $post_data['cca_opening_price'] ) : '';
        $data['lowest_price'] = isset( $post_data['cca_lowest_price'] ) ? floatval( $post_data['cca_lowest_price'] ) : '';

        // Auto-set bid increment to 20 for auction and both listing types
        $listing_type = isset( $data['listing_type'] ) ? $data['listing_type'] : '';
        if ( $listing_type === 'auction' || $listing_type === 'both' ) {
            $data['bid_increment'] = 20;
        } else {
            $data['bid_increment'] = 1;
        }

        // Variable bid increment is not used anymore
        $data['variable_bid_increment'] = 'no';

        // Dates are not set by user anymore (admin will set manually)
        $data['start_date'] = '';
        $data['end_date'] = '';

        // WooCommerce/Dokan fields
        $data['featured_image'] = isset( $post_data['feat_image_id'] ) ? absint( $post_data['feat_image_id'] ) : 0;
        $data['gallery_images'] = isset( $post_data['product_image_gallery'] ) ? sanitize_text_field( $post_data['product_image_gallery'] ) : '';
        $data['short_description'] = isset( $post_data['post_excerpt'] ) ? wp_kses_post( $post_data['post_excerpt'] ) : '';

        // Description is set to empty since it was removed from the form
        $data['description'] = '';

        // Other Options
        $data['product_status'] = isset( $post_data['post_status'] ) ? sanitize_text_field( $post_data['post_status'] ) : 'pending';
        $data['visibility'] = isset( $post_data['_visibility'] ) ? sanitize_text_field( $post_data['_visibility'] ) : 'visible';
        $data['purchase_note'] = isset( $post_data['_purchase_note'] ) ? sanitize_textarea_field( $post_data['_purchase_note'] ) : '';
        $data['enable_reviews'] = isset( $post_data['comment_status'] ) ? 'open' : 'closed';

        return $data;
    }

    /**
     * Create auction product
     *
     * @param array $data
     * @return int|WP_Error Product ID or error
     */
    private function create_auction_product( $data ) {
        // Generate product title: Year + Brand + Vitola
        $product_title = sprintf(
            '%s %s %s',
            $data['year'],
            $data['brand'],
            $data['vitola']
        );

        // Prepare product data
        $product_data = array(
            'post_title'   => $product_title,
            'post_content' => $data['description'],
            'post_excerpt' => $data['short_description'],
            'post_status'  => $data['product_status'],
            'post_type'    => 'product',
            'post_author'  => get_current_user_id(),
        );

        // Insert the product
        error_log( 'CCA: Creating product with data: ' . print_r( $product_data, true ) );
        $product_id = wp_insert_post( $product_data, true );

        if ( is_wp_error( $product_id ) ) {
            error_log( 'CCA: Product creation failed: ' . $product_id->get_error_message() );
            return $product_id;
        }

        error_log( 'CCA: Product created successfully! ID: ' . $product_id );

        // Verify the product was created correctly
        $created_post = get_post( $product_id );
        error_log( 'CCA: Product post_author: ' . $created_post->post_author );
        error_log( 'CCA: Product post_status: ' . $created_post->post_status );
        error_log( 'CCA: Product post_type: ' . $created_post->post_type );
        error_log( 'CCA: Current user ID: ' . get_current_user_id() );

        // Set product as auction type
        wp_set_object_terms( $product_id, 'auction', 'product_type' );

        // Assign to 'cigars' product category
        $cigars_term = get_term_by( 'slug', 'cigars', 'product_cat' );
        if ( $cigars_term ) {
            wp_set_object_terms( $product_id, array( $cigars_term->term_id ), 'product_cat' );
        }

        // Set featured image
        if ( ! empty( $data['featured_image'] ) ) {
            set_post_thumbnail( $product_id, $data['featured_image'] );
        }

        // Set gallery images
        if ( ! empty( $data['gallery_images'] ) ) {
            update_post_meta( $product_id, '_product_image_gallery', $data['gallery_images'] );
        }

        // Save custom cigar data
        update_post_meta( $product_id, '_cca_item_type', $data['item_type'] );
        update_post_meta( $product_id, '_cca_maker', $data['maker'] );
        update_post_meta( $product_id, '_cca_maker_country', $data['maker_country'] );
        update_post_meta( $product_id, '_cca_cigar_country', $data['cigar_country'] );
        update_post_meta( $product_id, '_cca_year', $data['year'] );
        update_post_meta( $product_id, '_cca_unknown_year', $data['unknown_year'] );
        update_post_meta( $product_id, '_cca_brand', $data['brand'] );
        update_post_meta( $product_id, '_cca_vitola', $data['vitola'] );
        update_post_meta( $product_id, '_cca_ring_gauge', $data['ring_gauge'] );
        update_post_meta( $product_id, '_cca_length', $data['length'] );
        update_post_meta( $product_id, '_cca_packaging', $data['packaging'] );
        update_post_meta( $product_id, '_cca_listing_type', $data['listing_type'] );
        update_post_meta( $product_id, '_cca_box_type', $data['box_type'] );

        // Save cigar data as WooCommerce product attributes
        $this->save_cigar_attributes( $product_id, $data );

        // Save box and serial data
        update_post_meta( $product_id, '_cca_box_code', $data['box_code'] );
        update_post_meta( $product_id, '_cca_serial_number', $data['serial_number'] );
        update_post_meta( $product_id, '_cca_storage_conditions', $data['storage_conditions'] );

        // Save source and storage information
        update_post_meta( $product_id, '_cca_cigar_source', $data['cigar_source'] );
        update_post_meta( $product_id, '_cca_box_location', $data['box_location'] );
        update_post_meta( $product_id, '_cca_current_location', $data['current_location'] );
        update_post_meta( $product_id, '_cca_cigar_storage', $data['cigar_storage'] );

        // Save auction settings to Ultimate WooCommerce Auction meta keys
        update_post_meta( $product_id, 'woo_ua_product_condition', $data['product_condition'] );
        update_post_meta( $product_id, 'woo_ua_auction_type', $data['auction_type'] );
        update_post_meta( $product_id, 'woo_ua_opening_price', $data['opening_price'] );
        update_post_meta( $product_id, 'woo_ua_lowest_price', $data['lowest_price'] );
        update_post_meta( $product_id, 'woo_ua_bid_increment', $data['bid_increment'] );

        // Handle variable bid increment
        if ( $data['variable_bid_increment'] === 'yes' ) {
            update_post_meta( $product_id, 'uwa_auction_variable_bid_increment', 'yes' );
        } else {
            delete_post_meta( $product_id, 'uwa_auction_variable_bid_increment' );
        }

        // Save auction dates (convert from datetime-local format to auction plugin format)
        if ( ! empty( $data['start_date'] ) ) {
            $start_date_formatted = str_replace( 'T', ' ', $data['start_date'] ) . ':00';
            update_post_meta( $product_id, 'woo_ua_auction_start_date', $start_date_formatted );
        }
        if ( ! empty( $data['end_date'] ) ) {
            $end_date_formatted = str_replace( 'T', ' ', $data['end_date'] ) . ':00';
            update_post_meta( $product_id, 'woo_ua_auction_end_date', $end_date_formatted );
        }

        // Save other options
        update_post_meta( $product_id, '_visibility', $data['visibility'] );
        update_post_meta( $product_id, '_purchase_note', $data['purchase_note'] );
        wp_update_post( array(
            'ID'             => $product_id,
            'comment_status' => $data['enable_reviews'],
        ) );

        // Critical: Set vendor/seller for Dokan
        $vendor_id = get_current_user_id();
        update_post_meta( $product_id, '_dokan_vendor_id', $vendor_id );

        // Set as WooCommerce product
        update_post_meta( $product_id, '_sold_individually', 'no' );
        update_post_meta( $product_id, '_manage_stock', 'no' );
        update_post_meta( $product_id, '_stock_status', 'instock' );

        // Trigger Dokan action for compatibility
        do_action( 'dokan_new_product_added', $product_id, $product_data );

        // Configure auction/buy now based on listing type
        // IMPORTANT: This must come AFTER dokan_new_product_added to prevent the auction plugin from overriding our settings
        $this->configure_listing_type( $product_id, $data['listing_type'], $data );

        // Clear Dokan's product cache for this vendor
        if ( class_exists( '\WeDevs\Dokan\Cache' ) ) {
            \WeDevs\Dokan\Cache::invalidate_group( "seller_product_data_{$vendor_id}" );
            \WeDevs\Dokan\Cache::invalidate_group( 'product_data' );
            error_log( 'CCA: Cleared Dokan product cache for vendor: ' . $vendor_id );
        }

        error_log( 'CCA: Product created with vendor ID: ' . $vendor_id );
        error_log( 'CCA: =================== PRODUCT CREATION COMPLETE ===================\n' );

        return $product_id;
    }

    /**
     * Update existing auction product
     *
     * @param int $product_id
     * @param array $data
     * @return int|WP_Error Product ID or error
     */
    private function update_auction_product( $product_id, $data ) {
        // Verify product exists and user owns it
        $post = get_post( $product_id );
        if ( ! $post || $post->post_author != get_current_user_id() ) {
            return new WP_Error( 'permission_denied', __( 'You do not have permission to edit this product', 'custom-cigar-auction' ) );
        }

        // Block editing live auctions
        if ( function_exists( 'cca_is_active_auction' ) && cca_is_active_auction( $product_id ) ) {
            return new WP_Error( 'auction_live', __( 'This auction is currently live and cannot be edited.', 'custom-cigar-auction' ) );
        }

        // Generate product title: Year + Brand + Vitola
        $product_title = sprintf(
            '%s %s %s',
            $data['year'],
            $data['brand'],
            $data['vitola']
        );

        // Update product data — always set back to pending for admin re-approval
        $product_data = array(
            'ID'           => $product_id,
            'post_title'   => $product_title,
            'post_content' => $data['description'],
            'post_excerpt' => $data['short_description'],
            'post_status'  => 'pending',
        );

        error_log( 'CCA: Updating product ID ' . $product_id . ' with data: ' . print_r( $product_data, true ) );
        $result = wp_update_post( $product_data, true );

        if ( is_wp_error( $result ) ) {
            error_log( 'CCA: Product update failed: ' . $result->get_error_message() );
            return $result;
        }

        // Assign to 'cigars' product category
        $cigars_term = get_term_by( 'slug', 'cigars', 'product_cat' );
        if ( $cigars_term ) {
            wp_set_object_terms( $product_id, array( $cigars_term->term_id ), 'product_cat' );
        }

        // Update featured image
        if ( ! empty( $data['featured_image'] ) ) {
            set_post_thumbnail( $product_id, $data['featured_image'] );
        }

        // Update gallery images
        if ( ! empty( $data['gallery_images'] ) ) {
            update_post_meta( $product_id, '_product_image_gallery', $data['gallery_images'] );
        }

        // Update custom cigar data
        update_post_meta( $product_id, '_cca_item_type', $data['item_type'] );
        update_post_meta( $product_id, '_cca_maker', $data['maker'] );
        update_post_meta( $product_id, '_cca_maker_country', $data['maker_country'] );
        update_post_meta( $product_id, '_cca_cigar_country', $data['cigar_country'] );
        update_post_meta( $product_id, '_cca_year', $data['year'] );
        update_post_meta( $product_id, '_cca_unknown_year', $data['unknown_year'] );
        update_post_meta( $product_id, '_cca_brand', $data['brand'] );
        update_post_meta( $product_id, '_cca_vitola', $data['vitola'] );
        update_post_meta( $product_id, '_cca_ring_gauge', $data['ring_gauge'] );
        update_post_meta( $product_id, '_cca_length', $data['length'] );
        update_post_meta( $product_id, '_cca_packaging', $data['packaging'] );
        update_post_meta( $product_id, '_cca_listing_type', $data['listing_type'] );
        update_post_meta( $product_id, '_cca_box_type', $data['box_type'] );

        // Save cigar data as WooCommerce product attributes
        $this->save_cigar_attributes( $product_id, $data );

        // Update box and serial data
        update_post_meta( $product_id, '_cca_box_code', $data['box_code'] );
        update_post_meta( $product_id, '_cca_serial_number', $data['serial_number'] );
        update_post_meta( $product_id, '_cca_storage_conditions', $data['storage_conditions'] );

        // Update source and storage information
        update_post_meta( $product_id, '_cca_cigar_source', $data['cigar_source'] );
        update_post_meta( $product_id, '_cca_box_location', $data['box_location'] );
        update_post_meta( $product_id, '_cca_current_location', $data['current_location'] );
        update_post_meta( $product_id, '_cca_cigar_storage', $data['cigar_storage'] );

        // Update auction settings to Ultimate WooCommerce Auction meta keys
        update_post_meta( $product_id, 'woo_ua_product_condition', $data['product_condition'] );
        update_post_meta( $product_id, 'woo_ua_auction_type', $data['auction_type'] );
        update_post_meta( $product_id, 'woo_ua_opening_price', $data['opening_price'] );
        update_post_meta( $product_id, 'woo_ua_lowest_price', $data['lowest_price'] );
        update_post_meta( $product_id, 'woo_ua_bid_increment', $data['bid_increment'] );

        // Handle variable bid increment
        if ( $data['variable_bid_increment'] === 'yes' ) {
            update_post_meta( $product_id, 'uwa_auction_variable_bid_increment', 'yes' );
        } else {
            delete_post_meta( $product_id, 'uwa_auction_variable_bid_increment' );
        }

        // Update auction dates (convert from datetime-local format to auction plugin format)
        if ( ! empty( $data['start_date'] ) ) {
            $start_date_formatted = str_replace( 'T', ' ', $data['start_date'] ) . ':00';
            update_post_meta( $product_id, 'woo_ua_auction_start_date', $start_date_formatted );
        }
        if ( ! empty( $data['end_date'] ) ) {
            $end_date_formatted = str_replace( 'T', ' ', $data['end_date'] ) . ':00';
            update_post_meta( $product_id, 'woo_ua_auction_end_date', $end_date_formatted );
        }

        // Update other options
        update_post_meta( $product_id, '_visibility', $data['visibility'] );
        update_post_meta( $product_id, '_purchase_note', $data['purchase_note'] );
        wp_update_post( array(
            'ID'             => $product_id,
            'comment_status' => $data['enable_reviews'],
        ) );

        // Trigger Dokan action for compatibility
        do_action( 'dokan_product_updated', $product_id );

        // Clear Dokan's product cache
        $vendor_id = get_current_user_id();
        if ( class_exists( '\WeDevs\Dokan\Cache' ) ) {
            \WeDevs\Dokan\Cache::invalidate_group( "seller_product_data_{$vendor_id}" );
            \WeDevs\Dokan\Cache::invalidate_group( 'product_data' );
        }

        // Configure auction/buy now based on listing type
        // IMPORTANT: This must come AFTER dokan_product_updated to prevent the auction plugin from overriding our settings
        $this->configure_listing_type( $product_id, $data['listing_type'], $data );

        error_log( 'CCA: Product updated successfully! ID: ' . $product_id );
        error_log( 'CCA: =================== PRODUCT UPDATE COMPLETE ===================\n' );

        return $product_id;
    }

    /**
     * Configure product listing type (auction, buy now, or both)
     *
     * @param int $product_id Product ID
     * @param string $listing_type Listing type (auction, buy_now, both)
     * @param array $data Form data (optional, for buy now price)
     */
    private function configure_listing_type( $product_id, $listing_type, $data = array() ) {
        error_log( 'CCA: =================== CONFIGURING LISTING TYPE ===================');
        error_log( 'CCA: Listing type: ' . $listing_type . ' for product: ' . $product_id );

        // Get buy now price from data
        $buy_now_price = isset( $data['buy_now_price'] ) ? $data['buy_now_price'] : '';

        // Default auction settings
        update_post_meta( $product_id, '_auction_item_condition', 'new' );
        update_post_meta( $product_id, '_auction_type', 'normal' );
        update_post_meta( $product_id, '_auction_proxy', $data['proxy_bidding'] );
        update_post_meta( $product_id, 'uwa_auction_proxy', $data['proxy_bidding'] );

        switch ( $listing_type ) {
            case 'auction':
                // Auction only - disable buy now
                update_post_meta( $product_id, '_auction_has_started', '1' );
                update_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', 'no' );
                update_post_meta( $product_id, 'woo_ua_auction_selling_type', 'auction' );
                delete_post_meta( $product_id, '_regular_price' );
                error_log( 'CCA: Set as AUCTION ONLY' );
                error_log( 'CCA: _uwa_auction_enable_buy_it_now = no' );
                error_log( 'CCA: woo_ua_auction_selling_type = auction' );
                error_log( 'CCA: _auction_has_started = 1' );
                break;

            case 'buy_now':
                // Buy now only - set as simple product with price
                update_post_meta( $product_id, '_auction_has_started', '0' );
                update_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', 'yes' );
                update_post_meta( $product_id, 'woo_ua_auction_selling_type', 'buyitnow' );

                // Set WooCommerce regular price
                if ( ! empty( $buy_now_price ) ) {
                    update_post_meta( $product_id, '_regular_price', $buy_now_price );
                    update_post_meta( $product_id, '_price', $buy_now_price );
                    update_post_meta( $product_id, '_uwa_auction_buy_it_now_price', $buy_now_price );
                    error_log( 'CCA: Set Buy Now Price: ' . $buy_now_price );
                }

                error_log( 'CCA: Set as BUY NOW ONLY' );
                error_log( 'CCA: _uwa_auction_enable_buy_it_now = yes' );
                error_log( 'CCA: woo_ua_auction_selling_type = buyitnow' );
                error_log( 'CCA: _auction_has_started = 0' );
                break;

            case 'both':
                // Auction + Buy now
                update_post_meta( $product_id, '_auction_has_started', '1' );
                update_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', 'yes' );
                update_post_meta( $product_id, 'woo_ua_auction_selling_type', 'both' );

                // Set auction plugin's buy now price
                if ( ! empty( $buy_now_price ) ) {
                    update_post_meta( $product_id, '_uwa_auction_buy_it_now_price', $buy_now_price );
                    update_post_meta( $product_id, '_regular_price', $buy_now_price );
                    update_post_meta( $product_id, '_price', $buy_now_price );
                    error_log( 'CCA: Set Auction Buy It Now Price: ' . $buy_now_price );
                }

                error_log( 'CCA: Set as AUCTION + BUY NOW' );
                error_log( 'CCA: _uwa_auction_enable_buy_it_now = yes' );
                error_log( 'CCA: woo_ua_auction_selling_type = both' );
                error_log( 'CCA: _auction_has_started = 1' );
                break;

            default:
                // Default to auction only
                update_post_meta( $product_id, '_auction_has_started', '1' );
                update_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', 'no' );
                update_post_meta( $product_id, 'woo_ua_auction_selling_type', 'auction' );
                delete_post_meta( $product_id, '_regular_price' );
                error_log( 'CCA: No listing type specified, defaulting to AUCTION ONLY' );
                error_log( 'CCA: _uwa_auction_enable_buy_it_now = no' );
                error_log( 'CCA: woo_ua_auction_selling_type = auction' );
                error_log( 'CCA: _auction_has_started = 1' );
                break;
        }

        // Verify the values were set correctly
        $buy_now_value = get_post_meta( $product_id, '_uwa_auction_enable_buy_it_now', true );
        $auction_started = get_post_meta( $product_id, '_auction_has_started', true );
        $selling_type = get_post_meta( $product_id, 'woo_ua_auction_selling_type', true );
        error_log( 'CCA: Verification - _uwa_auction_enable_buy_it_now = ' . $buy_now_value );
        error_log( 'CCA: Verification - _auction_has_started = ' . $auction_started );
        error_log( 'CCA: Verification - woo_ua_auction_selling_type = ' . $selling_type );
        error_log( 'CCA: =================== LISTING TYPE CONFIGURED ===================');
    }

    /**
     * Save cigar data as WooCommerce product attributes
     *
     * @param int $product_id Product ID
     * @param array $data Form data
     */
    private function save_cigar_attributes( $product_id, $data ) {
        error_log( 'CCA: Saving cigar data as product attributes for product ID: ' . $product_id );

        // Define the attributes we want to save
        $attributes = array();

        // Brand/Marca attribute
        if ( ! empty( $data['brand'] ) ) {
            $attributes['pa_brand'] = array(
                'label'        => 'Brand',
                'value'        => $data['brand'],
                'position'     => 0,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Vitola attribute
        if ( ! empty( $data['vitola'] ) ) {
            $attributes['pa_vitola'] = array(
                'label'        => 'Vitola',
                'value'        => $data['vitola'],
                'position'     => 1,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Ring Gauge attribute
        if ( ! empty( $data['ring_gauge'] ) ) {
            $attributes['pa_ring-gauge'] = array(
                'label'        => 'Ring Gauge',
                'value'        => $data['ring_gauge'],
                'position'     => 2,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Length attribute
        if ( ! empty( $data['length'] ) ) {
            $attributes['pa_length'] = array(
                'label'        => 'Length',
                'value'        => $data['length'],
                'position'     => 3,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Packaging attribute
        if ( ! empty( $data['packaging'] ) ) {
            $attributes['pa_packaging'] = array(
                'label'        => 'Packaging',
                'value'        => $data['packaging'],
                'position'     => 4,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Box Type attribute (Full Box / Partial Box)
        if ( ! empty( $data['box_type'] ) ) {
            $box_type_label = $data['box_type'] === 'full_box' ? 'Full Box' : 'Partial Box';
            $attributes['pa_box-type'] = array(
                'label'        => 'Box Type',
                'value'        => $box_type_label,
                'position'     => 5,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Country of Purchase attribute (auction products)
        if ( ! empty( $data['box_location'] ) ) {
            $countries = WC()->countries->get_countries();
            $location_name = isset( $countries[ $data['box_location'] ] ) ? $countries[ $data['box_location'] ] : $data['box_location'];
            $attributes['pa_country-of-purchase'] = array(
                'label'        => 'Country of Purchase',
                'value'        => $location_name,
                'position'     => 5,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Current Location attribute (auction products)
        if ( ! empty( $data['current_location'] ) ) {
            if ( ! isset( $countries ) ) {
                $countries = WC()->countries->get_countries();
            }
            $current_name = isset( $countries[ $data['current_location'] ] ) ? $countries[ $data['current_location'] ] : $data['current_location'];
            $attributes['pa_current-location'] = array(
                'label'        => 'Current Location',
                'value'        => $current_name,
                'position'     => 6,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Standard Delivery Included attribute
        if ( ! empty( $data['standard_delivery'] ) ) {
            $delivery_label = $data['standard_delivery'] === 'yes' ? 'Yes' : 'No';
            $attributes['pa_standard-delivery-included'] = array(
                'label'        => 'Standard Delivery Included',
                'value'        => $delivery_label,
                'position'     => 7,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Delivery To attribute - handled separately as multi-value
        // (saved after the main attribute loop)

        // Ensure global WooCommerce attributes exist
        $this->ensure_woocommerce_attributes_exist( $attributes );

        // Process each attribute
        $product_attributes = array();
        foreach ( $attributes as $taxonomy => $attribute_data ) {
            // Set the term for this product
            $term_slug = sanitize_title( $attribute_data['value'] );

            // Check if term exists, if not create it
            $term = term_exists( $term_slug, $taxonomy );
            if ( ! $term ) {
                $term = wp_insert_term( $attribute_data['value'], $taxonomy );
                if ( is_wp_error( $term ) ) {
                    error_log( 'CCA: Error creating term: ' . $term->get_error_message() );
                    continue;
                }
                $term_id = (int) $term['term_id'];
                error_log( 'CCA: Created new term "' . $attribute_data['value'] . '" for ' . $taxonomy );
            } else {
                $term_id = (int) $term['term_id'];
                error_log( 'CCA: Using existing term "' . $attribute_data['value'] . '" for ' . $taxonomy );
            }

            // Assign the term to the product (must pass int so WP treats it as term ID, not slug)
            wp_set_object_terms( $product_id, $term_id, $taxonomy, false );

            // Build the attribute array for _product_attributes meta
            $product_attributes[ $taxonomy ] = array(
                'name'         => $taxonomy,
                'value'        => '',
                'position'     => $attribute_data['position'],
                'is_visible'   => $attribute_data['is_visible'],
                'is_variation' => $attribute_data['is_variation'],
                'is_taxonomy'  => $attribute_data['is_taxonomy'],
            );

            error_log( 'CCA: Assigned attribute ' . $taxonomy . ' with value: ' . $attribute_data['value'] );
        }

        // Save delivery preference and countries
        $delivery_preference = isset( $data['delivery_preference'] ) ? $data['delivery_preference'] : 'worldwide';
        update_post_meta( $product_id, '_cca_delivery_preference', $delivery_preference );

        // Save delivery-to as a product attribute
        $taxonomy = 'pa_delivery-to';
        $this->ensure_woocommerce_attributes_exist( array(
            $taxonomy => array(
                'label'        => 'Delivery To',
                'value'        => '',
                'position'     => 8,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            ),
        ) );

        $term_ids = array();
        $wc_countries = WC()->countries->get_countries();

        if ( $delivery_preference === 'worldwide' ) {
            $term = term_exists( 'worldwide', $taxonomy );
            if ( ! $term ) {
                $term = wp_insert_term( 'Worldwide', $taxonomy );
            }
            if ( ! is_wp_error( $term ) ) {
                $term_ids[] = (int) $term['term_id'];
            }
        } elseif ( $delivery_preference === 'eu_only' ) {
            $term = term_exists( 'eu-countries-only', $taxonomy );
            if ( ! $term ) {
                $term = wp_insert_term( 'EU Countries Only', $taxonomy, array( 'slug' => 'eu-countries-only' ) );
            }
            if ( ! is_wp_error( $term ) ) {
                $term_ids[] = (int) $term['term_id'];
            }
        } elseif ( ! empty( $data['delivery_countries'] ) ) {
            // For not_allowed and allowed, store selected country terms
            foreach ( $data['delivery_countries'] as $country_code ) {
                $country_name = isset( $wc_countries[ $country_code ] ) ? $wc_countries[ $country_code ] : $country_code;
                $term_slug = sanitize_title( $country_code );
                $term = term_exists( $term_slug, $taxonomy );
                if ( ! $term ) {
                    $term = wp_insert_term( $country_name, $taxonomy, array( 'slug' => $term_slug ) );
                }
                if ( ! is_wp_error( $term ) ) {
                    $term_ids[] = (int) $term['term_id'];
                }
            }
        }

        wp_set_object_terms( $product_id, $term_ids, $taxonomy, false );

        $product_attributes[ $taxonomy ] = array(
            'name'         => $taxonomy,
            'value'        => '',
            'position'     => 7,
            'is_visible'   => 1,
            'is_variation' => 0,
            'is_taxonomy'  => 1,
        );

        // Save delivery countries as post meta for easy retrieval
        if ( isset( $data['delivery_countries'] ) ) {
            update_post_meta( $product_id, '_cca_delivery_countries', $data['delivery_countries'] );
        }

        // Save the product attributes
        update_post_meta( $product_id, '_product_attributes', $product_attributes );

        error_log( 'CCA: Saved ' . count( $product_attributes ) . ' product attributes' );
    }

    /**
     * Ensure WooCommerce global attributes exist
     *
     * @param array $attributes Attributes to check/create
     */
    private function ensure_woocommerce_attributes_exist( $attributes ) {
        global $wpdb;

        foreach ( $attributes as $taxonomy => $attribute_data ) {
            $attribute_name = str_replace( 'pa_', '', $taxonomy );

            // Check if attribute exists in WooCommerce global attributes
            $attribute_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT attribute_id FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
                    $attribute_name
                )
            );

            if ( ! $attribute_id ) {
                // Attribute doesn't exist in WooCommerce, create it
                $wpdb->insert(
                    $wpdb->prefix . 'woocommerce_attribute_taxonomies',
                    array(
                        'attribute_name'    => $attribute_name,
                        'attribute_label'   => $attribute_data['label'],
                        'attribute_type'    => 'select',
                        'attribute_orderby' => 'menu_order',
                        'attribute_public'  => 0,
                    ),
                    array( '%s', '%s', '%s', '%s', '%d' )
                );

                // Clear WooCommerce attribute cache
                delete_transient( 'wc_attribute_taxonomies' );
                wp_cache_flush();

                error_log( 'CCA: Created WooCommerce global attribute: ' . $attribute_name );
            } else {
                // Ensure existing attributes are not public (no permalink)
                $is_public = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT attribute_public FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_id = %d",
                        $attribute_id
                    )
                );
                if ( '1' === $is_public ) {
                    $wpdb->update(
                        $wpdb->prefix . 'woocommerce_attribute_taxonomies',
                        array( 'attribute_public' => 0 ),
                        array( 'attribute_id' => $attribute_id ),
                        array( '%d' ),
                        array( '%d' )
                    );
                    delete_transient( 'wc_attribute_taxonomies' );
                }
            }
        }
    }

    /**
     * Register cigar product attribute taxonomies
     */
    private function register_cigar_taxonomies() {
        $taxonomies = array(
            'pa_brand' => array(
                'label'        => __( 'Brand', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'brand' ),
                'hierarchical' => false,
            ),
            'pa_vitola' => array(
                'label'        => __( 'Vitola', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'vitola' ),
                'hierarchical' => false,
            ),
            'pa_ring-gauge' => array(
                'label'        => __( 'Ring Gauge', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'ring-gauge' ),
                'hierarchical' => false,
            ),
            'pa_length' => array(
                'label'        => __( 'Length', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'length' ),
                'hierarchical' => false,
            ),
            'pa_packaging' => array(
                'label'        => __( 'Packaging', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'packaging' ),
                'hierarchical' => false,
            ),
        );

        foreach ( $taxonomies as $taxonomy => $args ) {
            if ( ! taxonomy_exists( $taxonomy ) ) {
                register_taxonomy(
                    $taxonomy,
                    'product',
                    array(
                        'label'        => $args['label'],
                        'rewrite'      => $args['rewrite'],
                        'hierarchical' => $args['hierarchical'],
                        'public'       => true,
                        'show_ui'      => true,
                        'show_in_nav_menus' => false,
                        'show_admin_column' => true,
                        'query_var'    => true,
                    )
                );
                error_log( 'CCA: Registered taxonomy: ' . $taxonomy );
            }
        }
    }

    /**
     * AJAX handler for deleting a product
     */
    public function ajax_delete_product() {
        // Verify nonce
        check_ajax_referer( 'cca_ajax_nonce', 'nonce' );

        // Get product ID
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( ! $product_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid product ID', 'custom-cigar-auction' ) ) );
        }

        // Check if user owns the product
        $post = get_post( $product_id );
        if ( ! $post || $post->post_author != get_current_user_id() ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to delete this product', 'custom-cigar-auction' ) ) );
        }

        // Check if it's a CCA product (has our custom meta)
        $is_cca_product = get_post_meta( $product_id, '_cca_item_type', true );
        if ( ! $is_cca_product ) {
            wp_send_json_error( array( 'message' => __( 'This is not a Cigar Auction product', 'custom-cigar-auction' ) ) );
        }

        // Block deletion of live auctions
        if ( function_exists( 'cca_is_active_auction' ) && cca_is_active_auction( $product_id ) ) {
            wp_send_json_error( array( 'message' => __( 'This auction is currently live and cannot be deleted.', 'custom-cigar-auction' ) ) );
        }

        // Delete the product (move to trash)
        $result = wp_trash_post( $product_id );

        if ( $result ) {
            error_log( 'CCA: Product ' . $product_id . ' moved to trash by user ' . get_current_user_id() );
            wp_send_json_success( array( 'message' => __( 'Product deleted successfully', 'custom-cigar-auction' ) ) );
        } else {
            error_log( 'CCA: Failed to delete product ' . $product_id );
            wp_send_json_error( array( 'message' => __( 'Failed to delete product', 'custom-cigar-auction' ) ) );
        }
    }

    // -------------------------------------------------------
    // Accessory Form Processing
    // -------------------------------------------------------

    /**
     * Handle accessory form submission
     */
    public function handle_accessory_submission() {
        if ( ! isset( $_POST['cca_accessory_form_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_POST['cca_accessory_form_nonce'], 'cca_accessory_form' ) ) {
            wp_die( esc_html__( 'Security check failed', 'custom-cigar-auction' ) );
        }

        if ( ! dokan_is_user_seller( get_current_user_id() ) ) {
            wp_die( esc_html__( 'You do not have permission to add products', 'custom-cigar-auction' ) );
        }

        // Check accessories selling permission.
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_sell = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_sell_accessories' );
            if ( ! $can_sell ) {
                wp_die( esc_html__( 'Selling accessories requires admin approval.', 'custom-cigar-auction' ) );
            }
        }

        // Verify disclaimer acceptance.
        if ( empty( $_POST['cca_disclaimer_accepted'] ) ) {
            wp_die( esc_html__( 'You must accept the listing disclaimer before submitting.', 'custom-cigar-auction' ) );
        }

        $editing_product_id = isset( $_POST['cca_product_id'] ) ? absint( $_POST['cca_product_id'] ) : 0;
        $is_edit = $editing_product_id > 0;

        // Verify ownership on edit
        if ( $is_edit ) {
            $post = get_post( $editing_product_id );
            if ( ! $post || (int) $post->post_author !== get_current_user_id() ) {
                wp_die( esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' ) );
            }
        }

        // Sanitize and validate
        $errors    = array();
        $form_data = $this->sanitize_accessory_data( $_POST, $errors );

        if ( ! empty( $errors ) ) {
            set_transient( 'cca_accessory_form_errors_' . get_current_user_id(), $errors, 60 );
            set_transient( 'cca_accessory_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit
                ? CCA_Dashboard::get_accessories_edit_url( $editing_product_id )
                : CCA_Dashboard::get_accessories_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Create or update
        if ( $is_edit ) {
            $product_id      = $this->save_accessory_product( $editing_product_id, $form_data );
            $success_message = 'accessory_updated';
        } else {
            $product_id      = $this->save_accessory_product( 0, $form_data );
            $success_message = 'accessory_added';
        }

        if ( is_wp_error( $product_id ) ) {
            set_transient( 'cca_accessory_form_errors_' . get_current_user_id(), array( $product_id->get_error_message() ), 60 );
            set_transient( 'cca_accessory_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit
                ? CCA_Dashboard::get_accessories_edit_url( $editing_product_id )
                : CCA_Dashboard::get_accessories_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Redirect to Products landing page with success message
        $redirect_url = add_query_arg(
            array( 'message' => $success_message ),
            CCA_Dashboard::get_products_url()
        );
        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Sanitize accessory form data
     *
     * @param array $post_data
     * @param array &$errors
     * @return array
     */
    private function sanitize_accessory_data( $post_data, &$errors ) {
        $data = array();

        $data['title'] = isset( $post_data['cca_accessory_title'] ) ? sanitize_text_field( $post_data['cca_accessory_title'] ) : '';
        if ( empty( $data['title'] ) ) {
            $errors[] = __( 'Product Title is required', 'custom-cigar-auction' );
        }

        $data['short_description'] = isset( $post_data['cca_accessory_description'] ) ? wp_kses_post( $post_data['cca_accessory_description'] ) : '';
        if ( empty( $data['short_description'] ) ) {
            $errors[] = __( 'Short Description is required', 'custom-cigar-auction' );
        }

        $data['accessory_cat'] = isset( $post_data['cca_accessory_category'] ) ? absint( $post_data['cca_accessory_category'] ) : 0;
        if ( empty( $data['accessory_cat'] ) ) {
            $errors[] = __( 'Category is required', 'custom-cigar-auction' );
        }

        $data['brand']    = isset( $post_data['cca_accessory_brand'] ) ? absint( $post_data['cca_accessory_brand'] ) : 0;
        if ( empty( $data['brand'] ) ) {
            $errors[] = __( 'Brand is required', 'custom-cigar-auction' );
        }
        $data['location'] = isset( $post_data['cca_product_location'] ) ? sanitize_text_field( $post_data['cca_product_location'] ) : '';
        if ( empty( $data['location'] ) ) {
            $errors[] = __( 'Location is required', 'custom-cigar-auction' );
        }

        $data['price'] = isset( $post_data['cca_accessory_price'] ) ? floatval( $post_data['cca_accessory_price'] ) : '';
        if ( empty( $data['price'] ) && '0' !== (string) $data['price'] ) {
            $errors[] = __( 'Price is required', 'custom-cigar-auction' );
        }

        $data['stock_qty'] = isset( $post_data['cca_accessory_stock'] ) ? absint( $post_data['cca_accessory_stock'] ) : '';
        if ( '' === $data['stock_qty'] ) {
            $errors[] = __( 'Stock Quantity is required', 'custom-cigar-auction' );
        }

        $data['featured_image']  = isset( $post_data['feat_image_id'] ) ? absint( $post_data['feat_image_id'] ) : 0;
        $data['gallery_images']  = isset( $post_data['product_image_gallery'] ) ? sanitize_text_field( $post_data['product_image_gallery'] ) : '';

        // Delivery fields
        $data['standard_delivery'] = isset( $post_data['cca_standard_delivery'] ) ? sanitize_text_field( $post_data['cca_standard_delivery'] ) : 'no';
        $data['delivery_preference'] = isset( $post_data['cca_delivery_preference'] ) ? sanitize_text_field( $post_data['cca_delivery_preference'] ) : 'worldwide';
        $data['delivery_countries'] = array();
        if ( isset( $post_data['cca_delivery_countries'] ) && is_array( $post_data['cca_delivery_countries'] ) ) {
            $data['delivery_countries'] = array_map( 'sanitize_text_field', $post_data['cca_delivery_countries'] );
        }

        return $data;
    }

    /**
     * Create or update an accessory product
     *
     * @param int   $product_id 0 for new, >0 for update
     * @param array $data
     * @return int|WP_Error
     */
    private function save_accessory_product( $product_id, $data ) {
        $post_data = array(
            'post_title'   => $data['title'],
            'post_content' => '',
            'post_excerpt' => $data['short_description'],
            'post_status'  => 'pending',
            'post_type'    => 'product',
            'post_author'  => get_current_user_id(),
        );

        if ( $product_id > 0 ) {
            $post_data['ID'] = $product_id;
            $result = wp_update_post( $post_data, true );
        } else {
            $result = wp_insert_post( $post_data, true );
        }

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $product_id = $result;

        // Set product type to simple
        wp_set_object_terms( $product_id, 'simple', 'product_type' );

        // Assign accessory category (+ parent "Accessories" = 20)
        $cat_ids = array( 20 ); // Always include parent
        if ( $data['accessory_cat'] > 0 && 20 !== $data['accessory_cat'] ) {
            $cat_ids[] = $data['accessory_cat'];
        }
        wp_set_object_terms( $product_id, $cat_ids, 'product_cat' );

        // Set WooCommerce price meta
        update_post_meta( $product_id, '_regular_price', $data['price'] );
        update_post_meta( $product_id, '_price', $data['price'] );

        // Set stock
        update_post_meta( $product_id, '_manage_stock', 'yes' );
        update_post_meta( $product_id, '_stock', $data['stock_qty'] );
        update_post_meta( $product_id, '_stock_status', $data['stock_qty'] > 0 ? 'instock' : 'outofstock' );

        // Set custom meta
        update_post_meta( $product_id, '_cca_item_type', 'accessory' );
        // Set brand taxonomy
        if ( ! empty( $data['brand'] ) ) {
            wp_set_object_terms( $product_id, array( $data['brand'] ), 'product_brand' );
        } else {
            wp_set_object_terms( $product_id, array(), 'product_brand' );
        }
        update_post_meta( $product_id, '_cca_product_location', $data['location'] );

        // Set visibility
        update_post_meta( $product_id, '_visibility', 'visible' );

        // Featured image
        if ( ! empty( $data['featured_image'] ) ) {
            set_post_thumbnail( $product_id, $data['featured_image'] );
        } else {
            delete_post_thumbnail( $product_id );
        }

        // Gallery images
        if ( ! empty( $data['gallery_images'] ) ) {
            $gallery_ids = array_filter( array_map( 'absint', explode( ',', $data['gallery_images'] ) ) );
            update_post_meta( $product_id, '_product_image_gallery', implode( ',', $gallery_ids ) );
        } else {
            delete_post_meta( $product_id, '_product_image_gallery' );
        }

        // Delivery fields
        $product_attributes = get_post_meta( $product_id, '_product_attributes', true );
        if ( ! is_array( $product_attributes ) ) {
            $product_attributes = array();
        }

        // Standard Delivery Included attribute
        if ( ! empty( $data['standard_delivery'] ) ) {
            $sd_taxonomy = 'pa_standard-delivery-included';
            $this->ensure_woocommerce_attributes_exist( array(
                $sd_taxonomy => array(
                    'label'        => 'Standard Delivery Included',
                    'value'        => '',
                    'position'     => 6,
                    'is_visible'   => 1,
                    'is_variation' => 0,
                    'is_taxonomy'  => 1,
                ),
            ) );

            $sd_label = $data['standard_delivery'] === 'yes' ? 'Yes' : 'No';
            $sd_slug  = sanitize_title( $sd_label );
            $sd_term  = term_exists( $sd_slug, $sd_taxonomy );
            if ( ! $sd_term ) {
                $sd_term = wp_insert_term( $sd_label, $sd_taxonomy );
            }
            if ( ! is_wp_error( $sd_term ) ) {
                wp_set_object_terms( $product_id, array( (int) $sd_term['term_id'] ), $sd_taxonomy, false );
            }
            $product_attributes[ $sd_taxonomy ] = array(
                'name'         => $sd_taxonomy,
                'value'        => '',
                'position'     => 6,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            );
        }

        // Delivery preference and countries
        $delivery_preference = isset( $data['delivery_preference'] ) ? $data['delivery_preference'] : 'worldwide';
        update_post_meta( $product_id, '_cca_delivery_preference', $delivery_preference );

        $dt_taxonomy = 'pa_delivery-to';
        $this->ensure_woocommerce_attributes_exist( array(
            $dt_taxonomy => array(
                'label'        => 'Delivery To',
                'value'        => '',
                'position'     => 7,
                'is_visible'   => 1,
                'is_variation' => 0,
                'is_taxonomy'  => 1,
            ),
        ) );

        $dt_term_ids = array();
        $wc_countries = WC()->countries->get_countries();

        if ( $delivery_preference === 'worldwide' ) {
            $term = term_exists( 'worldwide', $dt_taxonomy );
            if ( ! $term ) {
                $term = wp_insert_term( 'Worldwide', $dt_taxonomy );
            }
            if ( ! is_wp_error( $term ) ) {
                $dt_term_ids[] = (int) $term['term_id'];
            }
        } elseif ( $delivery_preference === 'eu_only' ) {
            $term = term_exists( 'eu-countries-only', $dt_taxonomy );
            if ( ! $term ) {
                $term = wp_insert_term( 'EU Countries Only', $dt_taxonomy, array( 'slug' => 'eu-countries-only' ) );
            }
            if ( ! is_wp_error( $term ) ) {
                $dt_term_ids[] = (int) $term['term_id'];
            }
        } elseif ( ! empty( $data['delivery_countries'] ) ) {
            foreach ( $data['delivery_countries'] as $country_code ) {
                $country_name = isset( $wc_countries[ $country_code ] ) ? $wc_countries[ $country_code ] : $country_code;
                $term_slug = sanitize_title( $country_code );
                $term = term_exists( $term_slug, $dt_taxonomy );
                if ( ! $term ) {
                    $term = wp_insert_term( $country_name, $dt_taxonomy, array( 'slug' => $term_slug ) );
                }
                if ( ! is_wp_error( $term ) ) {
                    $dt_term_ids[] = (int) $term['term_id'];
                }
            }
        }

        wp_set_object_terms( $product_id, $dt_term_ids, $dt_taxonomy, false );

        $product_attributes[ $dt_taxonomy ] = array(
            'name'         => $dt_taxonomy,
            'value'        => '',
            'position'     => 7,
            'is_visible'   => 1,
            'is_variation' => 0,
            'is_taxonomy'  => 1,
        );

        // Save delivery countries as post meta
        if ( isset( $data['delivery_countries'] ) ) {
            update_post_meta( $product_id, '_cca_delivery_countries', $data['delivery_countries'] );
        }

        // Save product attributes
        update_post_meta( $product_id, '_product_attributes', $product_attributes );

        return $product_id;
    }

    // -------------------------------------------------------
    // Buy Now Cigars Form Processing
    // -------------------------------------------------------

    /**
     * Handle buy now cigar form submission
     */
    public function handle_buy_now_submission() {
        if ( ! isset( $_POST['cca_add_buy_now_product_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_POST['cca_add_buy_now_product_nonce'], 'cca_add_buy_now_product' ) ) {
            wp_die( esc_html__( 'Security check failed', 'custom-cigar-auction' ) );
        }

        if ( ! dokan_is_user_seller( get_current_user_id() ) ) {
            wp_die( esc_html__( 'You do not have permission to add products', 'custom-cigar-auction' ) );
        }

        // Check buy now permission.
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
            if ( ! $can_buy_now ) {
                wp_die( esc_html__( 'Listing Buy Now cigars requires a Gentleman tier subscription or higher.', 'custom-cigar-auction' ) );
            }
        }

        // Verify disclaimer acceptance.
        if ( empty( $_POST['cca_disclaimer_accepted'] ) ) {
            wp_die( esc_html__( 'You must accept the listing disclaimer before submitting.', 'custom-cigar-auction' ) );
        }

        $editing_product_id = isset( $_POST['cca_product_id'] ) ? absint( $_POST['cca_product_id'] ) : 0;
        $is_edit = $editing_product_id > 0;

        // Verify ownership on edit
        if ( $is_edit ) {
            $post = get_post( $editing_product_id );
            if ( ! $post || (int) $post->post_author !== get_current_user_id() ) {
                wp_die( esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' ) );
            }
        }

        // Sanitize and validate
        $errors    = array();
        $form_data = $this->sanitize_buy_now_data( $_POST, $errors );

        if ( ! empty( $errors ) ) {
            set_transient( 'cca_buy_now_form_errors_' . get_current_user_id(), $errors, 60 );
            set_transient( 'cca_buy_now_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit
                ? CCA_Dashboard::get_buy_now_edit_url( $editing_product_id )
                : CCA_Dashboard::get_buy_now_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Create or update
        if ( $is_edit ) {
            $product_id      = $this->update_buy_now_product( $editing_product_id, $form_data );
            $success_message = 'product_updated';
        } else {
            $product_id      = $this->save_buy_now_product( $form_data );
            $success_message = 'product_added';
        }

        if ( is_wp_error( $product_id ) ) {
            set_transient( 'cca_buy_now_form_errors_' . get_current_user_id(), array( $product_id->get_error_message() ), 60 );
            set_transient( 'cca_buy_now_form_data_' . get_current_user_id(), $form_data, 60 );
            $redirect_url = $is_edit
                ? CCA_Dashboard::get_buy_now_edit_url( $editing_product_id )
                : CCA_Dashboard::get_buy_now_add_url();
            wp_safe_redirect( $redirect_url );
            exit;
        }

        // Success — redirect to Products landing page
        $redirect_url = add_query_arg(
            array( 'message' => $success_message ),
            CCA_Dashboard::get_products_url()
        );
        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Sanitize buy now cigar form data
     *
     * @param array $post_data
     * @param array &$errors
     * @return array
     */
    private function sanitize_buy_now_data( $post_data, &$errors ) {
        $data = array();

        $data['item_type'] = 'buy_now_cigar';

        // Brand/Marca
        $data['brand'] = isset( $post_data['cca_brand'] ) ? sanitize_text_field( $post_data['cca_brand'] ) : '';
        if ( empty( $data['brand'] ) ) {
            $errors[] = __( 'Brand is required', 'custom-cigar-auction' );
        }

        // Vitola
        $data['vitola'] = isset( $post_data['cca_vitola'] ) ? sanitize_text_field( $post_data['cca_vitola'] ) : '';
        if ( empty( $data['vitola'] ) ) {
            $errors[] = __( 'Vitola is required', 'custom-cigar-auction' );
        }

        // Packaging
        $data['packaging'] = isset( $post_data['cca_packaging'] ) ? sanitize_text_field( $post_data['cca_packaging'] ) : '';
        if ( empty( $data['packaging'] ) ) {
            $errors[] = __( 'Packaging is required', 'custom-cigar-auction' );
        }

        // Ring Gauge & Length (auto-filled, read-only)
        $data['ring_gauge'] = isset( $post_data['cca_ring_gauge'] ) ? sanitize_text_field( $post_data['cca_ring_gauge'] ) : '';
        $data['length']     = isset( $post_data['cca_length'] ) ? sanitize_text_field( $post_data['cca_length'] ) : '';

        // Year
        $data['year'] = isset( $post_data['cca_year'] ) ? absint( $post_data['cca_year'] ) : '';
        if ( empty( $data['year'] ) ) {
            $errors[] = __( 'Year is required', 'custom-cigar-auction' );
        }

        // Delivery fields
        $data['standard_delivery']   = isset( $post_data['cca_standard_delivery'] ) ? sanitize_text_field( $post_data['cca_standard_delivery'] ) : 'no';
        $data['delivery_preference'] = isset( $post_data['cca_delivery_preference'] ) ? sanitize_text_field( $post_data['cca_delivery_preference'] ) : 'worldwide';
        $data['delivery_countries']  = array();
        if ( isset( $post_data['cca_delivery_countries'] ) && is_array( $post_data['cca_delivery_countries'] ) ) {
            $data['delivery_countries'] = array_map( 'sanitize_text_field', $post_data['cca_delivery_countries'] );
        }

        // Price
        $data['price'] = isset( $post_data['cca_buy_now_price'] ) ? floatval( $post_data['cca_buy_now_price'] ) : 0;
        if ( $data['price'] <= 0 ) {
            $errors[] = __( 'Please enter a valid price', 'custom-cigar-auction' );
        }

        // Stock Quantity
        $data['stock_qty'] = isset( $post_data['cca_stock_qty'] ) ? absint( $post_data['cca_stock_qty'] ) : 0;
        if ( $data['stock_qty'] < 1 ) {
            $errors[] = __( 'Stock quantity must be at least 1', 'custom-cigar-auction' );
        }

        return $data;
    }

    /**
     * Create a buy now cigar product (simple WooCommerce product)
     *
     * @param array $data
     * @return int|WP_Error
     */
    private function save_buy_now_product( $data ) {
        // Generate product title: Year Brand Vitola
        $product_title = sprintf( '%s %s %s', $data['year'], $data['brand'], $data['vitola'] );

        $product_id = wp_insert_post( array(
            'post_title'   => $product_title,
            'post_content' => '',
            'post_status'  => 'pending',
            'post_type'    => 'product',
            'post_author'  => get_current_user_id(),
        ), true );

        if ( is_wp_error( $product_id ) ) {
            return $product_id;
        }

        // Set product type to simple
        wp_set_object_terms( $product_id, 'simple', 'product_type' );

        // Assign to 'cigars' category so it shows on In Stock Cigars page
        $cigars_term = get_term_by( 'slug', 'cigars', 'product_cat' );
        if ( $cigars_term ) {
            wp_set_object_terms( $product_id, array( $cigars_term->term_id ), 'product_cat' );
        }

        // Set brand taxonomy
        if ( ! empty( $data['brand'] ) ) {
            $brand_slug = sanitize_title( $data['brand'] );
            $brand_term = term_exists( $brand_slug, 'product_brand' );
            if ( ! $brand_term ) {
                $brand_term = wp_insert_term( $data['brand'], 'product_brand' );
            }
            if ( ! is_wp_error( $brand_term ) ) {
                wp_set_object_terms( $product_id, array( (int) $brand_term['term_id'] ), 'product_brand' );
            }
        }

        // CCA meta
        update_post_meta( $product_id, '_cca_item_type', 'buy_now_cigar' );
        update_post_meta( $product_id, '_cca_brand', $data['brand'] );
        update_post_meta( $product_id, '_cca_vitola', $data['vitola'] );
        update_post_meta( $product_id, '_cca_packaging', $data['packaging'] );
        update_post_meta( $product_id, '_cca_ring_gauge', $data['ring_gauge'] );
        update_post_meta( $product_id, '_cca_length', $data['length'] );
        update_post_meta( $product_id, '_cca_year', $data['year'] );
        update_post_meta( $product_id, '_cca_delivery_preference', $data['delivery_preference'] );
        update_post_meta( $product_id, '_cca_standard_delivery', $data['standard_delivery'] );

        // WooCommerce price meta
        update_post_meta( $product_id, '_regular_price', $data['price'] );
        update_post_meta( $product_id, '_price', $data['price'] );

        // Stock management
        update_post_meta( $product_id, '_manage_stock', 'yes' );
        update_post_meta( $product_id, '_stock', $data['stock_qty'] );
        update_post_meta( $product_id, '_stock_status', 'instock' );

        // Visibility and Dokan vendor
        update_post_meta( $product_id, '_visibility', 'visible' );
        update_post_meta( $product_id, '_sold_individually', 'no' );
        update_post_meta( $product_id, '_dokan_vendor_id', get_current_user_id() );

        // Save cigar data as WooCommerce product attributes (reuse existing method)
        $this->save_cigar_attributes( $product_id, $data );

        // Trigger Dokan action for compatibility
        do_action( 'dokan_new_product_added', $product_id, array(
            'post_title'  => $product_title,
            'post_status' => 'pending',
            'post_type'   => 'product',
            'post_author' => get_current_user_id(),
        ) );

        // Clear Dokan product cache
        $vendor_id = get_current_user_id();
        if ( class_exists( '\WeDevs\Dokan\Cache' ) ) {
            \WeDevs\Dokan\Cache::invalidate_group( "seller_product_data_{$vendor_id}" );
            \WeDevs\Dokan\Cache::invalidate_group( 'product_data' );
        }

        return $product_id;
    }

    /**
     * Update an existing buy now cigar product
     *
     * @param int   $product_id
     * @param array $data
     * @return int|WP_Error
     */
    private function update_buy_now_product( $product_id, $data ) {
        // Generate product title: Year Brand Vitola
        $product_title = sprintf( '%s %s %s', $data['year'], $data['brand'], $data['vitola'] );

        $result = wp_update_post( array(
            'ID'         => $product_id,
            'post_title' => $product_title,
            'post_status' => 'pending',
        ), true );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        // Ensure product type stays simple
        wp_set_object_terms( $product_id, 'simple', 'product_type' );

        // Assign to 'cigars' category
        $cigars_term = get_term_by( 'slug', 'cigars', 'product_cat' );
        if ( $cigars_term ) {
            wp_set_object_terms( $product_id, array( $cigars_term->term_id ), 'product_cat' );
        }

        // Update brand taxonomy
        if ( ! empty( $data['brand'] ) ) {
            $brand_slug = sanitize_title( $data['brand'] );
            $brand_term = term_exists( $brand_slug, 'product_brand' );
            if ( ! $brand_term ) {
                $brand_term = wp_insert_term( $data['brand'], 'product_brand' );
            }
            if ( ! is_wp_error( $brand_term ) ) {
                wp_set_object_terms( $product_id, array( (int) $brand_term['term_id'] ), 'product_brand' );
            }
        }

        // Update CCA meta
        update_post_meta( $product_id, '_cca_item_type', 'buy_now_cigar' );
        update_post_meta( $product_id, '_cca_brand', $data['brand'] );
        update_post_meta( $product_id, '_cca_vitola', $data['vitola'] );
        update_post_meta( $product_id, '_cca_packaging', $data['packaging'] );
        update_post_meta( $product_id, '_cca_ring_gauge', $data['ring_gauge'] );
        update_post_meta( $product_id, '_cca_length', $data['length'] );
        update_post_meta( $product_id, '_cca_year', $data['year'] );
        update_post_meta( $product_id, '_cca_delivery_preference', $data['delivery_preference'] );
        update_post_meta( $product_id, '_cca_standard_delivery', $data['standard_delivery'] );

        // Update WooCommerce price meta
        update_post_meta( $product_id, '_regular_price', $data['price'] );
        update_post_meta( $product_id, '_price', $data['price'] );

        // Update stock
        update_post_meta( $product_id, '_manage_stock', 'yes' );
        update_post_meta( $product_id, '_stock', $data['stock_qty'] );
        update_post_meta( $product_id, '_stock_status', $data['stock_qty'] > 0 ? 'instock' : 'outofstock' );

        // Visibility
        update_post_meta( $product_id, '_visibility', 'visible' );
        update_post_meta( $product_id, '_sold_individually', 'no' );

        // Save cigar data as WooCommerce product attributes (reuse existing method)
        $this->save_cigar_attributes( $product_id, $data );

        // Trigger Dokan action for compatibility
        do_action( 'dokan_product_updated', $product_id );

        // Clear Dokan product cache
        $vendor_id = get_current_user_id();
        if ( class_exists( '\WeDevs\Dokan\Cache' ) ) {
            \WeDevs\Dokan\Cache::invalidate_group( "seller_product_data_{$vendor_id}" );
            \WeDevs\Dokan\Cache::invalidate_group( 'product_data' );
        }

        return $product_id;
    }
}
