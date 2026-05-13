<?php
/**
 * Add Accessory Dashboard Template
 *
 * @package Custom_Cigar_Auction
 * @version 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_edit    = false;
$product_id = 0;

include CCA_PLUGIN_DIR . 'templates/accessories-form.php';
