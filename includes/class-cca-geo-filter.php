<?php
/**
 * Geo-Filter — Restrict product purchases by buyer's country.
 *
 * Products remain visible but show a "Does not ship to your country" badge
 * and have purchase/bid buttons disabled when the seller's delivery
 * preferences exclude the buyer's billing country.
 *
 * @package CustomCigarAuction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_Geo_Filter {

    private static $instance = null;

    /** @var array Runtime cache: "productId_userId" => bool */
    private static $cache = array();

    /** EU-27 member state ISO codes. */
    const EU_COUNTRIES = array(
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
        'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
        'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    );

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        // Server-side: block add-to-cart for restricted products.
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'block_add_to_cart' ), 20, 2 );

        // Server-side: block ALL auction bid AJAX endpoints.
        add_action( 'wp_ajax_uwa_ajax_placed_bid', array( $this, 'block_bid_ajax' ), 2 );
        add_action( 'wp_ajax_uwa_auction_ajax_add_bid', array( $this, 'block_bid_ajax' ), 1 );
        add_action( 'wp_ajax_nopriv_uwa_auction_ajax_add_bid', array( $this, 'block_bid_ajax' ), 1 );

        // Server-side: re-validate at checkout (catches country changes, stale carts).
        add_action( 'woocommerce_checkout_process', array( $this, 'block_checkout' ) );

        // Server-side: block WooCommerce Store API add-to-cart.
        add_action( 'woocommerce_store_api_validate_add_to_cart', array( $this, 'block_store_api_add_to_cart' ), 10, 2 );

        // Single product page: show notice and hide purchase UI.
        add_action( 'woocommerce_before_single_product', array( $this, 'single_product_restriction' ), 5 );

        // Hide auction bid form specifically (same hook the permission check uses).
        add_action( 'ultimate_woocommerce_auction_before_bid_form', array( $this, 'hide_bid_form_geo' ), 6 );

        // Enqueue CSS.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    // ------------------------------------------------------------------
    // Core logic
    // ------------------------------------------------------------------

    /**
     * Check whether a product ships to a given user.
     *
     * @param int      $product_id Product ID.
     * @param int|null $user_id    User ID (defaults to current user).
     * @return bool True if the product ships to the user, false otherwise.
     */
    public static function product_ships_to_user( $product_id, $user_id = null ) {
        if ( null === $user_id ) {
            $user_id = get_current_user_id();
        }

        // Guests and users without a country — no restriction.
        if ( 0 === $user_id ) {
            return true;
        }

        $cache_key = "{$product_id}_{$user_id}";
        if ( isset( self::$cache[ $cache_key ] ) ) {
            return self::$cache[ $cache_key ];
        }

        $buyer_country = self::get_buyer_country( $user_id );
        if ( empty( $buyer_country ) ) {
            self::$cache[ $cache_key ] = true;
            return true;
        }

        $preference = get_post_meta( $product_id, '_cca_delivery_preference', true );

        // Default / empty / worldwide — ships everywhere.
        if ( empty( $preference ) || 'worldwide' === $preference ) {
            self::$cache[ $cache_key ] = true;
            return true;
        }

        $result = true;

        switch ( $preference ) {
            case 'eu_only':
                $result = in_array( $buyer_country, self::EU_COUNTRIES, true );
                break;

            case 'allowed':
                $countries = get_post_meta( $product_id, '_cca_delivery_countries', true );
                if ( ! is_array( $countries ) ) {
                    $countries = array();
                }
                $result = in_array( $buyer_country, $countries, true );
                break;

            case 'not_allowed':
                $countries = get_post_meta( $product_id, '_cca_delivery_countries', true );
                if ( ! is_array( $countries ) ) {
                    $countries = array();
                }
                $result = ! in_array( $buyer_country, $countries, true );
                break;
        }

        self::$cache[ $cache_key ] = $result;
        return $result;
    }

    /**
     * Get the buyer's billing country code.
     *
     * @param int|null $user_id User ID (defaults to current user).
     * @return string ISO 2-letter country code or empty string.
     */
    public static function get_buyer_country( $user_id = null ) {
        if ( null === $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( 0 === $user_id ) {
            return '';
        }
        return get_user_meta( $user_id, 'billing_country', true );
    }

    // ------------------------------------------------------------------
    // Template helpers
    // ------------------------------------------------------------------

    /**
     * Output a "Does not ship to your country" badge if restricted.
     *
     * Call this inside product loops (grid tiles, table rows, etc.).
     *
     * @param int $product_id Product ID.
     */
    public static function render_no_ship_badge( $product_id ) {
        if ( self::product_ships_to_user( $product_id ) ) {
            return;
        }
        echo '<span class="cca-no-ship-badge">' . esc_html__( 'Does not ship to your country', 'custom-cigar-auction' ) . '</span>';
    }

    // ------------------------------------------------------------------
    // Server-side enforcement
    // ------------------------------------------------------------------

    /**
     * Block add-to-cart if product doesn't ship to buyer.
     */
    public function block_add_to_cart( $passed, $product_id ) {
        if ( ! $passed ) {
            return $passed;
        }

        if ( ! self::product_ships_to_user( $product_id ) ) {
            wc_add_notice(
                __( 'This product does not ship to your country.', 'custom-cigar-auction' ),
                'error'
            );
            return false;
        }

        return $passed;
    }

    /**
     * Block auction bid AJAX if product doesn't ship to buyer.
     *
     * The auction plugin uses two different POST field names for the product ID:
     *   - "product_id"    → uwa_auction_ajax_add_bid endpoint
     *   - "uwa_place_bid" → uwa_ajax_placed_bid endpoint (native bid form)
     */
    public function block_bid_ajax() {
        $product_id = 0;
        if ( ! empty( $_POST['product_id'] ) ) {
            $product_id = absint( $_POST['product_id'] );
        } elseif ( ! empty( $_POST['uwa_place_bid'] ) ) {
            $product_id = absint( $_POST['uwa_place_bid'] );
        }

        if ( ! $product_id ) {
            wp_send_json_error( array(
                'message' => __( 'Invalid product.', 'custom-cigar-auction' ),
            ) );
        }

        if ( ! self::product_ships_to_user( $product_id ) ) {
            wp_send_json_error( array(
                'message' => __( 'This product does not ship to your country.', 'custom-cigar-auction' ),
            ) );
        }
    }

    /**
     * Block checkout if any cart item doesn't ship to buyer.
     *
     * Re-validates every item at checkout time so country changes or
     * stale carts can't slip through.
     */
    public function block_checkout() {
        if ( ! is_user_logged_in() || ! WC()->cart ) {
            return;
        }

        foreach ( WC()->cart->get_cart() as $cart_item ) {
            $product_id = $cart_item['product_id'];
            if ( ! self::product_ships_to_user( $product_id ) ) {
                $product_name = get_the_title( $product_id );
                wc_add_notice(
                    sprintf(
                        /* translators: %s: product name */
                        __( '"%s" does not ship to your country and cannot be purchased.', 'custom-cigar-auction' ),
                        $product_name
                    ),
                    'error'
                );
            }
        }
    }

    /**
     * Block add-to-cart via the WooCommerce Store API (block checkout, headless).
     *
     * @param \WC_Product $product Product being added.
     * @param array       $request Request params.
     */
    public function block_store_api_add_to_cart( $product, $request ) {
        if ( ! self::product_ships_to_user( $product->get_id() ) ) {
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
                'woocommerce_rest_product_not_purchasable',
                __( 'This product does not ship to your country.', 'custom-cigar-auction' ),
                403
            );
        }
    }

    /**
     * On single product pages, show a notice and hide purchase UI if restricted.
     */
    public function single_product_restriction() {
        global $product;
        if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
            return;
        }

        if ( self::product_ships_to_user( $product->get_id() ) ) {
            return;
        }

        // Output notice.
        echo '<div class="cca-no-ship-notice woocommerce-info">';
        echo '<i class="fas fa-map-marker-alt"></i> ';
        echo esc_html__( 'This product does not ship to your country.', 'custom-cigar-auction' );
        echo '</div>';

        // Hide ALL purchase UI via inline CSS.
        ?>
        <style>
            .single_add_to_cart_button,
            .uwa_auction_form,
            .uwa-direct-bid,
            .uwa-custom-bid,
            .uwa-bid-area,
            form.buy-now,
            form.cart .quantity,
            form.cart button[type="submit"],
            .uwa_auction_product_ajax_change,
            .uwa-buy-now-section,
            .cca-quick-bid {
                display: none !important;
            }
        </style>
        <?php
    }

    /**
     * Hide auction bid form on the bid form hook (fires inside the auction template).
     */
    public function hide_bid_form_geo() {
        if ( ! is_user_logged_in() ) {
            return;
        }

        global $product;
        $product_id = 0;
        if ( $product && is_a( $product, 'WC_Product' ) ) {
            $product_id = $product->get_id();
        } elseif ( get_the_ID() ) {
            $product_id = get_the_ID();
        }

        if ( ! $product_id || self::product_ships_to_user( $product_id ) ) {
            return;
        }

        echo '<style>
            .uwa_auction_form,
            .uwa-direct-bid,
            .uwa-custom-bid,
            .uwa-bid-area,
            form.buy-now,
            .single_add_to_cart_button,
            .uwa_auction_product_ajax_change,
            .uwa-buy-now-section,
            .cca-quick-bid {
                display: none !important;
            }
        </style>';
        echo '<div class="cca-no-ship-notice woocommerce-info" style="margin: 15px 0;">';
        echo '<i class="fas fa-map-marker-alt"></i> ';
        echo esc_html__( 'This product does not ship to your country.', 'custom-cigar-auction' );
        echo '</div>';
    }

    // ------------------------------------------------------------------
    // Assets
    // ------------------------------------------------------------------

    public function enqueue_assets() {
        // Load on all frontend pages — the CSS is minimal and shortcodes
        // can appear on any page.
        if ( ! is_admin() ) {
            wp_enqueue_style(
                'cca-geo-filter',
                CCA_PLUGIN_URL . 'assets/css/geo-filter.css',
                array(),
                CCA_VERSION
            );
        }
    }
}
