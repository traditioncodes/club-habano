<?php
/**
 * Template Functions - Reusable helpers for custom loops
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get auction countdown timer HTML for a product
 *
 * @param int $product_id Product ID
 * @param bool $echo Whether to echo or return
 * @return string|void Timer HTML
 */
function cca_get_auction_timer( $product_id = null, $echo = true ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return '';
    }

    // Get auction data
    $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
    $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );

    // If no auction or auction is closed, return empty
    if ( ! $auction_end_date || $auction_closed ) {
        return '';
    }

    // Calculate time remaining
    $end_timestamp     = strtotime( $auction_end_date );
    $current_timestamp = current_time( 'timestamp' );
    $diff              = $end_timestamp - $current_timestamp;

    $time_remaining = '';

    if ( $diff > 0 ) {
        $days    = floor( $diff / DAY_IN_SECONDS );
        $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
        $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
        $seconds = $diff % MINUTE_IN_SECONDS;

        // Show 2 units: Days+Hours, Hours+Minutes, or Minutes+Seconds
        if ( $days > 0 ) {
            $time_remaining = sprintf(
                '%d %s %d %s Remaining',
                $days,
                _n( 'Day', 'Days', $days, 'custom-cigar-auction' ),
                $hours,
                _n( 'Hour', 'Hours', $hours, 'custom-cigar-auction' )
            );
        } elseif ( $hours > 0 ) {
            $time_remaining = sprintf(
                '%d %s %d %s Remaining',
                $hours,
                _n( 'Hour', 'Hours', $hours, 'custom-cigar-auction' ),
                $minutes,
                _n( 'Minute', 'Minutes', $minutes, 'custom-cigar-auction' )
            );
        } else {
            $time_remaining = sprintf(
                '%d %s %d %s Remaining',
                $minutes,
                _n( 'Minute', 'Minutes', $minutes, 'custom-cigar-auction' ),
                $seconds,
                _n( 'Second', 'Seconds', $seconds, 'custom-cigar-auction' )
            );
        }
    } else {
        $time_remaining = __( 'Ended', 'custom-cigar-auction' );
    }

    // Get timezone offset for JavaScript
    $timezone_offset = get_option( 'gmt_offset' ) * HOUR_IN_SECONDS;

    // Build HTML
    ob_start();
    ?>
    <span class="cca-time-remaining"
          data-end-timestamp="<?php echo esc_attr( $end_timestamp ); ?>"
          data-timezone-offset="<?php echo esc_attr( $timezone_offset ); ?>">
        <?php echo esc_html( $time_remaining ); ?>
    </span>
    <?php
    $html = ob_get_clean();

    if ( $echo ) {
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    } else {
        return $html;
    }
}

/**
 * Get auction current bid or starting price
 *
 * @param int $product_id Product ID
 * @param bool $echo Whether to echo or return
 * @return string|void Price HTML
 */
function cca_get_auction_price( $product_id = null, $echo = true ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return '';
    }

    $current_bid = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
    $start_price = get_post_meta( $product_id, 'woo_ua_opening_price', true );

    $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );
    $price_html    = wc_price( $display_price );

    if ( $echo ) {
        echo wp_kses_post( $price_html );
    } else {
        return $price_html;
    }
}

/**
 * Get auction bid count
 *
 * @param int $product_id Product ID
 * @param bool $echo Whether to echo or return
 * @return string|int|void Bid count
 */
function cca_get_auction_bid_count( $product_id = null, $echo = true ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return 0;
    }

    $bid_count = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );

    if ( $echo ) {
        echo esc_html( $bid_count );
    } else {
        return $bid_count;
    }
}

/**
 * Get auction seller name
 *
 * @param int $product_id Product ID
 * @param bool $echo Whether to echo or return
 * @return string|void Seller name
 */
function cca_get_auction_seller( $product_id = null, $echo = true ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return '';
    }

    $seller_id   = get_post_field( 'post_author', $product_id );
    $seller_info = get_userdata( $seller_id );
    $seller_name = $seller_info ? $seller_info->display_name : __( 'Unknown', 'custom-cigar-auction' );

    // Get store name if using Dokan
    if ( function_exists( 'dokan_get_store_info' ) ) {
        $store_info  = dokan_get_store_info( $seller_id );
        $seller_name = ! empty( $store_info['store_name'] ) ? $store_info['store_name'] : $seller_name;
    }

    if ( $echo ) {
        echo esc_html( $seller_name );
    } else {
        return $seller_name;
    }
}

/**
 * Check if product is an active auction
 *
 * @param int $product_id Product ID
 * @return bool True if active auction
 */
function cca_is_active_auction( $product_id = null ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return false;
    }

    $product = wc_get_product( $product_id );

    if ( ! $product || $product->get_type() !== 'auction' ) {
        return false;
    }

    $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );
    $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );

    if ( $auction_closed || ! $auction_end_date ) {
        return false;
    }

    $end_timestamp     = strtotime( $auction_end_date );
    $current_timestamp = current_time( 'timestamp' );

    return $end_timestamp > $current_timestamp;
}

/**
 * Display complete auction info card (timer, price, bids, seller)
 *
 * @param int $product_id Product ID
 * @param array $args Display options
 */
function cca_auction_info_card( $product_id = null, $args = array() ) {
    if ( ! $product_id ) {
        $product_id = get_the_ID();
    }

    if ( ! $product_id ) {
        return;
    }

    $defaults = array(
        'show_timer'  => true,
        'show_price'  => true,
        'show_bids'   => true,
        'show_seller' => true,
        'class'       => 'cca-auction-info',
    );

    $args = wp_parse_args( $args, $defaults );

    $current_bid = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
    $price_label = $current_bid ? __( 'Current Bid:', 'custom-cigar-auction' ) : __( 'Starting Bid:', 'custom-cigar-auction' );

    ?>
    <div class="<?php echo esc_attr( $args['class'] ); ?>">
        <?php if ( $args['show_timer'] ) : ?>
            <div class="cca-info-row cca-timer-row">
                <span class="cca-label"><?php esc_html_e( 'Time Left:', 'custom-cigar-auction' ); ?></span>
                <?php cca_get_auction_timer( $product_id ); ?>
            </div>
        <?php endif; ?>

        <?php if ( $args['show_price'] ) : ?>
            <div class="cca-info-row cca-price-row">
                <span class="cca-label"><?php echo esc_html( $price_label ); ?></span>
                <span class="cca-value cca-price"><?php cca_get_auction_price( $product_id ); ?></span>
            </div>
        <?php endif; ?>

        <?php if ( $args['show_bids'] ) : ?>
            <div class="cca-info-row cca-bids-row">
                <span class="cca-label"><?php esc_html_e( 'Bids:', 'custom-cigar-auction' ); ?></span>
                <span class="cca-value"><?php cca_get_auction_bid_count( $product_id ); ?></span>
            </div>
        <?php endif; ?>

        <?php if ( $args['show_seller'] ) : ?>
            <div class="cca-info-row cca-seller-row">
                <span class="cca-label"><?php esc_html_e( 'Seller:', 'custom-cigar-auction' ); ?></span>
                <span class="cca-value"><?php cca_get_auction_seller( $product_id ); ?></span>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Enqueue timer scripts for custom loops
 * Call this in your template if using the timer outside the shortcode
 */
function cca_enqueue_timer_assets() {
    wp_enqueue_style(
        'cca-live-auctions',
        CCA_PLUGIN_URL . 'assets/css/live-auctions.css',
        array(),
        CCA_VERSION
    );

    wp_enqueue_script(
        'cca-live-auctions',
        CCA_PLUGIN_URL . 'assets/js/live-auctions.js',
        array( 'jquery' ),
        CCA_VERSION,
        true
    );
}

/**
 * Render a single auction tile card (shared by carousel + archive).
 *
 * Outputs the polaroid-style tile markup: image with timer/live badges, title,
 * 3-column stats (Current Bid | No. of Bids | Location), and action buttons.
 *
 * @param int   $product_id Product ID.
 * @param array $args       Optional. {
 *     @type array $countries     Preloaded WC countries list (performance hint).
 *     @type bool  $check_ships   Run CCA_Geo_Filter::product_ships_to_user and
 *                                swap Bid/Buy buttons for a no-ship badge. Default true.
 *     @type bool  $can_purchase  Whether the viewer may bid/buy. When false and
 *                                $check_ships is true, a single "View" button is shown.
 *                                Default true (matches carousel behaviour).
 * }
 * @return string Tile HTML, or empty string if the product is invalid.
 */
/**
 * Register + enqueue Quick View drawer assets. Idempotent.
 */
function cca_enqueue_quickview_assets() {
    static $enqueued = false;
    if ( $enqueued ) {
        return;
    }
    $enqueued = true;

    wp_enqueue_style(
        'cca-quickview',
        CCA_PLUGIN_URL . 'assets/css/auction-archive/auction-quickview.css',
        array(),
        CCA_VERSION
    );
    wp_enqueue_script(
        'cca-quickview',
        CCA_PLUGIN_URL . 'assets/js/auction-quickview.js',
        array(),
        CCA_VERSION,
        true
    );
    wp_localize_script(
        'cca-quickview',
        'ccaQuickview',
        array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        )
    );
}

function cca_render_auction_tile( $product_id, $args = array() ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return '';
    }

    $args = wp_parse_args(
        $args,
        array(
            'countries'    => null,
            'check_ships'  => true,
            'can_purchase' => true,
        )
    );

    $countries = $args['countries'];
    if ( null === $countries && function_exists( 'WC' ) && WC()->countries ) {
        $countries = WC()->countries->get_countries();
    }

    $ships_to_user = true;
    if ( $args['check_ships'] && class_exists( 'CCA_Geo_Filter' ) ) {
        $ships_to_user = CCA_Geo_Filter::product_ships_to_user( $product_id );
    }

    $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
    $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
    $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
    $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
    $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );
    $selling_type     = get_post_meta( $product_id, 'woo_ua_auction_selling_type', true );
    $buy_now_price    = $product->get_regular_price();

    $seller_id       = get_post_field( 'post_author', $product_id );
    $seller_location = '';
    if ( function_exists( 'dokan_get_store_info' ) ) {
        $store_info = dokan_get_store_info( $seller_id );
        if ( ! empty( $store_info['address']['country'] ) ) {
            $country_code    = $store_info['address']['country'];
            $seller_location = ( is_array( $countries ) && isset( $countries[ $country_code ] ) )
                ? $countries[ $country_code ]
                : $country_code;
        }
    }

    $time_remaining = '';
    $end_timestamp  = 0;
    $diff           = 0;
    $is_live        = false;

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
                $time_remaining = sprintf( '%d D %d HR', $days, $hours );
            } elseif ( $hours > 0 ) {
                $time_remaining = sprintf( '%d HR %d M', $hours, $minutes );
            } else {
                $seconds        = $diff % MINUTE_IN_SECONDS;
                $time_remaining = sprintf( '%d M %d S', $minutes, $seconds );
            }
        } else {
            $time_remaining = __( 'Auction Ended', 'custom-cigar-auction' );
        }
    }

    $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );

    $show_buy_now        = false;
    $buy_now_price_value = floatval( $buy_now_price );
    if ( in_array( $selling_type, array( 'both', 'buyitnow' ), true ) && $buy_now_price_value > 0 ) {
        $current_bid_value = floatval( $current_bid );
        if ( $current_bid_value <= 0 || $current_bid_value < $buy_now_price_value ) {
            $show_buy_now = true;
        }
    }

    $permalink     = get_permalink( $product_id );
    $tile_classes  = 'cca-auction-grid-tile';
    if ( ! $ships_to_user ) {
        $tile_classes .= ' cca-geo-restricted';
    }
    $timezone_offset = get_option( 'gmt_offset' ) * HOUR_IN_SECONDS;

    // Flag the page so the Quick View drawer shell is emitted in wp_footer
    // and the supporting JS/CSS are enqueued.
    if ( ! defined( 'CCA_QUICKVIEW_DRAWER_NEEDED' ) ) {
        define( 'CCA_QUICKVIEW_DRAWER_NEEDED', true );
    }
    cca_enqueue_quickview_assets();

    ob_start();
    ?>
    <div class="<?php echo esc_attr( $tile_classes ); ?>">
        <div class="cca-carousel-card">
            <div class="cca-carousel-image">
                <a href="<?php echo esc_url( $permalink ); ?>">
                    <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
                </a>
                <div class="cca-carousel-badge-row">
                    <?php if ( $time_remaining ) : ?>
                        <div class="cca-carousel-timer">
                            <svg class="cca-carousel-clock" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
                    <?php if ( $is_live ) : ?>
                        <span class="cca-carousel-live-badge"><?php esc_html_e( 'Live', 'custom-cigar-auction' ); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cca-carousel-content">
                <div class="cca-carousel-title-section">
                    <h3 class="cca-carousel-title">
                        <a href="<?php echo esc_url( $permalink ); ?>">
                            <?php echo esc_html( get_the_title( $product_id ) ); ?>
                        </a>
                    </h3>
                </div>

                <div class="cca-carousel-stats">
                    <div class="cca-carousel-stat">
                        <span class="cca-carousel-stat-label"><?php esc_html_e( 'Current Bid', 'custom-cigar-auction' ); ?></span>
                        <span class="cca-carousel-stat-value"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></span>
                    </div>
                    <div class="cca-carousel-stat-divider"></div>
                    <div class="cca-carousel-stat">
                        <span class="cca-carousel-stat-label"><?php esc_html_e( 'No. of Bids', 'custom-cigar-auction' ); ?></span>
                        <span class="cca-carousel-stat-value"><?php echo esc_html( $bid_count ); ?></span>
                    </div>
                    <div class="cca-carousel-stat-divider"></div>
                    <div class="cca-carousel-stat">
                        <span class="cca-carousel-stat-label"><?php esc_html_e( 'Location', 'custom-cigar-auction' ); ?></span>
                        <span class="cca-carousel-stat-value"><?php echo esc_html( $seller_location ? $seller_location : __( 'N/A', 'custom-cigar-auction' ) ); ?></span>
                    </div>
                </div>

                <div class="cca-carousel-actions">
                    <?php if ( ! $ships_to_user && $args['check_ships'] && class_exists( 'CCA_Geo_Filter' ) ) : ?>
                        <?php CCA_Geo_Filter::render_no_ship_badge( $product_id ); ?>
                        <a href="<?php echo esc_url( $permalink ); ?>" class="cca-carousel-btn cca-carousel-btn-quickview">
                            <?php esc_html_e( 'Quick View', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php elseif ( $args['can_purchase'] ) : ?>
                        <a href="<?php echo esc_url( $permalink ); ?>" class="cca-carousel-btn cca-carousel-btn-bid">
                            <?php esc_html_e( 'Bid Now', 'custom-cigar-auction' ); ?>
                        </a>
                        <?php if ( $show_buy_now && ! $auction_closed && $diff > 0 ) : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() ) ); ?>"
                               class="cca-carousel-btn cca-carousel-btn-buy ajax_add_to_cart add_to_cart_button"
                               data-product_id="<?php echo esc_attr( $product_id ); ?>"
                               data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                               data-quantity="1">
                                <?php esc_html_e( 'Buy Now', 'custom-cigar-auction' ); ?>
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo esc_url( $permalink ); ?>"
                           class="cca-carousel-btn cca-carousel-btn-quickview"
                           data-cca-quickview="<?php echo esc_attr( $product_id ); ?>">
                            <?php esc_html_e( 'Quick View', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $permalink ); ?>" class="cca-carousel-btn cca-carousel-btn-view">
                            <?php esc_html_e( 'View', 'custom-cigar-auction' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render a single auction list-view row (<tr>) for the archive table.
 *
 * Columns: Vitola (thumb + title), Current Bid, No. of Bid, Status,
 * Time Left, Location, Actions.
 *
 * @param int   $product_id Product ID.
 * @param array $args       Same shape as cca_render_auction_tile().
 * @return string Row HTML, or empty string if the product is invalid.
 */
function cca_render_auction_list_row( $product_id, $args = array() ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return '';
    }

    $args = wp_parse_args(
        $args,
        array(
            'countries'    => null,
            'check_ships'  => true,
            'can_purchase' => true,
        )
    );

    $countries = $args['countries'];
    if ( null === $countries && function_exists( 'WC' ) && WC()->countries ) {
        $countries = WC()->countries->get_countries();
    }

    $ships_to_user = true;
    if ( $args['check_ships'] && class_exists( 'CCA_Geo_Filter' ) ) {
        $ships_to_user = CCA_Geo_Filter::product_ships_to_user( $product_id );
    }

    $auction_end_date = get_post_meta( $product_id, 'woo_ua_auction_end_date', true );
    $current_bid      = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
    $start_price      = get_post_meta( $product_id, 'woo_ua_opening_price', true );
    $bid_count        = absint( get_post_meta( $product_id, 'woo_ua_auction_bid_count', true ) );
    $auction_closed   = get_post_meta( $product_id, 'woo_ua_auction_closed', true );

    $seller_id       = get_post_field( 'post_author', $product_id );
    $seller_location = '';
    if ( function_exists( 'dokan_get_store_info' ) ) {
        $store_info = dokan_get_store_info( $seller_id );
        if ( ! empty( $store_info['address']['country'] ) ) {
            $country_code    = $store_info['address']['country'];
            $seller_location = ( is_array( $countries ) && isset( $countries[ $country_code ] ) )
                ? $countries[ $country_code ]
                : $country_code;
        }
    }

    $time_remaining = '';
    $end_timestamp  = 0;
    $is_live        = false;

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
                $time_remaining = sprintf( '%d D %d HR', $days, $hours );
            } elseif ( $hours > 0 ) {
                $time_remaining = sprintf( '%d HR %d M', $hours, $minutes );
            } else {
                $seconds        = $diff % MINUTE_IN_SECONDS;
                $time_remaining = sprintf( '%d M %d S', $minutes, $seconds );
            }
        } else {
            $time_remaining = __( 'Ended', 'custom-cigar-auction' );
        }
    }

    $display_price   = $current_bid ? floatval( $current_bid ) : floatval( $start_price );
    $permalink       = get_permalink( $product_id );
    $timezone_offset = get_option( 'gmt_offset' ) * HOUR_IN_SECONDS;

    $status_label = $is_live ? __( 'Live', 'custom-cigar-auction' ) : __( 'Ended', 'custom-cigar-auction' );
    $status_class = $is_live ? 'is-live' : 'is-ended';

    // Split the title: first line = "<year> <brand>" (bolder), second line =
    // the remaining title (lighter). Falls back to the whole title if we can't
    // extract a brand.
    $full_title = get_the_title( $product_id );
    $brand_name = '';
    $brand_terms = get_the_terms( $product_id, 'product_brand' );
    if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
        $brand_name = $brand_terms[0]->name;
    }
    if ( empty( $brand_name ) ) {
        $brand_name = $product->get_attribute( 'brand' );
    }

    $title_primary   = '';
    $title_secondary = '';
    if ( $brand_name && false !== stripos( $full_title, $brand_name ) ) {
        // Everything up to + including the brand name goes on line 1; the rest on line 2.
        $brand_pos       = stripos( $full_title, $brand_name );
        $brand_end       = $brand_pos + strlen( $brand_name );
        $title_primary   = trim( substr( $full_title, 0, $brand_end ) );
        $title_secondary = trim( ltrim( substr( $full_title, $brand_end ), " -–—\t\n" ) );
    }
    if ( '' === $title_primary ) {
        $title_primary   = $full_title;
        $title_secondary = '';
    }

    $row_classes = 'cca-archive-list-row';
    if ( ! $ships_to_user ) {
        $row_classes .= ' cca-geo-restricted';
    }

    $currency_code = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';

    ob_start();
    ?>
    <tr class="<?php echo esc_attr( $row_classes ); ?>">
        <td class="cca-archive-list-cell cca-archive-list-vitola">
            <a class="cca-archive-list-vitola-link" href="<?php echo esc_url( $permalink ); ?>">
                <span class="cca-archive-list-thumb">
                    <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
                </span>
                <span class="cca-archive-list-title">
                    <span class="cca-archive-list-title-primary"><?php echo esc_html( $title_primary ); ?></span>
                    <?php if ( $title_secondary ) : ?>
                        <span class="cca-archive-list-title-secondary"><?php echo esc_html( $title_secondary ); ?></span>
                    <?php endif; ?>
                </span>
            </a>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-bid">
            <?php echo wp_kses_post( wc_price( $display_price ) ); ?>
            <?php if ( $currency_code ) : ?>
                <span class="cca-archive-list-currency"><?php echo esc_html( $currency_code ); ?></span>
            <?php endif; ?>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-bidcount">
            <?php echo esc_html( $bid_count ); ?>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-status">
            <span class="cca-archive-list-status-badge <?php echo esc_attr( $status_class ); ?>">
                <?php echo esc_html( $status_label ); ?>
            </span>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-time">
            <?php if ( $time_remaining ) : ?>
                <span class="cca-archive-list-time-pill">
                    <span class="cca-time-remaining"
                          data-end-timestamp="<?php echo esc_attr( $end_timestamp ); ?>"
                          data-timezone-offset="<?php echo esc_attr( $timezone_offset ); ?>">
                        <?php echo esc_html( $time_remaining ); ?>
                    </span>
                </span>
            <?php else : ?>
                <span class="cca-archive-list-time-pill is-empty">&mdash;</span>
            <?php endif; ?>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-location">
            <?php echo esc_html( $seller_location ? $seller_location : __( 'N/A', 'custom-cigar-auction' ) ); ?>
        </td>
        <td class="cca-archive-list-cell cca-archive-list-actions">
            <a class="cca-archive-list-action" href="<?php echo esc_url( $permalink ); ?>">
                <span><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></span>
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </a>
        </td>
    </tr>
    <?php
    return ob_get_clean();
}

/**
 * Render a single auction list-view CARD for mobile (Figma node 1:8221).
 *
 * Displays alongside the desktop table inside the same wrapper; CSS shows
 * the cards on viewports <=768px and hides the table at that breakpoint.
 * Layout: VITOLA (brand + edition), Packaging blurb, Box Year/Seller/Price
 * tri-column, full-width "Bid Now" CTA.
 *
 * @param int $product_id Product ID.
 * @return string Card HTML, or empty string if the product is invalid.
 */
function cca_render_auction_list_card_mobile( $product_id ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) {
        return '';
    }

    $current_bid = get_post_meta( $product_id, 'woo_ua_auction_current_bid', true );
    $start_price = get_post_meta( $product_id, 'woo_ua_opening_price', true );
    $box_year    = get_post_meta( $product_id, '_cca_year', true );
    $vitola_meta = get_post_meta( $product_id, '_cca_vitola', true );
    $packaging   = get_post_meta( $product_id, '_cca_packaging', true );

    $seller_id   = get_post_field( 'post_author', $product_id );
    $seller_name = '';
    if ( function_exists( 'dokan_get_store_info' ) ) {
        $store_info = dokan_get_store_info( $seller_id );
        if ( ! empty( $store_info['store_name'] ) ) {
            $seller_name = $store_info['store_name'];
        }
    }
    if ( empty( $seller_name ) ) {
        $author = get_userdata( $seller_id );
        if ( $author ) {
            $seller_name = $author->display_name;
        }
    }

    $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );
    $permalink     = get_permalink( $product_id );

    $brand_name  = '';
    $brand_terms = get_the_terms( $product_id, 'product_brand' );
    if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
        $brand_name = $brand_terms[0]->name;
    }
    if ( empty( $brand_name ) ) {
        $brand_name = $product->get_attribute( 'brand' );
    }

    $full_title = get_the_title( $product_id );
    if ( $vitola_meta ) {
        $secondary = $vitola_meta;
    } elseif ( $brand_name && false !== stripos( $full_title, $brand_name ) ) {
        $brand_pos = stripos( $full_title, $brand_name );
        $brand_end = $brand_pos + strlen( $brand_name );
        $secondary = trim( ltrim( substr( $full_title, $brand_end ), " -–—\t\n" ) );
    } else {
        $secondary = $full_title;
    }
    $primary = $brand_name ? $brand_name : $full_title;

    ob_start();
    ?>
    <article class="cca-archive-mcard">
        <a class="cca-archive-mcard-body" href="<?php echo esc_url( $permalink ); ?>">
            <div class="cca-archive-mcard-section">
                <p class="cca-archive-mcard-label"><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?></p>
                <p class="cca-archive-mcard-brand"><?php echo esc_html( $primary ); ?></p>
                <?php if ( $secondary ) : ?>
                    <p class="cca-archive-mcard-edition"><?php echo esc_html( $secondary ); ?></p>
                <?php endif; ?>
            </div>

            <?php if ( $packaging ) : ?>
                <div class="cca-archive-mcard-section">
                    <p class="cca-archive-mcard-label"><?php esc_html_e( 'Packaging', 'custom-cigar-auction' ); ?></p>
                    <p class="cca-archive-mcard-packaging"><?php echo esc_html( $packaging ); ?></p>
                </div>
            <?php endif; ?>

            <div class="cca-archive-mcard-meta">
                <div class="cca-archive-mcard-meta-cell">
                    <p class="cca-archive-mcard-label"><?php esc_html_e( 'Box Year', 'custom-cigar-auction' ); ?></p>
                    <p class="cca-archive-mcard-value"><?php echo $box_year ? esc_html( $box_year ) : '&mdash;'; ?></p>
                </div>
                <div class="cca-archive-mcard-meta-cell">
                    <p class="cca-archive-mcard-label"><?php esc_html_e( 'Seller', 'custom-cigar-auction' ); ?></p>
                    <p class="cca-archive-mcard-value"><?php echo $seller_name ? esc_html( $seller_name ) : '&mdash;'; ?></p>
                </div>
                <div class="cca-archive-mcard-meta-cell">
                    <p class="cca-archive-mcard-label"><?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?></p>
                    <p class="cca-archive-mcard-value cca-archive-mcard-price"><?php echo wp_kses_post( wc_price( $display_price ) ); ?></p>
                </div>
            </div>
        </a>
        <a class="cca-archive-mcard-cta" href="<?php echo esc_url( $permalink ); ?>">
            <?php esc_html_e( 'Bid Now', 'custom-cigar-auction' ); ?>
        </a>
    </article>
    <?php
    return ob_get_clean();
}
