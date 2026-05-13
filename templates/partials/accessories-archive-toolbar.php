<?php
/**
 * Accessories Archive Toolbar partial.
 *
 * Shared between the main archive template and the standalone
 * [cca_accessories_archive_search] shortcode so the toolbar + inline
 * filter panel markup lives in one place.
 *
 * Vars (must be set by the includer):
 * - $params               array    Cleaned archive params.
 * - $sort_options         array    [key => label].
 * - $filter_data          array    brands (WP_Term[]), price_range ['min','max'].
 * - $active_filter_count  int      Badge on Filters button.
 * - $show_search          bool     Render the search input inside this toolbar.
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$brand_terms     = isset( $filter_data['brands'] ) ? $filter_data['brands'] : array();
$price_range     = isset( $filter_data['price_range'] ) ? $filter_data['price_range'] : array( 'min' => 0, 'max' => 0 );
$selected_brand  = ! empty( $params['brands'] ) ? (string) $params['brands'][0] : '';
$panel_open      = ( $active_filter_count > 0 );

$min_price_val = ( '' !== $params['min_price'] ) ? $params['min_price'] : '';
$max_price_val = ( '' !== $params['max_price'] ) ? $params['max_price'] : '';
?>
<div class="cca-accessories-archive-toolbar<?php echo $show_search ? '' : ' cca-accessories-archive-toolbar-no-search'; ?>">
    <?php if ( $show_search ) : ?>
    <div class="cca-accessories-archive-search" data-archive-search>
        <label for="cca-accessories-archive-search-input" class="cca-accessories-archive-search-label"><?php esc_html_e( 'Search', 'custom-cigar-auction' ); ?></label>
        <input
            type="search"
            id="cca-accessories-archive-search-input"
            class="cca-accessories-archive-search-input"
            value="<?php echo esc_attr( $params['search'] ); ?>"
            placeholder="<?php esc_attr_e( 'Search', 'custom-cigar-auction' ); ?>"
            autocomplete="off"
        />
        <svg class="cca-accessories-archive-search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
        </svg>
    </div>
    <?php endif; ?>

    <div class="cca-accessories-archive-toolbar-actions">
        <button type="button"
                class="cca-accessories-archive-filters-btn<?php echo $panel_open ? ' is-active' : ''; ?>"
                data-action="toggle-filters"
                aria-expanded="<?php echo $panel_open ? 'true' : 'false'; ?>"
                aria-controls="cca-accessories-archive-filter-panel">
            <span><?php esc_html_e( 'Filters', 'custom-cigar-auction' ); ?></span>
            <?php if ( $active_filter_count > 0 ) : ?>
                <span class="cca-accessories-archive-filter-count" aria-label="<?php esc_attr_e( 'Active filters', 'custom-cigar-auction' ); ?>"><?php echo esc_html( $active_filter_count ); ?></span>
            <?php endif; ?>
        </button>

        <div class="cca-accessories-archive-dropdown cca-accessories-archive-sort" data-dropdown="sort">
            <button type="button" class="cca-accessories-archive-dropdown-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span><?php esc_html_e( 'Sort', 'custom-cigar-auction' ); ?></span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="cca-accessories-archive-dropdown-menu" role="listbox">
                <?php foreach ( $sort_options as $value => $label ) : ?>
                    <li>
                        <button type="button"
                                class="cca-accessories-archive-dropdown-option<?php echo $params['orderby'] === $value ? ' is-active' : ''; ?>"
                                data-sort="<?php echo esc_attr( $value ); ?>"
                                role="option"
                                aria-selected="<?php echo $params['orderby'] === $value ? 'true' : 'false'; ?>">
                            <?php echo esc_html( $label ); ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<div id="cca-accessories-archive-filter-panel"
     class="cca-accessories-archive-filter-panel<?php echo $panel_open ? ' is-open' : ''; ?>"
     data-filter-panel
     data-price-min="<?php echo esc_attr( (float) $price_range['min'] ); ?>"
     data-price-max="<?php echo esc_attr( (float) $price_range['max'] ); ?>"
     <?php echo $panel_open ? '' : 'hidden'; ?>>

    <div class="cca-accessories-archive-filter-panel-inner">

        <div class="cca-accessories-archive-filter-row">
            <label class="cca-accessories-archive-filter-field">
                <span class="cca-accessories-archive-filter-label"><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?></span>
                <span class="cca-accessories-archive-select">
                    <select class="cca-accessories-archive-select-input" data-filter-param="brands">
                        <option value=""><?php esc_html_e( 'Select Brand', 'custom-cigar-auction' ); ?></option>
                        <?php foreach ( $brand_terms as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $selected_brand, $term->slug ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="cca-accessories-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
            </label>

            <div class="cca-accessories-archive-filter-field">
                <span class="cca-accessories-archive-filter-label"><?php esc_html_e( 'Price Range', 'custom-cigar-auction' ); ?></span>
                <div class="cca-accessories-archive-price-range">
                    <input type="number"
                           class="cca-accessories-archive-price-input"
                           data-filter-param="min_price"
                           min="0"
                           step="any"
                           value="<?php echo esc_attr( $min_price_val ); ?>"
                           placeholder="<?php esc_attr_e( 'Min', 'custom-cigar-auction' ); ?>"
                           aria-label="<?php esc_attr_e( 'Minimum price', 'custom-cigar-auction' ); ?>" />
                    <span class="cca-accessories-archive-price-sep" aria-hidden="true">&ndash;</span>
                    <input type="number"
                           class="cca-accessories-archive-price-input"
                           data-filter-param="max_price"
                           min="0"
                           step="any"
                           value="<?php echo esc_attr( $max_price_val ); ?>"
                           placeholder="<?php esc_attr_e( 'Max', 'custom-cigar-auction' ); ?>"
                           aria-label="<?php esc_attr_e( 'Maximum price', 'custom-cigar-auction' ); ?>" />
                </div>
            </div>

            <div class="cca-accessories-archive-filter-field">
                <span class="cca-accessories-archive-filter-label"><?php esc_html_e( 'Location', 'custom-cigar-auction' ); ?></span>
                <span class="cca-accessories-archive-select is-disabled">
                    <select class="cca-accessories-archive-select-input" disabled>
                        <option><?php esc_html_e( 'Select Location', 'custom-cigar-auction' ); ?></option>
                    </select>
                    <svg class="cca-accessories-archive-select-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    <span class="cca-accessories-archive-select-soon"><?php esc_html_e( 'Coming Soon', 'custom-cigar-auction' ); ?></span>
                </span>
            </div>
        </div>

        <div class="cca-accessories-archive-filter-panel-footer">
            <button type="button" class="cca-accessories-archive-filter-update" data-action="apply-filters">
                <?php esc_html_e( 'Update', 'custom-cigar-auction' ); ?>
            </button>
        </div>
    </div>
</div>
