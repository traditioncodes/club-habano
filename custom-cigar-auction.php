<?php
/**
 * Plugin Name: Custom Cigar Auction Product Creator
 * Description: Custom auction product creation form for Cuban cigar vendors - replaces Dokan default product form
 * Version: 1.0.0
 * Author: Anjal Parikh
 * Text Domain: custom-cigar-auction
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 * Requires Plugins: woocommerce
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'CCA_VERSION', '1.4.9' );
define( 'CCA_PLUGIN_FILE', __FILE__ );
define( 'CCA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main Custom Cigar Auction Class
 *
 * @class Custom_Cigar_Auction
 * @version 1.0.0
 */
final class Custom_Cigar_Auction {

    /**
     * Plugin instance
     *
     * @var Custom_Cigar_Auction
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return Custom_Cigar_Auction
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Ensure cigar specs DB table exists (runs early, before class init).
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-db.php';
        add_action( 'plugins_loaded', array( 'CCA_DB', 'maybe_create_table' ), 5 );

        // Initialize plugin - run LATE to ensure dependencies are loaded
        add_action( 'plugins_loaded', array( $this, 'init' ), 999 );

        // Load plugin textdomain
        add_action( 'init', array( $this, 'load_textdomain' ) );

        // Register cigar product attribute taxonomies
        add_action( 'init', array( $this, 'register_taxonomies' ), 5 );

        // Declare WooCommerce HPOS compatibility
        add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
    }

    /**
     * Declare WooCommerce HPOS compatibility
     */
    public function declare_wc_compatibility() {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }

    /**
     * Check if required plugins are active
     *
     * @return bool
     */
    public function check_dependencies() {
        error_log( 'CCA: Checking dependencies...' );

        $missing_plugins = array();

        // Check for WooCommerce
        $wc_exists = class_exists( 'WooCommerce' );
        error_log( 'CCA: WooCommerce class exists: ' . ( $wc_exists ? 'YES' : 'NO' ) );
        if ( ! $wc_exists ) {
            $missing_plugins[] = 'WooCommerce';
        }

        // Check for Dokan
        $dokan_func = function_exists( 'dokan' );
        $dokan_class = class_exists( 'WeDevs\Dokan\Plugin' );
        error_log( 'CCA: Dokan function exists: ' . ( $dokan_func ? 'YES' : 'NO' ) );
        error_log( 'CCA: Dokan class exists: ' . ( $dokan_class ? 'YES' : 'NO' ) );
        if ( ! $dokan_func && ! $dokan_class ) {
            $missing_plugins[] = 'Dokan';
        }

        // Check for Auction Plugin - check for constant or function instead of class
        $auction_exists = defined( 'EDD_UWA_AUCTION_PRO_STORE_URL' ) || class_exists( 'WC_Product_Auction' );
        error_log( 'CCA: Auction plugin active: ' . ( $auction_exists ? 'YES' : 'NO' ) );
        if ( ! $auction_exists ) {
            $missing_plugins[] = 'Ultimate WooCommerce Auction Pro';
        }

        // Show admin notice if dependencies are missing
        if ( ! empty( $missing_plugins ) ) {
            error_log( 'CCA: Missing plugins: ' . implode( ', ', $missing_plugins ) );
            add_action( 'admin_notices', function() use ( $missing_plugins ) {
                ?>
                <div class="notice notice-error">
                    <p>
                        <strong><?php esc_html_e( 'Custom Cigar Auction Product Creator', 'custom-cigar-auction' ); ?></strong>
                        <?php esc_html_e( ' requires the following plugins to be installed and active:', 'custom-cigar-auction' ); ?>
                    </p>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <?php foreach ( $missing_plugins as $plugin ) : ?>
                            <li><?php echo esc_html( $plugin ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php
            } );
            return false;
        }

        error_log( 'CCA: All dependencies satisfied!' );
        return true;
    }

    /**
     * Initialize plugin
     */
    public function init() {
        error_log( 'CCA: Init method called at plugins_loaded priority 999' );

        // Check dependencies but don't block initialization
        $dependencies_met = $this->check_dependencies();

        if ( ! $dependencies_met ) {
            error_log( 'CCA: Dependencies not met, but continuing anyway...' );
            // Show admin notice but don't return - let it try to load
        } else {
            error_log( 'CCA: All dependencies met!' );
        }

        // Include required files
        $this->includes();

        // Initialize classes
        $this->init_classes();

        // Add admin notice for successful initialization (only for admins and vendors)
        if ( $dependencies_met && ( current_user_can( 'manage_options' ) || dokan_is_user_seller( get_current_user_id() ) ) ) {
            add_action( 'admin_notices', array( $this, 'show_activation_notice' ) );
        }
    }

    /**
     * Show activation notice
     */
    public function show_activation_notice() {
        // Only show once per user
        $user_id = get_current_user_id();
        $notice_dismissed = get_user_meta( $user_id, 'cca_activation_notice_dismissed', true );

        if ( $notice_dismissed ) {
            return;
        }

        ?>
        <div class="notice notice-success is-dismissible" data-cca-notice="activation">
            <p>
                <strong><?php esc_html_e( 'Custom Cigar Auction Plugin Active!', 'custom-cigar-auction' ); ?></strong>
                <?php esc_html_e( 'The custom auction product form is now enabled. Go to Dashboard → Products → Add New to test.', 'custom-cigar-auction' ); ?>
            </p>
        </div>
        <script>
            jQuery(document).ready(function($) {
                $('[data-cca-notice="activation"]').on('click', '.notice-dismiss', function() {
                    $.post('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
                        action: 'cca_dismiss_activation_notice'
                    });
                });
            });
        </script>
        <?php

        // Auto-dismiss after showing
        update_user_meta( $user_id, 'cca_activation_notice_dismissed', '1' );
    }

    /**
     * Include required files
     */
    private function includes() {
        // Core classes (class-cca-db.php already loaded in init_hooks)
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-migration.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-dashboard.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-shortcode-handler.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-form-processor.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-cigar-data.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-ajax-handler.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-shop-display.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-image-resolver.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-my-account-data.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-my-account.php';
        require_once CCA_PLUGIN_DIR . 'includes/class-cca-geo-filter.php';

        // Admin classes
        if ( is_admin() ) {
            require_once CCA_PLUGIN_DIR . 'includes/class-cca-admin.php';
        }

        // Template functions (available globally)
        require_once CCA_PLUGIN_DIR . 'includes/cca-template-functions.php';
    }

    /**
     * Initialize classes
     */
    private function init_classes() {
        error_log( 'CCA: Initializing classes...' );

        // Initialize custom dashboard (adds "Cigar Auctions" menu to Dokan)
        CCA_Dashboard::instance();
        error_log( 'CCA: Dashboard initialized' );

        // Initialize shortcode handler (for Dokan override compatibility)
        CCA_Shortcode_Handler::instance();
        error_log( 'CCA: Shortcode Handler initialized' );

        // Initialize form processor
        CCA_Form_Processor::instance();
        error_log( 'CCA: Form Processor initialized' );

        // Initialize cigar data handler
        CCA_Cigar_Data::instance();
        error_log( 'CCA: Cigar Data initialized' );

        // Initialize AJAX handler
        CCA_AJAX_Handler::instance();
        error_log( 'CCA: AJAX Handler initialized' );

        // Initialize My Account tile navigation and header dropdown
        CCA_My_Account::instance();

        // Initialize geo-filter (delivery preference enforcement)
        CCA_Geo_Filter::instance();

        // Initialize image resolver — substitutes the default cigar image for instock listings.
        CCA_Image_Resolver::instance();

        // Initialize admin pages (cigar specs management, migration)
        if ( is_admin() ) {
            CCA_Admin::instance();
            error_log( 'CCA: Admin initialized' );
        }

        // Note: Shop display for auction products is handled via child theme template override
        // See: woodmart-child/woocommerce/content-product.php
    }

    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'custom-cigar-auction',
            false,
            dirname( CCA_PLUGIN_BASENAME ) . '/languages'
        );
    }

    /**
     * Register cigar product attribute taxonomies
     */
    public function register_taxonomies() {
        $taxonomies = array(
            'pa_brand' => array(
                'label'        => __( 'Brand', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'brand' ),
                'hierarchical' => false,
            ),
            'pa_vitola' => array(
                'label'        => __( 'Vitola', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'vitola' ),
                'hierarchical' => false,
            ),
            'pa_ring-gauge' => array(
                'label'        => __( 'Ring Gauge', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'ring-gauge' ),
                'hierarchical' => false,
            ),
            'pa_length' => array(
                'label'        => __( 'Length', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'length' ),
                'hierarchical' => false,
            ),
            'pa_packaging' => array(
                'label'        => __( 'Packaging', 'custom-cigar-auction' ),
                'rewrite'      => array( 'slug' => 'packaging' ),
                'hierarchical' => false,
            ),
        );

        foreach ( $taxonomies as $taxonomy => $args ) {
            if ( ! taxonomy_exists( $taxonomy ) ) {
                register_taxonomy(
                    $taxonomy,
                    'product',
                    array(
                        'label'             => $args['label'],
                        'rewrite'           => $args['rewrite'],
                        'hierarchical'      => $args['hierarchical'],
                        'public'            => true,
                        'show_ui'           => true,
                        'show_in_nav_menus' => false,
                        'show_admin_column' => true,
                        'query_var'         => true,
                    )
                );
            }
        }
    }

    /**
     * Get template path
     *
     * @param string $template_name
     * @return string
     */
    public static function get_template_path( $template_name ) {
        return CCA_PLUGIN_DIR . 'templates/' . $template_name;
    }

    /**
     * Load template
     *
     * @param string $template_name
     * @param array $args
     */
    public static function load_template( $template_name, $args = array() ) {
        if ( ! empty( $args ) && is_array( $args ) ) {
            extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        }

        $template_path = self::get_template_path( $template_name );

        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
    }
}

/**
 * Main instance of Custom_Cigar_Auction
 *
 * @return Custom_Cigar_Auction
 */
function custom_cigar_auction() {
    return Custom_Cigar_Auction::instance();
}

// Create/upgrade DB table on plugin activation.
register_activation_hook( __FILE__, array( 'CCA_DB', 'maybe_create_table' ) );

// Initialize the plugin
custom_cigar_auction();
