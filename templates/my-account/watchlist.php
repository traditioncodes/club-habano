<?php
/**
 * My Account — Watchlist view (shell).
 *
 * Renders the watchlist page: header with title/subtitle and
 * filter/sort controls, plus a single data table. Data wiring to
 * UWA's watchlist meta lands in a follow-up phase — for now the
 * table renders an empty state.
 *
 * @package CustomCigarAuction
 *
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$placeholder_thumb = CCA_PLUGIN_URL . 'assets/images/placeholder.png';
$watchlist_rows    = CCA_My_Account_Data::get_user_watchlist( get_current_user_id() );
?>
<div class="cca-myaccount-dashboard cca-myaccount-watchlist">

    <header class="cca-myaccount-dashboard__header">
        <div>
            <h1 class="cca-myaccount-dashboard__title"><?php esc_html_e( 'Watchlist', 'custom-cigar-auction' ); ?></h1>
            <p class="cca-myaccount-dashboard__subtitle">
                <?php esc_html_e( "Cigars you're tracking", 'custom-cigar-auction' ); ?>
            </p>
        </div>
    </header>

    <section class="cca-myaccount-section">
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
                                        <a href="<?php echo esc_url( $row['url'] ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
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

</div>
