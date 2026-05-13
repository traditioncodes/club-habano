<?php
/**
 * Admin Pages for Cigar Specs Management & Migration
 *
 * @package Custom_Cigar_Auction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_Admin {

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menus' ) );
        add_action( 'admin_init', array( $this, 'handle_form_actions' ) );
        add_action( 'admin_notices', array( $this, 'maybe_show_migration_notice' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // AJAX handlers for admin.
        add_action( 'wp_ajax_cca_admin_delete_spec', array( $this, 'ajax_delete_spec' ) );
        add_action( 'wp_ajax_cca_admin_run_migration', array( $this, 'ajax_run_migration' ) );
    }

    /**
     * Register admin menu pages.
     */
    public function add_admin_menus() {
        add_submenu_page(
            'woocommerce',
            __( 'Cigar Specs', 'custom-cigar-auction' ),
            __( 'Cigar Specs', 'custom-cigar-auction' ),
            'manage_woocommerce',
            'cca-cigar-specs',
            array( $this, 'render_specs_page' )
        );

        add_submenu_page(
            'woocommerce',
            __( 'Migrate Cigar Data', 'custom-cigar-auction' ),
            __( 'Cigar Data Migration', 'custom-cigar-auction' ),
            'manage_woocommerce',
            'cca-cigar-migration',
            array( $this, 'render_migration_page' )
        );
    }

    /**
     * Enqueue admin CSS/JS only on our pages.
     */
    public function enqueue_admin_assets( $hook ) {
        $is_specs     = false !== strpos( $hook, 'cca-cigar-specs' );
        $is_migration = false !== strpos( $hook, 'cca-cigar-migration' );

        if ( ! $is_specs && ! $is_migration ) {
            return;
        }

        // Always load the media library on the specs page — list view links to edit
        // and add/edit screens both use the picker. Cheap, and avoids edge cases
        // where $_GET['action'] isn't populated during admin_enqueue_scripts.
        $script_deps = array( 'jquery' );
        if ( $is_specs ) {
            wp_enqueue_media();
            $script_deps[] = 'media-upload';
            $script_deps[] = 'media-views';
        }

        wp_enqueue_style(
            'cca-admin-cigar-specs',
            CCA_PLUGIN_URL . 'assets/css/admin-cigar-specs.css',
            array(),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-admin-cigar-specs',
            CCA_PLUGIN_URL . 'assets/js/admin-cigar-specs.js',
            $script_deps,
            CCA_VERSION,
            true
        );

        wp_localize_script( 'cca-admin-cigar-specs', 'ccaAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'cca_admin_nonce' ),
            'i18n'    => array(
                'confirmDelete'    => __( 'Are you sure you want to delete this spec?', 'custom-cigar-auction' ),
                'confirmMigration' => __( 'This will import all CSV data into the database. Continue?', 'custom-cigar-auction' ),
                'migrating'        => __( 'Migrating...', 'custom-cigar-auction' ),
                'mediaTitle'       => __( 'Choose Cigar Image', 'custom-cigar-auction' ),
                'mediaButton'      => __( 'Use this image', 'custom-cigar-auction' ),
            ),
        ) );
    }

    /**
     * Show admin notice if migration has not been run.
     */
    public function maybe_show_migration_notice() {
        if ( CCA_Migration::is_migrated() ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $csv_file = CCA_PLUGIN_DIR . 'cigar-data/Cigar List-Medio Tempo.csv';
        if ( ! file_exists( $csv_file ) ) {
            return;
        }

        $screen = get_current_screen();
        if ( $screen && false !== strpos( $screen->id, 'cca-cigar-migration' ) ) {
            return; // Don't show on the migration page itself.
        }

        ?>
        <div class="notice notice-warning">
            <p>
                <strong><?php esc_html_e( 'Cigar Specs Migration Required', 'custom-cigar-auction' ); ?></strong> —
                <?php esc_html_e( 'Cigar brand/vitola data needs to be migrated from CSV to the database.', 'custom-cigar-auction' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=cca-cigar-migration' ) ); ?>">
                    <?php esc_html_e( 'Run migration now', 'custom-cigar-auction' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    // ---------------------------------------------------------------
    // Specs Page (List / Add / Edit)
    // ---------------------------------------------------------------

    /**
     * Route the specs page to the correct view.
     */
    public function render_specs_page() {
        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';

        switch ( $action ) {
            case 'add':
            case 'edit':
                include CCA_PLUGIN_DIR . 'templates/admin/cigar-specs-edit.php';
                break;
            default:
                include CCA_PLUGIN_DIR . 'templates/admin/cigar-specs-list.php';
                break;
        }
    }

    /**
     * Handle form submissions (add/edit spec).
     */
    public function handle_form_actions() {
        if ( ! isset( $_POST['cca_spec_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_POST['cca_spec_nonce'], 'cca_save_spec' ) ) {
            wp_die( __( 'Security check failed.', 'custom-cigar-auction' ) );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied.', 'custom-cigar-auction' ) );
        }

        $brand_term_id = absint( $_POST['brand_term_id'] ?? 0 );
        $vitola        = sanitize_text_field( $_POST['vitola'] ?? '' );
        $ring_gauge    = sanitize_text_field( $_POST['ring_gauge'] ?? '' );
        $length        = sanitize_text_field( $_POST['length_val'] ?? '' );
        $packaging     = isset( $_POST['packaging'] ) ? array_map( 'sanitize_text_field', (array) $_POST['packaging'] ) : array();
        $packaging     = array_values( array_filter( $packaging ) );
        $image_id      = absint( $_POST['image_id'] ?? 0 );
        $spec_id       = absint( $_POST['spec_id'] ?? 0 );

        if ( empty( $brand_term_id ) || empty( $vitola ) ) {
            add_settings_error( 'cca_specs', 'missing_fields', __( 'Brand and Vitola are required.', 'custom-cigar-auction' ), 'error' );
            return;
        }

        if ( $spec_id > 0 ) {
            // Update existing.
            $result = CCA_DB::update_spec( $spec_id, array(
                'brand_term_id' => $brand_term_id,
                'vitola'        => $vitola,
                'ring_gauge'    => $ring_gauge,
                'length'        => $length,
                'packaging'     => $packaging,
                'image_id'      => $image_id,
            ) );

            if ( $result ) {
                wp_redirect( admin_url( 'admin.php?page=cca-cigar-specs&message=updated' ) );
                exit;
            } else {
                add_settings_error( 'cca_specs', 'update_failed', __( 'Failed to update spec. It may be a duplicate brand/vitola combination.', 'custom-cigar-auction' ), 'error' );
            }
        } else {
            // Insert new.
            $result = CCA_DB::insert_spec( $brand_term_id, $vitola, $ring_gauge, $length, $packaging, $image_id );

            if ( false !== $result ) {
                wp_redirect( admin_url( 'admin.php?page=cca-cigar-specs&message=added' ) );
                exit;
            } else {
                add_settings_error( 'cca_specs', 'insert_failed', __( 'Failed to add spec. This brand/vitola combination may already exist.', 'custom-cigar-auction' ), 'error' );
            }
        }
    }

    // ---------------------------------------------------------------
    // Migration Page
    // ---------------------------------------------------------------

    /**
     * Render the migration page.
     */
    public function render_migration_page() {
        include CCA_PLUGIN_DIR . 'templates/admin/cigar-migration.php';
    }

    // ---------------------------------------------------------------
    // AJAX handlers
    // ---------------------------------------------------------------

    /**
     * AJAX: Delete a single spec.
     */
    public function ajax_delete_spec() {
        check_ajax_referer( 'cca_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        $id = absint( $_POST['spec_id'] ?? 0 );

        if ( ! $id ) {
            wp_send_json_error( array( 'message' => 'Invalid ID.' ) );
        }

        $result = CCA_DB::delete_spec( $id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => 'Spec deleted.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Delete failed.' ) );
        }
    }

    /**
     * AJAX: Run migration.
     */
    public function ajax_run_migration() {
        check_ajax_referer( 'cca_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        $result = CCA_Migration::run_migration();

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( $result );
    }
}
