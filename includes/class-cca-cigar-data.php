<?php
/**
 * Cigar Data Mapping Class
 *
 * Provides lookups for Brand, Vitola, Ring Gauge, Length, and Packaging.
 * Post-migration: reads from pa_brand taxonomy + cca_cigar_specs table.
 * Pre-migration:  falls back to the legacy CSV file.
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_Cigar_Data {

    /** @var CCA_Cigar_Data */
    private static $instance = null;

    /**
     * 'db' after migration is complete, 'csv' otherwise.
     *
     * @var string
     */
    private $data_source = 'csv';

    /**
     * Legacy CSV data (only populated when data_source is 'csv').
     *
     * @var array
     */
    private $cigar_data = array();

    private $cache_key        = 'cca_cigar_data_cache';
    private $cache_expiration = DAY_IN_SECONDS;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_data();
    }

    // ---------------------------------------------------------------
    // Data source detection
    // ---------------------------------------------------------------

    private function load_data() {
        if ( CCA_Migration::is_migrated() ) {
            $this->data_source = 'db';
            return;
        }

        // Legacy CSV fallback.
        $this->data_source = 'csv';
        $this->load_csv();
    }

    private function using_db() {
        return 'db' === $this->data_source;
    }

    // ---------------------------------------------------------------
    // Public API — identical signatures to the original class
    // ---------------------------------------------------------------

    /**
     * Get all brands.
     *
     * @return array Sorted list of brand name strings.
     */
    public function get_brands() {
        if ( $this->using_db() ) {
            return CCA_DB::get_brands_with_specs();
        }

        $brands = array_keys( $this->cigar_data );
        sort( $brands );
        return $brands;
    }

    /**
     * Get vitolas for a specific brand.
     *
     * @param string $brand Brand name.
     * @return array Sorted list of vitola name strings.
     */
    public function get_vitolas( $brand ) {
        if ( $this->using_db() ) {
            $brand_term = get_term_by( 'name', $brand, 'pa_brand' );
            if ( ! $brand_term || is_wp_error( $brand_term ) ) {
                return array();
            }
            return CCA_DB::get_vitolas_by_brand_term_id( $brand_term->term_id );
        }

        if ( ! isset( $this->cigar_data[ $brand ] ) ) {
            return array();
        }

        $vitolas = array_keys( $this->cigar_data[ $brand ] );
        sort( $vitolas );
        return $vitolas;
    }

    /**
     * Get ring gauge and length for a brand + vitola.
     *
     * @param string $brand  Brand name.
     * @param string $vitola Vitola name.
     * @return array|null { ring_gauge, length } or null.
     */
    public function get_cigar_specs( $brand, $vitola ) {
        if ( $this->using_db() ) {
            $row = $this->get_db_spec( $brand, $vitola );
            if ( ! $row ) {
                return null;
            }
            return array(
                'ring_gauge' => $row->ring_gauge,
                'length'     => $row->length,
            );
        }

        if ( ! isset( $this->cigar_data[ $brand ][ $vitola ] ) ) {
            return null;
        }

        return array(
            'ring_gauge' => $this->cigar_data[ $brand ][ $vitola ]['ring_gauge'],
            'length'     => $this->cigar_data[ $brand ][ $vitola ]['length'],
        );
    }

    /**
     * Get packaging options for a brand + vitola.
     *
     * @param string $brand  Brand name.
     * @param string $vitola Vitola name.
     * @return array List of packaging option strings.
     */
    public function get_packaging_options( $brand, $vitola ) {
        if ( $this->using_db() ) {
            $row = $this->get_db_spec( $brand, $vitola );
            if ( ! $row ) {
                return array();
            }
            $packaging = json_decode( $row->packaging, true );
            return is_array( $packaging ) ? $packaging : array();
        }

        if ( ! isset( $this->cigar_data[ $brand ][ $vitola ]['packaging'] ) ) {
            return array();
        }

        return $this->cigar_data[ $brand ][ $vitola ]['packaging'];
    }

    /**
     * Get complete data for a brand + vitola.
     *
     * @param string $brand  Brand name.
     * @param string $vitola Vitola name.
     * @return array|null { ring_gauge, length, packaging } or null.
     */
    public function get_cigar_data( $brand, $vitola ) {
        if ( $this->using_db() ) {
            $row = $this->get_db_spec( $brand, $vitola );
            if ( ! $row ) {
                return null;
            }
            $packaging = json_decode( $row->packaging, true );
            return array(
                'ring_gauge' => $row->ring_gauge,
                'length'     => $row->length,
                'packaging'  => is_array( $packaging ) ? $packaging : array(),
            );
        }

        if ( ! isset( $this->cigar_data[ $brand ][ $vitola ] ) ) {
            return null;
        }

        return $this->cigar_data[ $brand ][ $vitola ];
    }

    /**
     * Clear caches.
     */
    public function clear_cache() {
        if ( $this->using_db() ) {
            // Object cache is auto-managed by CCA_DB on write operations.
            return;
        }

        delete_transient( $this->cache_key );
        $this->cigar_data = array();
        $this->load_csv();
    }

    // ---------------------------------------------------------------
    // DB helpers
    // ---------------------------------------------------------------

    /**
     * Look up a single spec row from the DB by brand name + vitola.
     */
    private function get_db_spec( $brand, $vitola ) {
        $brand_term = get_term_by( 'name', $brand, 'pa_brand' );
        if ( ! $brand_term || is_wp_error( $brand_term ) ) {
            return null;
        }
        return CCA_DB::get_spec( $brand_term->term_id, $vitola );
    }

    // ---------------------------------------------------------------
    // Legacy CSV loader (used only before migration)
    // ---------------------------------------------------------------

    private function load_csv() {
        $cached_data = get_transient( $this->cache_key );

        if ( false !== $cached_data && is_array( $cached_data ) ) {
            $this->cigar_data = $cached_data;
            return;
        }

        $this->parse_csv();
        set_transient( $this->cache_key, $this->cigar_data, $this->cache_expiration );
    }

    private function parse_csv() {
        $csv_file = CCA_PLUGIN_DIR . 'cigar-data/Cigar List-Medio Tempo.csv';

        if ( ! file_exists( $csv_file ) ) {
            error_log( 'CCA: Cigar data CSV file not found: ' . $csv_file );
            return;
        }

        $handle = fopen( $csv_file, 'r' );
        if ( false === $handle ) {
            error_log( 'CCA: Could not open CSV file: ' . $csv_file );
            return;
        }

        // Skip header row.
        fgetcsv( $handle );

        $data = array();

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            if ( empty( $row[0] ) && empty( $row[1] ) ) {
                continue;
            }

            $brand  = isset( $row[0] ) ? trim( $row[0] ) : '';
            $vitola = isset( $row[1] ) ? trim( $row[1] ) : '';

            if ( empty( $brand ) || empty( $vitola ) ) {
                continue;
            }

            $packaging_options = array();
            for ( $i = 4; $i <= 9; $i++ ) {
                if ( isset( $row[ $i ] ) && '' !== trim( $row[ $i ] ) ) {
                    $packaging_options[] = trim( $row[ $i ] );
                }
            }

            if ( ! isset( $data[ $brand ] ) ) {
                $data[ $brand ] = array();
            }

            $data[ $brand ][ $vitola ] = array(
                'ring_gauge' => isset( $row[2] ) ? trim( $row[2] ) : '',
                'length'     => isset( $row[3] ) ? trim( $row[3] ) : '',
                'packaging'  => $packaging_options,
            );
        }

        fclose( $handle );
        $this->cigar_data = $data;
    }
}
