<?php
/**
 * Cigar Image Resolver
 *
 * For instock cigar products (_cca_item_type === 'buy_now_cigar'), substitute
 * the default image stored on the matching cca_cigar_specs row at display time.
 * Auctions and accessories are untouched.
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_Image_Resolver {

    /** @var CCA_Image_Resolver */
    private static $instance = null;

    /**
     * Per-request memo: product_id => resolved image_id (0 means "no override").
     *
     * @var array<int,int>
     */
    private static $memo = array();

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // WooCommerce product object: $product->get_image_id() runs through this.
        // Covers archive grids, single-product, carousels, mini-cart, REST, etc.
        add_filter( 'woocommerce_product_get_image_id', array( $this, 'filter_wc_image_id' ), 10, 2 );

        // Generic WP path. Catches templates calling has_post_thumbnail() / get_the_post_thumbnail()
        // directly without going through the WC product object (e.g. some theme widgets).
        add_filter( 'get_post_thumbnail_id', array( $this, 'filter_post_thumbnail_id' ), 10, 2 );

        // Defensive: many third-party UIs (Dokan admin lists, custom dashboards) call
        // get_post_meta( $id, '_thumbnail_id', true ) directly. Override at the meta layer
        // so even those code paths see the default image.
        add_filter( 'get_post_metadata', array( $this, 'filter_thumbnail_meta' ), 10, 4 );

        // When an admin saves an image change to a spec, drop our per-request memo.
        // (Per-request memo only matters within one request, but be safe across longer runs.)
        add_action( 'updated_post_meta', array( $this, 'maybe_clear_memo' ), 10, 4 );
    }

    /**
     * Filter for $product->get_image_id().
     *
     * @param int|string $value   Existing image ID.
     * @param WC_Product $product Product object.
     * @return int|string
     */
    public function filter_wc_image_id( $value, $product ) {
        if ( ! $product instanceof WC_Product ) {
            return $value;
        }
        $resolved = $this->resolve_for_product_id( $product->get_id() );
        return $resolved ? $resolved : $value;
    }

    /**
     * Filter for get_post_thumbnail_id().
     *
     * Signature since WP 5.5: ( string|int $thumbnail_id, int|WP_Post $post ).
     *
     * @param mixed             $thumbnail_id
     * @param int|WP_Post|null  $post
     * @return mixed
     */
    public function filter_post_thumbnail_id( $thumbnail_id, $post = null ) {
        $post_id = 0;
        if ( $post instanceof WP_Post ) {
            $post_id = (int) $post->ID;
        } elseif ( is_numeric( $post ) ) {
            $post_id = (int) $post;
        }

        if ( ! $post_id ) {
            return $thumbnail_id;
        }

        // Only act on products. Cheap check before the meta lookups.
        if ( 'product' !== get_post_type( $post_id ) ) {
            return $thumbnail_id;
        }

        $resolved = $this->resolve_for_product_id( $post_id );
        return $resolved ? $resolved : $thumbnail_id;
    }

    /**
     * Filter for raw get_post_meta() lookups of '_thumbnail_id'.
     *
     * Returning a non-null value short-circuits the meta read. We only intercept
     * single-value reads of '_thumbnail_id' on instock cigar products.
     *
     * @param mixed  $value
     * @param int    $object_id
     * @param string $meta_key
     * @param bool   $single
     * @return mixed
     */
    public function filter_thumbnail_meta( $value, $object_id, $meta_key, $single ) {
        if ( '_thumbnail_id' !== $meta_key || ! $single ) {
            return $value;
        }

        // Cheap post-type guard before doing meta lookups.
        if ( 'product' !== get_post_type( (int) $object_id ) ) {
            return $value;
        }

        $resolved = $this->resolve_for_product_id( $object_id );
        if ( ! $resolved ) {
            return $value;
        }

        // get_metadata() returns $check[0] when $single && is_array($check), and the
        // value as-is otherwise. Returning a scalar (or array of one) both work; we
        // wrap in an array for forward compatibility with WP's internal handling.
        return array( (string) $resolved );
    }

    /**
     * Resolve the default image attachment ID for a given product.
     * Returns 0 if not an instock cigar, or no match found.
     *
     * @param int $product_id
     * @return int
     */
    private function resolve_for_product_id( $product_id ) {
        $product_id = (int) $product_id;
        if ( ! $product_id ) {
            return 0;
        }

        if ( array_key_exists( $product_id, self::$memo ) ) {
            return self::$memo[ $product_id ];
        }

        // Scope: instock (buy-now) cigars only.
        $item_type = get_post_meta( $product_id, '_cca_item_type', true );
        if ( 'buy_now_cigar' !== $item_type ) {
            self::$memo[ $product_id ] = 0;
            return 0;
        }

        $brand  = get_post_meta( $product_id, '_cca_brand', true );
        $vitola = get_post_meta( $product_id, '_cca_vitola', true );
        if ( ! $brand || ! $vitola ) {
            self::$memo[ $product_id ] = 0;
            return 0;
        }

        $image_id = CCA_DB::get_image_id_for_brand_vitola( $brand, $vitola );
        self::$memo[ $product_id ] = (int) $image_id;
        return (int) $image_id;
    }

    /**
     * Drop the memo entry for a product whose brand/vitola/item_type changed.
     * Safety net for long-lived processes (CLI, REST batch).
     *
     * @param int    $meta_id
     * @param int    $object_id
     * @param string $meta_key
     * @param mixed  $meta_value
     */
    public function maybe_clear_memo( $meta_id, $object_id, $meta_key, $meta_value ) {
        if ( ! in_array( $meta_key, array( '_cca_item_type', '_cca_brand', '_cca_vitola' ), true ) ) {
            return;
        }
        unset( self::$memo[ (int) $object_id ] );
    }
}
