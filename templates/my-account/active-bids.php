<?php
/**
 * My Account — Active Bids view.
 *
 * Renders the dedicated Active Bids page (uwa-auctions endpoint, no
 * display=watchlist param): breadcrumb, header with title/subtitle and
 * filter/sort controls, plus a single data table of the current user's
 * live bids.
 *
 * @package CustomCigarAuction
 *
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$placeholder_thumb = CCA_PLUGIN_URL . 'assets/images/placeholder.png';
$bids_rows         = CCA_My_Account_Data::get_user_active_bids( get_current_user_id() );
?>
<div class="cca-myaccount-dashboard cca-myaccount-active-bids">

    <nav class="cca-myaccount-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'custom-cigar-auction' ); ?>">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-cigar-auction' ); ?></a>
        <span class="cca-myaccount-breadcrumb__sep" aria-hidden="true">/</span>
        <span><?php esc_html_e( 'Current Auctions', 'custom-cigar-auction' ); ?></span>
    </nav>

    <header class="cca-myaccount-dashboard__header cca-myaccount-dashboard__header--with-controls">
        <div>
            <h1 class="cca-myaccount-dashboard__title"><?php esc_html_e( 'Active Bids', 'custom-cigar-auction' ); ?></h1>
            <p class="cca-myaccount-dashboard__subtitle">
                <?php esc_html_e( "Auctions you're currently competing in", 'custom-cigar-auction' ); ?>
            </p>
        </div>
        <div class="cca-myaccount-section__toolbar">
            <button type="button" class="cca-myaccount-control">
                <i class="fas fa-filter" aria-hidden="true"></i>
                <span><?php esc_html_e( 'Filter', 'custom-cigar-auction' ); ?></span>
            </button>
            <button type="button" class="cca-myaccount-control">
                <i class="fas fa-sort" aria-hidden="true"></i>
                <span><?php esc_html_e( 'Sort', 'custom-cigar-auction' ); ?></span>
            </button>
        </div>
    </header>

    <section class="cca-myaccount-section cca-myaccount-section--flush">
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

</div>
