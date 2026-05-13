<?php
/**
 * Live Auctions Grid Template
 *
 * Displays auction products in a grid layout with toolbar (sorting, per-page)
 * Uses the same tile design as the auction carousel
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Extract template variables
$auction_query    = isset( $auction_query ) ? $auction_query : null;
$columns          = isset( $columns ) ? absint( $columns ) : 4;
$per_page         = isset( $per_page ) ? absint( $per_page ) : 12;
$paged            = isset( $paged ) ? absint( $paged ) : 1;
$current_orderby  = isset( $current_orderby ) ? $current_orderby : 'date';
$sorting_options  = isset( $sorting_options ) ? $sorting_options : array();
$per_page_options = isset( $per_page_options ) ? $per_page_options : array( 12, 24, 36 );
$show_toolbar     = isset( $show_toolbar ) ? $show_toolbar : 'yes';
$can_purchase     = isset( $can_purchase ) ? $can_purchase : false;
$brands                = isset( $brands ) ? $brands : array();
$selected_brands       = isset( $selected_brands ) ? (array) $selected_brands : array();
$ring_gauges           = isset( $ring_gauges ) ? $ring_gauges : array();
$selected_ring_gauges  = isset( $selected_ring_gauges ) ? (array) $selected_ring_gauges : array();
$lengths               = isset( $lengths ) ? $lengths : array();
$selected_lengths      = isset( $selected_lengths ) ? (array) $selected_lengths : array();

// Build base URL for toolbar links (preserve existing query params)
$base_url = strtok( $_SERVER['REQUEST_URI'], '?' );
$existing_params = $_GET;
unset( $existing_params['paged'] ); // Reset to page 1 when changing filters
$filter_params = $existing_params;
unset( $filter_params['brands'] );      // Will be set by JavaScript
unset( $filter_params['ring_gauge'] );  // Will be set by JavaScript
unset( $filter_params['length'] );      // Will be set by JavaScript

$has_any_filters = ! empty( $selected_brands ) || ! empty( $selected_ring_gauges ) || ! empty( $selected_lengths );
$has_any_sidebar = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) || ( ! empty( $ring_gauges ) && ! is_wp_error( $ring_gauges ) ) || ( ! empty( $lengths ) && ! is_wp_error( $lengths ) );

// No auctions found
if ( ! $auction_query || ! $auction_query->have_posts() ) {
    ?>
    <div class="cca-grid-wrapper">
        <div class="cca-no-auctions">
            <p><?php esc_html_e( 'No active auctions found.', 'custom-cigar-auction' ); ?></p>
        </div>
    </div>
    <?php
    return;
}
?>

<div class="cca-grid-wrapper <?php echo $has_any_sidebar ? 'cca-grid-with-sidebar' : ''; ?>">
    <!-- Filter Sidebar -->
    <?php if ( $has_any_sidebar ) : ?>
    <?php
    // Sidebar params preserve brands but exclude ring_gauge and length (those are set by JS)
    $sidebar_params = $existing_params;
    unset( $sidebar_params['ring_gauge'] );
    unset( $sidebar_params['length'] );
    ?>
    <aside class="cca-grid-sidebar" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $sidebar_params ) ); ?>">

        <!-- Clear All Filters Button -->
        <?php if ( $has_any_filters ) : ?>
            <a href="<?php echo esc_url( $base_url . ( ! empty( $filter_params ) ? '?' . http_build_query( $filter_params ) : '' ) ); ?>" class="cca-clear-filters">
                <?php esc_html_e( 'Clear All Filters', 'custom-cigar-auction' ); ?>
            </a>
        <?php endif; ?>

        <?php // --- Brand Filter --- ?>
        <?php
        // Build brand-specific params that preserve ring_gauge and length but exclude brands
        $brand_filter_params = $existing_params;
        unset( $brand_filter_params['brands'] );
        ?>
        <?php if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) : ?>
        <div class="cca-brand-filter" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $brand_filter_params ) ); ?>" data-filter-key="brands">
            <h3 class="cca-brand-filter-title"><?php esc_html_e( 'FILTER BY BRAND', 'custom-cigar-auction' ); ?></h3>

            <div class="cca-multiselect">
                <button type="button" class="cca-multiselect-trigger">
                    <span class="cca-multiselect-text"><?php esc_html_e( 'Select a Brand', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-multiselect-arrow">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </button>
                <div class="cca-multiselect-dropdown">
                    <div class="cca-multiselect-search">
                        <input type="text" class="cca-multiselect-search-input" placeholder="<?php esc_attr_e( 'Find a Brand', 'custom-cigar-auction' ); ?>" />
                        <span class="cca-multiselect-search-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>
                        </span>
                    </div>
                    <ul class="cca-multiselect-list">
                        <?php foreach ( $brands as $brand ) :
                            $is_checked = in_array( $brand->term_id, $selected_brands, true );
                        ?>
                            <li class="cca-multiselect-item <?php echo $is_checked ? 'active' : ''; ?>" data-filter-name="<?php echo esc_attr( strtolower( $brand->name ) ); ?>">
                                <label class="cca-multiselect-label">
                                    <input type="checkbox"
                                           value="<?php echo esc_attr( $brand->term_id ); ?>"
                                           class="cca-multiselect-checkbox"
                                           <?php checked( $is_checked ); ?> />
                                    <span class="cca-multiselect-name"><?php echo esc_html( $brand->name ); ?></span>
                                    <span class="cca-multiselect-count"><?php echo esc_html( $brand->count ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php // --- Ring Gauge Filter --- ?>
        <?php if ( ! empty( $ring_gauges ) && ! is_wp_error( $ring_gauges ) ) : ?>
        <?php
        $rg_filter_params = $existing_params;
        unset( $rg_filter_params['ring_gauge'] );
        ?>
        <div class="cca-brand-filter" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $rg_filter_params ) ); ?>" data-filter-key="ring_gauge">
            <h3 class="cca-brand-filter-title"><?php esc_html_e( 'FILTER BY RING GAUGE', 'custom-cigar-auction' ); ?></h3>

            <div class="cca-multiselect">
                <button type="button" class="cca-multiselect-trigger">
                    <span class="cca-multiselect-text"><?php esc_html_e( 'Select Ring Gauge', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-multiselect-arrow">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </button>
                <div class="cca-multiselect-dropdown">
                    <ul class="cca-multiselect-list">
                        <?php foreach ( $ring_gauges as $rg ) :
                            $is_checked = in_array( $rg->term_id, $selected_ring_gauges, true );
                        ?>
                            <li class="cca-multiselect-item <?php echo $is_checked ? 'active' : ''; ?>" data-filter-name="<?php echo esc_attr( strtolower( $rg->name ) ); ?>">
                                <label class="cca-multiselect-label">
                                    <input type="checkbox"
                                           value="<?php echo esc_attr( $rg->term_id ); ?>"
                                           class="cca-multiselect-checkbox"
                                           <?php checked( $is_checked ); ?> />
                                    <span class="cca-multiselect-name"><?php echo esc_html( $rg->name ); ?></span>
                                    <span class="cca-multiselect-count"><?php echo esc_html( $rg->count ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php // --- Length Filter --- ?>
        <?php if ( ! empty( $lengths ) && ! is_wp_error( $lengths ) ) : ?>
        <?php
        $len_filter_params = $existing_params;
        unset( $len_filter_params['length'] );
        ?>
        <div class="cca-brand-filter" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $len_filter_params ) ); ?>" data-filter-key="length">
            <h3 class="cca-brand-filter-title"><?php esc_html_e( 'FILTER BY LENGTH', 'custom-cigar-auction' ); ?></h3>

            <div class="cca-multiselect">
                <button type="button" class="cca-multiselect-trigger">
                    <span class="cca-multiselect-text"><?php esc_html_e( 'Select Length', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-multiselect-arrow">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </button>
                <div class="cca-multiselect-dropdown">
                    <ul class="cca-multiselect-list">
                        <?php foreach ( $lengths as $len ) :
                            $is_checked = in_array( $len->term_id, $selected_lengths, true );
                        ?>
                            <li class="cca-multiselect-item <?php echo $is_checked ? 'active' : ''; ?>" data-filter-name="<?php echo esc_attr( strtolower( $len->name ) ); ?>">
                                <label class="cca-multiselect-label">
                                    <input type="checkbox"
                                           value="<?php echo esc_attr( $len->term_id ); ?>"
                                           class="cca-multiselect-checkbox"
                                           <?php checked( $is_checked ); ?> />
                                    <span class="cca-multiselect-name"><?php echo esc_html( $len->name ); ?></span>
                                    <span class="cca-multiselect-count"><?php echo esc_html( $len->count ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </aside>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="cca-grid-main">
    <?php if ( $show_toolbar === 'yes' ) : ?>
    <!-- Toolbar -->
    <div class="cca-grid-toolbar">
        <div class="cca-toolbar-left">
            <!-- View Switcher -->
            <div class="cca-view-switcher">
                <button type="button" class="cca-view-btn cca-view-list" data-view="list" title="<?php esc_attr_e( 'List View', 'custom-cigar-auction' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <button type="button" class="cca-view-btn cca-view-grid active" data-view="grid" title="<?php esc_attr_e( 'Grid View', 'custom-cigar-auction' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Sorting Dropdown -->
        <div class="cca-toolbar-right">
            <div class="cca-sorting">
                <select name="orderby" class="cca-sorting-select" onchange="window.location.href=this.value">
                    <?php foreach ( $sorting_options as $value => $label ) :
                        $params = array_merge( $existing_params, array( 'orderby' => $value ) );
                        $url = $base_url . '?' . http_build_query( $params );
                    ?>
                        <option value="<?php echo esc_url( $url ); ?>" <?php selected( $current_orderby, $value ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Products Grid -->
    <div class="cca-grid cca-grid-cols-<?php echo esc_attr( $columns ); ?>"
         data-page="1"
         data-per-page="<?php echo esc_attr( $per_page ); ?>"
         data-orderby="<?php echo esc_attr( $current_orderby ); ?>"
         data-brands="<?php echo esc_attr( implode( ',', $selected_brands ) ); ?>"
         data-ring-gauge="<?php echo esc_attr( implode( ',', $selected_ring_gauges ) ); ?>"
         data-length="<?php echo esc_attr( implode( ',', $selected_lengths ) ); ?>">
        <?php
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

            // Get store name if using Dokan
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

            // Determine current price display
            $display_price = $current_bid ? floatval( $current_bid ) : floatval( $start_price );

            // Determine if Buy Now button should show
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
                    <!-- Product Image -->
                    <div class="cca-carousel-image">
                        <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                            <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                        </a>
                    </div>

                    <!-- Product Content -->
                    <div class="cca-carousel-content">
                        <!-- Title Section -->
                        <div class="cca-carousel-title-section">
                            <h3 class="cca-carousel-title">
                                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                                    <?php echo esc_html( get_the_title( $product_id ) ); ?>
                                </a>
                            </h3>
                        </div>

                        <!-- Details Section -->
                        <div class="cca-carousel-details">
                            <!-- Seller Name -->
                            <div class="cca-carousel-seller">
                                <svg class="cca-carousel-seller-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                </svg>
                                <span><?php echo esc_html( $seller_name ); ?></span>
                            </div>

                            <!-- Bid Stats -->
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

                            <!-- Timer and Actions Container (stacks in list view) -->
                            <div class="cca-carousel-timer-actions">
                                <!-- Countdown Timer -->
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

                                <!-- Action Buttons -->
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
        ?>
    </div>

    </div><!-- .cca-grid-main -->
</div>

<?php
// Load More button (outside wrapper so it centers to full page width)
if ( $auction_query->max_num_pages > 1 ) :
    ?>
    <div class="cca-load-more-wrapper">
        <button type="button" class="cca-load-more-btn" data-loading-text="<?php esc_attr_e( 'Loading...', 'custom-cigar-auction' ); ?>">
            <?php esc_html_e( 'LOAD MORE', 'custom-cigar-auction' ); ?>
        </button>
    </div>
<?php endif; ?>
