<?php
/**
 * Admin Template: Cigar Data Migration
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_migrated      = CCA_Migration::is_migrated();
$migration_result = CCA_Migration::get_migration_result();
$dedup_map        = CCA_Migration::get_dedup_map();
$csv_exists       = file_exists( CCA_PLUGIN_DIR . 'cigar-data/Cigar List-Medio Tempo.csv' );

// Get preview data if not yet migrated.
$preview = null;
if ( ! $is_migrated && $csv_exists ) {
    $preview = CCA_Migration::get_preview();
    if ( is_wp_error( $preview ) ) {
        $preview = null;
    }
}
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Cigar Data Migration', 'custom-cigar-auction' ); ?></h1>

    <?php if ( $is_migrated && is_array( $migration_result ) ) : ?>
        <!-- Migration Complete -->
        <div class="notice notice-success">
            <p><strong><?php esc_html_e( 'Migration completed successfully!', 'custom-cigar-auction' ); ?></strong></p>
        </div>

        <div class="card" style="max-width: 600px;">
            <h2><?php esc_html_e( 'Migration Results', 'custom-cigar-auction' ); ?></h2>
            <table class="widefat" style="border: none;">
                <tbody>
                    <tr>
                        <td><strong><?php esc_html_e( 'Migration Date', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['date'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'CSV Rows Processed', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['total_csv_rows'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'Brands (Total)', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['brands_total'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'Brands Created', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['brands_created'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'Brands Already Existed', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['brands_existed'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'Specs Inserted', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['specs_inserted'] ?? '—' ); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e( 'Specs Skipped (Duplicates)', 'custom-cigar-auction' ); ?></strong></td>
                        <td><?php echo esc_html( $migration_result['specs_skipped'] ?? '—' ); ?></td>
                    </tr>
                </tbody>
            </table>

            <p style="margin-top: 16px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-specs' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'View Cigar Specs', 'custom-cigar-auction' ); ?>
                </a>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) ); ?>" class="button">
                    <?php esc_html_e( 'View Brand Attributes', 'custom-cigar-auction' ); ?>
                </a>
            </p>
        </div>

    <?php elseif ( ! $csv_exists ) : ?>
        <!-- No CSV file -->
        <div class="notice notice-error">
            <p><?php esc_html_e( 'CSV file not found at cigar-data/Cigar List-Medio Tempo.csv', 'custom-cigar-auction' ); ?></p>
        </div>

    <?php else : ?>
        <!-- Pre-Migration Preview -->
        <div class="card" style="max-width: 800px;">
            <h2><?php esc_html_e( 'Migration Preview', 'custom-cigar-auction' ); ?></h2>
            <p><?php esc_html_e( 'This will import cigar brand/vitola data from the CSV file into the database. Brands will be created as WooCommerce attribute terms and vitola/specs will be stored in a custom table.', 'custom-cigar-auction' ); ?></p>

            <?php if ( $preview ) : ?>
                <table class="widefat" style="border: none; max-width: 400px;">
                    <tbody>
                        <tr>
                            <td><strong><?php esc_html_e( 'Total CSV Rows', 'custom-cigar-auction' ); ?></strong></td>
                            <td><?php echo esc_html( number_format_i18n( $preview['total_rows'] ) ); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Unique Brands (after dedup)', 'custom-cigar-auction' ); ?></strong></td>
                            <td><?php echo esc_html( number_format_i18n( $preview['unique_brands'] ) ); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Duplicates to Merge', 'custom-cigar-auction' ); ?></strong></td>
                            <td><?php echo esc_html( count( $preview['dedup_applied'] ) ); ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Deduplication Map -->
        <div class="card" style="max-width: 800px; margin-top: 16px;">
            <h2><?php esc_html_e( 'Brand Deduplication Map', 'custom-cigar-auction' ); ?></h2>
            <p><?php esc_html_e( 'The following brand name corrections will be applied during migration:', 'custom-cigar-auction' ); ?></p>

            <table class="widefat striped" style="max-width: 600px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Original (CSV)', 'custom-cigar-auction' ); ?></th>
                        <th>&rarr;</th>
                        <th><?php esc_html_e( 'Corrected', 'custom-cigar-auction' ); ?></th>
                        <?php if ( $preview && ! empty( $preview['dedup_applied'] ) ) : ?>
                            <th><?php esc_html_e( 'Rows Affected', 'custom-cigar-auction' ); ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $dedup_map as $original => $canonical ) : ?>
                        <tr>
                            <td><del><?php echo esc_html( $original ); ?></del></td>
                            <td>&rarr;</td>
                            <td><strong><?php echo esc_html( $canonical ); ?></strong></td>
                            <?php if ( $preview && ! empty( $preview['dedup_applied'] ) ) : ?>
                                <td>
                                    <?php
                                    echo isset( $preview['dedup_applied'][ $original ] )
                                        ? esc_html( $preview['dedup_applied'][ $original ]['count'] )
                                        : '0';
                                    ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Run Migration Button -->
        <div class="card" style="max-width: 800px; margin-top: 16px;">
            <h2><?php esc_html_e( 'Run Migration', 'custom-cigar-auction' ); ?></h2>
            <p><?php esc_html_e( 'Review the deduplication map above, then click the button to import all data.', 'custom-cigar-auction' ); ?></p>

            <div id="cca-migration-status" style="display: none; margin-bottom: 12px;">
                <span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span>
                <span id="cca-migration-status-text"><?php esc_html_e( 'Migrating...', 'custom-cigar-auction' ); ?></span>
            </div>

            <div id="cca-migration-result" style="display: none; margin-bottom: 12px;"></div>

            <button type="button" id="cca-run-migration" class="button button-primary button-hero">
                <?php esc_html_e( 'Run Migration', 'custom-cigar-auction' ); ?>
            </button>
        </div>
    <?php endif; ?>
</div>
