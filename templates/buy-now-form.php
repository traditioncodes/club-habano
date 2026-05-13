<?php
/**
 * Buy Now Cigars Form Template
 *
 * 4-step form for listing cigars for immediate sale.
 * Steps: Select Cigar → Cigar Details → Delivery → Price & Submit
 *
 * @package Custom_Cigar_Auction
 * @version 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Edit mode detection
global $cca_edit_mode, $cca_edit_data, $form_data;
$is_edit = isset( $cca_edit_mode ) && $cca_edit_mode === true;

// Form data: edit mode data or transients from form submission errors
$form_data = array();
if ( $is_edit && ! empty( $cca_edit_data ) ) {
    $form_data = $cca_edit_data;
} else {
    $transient_data = get_transient( 'cca_buy_now_form_data_' . get_current_user_id() );
    if ( $transient_data ) {
        $form_data = $transient_data;
        delete_transient( 'cca_buy_now_form_data_' . get_current_user_id() );
    }
}

// Errors
$errors = get_transient( 'cca_buy_now_form_errors_' . get_current_user_id() );
if ( $errors ) {
    delete_transient( 'cca_buy_now_form_errors_' . get_current_user_id() );
}

// Success message
$success    = isset( $_GET['message'] ) ? sanitize_text_field( $_GET['message'] ) : '';
$created_id = isset( $_GET['created_id'] ) ? absint( $_GET['created_id'] ) : 0;

// Helper function
function cca_bn_get_value( $key, $default = '' ) {
    global $form_data;
    return isset( $form_data[ $key ] ) ? $form_data[ $key ] : $default;
}

$currency_symbol = get_woocommerce_currency_symbol();
$shipping_countries = WC()->countries->get_shipping_countries();

// Get saved delivery preference and countries (for editing)
$saved_delivery_preference = cca_bn_get_value( 'delivery_preference', 'worldwide' );
$saved_delivery_countries  = cca_bn_get_value( 'delivery_countries', array() );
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
                <?php echo $is_edit ? esc_html__( 'Edit your Buy Now Box of Cigars', 'custom-cigar-auction' ) : esc_html__( 'List a Buy Now Box of Cigars', 'custom-cigar-auction' ); ?>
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

            <!-- Progress Bar -->
            <div class="cca-progress-bar">
                <div class="cca-progress-steps">
                    <div class="cca-step active" data-step="1">
                        <span class="cca-step-number">1</span>
                        <span class="cca-step-label"><?php esc_html_e( 'Select Cigar', 'custom-cigar-auction' ); ?></span>
                    </div>
                    <span class="cca-step-line"></span>
                    <div class="cca-step" data-step="2">
                        <span class="cca-step-number">2</span>
                        <span class="cca-step-label"><?php esc_html_e( 'Cigar Details', 'custom-cigar-auction' ); ?></span>
                    </div>
                    <span class="cca-step-line"></span>
                    <div class="cca-step" data-step="3">
                        <span class="cca-step-number">3</span>
                        <span class="cca-step-label"><?php esc_html_e( 'Delivery', 'custom-cigar-auction' ); ?></span>
                    </div>
                    <span class="cca-step-line"></span>
                    <div class="cca-step" data-step="4">
                        <span class="cca-step-number">4</span>
                        <span class="cca-step-label"><?php esc_html_e( 'Price & Submit', 'custom-cigar-auction' ); ?></span>
                    </div>
                </div>
            </div>

            <form method="POST" class="cca-auction-form" enctype="multipart/form-data">
                <?php wp_nonce_field( 'cca_add_buy_now_product', 'cca_add_buy_now_product_nonce' ); ?>
                <input type="hidden" name="cca_item_type" value="buy_now_cigar" />
                <?php if ( $is_edit && ! empty( $form_data['product_id'] ) ) : ?>
                    <input type="hidden" name="cca_product_id" value="<?php echo esc_attr( $form_data['product_id'] ); ?>" />
                <?php endif; ?>
                <input type="hidden" name="cca_ring_gauge" id="cca_ring_gauge" value="<?php echo esc_attr( cca_bn_get_value( 'ring_gauge' ) ); ?>" />
                <input type="hidden" name="cca_length" id="cca_length" value="<?php echo esc_attr( cca_bn_get_value( 'length' ) ); ?>" />

                <!-- ============================================ -->
                <!-- STEP 1: Select Cigar                         -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-1 active" data-step="1">

                    <div class="cca-step-content">

                        <!-- Brand / Marca -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_brand">
                                <?php esc_html_e( 'Brand / Marca', 'custom-cigar-auction' ); ?> <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_brand" id="cca_brand" class="cca-select" required data-current-value="<?php echo esc_attr( cca_bn_get_value( 'brand' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Loading brands...', 'custom-cigar-auction' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Vitola -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_vitola">
                                <?php esc_html_e( 'Vitola', 'custom-cigar-auction' ); ?> <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_vitola" id="cca_vitola" class="cca-select" required disabled data-current-value="<?php echo esc_attr( cca_bn_get_value( 'vitola' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Select a Brand first', 'custom-cigar-auction' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Packaging -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_packaging">
                                <?php esc_html_e( 'Packaging', 'custom-cigar-auction' ); ?> <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_packaging" id="cca_packaging" class="cca-select" required disabled data-current-value="<?php echo esc_attr( cca_bn_get_value( 'packaging' ) ); ?>">
                                    <option value=""><?php esc_html_e( 'Select a Vitola first', 'custom-cigar-auction' ); ?></option>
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
                <!-- STEP 2: Cigar Details                        -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-2" data-step="2">

                    <div class="cca-step-content">

                        <!-- Year -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_year">
                                <?php esc_html_e( 'Year', 'custom-cigar-auction' ); ?> <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <select name="cca_year" id="cca_year" class="cca-select" required>
                                    <option value=""><?php esc_html_e( 'Select Year', 'custom-cigar-auction' ); ?></option>
                                    <?php
                                    $current_year = (int) date( 'Y' );
                                    $saved_year   = cca_bn_get_value( 'year' );
                                    for ( $y = $current_year; $y >= 1950; $y-- ) : ?>
                                        <option value="<?php echo esc_attr( $y ); ?>" <?php selected( $saved_year, $y ); ?>>
                                            <?php echo esc_html( $y ); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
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
                <!-- STEP 3: Delivery & Shipping                  -->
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
                                        <input type="radio" name="cca_standard_delivery" value="yes" <?php checked( cca_bn_get_value( 'standard_delivery', 'no' ), 'yes' ); ?> />
                                        <span class="cca-radio-custom"></span>
                                        <span class="cca-radio-text"><?php esc_html_e( 'Yes', 'custom-cigar-auction' ); ?></span>
                                    </label>
                                    <label class="cca-radio-label">
                                        <input type="radio" name="cca_standard_delivery" value="no" <?php checked( cca_bn_get_value( 'standard_delivery', 'no' ), 'no' ); ?> />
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
                <!-- STEP 4: Price & Submit                       -->
                <!-- ============================================ -->
                <div class="cca-form-step cca-form-step-4" data-step="4">

                    <input type="hidden" name="post_status" value="pending" />
                    <input type="hidden" name="_visibility" value="visible" />

                    <div class="cca-step-content">

                        <!-- Price -->
                        <div class="cca-field-row">
                            <label class="cca-field-label" for="cca_buy_now_price">
                                <?php esc_html_e( 'Price', 'custom-cigar-auction' ); ?> <span class="required">*</span>
                            </label>
                            <div class="cca-field-input">
                                <div class="cca-price-input-wrap">
                                    <span class="cca-price-currency"><?php echo esc_html( $currency_symbol ); ?></span>
                                    <input type="number" name="cca_buy_now_price" id="cca_buy_now_price" class="cca-input" step="0.01" min="0" required value="<?php echo esc_attr( cca_bn_get_value( 'price' ) ); ?>" placeholder="0.00" />
                                </div>
                            </div>
                        </div>

                        <!-- Stock Quantity (always 1) -->
                        <input type="hidden" name="cca_stock_qty" value="1" />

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
                                <input type="checkbox" name="cca_disclaimer_accepted" value="1" required />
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
                        <button type="submit" name="cca_create_buy_now_product" class="cca-btn-submit" value="1">
                            <?php echo $is_edit ? esc_html__( 'Update Listing', 'custom-cigar-auction' ) : esc_html__( 'Submit Listing', 'custom-cigar-auction' ); ?>
                        </button>
                    </div>

                </div>

            </form>

        </div>

    </div>

    <?php do_action( 'dokan_dashboard_content_after' ); ?>

</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
