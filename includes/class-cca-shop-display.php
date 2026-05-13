<?php
/**
 * Shop Display Handler
 *
 * Modifies how auction products appear on WooCommerce shop/archive pages
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CCA_Shop_Display Class
 */
class CCA_Shop_Display {

    /**
     * Instance
     *
     * @var CCA_Shop_Display
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return CCA_Shop_Display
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
        // Enqueue assets on shop pages
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // Add custom class to auction product wrapper
        add_filter( 'woocommerce_post_class', array( $this, 'add_auction_class' ), 10, 2 );

        // Remove default WooCommerce elements for auction products
        add_action( 'woocommerce_before_shop_loop_item', array( $this, 'maybe_start_auction_card' ), 1 );

        // Add our custom auction content after the product image
        add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'maybe_add_auction_content' ), 99 );

        // Close auction card wrapper
        add_action( 'woocommerce_after_shop_loop_item', array( $this, 'maybe_close_auction_card' ), 99 );
    }

    /**
     * Enqueue assets on shop pages
     */
    public function enqueue_assets() {
        if ( is_shop() || is_product_category() || is_product_tag() || is_product_taxonomy() ) {
            wp_enqueue_style(
                'cca-shop-auction',
                CCA_PLUGIN_URL . 'assets/css/shop-auction.css',
                array(),
                CCA_VERSION
            );

            wp_enqueue_script(
                'cca-shop-auction',
                CCA_PLUGIN_URL . 'assets/js/live-auctions.js',
                array( 'jquery' ),
                CCA_VERSION,
                true
            );
        }
    }

    /**
     * Add custom class to auction products
     *
     * @param array $classes Product classes
     * @param WC_Product $product Product object
     * @return array Modified classes
     */
    public function add_auction_class( $classes, $product ) {
        if ( $this->is_auction_product( $product ) ) {
            $classes[] = 'cca-auction-product';
        }
        return $classes;
    }

    /**
     * Check if product is an auction
     *
     * @param WC_Product|int $product Product object or ID
     * @return bool
     */
    private function is_auction_product( $product ) {
        if ( is_numeric( $product ) ) {
            $product = wc_get_product( $product );
        }

        if ( ! $product ) {
            return false;
        }

        // Check product type
        if ( $product->get_type() === 'auction' ) {
            return true;
        }

        // Check for auction meta (fallback)
        $product_id = $product->get_id();
        $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );

        return ! empty( $auction_end_date );
    }

    /**
     * Maybe start auction card - hides default content for auction products
     */
    public function maybe_start_auction_card() {
        global $product;

        if ( ! $this->is_auction_product( $product ) ) {
            return;
        }

        // Remove default WooCommerce hooks for this product
        remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
        remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
        remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
        remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
        remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

        // Start our custom wrapper
        echo '<div class="cca-auction-card-inner">';
    }

    /**
     * Add custom auction content
     */
    public function maybe_add_auction_content() {
        global $product;

        if ( ! $this->is_auction_product( $product ) ) {
            return;
        }

        $product_id = $product->get_id();

        // Get auction meta data
        $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
        $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
        $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
        $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
        $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );

        // Get seller information
        $seller_id   = get_post_field( 'post_author', $product_id );
        $seller_info = get_userdata( $seller_id );
        $seller_name = $seller_info ? $seller_info->display_name : __( 'Unknown', 'custom-cigar-auction' );
        $seller_location = '';

        // Get store name and location if using Dokan
        if ( function_exists( 'dokan_get_store_info' ) ) {
            $store_info  = dokan_get_store_info( $seller_id );
            $seller_name = ! empty( $store_info['store_name'] ) ? $store_info['store_name'] : $seller_name;
            if ( ! empty( $store_info['address']['country'] ) ) {
                $countries = WC()->countries->get_countries();
                $seller_location = isset( $countries[ $store_info['address']['country'] ] ) ? $countries[ $store_info['address']['country'] ] : $store_info['address']['country'];
            }
        }

        // Fallback to user meta for location
        if ( empty( $seller_location ) && $seller_info ) {
            $user_country = get_user_meta( $seller_id, 'billing_country', true );
            if ( $user_country ) {
                $countries = WC()->countries->get_countries();
                $seller_location = isset( $countries[ $user_country ] ) ? $countries[ $user_country ] : $user_country;
            }
        }

        // Calculate time remaining
        $time_remaining  = '';
        $end_timestamp   = 0;
        $diff            = 0;

        if ( $auction_end_date && ! $auction_closed ) {
            $end_timestamp     = strtotime( $auction_end_date );
            $current_timestamp = current_time( 'timestamp' );
            $diff              = $end_timestamp - $current_timestamp;

            if ( $diff > 0 ) {
                $days    = floor( $diff / DAY_IN_SECONDS );
                $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
                $seconds = $diff % MINUTE_IN_SECONDS;

                if ( $days > 0 ) {
                    $time_remaining = sprintf(
                        '%d %s %d %s Remaining',
                        $days,
                        _n( 'Day', 'Days', $days, 'custom-cigar-auction' ),
                        $hours,
                        _n( 'Hr', 'Hrs', $hours, 'custom-cigar-auction' )
                    );
                } elseif ( $hours > 0 ) {
                    $time_remaining = sprintf(
                        '%d %s %d %s Remaining',
                        $hours,
                        _n( 'Hr', 'Hrs', $hours, 'custom-cigar-auction' ),
                        $minutes,
                        _n( 'Min', 'Mins', $minutes, 'custom-cigar-auction' )
                    );
                } else {
                    $time_remaining = sprintf(
                        '%d %s %d %s Remaining',
                        $minutes,
                        _n( 'Min', 'Mins', $minutes, 'custom-cigar-auction' ),
                        $seconds,
                        _n( 'Sec', 'Secs', $seconds, 'custom-cigar-auction' )
                    );
                }
            } else {
                $time_remaining = __( 'Ended', 'custom-cigar-auction' );
            }
        }

        // Determine current price display
        $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );

        ?>
        <!-- Product Image -->
        <div class="cca-auction-image">
            <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
            </a>
        </div>

        <!-- Product Content -->
        <div class="cca-auction-content">
            <h3 class="cca-auction-title">
                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                    <?php echo esc_html( get_the_title( $product_id ) ); ?>
                </a>
            </h3>

            <?php if ( $time_remaining ) : ?>
                <div class="cca-countdown-row">
                    <svg class="cca-clock-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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

            <div class="cca-auction-meta">
                <div class="cca-meta-grid">
                    <span class="cca-meta-label"><?php esc_html_e( 'Current Bid:', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-meta-value cca-price"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></span>

                    <span class="cca-meta-label"><?php esc_html_e( 'No. of Bids:', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-meta-value"><?php echo esc_html( $bid_count ); ?> <?php esc_html_e( 'Bids', 'custom-cigar-auction' ); ?></span>

                    <span class="cca-meta-label"><?php esc_html_e( 'Seller:', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-meta-value"><?php echo esc_html( $seller_name ); ?></span>

                    <span class="cca-meta-label"><?php esc_html_e( 'Location:', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-meta-value"><?php echo esc_html( $seller_location ? $seller_location : __( 'N/A', 'custom-cigar-auction' ) ); ?></span>
                </div>
            </div>

            <div class="cca-auction-actions">
                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="cca-btn cca-btn-primary">
                    <?php esc_html_e( 'Bid', 'custom-cigar-auction' ); ?>
                </a>
                <?php if ( ! $auction_closed && $diff > 0 ) : ?>
                    <a href="<?php echo esc_url( '?add-to-cart=' . $product_id ); ?>"
                       class="cca-btn cca-btn-secondary cca-add-to-cart"
                       data-product_id="<?php echo esc_attr( $product_id ); ?>">
                        <?php esc_html_e( 'Buy Now', 'custom-cigar-auction' ); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Close auction card wrapper
     */
    public function maybe_close_auction_card() {
        global $product;

        if ( ! $this->is_auction_product( $product ) ) {
            return;
        }

        echo '</div><!-- .cca-auction-card-inner -->';

        // Re-add default WooCommerce hooks for next product
        add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
        add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
        add_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
        add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
        add_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
        add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
    }
}
