<?php
/**
 * My Account — Items Sold view (seller only).
 *
 * Renders the seller's sold-items log per Figma node 1:935: title,
 * Add Product CTA, search input + Filter/Sort, table with Date /
 * Product / Price / Quantity / Customer / Status / Action.
 *
 * @package CustomCigarAuction
 *
 * @var WP_User $current_user
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$user_id           = get_current_user_id();
$placeholder_thumb = CCA_PLUGIN_URL . 'assets/images/placeholder.png';
$selling_enabled   = 'yes' === get_user_meta( $user_id, 'dokan_enable_selling', true );
$add_product_url   = home_url( '/dashboard/cca-products/' );
$rows              = $selling_enabled ? CCA_My_Account_Data::get_user_sold_items( $user_id ) : array();
?>
<div class="cca-myaccount-dashboard cca-myaccount-items-sold">

    <header class="cca-myaccount-dashboard__header cca-myaccount-dashboard__header--with-controls cca-myaccount-dashboard__header--simple">
        <div>
            <h1 class="cca-myaccount-dashboard__title"><?php esc_html_e( 'Item Sold', 'custom-cigar-auction' ); ?></h1>
        </div>
        <?php if ( $selling_enabled ) : ?>
            <a href="<?php echo esc_url( $add_product_url ); ?>" class="cca-myaccount-cta cca-myaccount-cta--dark">
                <?php esc_html_e( 'Add Product', 'custom-cigar-auction' ); ?>
            </a>
        <?php endif; ?>
    </header>

    <div class="cca-myaccount-toolbar-row">
        <label class="cca-myaccount-search">
            <i class="fas fa-search cca-myaccount-search__icon" aria-hidden="true"></i>
            <input
                type="search"
                name="cca-search"
                class="cca-myaccount-search__input"
                placeholder="<?php esc_attr_e( 'Search', 'custom-cigar-auction' ); ?>"
            />
        </label>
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
    </div>

    <section class="cca-myaccount-section cca-myaccount-section--flush">
        <div class="cca-myaccount-table-wrap">
            <table class="cca-myaccount-table cca-myaccount-table--items-sold">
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
                    <?php if ( empty( $rows ) ) : ?>
                        <tr><td colspan="7" class="cca-myaccount-table__empty">
                            <?php
                            if ( ! $selling_enabled ) {
                                esc_html_e( 'Selling is not enabled on this account.', 'custom-cigar-auction' );
                            } else {
                                esc_html_e( 'No items sold yet.', 'custom-cigar-auction' );
                            }
                            ?>
                        </td></tr>
                    <?php else : ?>
                        <?php foreach ( $rows as $row ) : ?>
                            <tr>
                                <td><?php echo esc_html( $row['date'] ); ?></td>
                                <td>
                                    <div class="cca-myaccount-table__product">
                                        <span class="cca-myaccount-table__thumb"><img src="<?php echo esc_url( ! empty( $row['thumb'] ) ? $row['thumb'] : $placeholder_thumb ); ?>" alt="" /></span>
                                        <span class="cca-myaccount-table__product-meta">
                                            <?php if ( ! empty( $row['sku'] ) ) : ?>
                                                <span class="cca-myaccount-tag"><?php echo esc_html( $row['sku'] ); ?></span>
                                            <?php endif; ?>
                                            <a href="<?php echo esc_url( $row['url'] ); ?>" class="cca-myaccount-table__name"><?php echo esc_html( $row['name'] ); ?></a>
                                        </span>
                                    </div>
                                </td>
                                <td><?php echo esc_html( $row['price'] ); ?></td>
                                <td><?php echo esc_html( $row['qty'] ); ?></td>
                                <td>
                                    <span class="cca-myaccount-table__customer">
                                        <span class="cca-myaccount-table__customer-dot" aria-hidden="true"><?php echo esc_html( $row['customer']['initial'] ); ?></span>
                                        <span><?php echo esc_html( $row['customer']['name'] ); ?></span>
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
