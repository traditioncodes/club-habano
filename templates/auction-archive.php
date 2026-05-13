<?php
/**
 * Auction Archive Template
 *
 * Renders the grid + pagination. Toolbar + drawer render either inline (default)
 * or via the separate [cca_auction_archive_search] shortcode when
 * show_toolbar="no" is passed.
 *
 * Template variables:
 * - $title           string   Heading text (only used when $show_title).
 * - $show_title      bool     Render the H1.
 * - $show_toolbar    bool     Render the inline toolbar + drawer.
 * - $show_search     bool     Render the search input inside the inline toolbar.
 * - $params          array    Cleaned filter/sort/search/pagination params.
 * - $sort_options    array    [key => label].
 * - $filter_terms    array    brands/ring_gauges/lengths WP_Term[].
 * - $tiles_html      string   Prerendered tile HTML.
 * - $pagination_html string   Prerendered pagination HTML.
 * - $total_found     int      Total matches.
 * - $max_pages       int      Total pages.
 * - $can_purchase    bool     Viewer can bid/buy.
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$title            = isset( $title ) ? $title : __( 'Search Current Auctions', 'custom-cigar-auction' );
$show_title       = isset( $show_title ) ? (bool) $show_title : false;
$show_toolbar     = isset( $show_toolbar ) ? (bool) $show_toolbar : true;
$show_search      = isset( $show_search ) ? (bool) $show_search : true;
$params           = isset( $params ) ? $params : array();
$sort_options     = isset( $sort_options ) ? $sort_options : array();
$filter_terms     = isset( $filter_terms ) ? $filter_terms : array( 'brands' => array(), 'ring_gauges' => array(), 'lengths' => array() );
$tiles_html       = isset( $tiles_html ) ? $tiles_html : '';
$pagination_html  = isset( $pagination_html ) ? $pagination_html : '';
$total_found      = isset( $total_found ) ? (int) $total_found : 0;
$max_pages        = isset( $max_pages ) ? (int) $max_pages : 0;

$active_filter_count = count( (array) $params['brands'] ) + count( (array) $params['ring_gauge'] ) + count( (array) $params['length'] );
if ( '' !== $params['min_price'] || '' !== $params['max_price'] ) {
    $active_filter_count++;
}
if ( '' !== $params['min_year'] || '' !== $params['max_year'] ) {
    $active_filter_count++;
}

$state_json = wp_json_encode( array(
    'paged'      => (int) $params['paged'],
    'per_page'   => (int) $params['per_page'],
    'orderby'    => $params['orderby'],
    'search'     => $params['search'],
    'brands'     => array_values( (array) $params['brands'] ),
    'ring_gauge' => array_values( (array) $params['ring_gauge'] ),
    'length'     => array_values( (array) $params['length'] ),
    'min_price'  => $params['min_price'],
    'max_price'  => $params['max_price'],
    'min_year'   => $params['min_year'],
    'max_year'   => $params['max_year'],
    'view'       => $params['view'],
) );

$results_classes = ( 'list' === $params['view'] )
    ? 'cca-archive-list-wrapper'
    : 'cca-auction-grid cca-no-tile-cap';
?>
<div class="cca-archive<?php echo $show_toolbar ? '' : ' cca-archive-no-toolbar'; ?>" data-initial-state="<?php echo esc_attr( $state_json ); ?>">

    <?php if ( $show_title ) : ?>
    <header class="cca-archive-header">
        <h1 class="cca-archive-title"><?php echo esc_html( $title ); ?></h1>
    </header>
    <?php endif; ?>

    <?php
    if ( $show_toolbar ) {
        include CCA_PLUGIN_DIR . 'templates/partials/auction-archive-toolbar.php';
    }
    ?>

    <div class="cca-archive-meta" aria-live="polite">
        <span class="cca-archive-count" data-total="<?php echo esc_attr( $total_found ); ?>">
            <?php
            printf(
                /* translators: %s: formatted auction count */
                esc_html( _n( '%s auction', '%s auctions', $total_found, 'custom-cigar-auction' ) ),
                '<strong>' . esc_html( number_format_i18n( $total_found ) ) . '</strong>'
            );
            ?>
        </span>
    </div>

    <div class="cca-archive-body" data-view="<?php echo esc_attr( $params['view'] ); ?>">
        <div class="cca-archive-loading" hidden>
            <div class="cca-archive-spinner" aria-hidden="true"></div>
        </div>

        <div class="cca-auction-grid-wrapper">
            <div class="<?php echo esc_attr( $results_classes ); ?>" data-tiles-container>
                <?php
                if ( $tiles_html ) {
                    echo $tiles_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tile HTML built from escaped helper.
                } else {
                    ?>
                    <div class="cca-archive-empty" data-empty-state>
                        <p><?php esc_html_e( 'No auctions match your filters.', 'custom-cigar-auction' ); ?></p>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>

    <div class="cca-archive-pagination-wrap" data-pagination-container>
        <?php echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped helper. ?>
    </div>

</div>
