<?php
/**
 * Accessories Product Listing Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current vendor's accessory products
$current_user = get_current_user_id();
$paged        = isset( $_GET['pagenum'] ) ? absint( $_GET['pagenum'] ) : 1;
$per_page     = 20;

// Get all accessory category IDs (parent 20 + children)
$accessories_parent_id = 20;
$child_term_ids = get_terms( array(
    'taxonomy'   => 'product_cat',
    'child_of'   => $accessories_parent_id,
    'hide_empty' => false,
    'fields'     => 'ids',
) );
$accessory_cat_ids = is_wp_error( $child_term_ids )
    ? array( $accessories_parent_id )
    : array_merge( array( $accessories_parent_id ), $child_term_ids );

$args = array(
    'post_type'      => 'product',
    'post_status'    => array( 'publish', 'draft', 'pending' ),
    'author'         => $current_user,
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'tax_query'      => array(
        array(
            'taxonomy' => 'product_cat',
            'field'    => 'term_id',
            'terms'    => $accessory_cat_ids,
            'operator' => 'IN',
        ),
    ),
);

$products_query = new WP_Query( $args );
$total_products = $products_query->found_posts;

$message = isset( $_GET['message'] ) ? sanitize_text_field( $_GET['message'] ) : '';
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php do_action( 'dokan_dashboard_content_before' ); ?>

    <div class="dokan-dashboard-content">

        <header class="dokan-dashboard-header dokan-clearfix">
            <h1 class="entry-title">
                <?php esc_html_e( 'Accessories', 'custom-cigar-auction' ); ?>
                <span class="count">(<?php echo esc_html( $total_products ); ?>)</span>
            </h1>
            <a href="<?php echo esc_url( CCA_Dashboard::get_accessories_add_url() ); ?>" class="dokan-btn dokan-btn-theme dokan-right">
                <i class="fas fa-plus"></i> <?php esc_html_e( 'Add New Accessory', 'custom-cigar-auction' ); ?>
            </a>
        </header>

        <?php if ( 'accessory_added' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your accessory has been listed successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( 'accessory_updated' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your accessory has been updated successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( 'product_deleted' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Accessory deleted successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <div class="cca-products-listing">

            <?php if ( $products_query->have_posts() ) : ?>

                <table class="dokan-table dokan-table-striped product-listing-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Image', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Title', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Category', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Stock', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                            <th class="text-center"><?php esc_html_e( 'Actions', 'custom-cigar-auction' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        while ( $products_query->have_posts() ) :
                            $products_query->the_post();
                            $product_id = get_the_ID();
                            $product    = wc_get_product( $product_id );

                            if ( ! $product ) {
                                continue;
                            }

                            // Get category
                            $categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'names' ) );
                            $category_name = ! empty( $categories ) ? implode( ', ', $categories ) : '—';

                            // Get thumbnail
                            $thumbnail_id  = get_post_thumbnail_id( $product_id );
                            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'thumbnail' ) : wc_placeholder_img_src();

                            // Status
                            $status       = get_post_status();
                            $status_class = 'pending' === $status ? 'warning' : ( 'publish' === $status ? 'success' : 'danger' );
                            $status_label = ucfirst( $status );

                            // Stock
                            $stock_qty = $product->get_stock_quantity();
                            $stock_display = null !== $stock_qty ? $stock_qty : '—';
                            ?>
                            <tr>
                                <td>
                                    <img src="<?php echo esc_url( $thumbnail_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td>
                                    <strong><?php echo esc_html( get_the_title() ); ?></strong>
                                </td>
                                <td><?php echo esc_html( $category_name ); ?></td>
                                <td><?php echo wp_kses_post( $product->get_price_html() ); ?></td>
                                <td><?php echo esc_html( $stock_display ); ?></td>
                                <td>
                                    <span class="dokan-label dokan-label-<?php echo esc_attr( $status_class ); ?>">
                                        <?php echo esc_html( $status_label ); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo esc_url( CCA_Dashboard::get_accessories_edit_url( $product_id ) ); ?>" class="dokan-btn dokan-btn-sm dokan-btn-theme" title="<?php esc_attr_e( 'Edit', 'custom-cigar-auction' ); ?>">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="dokan-btn dokan-btn-sm dokan-btn-default" title="<?php esc_attr_e( 'View', 'custom-cigar-auction' ); ?>" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="#" class="dokan-btn dokan-btn-sm dokan-btn-danger cca-delete-product" data-product-id="<?php echo esc_attr( $product_id ); ?>" title="<?php esc_attr_e( 'Delete', 'custom-cigar-auction' ); ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php
                $total_pages = $products_query->max_num_pages;
                if ( $total_pages > 1 ) :
                    ?>
                    <div class="dokan-pagination-container">
                        <?php
                        echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            'current'   => $paged,
                            'total'     => $total_pages,
                            'base'      => add_query_arg( 'pagenum', '%#%' ),
                            'type'      => 'list',
                            'prev_text' => __( '&laquo; Previous', 'custom-cigar-auction' ),
                            'next_text' => __( 'Next &raquo;', 'custom-cigar-auction' ),
                        ) );
                        ?>
                    </div>
                <?php endif; ?>

            <?php else : ?>

                <div class="cca-empty-state">
                    <p><i class="fas fa-info-circle cca-empty-state-icon"></i> <?php esc_html_e( 'No accessories found. List your first accessory!', 'custom-cigar-auction' ); ?></p>
                </div>

            <?php endif; ?>

            <?php wp_reset_postdata(); ?>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
