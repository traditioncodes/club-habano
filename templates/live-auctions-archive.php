<?php
/**
 * Live Auctions Archive Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Extract template variables
$auction_query = isset( $auction_query ) ? $auction_query : null;
$columns       = isset( $columns ) ? absint( $columns ) : 4;
$per_page      = isset( $per_page ) ? absint( $per_page ) : 12;
$paged         = isset( $paged ) ? absint( $paged ) : 1;

if ( ! $auction_query || ! $auction_query->have_posts() ) {
    ?>
    <div class="cca-live-auctions-wrapper">
        <div class="cca-no-auctions">
            <p><?php esc_html_e( 'No active auctions found.', 'custom-cigar-auction' ); ?></p>
        </div>
    </div>
    <?php
    return;
}
?>

<div class="cca-live-auctions-wrapper">
    <div class="cca-auctions-grid cca-columns-<?php echo esc_attr( $columns ); ?>">
        <?php
        while ( $auction_query->have_posts() ) :
            $auction_query->the_post();
            $product_id = get_the_ID();
            $product    = wc_get_product( $product_id );

            if ( ! $product ) {
                continue;
            }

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
                // Get location from store info
                if ( ! empty( $store_info['address']['country'] ) ) {
                    $seller_location = WC()->countries->get_countries()[ $store_info['address']['country'] ] ?? $store_info['address']['country'];
                }
            }

            // Fallback to user meta for location
            if ( empty( $seller_location ) && $seller_info ) {
                $user_country = get_user_meta( $seller_id, 'billing_country', true );
                if ( $user_country ) {
                    $seller_location = WC()->countries->get_countries()[ $user_country ] ?? $user_country;
                }
            }

            // Calculate time remaining
            $time_remaining  = '';
            $end_timestamp   = 0;
            if ( $auction_end_date && ! $auction_closed ) {
                $end_timestamp     = strtotime( $auction_end_date );
                $current_timestamp = current_time( 'timestamp' ); // Use site timezone to match auction plugin
                $diff              = $end_timestamp - $current_timestamp;

                if ( $diff > 0 ) {
                    $days    = floor( $diff / DAY_IN_SECONDS );
                    $hours   = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                    $minutes = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
                    $seconds = $diff % MINUTE_IN_SECONDS;

                    // Show 2 units: Days+Hours, Hours+Minutes, or Minutes+Seconds
                    if ( $days > 0 ) {
                        $time_remaining = sprintf(
                            '%d %s %d %s remaining',
                            $days,
                            _n( 'Day', 'Days', $days, 'custom-cigar-auction' ),
                            $hours,
                            _n( 'Hour', 'Hours', $hours, 'custom-cigar-auction' )
                        );
                    } elseif ( $hours > 0 ) {
                        $time_remaining = sprintf(
                            '%d %s %d %s remaining',
                            $hours,
                            _n( 'Hour', 'Hours', $hours, 'custom-cigar-auction' ),
                            $minutes,
                            _n( 'Minute', 'Minutes', $minutes, 'custom-cigar-auction' )
                        );
                    } else {
                        $time_remaining = sprintf(
                            '%d %s %d %s remaining',
                            $minutes,
                            _n( 'Minute', 'Minutes', $minutes, 'custom-cigar-auction' ),
                            $seconds,
                            _n( 'Second', 'Seconds', $seconds, 'custom-cigar-auction' )
                        );
                    }
                } else {
                    $time_remaining = __( 'Ended', 'custom-cigar-auction' );
                }
            }

            // Determine current price display
            $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );
            $price_label   = $current_bid ? __( 'Current Bid', 'custom-cigar-auction' ) : __( 'Starting Bid', 'custom-cigar-auction' );

            ?>
            <div class="cca-auction-item">
                <div class="cca-auction-image">
                    <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                        <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                    </a>
                </div>

                <div class="cca-auction-content">
                    <h3 class="cca-auction-title">
                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                            <?php echo esc_html( get_the_title() ); ?>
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
            </div>
            <?php
        endwhile;
        ?>
    </div>

    <?php
    // Pagination
    if ( $auction_query->max_num_pages > 1 ) :
        $total_pages = $auction_query->max_num_pages;
        ?>
        <nav class="cca-pagination">
            <?php
            echo paginate_links(
                array(
                    'base'      => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
                    'format'    => '?paged=%#%',
                    'current'   => max( 1, $paged ),
                    'total'     => $total_pages,
                    'prev_text' => '&laquo; ' . __( 'Previous', 'custom-cigar-auction' ),
                    'next_text' => __( 'Next', 'custom-cigar-auction' ) . ' &raquo;',
                    'type'      => 'list',
                )
            );
            ?>
        </nav>
    <?php endif; ?>
</div>
