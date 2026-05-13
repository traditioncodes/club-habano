<?php
/**
 * Products Landing Page Template
 *
 * Unified landing page with action cards and combined product listing.
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user = get_current_user_id();
$paged        = isset( $_GET['pagenum'] ) ? absint( $_GET['pagenum'] ) : 1;
$per_page     = 20;
$message      = isset( $_GET['message'] ) ? sanitize_text_field( $_GET['message'] ) : '';

// Permission checks
$has_permission_manager = class_exists( 'MD_Permission_Manager' );
$can_sell               = $has_permission_manager ? MD_Permission_Manager::can_user( $current_user, 'md_can_sell' ) : true;
$can_list_auctions      = $has_permission_manager ? MD_Permission_Manager::can_user( $current_user, 'md_can_list_auctions' ) : true;
$can_sell_accessories   = $has_permission_manager ? MD_Permission_Manager::can_user( $current_user, 'md_can_sell_accessories' ) : true;
$can_buy_now            = $has_permission_manager ? MD_Permission_Manager::can_user( $current_user, 'md_can_buy_now' ) : true;

// Query all vendor products
$args = array(
    'post_type'      => 'product',
    'post_status'    => array( 'publish', 'draft', 'pending' ),
    'author'         => $current_user,
    'posts_per_page' => $per_page,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
);

$products_query = new WP_Query( $args );
$total_products = $products_query->found_posts;

// Accessories category parent ID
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
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php do_action( 'dokan_dashboard_content_before' ); ?>

    <div class="dokan-dashboard-content">

        <?php do_action( 'dokan_dashboard_content_inside_before' ); ?>

        <header class="dokan-dashboard-header dokan-clearfix">
            <h1 class="entry-title">
                <?php esc_html_e( 'Products', 'custom-cigar-auction' ); ?>
                <span class="count">(<?php echo esc_html( $total_products ); ?>)</span>
            </h1>
        </header>

        <?php // Success messages ?>
        <?php if ( in_array( $message, array( 'product_added', 'accessory_added' ), true ) ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your listing has been created successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( in_array( $message, array( 'product_updated', 'accessory_updated' ), true ) ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Your listing has been updated successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <?php if ( 'product_deleted' === $message ) : ?>
            <div class="dokan-alert dokan-alert-success">
                <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'Product deleted successfully!', 'custom-cigar-auction' ); ?>
            </div>
        <?php endif; ?>

        <!-- Action Cards -->
        <div class="cca-product-actions">

            <?php // Cigar Auctions card ?>
            <?php if ( $can_sell && $can_list_auctions ) : ?>
                <a href="<?php echo esc_url( CCA_Dashboard::get_add_url() ); ?>" class="cca-action-card">
                    <div class="cca-action-card__icon"><i class="fas fa-gavel"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Cigar Auctions', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'Create a new auction listing', 'custom-cigar-auction' ); ?></p>
                    </div>
                </a>
            <?php else : ?>
                <div class="cca-action-card cca-action-card--disabled" title="<?php esc_attr_e( 'Requires Connoisseur subscription or higher', 'custom-cigar-auction' ); ?>">
                    <div class="cca-action-card__icon"><i class="fas fa-gavel"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Cigar Auctions', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'Requires Connoisseur subscription', 'custom-cigar-auction' ); ?></p>
                    </div>
                    <span class="cca-action-card__lock"><i class="fas fa-lock"></i></span>
                </div>
            <?php endif; ?>

            <?php // Accessories card ?>
            <?php if ( $can_sell && $can_sell_accessories ) : ?>
                <a href="<?php echo esc_url( CCA_Dashboard::get_accessories_add_url() ); ?>" class="cca-action-card">
                    <div class="cca-action-card__icon"><i class="fas fa-box-open"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Accessories', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'List a new accessory for sale', 'custom-cigar-auction' ); ?></p>
                    </div>
                </a>
            <?php else : ?>
                <div class="cca-action-card cca-action-card--disabled" title="<?php esc_attr_e( 'Requires admin approval', 'custom-cigar-auction' ); ?>">
                    <div class="cca-action-card__icon"><i class="fas fa-box-open"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Accessories', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'Contact admin for access', 'custom-cigar-auction' ); ?></p>
                    </div>
                    <span class="cca-action-card__lock"><i class="fas fa-lock"></i></span>
                </div>
            <?php endif; ?>

            <?php // Buy Now Cigars card ?>
            <?php if ( $can_sell && $can_buy_now ) : ?>
                <a href="<?php echo esc_url( CCA_Dashboard::get_buy_now_add_url() ); ?>" class="cca-action-card">
                    <div class="cca-action-card__icon"><i class="fas fa-tag"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Buy Now Cigars', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'List a cigar for immediate sale', 'custom-cigar-auction' ); ?></p>
                    </div>
                </a>
            <?php else : ?>
                <div class="cca-action-card cca-action-card--disabled" title="<?php esc_attr_e( 'Requires Gentleman subscription or higher', 'custom-cigar-auction' ); ?>">
                    <div class="cca-action-card__icon"><i class="fas fa-tag"></i></div>
                    <div class="cca-action-card__content">
                        <h3><?php esc_html_e( 'Buy Now Cigars', 'custom-cigar-auction' ); ?></h3>
                        <p><?php esc_html_e( 'Requires Gentleman subscription', 'custom-cigar-auction' ); ?></p>
                    </div>
                    <span class="cca-action-card__lock"><i class="fas fa-lock"></i></span>
                </div>
            <?php endif; ?>

        </div>

        <!-- Combined Product Listing -->
        <div class="cca-products-listing">

            <?php if ( $products_query->have_posts() ) : ?>

                <table class="dokan-table dokan-table-striped product-listing-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Image', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Title', 'custom-cigar-auction' ); ?></th>
                            <th><?php esc_html_e( 'Type', 'custom-cigar-auction' ); ?></th>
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

                            // Detect product type
                            $item_type = get_post_meta( $product_id, '_cca_item_type', true );
                            $product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
                            $is_accessory = ! empty( array_intersect( $product_categories, $accessory_cat_ids ) );

                            if ( 'accessory' === $item_type || $is_accessory ) {
                                $type_label = __( 'Accessory', 'custom-cigar-auction' );
                                $type_class = 'accessory';
                                $edit_url   = CCA_Dashboard::get_accessories_edit_url( $product_id );
                            } elseif ( 'buy_now_cigar' === $item_type ) {
                                $type_label = __( 'Buy Now', 'custom-cigar-auction' );
                                $type_class = 'buynow';
                                $edit_url   = CCA_Dashboard::get_buy_now_edit_url( $product_id );
                            } elseif ( $item_type && 'accessory' !== $item_type ) {
                                $type_label = __( 'Auction', 'custom-cigar-auction' );
                                $type_class = 'auction';
                                $edit_url   = CCA_Dashboard::get_edit_url( $product_id );
                            } else {
                                $type_label = __( 'Buy Now', 'custom-cigar-auction' );
                                $type_class = 'buynow';
                                $edit_url   = '#';
                            }

                            // Check if this is a live auction (cannot edit or delete)
                            $is_live_auction = function_exists( 'cca_is_active_auction' ) && cca_is_active_auction( $product_id );

                            // Thumbnail
                            $thumbnail_id  = get_post_thumbnail_id( $product_id );
                            $thumbnail_url = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'thumbnail' ) : wc_placeholder_img_src();

                            // Status
                            $status       = get_post_status();
                            $status_class = 'pending' === $status ? 'warning' : ( 'publish' === $status ? 'success' : 'danger' );
                            $status_label = ucfirst( $status );
                            ?>
                            <tr data-product-id="<?php echo esc_attr( $product_id ); ?>">
                                <td>
                                    <img src="<?php echo esc_url( $thumbnail_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                </td>
                                <td>
                                    <strong><?php echo esc_html( get_the_title() ); ?></strong>
                                </td>
                                <td>
                                    <span class="cca-type-badge cca-type-badge--<?php echo esc_attr( $type_class ); ?>">
                                        <?php echo esc_html( $type_label ); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="dokan-label dokan-label-<?php echo esc_attr( $status_class ); ?>">
                                        <?php echo esc_html( $status_label ); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ( $is_live_auction ) : ?>
                                        <span class="dokan-label dokan-label-info" style="font-size: 11px;" title="<?php esc_attr_e( 'This auction is live and cannot be edited or deleted', 'custom-cigar-auction' ); ?>">
                                            <i class="fas fa-broadcast-tower"></i> <?php esc_html_e( 'Live', 'custom-cigar-auction' ); ?>
                                        </span>
                                    <?php else : ?>
                                        <?php if ( '#' !== $edit_url ) : ?>
                                            <a href="<?php echo esc_url( $edit_url ); ?>" class="dokan-btn dokan-btn-sm dokan-btn-theme" title="<?php esc_attr_e( 'Edit', 'custom-cigar-auction' ); ?>">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="#" class="dokan-btn dokan-btn-sm dokan-btn-danger cca-delete-product" data-product-id="<?php echo esc_attr( $product_id ); ?>" title="<?php esc_attr_e( 'Delete', 'custom-cigar-auction' ); ?>">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="dokan-btn dokan-btn-sm dokan-btn-default" title="<?php esc_attr_e( 'View', 'custom-cigar-auction' ); ?>" target="_blank">
                                        <i class="fas fa-eye"></i>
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
                    <p><i class="fas fa-info-circle cca-empty-state-icon"></i> <?php esc_html_e( 'No products found. Use the buttons above to create your first listing!', 'custom-cigar-auction' ); ?></p>
                </div>

            <?php endif; ?>

            <?php wp_reset_postdata(); ?>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>

<script>
jQuery(function($) {
    $(document).on('click', '.cca-delete-product', function(e) {
        e.preventDefault();

        var productId = $(this).data('product-id');
        var $button = $(this);
        var $row = $button.closest('tr');

        if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this product? This action cannot be undone.', 'custom-cigar-auction' ) ); ?>')) {
            return;
        }

        $button.prop('disabled', true).addClass('loading');

        $.ajax({
            url: ccaAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'cca_delete_product',
                product_id: productId,
                nonce: ccaAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $row.fadeOut(300, function() {
                        $(this).remove();
                        if ($('.product-listing-table tbody tr').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert('Error: ' + (response.data.message || 'Could not delete product'));
                    $button.prop('disabled', false).removeClass('loading');
                }
            },
            error: function() {
                alert('Error: Could not delete product. Please try again.');
                $button.prop('disabled', false).removeClass('loading');
            }
        });
    });
});
</script>
