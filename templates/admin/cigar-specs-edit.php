<?php
/**
 * Admin Template: Add / Edit Cigar Spec
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$spec_id = isset( $_GET['spec_id'] ) ? absint( $_GET['spec_id'] ) : 0;
$is_edit = $spec_id > 0;
$spec    = null;

if ( $is_edit ) {
    $spec = CCA_DB::get_spec_by_id( $spec_id );
    if ( ! $spec ) {
        wp_die( __( 'Spec not found.', 'custom-cigar-auction' ) );
    }
}

// Get brand terms for dropdown.
$brand_terms = get_terms( array(
    'taxonomy'   => 'pa_brand',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
) );

if ( is_wp_error( $brand_terms ) ) {
    $brand_terms = array();
}

// Existing values.
$current_brand    = $spec ? $spec->brand_term_id : 0;
$current_vitola   = $spec ? $spec->vitola : '';
$current_rg       = $spec ? $spec->ring_gauge : '';
$current_length   = $spec ? $spec->length : '';
$current_packaging = $spec ? json_decode( $spec->packaging, true ) : array();
if ( ! is_array( $current_packaging ) ) {
    $current_packaging = array();
}
$current_image_id  = $spec && ! empty( $spec->image_id ) ? absint( $spec->image_id ) : 0;
$current_image_url = $current_image_id ? wp_get_attachment_image_url( $current_image_id, 'medium' ) : '';
?>

<div class="wrap">
    <h1>
        <?php
        if ( $is_edit ) {
            esc_html_e( 'Edit Cigar Spec', 'custom-cigar-auction' );
        } else {
            esc_html_e( 'Add New Cigar Spec', 'custom-cigar-auction' );
        }
        ?>
    </h1>

    <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs' ) ); ?>">&larr; <?php esc_html_e( 'Back to Specs List', 'custom-cigar-auction' ); ?></a>

    <?php settings_errors( 'cca_specs' ); ?>

    <form method="post" action="" class="cca-admin-spec-form">
        <?php wp_nonce_field( 'cca_save_spec', 'cca_spec_nonce' ); ?>
        <input type="hidden" name="spec_id" value="<?php echo esc_attr( $spec_id ); ?>">

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="brand_term_id"><?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?> <span class="required">*</span></label>
                </th>
                <td>
                    <?php if ( empty( $brand_terms ) ) : ?>
                        <p class="description" style="color: #d63638;">
                            <?php
                            printf(
                                wp_kses(
                                    __( 'No brands found. <a href="%s">Create brands first</a> via WooCommerce > Attributes > Brand.', 'custom-cigar-auction' ),
                                    array( 'a' => array( 'href' => array() ) )
                                ),
                                esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) )
                            );
                            ?>
                        </p>
                    <?php else : ?>
                        <select name="brand_term_id" id="brand_term_id" required>
                            <option value=""><?php esc_html_e( 'Select Brand', 'custom-cigar-auction' ); ?></option>
                            <?php foreach ( $brand_terms as $term ) : ?>
                                <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $current_brand, $term->term_id ); ?>>
                                    <?php echo esc_html( $term->name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">
                            <?php
                            printf(
                                wp_kses(
                                    __( 'Manage brands via <a href="%s" target="_blank">WooCommerce > Attributes > Brand</a>.', 'custom-cigar-auction' ),
                                    array( 'a' => array( 'href' => array(), 'target' => array() ) )
                                ),
                                esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) )
                            );
                            ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="vitola"><?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?> <span class="required">*</span></label>
                </th>
                <td>
                    <input type="text" name="vitola" id="vitola" class="regular-text" required
                           value="<?php echo esc_attr( $current_vitola ); ?>"
                           placeholder="<?php esc_attr_e( 'e.g. Coronas, Robustos', 'custom-cigar-auction' ); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="ring_gauge"><?php esc_html_e( 'Ring Gauge', 'custom-cigar-auction' ); ?></label>
                </th>
                <td>
                    <input type="text" name="ring_gauge" id="ring_gauge" class="small-text"
                           value="<?php echo esc_attr( $current_rg ); ?>"
                           placeholder="<?php esc_attr_e( 'e.g. 50', 'custom-cigar-auction' ); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="length_val"><?php esc_html_e( 'Length (mm)', 'custom-cigar-auction' ); ?></label>
                </th>
                <td>
                    <input type="text" name="length_val" id="length_val" class="small-text"
                           value="<?php echo esc_attr( $current_length ); ?>"
                           placeholder="<?php esc_attr_e( 'e.g. 150', 'custom-cigar-auction' ); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label><?php esc_html_e( 'Default Image', 'custom-cigar-auction' ); ?></label>
                </th>
                <td>
                    <div class="cca-image-picker" data-has-image="<?php echo $current_image_id ? '1' : '0'; ?>">
                        <div class="cca-image-preview">
                            <?php if ( $current_image_url ) : ?>
                                <img src="<?php echo esc_url( $current_image_url ); ?>" alt="">
                            <?php endif; ?>
                        </div>
                        <input type="hidden" name="image_id" id="cca-image-id" value="<?php echo esc_attr( $current_image_id ); ?>">
                        <p class="cca-image-actions">
                            <button type="button" class="button" id="cca-select-image">
                                <?php echo $current_image_id ? esc_html__( 'Change Image', 'custom-cigar-auction' ) : esc_html__( 'Select Image', 'custom-cigar-auction' ); ?>
                            </button>
                            <button type="button" class="button button-link-delete" id="cca-remove-image" <?php echo $current_image_id ? '' : 'style="display:none"'; ?>>
                                <?php esc_html_e( 'Remove Image', 'custom-cigar-auction' ); ?>
                            </button>
                        </p>
                        <p class="description">
                            <?php esc_html_e( 'This image becomes the default for every instock listing of this brand + vitola.', 'custom-cigar-auction' ); ?>
                        </p>
                    </div>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label><?php esc_html_e( 'Packaging Options', 'custom-cigar-auction' ); ?></label>
                </th>
                <td>
                    <div id="cca-packaging-repeater">
                        <?php if ( ! empty( $current_packaging ) ) : ?>
                            <?php foreach ( $current_packaging as $pkg ) : ?>
                                <div class="cca-packaging-row">
                                    <input type="text" name="packaging[]" class="regular-text" value="<?php echo esc_attr( $pkg ); ?>">
                                    <button type="button" class="button button-small cca-remove-packaging">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="cca-packaging-row">
                                <input type="text" name="packaging[]" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Dress box of 25 cigars', 'custom-cigar-auction' ); ?>">
                                <button type="button" class="button button-small cca-remove-packaging">&times;</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="button" id="cca-add-packaging">
                        + <?php esc_html_e( 'Add Packaging Option', 'custom-cigar-auction' ); ?>
                    </button>
                </td>
            </tr>
        </table>

        <?php submit_button( $is_edit ? __( 'Update Spec', 'custom-cigar-auction' ) : __( 'Add Spec', 'custom-cigar-auction' ) ); ?>
    </form>
</div>
