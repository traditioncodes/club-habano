<?php
/**
 * Accessories Archive Category Tabs partial.
 *
 * Vars (must be set by the includer):
 * - $category_tabs array of WP_Term
 * - $params array
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$active_cat = isset( $params['accessory_cat'] ) ? (int) $params['accessory_cat'] : 0;
?>
<nav class="cca-accessories-archive-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Accessory categories', 'custom-cigar-auction' ); ?>">
    <button type="button"
            class="cca-accessories-archive-tab<?php echo 0 === $active_cat ? ' is-active' : ''; ?>"
            data-accessories-tab="0"
            role="tab"
            aria-selected="<?php echo 0 === $active_cat ? 'true' : 'false'; ?>">
        <?php esc_html_e( 'All', 'custom-cigar-auction' ); ?>
    </button>
    <?php foreach ( $category_tabs as $term ) : ?>
        <button type="button"
                class="cca-accessories-archive-tab<?php echo $active_cat === (int) $term->term_id ? ' is-active' : ''; ?>"
                data-accessories-tab="<?php echo esc_attr( $term->term_id ); ?>"
                role="tab"
                aria-selected="<?php echo $active_cat === (int) $term->term_id ? 'true' : 'false'; ?>">
            <?php echo esc_html( $term->name ); ?>
        </button>
    <?php endforeach; ?>
</nav>
