<?php
/**
 * Instock Cigars Table Template
 *
 * Renders the product table + pagination. Toolbar + drawer render either inline
 * (default) or via the separate [cca_instock_cigars_search] shortcode when
 * show_toolbar="no" is passed.
 *
 * Template variables:
 * - $show_toolbar        bool
 * - $params              array    Cleaned filter/sort/search/pagination params.
 * - $sort_options        array    [key => label].
 * - $brands              WP_Term[] filter options.
 * - $price_range         array    ['min' => int, 'max' => int].
 * - $rows_html           string   Prerendered <tr> HTML for the body.
 * - $pagination_html     string
 * - $total_found         int
 * - $max_pages           int
 * - $can_buy_now         bool
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$show_toolbar     = isset( $show_toolbar ) ? (bool) $show_toolbar : true;
$params           = isset( $params ) ? $params : array();
$sort_options     = isset( $sort_options ) ? $sort_options : array();
$brands           = isset( $brands ) ? $brands : array();
$price_range      = isset( $price_range ) ? $price_range : array( 'min' => 0, 'max' => 0 );
$rows_html        = isset( $rows_html ) ? $rows_html : '';
$pagination_html  = isset( $pagination_html ) ? $pagination_html : '';
$total_found      = isset( $total_found ) ? (int) $total_found : 0;
$max_pages        = isset( $max_pages ) ? (int) $max_pages : 0;

$active_filter_count = count( (array) $params['brands'] );
if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
    $active_filter_count++;
}

$state_json = wp_json_encode( array(
    'paged'     => (int) $params['paged'],
    'per_page'  => (int) $params['per_page'],
    'orderby'   => $params['orderby'],
    'search'    => $params['search'],
    'brands'    => array_values( (array) $params['brands'] ),
    'min_price' => $params['min_price'],
    'max_price' => $params['max_price'],
) );
?>
<div class="cca-instock<?php echo $show_toolbar ? '' : ' cca-instock-no-toolbar'; ?>" data-initial-state="<?php echo esc_attr( $state_json ); ?>">

    <?php
    if ( $show_toolbar ) {
        include CCA_PLUGIN_DIR . 'templates/partials/instock-cigars-toolbar.php';
    }
    ?>

    <div class="cca-instock-meta" aria-live="polite">
        <span class="cca-instock-count" data-total="<?php echo esc_attr( $total_found ); ?>">
            <?php
            printf(
                /* translators: %s: formatted cigar count */
                esc_html( _n( '%s cigar', '%s cigars', $total_found, 'custom-cigar-auction' ) ),
                '<strong>' . esc_html( number_format_i18n( $total_found ) ) . '</strong>'
            );
            ?>
        </span>
    </div>

    <div class="cca-instock-table-wrap">
        <div class="cca-instock-loading" hidden>
            <div class="cca-instock-spinner" aria-hidden="true"></div>
        </div>

        <table class="cca-instock-table" data-rows-container>
            <thead>
                <tr>
                    <th class="cca-instock-th-vitola"><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-instock-th-packaging"><?php esc_html_e( 'Packaging', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-instock-th-year"><?php esc_html_e( 'Box Year', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-instock-th-seller"><?php esc_html_e( 'Seller', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-instock-th-price"><?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?></th>
                    <th class="cca-instock-th-action" aria-label="<?php esc_attr_e( 'Action', 'custom-cigar-auction' ); ?>"></th>
                </tr>
            </thead>
            <tbody data-rows-body>
                <?php
                if ( $rows_html ) {
                    echo $rows_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped helper.
                } else {
                    ?>
                    <tr data-empty-state>
                        <td colspan="6">
                            <div class="cca-instock-empty">
                                <p><?php esc_html_e( 'No cigars match your filters.', 'custom-cigar-auction' ); ?></p>
                            </div>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

    <div class="cca-instock-pagination-wrap" data-pagination-container>
        <?php echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped helper. ?>
    </div>

</div>
