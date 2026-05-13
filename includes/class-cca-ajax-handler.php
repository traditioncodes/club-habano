<?php
/**
 * AJAX Handler Class
 *
 * Handles AJAX requests for cigar data lookups
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CCA AJAX Handler Class
 */
class CCA_AJAX_Handler {

    /**
     * Instance
     *
     * @var CCA_AJAX_Handler
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return CCA_AJAX_Handler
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
        // AJAX endpoints for logged-in users
        add_action( 'wp_ajax_cca_get_brands', array( $this, 'get_brands' ) );
        add_action( 'wp_ajax_cca_get_vitolas', array( $this, 'get_vitolas' ) );
        add_action( 'wp_ajax_cca_get_cigar_data', array( $this, 'get_cigar_data' ) );
        add_action( 'wp_ajax_cca_clear_cache', array( $this, 'clear_cache' ) );
    }

    /**
     * Get all brands
     */
    public function get_brands() {
        // Verify nonce
        check_ajax_referer( 'cca_cigar_data_nonce', 'nonce' );

        $cigar_data = CCA_Cigar_Data::instance();
        $brands = $cigar_data->get_brands();

        wp_send_json_success( array(
            'brands' => $brands,
        ) );
    }

    /**
     * Get vitolas for a specific brand
     */
    public function get_vitolas() {
        // Verify nonce
        check_ajax_referer( 'cca_cigar_data_nonce', 'nonce' );

        $brand = isset( $_POST['brand'] ) ? sanitize_text_field( $_POST['brand'] ) : '';

        if ( empty( $brand ) ) {
            wp_send_json_error( array(
                'message' => __( 'Brand is required', 'custom-cigar-auction' ),
            ) );
        }

        $cigar_data = CCA_Cigar_Data::instance();
        $vitolas = $cigar_data->get_vitolas( $brand );

        wp_send_json_success( array(
            'vitolas' => $vitolas,
        ) );
    }

    /**
     * Get complete cigar data (ring gauge, length, packaging)
     */
    public function get_cigar_data() {
        // Verify nonce
        check_ajax_referer( 'cca_cigar_data_nonce', 'nonce' );

        $brand = isset( $_POST['brand'] ) ? sanitize_text_field( $_POST['brand'] ) : '';
        $vitola = isset( $_POST['vitola'] ) ? sanitize_text_field( $_POST['vitola'] ) : '';

        if ( empty( $brand ) || empty( $vitola ) ) {
            wp_send_json_error( array(
                'message' => __( 'Brand and Vitola are required', 'custom-cigar-auction' ),
            ) );
        }

        $cigar_data = CCA_Cigar_Data::instance();
        $data = $cigar_data->get_cigar_data( $brand, $vitola );

        if ( null === $data ) {
            wp_send_json_error( array(
                'message' => __( 'No data found for this Brand and Vitola combination', 'custom-cigar-auction' ),
            ) );
        }

        wp_send_json_success( array(
            'ring_gauge' => $data['ring_gauge'],
            'length'     => $data['length'],
            'packaging'  => $data['packaging'],
        ) );
    }

    /**
     * Clear cigar data cache (admin only)
     */
    public function clear_cache() {
        // Verify nonce
        check_ajax_referer( 'cca_cigar_data_nonce', 'nonce' );

        // Check if user is admin
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => __( 'You do not have permission to clear cache', 'custom-cigar-auction' ),
            ) );
        }

        $cigar_data = CCA_Cigar_Data::instance();
        $cigar_data->clear_cache();

        wp_send_json_success( array(
            'message' => __( 'Cache cleared successfully', 'custom-cigar-auction' ),
        ) );
    }
}
