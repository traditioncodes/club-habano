<?php
/**
 * Admin Template: Cigar Specs List
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle success messages.
$message = isset( $_GET['message'] ) ? sanitize_text_field( $_GET['message'] ) : '';

// Filters.
$filter_brand = isset( $_GET['brand_filter'] ) ? absint( $_GET['brand_filter'] ) : 0;
$filter_image = isset( $_GET['image_filter'] ) ? sanitize_text_field( $_GET['image_filter'] ) : '';
if ( ! in_array( $filter_image, array( '', 'with', 'without' ), true ) ) {
    $filter_image = '';
}
$search       = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$paged        = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$per_page     = 50;

// Fetch specs.
$result = CCA_DB::get_all_specs( array(
    'brand_term_id' => $filter_brand,
    'search'        => $search,
    'image_status'  => $filter_image,
    'per_page'      => $per_page,
    'page'          => $paged,
    'orderby'       => 'brand_term_id',
    'order'         => 'ASC',
) );

$count_with_image    = CCA_DB::count_specs_by_image_status( 'with' );
$count_without_image = CCA_DB::count_specs_by_image_status( 'without' );

$items      = $result['items'];
$total      = $result['total'];
$total_pages = ceil( $total / $per_page );

// Get all brands for the filter dropdown.
$brand_terms = get_terms( array(
    'taxonomy'   => 'pa_brand',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
) );

if ( is_wp_error( $brand_terms ) ) {
    $brand_terms = array();
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Cigar Specs', 'custom-cigar-auction' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs&action=add' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'Add New', 'custom-cigar-auction' ); ?>
    </a>
    <hr class="wp-header-end">

    <?php if ( 'added' === $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Spec added successfully.', 'custom-cigar-auction' ); ?></p></div>
    <?php elseif ( 'updated' === $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Spec updated successfully.', 'custom-cigar-auction' ); ?></p></div>
    <?php elseif ( 'deleted' === $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Spec deleted successfully.', 'custom-cigar-auction' ); ?></p></div>
    <?php endif; ?>

    <?php settings_errors( 'cca_specs' ); ?>

    <!-- Filters -->
    <form method="get" class="cca-admin-filters">
        <input type="hidden" name="page" value="cca-cigar-specs">

        <select name="brand_filter">
            <option value=""><?php esc_html_e( 'All Brands', 'custom-cigar-auction' ); ?></option>
            <?php foreach ( $brand_terms as $term ) : ?>
                <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $filter_brand, $term->term_id ); ?>>
                    <?php echo esc_html( $term->name ); ?>
                    (<?php echo esc_html( CCA_DB::count_specs( $term->term_id ) ); ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <select name="image_filter">
            <option value=""><?php esc_html_e( 'Image: any', 'custom-cigar-auction' ); ?></option>
            <option value="with" <?php selected( $filter_image, 'with' ); ?>>
                <?php printf( esc_html__( 'With image (%s)', 'custom-cigar-auction' ), number_format_i18n( $count_with_image ) ); ?>
            </option>
            <option value="without" <?php selected( $filter_image, 'without' ); ?>>
                <?php printf( esc_html__( 'Missing image (%s)', 'custom-cigar-auction' ), number_format_i18n( $count_without_image ) ); ?>
            </option>
        </select>

        <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search vitola...', 'custom-cigar-auction' ); ?>">

        <?php submit_button( __( 'Filter', 'custom-cigar-auction' ), 'secondary', 'filter', false ); ?>

        <?php if ( $filter_brand || $search || $filter_image ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs' ) ); ?>" class="button">
                <?php esc_html_e( 'Clear', 'custom-cigar-auction' ); ?>
            </a>
        <?php endif; ?>

        <span class="cca-admin-count">
            <?php
            printf(
                esc_html( _n( '%s item', '%s items', $total, 'custom-cigar-auction' ) ),
                number_format_i18n( $total )
            );
            ?>
        </span>
    </form>

    <!-- Table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th class="column-image"><?php esc_html_e( 'Image', 'custom-cigar-auction' ); ?></th>
                <th class="column-brand"><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?></th>
                <th class="column-vitola"><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?></th>
                <th class="column-ring-gauge"><?php esc_html_e( 'Ring Gauge', 'custom-cigar-auction' ); ?></th>
                <th class="column-length"><?php esc_html_e( 'Length', 'custom-cigar-auction' ); ?></th>
                <th class="column-packaging"><?php esc_html_e( 'Packaging', 'custom-cigar-auction' ); ?></th>
                <th class="column-actions"><?php esc_html_e( 'Actions', 'custom-cigar-auction' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $items ) ) : ?>
                <tr>
                    <td colspan="7">
                        <?php
                        if ( ! CCA_Migration::is_migrated() ) {
                            printf(
                                wp_kses(
                                    __( 'No specs found. <a href="%s">Run the migration</a> to import data from CSV.', 'custom-cigar-auction' ),
                                    array( 'a' => array( 'href' => array() ) )
                                ),
                                esc_url( admin_url( 'admin.php?page=cca-cigar-migration' ) )
                            );
                        } else {
                            esc_html_e( 'No specs found.', 'custom-cigar-auction' );
                        }
                        ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ( $items as $item ) : ?>
                    <?php
                    $brand_term = get_term( $item->brand_term_id, 'pa_brand' );
                    $brand_name = ( $brand_term && ! is_wp_error( $brand_term ) ) ? $brand_term->name : __( '(Unknown Brand)', 'custom-cigar-auction' );
                    $packaging  = json_decode( $item->packaging, true );
                    if ( ! is_array( $packaging ) ) {
                        $packaging = array();
                    }
                    $image_id  = ! empty( $item->image_id ) ? absint( $item->image_id ) : 0;
                    $thumb_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
                    $edit_url  = admin_url( 'admin.php?page=cca-cigar-specs&action=edit&spec_id=' . $item->id );
                    ?>
                    <tr data-spec-id="<?php echo esc_attr( $item->id ); ?>">
                        <td class="column-image">
                            <a href="<?php echo esc_url( $edit_url ); ?>" class="cca-thumb-link">
                                <?php if ( $thumb_url ) : ?>
                                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="" class="cca-thumb">
                                <?php else : ?>
                                    <span class="cca-thumb cca-thumb-placeholder" aria-hidden="true">+</span>
                                    <span class="screen-reader-text"><?php esc_html_e( 'Add image', 'custom-cigar-auction' ); ?></span>
                                <?php endif; ?>
                            </a>
                        </td>
                        <td class="column-brand"><?php echo esc_html( $brand_name ); ?></td>
                        <td class="column-vitola">
                            <strong>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs&action=edit&spec_id=' . $item->id ) ); ?>">
                                    <?php echo esc_html( $item->vitola ); ?>
                                </a>
                            </strong>
                        </td>
                        <td class="column-ring-gauge"><?php echo esc_html( $item->ring_gauge ); ?></td>
                        <td class="column-length"><?php echo esc_html( $item->length ); ?></td>
                        <td class="column-packaging">
                            <?php if ( ! empty( $packaging ) ) : ?>
                                <?php echo esc_html( count( $packaging ) ); ?> option<?php echo count( $packaging ) !== 1 ? 's' : ''; ?>
                                <span class="cca-packaging-tooltip" title="<?php echo esc_attr( implode( "\n", $packaging ) ); ?>">(?)</span>
                            <?php else : ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                        <td class="column-actions">
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs&action=edit&spec_id=' . $item->id ) ); ?>" class="button button-small">
                                <?php esc_html_e( 'Edit', 'custom-cigar-auction' ); ?>
                            </a>
                            <button type="button" class="button button-small button-link-delete cca-delete-spec" data-spec-id="<?php echo esc_attr( $item->id ); ?>">
                                <?php esc_html_e( 'Delete', 'custom-cigar-auction' ); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ( $total_pages > 1 ) : ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                $base_url = admin_url( 'admin.php?page=cca-cigar-specs' );
                if ( $filter_brand ) {
                    $base_url = add_query_arg( 'brand_filter', $filter_brand, $base_url );
                }
                if ( $filter_image ) {
                    $base_url = add_query_arg( 'image_filter', $filter_image, $base_url );
                }
                if ( $search ) {
                    $base_url = add_query_arg( 's', $search, $base_url );
                }

                echo paginate_links( array(
                    'base'      => add_query_arg( 'paged', '%#%', $base_url ),
                    'format'    => '',
                    'current'   => $paged,
                    'total'     => $total_pages,
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                ) );
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
