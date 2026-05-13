<?php
/**
 * One-time CSV-to-Database Migration for Cigar Specs
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_Migration {

    /**
     * Option key that stores migration completion info.
     */
    const MIGRATION_OPTION = 'cca_migration_completed';

    /**
     * Map of misspelled / variant brand names → canonical brand name.
     * Applied during migration to deduplicate CSV data.
     */
    private static $brand_canonical_map = array(
        'El Ray del Mundo'  => 'El Rey del Mundo',
        'Hoyo De Monterrey' => 'Hoyo de Monterrey',
        'Juan Lopez'        => 'Juan López',
        'Monticristo'       => 'Montecristo',
        'Romeo y Julieeta'  => 'Romeo y Julieta',
        'San Cristóbal'     => 'San Cristóbal de la Habana',
        'Saint Luis Rey'    => 'San Luis Rey',
    );

    /**
     * Check if migration has already been completed.
     */
    public static function is_migrated() {
        return (bool) get_option( self::MIGRATION_OPTION, false );
    }

    /**
     * Get migration result data (or false if not migrated).
     */
    public static function get_migration_result() {
        return get_option( self::MIGRATION_OPTION, false );
    }

    /**
     * Get the deduplication map for display in admin.
     */
    public static function get_dedup_map() {
        return self::$brand_canonical_map;
    }

    /**
     * Get a pre-migration summary without actually importing.
     */
    public static function get_preview() {
        $csv_file = CCA_PLUGIN_DIR . 'cigar-data/Cigar List-Medio Tempo.csv';

        if ( ! file_exists( $csv_file ) ) {
            return new WP_Error( 'csv_not_found', __( 'CSV file not found.', 'custom-cigar-auction' ) );
        }

        $rows = self::parse_csv( $csv_file );

        if ( is_wp_error( $rows ) ) {
            return $rows;
        }

        // Collect canonical brands.
        $brands       = array();
        $dedup_counts = array();

        foreach ( $rows as $row ) {
            $original = $row['brand'];
            $canonical = self::canonicalize_brand( $original );

            $brands[ $canonical ] = true;

            if ( $original !== $canonical ) {
                if ( ! isset( $dedup_counts[ $original ] ) ) {
                    $dedup_counts[ $original ] = array(
                        'canonical' => $canonical,
                        'count'     => 0,
                    );
                }
                $dedup_counts[ $original ]['count']++;
            }
        }

        return array(
            'total_rows'    => count( $rows ),
            'unique_brands' => count( $brands ),
            'brand_list'    => array_keys( $brands ),
            'dedup_applied' => $dedup_counts,
        );
    }

    /**
     * Run the full migration.
     *
     * @return array|WP_Error Migration result or error.
     */
    public static function run_migration() {
        $csv_file = CCA_PLUGIN_DIR . 'cigar-data/Cigar List-Medio Tempo.csv';

        if ( ! file_exists( $csv_file ) ) {
            return new WP_Error( 'csv_not_found', __( 'CSV file not found.', 'custom-cigar-auction' ) );
        }

        // Ensure the table exists.
        CCA_DB::maybe_create_table();

        $rows = self::parse_csv( $csv_file );

        if ( is_wp_error( $rows ) ) {
            return $rows;
        }

        // Step 1: Collect unique canonical brands.
        $brand_names = array();
        foreach ( $rows as $row ) {
            $canonical = self::canonicalize_brand( $row['brand'] );
            $brand_names[ $canonical ] = true;
        }

        // Step 2: Create pa_brand taxonomy terms.
        $brand_term_map = array(); // canonical_name => term_id
        $brands_created = 0;
        $brands_existed = 0;

        foreach ( array_keys( $brand_names ) as $brand_name ) {
            $existing = get_term_by( 'name', $brand_name, 'pa_brand' );

            if ( $existing && ! is_wp_error( $existing ) ) {
                $brand_term_map[ $brand_name ] = $existing->term_id;
                $brands_existed++;
            } else {
                $result = wp_insert_term( $brand_name, 'pa_brand' );
                if ( ! is_wp_error( $result ) ) {
                    $brand_term_map[ $brand_name ] = $result['term_id'];
                    $brands_created++;
                } else {
                    error_log( 'CCA Migration: Failed to create brand term "' . $brand_name . '": ' . $result->get_error_message() );
                }
            }
        }

        // Step 3: Insert specs into custom table.
        $inserted = 0;
        $skipped  = 0;
        $errors   = 0;

        foreach ( $rows as $row ) {
            $canonical = self::canonicalize_brand( $row['brand'] );

            if ( ! isset( $brand_term_map[ $canonical ] ) ) {
                $skipped++;
                continue;
            }

            $brand_term_id = $brand_term_map[ $canonical ];
            $vitola        = $row['vitola'];

            if ( empty( $vitola ) ) {
                $skipped++;
                continue;
            }

            $result = CCA_DB::insert_spec(
                $brand_term_id,
                $vitola,
                $row['ring_gauge'],
                $row['length'],
                $row['packaging']
            );

            if ( false !== $result ) {
                $inserted++;
            } else {
                // Likely a duplicate (UNIQUE KEY violation) — skip silently.
                $skipped++;
            }
        }

        // Step 4: Store migration result.
        $migration_result = array(
            'date'            => current_time( 'mysql' ),
            'total_csv_rows'  => count( $rows ),
            'brands_total'    => count( $brand_term_map ),
            'brands_created'  => $brands_created,
            'brands_existed'  => $brands_existed,
            'specs_inserted'  => $inserted,
            'specs_skipped'   => $skipped,
        );

        update_option( self::MIGRATION_OPTION, $migration_result );

        return $migration_result;
    }

    /**
     * Reset migration (allows re-running).
     */
    public static function reset_migration() {
        global $wpdb;
        $table = CCA_DB::get_table_name();
        $wpdb->query( "TRUNCATE TABLE {$table}" );
        delete_option( self::MIGRATION_OPTION );
    }

    /**
     * Canonicalize a brand name by trimming whitespace and applying the dedup map.
     */
    public static function canonicalize_brand( $brand ) {
        $brand = trim( $brand );

        if ( isset( self::$brand_canonical_map[ $brand ] ) ) {
            return self::$brand_canonical_map[ $brand ];
        }

        return $brand;
    }

    /**
     * Parse the CSV file into an array of associative rows.
     *
     * @param string $csv_file Full path to the CSV.
     * @return array|WP_Error
     */
    private static function parse_csv( $csv_file ) {
        $handle = fopen( $csv_file, 'r' );

        if ( false === $handle ) {
            return new WP_Error( 'csv_open_failed', __( 'Could not open CSV file.', 'custom-cigar-auction' ) );
        }

        // Skip header row.
        fgetcsv( $handle );

        $rows = array();

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            $brand = isset( $row[0] ) ? trim( $row[0] ) : '';
            $vitola = isset( $row[1] ) ? trim( $row[1] ) : '';

            if ( empty( $brand ) || empty( $vitola ) ) {
                continue;
            }

            // Collect packaging options from columns 4-9.
            $packaging = array();
            for ( $i = 4; $i <= 9; $i++ ) {
                if ( isset( $row[ $i ] ) && '' !== trim( $row[ $i ] ) ) {
                    $packaging[] = trim( $row[ $i ] );
                }
            }

            $rows[] = array(
                'brand'      => $brand,
                'vitola'     => $vitola,
                'ring_gauge' => isset( $row[2] ) ? trim( $row[2] ) : '',
                'length'     => isset( $row[3] ) ? trim( $row[3] ) : '',
                'packaging'  => $packaging,
            );
        }

        fclose( $handle );

        return $rows;
    }
}
