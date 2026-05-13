<?php
/**
 * My Account — Dashboard view (shell).
 *
 * Renders the desktop dashboard layout: header, stat cards, and four
 * section tables (Your Bids, Your Watchlist, Active Listings, Recent
 * Orders). All rows are placeholder data at this stage; data wiring
 * lands in follow-up phases.
 *
 * @package CustomCigarAuction
 *
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$placeholder_thumb = CCA_PLUGIN_URL . 'assets/images/placeholder.png';
$user_id           = get_current_user_id();

$all_bids        = CCA_My_Account_Data::get_user_active_bids( $user_id );
$all_watchlist   = CCA_My_Account_Data::get_user_watchlist( $user_id );
$bids_rows       = array_slice( $all_bids, 0, 6 );
$watchlist_rows  = array_slice( $all_watchlist, 0, 4 );
$bids_count      = count( $all_bids );
$watchlist_count = count( $all_watchlist );
// Listings + orders wiring lands in a follow-up phase.
$listings_rows = array();
$orders_rows   = array();
$listings_count = 0;
$wallet_balance = 0;
?>
<div class="cca-myaccount-dashboard">

    <header class="cca-myaccount-dashboard__header">
        <div>
            <h1 class="cca-myaccount-dashboard__title"><?php esc_html_e( 'Dashboard', 'custom-cigar-auction' ); ?></h1>
            <p class="cca-myaccount-dashboard__subtitle">
                <?php esc_html_e( 'Track your bids, discover new auctions, and grow your collection.', 'custom-cigar-auction' ); ?>
            </p>
        </div>
        <span class="cca-myaccount-dashboard__date">
            <i class="fas fa-calendar-alt" aria-hidden="true"></i>
            <span><?php echo esc_html( date_i18n( 'M j' ) ); ?></span>
        </span>
    </header>

    <div class="cca-myaccount-stats">
        <div class="cca-myaccount-stat">
            <div class="cca-myaccount-stat__head">
                <span class="cca-myaccount-stat__icon"><i class="fas fa-gavel" aria-hidden="true"></i></span>
                <span><?php esc_html_e( 'Active Bids', 'custom-cigar-auction' ); ?></span>
            </div>
            <div class="cca-myaccount-stat__value"><?php echo esc_html( $bids_count ); ?></div>
        </div>
        <div class="cca-myaccount-stat">
            <div class="cca-myaccount-stat__head">
                <span class="cca-myaccount-stat__icon"><i class="fas fa-heart" aria-hidden="true"></i></span>
                <span><?php esc_html_e( 'Watchlist', 'custom-cigar-auction' ); ?></span>
            </div>
            <div class="cca-myaccount-stat__value"><?php echo esc_html( $watchlist_count ); ?></div>
        </div>
        <div class="cca-myaccount-stat">
            <div class="cca-myaccount-stat__head">
                <span class="cca-myaccount-stat__icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
                <span><?php esc_html_e( 'Listings', 'custom-cigar-auction' ); ?></span>
            </div>
            <div class="cca-myaccount-stat__value"><?php echo esc_html( $listings_count ); ?></div>
        </div>
        <div class="cca-myaccount-stat">
            <div class="cca-myaccount-stat__head">
                <span class="cca-myaccount-stat__icon"><i class="fas fa-wallet" aria-hidden="true"></i></span>
                <span><?php esc_html_e( 'Wallet', 'custom-cigar-auction' ); ?></span>
            </div>
            <div class="cca-myaccount-stat__value"><?php echo esc_html( $wallet_balance ); ?></div>
        </div>
    </div>

    <section class="cca-myaccount-section">
        <h2 class="cca-myaccount-section__title"><?php esc_html_e( 'Your Bids', 'custom-cigar-auction' ); ?></h2>
        <div class="cca-myaccount-table-wrap">
            <table class="cca-myaccount-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Product', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Current Bid', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Your Bid', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Time Remaining', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $bids_rows ) ) : ?>
                        <tr><td colspan="6" class="cca-myaccount-table__empty"><?php esc_html_e( 'No active bids yet.', 'custom-cigar-auction' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $bids_rows as $row ) : ?>
                            <tr>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <a href="<?php echo esc_url( ! empty( $row['url'] ) ? $row['url'] : '#' ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['current_bid'] ); ?></td>
                                <td><?php echo esc_html( $row['your_bid'] ); ?></td>
                                <td><span class="cca-myaccount-pill cca-myaccount-pill--<?php echo esc_attr( $row['status']['class'] ); ?>"><?php echo esc_html( $row['status']['label'] ); ?></span></td>
                                <td><?php if ( ! empty( $row['time'] ) ) : ?><span class="cca-myaccount-time"><?php echo esc_html( $row['time'] ); ?></span><?php endif; ?></td>
                                <td>
                                    <button type="button" class="cca-myaccount-action">
                                        <span><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></span>
                                        <i class="fas fa-chevron-down cca-myaccount-action__caret" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cca-myaccount-section">
        <h2 class="cca-myaccount-section__title"><?php esc_html_e( 'Your Watchlist', 'custom-cigar-auction' ); ?></h2>
        <div class="cca-myaccount-table-wrap">
            <table class="cca-myaccount-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Product', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Highest Bid', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Lowest Bid', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Time Remaining', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $watchlist_rows ) ) : ?>
                        <tr><td colspan="6" class="cca-myaccount-table__empty"><?php esc_html_e( 'Your watchlist is empty.', 'custom-cigar-auction' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $watchlist_rows as $row ) : ?>
                            <tr>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <a href="<?php echo esc_url( ! empty( $row['url'] ) ? $row['url'] : '#' ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['highest_bid'] ); ?></td>
                                <td><?php echo esc_html( $row['lowest_bid'] ); ?></td>
                                <td><span class="cca-myaccount-pill cca-myaccount-pill--<?php echo esc_attr( $row['status']['class'] ); ?>"><?php echo esc_html( $row['status']['label'] ); ?></span></td>
                                <td><?php if ( ! empty( $row['time'] ) ) : ?><span class="cca-myaccount-time"><?php echo esc_html( $row['time'] ); ?></span><?php endif; ?></td>
                                <td>
                                    <button type="button" class="cca-myaccount-action">
                                        <span><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></span>
                                        <i class="fas fa-chevron-down cca-myaccount-action__caret" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cca-myaccount-section">
        <h2 class="cca-myaccount-section__title"><?php esc_html_e( 'Active Listings', 'custom-cigar-auction' ); ?></h2>
        <div class="cca-myaccount-table-wrap">
            <table class="cca-myaccount-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Product', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Highest Bid', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'No. of Bids', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Time Remaining', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $listings_rows ) ) : ?>
                        <tr><td colspan="6" class="cca-myaccount-table__empty"><?php esc_html_e( 'No active listings.', 'custom-cigar-auction' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $listings_rows as $row ) : ?>
                            <tr>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <a href="<?php echo esc_url( ! empty( $row['url'] ) ? $row['url'] : '#' ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['highest_bid'] ); ?></td>
                                <td><?php echo esc_html( $row['bids_count'] ); ?></td>
                                <td><span class="cca-myaccount-pill cca-myaccount-pill--<?php echo esc_attr( $row['status']['class'] ); ?>"><?php echo esc_html( $row['status']['label'] ); ?></span></td>
                                <td><?php if ( ! empty( $row['time'] ) ) : ?><span class="cca-myaccount-time"><?php echo esc_html( $row['time'] ); ?></span><?php endif; ?></td>
                                <td>
                                    <button type="button" class="cca-myaccount-action">
                                        <span><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></span>
                                        <i class="fas fa-chevron-down cca-myaccount-action__caret" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="cca-myaccount-section">
        <h2 class="cca-myaccount-section__title"><?php esc_html_e( 'Recent Orders', 'custom-cigar-auction' ); ?></h2>
        <div class="cca-myaccount-table-wrap">
            <table class="cca-myaccount-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Date', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Product', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Quantity', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Customer', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $orders_rows ) ) : ?>
                        <tr><td colspan="7" class="cca-myaccount-table__empty"><?php esc_html_e( 'No recent orders.', 'custom-cigar-auction' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $orders_rows as $row ) : ?>
                            <tr>
                                <td><?php echo esc_html( $row['date'] ); ?></td>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <a href="<?php echo esc_url( ! empty( $row['url'] ) ? $row['url'] : '#' ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['price'] ); ?></td>
                                <td><?php echo esc_html( $row['qty'] ); ?></td>
                                <td>
                                    <span class="cca-myaccount-table__customer">
                                        <span class="cca-myaccount-table__customer-dot"></span>
                                        <span><?php echo esc_html( $row['customer'] ); ?></span>
                                    </span>
                                </td>
                                <td><span class="cca-myaccount-pill cca-myaccount-pill--<?php echo esc_attr( $row['status']['class'] ); ?>"><?php echo esc_html( $row['status']['label'] ); ?></span></td>
                                <td>
                                    <button type="button" class="cca-myaccount-action">
                                        <span><?php esc_html_e( 'Action', 'custom-cigar-auction' ); ?></span>
                                        <i class="fas fa-chevron-down cca-myaccount-action__caret" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>
