<?php
/**
 * My Account — Orders view.
 *
 * Renders the buyer's order history per Figma node 1:1437. One row per
 * WC order: order number, primary line item (thumb + name), unit price,
 * total qty, order total, and a status pill driven by the WC order
 * status. Replaces the default WC orders endpoint output.
 *
 * @package CustomCigarAuction
 *
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$placeholder_thumb = CCA_PLUGIN_URL . 'assets/images/placeholder.png';
$orders_rows       = CCA_My_Account_Data::get_user_orders( get_current_user_id() );
?>
<div class="cca-myaccount-dashboard cca-myaccount-orders">

    <nav class="cca-myaccount-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'custom-cigar-auction' ); ?>">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'custom-cigar-auction' ); ?></a>
        <span class="cca-myaccount-breadcrumb__sep" aria-hidden="true">/</span>
        <span><?php esc_html_e( 'Current Auctions', 'custom-cigar-auction' ); ?></span>
    </nav>

    <header class="cca-myaccount-dashboard__header cca-myaccount-dashboard__header--with-controls cca-myaccount-dashboard__header--simple">
        <div>
            <h1 class="cca-myaccount-dashboard__title"><?php esc_html_e( 'Your Orders', 'custom-cigar-auction' ); ?></h1>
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
            <table class="cca-myaccount-table cca-myaccount-table--orders">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Order ID', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Product', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Quantity', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Total', 'custom-cigar-auction' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty( $orders_rows ) ) : ?>
                        <tr><td colspan="6" class="cca-myaccount-table__empty"><?php esc_html_e( 'No orders yet.', 'custom-cigar-auction' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $orders_rows as $row ) : ?>
                            <tr>
                                <td>
                                    <a href="<?php echo esc_url( $row['url'] ); ?>" class="cca-myaccount-table__orderid"><?php echo esc_html( $row['order_number'] ); ?></a>
                                </td>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <a href="<?php echo esc_url( $row['url'] ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['price'] ); ?></td>
                                <td><?php echo esc_html( $row['qty'] ); ?></td>
                                <td><?php echo esc_html( $row['total'] ); ?></td>
                                <td><span class="cca-myaccount-pill cca-myaccount-pill--<?php echo esc_attr( $row['status']['class'] ); ?>"><?php echo esc_html( $row['status']['label'] ); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>
