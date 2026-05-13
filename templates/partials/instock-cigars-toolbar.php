<?php
/**
 * Instock Cigars Toolbar partial.
 *
 * Shared between the main instock table template and the standalone
 * [cca_instock_cigars_search] shortcode so the toolbar + drawer markup
 * lives in one place.
 *
 * Vars (must be set by the includer):
 * - $params               array    Cleaned instock params.
 * - $sort_options         array    [key => label].
 * - $brands               WP_Term[]  Brand terms (with counts).
 * - $price_range          array    ['min' => int, 'max' => int].
 * - $active_filter_count  int
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="cca-instock-toolbar">
    <div class="cca-instock-search" data-instock-search>
        <label for="cca-instock-search-input" class="cca-instock-search-label"><?php esc_html_e( 'Search', 'custom-cigar-auction' ); ?></label>
        <input
            type="search"
            id="cca-instock-search-input"
            class="cca-instock-search-input"
            value="<?php echo esc_attr( $params['search'] ); ?>"
            placeholder=""
            autocomplete="off"
        />
        <svg class="cca-instock-search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
        </svg>
    </div>

    <div class="cca-instock-toolbar-actions">
        <button type="button" class="cca-instock-filters-btn" data-action="open-filters" aria-haspopup="dialog" aria-controls="cca-instock-filter-drawer">
            <span><?php esc_html_e( 'Filters', 'custom-cigar-auction' ); ?></span>
            <?php if ( $active_filter_count > 0 ) : ?>
                <span class="cca-instock-filter-count" aria-label="<?php esc_attr_e( 'Active filters', 'custom-cigar-auction' ); ?>"><?php echo esc_html( $active_filter_count ); ?></span>
            <?php endif; ?>
        </button>

        <div class="cca-instock-dropdown cca-instock-sort" data-dropdown="sort">
            <button type="button" class="cca-instock-dropdown-trigger" aria-haspopup="listbox" aria-expanded="false">
                <span><?php esc_html_e( 'Sort', 'custom-cigar-auction' ); ?></span>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <ul class="cca-instock-dropdown-menu" role="listbox">
                <?php foreach ( $sort_options as $value => $label ) : ?>
                    <li>
                        <button type="button"
                                class="cca-instock-dropdown-option<?php echo $params['orderby'] === $value ? ' is-active' : ''; ?>"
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

<!-- Filter Drawer -->
<div class="cca-instock-drawer-backdrop" data-drawer-backdrop hidden></div>
<aside id="cca-instock-filter-drawer" class="cca-instock-drawer" role="dialog" aria-modal="true" aria-labelledby="cca-instock-drawer-title" hidden>
    <header class="cca-instock-drawer-header">
        <h2 id="cca-instock-drawer-title" class="cca-instock-drawer-title"><?php esc_html_e( 'Filters', 'custom-cigar-auction' ); ?></h2>
        <button type="button" class="cca-instock-drawer-close" data-action="close-filters" aria-label="<?php esc_attr_e( 'Close filters', 'custom-cigar-auction' ); ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </header>

    <div class="cca-instock-drawer-body">

        <?php if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) : ?>
            <section class="cca-instock-filter-group" data-filter-group="brands">
                <h3 class="cca-instock-filter-group-title"><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?></h3>
                <ul class="cca-instock-filter-options">
                    <?php
                    $selected_brand_ids = array_map( 'intval', (array) $params['brands'] );
                    foreach ( $brands as $brand ) :
                        $is_checked = in_array( (int) $brand->term_id, $selected_brand_ids, true );
                        ?>
                        <li>
                            <label class="cca-instock-filter-option">
                                <input type="checkbox"
                                       class="cca-instock-filter-checkbox"
                                       data-filter-param="brands"
                                       value="<?php echo esc_attr( $brand->term_id ); ?>"
                                       <?php checked( $is_checked ); ?> />
                                <span class="cca-instock-filter-check" aria-hidden="true"></span>
                                <span class="cca-instock-filter-name"><?php echo esc_html( $brand->name ); ?></span>
                                <span class="cca-instock-filter-count"><?php echo esc_html( $brand->count ); ?></span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <section class="cca-instock-filter-group cca-instock-filter-price" data-filter-group="price">
            <h3 class="cca-instock-filter-group-title"><?php esc_html_e( 'Price Range', 'custom-cigar-auction' ); ?></h3>
            <div class="cca-instock-price-inputs">
                <label class="cca-instock-price-field">
                    <span class="cca-instock-price-label"><?php esc_html_e( 'Min', 'custom-cigar-auction' ); ?></span>
                    <input type="number"
                           class="cca-instock-price-input"
                           data-filter-param="min_price"
                           min="0"
                           step="1"
                           value="<?php echo esc_attr( $params['min_price'] ); ?>"
                           placeholder="<?php echo esc_attr( isset( $price_range['min'] ) ? (int) $price_range['min'] : 0 ); ?>" />
                </label>
                <label class="cca-instock-price-field">
                    <span class="cca-instock-price-label"><?php esc_html_e( 'Max', 'custom-cigar-auction' ); ?></span>
                    <input type="number"
                           class="cca-instock-price-input"
                           data-filter-param="max_price"
                           min="0"
                           step="1"
                           value="<?php echo esc_attr( $params['max_price'] ); ?>"
                           placeholder="<?php echo esc_attr( isset( $price_range['max'] ) ? (int) $price_range['max'] : 0 ); ?>" />
                </label>
            </div>
        </section>

    </div>

    <footer class="cca-instock-drawer-footer">
        <button type="button" class="cca-instock-drawer-reset" data-action="reset-filters">
            <?php esc_html_e( 'Clear All', 'custom-cigar-auction' ); ?>
        </button>
        <button type="button" class="cca-instock-drawer-apply" data-action="close-filters">
            <?php esc_html_e( 'Done', 'custom-cigar-auction' ); ?>
        </button>
    </footer>
</aside>
