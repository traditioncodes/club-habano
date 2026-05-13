<?php
/**
 * Custom Auction Product Form Template - Multi-Step
 *
 * Complete multi-step form for adding Cuban cigar auction products
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Check if we're in edit mode
global $cca_edit_mode, $cca_edit_data, $form_data;
$is_edit = isset( $cca_edit_mode ) && $cca_edit_mode === true;
$product_id = $is_edit ? $cca_edit_data['product_id'] : 0;

// Get form data - either from edit mode or transients (for errors)
if ( $is_edit && ! empty( $cca_edit_data ) ) {
    $form_data = $cca_edit_data;
} else {
    $form_data = get_transient( 'cca_form_data_' . get_current_user_id() );
}

$errors = get_transient( 'cca_form_errors_' . get_current_user_id() );
$success = isset( $_GET['cca_success'] ) ? sanitize_text_field( $_GET['cca_success'] ) : '';
$created_id = isset( $_GET['created_id'] ) ? absint( $_GET['created_id'] ) : 0;

// Clear transients (only if not edit mode)
if ( ! $is_edit ) {
    delete_transient( 'cca_form_errors_' . get_current_user_id() );
    delete_transient( 'cca_form_data_' . get_current_user_id() );
}

// Helper function to get form value
if ( ! function_exists( 'cca_get_value' ) ) {
    function cca_get_value( $key, $default = '' ) {
        global $form_data;
        return isset( $form_data[ $key ] ) ? $form_data[ $key ] : $default;
    }
}

$currency_symbol = get_woocommerce_currency_symbol();
$countries = WC()->countries->get_countries();
$shipping_countries = WC()->countries->get_shipping_countries();

// Get saved delivery preference and countries for this product (when editing)
$saved_delivery_preference = cca_get_value( 'delivery_preference', 'worldwide' );
$saved_delivery_countries = cca_get_value( 'delivery_countries', array() );
if ( ! is_array( $saved_delivery_countries ) ) {
    $saved_delivery_countries = array_filter( array_map( 'trim', explode( ',', $saved_delivery_countries ) ) );
}

// Contact support URL
$contact_url = home_url( '/contact/' );
$contact_page = get_page_by_path( 'contact' );
if ( ! $contact_page ) {
    $contact_page = get_page_by_path( 'contact-us' );
}
if ( $contact_page ) {
    $contact_url = get_permalink( $contact_page->ID );
}
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php do_action( 'dokan_dashboard_content_before' ); ?>

    <div class="dokan-dashboard-content">

        <header class="dokan-dashboard-header dokan-clearfix">
            <h1 class="entry-title">
                <?php echo $is_edit ? esc_html__( 'Edit your Box of Cigars at Auction', 'custom-cigar-auction' ) : esc_html__( 'List a Box of Cigars at Auction', 'custom-cigar-auction' ); ?>
            </h1>
            <?php if ( $is_edit ) : ?>
                <a href="<?php echo esc_url( CCA_Dashboard::get_products_url() ); ?>" class="dokan-btn dokan-btn-default dokan-right">
                    <i class="fas fa-arrow-left"></i> <?php esc_html_e( 'Back to Products', 'custom-cigar-auction' ); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="cca-auction-form-area">

            <?php // Display errors ?>
            <?php if ( ! empty( $errors ) && is_array( $errors ) ) : ?>
                <div class="dokan-alert dokan-alert-danger">
                    <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                    <strong><?php esc_html_e( 'Error!', 'custom-cigar-auction' ); ?></strong>
                    <ul style="margin: 10px 0 0 20px; list-style: disc;">
                        <?php foreach ( $errors as $error ) : ?>
                            <li><?php echo esc_html( $error ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php // Display success message ?>
            <?php if ( 'created' === $success && $created_id > 0 ) : ?>
                <div class="dokan-alert dokan-alert-success">
                    <button type="button" class="dokan-close" data-dismiss="alert">&times;</button>
                    <strong><?php esc_html_e( 'Success!', 'custom-cigar-auction' ); ?></strong>
                    <?php
                    printf(
                        esc_html__( 'Product "%s" created successfully! Create another or view your products.', 'custom-cigar-auction' ),
                        sprintf(
                            '<a href="%s" target="_blank"><strong>%s</strong></a>',
                            esc_url( get_permalink( $created_id ) ),
                            esc_html( get_the_title( $created_id ) )
                        )
                    );
                    ?>
                    |
                    <a href="<?php echo esc_url( dokan_get_navigation_url( 'products' ) ); ?>">
                        <?php esc_html_e( 'View Products', 'custom-cigar-auction' ); ?>
                    </a>
                </div>
            <?php endif; ?>

            <!-- Progress Bar -->
            <div class="cca-progress-bar">
                <div class="cca-progress-steps">
                    <div class="cca-step active" data-step="1">
                        <div class="cca-step-number">1</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Select Cigar', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="2">
                        <div class="cca-step-number">2</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Box Details', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="3">
                        <div class="cca-step-number">3</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Upload Photos', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="4">
                        <div class="cca-step-number">4</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Storage', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="5">
                        <div class="cca-step-number">5</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Source & Location', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="6">
                        <div class="cca-step-number">6</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Delivery', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="7">
                        <div class="cca-step-number">7</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Review & Submit', 'custom-cigar-auction' ); ?></div>
                    </div>
                </div>
            </div>

            <form class="cca-auction-form dokan-form-container" method="post" enctype="multipart/form-data">

                <?php wp_nonce_field( 'cca_add_auction_product', 'cca_add_auction_product_nonce' ); ?>

                <?php if ( $is_edit ) : ?>
                    <input type="hidden" name="cca_product_id" value="<?php echo esc_attr( $product_id ); ?>">
                <?php endif; ?>

                <!-- Hidden fields -->
                <input type="hidden" name="cca_item_type" value="cuban_cigars" />
                <input type="hidden" name="cca_ring_gauge" id="cca_ring_gauge" value="<?php echo esc_attr( cca_get_value( 'ring_gauge' ) ); ?>" />
                <input type="hidden" name="cca_length" id="cca_length" value="<?php echo esc_attr( cca_get_value( 'length' ) ); ?>" />

                <!-- ============================================ -->
                <!-- STEP 1: Select Cigar (Brand + Vitola)        -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-1 active" data-step="1">

                    <div class="cca-step-content">

                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_brand">
                                <?php esc_html_e( 'Choose Brand/Marca', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_brand" id="cca_brand" class="cca-select" required data-current-value="<?php echo esc_attr( cca_get_value( 'brand' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Loading brands...', 'custom-cigar-auction' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_vitola">
                                <?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_vitola" id="cca_vitola" class="cca-select" required disabled data-current-value="<?php echo esc_attr( cca_get_value( 'vitola' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Select Vitola', 'custom-cigar-auction' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_packaging">
                                <?php esc_html_e( 'Packaging', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_packaging" id="cca_packaging" class="cca-select" required disabled data-current-value="<?php echo esc_attr( cca_get_value( 'packaging' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Select Brand and Vitola first', 'custom-cigar-auction' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="cca-support-message">
                            <i class="fas fa-info-circle"></i>
                            <span>
                                <?php esc_html_e( "Want to list a cigar but can't find it here? Please", 'custom-cigar-auction' ); ?>
                                <a href="<?php echo esc_url( $contact_url ); ?>"><?php esc_html_e( 'Contact Support', 'custom-cigar-auction' ); ?></a>
                            </span>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-next" data-next="2">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 2: Cigar Details                        -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-2" data-step="2">

                    <div class="cca-step-content">

                        <!-- Box Type (was Listing Type) -->
                        <div class="cca-field-row">
                            <label class="cca-field-label">
                                <?php esc_html_e( 'Box Type', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-radio-group">
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_box_type" id="cca_box_type_full" value="full_box" <?php checked( cca_get_value( 'box_type', 'full_box' ), 'full_box' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Full Box', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_box_type" id="cca_box_type_partial" value="partial_box" <?php checked( cca_get_value( 'box_type' ), 'partial_box' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Partial Box', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Year -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_year">
                                <?php esc_html_e( 'Year', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_year" id="cca_year" class="cca-select" required>
                                    <option value=""><?php esc_html_e( 'Select Year', 'custom-cigar-auction' ); ?></option>
                                    <?php
                                    $current_year = date( 'Y' );
                                    for ( $year = $current_year; $year >= 1950; $year-- ) {
                                        printf(
                                            '<option value="%d" %s>%d</option>',
                                            $year,
                                            selected( cca_get_value( 'year' ), $year, false ),
                                            $year
                                        );
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <!-- Box Code -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_box_code">
                                <?php esc_html_e( 'Box Code', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <input
                                    type="text"
                                    name="cca_box_code"
                                    id="cca_box_code"
                                    class="cca-input"
                                    value="<?php echo esc_attr( cca_get_value( 'box_code' ) ); ?>"
                                    placeholder="<?php esc_attr_e( 'Enter Box Code - e.g. BRT OCT 24', 'custom-cigar-auction' ); ?>"
                                />
                            </div>
                        </div>

                        <!-- Serial Number -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_serial_number">
                                <?php esc_html_e( 'Serial Number', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <input
                                    type="text"
                                    name="cca_serial_number"
                                    id="cca_serial_number"
                                    class="cca-input"
                                    value="<?php echo esc_attr( cca_get_value( 'serial_number' ) ); ?>"
                                    placeholder="<?php esc_attr_e( 'Enter Serial Number', 'custom-cigar-auction' ); ?>"
                                />
                            </div>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="1">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="3">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 3: Upload Photos                        -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-3" data-step="3">

                    <div class="cca-step-content">

                        <!-- Image Requirements Instructions -->
                        <div class="cca-image-instructions">
                            <div class="cca-image-instructions-header">
                                <i class="fas fa-camera"></i>
                                <?php esc_html_e( 'Image Requirements', 'custom-cigar-auction' ); ?>
                            </div>
                            <p class="cca-image-instructions-intro">
                                <?php esc_html_e( 'Your photos are the first thing buyers see and directly impact trust and sale price. Clear, high-quality images are required for every listing.', 'custom-cigar-auction' ); ?>
                            </p>
                            <div class="cca-image-instructions-columns">
                                <div class="cca-image-instructions-col">
                                    <h4><?php esc_html_e( 'Required Photos', 'custom-cigar-auction' ); ?></h4>
                                    <ul>
                                        <li><?php esc_html_e( 'Lid open showing the top layer of cigars', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Top of box', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Bottom of box (box date visible)', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Warranty seal (standard light, microprint visible)', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Warranty seal (UV light)', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Serial number (clear and legible)', 'custom-cigar-auction' ); ?></li>
                                    </ul>
                                </div>
                                <div class="cca-image-instructions-col">
                                    <h4><?php esc_html_e( 'Photo Standards', 'custom-cigar-auction' ); ?></h4>
                                    <ul>
                                        <li><?php esc_html_e( 'Original, high-resolution images', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Even lighting, no shadows', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'No filters or edits', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'White background', 'custom-cigar-auction' ); ?></li>
                                    </ul>
                                    <p class="cca-image-instructions-note">
                                        <?php esc_html_e( 'Additional photos showing box details are welcome.', 'custom-cigar-auction' ); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Featured Image Upload -->
                        <div class="cca-upload-section">
                            <div class="cca-upload-heading">
                                <?php esc_html_e( 'Upload Featured Image', 'custom-cigar-auction' ); ?>
                                <span class="cca-upload-info" title="<?php esc_attr_e( 'This will be the main image shown for your listing', 'custom-cigar-auction' ); ?>"><i class="fas fa-info-circle"></i></span>
                            </div>
                            <div class="cca-upload-box">
                                <div class="dokan-feat-image-upload">
                                    <div class="instruction-inside">
                                        <input type="hidden" name="feat_image_id" class="dokan-feat-image-id" value="<?php echo esc_attr( cca_get_value( 'featured_image' ) ); ?>">
                                        <a href="#" class="dokan-feat-image-btn cca-upload-link"><?php esc_html_e( 'Upload featured image', 'custom-cigar-auction' ); ?></a>
                                    </div>
                                    <div class="image-wrap dokan-hide">
                                        <a class="close dokan-remove-feat-image">&times;</a>
                                        <img src="" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gallery Images Upload -->
                        <div class="cca-upload-section">
                            <div class="cca-upload-heading">
                                <?php esc_html_e( 'Additional Photos', 'custom-cigar-auction' ); ?>
                                <span class="cca-upload-info" title="<?php esc_attr_e( 'Add extra photos to show more angles and details', 'custom-cigar-auction' ); ?>"><i class="fas fa-info-circle"></i></span>
                            </div>
                            <div class="cca-upload-box cca-gallery-upload-box">
                                <div class="dokan-product-gallery">
                                    <div class="dokan-side-body" id="dokan-product-images">
                                        <div id="product_images_container">
                                            <ul class="product_images dokan-clearfix">
                                                <li class="add-image add-product-images tips" data-title="<?php esc_attr_e( 'Add gallery image', 'custom-cigar-auction' ); ?>">
                                                    <a href="#" class="add-product-images cca-upload-link"><?php esc_html_e( 'Add additional photos', 'custom-cigar-auction' ); ?></a>
                                                </li>
                                            </ul>
                                            <input type="hidden" id="product_image_gallery" name="product_image_gallery" value="<?php echo esc_attr( cca_get_value( 'gallery_images' ) ); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Hidden auction defaults -->
                    <input type="hidden" name="cca_auction_type" id="cca_auction_type" value="<?php echo esc_attr( cca_get_value( 'auction_type', 'normal' ) ); ?>" />

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="2">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="4">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 4: Storage Conditions                   -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-4" data-step="4">

                    <div class="cca-step-content">

                        <div class="cca-field-row cca-field-row-textarea">
                            <label class="cca-field-label" for="cca_storage_conditions">
                                <?php esc_html_e( 'Storage Conditions', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <textarea
                                    name="cca_storage_conditions"
                                    id="cca_storage_conditions"
                                    class="cca-textarea"
                                    maxlength="200"
                                    rows="4"
                                    placeholder="<?php esc_attr_e( 'Describe how these cigars have been stored - e.g. humidity level, type of humidor, duration...', 'custom-cigar-auction' ); ?>"
                                ><?php echo esc_textarea( cca_get_value( 'storage_conditions' ) ); ?></textarea>
                                <div class="cca-char-count">
                                    <span id="cca_storage_conditions_count">0</span>/200
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="3">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="5">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 5: Source & Location                    -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-5" data-step="5">

                    <div class="cca-step-content">

                        <!-- Cigar Source -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_cigar_source">
                                <?php esc_html_e( 'Cigar Source', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_cigar_source" id="cca_cigar_source" class="cca-select">
                                    <?php
                                    $cigar_sources = array(
                                        ''                       => __( 'Select source', 'custom-cigar-auction' ),
                                        'Shop'                   => __( 'Shop', 'custom-cigar-auction' ),
                                        'Online Retailer'        => __( 'Online Retailer', 'custom-cigar-auction' ),
                                        'La Casa Del Habano'     => __( 'La Casa Del Habano', 'custom-cigar-auction' ),
                                        'La Casa Del Habano Online' => __( 'La Casa Del Habano Online', 'custom-cigar-auction' ),
                                        'Gift'                   => __( 'Gift', 'custom-cigar-auction' ),
                                        'Duty-Free Shop'         => __( 'Duty-Free Shop', 'custom-cigar-auction' ),
                                        'Habanos Festival'       => __( 'Habanos Festival', 'custom-cigar-auction' ),
                                        'Bond Roberts'           => __( 'Bond Roberts', 'custom-cigar-auction' ),
                                        'Other'                  => __( 'Other', 'custom-cigar-auction' ),
                                    );
                                    $saved_source = cca_get_value( 'cigar_source' );
                                    foreach ( $cigar_sources as $value => $label ) :
                                    ?>
                                        <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $saved_source, $value ); ?>><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Country of Purchase (maps to box_location) -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_box_location">
                                <?php esc_html_e( 'Country of Purchase', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_box_location" id="cca_box_location" class="cca-select">
                                    <option value=""><?php esc_html_e( 'Select Country', 'custom-cigar-auction' ); ?></option>
                                    <?php foreach ( $countries as $code => $name ) : ?>
                                        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( cca_get_value( 'box_location' ), $code ); ?>>
                                            <?php echo esc_html( $name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Current Location -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_current_location">
                                <?php esc_html_e( 'Current Location', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_current_location" id="cca_current_location" class="cca-select">
                                    <option value=""><?php esc_html_e( 'Select Country', 'custom-cigar-auction' ); ?></option>
                                    <?php foreach ( $countries as $code => $name ) : ?>
                                        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( cca_get_value( 'current_location' ), $code ); ?>>
                                            <?php echo esc_html( $name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="4">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="6">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 6: Delivery & Shipping                  -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-6" data-step="6">

                    <div class="cca-step-content">

                        <!-- Standard Delivery Included -->
                        <div class="cca-field-row">
                            <label class="cca-field-label">
                                <?php esc_html_e( 'Standard Delivery Included', 'custom-cigar-auction' ); ?>
                                <span class="cca-upload-info" title="<?php esc_attr_e( 'Select Yes if delivery costs are included in the sale price. If No, the buyer will arrange and pay for shipping separately.', 'custom-cigar-auction' ); ?>"><i class="fas fa-info-circle"></i></span>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-radio-group">
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_standard_delivery" value="yes" <?php checked( cca_get_value( 'standard_delivery', 'no' ), 'yes' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Yes', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_standard_delivery" value="no" <?php checked( cca_get_value( 'standard_delivery', 'no' ), 'no' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'No', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Delivering To -->
                        <div class="cca-field-row">
                            <label class="cca-field-label">
                                <?php esc_html_e( 'Delivering To', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-radio-group-vertical">
                                    <!-- Worldwide -->
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_delivery_preference" value="worldwide" <?php checked( $saved_delivery_preference, 'worldwide' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Worldwide', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <!-- EU Countries Only -->
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_delivery_preference" value="eu_only" <?php checked( $saved_delivery_preference, 'eu_only' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'EU Countries Only', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <!-- Not Allowed Delivery Preferences -->
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_delivery_preference" value="not_allowed" <?php checked( $saved_delivery_preference, 'not_allowed' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Not Allowed Delivery Preferences', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <!-- Conditional: Not Allowed country picker -->
                                    <div class="cca-delivery-country-picker" id="cca-not-allowed-picker" style="<?php echo ( $saved_delivery_preference === 'not_allowed' ) ? '' : 'display:none;'; ?>">
                                        <p class="cca-picker-hint"><?php esc_html_e( 'Select countries you will NOT deliver to:', 'custom-cigar-auction' ); ?></p>
                                        <div class="cca-multiselect" id="cca-not-allowed-multiselect">
                                            <div class="cca-multiselect-tags" id="cca-not-allowed-tags">
                                                <?php if ( $saved_delivery_preference === 'not_allowed' ) :
                                                    foreach ( $saved_delivery_countries as $code ) :
                                                        if ( isset( $shipping_countries[ $code ] ) ) : ?>
                                                            <span class="cca-tag" data-value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $shipping_countries[ $code ] ); ?><button type="button" class="cca-tag-remove">&times;</button></span>
                                                        <?php endif;
                                                    endforeach;
                                                endif; ?>
                                                <input type="text" class="cca-multiselect-input cca-country-filter" placeholder="<?php esc_attr_e( 'Search countries...', 'custom-cigar-auction' ); ?>" />
                                            </div>
                                            <div class="cca-multiselect-dropdown">
                                                <div class="cca-dropdown-list">
                                                    <?php foreach ( $shipping_countries as $code => $name ) : ?>
                                                        <label class="cca-dropdown-item" data-country="<?php echo esc_attr( strtolower( $name ) ); ?>">
                                                            <input type="checkbox" name="cca_delivery_countries[]" value="<?php echo esc_attr( $code ); ?>" class="cca-country-checkbox" <?php checked( $saved_delivery_preference === 'not_allowed' && in_array( $code, $saved_delivery_countries, true ) ); ?> />
                                                            <span><?php echo esc_html( $name ); ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Allowed Delivery Preferences -->
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_delivery_preference" value="allowed" <?php checked( $saved_delivery_preference, 'allowed' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Allowed Delivery Preferences', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <!-- Conditional: Allowed country picker -->
                                    <div class="cca-delivery-country-picker" id="cca-allowed-picker" style="<?php echo ( $saved_delivery_preference === 'allowed' ) ? '' : 'display:none;'; ?>">
                                        <p class="cca-picker-hint"><?php esc_html_e( 'Select countries you WILL deliver to:', 'custom-cigar-auction' ); ?></p>
                                        <div class="cca-multiselect" id="cca-allowed-multiselect">
                                            <div class="cca-multiselect-tags" id="cca-allowed-tags">
                                                <?php if ( $saved_delivery_preference === 'allowed' ) :
                                                    foreach ( $saved_delivery_countries as $code ) :
                                                        if ( isset( $shipping_countries[ $code ] ) ) : ?>
                                                            <span class="cca-tag" data-value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $shipping_countries[ $code ] ); ?><button type="button" class="cca-tag-remove">&times;</button></span>
                                                        <?php endif;
                                                    endforeach;
                                                endif; ?>
                                                <input type="text" class="cca-multiselect-input cca-country-filter" placeholder="<?php esc_attr_e( 'Search countries...', 'custom-cigar-auction' ); ?>" />
                                            </div>
                                            <div class="cca-multiselect-dropdown">
                                                <div class="cca-dropdown-list">
                                                    <?php foreach ( $shipping_countries as $code => $name ) : ?>
                                                        <label class="cca-dropdown-item" data-country="<?php echo esc_attr( strtolower( $name ) ); ?>">
                                                            <input type="checkbox" name="cca_delivery_countries[]" value="<?php echo esc_attr( $code ); ?>" class="cca-country-checkbox" <?php checked( $saved_delivery_preference === 'allowed' && in_array( $code, $saved_delivery_countries, true ) ); ?> />
                                                            <span><?php echo esc_html( $name ); ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="5">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="7">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 7: Review & Submit                      -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-7" data-step="7">

                    <div class="cca-step-content">

                        <!-- Hidden defaults -->
                        <input type="hidden" name="post_status" value="pending" />
                        <input type="hidden" name="_visibility" value="visible" />
                        <input type="hidden" name="comment_status" value="open" />

                        <!-- Start Price (Opening Price) -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_opening_price">
                                <?php esc_html_e( 'Start Price', 'custom-cigar-auction' ); ?>
                                <span class="cca-upload-info" title="<?php esc_attr_e( 'The starting bid price for the auction', 'custom-cigar-auction' ); ?>"><i class="fas fa-info-circle"></i></span>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-price-input-wrap">
                                    <input
                                        type="number"
                                        name="cca_opening_price"
                                        id="cca_opening_price"
                                        class="cca-input"
                                        value="<?php echo esc_attr( cca_get_value( 'opening_price' ) ); ?>"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        required
                                    />
                                    <span class="cca-price-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Reserve Price (Lowest Price) -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_lowest_price">
                                <?php esc_html_e( 'Reserve Price', 'custom-cigar-auction' ); ?>
                                <span class="cca-upload-info" title="<?php esc_attr_e( 'The minimum price you are willing to accept', 'custom-cigar-auction' ); ?>"><i class="fas fa-info-circle"></i></span>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-price-input-wrap">
                                    <input
                                        type="number"
                                        name="cca_lowest_price"
                                        id="cca_lowest_price"
                                        class="cca-input"
                                        value="<?php echo esc_attr( cca_get_value( 'lowest_price' ) ); ?>"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                    />
                                    <span class="cca-price-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Enable Buy Now -->
                        <div class="cca-field-row">
                            <label class="cca-field-label">
                                <?php esc_html_e( 'Enable Buy Now', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-radio-group">
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_enable_buy_now" id="cca_enable_buy_now_yes" value="yes" <?php checked( cca_get_value( 'enable_buy_now', 'no' ), 'yes' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Yes', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_enable_buy_now" id="cca_enable_buy_now_no" value="no" <?php checked( cca_get_value( 'enable_buy_now', 'no' ), 'no' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'No', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Buy Now Price (shown only when Enable Buy Now = Yes) -->
                        <div class="cca-field-row cca-buy-now-price-row" id="cca-buy-now-price-row" style="display: none;">
                            <label class="cca-field-label" for="cca_buy_now_price">
                                <?php esc_html_e( 'Buy Now Price', 'custom-cigar-auction' ); ?>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-price-input-wrap">
                                    <input
                                        type="number"
                                        name="cca_buy_now_price"
                                        id="cca_buy_now_price"
                                        class="cca-input"
                                        value="<?php echo esc_attr( cca_get_value( 'buy_now_price' ) ); ?>"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                    />
                                    <span class="cca-price-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Proxy Bidding (always enabled, hidden from user) -->
                        <input type="hidden" name="cca_proxy_bidding" value="yes" />

                        <!-- Hidden listing type field (set by JS based on Enable Buy Now) -->
                        <input type="hidden" name="cca_listing_type" id="cca_listing_type" value="<?php echo esc_attr( cca_get_value( 'listing_type', 'auction' ) ); ?>" />

                        <!-- Listing Disclaimer -->
                        <?php
                        $terms_url = get_privacy_policy_url();
                        $terms_page = get_page_by_path( 'terms-and-conditions' );
                        if ( ! $terms_page ) {
                            $terms_page = get_page_by_path( 'terms-conditions' );
                        }
                        if ( $terms_page ) {
                            $terms_url = get_permalink( $terms_page->ID );
                        }
                        ?>
                        <div class="cca-disclaimer-section">
                            <label class="cca-disclaimer-label">
                                <input type="checkbox" name="cca_disclaimer_accepted" id="cca_disclaimer_accepted" value="1" required />
                                <span class="cca-disclaimer-text">
                                    I confirm that all information in my listing is accurate and that I have read and agreed to the
                                    <a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener">Terms and Conditions</a>
                                    specifically section 47.
                                    <br><br>
                                    I understand and agree that Club Habano is a marketplace platform and not responsible for the handling or shipment of cigars. The shipping process is exclusively between the buyer and seller.
                                    <br><br>
                                    I further acknowledge that all customs, import/export laws, duties, taxes, and legal compliance are solely the responsibility of the buyer and seller, and that Club Habano bears no liability for seizures, delays, or legal issues arising from the shipment.
                                    <br><br>
                                    By proceeding, I release and hold harmless Club Habano from any claims related to shipping, delivery, or legal compliance.
                                </span>
                            </label>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-prev" data-prev="6">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="submit" name="cca_create_product" class="cca-btn-submit" value="1">
                            <?php esc_html_e( 'Submit Listing', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

            </form>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
