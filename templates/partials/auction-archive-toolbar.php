<?php
/**
 * Auction Archive Toolbar partial.
 *
 * Shared between the main archive template and the standalone
 * [cca_auction_archive_search] shortcode so the toolbar + inline
 * filter panel markup lives in one place.
 *
 * Vars (must be set by the includer):
 * - $params               array    Cleaned archive params.
 * - $sort_options         array    [key => label].
 * - $filter_terms         array    brands/ring_gauges/lengths WP_Term[], plus year_range.
 * - $active_filter_count  int      For the badge on the Filters button.
 * - $show_search          bool     Render the search input inside this toolbar.
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$year_range   = isset( $filter_terms['year_range'] ) ? $filter_terms['year_range'] : array( 'min' => 1990, 'max' => (int) date( 'Y' ) );
$year_min_val = ( '' !== $params['min_year'] ) ? (int) $params['min_year'] : (int) $year_range['min'];
$year_max_val = ( '' !== $params['max_year'] ) ? (int) $params['max_year'] : (int) $year_range['max'];

$selected_brand      = ! empty( $params['brands'] ) ? (int) $params['brands'][0] : 0;
$selected_ring_gauge = ! empty( $params['ring_gauge'] ) ? (int) $params['ring_gauge'][0] : 0;
$selected_length     = ! empty( $params['length'] ) ? (int) $params['length'][0] : 0;

$panel_open = ( $active_filter_count > 0 );
?>
<div class="cca-archive-toolbar<?php echo $show_search ? '' : ' cca-archive-toolbar-no-search'; ?>">
    <?php if ( $show_search ) : ?>
    <div class="cca-archive-search" data-archive-search>
        <label for="cca-archive-search-input" class="cca-archive-search-label"><?php esc_html_e( 'Search', 'custom-cigar-auction' ); ?></label>
        <input
            type="search"
            id="cca-archive-search-input"
            class="cca-archive-search-input"
            value="<?php echo esc_attr( $params['search'] ); ?>"
            placeholder="<?php esc_attr_e( 'Search', 'custom-cigar-auction' ); ?>"
            autocomplete="off"
        />
        <svg class="cca-archive-search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
        </svg>
    </div>
    <?php endif; ?>

    <div class="cca-archive-toolbar-actions">
        <button type="button"
                class="cca-archive-filters-btn<?php echo $panel_open ? ' is-active' : ''; ?>"
                data-action="toggle-filters"
                aria-expanded="<?php echo $panel_open ? 'true' : 'false'; ?>"
                aria-controls="cca-archive-filter-panel">
            <span><?php esc_html_e( 'Filters', 'custom-cigar-auction' ); ?></span>
            <?php if ( $active_filter_count > 0 ) : ?>
                <span class="cca-archive-filter-count" aria-label="<?php esc_attr_e( 'Active filters', 'custom-cigar-auction' ); ?>"><?php echo esc_html( $active_filter_count ); ?></span>
            <?php endif; ?>
        </button>

        <div class="cca-archive-dropdown cca-archive-sort" data-dropdown="sort">
            <button type="button" class="cca-archive-dropdown-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span><?php esc_html_e( 'Sort', 'custom-cigar-auction' ); ?></span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="cca-archive-dropdown-menu" role="listbox">
                <?php foreach ( $sort_options as $value => $label ) : ?>
                    <li>
                        <button type="button"
                                class="cca-archive-dropdown-option<?php echo $params['orderby'] === $value ? ' is-active' : ''; ?>"
                                data-sort="<?php echo esc_attr( $value ); ?>"
                                role="option"
                                aria-selected="<?php echo $params['orderby'] === $value ? 'true' : 'false'; ?>">
                            <?php echo esc_html( $label ); ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="cca-archive-dropdown cca-archive-view" data-dropdown="view">
            <button type="button" class="cca-archive-dropdown-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span><?php esc_html_e( 'View', 'custom-cigar-auction' ); ?></span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="cca-archive-dropdown-menu" role="listbox">
                <li>
                    <button type="button"
                            class="cca-archive-dropdown-option<?php echo 'list' === $params['view'] ? '' : ' is-active'; ?>"
                            data-view="grid"
                            role="option"
                            aria-selected="<?php echo 'list' === $params['view'] ? 'false' : 'true'; ?>">
                        <?php esc_html_e( 'Grid View', 'custom-cigar-auction' ); ?>
                    </button>
                </li>
                <li>
                    <button type="button"
                            class="cca-archive-dropdown-option<?php echo 'list' === $params['view'] ? ' is-active' : ''; ?>"
                            data-view="list"
                            role="option"
                            aria-selected="<?php echo 'list' === $params['view'] ? 'true' : 'false'; ?>">
                        <?php esc_html_e( 'List View', 'custom-cigar-auction' ); ?>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Inline filter panel -->
<div id="cca-archive-filter-panel"
     class="cca-archive-filter-panel<?php echo $panel_open ? ' is-open' : ''; ?>"
     data-filter-panel
     data-year-min="<?php echo esc_attr( (int) $year_range['min'] ); ?>"
     data-year-max="<?php echo esc_attr( (int) $year_range['max'] ); ?>"
     <?php echo $panel_open ? '' : 'hidden'; ?>>

    <div class="cca-archive-filter-panel-inner">

        <div class="cca-archive-filter-row">
            <label class="cca-archive-filter-field">
                <span class="cca-archive-filter-label"><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?></span>
                <span class="cca-archive-select">
                    <select class="cca-archive-select-input" data-filter-param="brands">
                        <option value=""><?php esc_html_e( 'Select Brand', 'custom-cigar-auction' ); ?></option>
                        <?php foreach ( $filter_terms['brands'] as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $selected_brand, $term->term_id ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="cca-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
            </label>

            <label class="cca-archive-filter-field">
                <span class="cca-archive-filter-label"><?php esc_html_e( 'Ring Gauge', 'custom-cigar-auction' ); ?></span>
                <span class="cca-archive-select">
                    <select class="cca-archive-select-input" data-filter-param="ring_gauge">
                        <option value=""><?php esc_html_e( 'Select Ring Gauge', 'custom-cigar-auction' ); ?></option>
                        <?php foreach ( $filter_terms['ring_gauges'] as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $selected_ring_gauge, $term->term_id ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="cca-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
            </label>

            <label class="cca-archive-filter-field">
                <span class="cca-archive-filter-label"><?php esc_html_e( 'Length', 'custom-cigar-auction' ); ?></span>
                <span class="cca-archive-select">
                    <select class="cca-archive-select-input" data-filter-param="length">
                        <option value=""><?php esc_html_e( 'Select Length', 'custom-cigar-auction' ); ?></option>
                        <?php foreach ( $filter_terms['lengths'] as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $selected_length, $term->term_id ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="cca-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
            </label>
        </div>

        <div class="cca-archive-filter-row cca-archive-filter-row-split">
            <div class="cca-archive-filter-field cca-archive-filter-years" data-filter-years>
                <span class="cca-archive-filter-label"><?php esc_html_e( 'Years', 'custom-cigar-auction' ); ?></span>
                <div class="cca-archive-range"
                     data-range-min="<?php echo esc_attr( (int) $year_range['min'] ); ?>"
                     data-range-max="<?php echo esc_attr( (int) $year_range['max'] ); ?>">
                    <div class="cca-archive-range-track" aria-hidden="true">
                        <div class="cca-archive-range-fill" data-range-fill></div>
                    </div>
                    <input type="range"
                           class="cca-archive-range-input cca-archive-range-input-min"
                           data-filter-param="min_year"
                           min="<?php echo esc_attr( (int) $year_range['min'] ); ?>"
                           max="<?php echo esc_attr( (int) $year_range['max'] ); ?>"
                           step="1"
                           value="<?php echo esc_attr( $year_min_val ); ?>"
                           aria-label="<?php esc_attr_e( 'Minimum year', 'custom-cigar-auction' ); ?>" />
                    <input type="range"
                           class="cca-archive-range-input cca-archive-range-input-max"
                           data-filter-param="max_year"
                           min="<?php echo esc_attr( (int) $year_range['min'] ); ?>"
                           max="<?php echo esc_attr( (int) $year_range['max'] ); ?>"
                           step="1"
                           value="<?php echo esc_attr( $year_max_val ); ?>"
                           aria-label="<?php esc_attr_e( 'Maximum year', 'custom-cigar-auction' ); ?>" />
                    <span class="cca-archive-range-value cca-archive-range-value-min" data-range-value="min"><?php echo esc_html( $year_min_val ); ?></span>
                    <span class="cca-archive-range-value cca-archive-range-value-max" data-range-value="max"><?php echo esc_html( $year_max_val ); ?></span>
                </div>
            </div>

            <div class="cca-archive-filter-field cca-archive-filter-location">
                <span class="cca-archive-filter-label"><?php esc_html_e( 'Location', 'custom-cigar-auction' ); ?></span>
                <span class="cca-archive-select is-disabled">
                    <select class="cca-archive-select-input" disabled>
                        <option><?php esc_html_e( 'Select Location', 'custom-cigar-auction' ); ?></option>
                    </select>
                    <svg class="cca-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    <span class="cca-archive-select-soon"><?php esc_html_e( 'Coming Soon', 'custom-cigar-auction' ); ?></span>
                </span>
            </div>
        </div>

        <div class="cca-archive-filter-panel-footer">
            <button type="button" class="cca-archive-filter-update" data-action="apply-filters">
                <?php esc_html_e( 'Update', 'custom-cigar-auction' ); ?>
            </button>
        </div>
    </div>
</div>
