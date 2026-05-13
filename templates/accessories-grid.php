<?php
/**
 * Accessories Grid Template
 *
 * Displays accessories with category and brand filters
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Extract template variables
$products_query       = isset( $products_query ) ? $products_query : null;
$categories           = isset( $categories ) ? $categories : array();
$brands               = isset( $brands ) ? $brands : array();
$selected_category    = isset( $selected_category ) ? absint( $selected_category ) : 0;
$selected_categories  = isset( $selected_categories ) ? (array) $selected_categories : array();
$selected_brands      = isset( $selected_brands ) ? (array) $selected_brands : array();
$per_page             = isset( $per_page ) ? absint( $per_page ) : 12;
$columns              = isset( $columns ) ? absint( $columns ) : 3;
$current_orderby      = isset( $orderby ) ? $orderby : 'menu_order';
$total_products       = isset( $total_products ) ? absint( $total_products ) : 0;
$accessory_categories = isset( $accessory_categories ) ? $accessory_categories : array();
$can_purchase         = isset( $can_purchase ) ? $can_purchase : false;

// Sorting options
$sorting_options = array(
    'rand'       => __( 'Default sorting', 'custom-cigar-auction' ),
    'price'      => __( 'Price: Low to High', 'custom-cigar-auction' ),
    'price-desc' => __( 'Price: High to Low', 'custom-cigar-auction' ),
    'date'       => __( 'Latest', 'custom-cigar-auction' ),
    'title'      => __( 'Alphabetical', 'custom-cigar-auction' ),
);

// Build base URL for filter links
$base_url = strtok( $_SERVER['REQUEST_URI'], '?' );
$existing_params = $_GET;
unset( $existing_params['accessory_cat'] ); // Will be set by JavaScript
unset( $existing_params['brands'] );        // Will be set by JavaScript
?>

<div class="cca-accessories-wrapper">
    <!-- Sidebar Filters (20%) -->
    <aside class="cca-accessories-sidebar">
        <?php
        $has_any_filters = ! empty( $selected_brands ) || ! empty( $selected_categories );
        if ( $has_any_filters ) : ?>
            <a href="<?php echo esc_url( $base_url . ( ! empty( $existing_params ) ? '?' . http_build_query( $existing_params ) : '' ) ); ?>" class="cca-brand-filter-clear">
                <?php esc_html_e( 'Clear All Filters', 'custom-cigar-auction' ); ?>
            </a>
        <?php endif; ?>

        <!-- Category Filter (on top) -->
        <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
        <?php
        $cat_filter_params = $existing_params;
        // accessory_cat already unset from $existing_params above
        ?>
        <div class="cca-brand-filter" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $cat_filter_params ) ); ?>" data-filter-key="accessory_cat">
            <h3 class="cca-brand-filter-title"><?php esc_html_e( 'FILTER BY CATEGORY', 'custom-cigar-auction' ); ?></h3>

            <div class="cca-multiselect">
                <button type="button" class="cca-multiselect-trigger">
                    <span class="cca-multiselect-text"><?php esc_html_e( 'Select a Category', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-multiselect-arrow">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </button>
                <div class="cca-multiselect-dropdown">
                    <ul class="cca-multiselect-list">
                        <?php foreach ( $categories as $category ) :
                            if ( $category->term_id === 20 ) { continue; }
                            $is_checked = in_array( $category->term_id, $selected_categories, true );
                        ?>
                            <li class="cca-multiselect-item <?php echo $is_checked ? 'active' : ''; ?>" data-filter-name="<?php echo esc_attr( strtolower( $category->name ) ); ?>">
                                <label class="cca-multiselect-label">
                                    <input type="checkbox"
                                           value="<?php echo esc_attr( $category->term_id ); ?>"
                                           class="cca-multiselect-checkbox"
                                           <?php checked( $is_checked ); ?> />
                                    <span class="cca-multiselect-name"><?php echo esc_html( $category->name ); ?></span>
                                    <span class="cca-multiselect-count"><?php echo esc_html( $category->count ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Brand Filter -->
        <?php
        // Build params for brand filter (preserve category if selected)
        $brand_filter_params = $existing_params;
        if ( $selected_category > 0 ) {
            $brand_filter_params['accessory_cat'] = $selected_category;
        }
        ?>
        <div class="cca-brand-filter" data-base-url="<?php echo esc_url( $base_url ); ?>" data-params="<?php echo esc_attr( http_build_query( $brand_filter_params ) ); ?>" data-filter-key="brands">
            <h3 class="cca-brand-filter-title"><?php esc_html_e( 'FILTER BY BRAND', 'custom-cigar-auction' ); ?></h3>

            <?php if ( ! empty( $selected_brands ) ) : ?>
                <a href="<?php echo esc_url( $base_url . ( ! empty( $brand_filter_params ) ? '?' . http_build_query( $brand_filter_params ) : '' ) ); ?>" class="cca-brand-filter-clear">
                    <?php esc_html_e( 'Clear Brand Filters', 'custom-cigar-auction' ); ?>
                </a>
            <?php endif; ?>

            <?php if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) : ?>
            <div class="cca-multiselect">
                <button type="button" class="cca-multiselect-trigger">
                    <span class="cca-multiselect-text"><?php esc_html_e( 'Select a Brand', 'custom-cigar-auction' ); ?></span>
                    <span class="cca-multiselect-arrow">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </button>
                <div class="cca-multiselect-dropdown">
                    <div class="cca-multiselect-search">
                        <input type="text" class="cca-multiselect-search-input" placeholder="<?php esc_attr_e( 'Find a Brand', 'custom-cigar-auction' ); ?>" />
                        <span class="cca-multiselect-search-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>
                        </span>
                    </div>
                    <ul class="cca-multiselect-list">
                        <?php foreach ( $brands as $brand ) :
                            $is_checked = in_array( $brand->term_id, $selected_brands, true );
                        ?>
                            <li class="cca-multiselect-item <?php echo $is_checked ? 'active' : ''; ?>" data-filter-name="<?php echo esc_attr( strtolower( $brand->name ) ); ?>">
                                <label class="cca-multiselect-label">
                                    <input type="checkbox"
                                           value="<?php echo esc_attr( $brand->term_id ); ?>"
                                           class="cca-multiselect-checkbox"
                                           <?php checked( $is_checked ); ?> />
                                    <span class="cca-multiselect-name"><?php echo esc_html( $brand->name ); ?></span>
                                    <span class="cca-multiselect-count"><?php echo esc_html( $brand->count ); ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Products Grid (80%) -->
    <main class="cca-accessories-main">
        <!-- Sorting Toolbar -->
        <div class="cca-accessories-toolbar">
            <select name="orderby" class="cca-accessories-sorting-select" onchange="window.location.href=this.value">
                <?php
                $sort_params = $_GET;
                unset( $sort_params['orderby'] );
                foreach ( $sorting_options as $value => $label ) :
                    $sort_params['orderby'] = $value;
                    $url = $base_url . '?' . http_build_query( $sort_params );
                ?>
                    <option value="<?php echo esc_url( $url ); ?>" <?php selected( $current_orderby, $value ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ( ! $products_query || ! $products_query->have_posts() ) : ?>
            <div class="cca-no-products">
                <p><?php esc_html_e( 'No products found.', 'custom-cigar-auction' ); ?></p>
            </div>
        <?php else : ?>
            <div class="cca-accessories-grid cca-grid-cols-<?php echo esc_attr( $columns ); ?>"
                 data-page="1"
                 data-per-page="<?php echo esc_attr( $per_page ); ?>"
                 data-orderby="<?php echo esc_attr( $current_orderby ); ?>"
                 data-category="<?php echo esc_attr( $selected_category ); ?>"
                 data-brands="<?php echo esc_attr( implode( ',', $selected_brands ) ); ?>"
                 data-total="<?php echo esc_attr( $total_products ); ?>">
                <?php
                while ( $products_query->have_posts() ) :
                    $products_query->the_post();
                    $product_id = get_the_ID();
                    $product    = wc_get_product( $product_id );

                    if ( ! $product ) {
                        continue;
                    }

                    // Get product brand
                    $product_brands = get_the_terms( $product_id, 'product_brand' );
                    $brand_name = '';
                    if ( $product_brands && ! is_wp_error( $product_brands ) ) {
                        $brand_name = $product_brands[0]->name;
                    }

                    $current_price = $product->get_price();
                    ?>
                    <div class="cca-accessory-tile">
                        <div class="cca-accessory-image">
                            <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                                <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                                <?php
                                $gallery_ids = $product->get_gallery_image_ids();
                                if ( ! empty( $gallery_ids ) ) :
                                    $hover_url = wp_get_attachment_image_url( $gallery_ids[0], 'woocommerce_thumbnail' );
                                    if ( $hover_url ) :
                                        ?>
                                        <img class="cca-accessory-hover-img" src="<?php echo esc_url( $hover_url ); ?>" alt="" loading="lazy" />
                                        <?php
                                    endif;
                                endif;
                                ?>
                            </a>
                        </div>
                        <div class="cca-accessory-content">
                            <h3 class="cca-accessory-title">
                                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
                                    <?php echo esc_html( get_the_title( $product_id ) ); ?>
                                </a>
                            </h3>
                            <?php if ( $brand_name ) : ?>
                                <p class="cca-accessory-brand"><?php echo esc_html( $brand_name ); ?></p>
                            <?php endif; ?>
                            <div class="cca-accessory-bottom">
                                <p class="cca-accessory-price"><?php echo wp_kses_post( wc_price( $current_price ) ); ?></p>
                                <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="cca-accessory-btn cca-accessory-btn-view">
                                    <?php esc_html_e( 'VIEW', 'custom-cigar-auction' ); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php
                endwhile;
                ?>
            </div>

        <?php endif; ?>
    </main>
</div>

<?php
// Show Load More button if there are more products
$total_pages = $products_query ? $products_query->max_num_pages : 0;
if ( $total_pages > 1 ) :
    ?>
    <div class="cca-load-more-wrapper">
        <button type="button" class="cca-load-more-btn" data-loading-text="<?php esc_attr_e( 'Loading...', 'custom-cigar-auction' ); ?>">
            <?php esc_html_e( 'LOAD MORE', 'custom-cigar-auction' ); ?>
        </button>
    </div>
<?php endif; ?>
