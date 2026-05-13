<?php
/**
 * Accessories Archive Template
 *
 * Renders the category tabs, toolbar + filter panel, 3-column product tile
 * grid, numbered pagination, and Explore More CTA. The page header (breadcrumb
 * + title) is expected to be rendered by the host page, not the shortcode.
 *
 * Template variables:
 * - $show_toolbar    bool
 * - $show_search     bool
 * - $show_tabs       bool
 * - $params          array
 * - $sort_options    array
 * - $filter_data     array  ['brands' => WP_Term[], 'price_range' => array]
 * - $category_tabs   WP_Term[]
 * - $tiles_html      string
 * - $pagination_html string
 * - $total_found     int
 * - $max_pages       int
 * - $can_purchase    bool
 * - $explore_more_url string
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$show_toolbar     = isset( $show_toolbar ) ? (bool) $show_toolbar : true;
$show_search      = isset( $show_search ) ? (bool) $show_search : true;
$show_tabs        = isset( $show_tabs ) ? (bool) $show_tabs : true;
$params           = isset( $params ) ? $params : array();
$sort_options     = isset( $sort_options ) ? $sort_options : array();
$filter_data      = isset( $filter_data ) ? $filter_data : array( 'brands' => array(), 'price_range' => array( 'min' => 0, 'max' => 0 ) );
$category_tabs    = isset( $category_tabs ) ? $category_tabs : array();
$tiles_html       = isset( $tiles_html ) ? $tiles_html : '';
$pagination_html  = isset( $pagination_html ) ? $pagination_html : '';
$total_found      = isset( $total_found ) ? (int) $total_found : 0;
$max_pages        = isset( $max_pages ) ? (int) $max_pages : 0;

$active_filter_count = count( (array) $params['brands'] );
if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
    $active_filter_count++;
}

$state_json = wp_json_encode( array(
    'paged'         => (int) $params['paged'],
    'per_page'      => (int) $params['per_page'],
    'orderby'       => $params['orderby'],
    'search'        => $params['search'],
    'brands'        => array_values( (array) $params['brands'] ),
    'min_price'     => $params['min_price'],
    'max_price'     => $params['max_price'],
    'accessory_cat' => (int) $params['accessory_cat'],
) );
?>
<div class="cca-accessories-archive<?php echo $show_toolbar ? '' : ' cca-accessories-archive-no-toolbar'; ?>" data-initial-state="<?php echo esc_attr( $state_json ); ?>">

    <?php
    if ( $show_tabs && ! empty( $category_tabs ) ) {
        include CCA_PLUGIN_DIR . 'templates/partials/accessories-archive-tabs.php';
    }
    ?>

    <?php
    if ( $show_toolbar ) {
        include CCA_PLUGIN_DIR . 'templates/partials/accessories-archive-toolbar.php';
    }
    ?>

    <div class="cca-accessories-archive-meta" aria-live="polite">
        <span class="cca-accessories-archive-count" data-total="<?php echo esc_attr( $total_found ); ?>">
            <?php
            printf(
                /* translators: %s: formatted product count */
                esc_html( _n( '%s product', '%s products', $total_found, 'custom-cigar-auction' ) ),
                '<strong>' . esc_html( number_format_i18n( $total_found ) ) . '</strong>'
            );
            ?>
        </span>
    </div>

    <div class="cca-accessories-archive-body">
        <div class="cca-accessories-archive-loading" hidden>
            <div class="cca-accessories-archive-spinner" aria-hidden="true"></div>
        </div>

        <div class="cca-accessories-archive-grid" data-tiles-container>
            <?php
            if ( $tiles_html ) {
                echo $tiles_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tile HTML built from escaped helper.
            } else {
                ?>
                <div class="cca-accessories-archive-empty" data-empty-state>
                    <p><?php esc_html_e( 'No products match your filters.', 'custom-cigar-auction' ); ?></p>
                </div>
                <?php
            }
            ?>
        </div>
    </div>

    <div class="cca-accessories-archive-pagination-wrap" data-pagination-container>
        <?php echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>

</div>
