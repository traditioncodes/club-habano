<?php
/**
 * Database Table Management for Cigar Specs
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_DB {

    const TABLE_VERSION        = '1.1.0';
    const TABLE_VERSION_OPTION = 'cca_cigar_specs_table_version';
    const CACHE_GROUP          = 'cca_cigar_specs';

    /**
     * Get the full table name with prefix.
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'cca_cigar_specs';
    }

    /**
     * Create or upgrade the table if needed.
     */
    public static function maybe_create_table() {
        $installed_version = get_option( self::TABLE_VERSION_OPTION, '' );

        if ( $installed_version === self::TABLE_VERSION ) {
            return;
        }

        global $wpdb;
        $table_name      = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            brand_term_id BIGINT(20) UNSIGNED NOT NULL,
            vitola VARCHAR(255) NOT NULL,
            ring_gauge VARCHAR(50) NOT NULL DEFAULT '',
            length VARCHAR(50) NOT NULL DEFAULT '',
            packaging LONGTEXT NOT NULL,
            image_id BIGINT(20) UNSIGNED NULL DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY brand_vitola (brand_term_id, vitola),
            KEY idx_brand_term_id (brand_term_id),
            KEY idx_image_id (image_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( self::TABLE_VERSION_OPTION, self::TABLE_VERSION );
    }

    /**
     * Get distinct brands that have cigar specs entries.
     * Returns array of term objects with term_id and name.
     */
    public static function get_brands_with_specs() {
        $cached = wp_cache_get( 'brands_with_specs', self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $table = self::get_table_name();

        $term_ids = $wpdb->get_col(
            "SELECT DISTINCT brand_term_id FROM {$table} ORDER BY brand_term_id"
        );

        if ( empty( $term_ids ) ) {
            return array();
        }

        $brands = array();
        foreach ( $term_ids as $term_id ) {
            $term = get_term( (int) $term_id, 'pa_brand' );
            if ( $term && ! is_wp_error( $term ) ) {
                $brands[] = $term->name;
            }
        }

        sort( $brands );

        wp_cache_set( 'brands_with_specs', $brands, self::CACHE_GROUP, HOUR_IN_SECONDS );

        return $brands;
    }

    /**
     * Get vitolas for a specific brand term ID.
     */
    public static function get_vitolas_by_brand_term_id( $brand_term_id ) {
        $brand_term_id = absint( $brand_term_id );
        $cache_key     = 'vitolas_' . $brand_term_id;
        $cached        = wp_cache_get( $cache_key, self::CACHE_GROUP );

        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $table = self::get_table_name();

        $results = $wpdb->get_col( $wpdb->prepare(
            "SELECT vitola FROM {$table} WHERE brand_term_id = %d ORDER BY vitola ASC",
            $brand_term_id
        ) );

        wp_cache_set( $cache_key, $results, self::CACHE_GROUP, HOUR_IN_SECONDS );

        return $results;
    }

    /**
     * Get a single spec row by brand term ID and vitola name.
     */
    public static function get_spec( $brand_term_id, $vitola ) {
        $brand_term_id = absint( $brand_term_id );
        $cache_key     = 'spec_' . $brand_term_id . '_' . md5( $vitola );
        $cached        = wp_cache_get( $cache_key, self::CACHE_GROUP );

        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;
        $table = self::get_table_name();

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE brand_term_id = %d AND vitola = %s",
            $brand_term_id,
            $vitola
        ) );

        if ( $row ) {
            wp_cache_set( $cache_key, $row, self::CACHE_GROUP, HOUR_IN_SECONDS );
        }

        return $row;
    }

    /**
     * Insert a new spec row.
     *
     * @param int    $brand_term_id
     * @param string $vitola
     * @param string $ring_gauge
     * @param string $length
     * @param array  $packaging Array of packaging option strings.
     * @return int|false Inserted row ID or false on failure.
     */
    public static function insert_spec( $brand_term_id, $vitola, $ring_gauge, $length, $packaging, $image_id = 0 ) {
        global $wpdb;
        $table = self::get_table_name();

        $row    = array(
            'brand_term_id' => absint( $brand_term_id ),
            'vitola'        => sanitize_text_field( $vitola ),
            'ring_gauge'    => sanitize_text_field( $ring_gauge ),
            'length'        => sanitize_text_field( $length ),
            'packaging'     => wp_json_encode( array_values( array_filter( array_map( 'sanitize_text_field', (array) $packaging ) ) ) ),
        );
        $format = array( '%d', '%s', '%s', '%s', '%s' );

        $image_id = absint( $image_id );
        if ( $image_id > 0 ) {
            $row['image_id'] = $image_id;
            $format[]        = '%d';
        }

        $result = $wpdb->insert( $table, $row, $format );

        if ( false !== $result ) {
            self::flush_cache_for_brand( $brand_term_id );
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Update an existing spec row.
     *
     * @param int   $id   Row ID.
     * @param array $data Associative array of columns to update.
     * @return bool
     */
    public static function update_spec( $id, $data ) {
        global $wpdb;
        $table = self::get_table_name();

        $update = array();
        $format = array();

        if ( isset( $data['brand_term_id'] ) ) {
            $update['brand_term_id'] = absint( $data['brand_term_id'] );
            $format[]                = '%d';
        }
        if ( isset( $data['vitola'] ) ) {
            $update['vitola'] = sanitize_text_field( $data['vitola'] );
            $format[]         = '%s';
        }
        if ( isset( $data['ring_gauge'] ) ) {
            $update['ring_gauge'] = sanitize_text_field( $data['ring_gauge'] );
            $format[]             = '%s';
        }
        if ( isset( $data['length'] ) ) {
            $update['length'] = sanitize_text_field( $data['length'] );
            $format[]         = '%s';
        }
        if ( isset( $data['packaging'] ) ) {
            $update['packaging'] = wp_json_encode( array_values( array_filter( array_map( 'sanitize_text_field', (array) $data['packaging'] ) ) ) );
            $format[]            = '%s';
        }
        if ( array_key_exists( 'image_id', $data ) ) {
            $image_id = absint( $data['image_id'] );
            if ( $image_id > 0 ) {
                $update['image_id'] = $image_id;
                $format[]           = '%d';
            } else {
                // Explicit null to clear the image.
                $update['image_id'] = null;
                $format[]           = '%d';
            }
        }

        if ( empty( $update ) ) {
            return false;
        }

        // Get current row to flush correct brand cache.
        $current = self::get_spec_by_id( $id );

        $result = $wpdb->update( $table, $update, array( 'id' => absint( $id ) ), $format, array( '%d' ) );

        if ( false !== $result ) {
            if ( $current ) {
                self::flush_cache_for_brand( $current->brand_term_id );
            }
            if ( isset( $data['brand_term_id'] ) && ( ! $current || $data['brand_term_id'] != $current->brand_term_id ) ) {
                self::flush_cache_for_brand( $data['brand_term_id'] );
            }
        }

        return false !== $result;
    }

    /**
     * Delete a spec row by ID.
     */
    public static function delete_spec( $id ) {
        global $wpdb;
        $table = self::get_table_name();

        $row = self::get_spec_by_id( $id );

        $result = $wpdb->delete( $table, array( 'id' => absint( $id ) ), array( '%d' ) );

        if ( false !== $result && $row ) {
            self::flush_cache_for_brand( $row->brand_term_id );
        }

        return false !== $result;
    }

    /**
     * Get a spec row by its ID.
     */
    public static function get_spec_by_id( $id ) {
        global $wpdb;
        $table = self::get_table_name();

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            absint( $id )
        ) );
    }

    /**
     * Get all specs with optional filtering and pagination.
     *
     * @param array $args {
     *     @type int    $brand_term_id Filter by brand.
     *     @type string $search        Search vitola name.
     *     @type int    $per_page      Results per page. Default 50.
     *     @type int    $page          Current page. Default 1.
     *     @type string $orderby       Column to order by. Default 'vitola'.
     *     @type string $order         ASC or DESC. Default 'ASC'.
     * }
     * @return array { 'items' => array, 'total' => int }
     */
    public static function get_all_specs( $args = array() ) {
        global $wpdb;
        $table = self::get_table_name();

        $defaults = array(
            'brand_term_id' => 0,
            'search'        => '',
            'image_status'  => '', // '', 'with', 'without'
            'per_page'      => 50,
            'page'          => 1,
            'orderby'       => 'vitola',
            'order'         => 'ASC',
        );

        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['brand_term_id'] ) ) {
            $where[]  = 'brand_term_id = %d';
            $values[] = absint( $args['brand_term_id'] );
        }

        if ( ! empty( $args['search'] ) ) {
            $where[]  = 'vitola LIKE %s';
            $values[] = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
        }

        if ( 'with' === $args['image_status'] ) {
            $where[] = 'image_id IS NOT NULL AND image_id > 0';
        } elseif ( 'without' === $args['image_status'] ) {
            $where[] = '(image_id IS NULL OR image_id = 0)';
        }

        $where_clause = implode( ' AND ', $where );

        // Whitelist orderby columns.
        $allowed_orderby = array( 'vitola', 'ring_gauge', 'length', 'brand_term_id', 'created_at' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'vitola';
        $order           = strtoupper( $args['order'] ) === 'DESC' ? 'DESC' : 'ASC';

        // Count total.
        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_clause}";
        if ( ! empty( $values ) ) {
            $count_sql = $wpdb->prepare( $count_sql, $values );
        }
        $total = (int) $wpdb->get_var( $count_sql );

        // Fetch page.
        $per_page = max( 1, absint( $args['per_page'] ) );
        $page     = max( 1, absint( $args['page'] ) );
        $offset   = ( $page - 1 ) * $per_page;

        $query = "SELECT * FROM {$table} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $values[] = $per_page;
        $values[] = $offset;

        $items = $wpdb->get_results( $wpdb->prepare( $query, $values ) );

        return array(
            'items' => $items ? $items : array(),
            'total' => $total,
        );
    }

    /**
     * Count specs, optionally filtered by brand.
     */
    public static function count_specs( $brand_term_id = 0 ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( $brand_term_id ) {
            return (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE brand_term_id = %d",
                absint( $brand_term_id )
            ) );
        }

        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    }

    /**
     * Resolve a default image attachment ID from a brand name + vitola.
     *
     * @param string $brand  Brand name (matches a pa_brand term name).
     * @param string $vitola Vitola string.
     * @return int Attachment ID, or 0 if not found / no image set.
     */
    public static function get_image_id_for_brand_vitola( $brand, $vitola ) {
        $brand  = is_string( $brand ) ? trim( $brand ) : '';
        $vitola = is_string( $vitola ) ? trim( $vitola ) : '';

        if ( '' === $brand || '' === $vitola ) {
            return 0;
        }

        $brand_term = get_term_by( 'name', $brand, 'pa_brand' );
        if ( ! $brand_term || is_wp_error( $brand_term ) ) {
            return 0;
        }

        $row = self::get_spec( $brand_term->term_id, $vitola );
        if ( ! $row || empty( $row->image_id ) ) {
            return 0;
        }

        return (int) $row->image_id;
    }

    /**
     * Count specs by image status.
     *
     * @param string $status 'with' for rows with an image, 'without' for rows missing one.
     */
    public static function count_specs_by_image_status( $status ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( 'with' === $status ) {
            return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE image_id IS NOT NULL AND image_id > 0" );
        }

        if ( 'without' === $status ) {
            return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE image_id IS NULL OR image_id = 0" );
        }

        return 0;
    }

    /**
     * Flush object cache for a specific brand and the global brands list.
     */
    private static function flush_cache_for_brand( $brand_term_id ) {
        wp_cache_delete( 'brands_with_specs', self::CACHE_GROUP );
        wp_cache_delete( 'vitolas_' . absint( $brand_term_id ), self::CACHE_GROUP );
    }
}
