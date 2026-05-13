<?php
/**
 * Data helpers for the My Account dashboard and watchlist views.
 *
 * Reads UWA's storage directly:
 *   - Watchlist : post meta `woo_ua_auction_watch` (one row per watcher).
 *   - Bid log   : `{$wpdb->prefix}woo_ua_auction_log` (auction_id, userid, bid, date).
 *
 * Each public method returns rows shaped for the templates in
 * templates/my-account/* — no further formatting needed at the call site.
 *
 * @package CustomCigarAuction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_My_Account_Data {

    /**
     * Auctions the user is watching, newest first.
     *
     * @param int $user_id
     * @param int $limit   0 = no limit.
     * @return array<int, array> Rows with name, url, thumb, highest_bid, lowest_bid, status, time.
     */
    public static function get_user_watchlist( $user_id, $limit = 0 ) {
        $user_id = (int) $user_id;
        if ( $user_id <= 0 ) {
            return array();
        }

        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $limit > 0 ? $limit : -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'meta_query'     => array(
                array(
                    'key'     => 'woo_ua_auction_watch',
                    'value'   => $user_id,
                    'compare' => '=',
                ),
            ),
        );

        $product_ids = get_posts( $args );
        $rows        = array();

        foreach ( $product_ids as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product || ! method_exists( $product, 'get_uwa_auction_current_bid' ) ) {
                continue;
            }
            $rows[] = self::format_auction_row( $product );
        }

        return $rows;
    }

    /**
     * Auctions the user has bid on, with their highest bid per auction.
     * Newest bid first. By default returns only auctions that are still live.
     *
     * @param int  $user_id
     * @param int  $limit
     * @param bool $live_only
     * @return array<int, array> Rows with name, url, thumb, current_bid, your_bid, status, time.
     */
    public static function get_user_active_bids( $user_id, $limit = 0, $live_only = true ) {
        global $wpdb;

        $user_id = (int) $user_id;
        if ( $user_id <= 0 ) {
            return array();
        }

        $table = $wpdb->prefix . 'woo_ua_auction_log';
        $sql   = $wpdb->prepare(
            "SELECT auction_id, MAX(bid) AS user_bid, MAX(date) AS last_date
             FROM {$table}
             WHERE userid = %d
             GROUP BY auction_id
             ORDER BY last_date DESC",
            $user_id
        );

        $results = $wpdb->get_results( $sql );
        if ( empty( $results ) ) {
            return array();
        }

        $rows = array();
        foreach ( $results as $r ) {
            $product = wc_get_product( (int) $r->auction_id );
            if ( ! $product || ! method_exists( $product, 'get_uwa_auction_current_bid' ) ) {
                continue;
            }
            if ( $live_only && method_exists( $product, 'is_uwa_expired' ) && $product->is_uwa_expired() ) {
                continue;
            }

            $row             = self::format_auction_row( $product );
            $row['your_bid']    = wp_strip_all_tags( wc_price( (float) $r->user_bid ) );
            $row['current_bid'] = $row['highest_bid'];

            // Out-bid vs winning state.
            $top_bidder = method_exists( $product, 'get_uwa_auction_max_current_bider' )
                ? (int) $product->get_uwa_auction_max_current_bider()
                : 0;

            if ( $top_bidder && $top_bidder !== $user_id ) {
                $row['status'] = array( 'label' => __( 'Out Bid', 'custom-cigar-auction' ), 'class' => 'rust' );
            } elseif ( $top_bidder === $user_id ) {
                $row['status'] = array( 'label' => __( 'Winning', 'custom-cigar-auction' ), 'class' => 'green' );
            }

            $rows[] = $row;

            if ( $limit > 0 && count( $rows ) >= $limit ) {
                break;
            }
        }

        return $rows;
    }

    /**
     * WooCommerce orders for the user, newest first.
     *
     * @param int $user_id
     * @param int $limit   0 = no limit.
     * @return array<int, array> Rows with id, order_number, name, thumb, url, price, qty, total, status.
     */
    public static function get_user_orders( $user_id, $limit = 0 ) {
        $user_id = (int) $user_id;
        if ( $user_id <= 0 || ! function_exists( 'wc_get_orders' ) ) {
            return array();
        }

        $orders = wc_get_orders( array(
            'customer_id' => $user_id,
            'limit'       => $limit > 0 ? $limit : -1,
            'orderby'     => 'date',
            'order'       => 'DESC',
            'type'        => 'shop_order',
        ) );

        $rows = array();
        foreach ( $orders as $order ) {
            if ( ! $order instanceof WC_Order ) {
                continue;
            }

            $items = $order->get_items();
            $first = $items ? reset( $items ) : null;

            $name      = '';
            $thumb     = '';
            $unit_html = '';
            $qty_total = 0;

            foreach ( $items as $item ) {
                $qty_total += (int) $item->get_quantity();
            }

            if ( $first instanceof WC_Order_Item_Product ) {
                $product = $first->get_product();
                $name    = $first->get_name();
                if ( $product ) {
                    $thumb_id = $product->get_image_id();
                    if ( $thumb_id ) {
                        $thumb = wp_get_attachment_image_url( $thumb_id, 'thumbnail' );
                    }
                }
                $unit_price = (float) $first->get_subtotal() / max( 1, (int) $first->get_quantity() );
                $unit_html  = wp_strip_all_tags( wc_price( $unit_price, array( 'currency' => $order->get_currency() ) ) );
            }

            $rows[] = array(
                'id'           => $order->get_id(),
                'order_number' => $order->get_order_number(),
                'name'         => $name,
                'thumb'        => $thumb ? $thumb : '',
                'url'          => $order->get_view_order_url(),
                'price'        => $unit_html,
                'qty'          => sprintf( '%02d', $qty_total ),
                'total'        => wp_strip_all_tags( $order->get_formatted_order_total() ),
                'status'       => self::format_order_status( $order->get_status() ),
            );
        }

        return $rows;
    }

    /**
     * Items the vendor has sold — one row per line item belonging to this
     * seller. Sourced from Dokan's seller-orders API; falls back to a
     * post_author scan if Dokan isn't available.
     *
     * @param int $user_id  Seller (vendor) user ID.
     * @param int $limit    Max line-item rows; 0 = no limit.
     * @return array<int, array>
     */
    public static function get_user_sold_items( $user_id, $limit = 0 ) {
        $user_id = (int) $user_id;
        if ( $user_id <= 0 || ! function_exists( 'wc_get_orders' ) ) {
            return array();
        }

        $order_ids = self::get_seller_order_ids( $user_id );
        if ( empty( $order_ids ) ) {
            return array();
        }

        $rows = array();
        foreach ( $order_ids as $order_id ) {
            $order = wc_get_order( (int) $order_id );
            if ( ! $order instanceof WC_Order ) {
                continue;
            }

            foreach ( $order->get_items() as $item ) {
                if ( ! $item instanceof WC_Order_Item_Product ) {
                    continue;
                }
                $product = $item->get_product();
                if ( ! $product ) {
                    continue;
                }

                // Restrict to this seller's products even within a Dokan-
                // returned order, since multi-vendor orders contain items
                // from several sellers.
                $product_post = get_post( $product->get_id() );
                if ( ! $product_post || (int) $product_post->post_author !== $user_id ) {
                    continue;
                }

                $thumb_id   = $product->get_image_id();
                $thumb      = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '';
                $qty        = max( 1, (int) $item->get_quantity() );
                $unit_price = (float) $item->get_subtotal() / $qty;

                $first_name = $order->get_billing_first_name();
                $last_name  = $order->get_billing_last_name();
                $full_name  = trim( $first_name . ' ' . $last_name );
                if ( '' === $full_name ) {
                    $full_name = $order->get_formatted_billing_full_name();
                }
                if ( '' === $full_name ) {
                    $full_name = __( 'Customer', 'custom-cigar-auction' );
                }

                $initial = strtoupper( substr( $first_name ? $first_name : $full_name, 0, 1 ) );

                $date = $order->get_date_created();

                $rows[] = array(
                    'order_id' => $order->get_id(),
                    'date'     => $date ? $date->date_i18n( 'd.m.y' ) : '',
                    'thumb'    => $thumb ? $thumb : '',
                    'sku'      => $product->get_sku(),
                    'name'     => $item->get_name(),
                    'url'      => $order->get_view_order_url(),
                    'price'    => wp_strip_all_tags( wc_price( $unit_price, array( 'currency' => $order->get_currency() ) ) ),
                    'qty'      => sprintf( '%02d', $qty ),
                    'customer' => array(
                        'name'    => $full_name,
                        'initial' => $initial ? $initial : 'C',
                    ),
                    'status'   => self::format_order_status( $order->get_status() ),
                );

                if ( $limit > 0 && count( $rows ) >= $limit ) {
                    return $rows;
                }
            }
        }

        return $rows;
    }

    /**
     * Resolve the order IDs that contain at least one line item from the
     * given seller. Prefers Dokan's mapping table; falls back to scanning
     * recent WC orders for products authored by the user.
     *
     * @param int $user_id
     * @return int[]
     */
    private static function get_seller_order_ids( $user_id ) {
        // Dokan's own helper returns rows from {prefix}dokan_orders, which
        // is the source of truth for seller→order mapping.
        if ( function_exists( 'dokan_get_seller_orders' ) ) {
            $dokan_orders = dokan_get_seller_orders( $user_id, 'all', null, -1, 0 );
            $ids          = array();
            foreach ( (array) $dokan_orders as $row ) {
                if ( isset( $row->order_id ) ) {
                    $ids[] = (int) $row->order_id;
                }
            }
            if ( ! empty( $ids ) ) {
                return array_values( array_unique( $ids ) );
            }
        }

        // Fallback path used in dev environments without Dokan: pull recent
        // WC orders and let the caller filter line items by post_author.
        $orders = wc_get_orders( array(
            'limit'   => 200,
            'orderby' => 'date',
            'order'   => 'DESC',
            'type'    => 'shop_order',
            'return'  => 'ids',
        ) );
        return array_map( 'intval', (array) $orders );
    }

    /**
     * Map a WC order status slug to {label, class} for the pill component.
     *
     * @param string $status WC status slug (without `wc-` prefix).
     * @return array{label:string, class:string}
     */
    private static function format_order_status( $status ) {
        $label = function_exists( 'wc_get_order_status_name' )
            ? wc_get_order_status_name( $status )
            : ucfirst( str_replace( '-', ' ', $status ) );

        $class_map = array(
            'completed'  => 'wine',
            'processing' => 'green',
            'on-hold'    => 'rust',
            'pending'    => 'rust',
            'cancelled'  => 'rust',
            'failed'     => 'rust',
            'refunded'   => 'rust',
        );

        $class = isset( $class_map[ $status ] ) ? $class_map[ $status ] : 'wine';

        return array( 'label' => $label, 'class' => $class );
    }

    /**
     * Build the common row shape used by both views.
     *
     * @param WC_Product $product Auction product.
     * @return array
     */
    private static function format_auction_row( $product ) {
        $current_bid = (float) $product->get_uwa_auction_current_bid();
        $start_price = (float) $product->get_uwa_auction_start_price();
        $highest_bid = $current_bid > 0 ? $current_bid : $start_price;

        $is_live    = method_exists( $product, 'is_uwa_live' ) ? (bool) $product->is_uwa_live() : true;
        $is_expired = method_exists( $product, 'is_uwa_expired' ) ? (bool) $product->is_uwa_expired() : false;

        if ( $is_expired ) {
            $status = array( 'label' => __( 'Ended', 'custom-cigar-auction' ), 'class' => 'wine' );
        } elseif ( $is_live ) {
            $status = array( 'label' => __( 'Live', 'custom-cigar-auction' ), 'class' => 'green' );
        } else {
            $status = array( 'label' => __( 'Upcoming', 'custom-cigar-auction' ), 'class' => 'wine' );
        }

        $thumb = wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' );

        return array(
            'id'          => $product->get_id(),
            'name'        => $product->get_name(),
            'url'         => get_permalink( $product->get_id() ),
            'thumb'       => $thumb ? $thumb : '',
            'highest_bid' => wp_strip_all_tags( wc_price( $highest_bid ) ),
            'lowest_bid'  => wp_strip_all_tags( wc_price( $start_price ) ),
            'current_bid' => wp_strip_all_tags( wc_price( $highest_bid ) ),
            'your_bid'    => '',
            'status'      => $status,
            'time'        => self::format_time_remaining( $product ),
        );
    }

    /**
     * Format the auction's time-remaining as a short string like "2D 4H" or "12 MIN".
     *
     * @param WC_Product $product
     * @return string
     */
    private static function format_time_remaining( $product ) {
        if ( ! method_exists( $product, 'get_uwa_auction_end_dates' ) ) {
            return '';
        }
        $end = $product->get_uwa_auction_end_dates();
        if ( empty( $end ) ) {
            return '';
        }

        $end_ts = is_numeric( $end ) ? (int) $end : strtotime( $end );
        if ( ! $end_ts ) {
            return '';
        }

        $diff = $end_ts - current_time( 'timestamp' );
        if ( $diff <= 0 ) {
            return __( 'ENDED', 'custom-cigar-auction' );
        }

        $days  = floor( $diff / DAY_IN_SECONDS );
        $hours = floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
        $mins  = floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );

        if ( $days > 0 ) {
            return sprintf( '%dD %dH', $days, $hours );
        }
        if ( $hours > 0 ) {
            return sprintf( '%dH %dM', $hours, $mins );
        }
        return sprintf( '%d MIN', max( 1, $mins ) );
    }
}
