<?php
/**
 * Accessories Product Form Template (Multi-Step)
 *
 * 4-step form for adding/editing accessory products
 *
 * @package Custom_Cigar_Auction
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// $is_edit and $product_id are set by the parent template (add-accessory.php or edit-accessory.php)

// Load existing product data for edit mode
$form_data = array();

if ( $is_edit && $product_id > 0 ) {
    $product = wc_get_product( $product_id );
    if ( $product ) {
        $form_data = array(
            'title'             => $product->get_name(),
            'short_description' => $product->get_short_description(),
            'price'             => $product->get_regular_price(),
            'stock_qty'         => $product->get_stock_quantity(),
            'featured_image'    => get_post_thumbnail_id( $product_id ),
            'brand'             => 0,
            'location'          => get_post_meta( $product_id, '_cca_product_location', true ),
            'accessory_cat'     => 0,
            'standard_delivery' => 'no',
            'delivery_countries' => get_post_meta( $product_id, '_cca_delivery_countries', true ) ?: array(),
        );

        // Get assigned accessory category
        $assigned_cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
        if ( ! is_wp_error( $assigned_cats ) && ! empty( $assigned_cats ) ) {
            foreach ( $assigned_cats as $cat_id ) {
                if ( 20 !== $cat_id ) {
                    $form_data['accessory_cat'] = $cat_id;
                    break;
                }
            }
            if ( 0 === $form_data['accessory_cat'] && in_array( 20, $assigned_cats, true ) ) {
                $form_data['accessory_cat'] = 20;
            }
        }

        // Get assigned brand
        $assigned_brands = wp_get_post_terms( $product_id, 'product_brand', array( 'fields' => 'ids' ) );
        if ( ! is_wp_error( $assigned_brands ) && ! empty( $assigned_brands ) ) {
            $form_data['brand'] = $assigned_brands[0];
        }

        // Gallery images
        $gallery_ids = $product->get_gallery_image_ids();
        $form_data['gallery_images'] = ! empty( $gallery_ids ) ? implode( ',', $gallery_ids ) : '';

        // Standard delivery from attribute
        $sd_terms = wp_get_post_terms( $product_id, 'pa_standard-delivery-included', array( 'fields' => 'names' ) );
        if ( ! is_wp_error( $sd_terms ) && ! empty( $sd_terms ) ) {
            $form_data['standard_delivery'] = ( strtolower( $sd_terms[0] ) === 'yes' ) ? 'yes' : 'no';
        }
    }
} else {
    // Check for transient data (form errors)
    $transient_data = get_transient( 'cca_accessory_form_data_' . get_current_user_id() );
    if ( $transient_data ) {
        $form_data = $transient_data;
    }
}

$errors = get_transient( 'cca_accessory_form_errors_' . get_current_user_id() );

// Clear transients
if ( ! $is_edit ) {
    delete_transient( 'cca_accessory_form_errors_' . get_current_user_id() );
    delete_transient( 'cca_accessory_form_data_' . get_current_user_id() );
}

// Helper function
if ( ! function_exists( 'cca_acc_get_value' ) ) {
    function cca_acc_get_value( $key, $default = '' ) {
        global $cca_acc_form_data;
        return isset( $cca_acc_form_data[ $key ] ) ? $cca_acc_form_data[ $key ] : $default;
    }
}
$GLOBALS['cca_acc_form_data'] = $form_data;

// Get accessory sub-categories
$accessory_categories = get_terms( array(
    'taxonomy'   => 'product_cat',
    'child_of'   => 20,
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
) );

// Get product brands
$accessory_brands = get_terms( array(
    'taxonomy'   => 'product_brand',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
) );

// Get WooCommerce countries
$countries = WC()->countries->get_countries();
$shipping_countries = WC()->countries->get_shipping_countries();
$saved_delivery_preference = cca_acc_get_value( 'delivery_preference', 'worldwide' );
$saved_delivery_countries = cca_acc_get_value( 'delivery_countries', array() );
if ( ! is_array( $saved_delivery_countries ) ) {
    $saved_delivery_countries = array();
}

$currency_symbol = get_woocommerce_currency_symbol();
?>

<?php do_action( 'dokan_dashboard_wrap_start' ); ?>

<div class="dokan-dashboard-wrap">

    <?php do_action( 'dokan_dashboard_content_before' ); ?>

    <div class="dokan-dashboard-content">

        <header class="dokan-dashboard-header dokan-clearfix">
            <h1 class="entry-title">
                <?php echo $is_edit ? esc_html__( 'Edit Accessory', 'custom-cigar-auction' ) : esc_html__( 'List an Accessory', 'custom-cigar-auction' ); ?>
            </h1>
            <a href="<?php echo esc_url( CCA_Dashboard::get_products_url() ); ?>" class="dokan-btn dokan-btn-default dokan-right">
                <i class="fas fa-arrow-left"></i> <?php esc_html_e( 'Back to Products', 'custom-cigar-auction' ); ?>
            </a>
        </header>

        <div class="cca-auction-form-area">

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

            <!-- Progress Bar -->
            <div class="cca-progress-bar">
                <div class="cca-progress-steps">
                    <div class="cca-step active" data-step="1">
                        <div class="cca-step-number">1</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Accessory Details', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="2">
                        <div class="cca-step-number">2</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Photos', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="3">
                        <div class="cca-step-number">3</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Delivery', 'custom-cigar-auction' ); ?></div>
                    </div>
                    <div class="cca-step-line"></div>
                    <div class="cca-step" data-step="4">
                        <div class="cca-step-number">4</div>
                        <div class="cca-step-label"><?php esc_html_e( 'Pricing & Submit', 'custom-cigar-auction' ); ?></div>
                    </div>
                </div>
            </div>

            <form class="cca-auction-form cca-accessory-form dokan-form-container" method="post" enctype="multipart/form-data">

                <?php wp_nonce_field( 'cca_accessory_form', 'cca_accessory_form_nonce' ); ?>
                <input type="hidden" name="cca_form_type" value="accessory">

                <?php if ( $is_edit ) : ?>
                    <input type="hidden" name="cca_product_id" value="<?php echo esc_attr( $product_id ); ?>">
                <?php endif; ?>

                <!-- ============================================ -->
                <!-- STEP 1: Accessory Details                    -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-1 active" data-step="1">

                    <div class="cca-step-content">

                        <!-- Product Title -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_title">
                                <?php esc_html_e( 'Product Title', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <input
                                    type="text"
                                    id="cca_accessory_title"
                                    name="cca_accessory_title"
                                    class="cca-input"
                                    required
                                    placeholder="<?php esc_attr_e( 'Enter product title...', 'custom-cigar-auction' ); ?>"
                                    value="<?php echo esc_attr( cca_acc_get_value( 'title' ) ); ?>"
                                />
                            </div>
                        </div>

                        <!-- Short Description -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_description">
                                <?php esc_html_e( 'Short Description', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <textarea
                                    name="cca_accessory_description"
                                    id="cca_accessory_description"
                                    rows="4"
                                    class="cca-input cca-textarea"
                                    required
                                    placeholder="<?php esc_attr_e( 'Brief description of the product...', 'custom-cigar-auction' ); ?>"
                                ><?php echo esc_textarea( cca_acc_get_value( 'short_description' ) ); ?></textarea>
                            </div>
                        </div>

                        <!-- Category -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_category">
                                <?php esc_html_e( 'Category', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_accessory_category" id="cca_accessory_category" class="cca-input" required>
                                    <option value=""><?php esc_html_e( 'Select Category', 'custom-cigar-auction' ); ?></option>
                                    <?php if ( ! is_wp_error( $accessory_categories ) ) : ?>
                                        <?php foreach ( $accessory_categories as $cat ) : ?>
                                            <option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( cca_acc_get_value( 'accessory_cat' ), $cat->term_id ); ?>>
                                                <?php echo esc_html( $cat->name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Brand -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_brand">
                                <?php esc_html_e( 'Brand', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_accessory_brand" id="cca_accessory_brand" class="cca-input" required>
                                    <option value=""><?php esc_html_e( 'Select Brand', 'custom-cigar-auction' ); ?></option>
                                    <?php if ( ! is_wp_error( $accessory_brands ) ) : ?>
                                        <?php foreach ( $accessory_brands as $brand ) : ?>
                                            <option value="<?php echo esc_attr( $brand->term_id ); ?>" <?php selected( cca_acc_get_value( 'brand' ), $brand->term_id ); ?>>
                                                <?php echo esc_html( $brand->name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Product Location -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_product_location">
                                <?php esc_html_e( 'Where is the Product currently located?', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_product_location" id="cca_product_location" class="cca-input" required>
                                    <option value=""><?php esc_html_e( 'Select Country', 'custom-cigar-auction' ); ?></option>
                                    <?php foreach ( $countries as $code => $name ) : ?>
                                        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( cca_acc_get_value( 'location' ), $code ); ?>>
                                            <?php echo esc_html( $name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                    </div>

                    <div class="cca-step-actions">
                        <button type="button" class="cca-btn-next" data-next="2">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 2: Photos                               -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-2" data-step="2">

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
                                    <h4><?php esc_html_e( 'Recommended Photos', 'custom-cigar-auction' ); ?></h4>
                                    <ul>
                                        <li><?php esc_html_e( 'Front of the product', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Back of the product', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Close-up of any branding or labels', 'custom-cigar-auction' ); ?></li>
                                        <li><?php esc_html_e( 'Product packaging (if applicable)', 'custom-cigar-auction' ); ?></li>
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
                                        <?php esc_html_e( 'Additional photos showing product details are welcome.', 'custom-cigar-auction' ); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Featured Image -->
                        <div class="cca-upload-section">
                            <h3 class="cca-upload-heading"><?php esc_html_e( 'Featured Image', 'custom-cigar-auction' ); ?></h3>
                            <div class="cca-upload-box">
                                <div class="dokan-feat-image-upload">
                                    <div class="instruction-inside <?php echo cca_acc_get_value( 'featured_image' ) ? 'dokan-hide' : ''; ?>">
                                        <input type="hidden" name="feat_image_id" class="dokan-feat-image-id" value="<?php echo esc_attr( cca_acc_get_value( 'featured_image' ) ); ?>">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <a href="#" class="dokan-feat-image-btn dokan-btn cca-upload-link"><?php esc_html_e( 'Upload Product Image', 'custom-cigar-auction' ); ?></a>
                                    </div>
                                    <div class="image-wrap <?php echo cca_acc_get_value( 'featured_image' ) ? '' : 'dokan-hide'; ?>">
                                        <a class="close dokan-remove-feat-image">&times;</a>
                                        <?php if ( cca_acc_get_value( 'featured_image' ) ) : ?>
                                            <img src="<?php echo esc_url( wp_get_attachment_image_url( cca_acc_get_value( 'featured_image' ), 'medium' ) ); ?>" alt="">
                                        <?php else : ?>
                                            <img src="" alt="">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gallery Images -->
                        <div class="cca-upload-section">
                            <h3 class="cca-upload-heading"><?php esc_html_e( 'Additional Photos', 'custom-cigar-auction' ); ?></h3>
                            <div class="cca-upload-box">
                                <div class="dokan-product-gallery">
                                    <div class="dokan-side-body" id="dokan-product-images">
                                        <div id="product_images_container">
                                            <ul class="product_images dokan-clearfix">
                                                <?php
                                                $gallery_ids = cca_acc_get_value( 'gallery_images' );
                                                if ( $gallery_ids ) {
                                                    $gallery_array = array_filter( explode( ',', $gallery_ids ) );
                                                    foreach ( $gallery_array as $image_id ) {
                                                        $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                                                        if ( $image_url ) {
                                                            echo '<li class="image" data-attachment_id="' . esc_attr( $image_id ) . '">';
                                                            echo '<img src="' . esc_url( $image_url ) . '" />';
                                                            echo '<a href="#" class="action-delete" title="' . esc_attr__( 'Delete image', 'custom-cigar-auction' ) . '">&times;</a>';
                                                            echo '</li>';
                                                        }
                                                    }
                                                }
                                                ?>
                                            </ul>
                                            <input type="hidden" id="product_image_gallery" name="product_image_gallery" value="<?php echo esc_attr( $gallery_ids ); ?>">
                                        </div>
                                        <a href="#" class="add-product-images tips" data-tipsy-position="top" title="<?php esc_attr_e( 'Add gallery images', 'custom-cigar-auction' ); ?>">
                                            <i class="fas fa-plus"></i> <?php esc_html_e( 'Add Images', 'custom-cigar-auction' ); ?>
                                        </a>
                                    </div>
                                </div>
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
                <!-- STEP 3: Shipping & Delivery                  -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-3" data-step="3">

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
                                        <input type="radio" name="cca_standard_delivery" value="yes" <?php checked( cca_acc_get_value( 'standard_delivery', 'no' ), 'yes' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Yes', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_standard_delivery" value="no" <?php checked( cca_acc_get_value( 'standard_delivery', 'no' ), 'no' ); ?> />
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
                        <button type="button" class="cca-btn-prev" data-prev="2">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="button" class="cca-btn-next" data-next="4">
                            <?php esc_html_e( 'Next', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

                <!-- ============================================ -->
                <!-- STEP 4: Pricing, Stock & Submit              -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-4" data-step="4">

                    <div class="cca-step-content">

                        <!-- Hidden defaults -->
                        <input type="hidden" name="post_status" value="pending" />
                        <input type="hidden" name="_visibility" value="visible" />
                        <input type="hidden" name="comment_status" value="open" />

                        <!-- Price -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_price">
                                <?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-price-input-wrap">
                                    <input
                                        type="number"
                                        id="cca_accessory_price"
                                        name="cca_accessory_price"
                                        class="cca-input"
                                        required
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        value="<?php echo esc_attr( cca_acc_get_value( 'price' ) ); ?>"
                                    />
                                    <span class="cca-price-currency"><?php echo esc_html( get_woocommerce_currency() ); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Stock Quantity -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_accessory_stock">
                                <?php esc_html_e( 'Stock Quantity', 'custom-cigar-auction' ); ?>
                                <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <input
                                    type="number"
                                    id="cca_accessory_stock"
                                    name="cca_accessory_stock"
                                    class="cca-input"
                                    required
                                    min="0"
                                    step="1"
                                    placeholder="0"
                                    value="<?php echo esc_attr( cca_acc_get_value( 'stock_qty' ) ); ?>"
                                />
                            </div>
                        </div>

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
                                <input type="checkbox" name="cca_disclaimer_accepted" id="cca_disclaimer_accepted_acc" value="1" required />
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
                        <button type="button" class="cca-btn-prev" data-prev="3">
                            <?php esc_html_e( 'Back', 'custom-cigar-auction' ); ?>
                        </button>
                        <button type="submit" name="cca_accessory_submit" class="cca-btn-submit" value="1">
                            <?php echo $is_edit ? esc_html__( 'Update Accessory', 'custom-cigar-auction' ) : esc_html__( 'Submit Listing', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

            </form>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
