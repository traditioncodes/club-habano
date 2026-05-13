<?php
/**
 * Cigar Auctions Product Listing Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current vendor products
$current_user = get_current_user_id();
$paged = isset( $_GET['pagenum'] ) ? absint( $_GET['pagenum'] ) : 1;
$per_page = 20;

$args = array(
    'post_type'      => 'product',
    'post_status'    => array( 'publish', 'draft', 'pending' ),
    'author'         => $current_user,
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => array(
        array(
            'key'     => '_cca_item_type',
            'compare' => 'EXISTS',
        ),
    ),
);

$products_query = new WP_Query( $args );
$total_products = $products_query->found_posts;

// Check for success message
$message = isset( $_GET['message'] ) ? sanitize_text_field( $_GET['message'] ) : '';
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php do_action( 'dokan_dashboard_content_before' ); ?>

    <div class="dokan-dashboard-content">

        <header class="dokan-dashboard-header dokan-clearfix">
            <h1 class="entry-title">
                <?php esc_html_e( 'Cigar Auctions', 'custom-cigar-auction' ); ?>
                <span class="count">(<?php echo esc_html( $total_products ); ?>)</span>
            </h1>
            <a href="<?php echo esc_url( CCA_Dashboard::get_add_url() ); ?>" class="dokan-btn dokan-btn-theme dokan-right">
                <i class="fas fa-plus"></i> <?php esc_html_e( 'Add New Auction', 'custom-cigar-auction' ); ?>
            </a>
        </header>

        <?php // Success message ?>
        <?php if ( 'product_added' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your auction listing has been created successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( 'product_updated' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your auction listing has been updated successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( 'product_deleted' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Product deleted successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php do_action( 'cca_product_listing_before_table' ); ?>

        <div class="cca-products-listing">

            <?php if ( $products_query->have_posts() ) : ?>

                <table class="dokan-table dokan-table-striped product-listing-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Image', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Title', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Year', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'custom-cigar-auction' ); ?></th>
                            <th class="text-center"><?php esc_html_e( 'Actions', 'custom-cigar-auction' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        while ( $products_query->have_posts() ) :
                            $products_query->the_post();
                            $product_id = get_the_ID();
                            $product = wc_get_product( $product_id );

                            // Get custom meta
                            $brand = get_post_meta( $product_id, '_cca_brand', true );
                            $vitola = get_post_meta( $product_id, '_cca_vitola', true );
                            $year = get_post_meta( $product_id, '_cca_year', true );
                            $status = get_post_status();

                            // Get thumbnail
                            $thumbnail_id = get_post_thumbnail_id( $product_id );
                            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'thumbnail' ) : wc_placeholder_img_src();

                            // Status badge
                            $status_class = 'pending' === $status ? 'warning' : ( 'publish' === $status ? 'success' : 'danger' );
                            $status_label = ucfirst( $status );
                            ?>
                            <tr>
                                <td>
                                    <img src="<?php echo esc_url( $thumbnail_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td>
                                    <strong><?php echo esc_html( get_the_title() ); ?></strong>
                                </td>
                                <td><?php echo esc_html( $brand ? $brand : '—' ); ?></td>
                                <td><?php echo esc_html( $vitola ? $vitola : '—' ); ?></td>
                                <td><?php echo esc_html( $year ? $year : '—' ); ?></td>
                                <td>
                                    <span class="dokan-label dokan-label-<?php echo esc_attr( $status_class ); ?>">
                                        <?php echo esc_html( $status_label ); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo esc_url( CCA_Dashboard::get_edit_url( $product_id ) ); ?>" class="dokan-btn dokan-btn-sm dokan-btn-theme" title="<?php esc_attr_e( 'Edit', 'custom-cigar-auction' ); ?>">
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
                // Pagination
                $total_pages = $products_query->max_num_pages;
                if ( $total_pages > 1 ) :
                    ?>
                    <div class="dokan-pagination-container">
                        <?php
                        $pagination_args = array(
                            'current'   => $paged,
                            'total'     => $total_pages,
                            'base'      => add_query_arg( 'pagenum', '%#%' ),
                            'type'      => 'list',
                            'prev_text' => __( '&laquo; Previous', 'custom-cigar-auction' ),
                            'next_text' => __( 'Next &raquo;', 'custom-cigar-auction' ),
                        );
                        echo paginate_links( $pagination_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        ?>
                    </div>
                <?php endif; ?>

            <?php else : ?>

                <div class="dokan-error">
                    <p><?php esc_html_e( 'No auction listings found. Create your first listing!', 'custom-cigar-auction' ); ?></p>
                    <a href="<?php echo esc_url( CCA_Dashboard::get_add_url() ); ?>" class="dokan-btn dokan-btn-theme">
                        <i class="fas fa-plus"></i> <?php esc_html_e( 'Add New Auction', 'custom-cigar-auction' ); ?>
                    </a>
                </div>

            <?php endif; ?>

            <?php wp_reset_postdata(); ?>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
