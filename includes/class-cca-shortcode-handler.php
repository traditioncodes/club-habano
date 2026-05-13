<?php
/**
 * Shortcode Handler - Manages custom auction product form shortcode
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CCA Shortcode Handler Class
 */
class CCA_Shortcode_Handler {

    /**
     * Instance
     *
     * @var CCA_Shortcode_Handler
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return CCA_Shortcode_Handler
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
        // Register shortcodes
        add_shortcode( 'cca_add_auction_product', array( $this, 'render_add_product_form' ) );
        add_shortcode( 'cca_edit_auction_product', array( $this, 'render_edit_product_form' ) );
        add_shortcode( 'cca_live_auctions', array( $this, 'render_live_auctions' ) );
        add_shortcode( 'cca_auction_carousel', array( $this, 'render_auction_carousel' ) );
        add_shortcode( 'cca_auction_archive', array( $this, 'render_auction_archive' ) );
        add_shortcode( 'cca_auction_archive_search', array( $this, 'render_auction_archive_search' ) );
        add_shortcode( 'cca_instock_carousel', array( $this, 'render_instock_carousel' ) );
        add_shortcode( 'cca_instock_cigars', array( $this, 'render_instock_cigars' ) );
        add_shortcode( 'cca_instock_cigars_search', array( $this, 'render_instock_cigars_search' ) );
        add_shortcode( 'cca_accessories', array( $this, 'render_accessories' ) );
        add_shortcode( 'cca_accessories_archive', array( $this, 'render_accessories_archive' ) );
        add_shortcode( 'cca_accessories_archive_search', array( $this, 'render_accessories_archive_search' ) );
        add_shortcode( 'cca_related_accessories', array( $this, 'render_related_accessories' ) );

        // Shortcodes for Elementor and custom loops
        add_shortcode( 'cca_auction_timer', array( $this, 'shortcode_auction_timer' ) );
        add_shortcode( 'cca_auction_price', array( $this, 'shortcode_auction_price' ) );
        add_shortcode( 'cca_auction_bids', array( $this, 'shortcode_auction_bids' ) );
        add_shortcode( 'cca_auction_seller', array( $this, 'shortcode_auction_seller' ) );
        add_shortcode( 'cca_auction_info', array( $this, 'shortcode_auction_info' ) );

        // Membership button shortcode
        add_shortcode( 'cca_membership_button', array( $this, 'render_membership_button' ) );

        // Enqueue assets
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // Bust carousel transient cache when any product is updated
        add_action( 'woocommerce_update_product', array( $this, 'clear_carousel_transients' ) );
        add_action( 'woocommerce_new_product', array( $this, 'clear_carousel_transients' ) );
        add_action( 'trashed_post', array( $this, 'clear_carousel_transients' ) );

        // AJAX handlers for load more
        add_action( 'wp_ajax_cca_load_more_accessories', array( $this, 'ajax_load_more_accessories' ) );
        add_action( 'wp_ajax_nopriv_cca_load_more_accessories', array( $this, 'ajax_load_more_accessories' ) );
        add_action( 'wp_ajax_cca_load_more_auctions', array( $this, 'ajax_load_more_auctions' ) );
        add_action( 'wp_ajax_nopriv_cca_load_more_auctions', array( $this, 'ajax_load_more_auctions' ) );
        add_action( 'wp_ajax_cca_archive_query', array( $this, 'ajax_archive_query' ) );
        add_action( 'wp_ajax_nopriv_cca_archive_query', array( $this, 'ajax_archive_query' ) );
        add_action( 'wp_ajax_cca_load_more_instock', array( $this, 'ajax_load_more_instock' ) );
        add_action( 'wp_ajax_nopriv_cca_load_more_instock', array( $this, 'ajax_load_more_instock' ) );
        add_action( 'wp_ajax_cca_instock_query', array( $this, 'ajax_instock_query' ) );
        add_action( 'wp_ajax_nopriv_cca_instock_query', array( $this, 'ajax_instock_query' ) );
        add_action( 'wp_ajax_cca_accessories_archive_query', array( $this, 'ajax_accessories_archive_query' ) );
        add_action( 'wp_ajax_nopriv_cca_accessories_archive_query', array( $this, 'ajax_accessories_archive_query' ) );

        // AJAX handler for membership add-to-cart
        add_action( 'wp_ajax_cca_membership_add_to_cart', array( $this, 'ajax_membership_add_to_cart' ) );
        add_action( 'wp_ajax_nopriv_cca_membership_add_to_cart', array( $this, 'ajax_membership_add_to_cart' ) );

        // AJAX handler for the auction Quick View drawer.
        add_action( 'wp_ajax_cca_quickview', array( $this, 'ajax_quickview' ) );
        add_action( 'wp_ajax_nopriv_cca_quickview', array( $this, 'ajax_quickview' ) );
        add_action( 'wp_ajax_cca_quickview_place_bid', array( $this, 'ajax_quickview_place_bid' ) );
        add_action( 'wp_ajax_nopriv_cca_quickview_place_bid', array( $this, 'ajax_quickview_place_bid' ) );

        // Emit the empty Quick View drawer shell once, late in the footer,
        // on any page that rendered an auction tile.
        add_action( 'wp_footer', array( $this, 'render_quickview_drawer' ), 25 );
    }

    /**
     * Render add product form
     *
     * @return string
     */
    public function render_add_product_form() {
        // Check if user can add products
        if ( ! dokan_is_user_seller( get_current_user_id() ) ) {
            return '<div class="dokan-alert dokan-alert-danger">' .
                   esc_html__( 'You must be a vendor to access this page.', 'custom-cigar-auction' ) .
                   '</div>';
        }

        if ( ! dokan_is_seller_enabled( get_current_user_id() ) ) {
            return '<div class="dokan-alert dokan-alert-danger">' .
                   esc_html__( 'Your account is not enabled for selling.', 'custom-cigar-auction' ) .
                   '</div>';
        }

        // Check auction listing permission.
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_list_auctions = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_list_auctions' );
            if ( ! $can_list_auctions ) {
                return '<div class="dokan-alert dokan-alert-warning">' .
                       '<p>' . esc_html__( 'Listing auctions requires a Connoisseur tier subscription or higher.', 'custom-cigar-auction' ) . '</p>' .
                       '<a href="' . esc_url( home_url( '/membership/' ) ) . '" class="dokan-btn dokan-btn-theme">' .
                       esc_html__( 'View Memberships', 'custom-cigar-auction' ) . '</a>' .
                       '</div>';
            }
        }

        // Start output buffering
        ob_start();

        // Load the form template
        include CCA_PLUGIN_DIR . 'templates/custom-auction-form.php';

        return ob_get_clean();
    }

    /**
     * Render edit product form
     *
     * @return string
     */
    public function render_edit_product_form() {
        $product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;

        if ( ! $product_id ) {
            return '<div class="dokan-alert dokan-alert-danger">' .
                   esc_html__( 'Invalid product ID.', 'custom-cigar-auction' ) .
                   '</div>';
        }

        // Check if user owns this product
        $product = wc_get_product( $product_id );
        $post = get_post( $product_id );
        if ( ! $product || ! $post || $post->post_author != get_current_user_id() ) {
            return '<div class="dokan-alert dokan-alert-danger">' .
                   esc_html__( 'You do not have permission to edit this product.', 'custom-cigar-auction' ) .
                   '</div>';
        }

        // Check auction listing permission for auction products.
        if ( $product->get_type() === 'auction' && class_exists( 'MD_Permission_Manager' ) ) {
            $can_list_auctions = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_list_auctions' );
            if ( ! $can_list_auctions ) {
                return '<div class="dokan-alert dokan-alert-warning">' .
                       '<p>' . esc_html__( 'Editing auctions requires a Connoisseur tier subscription or higher.', 'custom-cigar-auction' ) . '</p>' .
                       '<a href="' . esc_url( home_url( '/membership/' ) ) . '" class="dokan-btn dokan-btn-theme">' .
                       esc_html__( 'View Memberships', 'custom-cigar-auction' ) . '</a>' .
                       '</div>';
            }
        }

        // Start output buffering
        ob_start();

        // Load the edit form template
        include CCA_PLUGIN_DIR . 'templates/custom-auction-edit-form.php';

        return ob_get_clean();
    }

    /**
     * Render live auctions grid
     *
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_live_auctions( $atts ) {
        // Check buying permission - everyone can VIEW, only those with permission can BID.
        // Guests (not logged in) cannot bid. Logged-in users need md_can_buy permission.
        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true; // Fallback if Permission Manager not available.
            }
        }

        // Parse shortcode attributes (defaults)
        $atts = shortcode_atts(
            array(
                'per_page'    => 12,
                'columns'     => 4,
                'orderby'     => 'date',
                'order'       => 'DESC',
                'show_ended'  => 'no',
                'show_toolbar' => 'yes',
            ),
            $atts,
            'cca_live_auctions'
        );

        // Get values from URL parameters (override shortcode defaults)
        $per_page = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : absint( $atts['per_page'] );
        $orderby  = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : sanitize_text_field( $atts['orderby'] );

        // Validate per_page (only allow 12, 24, 36)
        $allowed_per_page = array( 12, 24, 36 );
        if ( ! in_array( $per_page, $allowed_per_page, true ) ) {
            $per_page = 12;
        }

        // Validate orderby
        $allowed_orderby = array( 'date', 'uwa_ending', 'uwa_started', 'uwa_active', 'price', 'price-desc' );
        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'date';
        }

        $columns     = absint( $atts['columns'] );
        $show_ended  = sanitize_text_field( $atts['show_ended'] );
        $show_toolbar = sanitize_text_field( $atts['show_toolbar'] );

        // Get current page for pagination
        $paged = ( get_query_var( 'paged' ) ) ? absint( get_query_var( 'paged' ) ) : 1;

        // Current time for auction queries
        $current_time = current_time( 'Y-m-d H:i' );

        // Build query args based on sorting option
        switch ( $orderby ) {
            case 'uwa_ending':
                // Sort by ending soon (soonest ending first)
                $meta_query = array(
                    'relation' => 'AND',
                    'woo_ua_auction_end_date' => array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'type'    => 'DATETIME',
                        'compare' => '>=',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                $query_orderby = array( 'woo_ua_auction_end_date' => 'ASC', 'title' => 'ASC' );
                $query_order   = 'ASC';
                break;

            case 'uwa_started':
                // Sort by just started (most recently started first)
                $meta_query = array(
                    'relation' => 'AND',
                    'woo_ua_auction_start_date' => array(
                        'key'     => 'woo_ua_auction_start_date',
                        'value'   => $current_time,
                        'type'    => 'DATETIME',
                        'compare' => '<=',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                $query_orderby = array( 'woo_ua_auction_start_date' => 'DESC' );
                $query_order   = 'DESC';
                break;

            case 'uwa_active':
                // Sort by most active (highest bid count first)
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                    'uwa_most_active' => array(
                        'key'     => 'woo_ua_auction_bid_count',
                        'type'    => 'NUMERIC',
                        'compare' => 'EXISTS',
                    ),
                );
                if ( $show_ended === 'no' ) {
                    $meta_query[] = array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    );
                }
                $query_orderby = array( 'uwa_most_active' => 'DESC' );
                $query_order   = 'DESC';
                break;

            case 'price':
                // Sort by price low to high
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                if ( $show_ended === 'no' ) {
                    $meta_query[] = array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    );
                }
                $query_orderby = 'meta_value_num';
                $query_order   = 'ASC';
                break;

            case 'price-desc':
                // Sort by price high to low
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                if ( $show_ended === 'no' ) {
                    $meta_query[] = array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    );
                }
                $query_orderby = 'meta_value_num';
                $query_order   = 'DESC';
                break;

            case 'date':
            default:
                // Default: Sort by newest first (post date)
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                if ( $show_ended === 'no' ) {
                    $meta_query[] = array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => current_time( 'mysql' ),
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    );
                }
                $query_orderby = 'date';
                $query_order   = 'DESC';
                break;
        }

        // Handle multiple brand selection (comma-separated string or array)
        $selected_brands = array();
        if ( isset( $_GET['brands'] ) ) {
            if ( is_array( $_GET['brands'] ) ) {
                $selected_brands = array_map( 'absint', $_GET['brands'] );
            } else {
                $selected_brands = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['brands'] ) ) ) );
            }
            $selected_brands = array_filter( $selected_brands );
        }

        // Handle ring gauge filter
        $selected_ring_gauges = array();
        if ( isset( $_GET['ring_gauge'] ) ) {
            $selected_ring_gauges = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ring_gauge'] ) ) ) );
            $selected_ring_gauges = array_filter( $selected_ring_gauges );
        }

        // Handle length filter
        $selected_lengths = array();
        if ( isset( $_GET['length'] ) ) {
            $selected_lengths = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['length'] ) ) ) );
            $selected_lengths = array_filter( $selected_lengths );
        }

        // Build tax_query - start with auction product type filter
        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
            ),
        );

        // Add brand filter if selected (from sidebar) - supports multiple brands
        if ( ! empty( $selected_brands ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $selected_brands,
                'operator' => 'IN',
            );
        }

        // Add ring gauge filter
        if ( ! empty( $selected_ring_gauges ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_ring-gauge',
                'field'    => 'term_id',
                'terms'    => $selected_ring_gauges,
                'operator' => 'IN',
            );
        }

        // Add length filter
        if ( ! empty( $selected_lengths ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_length',
                'field'    => 'term_id',
                'terms'    => $selected_lengths,
                'operator' => 'IN',
            );
        }

        // Handle Elementor/WooCommerce filter parameters from URL
        // Product Brand filter (filter_product_brand)
        if ( ! empty( $_GET['filter_product_brand'] ) ) {
            $brand_ids = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['filter_product_brand'] ) ) ) );
            if ( ! empty( $brand_ids ) ) {
                $tax_query[] = array(
                    'taxonomy' => 'product_brand',
                    'field'    => 'term_id',
                    'terms'    => $brand_ids,
                    'operator' => 'IN',
                );
            }
        }

        // Product Category filter (filter_product_cat)
        if ( ! empty( $_GET['filter_product_cat'] ) ) {
            $cat_ids = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['filter_product_cat'] ) ) ) );
            if ( ! empty( $cat_ids ) ) {
                $tax_query[] = array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $cat_ids,
                    'operator' => 'IN',
                );
            }
        }

        // Product Tag filter (filter_product_tag)
        if ( ! empty( $_GET['filter_product_tag'] ) ) {
            $tag_ids = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['filter_product_tag'] ) ) ) );
            if ( ! empty( $tag_ids ) ) {
                $tax_query[] = array(
                    'taxonomy' => 'product_tag',
                    'field'    => 'term_id',
                    'terms'    => $tag_ids,
                    'operator' => 'IN',
                );
            }
        }

        // Product Attribute filters (filter_pa_*)
        foreach ( $_GET as $key => $value ) {
            if ( strpos( $key, 'filter_pa_' ) === 0 && ! empty( $value ) ) {
                $attribute_name = str_replace( 'filter_pa_', '', $key );
                $attribute_taxonomy = 'pa_' . sanitize_text_field( $attribute_name );

                // Check if this is a valid product attribute taxonomy
                if ( taxonomy_exists( $attribute_taxonomy ) ) {
                    $term_ids = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $value ) ) ) );
                    if ( ! empty( $term_ids ) ) {
                        $tax_query[] = array(
                            'taxonomy' => $attribute_taxonomy,
                            'field'    => 'term_id',
                            'terms'    => $term_ids,
                            'operator' => 'IN',
                        );
                    }
                }
            }
        }

        // Price range filters (min_price, max_price)
        if ( ! empty( $_GET['min_price'] ) || ! empty( $_GET['max_price'] ) ) {
            $min_price = ! empty( $_GET['min_price'] ) ? floatval( $_GET['min_price'] ) : 0;
            $max_price = ! empty( $_GET['max_price'] ) ? floatval( $_GET['max_price'] ) : PHP_FLOAT_MAX;

            $meta_query[] = array(
                'key'     => '_price',
                'value'   => array( $min_price, $max_price ),
                'type'    => 'DECIMAL',
                'compare' => 'BETWEEN',
            );
        }

        // Query auction products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => $query_orderby,
            'order'          => $query_order,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
            'meta_query'     => $meta_query,
        );

        // Add meta_key for price sorting
        if ( in_array( $orderby, array( 'price', 'price-desc' ), true ) ) {
            $args['meta_key'] = '_price';
        }

        $auction_query = new WP_Query( $args );

        // Enqueue carousel CSS (for tile styles - shared between carousel and grid)
        wp_enqueue_style(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
            array(),
            CCA_VERSION
        );

        // Enqueue shared brand filter
        wp_enqueue_style(
            'cca-brand-filter',
            CCA_PLUGIN_URL . 'assets/css/brand-filter.css',
            array(),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-brand-filter',
            CCA_PLUGIN_URL . 'assets/js/brand-filter.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );

        // Enqueue grid layout CSS (toolbar, grid, pagination)
        wp_enqueue_style(
            'cca-live-auctions-grid',
            CCA_PLUGIN_URL . 'assets/css/live-auctions-grid.css',
            array( 'cca-auction-carousel', 'cca-brand-filter' ),
            CCA_VERSION
        );

        // Enqueue grid JavaScript (countdown timers + load more)
        wp_enqueue_script(
            'cca-live-auctions-grid',
            CCA_PLUGIN_URL . 'assets/js/live-auctions-grid.js',
            array( 'jquery', 'cca-brand-filter' ),
            CCA_VERSION,
            true
        );

        // Localize script for AJAX Load More
        wp_localize_script(
            'cca-live-auctions-grid',
            'ccaLiveAuctions',
            array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'cca_live_auctions_nonce' ),
            )
        );

        // Define sorting options for dropdown
        $sorting_options = array(
            'date'        => __( 'Default Sorting', 'custom-cigar-auction' ),
            'uwa_ending'  => __( 'Ending Soon', 'custom-cigar-auction' ),
            'uwa_started' => __( 'Just Started', 'custom-cigar-auction' ),
            'uwa_active'  => __( 'Most Active', 'custom-cigar-auction' ),
            'price'       => __( 'Price: Low to High', 'custom-cigar-auction' ),
            'price-desc'  => __( 'Price: High to Low', 'custom-cigar-auction' ),
        );

        // Define per-page options
        $per_page_options = array( 12, 24, 36 );

        // Get brands that have live auction products
        $brand_query_args = array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'tax_query'      => array(
                'relation' => 'AND',
                array(
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => array( 'auction' ),
                ),
            ),
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => 'woo_ua_auction_closed',
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'     => 'woo_ua_auction_end_date',
                    'value'   => current_time( 'mysql' ),
                    'compare' => '>=',
                    'type'    => 'DATETIME',
                ),
            ),
        );

        $auction_product_ids = get_posts( $brand_query_args );

        $brand_term_ids = array();
        if ( ! empty( $auction_product_ids ) ) {
            foreach ( $auction_product_ids as $pid ) {
                $product_brands = get_the_terms( $pid, 'product_brand' );
                if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                    foreach ( $product_brands as $brand ) {
                        $brand_term_ids[ $brand->term_id ] = true;
                    }
                }
            }
        }

        $brands = array();
        if ( ! empty( $brand_term_ids ) ) {
            $brands = get_terms( array(
                'taxonomy'   => 'product_brand',
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $brand_term_ids ),
            ) );

            // Update brand counts to reflect only live auction products
            if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) {
                foreach ( $brands as $brand ) {
                    $brand_count = 0;
                    foreach ( $auction_product_ids as $pid ) {
                        $product_brands = get_the_terms( $pid, 'product_brand' );
                        if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                            foreach ( $product_brands as $pb ) {
                                if ( $pb->term_id === $brand->term_id ) {
                                    $brand_count++;
                                    break;
                                }
                            }
                        }
                    }
                    $brand->count = $brand_count;
                }
            }
        }

        // Get ring gauge terms that have live auction products
        $ring_gauge_term_ids = array();
        if ( ! empty( $auction_product_ids ) ) {
            foreach ( $auction_product_ids as $pid ) {
                $product_ring_gauges = get_the_terms( $pid, 'pa_ring-gauge' );
                if ( $product_ring_gauges && ! is_wp_error( $product_ring_gauges ) ) {
                    foreach ( $product_ring_gauges as $rg ) {
                        $ring_gauge_term_ids[ $rg->term_id ] = true;
                    }
                }
            }
        }

        $ring_gauges = array();
        if ( ! empty( $ring_gauge_term_ids ) ) {
            $ring_gauges = get_terms( array(
                'taxonomy'   => 'pa_ring-gauge',
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $ring_gauge_term_ids ),
            ) );

            if ( ! empty( $ring_gauges ) && ! is_wp_error( $ring_gauges ) ) {
                foreach ( $ring_gauges as $rg ) {
                    $rg_count = 0;
                    foreach ( $auction_product_ids as $pid ) {
                        $product_rgs = get_the_terms( $pid, 'pa_ring-gauge' );
                        if ( $product_rgs && ! is_wp_error( $product_rgs ) ) {
                            foreach ( $product_rgs as $prg ) {
                                if ( $prg->term_id === $rg->term_id ) {
                                    $rg_count++;
                                    break;
                                }
                            }
                        }
                    }
                    $rg->count = $rg_count;
                }
            }
        }

        // Get length terms that have live auction products
        $length_term_ids = array();
        if ( ! empty( $auction_product_ids ) ) {
            foreach ( $auction_product_ids as $pid ) {
                $product_lengths = get_the_terms( $pid, 'pa_length' );
                if ( $product_lengths && ! is_wp_error( $product_lengths ) ) {
                    foreach ( $product_lengths as $len ) {
                        $length_term_ids[ $len->term_id ] = true;
                    }
                }
            }
        }

        $lengths = array();
        if ( ! empty( $length_term_ids ) ) {
            $lengths = get_terms( array(
                'taxonomy'   => 'pa_length',
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $length_term_ids ),
            ) );

            if ( ! empty( $lengths ) && ! is_wp_error( $lengths ) ) {
                foreach ( $lengths as $len ) {
                    $len_count = 0;
                    foreach ( $auction_product_ids as $pid ) {
                        $product_lens = get_the_terms( $pid, 'pa_length' );
                        if ( $product_lens && ! is_wp_error( $product_lens ) ) {
                            foreach ( $product_lens as $pl ) {
                                if ( $pl->term_id === $len->term_id ) {
                                    $len_count++;
                                    break;
                                }
                            }
                        }
                    }
                    $len->count = $len_count;
                }
            }
        }

        // Start output buffering
        ob_start();

        // Pass data to template
        $template_args = array(
            'auction_query'          => $auction_query,
            'columns'                => $columns,
            'per_page'               => $per_page,
            'paged'                  => $paged,
            'current_orderby'        => $orderby,
            'sorting_options'        => $sorting_options,
            'per_page_options'       => $per_page_options,
            'show_toolbar'           => $show_toolbar,
            'can_purchase'           => $can_purchase,
            'brands'                 => $brands,
            'selected_brands'        => $selected_brands,
            'ring_gauges'            => $ring_gauges,
            'selected_ring_gauges'   => $selected_ring_gauges,
            'lengths'                => $lengths,
            'selected_lengths'       => $selected_lengths,
        );

        // Load the grid template
        Custom_Cigar_Auction::load_template( 'live-auctions-grid.php', $template_args );

        // Reset post data
        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * Render auction grid tiles
     * Usage: [cca_auction_carousel limit="8" orderby="date" order="DESC" columns="4" rows="2" columns_wide="5"]
     *
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_auction_carousel( $atts ) {
        // Parse shortcode attributes
        $atts = shortcode_atts(
            array(
                'limit'           => 8,
                'orderby'         => 'date',
                'order'           => 'DESC',
                'show_ended'      => 'no',
                'columns'         => 4,
                'rows'            => 2,
                'columns_wide'    => 5,
                // Legacy attributes (ignored but kept for backwards compatibility)
                'autoplay'        => 5000,
                'slides_per_view' => 4,
            ),
            $atts,
            'cca_auction_carousel'
        );

        // Sanitize attributes
        $limit        = absint( $atts['limit'] );
        $orderby      = sanitize_text_field( $atts['orderby'] );
        $order        = sanitize_text_field( $atts['order'] );
        $show_ended   = sanitize_text_field( $atts['show_ended'] );
        $columns      = absint( $atts['columns'] );
        $rows         = absint( $atts['rows'] );
        $columns_wide = absint( $atts['columns_wide'] );

        // Calculate limit based on rows x columns if not explicitly set higher
        $grid_capacity = $rows * max( $columns, $columns_wide );
        if ( $limit < $grid_capacity ) {
            $limit = $grid_capacity;
        }

        // Generate unique ID for this grid instance
        $grid_id = 'cca-auction-grid-' . wp_rand( 1000, 9999 );

        // Build transient cache key from attributes
        $cache_key = 'cca_carousel_' . md5( wp_json_encode( $atts ) );
        $cached_ids = get_transient( $cache_key );

        if ( false === $cached_ids ) {
            // Build meta query for active auctions
            $meta_query = array(
                'relation' => 'AND',
                array(
                    'key'     => 'woo_ua_auction_closed',
                    'compare' => 'NOT EXISTS',
                ),
            );

            // Only show active auctions if show_ended is 'no'
            if ( $show_ended === 'no' ) {
                $meta_query[] = array(
                    'key'     => 'woo_ua_auction_end_date',
                    'value'   => current_time( 'mysql' ),
                    'compare' => '>=',
                    'type'    => 'DATETIME',
                );
            }

            // Query auction products — only fetch IDs for performance
            $args = array(
                'post_type'      => 'product',
                'posts_per_page' => $limit,
                'orderby'        => $orderby,
                'order'          => $order,
                'post_status'    => 'publish',
                'fields'         => 'ids',
                'tax_query'      => array(
                    array(
                        'taxonomy' => 'product_type',
                        'field'    => 'slug',
                        'terms'    => array( 'auction' ),
                    ),
                ),
                'meta_query'     => $meta_query,
            );

            $cached_ids = get_posts( $args );
            set_transient( $cache_key, $cached_ids, 2 * MINUTE_IN_SECONDS );
        }

        if ( empty( $cached_ids ) ) {
            return '<p class="cca-no-auctions">' . esc_html__( 'No active auctions found.', 'custom-cigar-auction' ) . '</p>';
        }

        // Enqueue grid styles
        wp_enqueue_style(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
            array(),
            CCA_VERSION
        );

        // Enqueue grid JavaScript (for countdown timers)
        wp_enqueue_script(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/js/auction-carousel.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );

        // Pre-fetch country list once
        $countries = WC()->countries->get_countries();

        // Start output buffering
        ob_start();
        ?>
        <div class="cca-auction-grid-wrapper" id="<?php echo esc_attr( $grid_id ); ?>">
            <div class="cca-auction-grid">
            <?php
            foreach ( $cached_ids as $product_id ) {
                echo cca_render_auction_tile( $product_id, array( 'countries' => $countries ) );
            }
            ?>
            </div><!-- .cca-auction-grid -->
        </div><!-- .cca-auction-grid-wrapper -->
        <?php

        return ob_get_clean();
    }

    /**
     * Clear all carousel transient caches.
     * Hooked to product create/update/trash so tiles reflect current data.
     */
    public function clear_carousel_transients() {
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_cca_carousel_%' OR option_name LIKE '_transient_timeout_cca_carousel_%' OR option_name LIKE '_transient_cca_instock_carousel_%' OR option_name LIKE '_transient_timeout_cca_instock_carousel_%'"
        );
    }

    /**
     * Sort options available on the auction archive. Single source of truth
     * for dropdown labels + allow-list validation.
     *
     * @return array<string, string>
     */
    private function archive_sort_options() {
        return array(
            'date'        => __( 'Newest', 'custom-cigar-auction' ),
            'uwa_ending'  => __( 'Ending Soon', 'custom-cigar-auction' ),
            'uwa_started' => __( 'Just Started', 'custom-cigar-auction' ),
            'uwa_active'  => __( 'Most Active', 'custom-cigar-auction' ),
            'price'       => __( 'Price: Low to High', 'custom-cigar-auction' ),
            'price-desc'  => __( 'Price: High to Low', 'custom-cigar-auction' ),
        );
    }

    /**
     * Parse and validate archive query inputs from any source (GET or POST).
     *
     * @param array $input Raw input keyed by param name.
     * @return array Cleaned params with defaults applied.
     */
    private function parse_archive_params( $input ) {
        $defaults = array(
            'paged'      => 1,
            'per_page'   => 8,
            'orderby'    => 'date',
            'search'     => '',
            'brands'     => array(),
            'ring_gauge' => array(),
            'length'     => array(),
            'min_price'  => '',
            'max_price'  => '',
            'min_year'   => '',
            'max_year'   => '',
            'view'       => 'grid',
        );

        $params = wp_parse_args( $input, $defaults );

        $params['paged']    = max( 1, absint( $params['paged'] ) );
        $params['per_page'] = absint( $params['per_page'] );
        if ( ! in_array( $params['per_page'], array( 8, 12, 24, 36, 48 ), true ) ) {
            $params['per_page'] = 8;
        }

        if ( ! array_key_exists( $params['orderby'], $this->archive_sort_options() ) ) {
            $params['orderby'] = 'date';
        }

        if ( ! in_array( $params['view'], array( 'grid', 'list' ), true ) ) {
            $params['view'] = 'grid';
        }

        $params['search'] = sanitize_text_field( wp_unslash( $params['search'] ) );

        foreach ( array( 'brands', 'ring_gauge', 'length' ) as $key ) {
            $raw = $params[ $key ];
            if ( is_string( $raw ) ) {
                $raw = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
            }
            $params[ $key ] = array_values( array_filter( array_map( 'absint', (array) $raw ) ) );
        }

        $params['min_price'] = ( '' !== $params['min_price'] ) ? floatval( $params['min_price'] ) : '';
        $params['max_price'] = ( '' !== $params['max_price'] ) ? floatval( $params['max_price'] ) : '';

        $params['min_year'] = ( '' !== $params['min_year'] ) ? absint( $params['min_year'] ) : '';
        $params['max_year'] = ( '' !== $params['max_year'] ) ? absint( $params['max_year'] ) : '';

        return $params;
    }

    /**
     * Build WP_Query args for an archive request. Returns the assembled args
     * so the same logic powers both initial render and AJAX updates.
     *
     * @param array $params Output of parse_archive_params().
     * @return array WP_Query args.
     */
    private function build_archive_query_args( $params ) {
        $current_time = current_time( 'mysql' );

        $meta_query = array(
            'relation' => 'AND',
            array(
                'key'     => 'woo_ua_auction_closed',
                'compare' => 'NOT EXISTS',
            ),
            array(
                'key'     => 'woo_ua_auction_end_date',
                'value'   => $current_time,
                'compare' => '>=',
                'type'    => 'DATETIME',
            ),
        );

        switch ( $params['orderby'] ) {
            case 'uwa_ending':
                $query_orderby = array( 'woo_ua_auction_end_date' => 'ASC', 'title' => 'ASC' );
                $query_order   = 'ASC';
                $meta_query['woo_ua_auction_end_date'] = array(
                    'key'     => 'woo_ua_auction_end_date',
                    'value'   => $current_time,
                    'type'    => 'DATETIME',
                    'compare' => '>=',
                );
                break;
            case 'uwa_started':
                $query_orderby = array( 'woo_ua_auction_start_date' => 'DESC' );
                $query_order   = 'DESC';
                $meta_query['woo_ua_auction_start_date'] = array(
                    'key'     => 'woo_ua_auction_start_date',
                    'value'   => $current_time,
                    'type'    => 'DATETIME',
                    'compare' => '<=',
                );
                break;
            case 'uwa_active':
                $query_orderby = array( 'uwa_most_active' => 'DESC' );
                $query_order   = 'DESC';
                $meta_query['uwa_most_active'] = array(
                    'key'     => 'woo_ua_auction_bid_count',
                    'type'    => 'NUMERIC',
                    'compare' => 'EXISTS',
                );
                break;
            case 'price':
                $query_orderby = 'meta_value_num';
                $query_order   = 'ASC';
                break;
            case 'price-desc':
                $query_orderby = 'meta_value_num';
                $query_order   = 'DESC';
                break;
            case 'date':
            default:
                $query_orderby = 'date';
                $query_order   = 'DESC';
                break;
        }

        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
            ),
        );

        if ( ! empty( $params['brands'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $params['brands'],
                'operator' => 'IN',
            );
        }
        if ( ! empty( $params['ring_gauge'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_ring-gauge',
                'field'    => 'term_id',
                'terms'    => $params['ring_gauge'],
                'operator' => 'IN',
            );
        }
        if ( ! empty( $params['length'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_length',
                'field'    => 'term_id',
                'terms'    => $params['length'],
                'operator' => 'IN',
            );
        }

        if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
            $min = ( '' !== $params['min_price'] ) ? floatval( $params['min_price'] ) : 0;
            $max = ( '' !== $params['max_price'] ) ? floatval( $params['max_price'] ) : PHP_FLOAT_MAX;
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => array( $min, $max ),
                'type'    => 'DECIMAL',
                'compare' => 'BETWEEN',
            );
        }

        if ( '' !== $params['min_year'] || '' !== $params['max_year'] ) {
            $min = ( '' !== $params['min_year'] ) ? absint( $params['min_year'] ) : 0;
            $max = ( '' !== $params['max_year'] ) ? absint( $params['max_year'] ) : 9999;
            $meta_query[] = array(
                'key'     => '_cca_year',
                'value'   => array( $min, $max ),
                'type'    => 'NUMERIC',
                'compare' => 'BETWEEN',
            );
        }

        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $params['per_page'],
            'paged'          => $params['paged'],
            'orderby'        => $query_orderby,
            'order'          => $query_order,
            'tax_query'      => $tax_query,
            'meta_query'     => $meta_query,
        );

        if ( in_array( $params['orderby'], array( 'price', 'price-desc' ), true ) ) {
            $args['meta_key'] = '_price';
        }

        if ( ! empty( $params['search'] ) ) {
            $args['s'] = $params['search'];
        }

        return $args;
    }

    /**
     * Build the list of filter terms to display in the drawer, scoped to live
     * auctions so users never see filters for terms with zero matching lots.
     *
     * @return array Keys: brands, ring_gauges, lengths (WP_Term[] each).
     */
    private function get_archive_filter_terms() {
        $product_ids = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'tax_query'      => array(
                array(
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => array( 'auction' ),
                ),
            ),
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => 'woo_ua_auction_closed',
                    'compare' => 'NOT EXISTS',
                ),
                array(
                    'key'     => 'woo_ua_auction_end_date',
                    'value'   => current_time( 'mysql' ),
                    'compare' => '>=',
                    'type'    => 'DATETIME',
                ),
            ),
        ) );

        $collect = function ( $taxonomy ) use ( $product_ids ) {
            $id_counts = array();
            foreach ( $product_ids as $pid ) {
                $terms = get_the_terms( $pid, $taxonomy );
                if ( $terms && ! is_wp_error( $terms ) ) {
                    foreach ( $terms as $term ) {
                        $id_counts[ $term->term_id ] = isset( $id_counts[ $term->term_id ] )
                            ? $id_counts[ $term->term_id ] + 1
                            : 1;
                    }
                }
            }
            if ( empty( $id_counts ) ) {
                return array();
            }
            $terms = get_terms( array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $id_counts ),
            ) );
            if ( is_wp_error( $terms ) ) {
                return array();
            }
            foreach ( $terms as $term ) {
                $term->count = isset( $id_counts[ $term->term_id ] ) ? $id_counts[ $term->term_id ] : 0;
            }
            return $terms;
        };

        // Build year range (min/max _cca_year across live auctions) for the slider.
        $year_range = array( 'min' => 1990, 'max' => (int) date( 'Y' ) );
        if ( ! empty( $product_ids ) ) {
            $years = array();
            foreach ( $product_ids as $pid ) {
                $y = absint( get_post_meta( $pid, '_cca_year', true ) );
                if ( $y >= 1800 && $y <= 2100 ) {
                    $years[] = $y;
                }
            }
            if ( ! empty( $years ) ) {
                $year_range['min'] = min( $years );
                $year_range['max'] = max( $years );
            }
        }
        if ( $year_range['min'] === $year_range['max'] ) {
            $year_range['min'] = max( 1800, $year_range['min'] - 1 );
        }

        return array(
            'brands'      => $collect( 'product_brand' ),
            'ring_gauges' => $collect( 'pa_ring-gauge' ),
            'lengths'     => $collect( 'pa_length' ),
            'year_range'  => $year_range,
        );
    }

    /**
     * Render grid tiles for a WP_Query. Used by both initial render and AJAX.
     *
     * @param WP_Query $query        Query containing auction product posts.
     * @param bool     $can_purchase Whether the viewer may bid/buy.
     * @return string  HTML for all tiles (no wrapper).
     */
    private function render_archive_tiles( $query, $can_purchase ) {
        if ( ! $query || ! $query->have_posts() ) {
            return '';
        }
        $countries = WC()->countries->get_countries();
        $out       = '';
        foreach ( $query->posts as $post ) {
            $out .= cca_render_auction_tile(
                $post->ID,
                array(
                    'countries'    => $countries,
                    'can_purchase' => $can_purchase,
                )
            );
        }
        return $out;
    }

    /**
     * Render the list (table) view for a WP_Query. Returns the full
     * <table> markup with thead + tbody. Empty string when no posts.
     *
     * @param WP_Query $query        Query containing auction product posts.
     * @param bool     $can_purchase Whether the viewer may bid/buy.
     * @return string
     */
    private function render_archive_list( $query, $can_purchase ) {
        if ( ! $query || ! $query->have_posts() ) {
            return '';
        }
        $countries = WC()->countries->get_countries();

        ob_start();
        ?>
        <table class="cca-archive-list">
            <colgroup>
                <col class="cca-archive-list-col-vitola" />
                <col class="cca-archive-list-col-bid" />
                <col class="cca-archive-list-col-bidcount" />
                <col class="cca-archive-list-col-status" />
                <col class="cca-archive-list-col-time" />
                <col class="cca-archive-list-col-location" />
                <col class="cca-archive-list-col-actions" />
            </colgroup>
            <thead class="cca-archive-list-head">
                <tr>
                    <th class="cca-archive-list-th cca-archive-list-th-vitola"><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-bid"><?php esc_html_e( 'Current Bid', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-bidcount"><?php esc_html_e( 'No. of Bid', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-status"><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-time"><?php esc_html_e( 'Time Left', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-location"><?php esc_html_e( 'Location', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-archive-list-th cca-archive-list-th-actions"><?php esc_html_e( 'Actions', 'custom-cigar-auction' ); ?></th>
                </tr>
            </thead>
            <tbody class="cca-archive-list-body">
                <?php foreach ( $query->posts as $post ) : ?>
                    <?php echo cca_render_auction_list_row( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- row HTML built from escaped helper.
                        $post->ID,
                        array(
                            'countries'    => $countries,
                            'can_purchase' => $can_purchase,
                        )
                    ); ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="cca-archive-mlist" aria-hidden="true">
            <?php foreach ( $query->posts as $post ) : ?>
                <?php echo cca_render_auction_list_card_mobile( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card HTML built from escaped helper. ?>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render results markup for the requested view.
     *
     * @param WP_Query $query
     * @param bool     $can_purchase
     * @param string   $view 'grid' | 'list'
     * @return string
     */
    private function render_archive_results( $query, $can_purchase, $view ) {
        return ( 'list' === $view )
            ? $this->render_archive_list( $query, $can_purchase )
            : $this->render_archive_tiles( $query, $can_purchase );
    }

    /**
     * Render the numbered pagination control (01 02 03 … with prev/next chevrons).
     *
     * @param int $current Current page (1-based).
     * @param int $total   Total pages.
     * @return string HTML, empty when total <= 1.
     */
    private function render_archive_pagination( $current, $total ) {
        if ( $total <= 1 ) {
            return '';
        }
        $current = max( 1, min( $current, $total ) );

        ob_start();
        ?>
        <nav class="cca-archive-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Auctions pagination', 'custom-cigar-auction' ); ?>">
            <button type="button"
                    class="cca-archive-page-arrow cca-archive-page-prev"
                    data-page="<?php echo esc_attr( max( 1, $current - 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Previous page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, 1 ); ?>>
                <svg width="12" height="22" viewBox="0 0 12 22" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="10 2 2 11 10 20"></polyline></svg>
            </button>
            <ol class="cca-archive-page-list">
                <?php foreach ( $this->archive_pagination_range( $current, $total ) as $item ) :
                    if ( 'gap' === $item ) : ?>
                        <li class="cca-archive-page-gap" aria-hidden="true">&hellip;</li>
                    <?php else :
                        $is_current = ( (int) $item === $current );
                        ?>
                        <li class="cca-archive-page-item <?php echo $is_current ? 'is-current' : ''; ?>">
                            <button type="button"
                                    class="cca-archive-page-link"
                                    data-page="<?php echo esc_attr( $item ); ?>"
                                    <?php echo $is_current ? 'aria-current="page"' : ''; ?>>
                                <?php echo esc_html( str_pad( (string) $item, 2, '0', STR_PAD_LEFT ) ); ?>
                            </button>
                        </li>
                    <?php endif;
                endforeach; ?>
            </ol>
            <button type="button"
                    class="cca-archive-page-arrow cca-archive-page-next"
                    data-page="<?php echo esc_attr( min( $total, $current + 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Next page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, $total ); ?>>
                <svg width="12" height="22" viewBox="0 0 12 22" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2 2 10 11 2 20"></polyline></svg>
            </button>
        </nav>
        <?php
        return ob_get_clean();
    }

    /**
     * Compute the list of page numbers + gap markers for numbered pagination.
     *
     * Always includes first/last. Collapses long ranges into gaps so we never
     * render hundreds of buttons once listings scale.
     *
     * @param int $current Current page (1-based).
     * @param int $total   Total pages.
     * @return array<int|string> Mix of page numbers and the string 'gap'.
     */
    private function archive_pagination_range( $current, $total ) {
        if ( $total <= 15 ) {
            return range( 1, $total );
        }
        $out       = array();
        $out[]     = 1;
        $window    = 2;
        $start     = max( 2, $current - $window );
        $end       = min( $total - 1, $current + $window );
        if ( $start > 2 ) {
            $out[] = 'gap';
        }
        for ( $i = $start; $i <= $end; $i++ ) {
            $out[] = $i;
        }
        if ( $end < $total - 1 ) {
            $out[] = 'gap';
        }
        $out[] = $total;
        return $out;
    }

    /**
     * Render the auction archive: header, toolbar, drawer, grid, pagination.
     *
     * Usage: [cca_auction_archive per_page="12"]
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_auction_archive( $atts ) {
        $atts = shortcode_atts(
            array(
                'per_page'     => 8,
                'title'        => __( 'Search Current Auctions', 'custom-cigar-auction' ),
                'show_title'   => 'no',
                'show_toolbar' => 'yes',
                'show_search'  => 'yes',
            ),
            $atts,
            'cca_auction_archive'
        );

        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true;
            }
        }

        $params = $this->parse_archive_params( array_merge(
            array( 'per_page' => absint( $atts['per_page'] ) ),
            wp_unslash( $_GET )
        ) );

        $query = new WP_Query( $this->build_archive_query_args( $params ) );

        $filter_terms   = $this->get_archive_filter_terms();
        $sort_options   = $this->archive_sort_options();

        // Enqueue assets (carousel CSS provides the tile styling; archive CSS layers toolbar/drawer/pagination).
        wp_enqueue_style(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
            array(),
            CCA_VERSION
        );
        wp_enqueue_style(
            'cca-auction-archive',
            CCA_PLUGIN_URL . 'assets/css/auction-archive/auction-archive.css',
            array( 'cca-auction-carousel' ),
            CCA_VERSION
        );
        wp_enqueue_script(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/js/auction-carousel.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );
        wp_enqueue_script(
            'cca-auction-archive',
            CCA_PLUGIN_URL . 'assets/js/auction-archive.js',
            array( 'jquery', 'cca-auction-carousel' ),
            CCA_VERSION,
            true
        );
        wp_localize_script(
            'cca-auction-archive',
            'ccaAuctionArchive',
            array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'cca_archive_nonce' ),
                'strings' => array(
                    'noResults' => __( 'No auctions match your filters.', 'custom-cigar-auction' ),
                    'loading'   => __( 'Loading auctions…', 'custom-cigar-auction' ),
                ),
            )
        );

        $tiles_html      = $this->render_archive_results( $query, $can_purchase, $params['view'] );
        $pagination_html = $this->render_archive_pagination( $params['paged'], (int) $query->max_num_pages );
        $total_found     = (int) $query->found_posts;

        wp_reset_postdata();

        $template_args = array(
            'title'            => sanitize_text_field( $atts['title'] ),
            'show_title'       => ( 'no' !== $atts['show_title'] ),
            'show_toolbar'     => ( 'no' !== $atts['show_toolbar'] ),
            'show_search'      => ( 'no' !== $atts['show_search'] ),
            'params'           => $params,
            'sort_options'     => $sort_options,
            'filter_terms'     => $filter_terms,
            'tiles_html'       => $tiles_html,
            'pagination_html'  => $pagination_html,
            'total_found'      => $total_found,
            'max_pages'        => (int) $query->max_num_pages,
            'can_purchase'     => $can_purchase,
        );

        ob_start();
        Custom_Cigar_Auction::load_template( 'auction-archive.php', $template_args );
        return ob_get_clean();
    }

    /**
     * Render the standalone archive search bar. Use alongside
     * [cca_auction_archive show_search="no"] to place the search bar
     * anywhere on the page separate from the grid.
     *
     * Usage: [cca_auction_archive_search title="Search Current Auctions"]
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_auction_archive_search( $atts ) {
        $atts = shortcode_atts(
            array(
                'title'      => __( 'Search Current Auctions', 'custom-cigar-auction' ),
                'show_title' => 'no',
            ),
            $atts,
            'cca_auction_archive_search'
        );

        // Enqueue archive CSS/JS — this shortcode renders toolbar + drawer that
        // the archive JS wires up across the page.
        wp_enqueue_style(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
            array(),
            CCA_VERSION
        );
        wp_enqueue_style(
            'cca-auction-archive',
            CCA_PLUGIN_URL . 'assets/css/auction-archive/auction-archive.css',
            array( 'cca-auction-carousel' ),
            CCA_VERSION
        );
        wp_enqueue_script(
            'cca-auction-carousel',
            CCA_PLUGIN_URL . 'assets/js/auction-carousel.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );
        wp_enqueue_script(
            'cca-auction-archive',
            CCA_PLUGIN_URL . 'assets/js/auction-archive.js',
            array( 'jquery', 'cca-auction-carousel' ),
            CCA_VERSION,
            true
        );
        wp_localize_script(
            'cca-auction-archive',
            'ccaAuctionArchive',
            array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'cca_archive_nonce' ),
                'strings' => array(
                    'noResults' => __( 'No auctions match your filters.', 'custom-cigar-auction' ),
                    'loading'   => __( 'Loading auctions…', 'custom-cigar-auction' ),
                ),
            )
        );

        // Variables required by the toolbar partial.
        $params              = $this->parse_archive_params( wp_unslash( $_GET ) );
        $sort_options        = $this->archive_sort_options();
        $filter_terms        = $this->get_archive_filter_terms();
        $active_filter_count = count( (array) $params['brands'] )
            + count( (array) $params['ring_gauge'] )
            + count( (array) $params['length'] );
        if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
            $active_filter_count++;
        }
        if ( '' !== $params['min_year'] || '' !== $params['max_year'] ) {
            $active_filter_count++;
        }
        $show_search = true;
        $show_title  = ( 'no' !== $atts['show_title'] );

        ob_start();
        ?>
        <div class="cca-archive cca-archive-toolbar-standalone">
            <?php if ( $show_title ) : ?>
                <header class="cca-archive-header">
                    <h1 class="cca-archive-title"><?php echo esc_html( $atts['title'] ); ?></h1>
                </header>
            <?php endif; ?>
            <?php include CCA_PLUGIN_DIR . 'templates/partials/auction-archive-toolbar.php'; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for archive filter/sort/search/pagination updates.
     * Returns JSON: { tiles, pagination, total, maxPages, page }.
     */
    public function ajax_archive_query() {
        check_ajax_referer( 'cca_archive_nonce', 'nonce' );

        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true;
            }
        }

        $params = $this->parse_archive_params( wp_unslash( $_POST ) );
        $query  = new WP_Query( $this->build_archive_query_args( $params ) );

        $tiles_html      = $this->render_archive_results( $query, $can_purchase, $params['view'] );
        $pagination_html = $this->render_archive_pagination( $params['paged'], (int) $query->max_num_pages );
        $total_found     = (int) $query->found_posts;
        $max_pages       = (int) $query->max_num_pages;

        wp_reset_postdata();

        wp_send_json_success( array(
            'tiles'      => $tiles_html,
            'pagination' => $pagination_html,
            'total'      => $total_found,
            'maxPages'   => $max_pages,
            'page'       => $params['paged'],
            'view'       => $params['view'],
        ) );
    }

    /**
     * Render in-stock cigars swiper carousel ("Rare Lots").
     *
     * Usage: [cca_instock_carousel limit="12" slides_per_view="3" placeholder_id="123"]
     *
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_instock_carousel( $atts ) {
        $atts = shortcode_atts(
            array(
                'limit'           => 12,
                'slides_per_view' => 3,
                'category'        => 'cigars',
                'orderby'         => 'date',
                'order'           => 'DESC',
                'autoplay'        => 0,
                'placeholder_id'  => 0,
                'placeholder_url' => '',
            ),
            $atts,
            'cca_instock_carousel'
        );

        $limit           = absint( $atts['limit'] );
        $slides_per_view = absint( $atts['slides_per_view'] );
        $category_slug   = sanitize_text_field( $atts['category'] );
        $orderby         = sanitize_text_field( $atts['orderby'] );
        $order           = sanitize_text_field( $atts['order'] );
        $autoplay        = absint( $atts['autoplay'] );
        $placeholder_id  = absint( $atts['placeholder_id'] );
        $placeholder_url = esc_url_raw( $atts['placeholder_url'] );

        // Resolve placeholder image URL
        $default_img_url = '';
        if ( $placeholder_id ) {
            $default_img_url = wp_get_attachment_image_url( $placeholder_id, 'woocommerce_thumbnail' );
        }
        if ( ! $default_img_url && $placeholder_url ) {
            $default_img_url = $placeholder_url;
        }
        if ( ! $default_img_url && function_exists( 'wc_placeholder_img_src' ) ) {
            $default_img_url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
        }

        // Cache product IDs
        $cache_key  = 'cca_instock_carousel_' . md5( wp_json_encode( array( $limit, $category_slug, $orderby, $order ) ) );
        $cached_ids = get_transient( $cache_key );

        if ( false === $cached_ids ) {
            $args = array(
                'post_type'      => 'product',
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
                'orderby'        => $orderby,
                'order'          => $order,
                'fields'         => 'ids',
                'tax_query'      => array(
                    array(
                        'taxonomy' => 'product_cat',
                        'field'    => 'slug',
                        'terms'    => $category_slug,
                    ),
                ),
                'meta_query'     => array(
                    array(
                        'key'     => '_stock_status',
                        'value'   => 'instock',
                        'compare' => '=',
                    ),
                ),
            );

            $cached_ids = get_posts( $args );
            set_transient( $cache_key, $cached_ids, 5 * MINUTE_IN_SECONDS );
        }

        if ( empty( $cached_ids ) ) {
            return '<p class="cca-no-instock">' . esc_html__( 'No products found.', 'custom-cigar-auction' ) . '</p>';
        }

        // Enqueue Swiper (provided by Woodmart)
        wp_enqueue_style( 'swiper' );
        wp_enqueue_script( 'swiper' );

        wp_enqueue_style(
            'cca-instock-carousel',
            CCA_PLUGIN_URL . 'assets/css/instock-carousel/instock-carousel.css',
            array( 'swiper' ),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-instock-carousel',
            CCA_PLUGIN_URL . 'assets/js/instock-carousel.js',
            array( 'jquery', 'swiper' ),
            CCA_VERSION,
            true
        );

        $carousel_id = 'cca-instock-carousel-' . wp_rand( 1000, 9999 );

        // Non-members can browse products normally; the add-to-cart button is
        // swapped for a gated CTA that opens a membership modal on click.
        $can_buy_now = false;
        if ( class_exists( 'MD_Permission_Manager' ) && is_user_logged_in() ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
        }

        ob_start();
        ?>
        <div class="cca-instock-carousel-wrapper"
             id="<?php echo esc_attr( $carousel_id ); ?>"
             data-slides-per-view="<?php echo esc_attr( $slides_per_view ); ?>"
             data-autoplay="<?php echo esc_attr( $autoplay ); ?>">

            <div class="cca-instock-swiper swiper">
                <div class="swiper-wrapper">
                    <?php foreach ( $cached_ids as $product_id ) :
                        $product = wc_get_product( $product_id );
                        if ( ! $product ) {
                            continue;
                        }

                        $permalink = get_permalink( $product_id );

                        // Brand name — resolve via the same fallback chain the instock
                        // table uses, because many products carry `pa_brand` attribute
                        // terms rather than `product_brand` taxonomy terms.
                        $brand_name = '';
                        $brand_terms = get_the_terms( $product_id, 'product_brand' );
                        if ( ! is_wp_error( $brand_terms ) && ! empty( $brand_terms ) ) {
                            $brand_name = $brand_terms[0]->name;
                        }
                        if ( empty( $brand_name ) ) {
                            $brand_name = $product->get_attribute( 'brand' ); // reads pa_brand
                        }
                        if ( empty( $brand_name ) ) {
                            $brand_name = get_post_meta( $product_id, '_cca_brand', true );
                        }

                        // Image with fallback
                        $image_html = '';
                        if ( has_post_thumbnail( $product_id ) ) {
                            $image_html = $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) );
                        } elseif ( $default_img_url ) {
                            $image_html = sprintf(
                                '<img src="%s" alt="%s" loading="lazy" />',
                                esc_url( $default_img_url ),
                                esc_attr( get_the_title( $product_id ) )
                            );
                        }
                        ?>
                        <div class="swiper-slide">
                            <div class="cca-instock-card">
                                <div class="cca-instock-image">
                                    <?php echo wp_kses_post( $image_html ); ?>
                                </div>

                                <div class="cca-instock-content">
                                    <?php if ( $brand_name ) : ?>
                                        <div class="cca-instock-brand"><?php echo esc_html( $brand_name ); ?></div>
                                    <?php endif; ?>

                                    <h3 class="cca-instock-title">
                                        <?php echo esc_html( get_the_title( $product_id ) ); ?>
                                    </h3>

                                    <div class="cca-instock-divider" aria-hidden="true"></div>

                                    <div class="cca-instock-price">
                                        <?php echo wp_kses_post( $product->get_price_html() ); ?>
                                    </div>

                                    <div class="cca-instock-actions">
                                        <?php if ( $can_buy_now ) : ?>
                                            <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                                               class="cca-instock-btn cca-instock-btn-cart ajax_add_to_cart add_to_cart_button"
                                               data-product_id="<?php echo esc_attr( $product_id ); ?>"
                                               data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                                               data-quantity="1">
                                                <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                                            </a>
                                        <?php else : ?>
                                            <button type="button"
                                                    class="cca-instock-btn cca-instock-btn-cart cca-members-only-btn"
                                                    data-cca-members-only>
                                                <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="button" class="cca-instock-nav cca-instock-prev" aria-label="<?php esc_attr_e( 'Previous', 'custom-cigar-auction' ); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <button type="button" class="cca-instock-nav cca-instock-next" aria-label="<?php esc_attr_e( 'Next', 'custom-cigar-auction' ); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>
        <?php
        if ( ! $can_buy_now ) {
            $this->render_membership_modal();
        }
        return ob_get_clean();
    }

    /**
     * Sort options for the instock table. Source of truth for labels and
     * the orderby allow-list.
     *
     * @return array<string, string>
     */
    private function instock_sort_options() {
        return array(
            'title'      => __( 'Default Sorting', 'custom-cigar-auction' ),
            'date'       => __( 'Latest', 'custom-cigar-auction' ),
            'price'      => __( 'Price: Low to High', 'custom-cigar-auction' ),
            'price-desc' => __( 'Price: High to Low', 'custom-cigar-auction' ),
        );
    }

    /**
     * Parse/clean instock params from any source (GET or POST).
     *
     * @param array $input Raw params.
     * @return array
     */
    private function parse_instock_params( $input ) {
        $defaults = array(
            'paged'     => 1,
            'per_page'  => 50,
            'orderby'   => 'title',
            'search'    => '',
            'brands'    => array(),
            'min_price' => '',
            'max_price' => '',
            'category'  => 'cigars',
        );

        $params = wp_parse_args( $input, $defaults );

        $params['paged']    = max( 1, absint( $params['paged'] ) );
        $params['per_page'] = absint( $params['per_page'] );
        if ( $params['per_page'] < 1 || $params['per_page'] > 200 ) {
            $params['per_page'] = 50;
        }

        if ( ! array_key_exists( $params['orderby'], $this->instock_sort_options() ) ) {
            $params['orderby'] = 'title';
        }

        $params['search'] = sanitize_text_field( wp_unslash( $params['search'] ) );

        $raw_brands = $params['brands'];
        if ( is_string( $raw_brands ) ) {
            $raw_brands = array_filter( array_map( 'trim', explode( ',', $raw_brands ) ) );
        }
        $params['brands'] = array_values( array_filter( array_map( 'absint', (array) $raw_brands ) ) );

        $params['min_price'] = ( '' !== $params['min_price'] ) ? floatval( $params['min_price'] ) : '';
        $params['max_price'] = ( '' !== $params['max_price'] ) ? floatval( $params['max_price'] ) : '';
        $params['category']  = sanitize_text_field( $params['category'] );

        return $params;
    }

    /**
     * Build WP_Query args for the instock table. Shared between initial render
     * and AJAX so both query identically.
     *
     * @param array $params Output of parse_instock_params().
     * @return array WP_Query args.
     */
    private function build_instock_query_args( $params ) {
        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $params['category'],
            ),
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
                'operator' => 'NOT IN',
            ),
        );

        if ( ! empty( $params['brands'] ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $params['brands'],
                'operator' => 'IN',
            );
        }

        $meta_query = array(
            'relation' => 'AND',
            array(
                'key'     => '_stock_status',
                'value'   => 'instock',
                'compare' => '=',
            ),
        );
        if ( '' !== $params['min_price'] ) {
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => $params['min_price'],
                'compare' => '>=',
                'type'    => 'NUMERIC',
            );
        }
        if ( '' !== $params['max_price'] ) {
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => $params['max_price'],
                'compare' => '<=',
                'type'    => 'NUMERIC',
            );
        }

        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $params['per_page'],
            'paged'          => $params['paged'],
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
            'meta_query'     => $meta_query,
        );

        switch ( $params['orderby'] ) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'title':
            default:
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
        }

        if ( ! empty( $params['search'] ) ) {
            $args['s'] = $params['search'];
        }

        return $args;
    }

    /**
     * Build the filter drawer data (brands + price range) scoped to the
     * current category so users never see filters for empty categories.
     *
     * @param string $category_slug Product category slug.
     * @return array ['brands' => WP_Term[], 'price_range' => ['min' => int, 'max' => int]]
     */
    private function get_instock_filter_data( $category_slug ) {
        $product_ids = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'tax_query'      => array(
                'relation' => 'AND',
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => $category_slug,
                ),
                array(
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => array( 'auction' ),
                    'operator' => 'NOT IN',
                ),
            ),
            'meta_query'     => array(
                array(
                    'key'     => '_stock_status',
                    'value'   => 'instock',
                    'compare' => '=',
                ),
            ),
        ) );

        $price_range = array( 'min' => 0, 'max' => 0 );
        if ( ! empty( $product_ids ) ) {
            global $wpdb;
            $ids_placeholder = implode( ',', array_map( 'intval', $product_ids ) );
            $row = $wpdb->get_row(
                "SELECT MIN( CAST(meta_value AS DECIMAL(10,2)) ) AS min_price,
                        MAX( CAST(meta_value AS DECIMAL(10,2)) ) AS max_price
                 FROM {$wpdb->postmeta}
                 WHERE post_id IN ({$ids_placeholder})
                   AND meta_key = '_price'
                   AND meta_value != ''
                   AND meta_value IS NOT NULL"
            );
            if ( $row ) {
                $price_range['min'] = (int) floor( floatval( $row->min_price ) );
                $price_range['max'] = (int) ceil( floatval( $row->max_price ) );
            }
        }

        $brand_counts = array();
        foreach ( $product_ids as $pid ) {
            $terms = get_the_terms( $pid, 'product_brand' );
            if ( $terms && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term ) {
                    $brand_counts[ $term->term_id ] = isset( $brand_counts[ $term->term_id ] )
                        ? $brand_counts[ $term->term_id ] + 1
                        : 1;
                }
            }
        }

        $brands = array();
        if ( ! empty( $brand_counts ) ) {
            $brands = get_terms( array(
                'taxonomy'   => 'product_brand',
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $brand_counts ),
            ) );
            if ( ! is_wp_error( $brands ) ) {
                foreach ( $brands as $brand ) {
                    $brand->count = isset( $brand_counts[ $brand->term_id ] ) ? $brand_counts[ $brand->term_id ] : 0;
                }
            } else {
                $brands = array();
            }
        }

        return array(
            'brands'      => $brands,
            'price_range' => $price_range,
        );
    }

    /**
     * Render the <tbody> rows for a WP_Query.
     *
     * @param WP_Query $query
     * @param bool     $can_buy_now
     * @return string HTML (rows only; caller wraps in <tbody>).
     */
    private function render_instock_rows( $query, $can_buy_now ) {
        if ( ! $query || ! $query->have_posts() ) {
            return '';
        }

        ob_start();
        foreach ( $query->posts as $post ) {
            $product_id = $post->ID;
            $product    = wc_get_product( $product_id );
            if ( ! $product ) {
                continue;
            }

            // Brand — taxonomy, then pa_brand attribute, then _cca_brand meta.
            $brand_name = '';
            $product_brands = get_the_terms( $product_id, 'product_brand' );
            if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                $brand_name = $product_brands[0]->name;
            }
            if ( empty( $brand_name ) ) {
                $brand_name = $product->get_attribute( 'brand' );
            }
            if ( empty( $brand_name ) ) {
                $brand_name = get_post_meta( $product_id, '_cca_brand', true );
            }

            // Packaging — attribute then _cca_packaging meta.
            $packaging = $product->get_attribute( 'packaging' );
            if ( empty( $packaging ) ) {
                $packaging = get_post_meta( $product_id, '_cca_packaging', true );
            }

            // Box year — attribute variants then _cca_year meta.
            $year = $product->get_attribute( 'cigar_year' );
            if ( empty( $year ) ) {
                $year = $product->get_attribute( 'year' );
            }
            if ( empty( $year ) ) {
                $year = get_post_meta( $product_id, '_cca_year', true );
            }

            // Seller — Dokan store name if available.
            $seller_id   = get_post_field( 'post_author', $product_id );
            $seller_info = get_userdata( $seller_id );
            $seller_name = $seller_info ? $seller_info->display_name : '';
            if ( function_exists( 'dokan_get_store_info' ) ) {
                $store_info  = dokan_get_store_info( $seller_id );
                $seller_name = ! empty( $store_info['store_name'] ) ? $store_info['store_name'] : $seller_name;
            }

            $price_html    = $product->get_price_html();
            $ships_to_user = class_exists( 'CCA_Geo_Filter' ) ? CCA_Geo_Filter::product_ships_to_user( $product_id ) : true;
            $permalink     = get_permalink( $product_id );
            $title         = get_the_title( $product_id );
            ?>
            <tr<?php echo ! $ships_to_user ? ' class="cca-geo-restricted"' : ''; ?>>
                <td class="cca-instock-vitola-cell">
                    <a href="<?php echo esc_url( $permalink ); ?>">
                        <?php if ( $brand_name ) : ?>
                            <span class="cca-instock-brand-line"><?php echo esc_html( $brand_name ); ?></span>
                        <?php endif; ?>
                        <span class="cca-instock-title-line"><?php echo esc_html( $title ); ?></span>
                    </a>
                </td>
                <td class="cca-instock-packaging-cell"><?php echo esc_html( $packaging ); ?></td>
                <td class="cca-instock-year-cell"><?php echo esc_html( $year ); ?></td>
                <td class="cca-instock-seller-cell"><?php echo esc_html( $seller_name ); ?></td>
                <td class="cca-instock-price-cell"><?php echo wp_kses_post( $price_html ); ?></td>
                <td class="cca-instock-action-cell">
                    <?php if ( ! $ships_to_user && class_exists( 'CCA_Geo_Filter' ) ) : ?>
                        <?php CCA_Geo_Filter::render_no_ship_badge( $product_id ); ?>
                    <?php elseif ( $can_buy_now ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                           class="cca-instock-cart-btn ajax_add_to_cart add_to_cart_button"
                           data-product_id="<?php echo esc_attr( $product_id ); ?>"
                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                           data-quantity="1">
                            <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php else : ?>
                        <button type="button"
                                class="cca-instock-cart-btn cca-members-only-btn"
                                data-cca-members-only>
                            <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
        }
        return ob_get_clean();
    }

    /**
     * Render numbered pagination for the instock table (same 01 02 … with
     * chevrons pattern as the auction archive).
     *
     * @param int $current
     * @param int $total
     * @return string
     */
    private function render_instock_pagination( $current, $total ) {
        if ( $total <= 1 ) {
            return '';
        }
        $current = max( 1, min( $current, $total ) );

        ob_start();
        ?>
        <nav class="cca-instock-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Cigars pagination', 'custom-cigar-auction' ); ?>">
            <button type="button"
                    class="cca-instock-page-arrow cca-instock-page-prev"
                    data-page="<?php echo esc_attr( max( 1, $current - 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Previous page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, 1 ); ?>>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>
            <ol class="cca-instock-page-list">
                <?php foreach ( $this->instock_pagination_range( $current, $total ) as $item ) :
                    if ( 'gap' === $item ) : ?>
                        <li class="cca-instock-page-gap" aria-hidden="true">&hellip;</li>
                    <?php else :
                        $is_current = ( (int) $item === $current );
                        ?>
                        <li class="cca-instock-page-item <?php echo $is_current ? 'is-current' : ''; ?>">
                            <button type="button"
                                    class="cca-instock-page-link"
                                    data-page="<?php echo esc_attr( $item ); ?>"
                                    <?php echo $is_current ? 'aria-current="page"' : ''; ?>>
                                <?php echo esc_html( str_pad( (string) $item, 2, '0', STR_PAD_LEFT ) ); ?>
                            </button>
                        </li>
                    <?php endif;
                endforeach; ?>
            </ol>
            <button type="button"
                    class="cca-instock-page-arrow cca-instock-page-next"
                    data-page="<?php echo esc_attr( min( $total, $current + 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Next page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, $total ); ?>>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>
        </nav>
        <?php
        return ob_get_clean();
    }

    /**
     * Collapse the page list around the current page once total > 15.
     *
     * @param int $current
     * @param int $total
     * @return array<int|string>
     */
    private function instock_pagination_range( $current, $total ) {
        if ( $total <= 15 ) {
            return range( 1, $total );
        }
        $out    = array( 1 );
        $window = 2;
        $start  = max( 2, $current - $window );
        $end    = min( $total - 1, $current + $window );
        if ( $start > 2 ) {
            $out[] = 'gap';
        }
        for ( $i = $start; $i <= $end; $i++ ) {
            $out[] = $i;
        }
        if ( $end < $total - 1 ) {
            $out[] = 'gap';
        }
        $out[] = $total;
        return $out;
    }

    /**
     * Enqueue instock table assets + localize config. Shared by both instock
     * shortcodes (table + standalone toolbar).
     */
    private function enqueue_instock_assets() {
        wp_enqueue_style(
            'cca-instock-cigars',
            CCA_PLUGIN_URL . 'assets/css/instock-cigars/instock-cigars.css',
            array(),
            CCA_VERSION
        );
        wp_enqueue_script(
            'cca-instock-cigars',
            CCA_PLUGIN_URL . 'assets/js/instock-cigars/instock-cigars.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );

        $can_buy_now = true;
        if ( is_user_logged_in() && class_exists( 'MD_Permission_Manager' ) ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
        }

        wp_localize_script(
            'cca-instock-cigars',
            'ccaInstockData',
            array(
                'ajaxurl'       => admin_url( 'admin-ajax.php' ),
                'nonce'         => wp_create_nonce( 'cca_instock_nonce' ),
                'canBuyNow'     => $can_buy_now ? 'yes' : 'no',
                'isLoggedIn'    => is_user_logged_in() ? 'yes' : 'no',
                'loginUrl'      => wc_get_page_permalink( 'myaccount' ),
                'membershipUrl' => home_url( '/membership/' ),
                'strings'       => array(
                    'noResults' => __( 'No cigars match your filters.', 'custom-cigar-auction' ),
                    'loading'   => __( 'Loading cigars…', 'custom-cigar-auction' ),
                ),
            )
        );
    }

    /**
     * Render the instock cigars table.
     *
     * Usage: [cca_instock_cigars per_page="50" category="cigars" show_toolbar="yes"]
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_instock_cigars( $atts ) {
        $atts = shortcode_atts(
            array(
                'per_page'     => 50,
                'category'     => 'cigars',
                'show_toolbar' => 'yes',
            ),
            $atts,
            'cca_instock_cigars'
        );

        $params = $this->parse_instock_params( array_merge(
            array(
                'per_page' => absint( $atts['per_page'] ),
                'category' => sanitize_text_field( $atts['category'] ),
            ),
            wp_unslash( $_GET )
        ) );

        $can_buy_now = true;
        if ( is_user_logged_in() && class_exists( 'MD_Permission_Manager' ) ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
        }

        $query       = new WP_Query( $this->build_instock_query_args( $params ) );
        $filter_data = $this->get_instock_filter_data( $params['category'] );

        $rows_html       = $this->render_instock_rows( $query, $can_buy_now );
        $pagination_html = $this->render_instock_pagination( $params['paged'], (int) $query->max_num_pages );
        $total_found     = (int) $query->found_posts;

        $this->enqueue_instock_assets();

        wp_reset_postdata();

        $template_args = array(
            'show_toolbar'    => ( 'no' !== $atts['show_toolbar'] ),
            'params'          => $params,
            'sort_options'    => $this->instock_sort_options(),
            'brands'          => $filter_data['brands'],
            'price_range'     => $filter_data['price_range'],
            'rows_html'       => $rows_html,
            'pagination_html' => $pagination_html,
            'total_found'     => $total_found,
            'max_pages'       => (int) $query->max_num_pages,
            'can_buy_now'     => $can_buy_now,
        );

        ob_start();
        Custom_Cigar_Auction::load_template( 'instock-cigars.php', $template_args );
        if ( ! $can_buy_now ) {
            $this->render_membership_modal();
        }
        return ob_get_clean();
    }

    /**
     * Render the standalone instock toolbar (search + filters + sort + drawer).
     * Pair with [cca_instock_cigars show_toolbar="no"] to split layout.
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_instock_cigars_search( $atts ) {
        $atts = shortcode_atts(
            array(
                'category' => 'cigars',
            ),
            $atts,
            'cca_instock_cigars_search'
        );

        $params = $this->parse_instock_params( array_merge(
            array( 'category' => sanitize_text_field( $atts['category'] ) ),
            wp_unslash( $_GET )
        ) );

        $filter_data = $this->get_instock_filter_data( $params['category'] );
        $sort_options = $this->instock_sort_options();

        $active_filter_count = count( (array) $params['brands'] );
        if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
            $active_filter_count++;
        }

        $this->enqueue_instock_assets();

        // Variables consumed by the partial.
        $brands      = $filter_data['brands'];
        $price_range = $filter_data['price_range'];

        ob_start();
        ?>
        <div class="cca-instock cca-instock-toolbar-standalone">
            <?php include CCA_PLUGIN_DIR . 'templates/partials/instock-cigars-toolbar.php'; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for instock table updates (search / filter / sort / paginate).
     */
    public function ajax_instock_query() {
        check_ajax_referer( 'cca_instock_nonce', 'nonce' );

        $can_buy_now = true;
        if ( is_user_logged_in() && class_exists( 'MD_Permission_Manager' ) ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
        }

        $params = $this->parse_instock_params( wp_unslash( $_POST ) );
        $query  = new WP_Query( $this->build_instock_query_args( $params ) );

        $rows_html       = $this->render_instock_rows( $query, $can_buy_now );
        $pagination_html = $this->render_instock_pagination( $params['paged'], (int) $query->max_num_pages );

        wp_reset_postdata();

        wp_send_json_success( array(
            'rows'       => $rows_html,
            'pagination' => $pagination_html,
            'total'      => (int) $query->found_posts,
            'maxPages'   => (int) $query->max_num_pages,
            'page'       => $params['paged'],
        ) );
    }

    /**
     * Enqueue assets
     */
    public function enqueue_assets() {
        global $post;

        // Load form assets on Dokan dashboard pages
        if ( function_exists( 'dokan_is_seller_dashboard' ) && dokan_is_seller_dashboard() ) {
            // Enqueue CSS
            wp_enqueue_style(
                'cca-auction-form',
                CCA_PLUGIN_URL . 'assets/css/auction-form.css',
                array(),
                CCA_VERSION
            );

            // Enqueue JavaScript
            wp_enqueue_script(
                'cca-auction-form',
                CCA_PLUGIN_URL . 'assets/js/auction-form.js',
                array( 'jquery' ),
                CCA_VERSION,
                true
            );

            // Localize script for AJAX
            wp_localize_script(
                'cca-auction-form',
                'ccaAjax',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_ajax_nonce' ),
                )
            );
        }

        // Early enqueue CSS for shortcodes to prevent FOUC (Flash of Unstyled Content)
        if ( $post && is_a( $post, 'WP_Post' ) ) {
            $content = $post->post_content;

            // Check for instock cigars shortcode (table or standalone toolbar)
            if ( has_shortcode( $content, 'cca_instock_cigars' ) || has_shortcode( $content, 'cca_instock_cigars_search' ) ) {
                wp_enqueue_style(
                    'cca-instock-cigars',
                    CCA_PLUGIN_URL . 'assets/css/instock-cigars/instock-cigars.css',
                    array(),
                    CCA_VERSION
                );
            }

            // Check for live auctions shortcode
            if ( has_shortcode( $content, 'cca_live_auctions' ) ) {
                wp_enqueue_style(
                    'cca-live-auctions-grid',
                    CCA_PLUGIN_URL . 'assets/css/live-auctions-grid.css',
                    array(),
                    CCA_VERSION
                );
                wp_enqueue_style(
                    'cca-auction-carousel',
                    CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
                    array(),
                    CCA_VERSION
                );
            }

            // Check for auction carousel shortcode
            if ( has_shortcode( $content, 'cca_auction_carousel' ) ) {
                wp_enqueue_style(
                    'cca-auction-carousel',
                    CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
                    array(),
                    CCA_VERSION
                );
            }

            // Check for auction archive shortcode (either the main archive or the split search bar)
            if ( has_shortcode( $content, 'cca_auction_archive' ) || has_shortcode( $content, 'cca_auction_archive_search' ) ) {
                wp_enqueue_style(
                    'cca-auction-carousel',
                    CCA_PLUGIN_URL . 'assets/css/auction-carousel/auction-carousel.css',
                    array(),
                    CCA_VERSION
                );
                wp_enqueue_style(
                    'cca-auction-archive',
                    CCA_PLUGIN_URL . 'assets/css/auction-archive/auction-archive.css',
                    array( 'cca-auction-carousel' ),
                    CCA_VERSION
                );
            }

            // Check for accessories shortcode
            if ( has_shortcode( $content, 'cca_accessories' ) ) {
                wp_enqueue_style(
                    'cca-accessories-grid',
                    CCA_PLUGIN_URL . 'assets/css/accessories-grid.css',
                    array(),
                    CCA_VERSION
                );
            }

            // Check for the new accessories archive shortcode (main or standalone search).
            if ( has_shortcode( $content, 'cca_accessories_archive' ) || has_shortcode( $content, 'cca_accessories_archive_search' ) ) {
                wp_enqueue_style(
                    'cca-accessories-archive',
                    CCA_PLUGIN_URL . 'assets/css/accessories-archive/accessories-archive.css',
                    array(),
                    CCA_VERSION
                );
            }
        }
    }

    /**
     * Shortcode: Display auction countdown timer
     * Usage: [cca_auction_timer] or [cca_auction_timer id="123"]
     *
     * @param array $atts Shortcode attributes
     * @return string Timer HTML
     */
    public function shortcode_auction_timer( $atts ) {
        $atts = shortcode_atts(
            array(
                'id' => get_the_ID(),
            ),
            $atts,
            'cca_auction_timer'
        );

        $product_id = absint( $atts['id'] );

        // Enqueue timer assets
        cca_enqueue_timer_assets();

        // Return timer HTML
        return cca_get_auction_timer( $product_id, false );
    }

    /**
     * Shortcode: Display auction price
     * Usage: [cca_auction_price] or [cca_auction_price id="123"]
     *
     * @param array $atts Shortcode attributes
     * @return string Price HTML
     */
    public function shortcode_auction_price( $atts ) {
        $atts = shortcode_atts(
            array(
                'id' => get_the_ID(),
            ),
            $atts,
            'cca_auction_price'
        );

        $product_id = absint( $atts['id'] );

        return cca_get_auction_price( $product_id, false );
    }

    /**
     * Shortcode: Display bid count
     * Usage: [cca_auction_bids] or [cca_auction_bids id="123"]
     *
     * @param array $atts Shortcode attributes
     * @return string Bid count
     */
    public function shortcode_auction_bids( $atts ) {
        $atts = shortcode_atts(
            array(
                'id' => get_the_ID(),
            ),
            $atts,
            'cca_auction_bids'
        );

        $product_id = absint( $atts['id'] );

        return cca_get_auction_bid_count( $product_id, false );
    }

    /**
     * Shortcode: Display seller name
     * Usage: [cca_auction_seller] or [cca_auction_seller id="123"]
     *
     * @param array $atts Shortcode attributes
     * @return string Seller name
     */
    public function shortcode_auction_seller( $atts ) {
        $atts = shortcode_atts(
            array(
                'id' => get_the_ID(),
            ),
            $atts,
            'cca_auction_seller'
        );

        $product_id = absint( $atts['id'] );

        return esc_html( cca_get_auction_seller( $product_id, false ) );
    }

    /**
     * Shortcode: Display complete auction info
     * Usage: [cca_auction_info] or [cca_auction_info id="123" show_timer="yes" show_price="yes"]
     *
     * @param array $atts Shortcode attributes
     * @return string Complete auction info HTML
     */
    public function shortcode_auction_info( $atts ) {
        $atts = shortcode_atts(
            array(
                'id'          => get_the_ID(),
                'show_timer'  => 'yes',
                'show_price'  => 'yes',
                'show_bids'   => 'yes',
                'show_seller' => 'yes',
                'class'       => 'cca-auction-info',
            ),
            $atts,
            'cca_auction_info'
        );

        $product_id = absint( $atts['id'] );

        // Enqueue timer assets if showing timer
        if ( $atts['show_timer'] === 'yes' ) {
            cca_enqueue_timer_assets();
        }

        // Convert yes/no to boolean
        $args = array(
            'show_timer'  => ( $atts['show_timer'] === 'yes' ),
            'show_price'  => ( $atts['show_price'] === 'yes' ),
            'show_bids'   => ( $atts['show_bids'] === 'yes' ),
            'show_seller' => ( $atts['show_seller'] === 'yes' ),
            'class'       => sanitize_html_class( $atts['class'] ),
        );

        // Start output buffering
        ob_start();
        cca_auction_info_card( $product_id, $args );
        return ob_get_clean();
    }

    /**
     * Render accessories grid with filters
     * Usage: [cca_accessories per_page="12" columns="3"]
     *
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_accessories( $atts ) {
        // Check buying permission - everyone can VIEW, only those with permission can PURCHASE.
        // Guests (not logged in) cannot purchase. Logged-in users need md_can_buy permission.
        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true; // Fallback if Permission Manager not available.
            }
        }

        // Parse shortcode attributes
        $atts = shortcode_atts(
            array(
                'per_page' => 12,
                'columns'  => 4,
                'orderby'  => 'rand',
                'order'    => 'ASC',
            ),
            $atts,
            'cca_accessories'
        );

        // Accessory category IDs - dynamically get all children of the Accessories parent category (ID 20)
        $accessories_parent_id = 20;
        $child_term_ids = get_terms( array(
            'taxonomy'   => 'product_cat',
            'child_of'   => $accessories_parent_id,
            'hide_empty' => false,
            'fields'     => 'ids',
        ) );
        $accessory_categories = is_wp_error( $child_term_ids ) ? array( $accessories_parent_id ) : array_merge( array( $accessories_parent_id ), $child_term_ids );

        // Get values from URL parameters
        $per_page          = absint( $atts['per_page'] );
        $columns           = absint( $atts['columns'] );
        $orderby           = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : sanitize_text_field( $atts['orderby'] );
        // Handle multiple category selection (comma-separated)
        $selected_categories = array();
        if ( isset( $_GET['accessory_cat'] ) ) {
            $selected_categories = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['accessory_cat'] ) ) ) );
            $selected_categories = array_filter( $selected_categories );
        }
        // Keep single value for backwards compatibility
        $selected_category = ! empty( $selected_categories ) ? $selected_categories[0] : 0;

        // Handle multiple brand selection (comma-separated string or array)
        $selected_brands = array();
        if ( isset( $_GET['brands'] ) ) {
            if ( is_array( $_GET['brands'] ) ) {
                $selected_brands = array_map( 'absint', $_GET['brands'] );
            } else {
                $selected_brands = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['brands'] ) ) ) );
            }
            $selected_brands = array_filter( $selected_brands ); // Remove empty values
        }

        // Validate orderby
        $allowed_orderby = array( 'rand', 'menu_order', 'title', 'price', 'price-desc', 'date' );
        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'rand';
        }

        // Build tax query
        $tax_query = array(
            'relation' => 'AND',
        );

        // Filter by specific categories or all accessory categories
        $valid_selected_cats = array_intersect( $selected_categories, $accessory_categories );
        if ( ! empty( $valid_selected_cats ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $valid_selected_cats,
                'operator' => 'IN',
            );
        } else {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $accessory_categories,
                'operator' => 'IN',
            );
        }

        // Add brand filter if selected (supports multiple brands)
        if ( ! empty( $selected_brands ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $selected_brands,
                'operator' => 'IN',
            );
        }

        // Exclude auction products
        $tax_query[] = array(
            'taxonomy' => 'product_type',
            'field'    => 'slug',
            'terms'    => array( 'auction' ),
            'operator' => 'NOT IN',
        );

        // Query products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $per_page,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
        );

        // Set sorting
        switch ( $orderby ) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'title':
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
            case 'menu_order':
                $args['orderby'] = 'menu_order title';
                $args['order']   = 'ASC';
                break;
            case 'rand':
            default:
                $args['orderby'] = 'rand';
                break;
        }

        $products_query = new WP_Query( $args );

        // Get accessory categories for filter (using WooCommerce's default menu order)
        $categories = get_terms( array(
            'taxonomy'   => 'product_cat',
            'include'    => $accessory_categories,
            'hide_empty' => true,
            'orderby'    => 'meta_value_num',
            'order'      => 'ASC',
            'meta_key'   => 'order',
        ) );

        // Get brands that have accessory products only
        // When categories are selected, only show brands that have products in those categories
        $brand_cat_filter = ! empty( $valid_selected_cats ) ? $valid_selected_cats : $accessory_categories;
        $brand_query_args = array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'tax_query'      => array(
                'relation' => 'AND',
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $brand_cat_filter,
                    'operator' => 'IN',
                ),
                array(
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => array( 'auction' ),
                    'operator' => 'NOT IN',
                ),
            ),
        );

        $accessory_product_ids = get_posts( $brand_query_args );

        // Get brand term IDs from these products
        $brand_term_ids = array();
        if ( ! empty( $accessory_product_ids ) ) {
            foreach ( $accessory_product_ids as $product_id ) {
                $product_brands = get_the_terms( $product_id, 'product_brand' );
                if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                    foreach ( $product_brands as $brand ) {
                        $brand_term_ids[ $brand->term_id ] = true;
                    }
                }
            }
        }

        // Get brands filtered by those that have accessory products
        $brands = array();
        if ( ! empty( $brand_term_ids ) ) {
            $brands = get_terms( array(
                'taxonomy'   => 'product_brand',
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
                'include'    => array_keys( $brand_term_ids ),
            ) );

            // Update brand counts to reflect only accessory products
            if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) {
                foreach ( $brands as $brand ) {
                    $brand_count = 0;
                    foreach ( $accessory_product_ids as $product_id ) {
                        $product_brands = get_the_terms( $product_id, 'product_brand' );
                        if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                            foreach ( $product_brands as $pb ) {
                                if ( $pb->term_id === $brand->term_id ) {
                                    $brand_count++;
                                    break;
                                }
                            }
                        }
                    }
                    $brand->count = $brand_count;
                }
            }
        }

        // Enqueue shared brand filter
        wp_enqueue_style(
            'cca-brand-filter',
            CCA_PLUGIN_URL . 'assets/css/brand-filter.css',
            array(),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-brand-filter',
            CCA_PLUGIN_URL . 'assets/js/brand-filter.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );

        // Enqueue styles and scripts
        wp_enqueue_style(
            'cca-accessories-grid',
            CCA_PLUGIN_URL . 'assets/css/accessories-grid.css',
            array( 'cca-brand-filter' ),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-accessories-grid',
            CCA_PLUGIN_URL . 'assets/js/accessories-grid.js',
            array( 'jquery', 'cca-brand-filter' ),
            CCA_VERSION,
            true
        );

        // Localize script for AJAX
        wp_localize_script(
            'cca-accessories-grid',
            'ccaAccessories',
            array(
                'ajaxurl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'cca_accessories_nonce' ),
                'per_page'   => $per_page,
                'categories' => $accessory_categories,
            )
        );

        // Start output buffering
        ob_start();

        // Pass data to template
        $template_args = array(
            'products_query'       => $products_query,
            'categories'           => $categories,
            'brands'               => $brands,
            'selected_category'    => $selected_category,
            'selected_categories'  => $selected_categories,
            'selected_brands'      => $selected_brands,
            'per_page'             => $per_page,
            'columns'              => $columns,
            'orderby'              => $orderby,
            'accessory_categories' => $accessory_categories,
            'total_products'       => $products_query->found_posts,
            'can_purchase'         => $can_purchase,
        );

        // Load the template
        Custom_Cigar_Auction::load_template( 'accessories-grid.php', $template_args );

        // Reset post data
        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * AJAX handler for loading more accessories
     */
    public function ajax_load_more_accessories() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'cca_accessories_nonce' ) ) {
            wp_send_json_error( 'Invalid nonce' );
        }

        $page              = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
        $per_page          = isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 12;
        $orderby           = isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : 'menu_order';
        $selected_category = isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0;

        // Handle multiple brand selection (comma-separated string)
        $selected_brands = array();
        if ( isset( $_POST['brands'] ) && ! empty( $_POST['brands'] ) ) {
            $selected_brands = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['brands'] ) ) ) );
            $selected_brands = array_filter( $selected_brands );
        }

        // Accessory category IDs - dynamically get all children of the Accessories parent category (ID 20)
        $accessories_parent_id = 20;
        $child_term_ids = get_terms( array(
            'taxonomy'   => 'product_cat',
            'child_of'   => $accessories_parent_id,
            'hide_empty' => false,
            'fields'     => 'ids',
        ) );
        $accessory_categories = is_wp_error( $child_term_ids ) ? array( $accessories_parent_id ) : array_merge( array( $accessories_parent_id ), $child_term_ids );

        // Build tax query
        $tax_query = array(
            'relation' => 'AND',
        );

        // Filter by specific category or all accessory categories
        if ( $selected_category > 0 && in_array( $selected_category, $accessory_categories, true ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $selected_category,
            );
        } else {
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $accessory_categories,
                'operator' => 'IN',
            );
        }

        // Add brand filter if selected (supports multiple brands)
        if ( ! empty( $selected_brands ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $selected_brands,
                'operator' => 'IN',
            );
        }

        // Exclude auction products
        $tax_query[] = array(
            'taxonomy' => 'product_type',
            'field'    => 'slug',
            'terms'    => array( 'auction' ),
            'operator' => 'NOT IN',
        );

        // Query products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
        );

        // Set sorting
        switch ( $orderby ) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'title':
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
            case 'menu_order':
                $args['orderby'] = 'menu_order title';
                $args['order']   = 'ASC';
                break;
            case 'rand':
            default:
                $args['orderby'] = 'rand';
                break;
        }

        $products_query = new WP_Query( $args );

        if ( ! $products_query->have_posts() ) {
            wp_send_json_success( array(
                'html'     => '',
                'has_more' => false,
            ) );
        }

        // Check buying permission for AJAX loaded products.
        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true; // Fallback if permission manager not available.
            }
        }

        ob_start();

        while ( $products_query->have_posts() ) :
            $products_query->the_post();
            $product_id = get_the_ID();
            $product    = wc_get_product( $product_id );

            if ( ! $product ) {
                continue;
            }

            // Get product brand
            $product_brands = get_the_terms( $product_id, 'product_brand' );
            $brand_name = '';
            if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                $brand_name = $product_brands[0]->name;
            }

            $current_price = $product->get_price();
            ?>
            <div class="cca-accessory-tile">
                <div class="cca-accessory-image">
                    <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                        <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                        <?php
                        $gallery_ids = $product->get_gallery_image_ids();
                        if ( ! empty( $gallery_ids ) ) :
                            $hover_url = wp_get_attachment_image_url( $gallery_ids[0], 'woocommerce_thumbnail' );
                            if ( $hover_url ) :
                                ?>
                                <img class="cca-accessory-hover-img" src="<?php echo esc_url( $hover_url ); ?>" alt="" loading="lazy" />
                                <?php
                            endif;
                        endif;
                        ?>
                    </a>
                </div>
                <div class="cca-accessory-content">
                    <h3 class="cca-accessory-title">
                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                            <?php echo esc_html( get_the_title( $product_id ) ); ?>
                        </a>
                    </h3>
                    <?php if ( $brand_name ) : ?>
                        <p class="cca-accessory-brand"><?php echo esc_html( $brand_name ); ?></p>
                    <?php endif; ?>
                    <p class="cca-accessory-price"><?php echo wp_kses_post( wc_price( $current_price ) ); ?></p>
                    <?php if ( $can_purchase ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                           class="cca-accessory-btn ajax_add_to_cart add_to_cart_button"
                           data-product_id="<?php echo esc_attr( $product_id ); ?>"
                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                           data-quantity="1">
                            <?php esc_html_e( 'ADD TO CART', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="cca-accessory-btn cca-accessory-btn-view">
                            <?php esc_html_e( 'VIEW', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        endwhile;

        $html = ob_get_clean();

        // Check if there are more products
        $total_pages = $products_query->max_num_pages;
        $has_more = $page < $total_pages;

        wp_reset_postdata();

        wp_send_json_success( array(
            'html'     => $html,
            'has_more' => $has_more,
        ) );
    }

    /**
     * Render related accessories carousel
     * Shows products from the same category as the current product
     * Usage: [cca_related_accessories limit="8" slides_per_view="4"]
     *
     * @param array $atts Shortcode attributes
     * @return string
     */
    public function render_related_accessories( $atts ) {
        // Parse shortcode attributes
        $atts = shortcode_atts(
            array(
                'limit'           => 8,
                'slides_per_view' => 4,
                'autoplay'        => 5000,
                'product_id'      => 0,
                'title'           => __( 'Related Products', 'custom-cigar-auction' ),
            ),
            $atts,
            'cca_related_accessories'
        );

        // Sanitize attributes
        $limit           = absint( $atts['limit'] );
        $slides_per_view = absint( $atts['slides_per_view'] );
        $autoplay        = absint( $atts['autoplay'] );
        $title           = sanitize_text_field( $atts['title'] );

        // Get current product ID
        $product_id = absint( $atts['product_id'] );
        if ( ! $product_id ) {
            $product_id = get_the_ID();
        }

        if ( ! $product_id ) {
            return '';
        }

        // Get the current product's categories
        $product_categories = get_the_terms( $product_id, 'product_cat' );

        if ( ! $product_categories || is_wp_error( $product_categories ) ) {
            return '';
        }

        // Find the most specific (deepest/child) category
        // This ensures we only show products from the same specific category
        $deepest_category = null;
        $deepest_level = -1;

        foreach ( $product_categories as $cat ) {
            // Skip uncategorized
            if ( $cat->slug === 'uncategorized' ) {
                continue;
            }

            // Get the depth of this category by counting ancestors
            $ancestors = get_ancestors( $cat->term_id, 'product_cat', 'taxonomy' );
            $depth = count( $ancestors );

            // Keep the deepest category (most specific)
            if ( $depth > $deepest_level ) {
                $deepest_level = $depth;
                $deepest_category = $cat;
            }
        }

        if ( ! $deepest_category ) {
            return '';
        }

        // Use only the most specific category
        $category_ids = array( $deepest_category->term_id );

        // Generate unique ID for this carousel instance
        $carousel_id = 'cca-related-carousel-' . wp_rand( 1000, 9999 );

        // Build tax query
        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $category_ids,
                'operator' => 'IN',
            ),
            // Exclude auction products
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
                'operator' => 'NOT IN',
            ),
        );

        // Query related products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'post__not_in'   => array( $product_id ), // Exclude current product
            'tax_query'      => $tax_query,
            'orderby'        => 'rand', // Random order for variety
        );

        $related_query = new WP_Query( $args );

        if ( ! $related_query->have_posts() ) {
            return '';
        }

        // Enqueue Swiper (Woodmart includes it)
        wp_enqueue_style( 'swiper' );
        wp_enqueue_script( 'swiper' );

        // Enqueue related accessories styles
        wp_enqueue_style(
            'cca-related-accessories',
            CCA_PLUGIN_URL . 'assets/css/related-accessories.css',
            array( 'swiper' ),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-related-accessories',
            CCA_PLUGIN_URL . 'assets/js/related-accessories.js',
            array( 'jquery', 'swiper' ),
            CCA_VERSION,
            true
        );

        // Start output buffering
        ob_start();
        ?>
        <div class="cca-related-accessories-wrapper">
            <?php if ( $title ) : ?>
                <h2 class="cca-related-title"><?php echo esc_html( $title ); ?></h2>
            <?php endif; ?>

            <div class="cca-related-carousel" id="<?php echo esc_attr( $carousel_id ); ?>"
                 data-autoplay="<?php echo esc_attr( $autoplay ); ?>"
                 data-slides-per-view="<?php echo esc_attr( $slides_per_view ); ?>">
                <div class="swiper cca-related-swiper">
                    <div class="swiper-wrapper">
                        <?php
                        while ( $related_query->have_posts() ) :
                            $related_query->the_post();
                            $related_product_id = get_the_ID();
                            $product            = wc_get_product( $related_product_id );

                            if ( ! $product ) {
                                continue;
                            }

                            // Get product brand
                            $product_brands = get_the_terms( $related_product_id, 'product_brand' );
                            $brand_name = '';
                            if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                                $brand_name = $product_brands[0]->name;
                            }

                            $current_price = $product->get_price();
                            ?>
                            <div class="swiper-slide cca-related-tile">
                                <div class="cca-accessory-tile">
                                    <div class="cca-accessory-image">
                                        <a href="<?php echo esc_url( get_permalink( $related_product_id ) ); ?>">
                                            <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                                        </a>
                                    </div>
                                    <div class="cca-accessory-content">
                                        <h3 class="cca-accessory-title">
                                            <a href="<?php echo esc_url( get_permalink( $related_product_id ) ); ?>">
                                                <?php echo esc_html( get_the_title( $related_product_id ) ); ?>
                                            </a>
                                        </h3>
                                        <?php if ( $brand_name ) : ?>
                                            <p class="cca-accessory-brand"><?php echo esc_html( $brand_name ); ?></p>
                                        <?php endif; ?>
                                        <p class="cca-accessory-price"><?php echo wp_kses_post( wc_price( $current_price ) ); ?></p>
                                        <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $related_product_id, wc_get_cart_url() ) ); ?>"
                                           class="cca-accessory-btn ajax_add_to_cart add_to_cart_button"
                                           data-product_id="<?php echo esc_attr( $related_product_id ); ?>"
                                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                                           data-quantity="1">
                                            <?php esc_html_e( 'ADD TO CART', 'custom-cigar-auction' ); ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php
                        endwhile;
                        ?>
                    </div><!-- .swiper-wrapper -->
                </div><!-- .swiper -->

                <!-- Navigation arrows (outside swiper so they don't affect slide width) -->
                <div class="cca-related-nav cca-related-prev">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </div>
                <div class="cca-related-nav cca-related-next">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </div>
            </div><!-- .cca-related-carousel -->
        </div><!-- .cca-related-accessories-wrapper -->
        <?php

        // Reset post data
        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * Render membership button shortcode.
     *
     * Usage: [cca_membership_button tier="gentleman" label="Subscribe Now"]
     *
     * @param array $atts Shortcode attributes.
     * @return string Button HTML.
     */
    public function render_membership_button( $atts ) {
        $atts = shortcode_atts( array(
            'tier'  => '',
            'label' => 'Subscribe',
            'class' => '',
        ), $atts, 'cca_membership_button' );

        if ( ! defined( 'MD_TIER_VARIATIONS' ) || empty( $atts['tier'] ) ) {
            return '';
        }

        $tier = strtolower( sanitize_text_field( $atts['tier'] ) );
        $variations = MD_TIER_VARIATIONS;

        if ( ! isset( $variations[ $tier ] ) ) {
            return '';
        }

        $variation_id = $variations[ $tier ];

        // Find the parent product ID for this variation using WooCommerce API (HPOS compatible).
        $variation = wc_get_product( $variation_id );
        if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
            return '';
        }
        $parent_id = $variation->get_parent_id();
        if ( ! $parent_id ) {
            return '';
        }

        $btn_class = 'cca-membership-btn';
        if ( ! empty( $atts['class'] ) ) {
            $btn_class .= ' ' . esc_attr( $atts['class'] );
        }

        // Build inline CSS + JS once, output directly in shortcode HTML.
        static $assets_output = false;
        $assets_html = '';

        if ( ! $assets_output ) {
            $assets_html .= '<style>' . $this->get_membership_button_css() . '</style>';
            $assets_html .= '<script>'
                . 'var ccaMembership = ' . wp_json_encode( array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_membership_nonce' ),
                ) ) . ';'
                . $this->get_membership_button_js()
                . '</script>';
            $assets_output = true;
        }

        return $assets_html . sprintf(
            '<button type="button" class="%s" data-variation-id="%d" data-product-id="%d">%s</button>',
            esc_attr( $btn_class ),
            $variation_id,
            $parent_id,
            esc_html( $atts['label'] )
        );
    }

    /**
     * Get inline CSS for membership buttons.
     *
     * @return string CSS code.
     */
    private function get_membership_button_css() {
        return '
        .cca-membership-btn {
            display: inline-block;
            width: 100%;
            padding: 10px 20px;
            background-color: #782112;
            color: #ffffff !important;
            border: 2px solid #782112;
            border-radius: 0;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease;
            text-align: center;
            line-height: 1.4;
            box-sizing: border-box;
            margin-top: auto;
        }
        .cca-membership-btn:hover {
            background-color: #5c1a0e;
            border-color: #5c1a0e;
            color: #ffffff !important;
        }
        .cca-membership-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        ';
    }

    /**
     * Get inline JS for membership buttons.
     *
     * @return string JavaScript code.
     */
    private function get_membership_button_js() {
        return "
        (function($) {
            // Push each membership button to the bottom of its Elementor column.
            $(function() {
                $('.cca-membership-btn').each(function() {
                    var widget = $(this).closest('.elementor-widget');
                    if (widget.length) {
                        widget.css('margin-top', 'auto');
                    }
                });
            });

            $(document).on('click', '.cca-membership-btn', function(e) {
                e.preventDefault();

                var \$btn = $(this);
                var variationId = \$btn.data('variation-id');
                var productId = \$btn.data('product-id');
                var originalText = \$btn.text();

                \$btn.prop('disabled', true).text('Processing...');

                $.ajax({
                    url: ccaMembership.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cca_membership_add_to_cart',
                        nonce: ccaMembership.nonce,
                        product_id: productId,
                        variation_id: variationId
                    },
                    success: function(response) {
                        if (response.success && response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            alert(response.data.message || 'Something went wrong. Please try again.');
                            \$btn.prop('disabled', false).text(originalText);
                        }
                    },
                    error: function() {
                        alert('Something went wrong. Please try again.');
                        \$btn.prop('disabled', false).text(originalText);
                    }
                });
            });
        })(jQuery);
        ";
    }

    /**
     * AJAX handler: empty cart, add membership variation, redirect to checkout.
     */
    public function ajax_membership_add_to_cart() {
        check_ajax_referer( 'cca_membership_nonce', 'nonce' );

        $product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;

        if ( ! $product_id || ! $variation_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid product.', 'custom-cigar-auction' ) ) );
        }

        // Verify this is a valid tier variation.
        if ( defined( 'MD_TIER_VARIATIONS' ) && ! in_array( $variation_id, array_values( MD_TIER_VARIATIONS ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid membership tier.', 'custom-cigar-auction' ) ) );
        }

        // Verify the variation exists and is purchasable.
        $variation_obj = wc_get_product( $variation_id );
        if ( ! $variation_obj || ! $variation_obj->is_type( 'variation' ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid product variation.', 'custom-cigar-auction' ) ) );
        }

        // Get variation attributes in the format WooCommerce expects.
        $variation_attributes = $variation_obj->get_variation_attributes();

        // Empty the cart.
        WC()->cart->empty_cart();

        // Clear any prior WooCommerce notices so we can capture new ones.
        wc_clear_notices();

        // Add the membership variation to the cart.
        $added = WC()->cart->add_to_cart( $product_id, 1, $variation_id, $variation_attributes );

        if ( $added ) {
            wp_send_json_success( array(
                'redirect' => wc_get_checkout_url(),
            ) );
        } else {
            // Capture WooCommerce error notices for a meaningful message.
            $notices = wc_get_notices( 'error' );
            wc_clear_notices();
            $message = '';
            if ( ! empty( $notices ) ) {
                $messages = array();
                foreach ( $notices as $notice ) {
                    $messages[] = isset( $notice['notice'] ) ? wp_strip_all_tags( $notice['notice'] ) : wp_strip_all_tags( $notice );
                }
                $message = implode( ' ', $messages );
            }
            if ( empty( $message ) ) {
                $message = __( 'Could not add membership to cart. Please try again.', 'custom-cigar-auction' );
            }
            wp_send_json_error( array( 'message' => $message ) );
        }
    }

    /**
     * AJAX handler for loading more live auction tiles
     */
    public function ajax_load_more_auctions() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'cca_live_auctions_nonce' ) ) {
            wp_send_json_error( 'Invalid nonce' );
        }

        $page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
        $per_page = isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 12;
        $orderby  = isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : 'date';

        // Validate per_page
        $allowed_per_page = array( 12, 24, 36 );
        if ( ! in_array( $per_page, $allowed_per_page, true ) ) {
            $per_page = 12;
        }

        // Validate orderby
        $allowed_orderby = array( 'date', 'uwa_ending', 'uwa_started', 'uwa_active', 'price', 'price-desc' );
        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'date';
        }

        // Handle filters
        $selected_brands = array();
        if ( isset( $_POST['brands'] ) && ! empty( $_POST['brands'] ) ) {
            $selected_brands = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['brands'] ) ) ) );
            $selected_brands = array_filter( $selected_brands );
        }

        $selected_ring_gauges = array();
        if ( isset( $_POST['ring_gauge'] ) && ! empty( $_POST['ring_gauge'] ) ) {
            $selected_ring_gauges = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ring_gauge'] ) ) ) );
            $selected_ring_gauges = array_filter( $selected_ring_gauges );
        }

        $selected_lengths = array();
        if ( isset( $_POST['length'] ) && ! empty( $_POST['length'] ) ) {
            $selected_lengths = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['length'] ) ) ) );
            $selected_lengths = array_filter( $selected_lengths );
        }

        $current_time = current_time( 'Y-m-d H:i' );

        // Build sorting query (same logic as render_live_auctions)
        switch ( $orderby ) {
            case 'uwa_ending':
                $meta_query = array(
                    'relation' => 'AND',
                    'woo_ua_auction_end_date' => array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'type'    => 'DATETIME',
                        'compare' => '>=',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                $query_orderby = array( 'woo_ua_auction_end_date' => 'ASC', 'title' => 'ASC' );
                $query_order   = 'ASC';
                break;

            case 'uwa_started':
                $meta_query = array(
                    'relation' => 'AND',
                    'woo_ua_auction_start_date' => array(
                        'key'     => 'woo_ua_auction_start_date',
                        'value'   => $current_time,
                        'type'    => 'DATETIME',
                        'compare' => '<=',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                $query_orderby = array( 'woo_ua_auction_start_date' => 'DESC' );
                $query_order   = 'DESC';
                break;

            case 'uwa_active':
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                    'uwa_most_active' => array(
                        'key'     => 'woo_ua_auction_bid_count',
                        'type'    => 'NUMERIC',
                        'compare' => 'EXISTS',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    ),
                );
                $query_orderby = array( 'uwa_most_active' => 'DESC' );
                $query_order   = 'DESC';
                break;

            case 'price':
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    ),
                );
                $query_orderby = 'meta_value_num';
                $query_order   = 'ASC';
                break;

            case 'price-desc':
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => $current_time,
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    ),
                );
                $query_orderby = 'meta_value_num';
                $query_order   = 'DESC';
                break;

            case 'date':
            default:
                $meta_query = array(
                    'relation' => 'AND',
                    array(
                        'key'     => 'woo_ua_auction_closed',
                        'compare' => 'NOT EXISTS',
                    ),
                    array(
                        'key'     => 'woo_ua_auction_end_date',
                        'value'   => current_time( 'mysql' ),
                        'compare' => '>=',
                        'type'    => 'DATETIME',
                    ),
                );
                $query_orderby = 'date';
                $query_order   = 'DESC';
                break;
        }

        // Build tax_query
        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
            ),
        );

        if ( ! empty( $selected_brands ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $selected_brands,
                'operator' => 'IN',
            );
        }

        if ( ! empty( $selected_ring_gauges ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_ring-gauge',
                'field'    => 'term_id',
                'terms'    => $selected_ring_gauges,
                'operator' => 'IN',
            );
        }

        if ( ! empty( $selected_lengths ) ) {
            $tax_query[] = array(
                'taxonomy' => 'pa_length',
                'field'    => 'term_id',
                'terms'    => $selected_lengths,
                'operator' => 'IN',
            );
        }

        // Query auction products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => $query_orderby,
            'order'          => $query_order,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
            'meta_query'     => $meta_query,
        );

        if ( in_array( $orderby, array( 'price', 'price-desc' ), true ) ) {
            $args['meta_key'] = '_price';
        }

        $auction_query = new WP_Query( $args );

        if ( ! $auction_query->have_posts() ) {
            wp_send_json_success( array(
                'html'     => '',
                'has_more' => false,
            ) );
        }

        // Check buying permission
        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true;
            }
        }

        ob_start();

        while ( $auction_query->have_posts() ) :
            $auction_query->the_post();
            $product_id = get_the_ID();
            $product    = wc_get_product( $product_id );

            if ( ! $product ) {
                continue;
            }

            // Check if product ships to current user
            $ships_to_user = CCA_Geo_Filter::product_ships_to_user( $product_id );

            // Get auction meta data
            $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
            $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
            $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
            $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
            $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );
            $selling_type     = get_post_meta( $product_id, 'woo_ua_auction_selling_type', true );
            $buy_now_price    = $product->get_regular_price();

            // Get seller information
            $seller_id   = get_post_field( 'post_author', $product_id );
            $seller_info = get_userdata( $seller_id );
            $seller_name = $seller_info ? $seller_info->display_name : __( 'Unknown', 'custom-cigar-auction' );

            if ( function_exists( 'dokan_get_store_info' ) ) {
                $store_info  = dokan_get_store_info( $seller_id );
                $seller_name = ! empty( $store_info['store_name'] ) ? $store_info['store_name'] : $seller_name;
            }

            // Calculate time remaining
            $time_remaining = '';
            $end_timestamp  = 0;
            $diff           = 0;

            if ( $auction_end_date && ! $auction_closed ) {
                $end_timestamp     = strtotime( $auction_end_date );
                $current_timestamp = current_time( 'timestamp' );
                $diff              = $end_timestamp - $current_timestamp;

                if ( $diff > 0 ) {
                    $days    = floor( $diff / DAY_IN_SECONDS );
                    $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                    $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );

                    if ( $days > 0 ) {
                        $time_remaining = sprintf( '%d %s %d %s Remaining', $days, _n( 'Day', 'Days', $days, 'custom-cigar-auction' ), $hours, _n( 'Hr', 'Hrs', $hours, 'custom-cigar-auction' ) );
                    } elseif ( $hours > 0 ) {
                        $time_remaining = sprintf( '%d %s %d %s Remaining', $hours, _n( 'Hr', 'Hrs', $hours, 'custom-cigar-auction' ), $minutes, _n( 'Min', 'Mins', $minutes, 'custom-cigar-auction' ) );
                    } else {
                        $seconds = $diff % MINUTE_IN_SECONDS;
                        $time_remaining = sprintf( '%d %s %d %s Remaining', $minutes, _n( 'Min', 'Mins', $minutes, 'custom-cigar-auction' ), $seconds, _n( 'Sec', 'Secs', $seconds, 'custom-cigar-auction' ) );
                    }
                } else {
                    $time_remaining = __( 'Auction Ended', 'custom-cigar-auction' );
                }
            }

            $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );

            $show_buy_now = false;
            $buy_now_price_value = floatval( $buy_now_price );
            if ( in_array( $selling_type, array( 'both', 'buyitnow' ), true ) && $buy_now_price_value > 0 ) {
                $current_bid_value = floatval( $current_bid );
                if ( $current_bid_value <= 0 || $current_bid_value < $buy_now_price_value ) {
                    $show_buy_now = true;
                }
            }
            ?>
            <div class="cca-grid-tile<?php echo ! $ships_to_user ? ' cca-geo-restricted' : ''; ?>">
                <div class="cca-carousel-card">
                    <div class="cca-carousel-image">
                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                            <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
                        </a>
                    </div>
                    <div class="cca-carousel-content">
                        <div class="cca-carousel-title-section">
                            <h3 class="cca-carousel-title">
                                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                                    <?php echo esc_html( get_the_title( $product_id ) ); ?>
                                </a>
                            </h3>
                        </div>
                        <div class="cca-carousel-details">
                            <div class="cca-carousel-seller">
                                <svg class="cca-carousel-seller-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                </svg>
                                <span><?php echo esc_html( $seller_name ); ?></span>
                            </div>
                            <div class="cca-carousel-stats">
                                <div class="cca-carousel-stat">
                                    <span class="cca-carousel-stat-value"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></span>
                                    <span class="cca-carousel-stat-label"><?php esc_html_e( 'CURRENT BID', 'custom-cigar-auction' ); ?></span>
                                </div>
                                <div class="cca-carousel-stat-divider"></div>
                                <div class="cca-carousel-stat">
                                    <span class="cca-carousel-stat-value"><?php echo esc_html( $bid_count ); ?></span>
                                    <span class="cca-carousel-stat-label"><?php esc_html_e( '# OF BIDS', 'custom-cigar-auction' ); ?></span>
                                </div>
                            </div>
                            <div class="cca-carousel-timer-actions">
                                <?php if ( $time_remaining ) : ?>
                                    <div class="cca-carousel-timer">
                                        <svg class="cca-carousel-clock" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span class="cca-time-remaining"
                                              data-end-timestamp="<?php echo esc_attr( $end_timestamp ); ?>"
                                              data-timezone-offset="<?php echo esc_attr( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ); ?>">
                                            <?php echo esc_html( $time_remaining ); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div class="cca-carousel-actions">
                                    <?php if ( ! $ships_to_user ) : ?>
                                        <?php CCA_Geo_Filter::render_no_ship_badge( $product_id ); ?>
                                    <?php elseif ( $can_purchase ) : ?>
                                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="cca-carousel-btn cca-carousel-btn-bid">
                                            <?php esc_html_e( 'BID', 'custom-cigar-auction' ); ?>
                                        </a>
                                        <?php if ( $show_buy_now && ! $auction_closed && $diff > 0 ) : ?>
                                            <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                                               class="cca-carousel-btn cca-carousel-btn-buy ajax_add_to_cart add_to_cart_button"
                                               data-product_id="<?php echo esc_attr( $product_id ); ?>"
                                               data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                                               data-quantity="1">
                                                <?php esc_html_e( 'BUY NOW', 'custom-cigar-auction' ); ?>
                                            </a>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="cca-carousel-btn cca-carousel-btn-view">
                                            <?php esc_html_e( 'VIEW', 'custom-cigar-auction' ); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        endwhile;

        $html = ob_get_clean();

        $total_pages = $auction_query->max_num_pages;
        $has_more = $page < $total_pages;

        wp_reset_postdata();

        wp_send_json_success( array(
            'html'     => $html,
            'has_more' => $has_more,
        ) );
    }

    /**
     * AJAX handler for loading more in-stock cigar rows
     */
    public function ajax_load_more_instock() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'cca_instock_nonce' ) ) {
            wp_send_json_error( 'Invalid nonce' );
        }

        $page      = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
        $per_page  = isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : 50;
        $orderby   = isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : 'title';

        // Validate orderby
        $allowed_orderby = array( 'title', 'price', 'price-desc', 'date' );
        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'title';
        }

        // Handle filters
        $selected_brands = array();
        if ( isset( $_POST['brands'] ) && ! empty( $_POST['brands'] ) ) {
            $selected_brands = array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['brands'] ) ) ) );
            $selected_brands = array_filter( $selected_brands );
        }

        $selected_min_price = isset( $_POST['min_price'] ) && '' !== $_POST['min_price'] ? floatval( $_POST['min_price'] ) : '';
        $selected_max_price = isset( $_POST['max_price'] ) && '' !== $_POST['max_price'] ? floatval( $_POST['max_price'] ) : '';

        // Build tax query
        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => 'cigars',
            ),
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
                'operator' => 'NOT IN',
            ),
        );

        if ( ! empty( $selected_brands ) ) {
            $tax_query[] = array(
                'taxonomy' => 'product_brand',
                'field'    => 'term_id',
                'terms'    => $selected_brands,
                'operator' => 'IN',
            );
        }

        // Query products
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'post_status'    => 'publish',
            'tax_query'      => $tax_query,
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => '_stock_status',
                    'value'   => 'instock',
                    'compare' => '=',
                ),
            ),
        );

        // Add price range filter
        if ( '' !== $selected_min_price ) {
            $args['meta_query'][] = array(
                'key'     => '_price',
                'value'   => $selected_min_price,
                'compare' => '>=',
                'type'    => 'NUMERIC',
            );
        }
        if ( '' !== $selected_max_price ) {
            $args['meta_query'][] = array(
                'key'     => '_price',
                'value'   => $selected_max_price,
                'compare' => '<=',
                'type'    => 'NUMERIC',
            );
        }

        // Set sorting
        switch ( $orderby ) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'title':
            default:
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
        }

        $products_query = new WP_Query( $args );

        if ( ! $products_query->have_posts() ) {
            wp_send_json_success( array(
                'html'     => '',
                'has_more' => false,
            ) );
        }

        ob_start();

        while ( $products_query->have_posts() ) :
            $products_query->the_post();
            $product_id = get_the_ID();
            $product    = wc_get_product( $product_id );

            if ( ! $product ) {
                continue;
            }

            // Get product brand
            $product_brands = get_the_terms( $product_id, 'product_brand' );
            $brand_name = '';
            if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                $brand_name = $product_brands[0]->name;
            }

            // Get vitola
            $vitola = $product->get_attribute( 'vitola' );
            if ( empty( $vitola ) ) {
                $vitola = get_post_meta( $product_id, '_cca_vitola', true );
            }

            // Get packaging
            $format = $product->get_attribute( 'packaging' );
            if ( empty( $format ) ) {
                $format = get_post_meta( $product_id, '_cca_packaging', true );
            }

            // Get cigar year
            $cigar_year = $product->get_attribute( 'cigar_year' );
            if ( empty( $cigar_year ) ) {
                $cigar_year = $product->get_attribute( 'year' );
            }
            if ( empty( $cigar_year ) ) {
                $cigar_year = get_post_meta( $product_id, '_cca_year', true );
            }

            // Get seller information
            $seller_id   = get_post_field( 'post_author', $product_id );
            $seller_info = get_userdata( $seller_id );
            $seller_name = $seller_info ? $seller_info->display_name : '';

            if ( function_exists( 'dokan_get_store_info' ) ) {
                $store_info  = dokan_get_store_info( $seller_id );
                $seller_name = ! empty( $store_info['store_name'] ) ? $store_info['store_name'] : $seller_name;
            }

            $current_price = $product->get_price();

            // Geo-filter check
            $ships_to_user = CCA_Geo_Filter::product_ships_to_user( $product_id );
            $row_class     = 'cca-product-row' . ( ! $ships_to_user ? ' cca-geo-restricted' : '' );
            ?>
            <tr class="<?php echo esc_attr( $row_class ); ?>">
                <td class="cca-col-brand">
                    <?php echo esc_html( $brand_name ); ?>
                </td>
                <td class="cca-col-vitola">
                    <?php echo esc_html( $vitola ); ?>
                </td>
                <td class="cca-col-packaging">
                    <?php echo esc_html( $format ); ?>
                </td>
                <td class="cca-col-year">
                    <?php echo esc_html( $cigar_year ); ?>
                </td>
                <td class="cca-col-seller">
                    <?php echo esc_html( $seller_name ); ?>
                </td>
                <td class="cca-col-price">
                    <?php echo wp_kses_post( wc_price( $current_price ) ); ?>
                </td>
                <td class="cca-col-action">
                    <?php if ( $ships_to_user ) : ?>
                        <button type="button"
                           class="cca-btn-cart"
                           data-product_id="<?php echo esc_attr( $product_id ); ?>"
                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                           data-quantity="1">
                            <?php esc_html_e( 'ADD TO CART', 'custom-cigar-auction' ); ?>
                        </button>
                    <?php else : ?>
                        <?php CCA_Geo_Filter::render_no_ship_badge( $product_id ); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
        endwhile;

        $html = ob_get_clean();

        $total_pages = $products_query->max_num_pages;
        $has_more = $page < $total_pages;

        wp_reset_postdata();

        wp_send_json_success( array(
            'html'     => $html,
            'has_more' => $has_more,
        ) );
    }

    /**
     * Output the shared "membership required" modal + its one-time CSS/JS.
     *
     * Shown to logged-out visitors and logged-in users without the
     * md_can_buy_now permission when they try to add an instock product to
     * cart. A static guard makes repeat calls no-ops so a single page with
     * both [cca_instock_carousel] and [cca_instock_cigars] only emits once.
     */
    private function render_membership_modal() {
        static $emitted = false;
        if ( $emitted ) {
            return;
        }
        $emitted = true;

        $upgrade_url = apply_filters( 'cca_membership_upgrade_url', home_url( '/membership' ) );
        ?>
        <div class="cca-membership-modal" data-cca-membership-modal hidden aria-hidden="true">
            <div class="cca-membership-modal-backdrop" data-cca-modal-dismiss></div>
            <div class="cca-membership-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="cca-membership-modal-title">
                <button type="button"
                        class="cca-membership-modal-close"
                        data-cca-modal-dismiss
                        aria-label="<?php esc_attr_e( 'Close', 'custom-cigar-auction' ); ?>">
                    &times;
                </button>
                <h3 id="cca-membership-modal-title" class="cca-membership-modal-title">
                    <?php esc_html_e( 'Members Only', 'custom-cigar-auction' ); ?>
                </h3>
                <p class="cca-membership-modal-text">
                    <?php esc_html_e( 'Please purchase a membership to buy a product.', 'custom-cigar-auction' ); ?>
                </p>
                <div class="cca-membership-modal-actions">
                    <a href="<?php echo esc_url( $upgrade_url ); ?>" class="cca-membership-modal-btn cca-membership-modal-btn-primary">
                        <?php esc_html_e( 'Become a Member', 'custom-cigar-auction' ); ?>
                    </a>
                    <button type="button" class="cca-membership-modal-btn cca-membership-modal-btn-secondary" data-cca-modal-dismiss>
                        <?php esc_html_e( 'Close', 'custom-cigar-auction' ); ?>
                    </button>
                </div>
            </div>
        </div>

        <style>
            .cca-membership-modal[hidden] { display: none !important; }
            .cca-membership-modal {
                position: fixed; inset: 0; z-index: 100000;
                display: flex; align-items: center; justify-content: center;
                padding: 20px; box-sizing: border-box;
            }
            .cca-membership-modal-backdrop {
                position: absolute; inset: 0;
                background: rgba(9, 7, 8, 0.55);
                cursor: pointer;
            }
            .cca-membership-modal-dialog {
                position: relative; z-index: 1;
                width: 100%; max-width: 440px;
                background: #fffdfc;
                padding: 44px 36px 32px;
                box-sizing: border-box;
                text-align: center;
                box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
                font-family: 'Gros Ventre', 'Gros Venture', sans-serif;
                color: #090708;
            }
            .cca-membership-modal-close {
                position: absolute; top: 10px; right: 14px;
                background: transparent; border: 0;
                font-size: 28px; line-height: 1;
                color: #090708; cursor: pointer;
                padding: 4px 8px;
            }
            .cca-membership-modal-close:hover { color: #094a2d; }
            .cca-membership-modal-title {
                margin: 0 0 12px;
                font-family: 'Gros Ventre', 'Gros Venture', sans-serif;
                font-weight: 400;
                font-size: 18px;
                letter-spacing: 0.2em;
                text-transform: uppercase;
                color: #090708;
            }
            .cca-membership-modal-text {
                margin: 0 0 24px;
                font-family: 'Gros Ventre', 'Gros Venture', sans-serif;
                font-weight: 300;
                font-size: 13px;
                line-height: 20px;
                letter-spacing: 0.04em;
                color: #090708;
            }
            .cca-membership-modal-actions {
                display: flex; flex-direction: column; gap: 10px;
                align-items: stretch;
            }
            .cca-membership-modal-btn {
                display: inline-flex; align-items: center; justify-content: center;
                height: 40px; padding: 10px 16px;
                font-family: 'Gros Ventre', 'Gros Venture', sans-serif !important;
                font-size: 9px !important; font-weight: 400 !important;
                letter-spacing: 0.2em !important; line-height: 1 !important;
                text-transform: uppercase;
                text-decoration: none;
                border: 0; cursor: pointer;
                transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            }
            .cca-membership-modal-btn-primary {
                background: #0b4a2d; color: #fffdfc !important;
            }
            .cca-membership-modal-btn-primary:hover {
                background: #063a22; color: #fffdfc !important;
            }
            .cca-membership-modal-btn-secondary {
                background: transparent; color: #090708;
                border: 1px solid #b2adaa;
            }
            .cca-membership-modal-btn-secondary:hover {
                border-color: #090708;
            }
        </style>

        <script>
        (function () {
            if (window.__ccaMembershipModalInit) return;
            window.__ccaMembershipModalInit = true;

            function getModal() {
                return document.querySelector('[data-cca-membership-modal]');
            }

            function openModal() {
                var m = getModal();
                if (!m) return;
                m.hidden = false;
                m.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }

            function closeModal() {
                var m = getModal();
                if (!m) return;
                m.hidden = true;
                m.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            document.addEventListener('click', function (e) {
                var trigger = e.target.closest && e.target.closest('[data-cca-members-only]');
                if (trigger) {
                    e.preventDefault();
                    e.stopPropagation();
                    openModal();
                    return;
                }
                var dismiss = e.target.closest && e.target.closest('[data-cca-modal-dismiss]');
                if (dismiss) {
                    e.preventDefault();
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
        })();
        </script>
        <?php
    }

    /**
     * ============================================================
     * ACCESSORIES ARCHIVE
     * New Figma-spec archive page. Mirrors the auction archive pattern
     * with accessory-specific bits (category tabs, no ring-gauge/length,
     * add-to-cart tiles instead of bid tiles).
     *
     * Shortcodes: cca_accessories_archive, cca_accessories_archive_search
     * ============================================================
     */

    /**
     * Sort options for the accessories archive. Single source of truth for
     * dropdown labels + orderby allow-list.
     *
     * @return array<string, string>
     */
    private function accessories_archive_sort_options() {
        return array(
            'menu_order' => __( 'Default Sorting', 'custom-cigar-auction' ),
            'date'       => __( 'Latest', 'custom-cigar-auction' ),
            'title'      => __( 'Name: A to Z', 'custom-cigar-auction' ),
            'price'      => __( 'Price: Low to High', 'custom-cigar-auction' ),
            'price-desc' => __( 'Price: High to Low', 'custom-cigar-auction' ),
        );
    }

    /**
     * Get all child terms of the Accessories parent category (ID 20).
     *
     * @return array<int>
     */
    private function get_accessory_category_ids() {
        $parent_id      = 20;
        $child_term_ids = get_terms( array(
            'taxonomy'   => 'product_cat',
            'child_of'   => $parent_id,
            'hide_empty' => false,
            'fields'     => 'ids',
        ) );
        if ( is_wp_error( $child_term_ids ) || empty( $child_term_ids ) ) {
            return array( $parent_id );
        }
        return array_merge( array( $parent_id ), array_map( 'absint', $child_term_ids ) );
    }

    /**
     * Parse/clean accessories archive params from any source.
     *
     * @param array $input Raw params.
     * @return array
     */
    private function parse_accessories_archive_params( $input ) {
        $defaults = array(
            'paged'         => 1,
            'per_page'      => 12,
            'orderby'       => 'menu_order',
            'search'        => '',
            'brands'        => array(),
            'min_price'     => '',
            'max_price'     => '',
            'accessory_cat' => 0,
        );

        $params = wp_parse_args( $input, $defaults );

        $params['paged']    = max( 1, absint( $params['paged'] ) );
        $params['per_page'] = absint( $params['per_page'] );
        if ( $params['per_page'] < 1 || $params['per_page'] > 96 ) {
            $params['per_page'] = 12;
        }

        if ( ! array_key_exists( $params['orderby'], $this->accessories_archive_sort_options() ) ) {
            $params['orderby'] = 'menu_order';
        }

        $params['search'] = sanitize_text_field( wp_unslash( $params['search'] ) );

        $raw_brands = $params['brands'];
        if ( is_string( $raw_brands ) ) {
            $raw_brands = array_filter( array_map( 'trim', explode( ',', $raw_brands ) ) );
        }
        $params['brands'] = array_values( array_filter( array_map( 'sanitize_title', (array) $raw_brands ) ) );

        $params['min_price'] = ( '' !== $params['min_price'] ) ? floatval( $params['min_price'] ) : '';
        $params['max_price'] = ( '' !== $params['max_price'] ) ? floatval( $params['max_price'] ) : '';

        $params['accessory_cat'] = absint( $params['accessory_cat'] );

        return $params;
    }

    /**
     * Build WP_Query args for an accessories archive request.
     *
     * @param array $params Output of parse_accessories_archive_params().
     * @return array WP_Query args.
     */
    private function build_accessories_archive_query_args( $params ) {
        $accessory_categories = $this->get_accessory_category_ids();

        $cat_terms = $accessory_categories;
        if ( ! empty( $params['accessory_cat'] ) && in_array( (int) $params['accessory_cat'], $accessory_categories, true ) ) {
            $cat_terms = array( (int) $params['accessory_cat'] );
        }

        $tax_query = array(
            'relation' => 'AND',
            array(
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => $cat_terms,
                'operator' => 'IN',
            ),
            array(
                'taxonomy' => 'product_type',
                'field'    => 'slug',
                'terms'    => array( 'auction' ),
                'operator' => 'NOT IN',
            ),
        );

        if ( ! empty( $params['brands'] ) ) {
            $brand_taxonomies = array_values( array_filter( array( 'product_brand', 'pa_brand' ), 'taxonomy_exists' ) );
            $per_tax_ids      = array();
            foreach ( $brand_taxonomies as $tax ) {
                $per_tax_ids[ $tax ] = array();
                $terms_in_tax = get_terms( array(
                    'taxonomy'   => $tax,
                    'hide_empty' => false,
                ) );
                if ( is_wp_error( $terms_in_tax ) ) {
                    continue;
                }
                foreach ( $terms_in_tax as $term ) {
                    if ( in_array( sanitize_title( $term->name ), $params['brands'], true ) ) {
                        $per_tax_ids[ $tax ][] = (int) $term->term_id;
                    }
                }
            }
            $per_tax_ids = array_filter( $per_tax_ids );

            if ( ! empty( $per_tax_ids ) ) {
                $brand_clause = array( 'relation' => 'OR' );
                foreach ( $per_tax_ids as $tax => $ids ) {
                    $brand_clause[] = array(
                        'taxonomy' => $tax,
                        'field'    => 'term_id',
                        'terms'    => $ids,
                        'operator' => 'IN',
                    );
                }
                $tax_query[] = $brand_clause;
            } else {
                // Brand selected but no matching terms exist in either
                // taxonomy — force an empty result set instead of ignoring.
                $tax_query[] = array(
                    'taxonomy' => $brand_taxonomies ? $brand_taxonomies[0] : 'product_brand',
                    'field'    => 'term_id',
                    'terms'    => array( 0 ),
                    'operator' => 'IN',
                );
            }
        }

        $meta_query = array( 'relation' => 'AND' );
        if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
            $min = ( '' !== $params['min_price'] ) ? floatval( $params['min_price'] ) : 0;
            $max = ( '' !== $params['max_price'] ) ? floatval( $params['max_price'] ) : PHP_FLOAT_MAX;
            $meta_query[] = array(
                'key'     => '_price',
                'value'   => array( $min, $max ),
                'type'    => 'DECIMAL',
                'compare' => 'BETWEEN',
            );
        }

        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $params['per_page'],
            'paged'          => $params['paged'],
            'tax_query'      => $tax_query,
        );
        if ( count( $meta_query ) > 1 ) {
            $args['meta_query'] = $meta_query;
        }

        switch ( $params['orderby'] ) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'date':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'title':
                $args['orderby'] = 'title';
                $args['order']   = 'ASC';
                break;
            case 'menu_order':
            default:
                $args['orderby'] = 'menu_order title';
                $args['order']   = 'ASC';
                break;
        }

        if ( ! empty( $params['search'] ) ) {
            $args['s'] = $params['search'];
        }

        return $args;
    }

    /**
     * Build the filter panel data (brands + price range) scoped to the
     * currently-selected category tab so users never see empty filters.
     *
     * @param int $selected_cat Category term ID (0 = all).
     * @return array ['brands' => WP_Term[], 'price_range' => ['min', 'max']]
     */
    private function get_accessories_archive_filter_data( $selected_cat ) {
        $accessory_categories = $this->get_accessory_category_ids();
        $cat_terms            = $accessory_categories;
        if ( ! empty( $selected_cat ) && in_array( (int) $selected_cat, $accessory_categories, true ) ) {
            $cat_terms = array( (int) $selected_cat );
        }

        $product_ids = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'tax_query'      => array(
                'relation' => 'AND',
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $cat_terms,
                    'operator' => 'IN',
                ),
                array(
                    'taxonomy' => 'product_type',
                    'field'    => 'slug',
                    'terms'    => array( 'auction' ),
                    'operator' => 'NOT IN',
                ),
            ),
        ) );

        $price_range = array( 'min' => 0, 'max' => 0 );
        if ( ! empty( $product_ids ) ) {
            global $wpdb;
            $ids_placeholder = implode( ',', array_map( 'intval', $product_ids ) );
            $row = $wpdb->get_row(
                "SELECT MIN( CAST(meta_value AS DECIMAL(10,2)) ) AS min_price,
                        MAX( CAST(meta_value AS DECIMAL(10,2)) ) AS max_price
                 FROM {$wpdb->postmeta}
                 WHERE post_id IN ({$ids_placeholder})
                   AND meta_key = '_price'
                   AND meta_value != ''
                   AND meta_value IS NOT NULL"
            );
            if ( $row ) {
                $price_range['min'] = (int) floor( floatval( $row->min_price ) );
                $price_range['max'] = (int) ceil( floatval( $row->max_price ) );
            }
        }

        $brand_map        = array(); // key => [ 'name' => string, 'slug' => string, 'count' => int ]
        $brand_taxonomies = array_values( array_filter( array( 'product_brand', 'pa_brand' ), 'taxonomy_exists' ) );
        foreach ( $product_ids as $pid ) {
            $seen_for_product = array();
            foreach ( $brand_taxonomies as $tax ) {
                $terms = get_the_terms( $pid, $tax );
                if ( ! $terms || is_wp_error( $terms ) ) {
                    continue;
                }
                foreach ( $terms as $term ) {
                    // Key by sanitized name so the same brand in different
                    // taxonomies (e.g. "St Dupont" with slugs `st-dupont` and
                    // `s-t-dupont`) collapses to a single option.
                    $key = sanitize_title( $term->name );
                    if ( '' === $key || isset( $seen_for_product[ $key ] ) ) {
                        continue;
                    }
                    $seen_for_product[ $key ] = true;
                    if ( ! isset( $brand_map[ $key ] ) ) {
                        $brand_map[ $key ] = array(
                            'name'  => $term->name,
                            'slug'  => $key,
                            'count' => 0,
                        );
                    }
                    $brand_map[ $key ]['count']++;
                }
            }
        }

        $brands = array();
        foreach ( $brand_map as $entry ) {
            $brands[] = (object) $entry;
        }
        usort( $brands, static function ( $a, $b ) {
            return strcasecmp( $a->name, $b->name );
        } );

        return array(
            'brands'      => $brands,
            'price_range' => $price_range,
        );
    }

    /**
     * Get the ordered list of category terms used for the tab strip.
     *
     * @return WP_Term[]
     */
    private function get_accessories_archive_category_tabs() {
        $parent_id = 20;
        $terms     = get_terms( array(
            'taxonomy'   => 'product_cat',
            'parent'     => $parent_id,
            'hide_empty' => true,
            'orderby'    => 'meta_value_num',
            'order'      => 'ASC',
            'meta_key'   => 'order',
        ) );
        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            // Fallback: name alphabetical.
            $terms = get_terms( array(
                'taxonomy'   => 'product_cat',
                'parent'     => $parent_id,
                'hide_empty' => true,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ) );
            if ( is_wp_error( $terms ) ) {
                return array();
            }
        }
        return $terms;
    }

    /**
     * Render a single product tile.
     *
     * @param WC_Product $product
     * @param bool       $can_purchase
     * @return string HTML.
     */
    private function render_accessories_archive_tile( $product, $can_purchase ) {
        if ( ! $product ) {
            return '';
        }
        $product_id = $product->get_id();
        $permalink  = get_permalink( $product_id );
        $title      = get_the_title( $product_id );

        // Flag the page so the Quick View drawer shell is emitted in wp_footer
        // and supporting JS/CSS are enqueued.
        if ( ! defined( 'CCA_QUICKVIEW_DRAWER_NEEDED' ) ) {
            define( 'CCA_QUICKVIEW_DRAWER_NEEDED', true );
        }
        if ( function_exists( 'cca_enqueue_quickview_assets' ) ) {
            cca_enqueue_quickview_assets();
        }

        // Brand resolution: product_brand tax → pa_brand attribute → _cca_brand meta.
        $brand_name  = '';
        $brand_terms = get_the_terms( $product_id, 'product_brand' );
        if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
            $brand_name = $brand_terms[0]->name;
        }
        if ( empty( $brand_name ) ) {
            $brand_name = $product->get_attribute( 'brand' );
        }
        if ( empty( $brand_name ) ) {
            $brand_name = get_post_meta( $product_id, '_cca_brand', true );
        }

        $image_html = '';
        if ( has_post_thumbnail( $product_id ) ) {
            $image_html = $product->get_image( 'large', array( 'loading' => 'lazy' ) );
        } elseif ( function_exists( 'wc_placeholder_img' ) ) {
            $image_html = wc_placeholder_img( 'large' );
        }

        $price_html = $product->get_price_html();

        ob_start();
        ?>
        <article class="cca-accessories-archive-tile" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <a class="cca-accessories-archive-tile-image" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
                <?php echo wp_kses_post( $image_html ); ?>
            </a>
            <div class="cca-accessories-archive-tile-content">
                <?php if ( $brand_name ) : ?>
                    <p class="cca-accessories-archive-tile-brand"><?php echo esc_html( $brand_name ); ?></p>
                <?php endif; ?>
                <h3 class="cca-accessories-archive-tile-title">
                    <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                </h3>
                <hr class="cca-accessories-archive-tile-divider" aria-hidden="true" />
                <?php if ( $price_html ) : ?>
                    <div class="cca-accessories-archive-tile-price"><?php echo wp_kses_post( $price_html ); ?></div>
                <?php endif; ?>
                <div class="cca-accessories-archive-tile-actions">
                    <?php if ( $can_purchase ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                           class="cca-accessories-archive-tile-cart ajax_add_to_cart add_to_cart_button"
                           data-product_id="<?php echo esc_attr( $product_id ); ?>"
                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                           data-quantity="1">
                            <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php else : ?>
                        <button type="button"
                                class="cca-accessories-archive-tile-cart cca-accessories-archive-cart-disabled cca-members-only-btn"
                                data-cca-members-only>
                            <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                        </button>
                    <?php endif; ?>
                    <a href="<?php echo esc_url( $permalink ); ?>"
                       class="cca-accessories-archive-tile-quickview"
                       data-cca-quickview="<?php echo esc_attr( $product->get_id() ); ?>">
                        <?php esc_html_e( 'Quick View', 'custom-cigar-auction' ); ?>
                    </a>
                </div>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }

    /**
     * Render all tiles for a WP_Query.
     *
     * @param WP_Query $query
     * @param bool     $can_purchase
     * @return string
     */
    private function render_accessories_archive_results( $query, $can_purchase ) {
        if ( ! $query || ! $query->have_posts() ) {
            return '';
        }
        $out = '';
        foreach ( $query->posts as $post ) {
            $product = wc_get_product( $post->ID );
            if ( ! $product ) {
                continue;
            }
            $out .= $this->render_accessories_archive_tile( $product, $can_purchase );
        }
        return $out;
    }

    /**
     * Render the numbered pagination control (01 02 03 … with prev/next chevrons).
     *
     * @param int $current
     * @param int $total
     * @return string
     */
    private function render_accessories_archive_pagination( $current, $total ) {
        if ( $total <= 1 ) {
            return '';
        }
        $current = max( 1, min( $current, $total ) );

        ob_start();
        ?>
        <nav class="cca-accessories-archive-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Accessories pagination', 'custom-cigar-auction' ); ?>">
            <button type="button"
                    class="cca-accessories-archive-page-arrow cca-accessories-archive-page-prev"
                    data-page="<?php echo esc_attr( max( 1, $current - 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Previous page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, 1 ); ?>>
                <svg width="12" height="22" viewBox="0 0 12 22" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="10 2 2 11 10 20"></polyline></svg>
            </button>
            <ol class="cca-accessories-archive-page-list">
                <?php foreach ( $this->accessories_archive_pagination_range( $current, $total ) as $item ) :
                    if ( 'gap' === $item ) : ?>
                        <li class="cca-accessories-archive-page-gap" aria-hidden="true">&hellip;</li>
                    <?php else :
                        $is_current = ( (int) $item === $current );
                        ?>
                        <li class="cca-accessories-archive-page-item <?php echo $is_current ? 'is-current' : ''; ?>">
                            <button type="button"
                                    class="cca-accessories-archive-page-link"
                                    data-page="<?php echo esc_attr( $item ); ?>"
                                    <?php echo $is_current ? 'aria-current="page"' : ''; ?>>
                                <?php echo esc_html( str_pad( (string) $item, 2, '0', STR_PAD_LEFT ) ); ?>
                            </button>
                        </li>
                    <?php endif;
                endforeach; ?>
            </ol>
            <button type="button"
                    class="cca-accessories-archive-page-arrow cca-accessories-archive-page-next"
                    data-page="<?php echo esc_attr( min( $total, $current + 1 ) ); ?>"
                    aria-label="<?php esc_attr_e( 'Next page', 'custom-cigar-auction' ); ?>"
                    <?php disabled( $current, $total ); ?>>
                <svg width="12" height="22" viewBox="0 0 12 22" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="2 2 10 11 2 20"></polyline></svg>
            </button>
        </nav>
        <?php
        return ob_get_clean();
    }

    /**
     * Pagination range for the accessories archive.
     *
     * Pattern: always anchor the first 5 pages, then an ellipsis, then the
     * last page. When the user navigates past page 4 we slide the middle
     * window forward so the current page stays visible between two gaps.
     *
     * @param int $current 1-based current page.
     * @param int $total   Total page count.
     * @return array<int|string>
     */
    private function accessories_archive_pagination_range( $current, $total ) {
        $total = max( 1, (int) $total );
        if ( $total <= 7 ) {
            return range( 1, $total );
        }

        $current = max( 1, min( (int) $current, $total ) );

        // Early pages: show 1..5 ... last
        if ( $current <= 4 ) {
            return array( 1, 2, 3, 4, 5, 'gap', $total );
        }

        // Late pages: show 1 ... (last-4)..last
        if ( $current >= $total - 3 ) {
            return array(
                1,
                'gap',
                $total - 4,
                $total - 3,
                $total - 2,
                $total - 1,
                $total,
            );
        }

        // Middle: 1 ... current-1, current, current+1 ... last
        return array( 1, 'gap', $current - 1, $current, $current + 1, 'gap', $total );
    }

    /**
     * Enqueue CSS/JS for the accessories archive shortcodes. Shared between
     * the main shortcode and the standalone search shortcode.
     */
    private function enqueue_accessories_archive_assets() {
        wp_enqueue_style(
            'cca-accessories-archive',
            CCA_PLUGIN_URL . 'assets/css/accessories-archive/accessories-archive.css',
            array(),
            CCA_VERSION
        );
        wp_enqueue_script(
            'cca-accessories-archive',
            CCA_PLUGIN_URL . 'assets/js/accessories-archive.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );
        wp_localize_script(
            'cca-accessories-archive',
            'ccaAccessoriesArchive',
            array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'cca_accessories_archive_nonce' ),
                'strings' => array(
                    'noResults' => __( 'No products match your filters.', 'custom-cigar-auction' ),
                    'loading'   => __( 'Loading…', 'custom-cigar-auction' ),
                ),
            )
        );
    }

    /**
     * Shortcode: the full accessories archive page.
     *
     * Usage: [cca_accessories_archive per_page="12" show_toolbar="yes" show_search="yes" show_tabs="yes"]
     *
     * @param array $atts
     * @return string
     */
    public function render_accessories_archive( $atts ) {
        $atts = shortcode_atts(
            array(
                'per_page'     => 12,
                'show_toolbar' => 'yes',
                'show_search'  => 'yes',
                'show_tabs'    => 'yes',
            ),
            $atts,
            'cca_accessories_archive'
        );

        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true;
            }
        }

        $params = $this->parse_accessories_archive_params( array_merge(
            array( 'per_page' => absint( $atts['per_page'] ) ),
            wp_unslash( $_GET )
        ) );

        $query         = new WP_Query( $this->build_accessories_archive_query_args( $params ) );
        $filter_data   = $this->get_accessories_archive_filter_data( $params['accessory_cat'] );
        $sort_options  = $this->accessories_archive_sort_options();
        $category_tabs = $this->get_accessories_archive_category_tabs();

        $this->enqueue_accessories_archive_assets();

        $tiles_html      = $this->render_accessories_archive_results( $query, $can_purchase );
        $pagination_html = $this->render_accessories_archive_pagination( $params['paged'], (int) $query->max_num_pages );
        $total_found     = (int) $query->found_posts;

        wp_reset_postdata();

        $template_args = array(
            'show_toolbar'    => ( 'no' !== $atts['show_toolbar'] ),
            'show_search'     => ( 'no' !== $atts['show_search'] ),
            'show_tabs'       => ( 'no' !== $atts['show_tabs'] ),
            'params'          => $params,
            'sort_options'    => $sort_options,
            'filter_data'     => $filter_data,
            'category_tabs'   => $category_tabs,
            'tiles_html'      => $tiles_html,
            'pagination_html' => $pagination_html,
            'total_found'     => $total_found,
            'max_pages'       => (int) $query->max_num_pages,
            'can_purchase'    => $can_purchase,
        );

        ob_start();
        Custom_Cigar_Auction::load_template( 'accessories-archive.php', $template_args );
        $html = ob_get_clean();

        if ( ! $can_purchase ) {
            $this->render_membership_modal();
        }

        return $html;
    }

    /**
     * Shortcode: standalone accessories archive search/toolbar.
     *
     * Use alongside [cca_accessories_archive show_toolbar="no"] to place the
     * toolbar and filter panel separately from the grid.
     *
     * Usage: [cca_accessories_archive_search]
     *
     * @param array $atts
     * @return string
     */
    public function render_accessories_archive_search( $atts ) {
        $this->enqueue_accessories_archive_assets();

        $params              = $this->parse_accessories_archive_params( wp_unslash( $_GET ) );
        $sort_options        = $this->accessories_archive_sort_options();
        $filter_data         = $this->get_accessories_archive_filter_data( $params['accessory_cat'] );
        $active_filter_count = count( (array) $params['brands'] );
        if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
            $active_filter_count++;
        }
        $show_search = true;

        ob_start();
        ?>
        <div class="cca-accessories-archive cca-accessories-archive-toolbar-standalone">
            <?php include CCA_PLUGIN_DIR . 'templates/partials/accessories-archive-toolbar.php'; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler for accessories archive filter/sort/search/pagination updates.
     * Returns JSON: { tiles, pagination, total, maxPages, page }.
     */
    public function ajax_accessories_archive_query() {
        check_ajax_referer( 'cca_accessories_archive_nonce', 'nonce' );

        $can_purchase = false;
        if ( is_user_logged_in() ) {
            if ( class_exists( 'MD_Permission_Manager' ) ) {
                $can_purchase = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy' );
            } else {
                $can_purchase = true;
            }
        }

        $params = $this->parse_accessories_archive_params( wp_unslash( $_POST ) );
        $query  = new WP_Query( $this->build_accessories_archive_query_args( $params ) );

        $tiles_html      = $this->render_accessories_archive_results( $query, $can_purchase );
        $pagination_html = $this->render_accessories_archive_pagination( $params['paged'], (int) $query->max_num_pages );
        $total_found     = (int) $query->found_posts;
        $max_pages       = (int) $query->max_num_pages;

        wp_reset_postdata();

        wp_send_json_success( array(
            'tiles'      => $tiles_html,
            'pagination' => $pagination_html,
            'total'      => $total_found,
            'maxPages'   => $max_pages,
            'page'       => $params['paged'],
        ) );
    }

    /**
     * AJAX: return rendered HTML for the auction Quick View drawer body.
     *
     * Expects POST: product_id (int).
     * Returns: { html: '<div class="cca-quickview-body">…</div>' }
     */
    public function ajax_quickview() {
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        if ( ! $product_id ) {
            wp_send_json_error( array( 'message' => __( 'Missing product id.', 'custom-cigar-auction' ) ), 400 );
        }
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => __( 'Auction not found.', 'custom-cigar-auction' ) ), 404 );
        }

        $permalink        = get_permalink( $product_id );
        $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
        $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );
        $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
        $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
        $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
        $bid_increment    = (float) get_post_meta( $product_id, 'woo_ua_auction_bid_increment', true );
        if ( $bid_increment <= 0 ) {
            $bid_increment = 1;
        }
        $is_auction = ! empty( $auction_end_date );

        $time_remaining  = '';
        $end_timestamp   = 0;
        $is_live         = false;
        $timezone_offset = get_option( 'gmt_offset' ) * HOUR_IN_SECONDS;

        if ( $auction_end_date && ! $auction_closed ) {
            $end_timestamp     = strtotime( $auction_end_date );
            $current_timestamp = current_time( 'timestamp' );
            $diff              = $end_timestamp - $current_timestamp;
            if ( $diff > 0 ) {
                $is_live = true;
                $days    = floor( $diff / DAY_IN_SECONDS );
                $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
                if ( $days > 0 ) {
                    $time_remaining = sprintf( '%d D %d HR REMAINING', $days, $hours );
                } elseif ( $hours > 0 ) {
                    $time_remaining = sprintf( '%d HR %d M REMAINING', $hours, $minutes );
                } else {
                    $seconds        = $diff % MINUTE_IN_SECONDS;
                    $time_remaining = sprintf( '%d M %d S REMAINING', $minutes, $seconds );
                }
            }
        }

        $display_price = $is_auction
            ? ( $current_bid ? floatval( $current_bid ) : floatval( $start_price ) )
            : (float) $product->get_price();
        $next_min_bid = $display_price + $bid_increment;
        $bid_label    = $is_auction
            ? ( $current_bid ? __( 'Current Bid', 'custom-cigar-auction' ) : __( 'Starting Bid', 'custom-cigar-auction' ) )
            : __( 'Price', 'custom-cigar-auction' );

        $image_html = $product->get_image( 'large', array( 'loading' => 'lazy' ) );
        $title      = get_the_title( $product_id );

        // Watchlist (WUA) — only for auction products; show toggled state when
        // the current user already watches it.
        $is_watching = false;
        if ( $is_auction && method_exists( $product, 'is_uwa_user_watching' ) ) {
            $is_watching = (bool) $product->is_uwa_user_watching();
        }

        // Wishlist (Woodmart) — fresh nonce for the standard wishlist endpoint;
        // existence check guards against a future Woodmart removal.
        $wishlist_added = false;
        if ( function_exists( 'YITH_WCWL' ) && method_exists( YITH_WCWL(), 'is_product_in_wishlist' ) ) {
            $wishlist_added = (bool) YITH_WCWL()->is_product_in_wishlist( $product_id );
        }

        // Header-action icon HTML — rendered alongside the body so the JS can
        // hoist it into the persistent header slot when the body lands.
        ob_start();
        if ( $is_auction && is_user_logged_in() ) {
            ?>
            <button type="button"
                    class="cca-quickview-icon-btn cca-quickview-watchlist <?php echo $is_watching ? 'is-active' : ''; ?>"
                    data-cca-quickview-watchlist
                    data-product-id="<?php echo esc_attr( $product_id ); ?>"
                    aria-pressed="<?php echo $is_watching ? 'true' : 'false'; ?>"
                    aria-label="<?php echo esc_attr( $is_watching ? __( 'Remove from watchlist', 'custom-cigar-auction' ) : __( 'Add to watchlist', 'custom-cigar-auction' ) ); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                </svg>
            </button>
            <?php
        }
        ?>
        <div class="cca-quickview-icon-btn-wrap wd-wishlist-btn cca-quickview-wishlist <?php echo $wishlist_added ? 'added' : ''; ?>">
            <a class="<?php echo $wishlist_added ? 'added' : ''; ?>"
               href="<?php echo esc_url( function_exists( 'woodmart_get_wishlist_page_url' ) ? woodmart_get_wishlist_page_url() : '#' ); ?>"
               data-key="<?php echo esc_attr( wp_create_nonce( 'woodmart-wishlist-add' ) ); ?>"
               data-product-id="<?php echo esc_attr( $product_id ); ?>"
               rel="nofollow"
               aria-label="<?php esc_attr_e( 'Add to wishlist', 'custom-cigar-auction' ); ?>"
               data-added-text="<?php esc_attr_e( 'Browse Wishlist', 'woodmart' ); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <!-- Hidden text span: Woodmart's wishlist JS calls $button.find('span').text(...)
                     to swap label state. Keeping a span here means it targets the span, not
                     the anchor body, which preserves our SVG. -->
                <span class="cca-quickview-wishlist-label" aria-hidden="true">
                    <?php esc_html_e( 'Add to wishlist', 'custom-cigar-auction' ); ?>
                </span>
            </a>
        </div>
        <?php
        $actions_html = ob_get_clean();

        ob_start();
        ?>
        <div class="cca-quickview-body" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <?php if ( $is_auction && $time_remaining ) : ?>
                <div class="cca-quickview-time">
                    <svg class="cca-quickview-clock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span class="cca-time-remaining"
                          data-end-timestamp="<?php echo esc_attr( $end_timestamp ); ?>"
                          data-timezone-offset="<?php echo esc_attr( $timezone_offset ); ?>">
                        <?php echo esc_html( $time_remaining ); ?>
                    </span>
                </div>
            <?php endif; ?>

            <h2 class="cca-quickview-title"><?php echo esc_html( $title ); ?></h2>

            <div class="cca-quickview-meta">
                <div class="cca-quickview-bid-block">
                    <span class="cca-quickview-bid-label"><?php echo esc_html( $bid_label ); ?></span>
                    <span class="cca-quickview-bid-value"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></span>
                </div>
                <?php if ( $is_auction ) : ?>
                    <span class="cca-quickview-bid-count">
                        <?php
                        /* translators: %d: number of bids */
                        printf( esc_html( _n( '(%d bid)', '(%d bids)', $bid_count, 'custom-cigar-auction' ) ), $bid_count );
                        ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="cca-quickview-image">
                <?php echo wp_kses_post( $image_html ); ?>
            </div>

            <?php if ( $is_auction && $is_live ) : ?>
                <form class="cca-quickview-bid-form" data-cca-quickview-bid-form method="post" action="<?php echo esc_url( $permalink ); ?>">
                    <label for="cca-quickview-bid-input-<?php echo esc_attr( $product_id ); ?>" class="cca-quickview-bid-form-label">
                        <?php esc_html_e( 'Add Your Bid', 'custom-cigar-auction' ); ?>
                    </label>
                    <input type="number"
                           id="cca-quickview-bid-input-<?php echo esc_attr( $product_id ); ?>"
                           class="cca-quickview-bid-input"
                           name="uwa_bid_value"
                           step="any"
                           min="<?php echo esc_attr( $next_min_bid ); ?>"
                           value="<?php echo esc_attr( $next_min_bid ); ?>"
                           placeholder="<?php echo esc_attr( wp_strip_all_tags( wc_price( $next_min_bid ) ) ); ?>"
                           required />
                    <button type="submit" class="cca-quickview-bid-submit">
                        <?php esc_html_e( 'Bid Now', 'custom-cigar-auction' ); ?>
                    </button>
                    <p class="cca-quickview-bid-helper">
                        <?php
                        /* translators: %s: minimum bid amount */
                        printf(
                            esc_html__( 'Enter more than or equal to: %s (this will set your max bid).', 'custom-cigar-auction' ),
                            wp_strip_all_tags( wc_price( $next_min_bid ) )
                        );
                        ?>
                    </p>
                    <div class="cca-quickview-bid-notice" data-cca-quickview-notice hidden></div>
                </form>
            <?php elseif ( $is_auction ) : ?>
                <p class="cca-quickview-ended"><?php esc_html_e( 'This auction has ended.', 'custom-cigar-auction' ); ?></p>
            <?php else : ?>
                <a class="cca-quickview-bid-submit cca-quickview-buy-link"
                   href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                   data-product_id="<?php echo esc_attr( $product_id ); ?>">
                    <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                </a>
            <?php endif; ?>

            <a class="cca-quickview-details-link" href="<?php echo esc_url( $permalink ); ?>">
                <?php esc_html_e( 'View All Details', 'custom-cigar-auction' ); ?>
            </a>
        </div>
        <?php
        $html = ob_get_clean();

        wp_send_json_success( array(
            'html'    => $html,
            'actions' => $actions_html,
        ) );
    }

    /**
     * Output the empty Quick View drawer shell once, late in the footer.
     * Only emitted on pages that rendered an auction tile (flag set in
     * cca_render_auction_tile).
     */
    public function render_quickview_drawer() {
        if ( ! defined( 'CCA_QUICKVIEW_DRAWER_NEEDED' ) || ! CCA_QUICKVIEW_DRAWER_NEEDED ) {
            return;
        }
        ?>
        <div class="cca-quickview-drawer" data-cca-quickview-drawer hidden aria-hidden="true">
            <div class="cca-quickview-scrim" data-cca-quickview-dismiss></div>
            <aside class="cca-quickview-panel" role="dialog" aria-modal="true" aria-labelledby="cca-quickview-title">
                <header class="cca-quickview-header">
                    <button type="button"
                            class="cca-quickview-close"
                            data-cca-quickview-dismiss
                            aria-label="<?php esc_attr_e( 'Close Quick View', 'custom-cigar-auction' ); ?>">
                        <span class="cca-quickview-close-label">/ <?php esc_html_e( 'Go Back', 'custom-cigar-auction' ); ?></span>
                    </button>
                    <div class="cca-quickview-header-actions" data-cca-quickview-actions>
                        <!-- Watchlist + wishlist buttons are injected from the AJAX response
                             so they carry product context + plugin-specific data attributes. -->
                    </div>
                </header>
                <div class="cca-quickview-content" data-cca-quickview-content>
                    <div class="cca-quickview-loading" aria-live="polite">
                        <div class="cca-quickview-spinner" aria-hidden="true"></div>
                    </div>
                </div>
            </aside>
        </div>
        <?php
    }

    /**
     * AJAX: place a bid on an auction product directly from the Quick View
     * drawer. Routes through WUA's UWA_Bid::uwa_bidplace() which is the same
     * function the single-product page hits, so all of WUA's validation
     * (proxy, reserve, bid increments, blocked users, etc.) still applies.
     *
     * Expects POST: product_id (int), bid (float).
     * Returns JSON:
     *   success: { message, html } where `html` is a re-rendered drawer body
     *   error:   { message }
     */
    public function ajax_quickview_place_bid() {
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $bid_value  = isset( $_POST['bid'] ) ? (float) $_POST['bid'] : 0;

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array(
                'message' => __( 'Please sign in to place a bid.', 'custom-cigar-auction' ),
            ), 401 );
        }
        if ( ! $product_id || $bid_value <= 0 ) {
            wp_send_json_error( array(
                'message' => __( 'Missing bid amount.', 'custom-cigar-auction' ),
            ), 400 );
        }
        if ( ! class_exists( 'UWA_Bid' ) ) {
            wp_send_json_error( array(
                'message' => __( 'Bidding is unavailable right now.', 'custom-cigar-auction' ),
            ), 500 );
        }

        // Clear any pre-existing wc_notices so the ones we capture below come
        // strictly from this bid attempt.
        if ( function_exists( 'wc_clear_notices' ) ) {
            wc_clear_notices();
        }

        $bidder = new UWA_Bid();
        $placed = $bidder->uwa_bidplace( $product_id, $bid_value );

        // WUA writes to wc_notices for both success and error paths. Capture
        // and clear them so they don't leak onto the next page-render.
        $messages = array();
        if ( function_exists( 'wc_get_notices' ) ) {
            $notices = wc_get_notices();
            foreach ( $notices as $type => $entries ) {
                foreach ( $entries as $entry ) {
                    $messages[] = array(
                        'type' => $type,
                        'text' => is_array( $entry ) && isset( $entry['notice'] ) ? $entry['notice'] : (string) $entry,
                    );
                }
            }
            wc_clear_notices();
        }

        if ( ! $placed ) {
            $error = '';
            foreach ( $messages as $m ) {
                if ( 'error' === $m['type'] && '' === $error ) {
                    $error = $m['text'];
                }
            }
            if ( '' === $error ) {
                $error = __( 'Bid was not placed. Please try again.', 'custom-cigar-auction' );
            }
            wp_send_json_error( array( 'message' => wp_strip_all_tags( $error ) ), 422 );
        }

        // Success — re-render the body so the count + new minimum reflect the
        // freshly-placed bid. Reuses the same renderer ajax_quickview uses.
        $_POST['product_id'] = $product_id; // ensure the renderer picks up the same id
        ob_start();
        $this->render_quickview_body( $product_id );
        $html = ob_get_clean();

        $success_message = '';
        foreach ( $messages as $m ) {
            if ( in_array( $m['type'], array( 'success', 'notice' ), true ) ) {
                $success_message = wp_strip_all_tags( $m['text'] );
                break;
            }
        }
        if ( '' === $success_message ) {
            $success_message = __( 'Your bid was placed successfully.', 'custom-cigar-auction' );
        }

        wp_send_json_success( array(
            'message' => $success_message,
            'html'    => $html,
        ) );
    }

    /**
     * Render the Quick View body HTML for a given product. Extracted from
     * ajax_quickview() so the bid-placement handler can re-render the body
     * after a successful bid without making a second HTTP roundtrip.
     */
    private function render_quickview_body( $product_id ) {
        $_POST['product_id'] = $product_id;
        // Reuse the existing renderer by buffering; ajax_quickview() echoes
        // via wp_send_json_success, so we trigger that and capture from the
        // notice path. Simpler: replicate just the body by calling a shared
        // builder. To keep things minimal, swap to extracting the body block.
        // (Implementation note: ajax_quickview ends with wp_send_json_success
        // which calls die(); we cannot call it here. Inline the render.)

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return;
        }
        // Hand off to ajax_quickview's logic by reflecting just the HTML
        // builder. To avoid duplicating ~80 lines, we cheat: capture from a
        // sibling call that re-uses the same code paths.
        ob_start();
        $this->ajax_quickview_print_body_only( $product_id );
        echo ob_get_clean();
    }

    /**
     * Inner builder that prints the cca-quickview-body markup for a product.
     * Identical to the rendering inside ajax_quickview() but without the
     * wp_send_json_* envelope so it's callable from other handlers.
     */
    private function ajax_quickview_print_body_only( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return;
        }
        $permalink        = get_permalink( $product_id );
        $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
        $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );
        $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
        $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
        $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
        $bid_increment    = (float) get_post_meta( $product_id, 'woo_ua_auction_bid_increment', true );
        if ( $bid_increment <= 0 ) {
            $bid_increment = 1;
        }
        $is_auction = ! empty( $auction_end_date );

        $time_remaining  = '';
        $end_timestamp   = 0;
        $is_live         = false;
        $timezone_offset = get_option( 'gmt_offset' ) * HOUR_IN_SECONDS;
        if ( $auction_end_date && ! $auction_closed ) {
            $end_timestamp     = strtotime( $auction_end_date );
            $current_timestamp = current_time( 'timestamp' );
            $diff              = $end_timestamp - $current_timestamp;
            if ( $diff > 0 ) {
                $is_live = true;
                $days    = floor( $diff / DAY_IN_SECONDS );
                $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
                if ( $days > 0 ) {
                    $time_remaining = sprintf( '%d D %d HR REMAINING', $days, $hours );
                } elseif ( $hours > 0 ) {
                    $time_remaining = sprintf( '%d HR %d M REMAINING', $hours, $minutes );
                } else {
                    $seconds        = $diff % MINUTE_IN_SECONDS;
                    $time_remaining = sprintf( '%d M %d S REMAINING', $minutes, $seconds );
                }
            }
        }

        $display_price = $is_auction
            ? ( $current_bid ? floatval( $current_bid ) : floatval( $start_price ) )
            : (float) $product->get_price();
        $next_min_bid = $display_price + $bid_increment;
        $bid_label    = $is_auction
            ? ( $current_bid ? __( 'Current Bid', 'custom-cigar-auction' ) : __( 'Starting Bid', 'custom-cigar-auction' ) )
            : __( 'Price', 'custom-cigar-auction' );
        $image_html   = $product->get_image( 'large', array( 'loading' => 'lazy' ) );
        $title        = get_the_title( $product_id );
        ?>
        <div class="cca-quickview-body" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <?php if ( $is_auction && $time_remaining ) : ?>
                <div class="cca-quickview-time">
                    <svg class="cca-quickview-clock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span class="cca-time-remaining"
                          data-end-timestamp="<?php echo esc_attr( $end_timestamp ); ?>"
                          data-timezone-offset="<?php echo esc_attr( $timezone_offset ); ?>">
                        <?php echo esc_html( $time_remaining ); ?>
                    </span>
                </div>
            <?php endif; ?>
            <h2 class="cca-quickview-title"><?php echo esc_html( $title ); ?></h2>
            <div class="cca-quickview-meta">
                <div class="cca-quickview-bid-block">
                    <span class="cca-quickview-bid-label"><?php echo esc_html( $bid_label ); ?></span>
                    <span class="cca-quickview-bid-value"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></span>
                </div>
                <?php if ( $is_auction ) : ?>
                    <span class="cca-quickview-bid-count">
                        <?php
                        /* translators: %d: number of bids */
                        printf( esc_html( _n( '(%d bid)', '(%d bids)', $bid_count, 'custom-cigar-auction' ) ), $bid_count );
                        ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="cca-quickview-image"><?php echo wp_kses_post( $image_html ); ?></div>
            <?php if ( $is_auction && $is_live ) : ?>
                <form class="cca-quickview-bid-form" data-cca-quickview-bid-form method="post" action="<?php echo esc_url( $permalink ); ?>">
                    <label for="cca-quickview-bid-input-<?php echo esc_attr( $product_id ); ?>" class="cca-quickview-bid-form-label">
                        <?php esc_html_e( 'Add Your Bid', 'custom-cigar-auction' ); ?>
                    </label>
                    <input type="number"
                           id="cca-quickview-bid-input-<?php echo esc_attr( $product_id ); ?>"
                           class="cca-quickview-bid-input"
                           name="uwa_bid_value"
                           step="any"
                           min="<?php echo esc_attr( $next_min_bid ); ?>"
                           value="<?php echo esc_attr( $next_min_bid ); ?>"
                           required />
                    <button type="submit" class="cca-quickview-bid-submit">
                        <?php esc_html_e( 'Bid Now', 'custom-cigar-auction' ); ?>
                    </button>
                    <p class="cca-quickview-bid-helper">
                        <?php
                        printf(
                            esc_html__( 'Enter more than or equal to: %s (this will set your max bid).', 'custom-cigar-auction' ),
                            wp_strip_all_tags( wc_price( $next_min_bid ) )
                        );
                        ?>
                    </p>
                    <div class="cca-quickview-bid-notice" data-cca-quickview-notice hidden></div>
                </form>
            <?php elseif ( $is_auction ) : ?>
                <p class="cca-quickview-ended"><?php esc_html_e( 'This auction has ended.', 'custom-cigar-auction' ); ?></p>
            <?php else : ?>
                <a class="cca-quickview-bid-submit cca-quickview-buy-link"
                   href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                   data-product_id="<?php echo esc_attr( $product_id ); ?>">
                    <?php esc_html_e( 'Add to Cart', 'custom-cigar-auction' ); ?>
                </a>
            <?php endif; ?>
            <a class="cca-quickview-details-link" href="<?php echo esc_url( $permalink ); ?>">
                <?php esc_html_e( 'View All Details', 'custom-cigar-auction' ); ?>
            </a>
        </div>
        <?php
    }
}
