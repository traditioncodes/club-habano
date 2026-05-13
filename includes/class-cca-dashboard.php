<?php
/**
 * Dashboard Handler - Creates custom Cigar Auction and Accessories menus in Dokan
 *
 * @package Custom_Cigar_Auction
 * @version 1.1.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * CCA Dashboard Class
 */
class CCA_Dashboard {

    /**
     * Instance
     *
     * @var CCA_Dashboard
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return CCA_Dashboard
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
        // Add custom menus to Dokan dashboard
        add_filter( 'dokan_get_dashboard_nav', array( $this, 'add_dashboard_menus' ), 20 );

        // Register custom query vars
        add_filter( 'query_vars', array( $this, 'register_query_vars' ), 10, 1 );

        // Add rewrite rules for Dokan
        add_filter( 'dokan_query_var_filter', array( $this, 'add_dokan_query_vars' ), 10, 1 );

        // Handle custom pages
        add_action( 'dokan_load_custom_template', array( $this, 'load_custom_templates' ), 10, 1 );

        // Add activation hook to flush rewrite rules
        add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ) );

        // Enqueue scripts and styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // Hide "Add New Product" button on Dokan Products page
        add_action( 'wp_head', array( $this, 'hide_dokan_add_product_button' ) );

        // Show selling disabled notice on vendor dashboard (inside content area)
        add_action( 'dokan_dashboard_content_inside_before', array( $this, 'show_selling_disabled_notice' ) );

        // Render tile navigation on all dashboard pages (before other content)
        add_action( 'dokan_dashboard_content_inside_before', array( $this, 'render_tile_navigation' ), 5 );
        add_action( 'dokan_order_content_inside_before', array( $this, 'render_tile_navigation' ), 5 );
        add_action( 'dokan_withdraw_content_inside_before', array( $this, 'render_tile_navigation' ), 5 );
        add_action( 'dokan_settings_content_inside_before', array( $this, 'render_tile_navigation' ), 5 );
    }

    /**
     * Hide the "Add New Product" button on the Dokan Products listing page.
     * Vendors should use the Cigar Auctions or Accessories tabs instead.
     */
    public function hide_dokan_add_product_button() {
        if ( ! function_exists( 'dokan_is_seller_dashboard' ) || ! dokan_is_seller_dashboard() ) {
            return;
        }

        echo '<style>.dokan-add-product-link { display: none !important; }</style>';
    }

    /**
     * Show a notice on the vendor dashboard when selling is disabled.
     */
    public function show_selling_disabled_notice() {
        if ( ! is_user_logged_in() ) {
            return;
        }

        if ( ! class_exists( 'MD_Permission_Manager' ) ) {
            return;
        }

        $can_sell = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_sell' );
        if ( $can_sell ) {
            return;
        }

        ?>
        <div class="cca-selling-disabled-notice">
            <i class="fas fa-exclamation-circle"></i>
            <div class="cca-selling-disabled-content">
                <p><?php esc_html_e( 'You are not permitted to sell at the moment. Please apply here to be approved as a vendor to sell on our platform.', 'custom-cigar-auction' ); ?></p>
                <a href="<?php echo esc_url( home_url( '/sellers-guide/' ) ); ?>" class="cca-apply-btn">
                    <?php esc_html_e( 'Apply to Sell', 'custom-cigar-auction' ); ?>
                </a>
            </div>
        </div>
        <style>
            /* Hide Dokan's own selling-disabled error banner */
            .dokan-dashboard .dokan-alert-danger { display: none !important; }

            .cca-selling-disabled-notice {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                background: #fff;
                border: 2px solid #782112;
                border-radius: 4px;
                padding: 15px 16px;
                margin-bottom: 20px;
            }
            .cca-selling-disabled-notice > i {
                color: #782112;
                font-size: 18px;
                flex-shrink: 0;
                margin-top: 2px;
            }
            .cca-selling-disabled-content p {
                margin: 0 0 10px;
                color: #000;
                font-size: 14px;
                line-height: 1.5;
            }
            .cca-apply-btn {
                display: inline-block;
                background: #782112;
                color: #fff !important;
                padding: 8px 20px;
                border-radius: 4px;
                text-decoration: none;
                font-size: 13px;
                font-weight: 600;
                transition: background 0.2s ease;
            }
            .cca-apply-btn:hover {
                background: #5e1a0e;
            }
        </style>
        <?php
    }

    /**
     * Render tile navigation on all vendor dashboard pages.
     */
    public function render_tile_navigation() {
        if ( ! function_exists( 'dokan_is_seller_dashboard' ) || ! dokan_is_seller_dashboard() ) {
            return;
        }

        // Determine which tile is active based on current query vars.
        global $wp;
        $active = '';

        if ( isset( $wp->query_vars['cca-products'] )
            || isset( $wp->query_vars['cigar-auctions'] )
            || isset( $wp->query_vars['accessories-dashboard'] )
            || isset( $wp->query_vars['buy-now-cigars'] )
        ) {
            $active = 'cca-products';
        } elseif ( isset( $wp->query_vars['orders'] ) ) {
            $active = 'orders';
        } elseif ( isset( $wp->query_vars['withdraw'] ) ) {
            $active = 'withdraw';
        } elseif ( isset( $wp->query_vars['settings'] ) ) {
            $sub = $wp->query_vars['settings'];
            if ( 'payment' === $sub ) {
                $active = 'payment';
            }
        }

        $tiles = array(
            'cca-products' => array(
                'label' => __( 'Products', 'custom-cigar-auction' ),
                'icon'  => 'far fa-folder-open',
                'url'   => dokan_get_navigation_url( 'cca-products' ),
            ),
            'orders' => array(
                'label' => __( 'Orders', 'custom-cigar-auction' ),
                'icon'  => 'far fa-clipboard',
                'url'   => dokan_get_navigation_url( 'orders' ),
            ),
            'withdraw' => array(
                'label' => __( 'Withdraw', 'custom-cigar-auction' ),
                'icon'  => 'far fa-money-bill-alt',
                'url'   => dokan_get_navigation_url( 'withdraw' ),
            ),
            'payment' => array(
                'label' => __( 'Payment Method', 'custom-cigar-auction' ),
                'icon'  => 'far fa-credit-card',
                'url'   => dokan_get_navigation_url( 'settings/payment' ),
            ),
        );

        ?>
        <nav class="cca-nav-tiles">
            <?php foreach ( $tiles as $key => $tile ) :
                $is_active = ( $key === $active );
                $classes   = 'cca-nav-tile' . ( $is_active ? ' cca-nav-tile--active' : '' );
            ?>
                <a href="<?php echo esc_url( $tile['url'] ); ?>" class="<?php echo esc_attr( $classes ); ?>">
                    <div class="cca-nav-tile__icon"><i class="<?php echo esc_attr( $tile['icon'] ); ?>"></i></div>
                    <span class="cca-nav-tile__label"><?php echo esc_html( $tile['label'] ); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /**
     * Add custom menus to Dokan dashboard
     *
     * @param array $urls
     * @return array
     */
    public function add_dashboard_menus( $urls ) {
        // Remove the default Dokan "Products" menu
        unset( $urls['products'] );

        // Single "Products" menu item for all listing types
        $urls['cca-products'] = array(
            'title'      => __( 'Products', 'custom-cigar-auction' ),
            'icon'       => '<i class="fas fa-briefcase"></i>',
            'url'        => dokan_get_navigation_url( 'cca-products' ),
            'pos'        => 21,
            'permission' => 'dokan_view_overview_menu',
        );

        return $urls;
    }

    /**
     * Register custom query vars with WordPress
     *
     * @param array $vars
     * @return array
     */
    public function register_query_vars( $vars ) {
        $vars[] = 'cca-products';
        $vars[] = 'cigar-auctions';
        $vars[] = 'accessories-dashboard';
        $vars[] = 'buy-now-cigars';
        $vars[] = 'cca_action';
        $vars[] = 'cca_product_id';
        return $vars;
    }

    /**
     * Add custom query vars to Dokan's system
     *
     * @param array $query_vars
     * @return array
     */
    public function add_dokan_query_vars( $query_vars ) {
        $query_vars[] = 'cca-products';
        $query_vars[] = 'cigar-auctions';
        $query_vars[] = 'accessories-dashboard';
        $query_vars[] = 'buy-now-cigars';
        return $query_vars;
    }

    /**
     * Flush rewrite rules if needed
     */
    public function maybe_flush_rewrite_rules() {
        $flushed = get_option( 'cca_rewrite_rules_flushed_v4', false );

        if ( ! $flushed ) {
            flush_rewrite_rules();
            update_option( 'cca_rewrite_rules_flushed_v4', true );
        }
    }

    /**
     * Load custom templates
     *
     * @param array $query_vars
     */
    public function load_custom_templates( $query_vars ) {
        if ( isset( $query_vars['cca-products'] ) ) {
            $this->render_products_landing_page();
            return;
        }

        if ( isset( $query_vars['cigar-auctions'] ) ) {
            $this->render_cigar_auctions_page();
            return;
        }

        if ( isset( $query_vars['accessories-dashboard'] ) ) {
            $this->render_accessories_page();
            return;
        }

        if ( isset( $query_vars['buy-now-cigars'] ) ) {
            $this->render_buy_now_page();
            return;
        }
    }

    /**
     * Render the unified products landing page
     */
    private function render_products_landing_page() {
        $this->load_template( 'products-landing' );
    }

    /**
     * Render cigar auctions page
     */
    private function render_cigar_auctions_page() {
        // Check auction listing permission
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_list_auctions = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_list_auctions' );
            if ( ! $can_list_auctions ) {
                echo '<div class="dokan-alert dokan-alert-warning">';
                echo '<p>' . esc_html__( 'Listing auctions requires a Connoisseur tier subscription or higher.', 'custom-cigar-auction' ) . '</p>';
                echo '<a href="' . esc_url( home_url( '/membership/' ) ) . '" class="dokan-btn dokan-btn-theme">' . esc_html__( 'View Memberships', 'custom-cigar-auction' ) . '</a>';
                echo '</div>';
                return;
            }
        }

        $action     = isset( $_GET['cca_action'] ) ? sanitize_text_field( $_GET['cca_action'] ) : 'list';
        $product_id = isset( $_GET['cca_product_id'] ) ? absint( $_GET['cca_product_id'] ) : 0;

        switch ( $action ) {
            case 'add':
                $this->load_template( 'add-product' );
                break;

            case 'edit':
                // Block editing live auctions
                if ( $product_id && function_exists( 'cca_is_active_auction' ) && cca_is_active_auction( $product_id ) ) {
                    echo '<div class="dokan-alert dokan-alert-danger">';
                    echo '<p>' . esc_html__( 'This auction is currently live and cannot be edited.', 'custom-cigar-auction' ) . '</p>';
                    echo '<a href="' . esc_url( self::get_products_url() ) . '" class="dokan-btn dokan-btn-theme">' . esc_html__( 'Back to Products', 'custom-cigar-auction' ) . '</a>';
                    echo '</div>';
                    return;
                }
                $this->load_template( 'edit-product', array( 'product_id' => $product_id ) );
                break;

            case 'list':
            default:
                $this->load_template( 'product-listing' );
                break;
        }
    }

    /**
     * Render accessories page
     */
    private function render_accessories_page() {
        // Check accessories selling permission
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_sell_accessories = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_sell_accessories' );
            if ( ! $can_sell_accessories ) {
                echo '<div class="dokan-alert dokan-alert-warning">';
                echo '<p>' . esc_html__( 'Selling accessories requires admin approval. Please contact the administrator.', 'custom-cigar-auction' ) . '</p>';
                echo '</div>';
                return;
            }
        }

        $action     = isset( $_GET['cca_action'] ) ? sanitize_text_field( $_GET['cca_action'] ) : 'list';
        $product_id = isset( $_GET['cca_product_id'] ) ? absint( $_GET['cca_product_id'] ) : 0;

        switch ( $action ) {
            case 'add':
                $this->load_template( 'add-accessory' );
                break;

            case 'edit':
                $this->load_template( 'edit-accessory', array( 'product_id' => $product_id ) );
                break;

            case 'list':
            default:
                $this->load_template( 'accessories-listing' );
                break;
        }
    }

    /**
     * Render buy now cigars page
     */
    private function render_buy_now_page() {
        // Check buy now permission
        if ( class_exists( 'MD_Permission_Manager' ) ) {
            $can_buy_now = MD_Permission_Manager::can_user( get_current_user_id(), 'md_can_buy_now' );
            if ( ! $can_buy_now ) {
                echo '<div class="dokan-alert dokan-alert-warning">';
                echo '<p>' . esc_html__( 'Listing buy-now cigars requires a Gentleman tier subscription or higher.', 'custom-cigar-auction' ) . '</p>';
                echo '<a href="' . esc_url( home_url( '/membership/' ) ) . '" class="dokan-btn dokan-btn-theme">' . esc_html__( 'View Memberships', 'custom-cigar-auction' ) . '</a>';
                echo '</div>';
                return;
            }
        }

        $action     = isset( $_GET['cca_action'] ) ? sanitize_text_field( $_GET['cca_action'] ) : 'list';
        $product_id = isset( $_GET['cca_product_id'] ) ? absint( $_GET['cca_product_id'] ) : 0;

        switch ( $action ) {
            case 'add':
                $this->load_template( 'add-buy-now' );
                break;

            case 'edit':
                $this->load_template( 'edit-buy-now', array( 'product_id' => $product_id ) );
                break;

            case 'list':
            default:
                // Redirect to products landing since buy-now doesn't have its own listing
                wp_safe_redirect( self::get_products_url() );
                exit;
        }
    }

    /**
     * Load template
     *
     * @param string $template_name
     * @param array $args
     */
    private function load_template( $template_name, $args = array() ) {
        if ( ! empty( $args ) && is_array( $args ) ) {
            extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        }

        $template_path = CCA_PLUGIN_DIR . 'templates/dashboard/' . $template_name . '.php';

        if ( file_exists( $template_path ) ) {
            include $template_path;
        } else {
            echo '<div class="dokan-alert dokan-alert-danger">';
            echo esc_html__( 'Template not found: ', 'custom-cigar-auction' ) . esc_html( $template_name );
            echo '</div>';
        }
    }

    /**
     * Enqueue assets for dashboard pages
     */
    public function enqueue_assets() {
        if ( ! function_exists( 'dokan_is_seller_dashboard' ) || ! dokan_is_seller_dashboard() ) {
            return;
        }

        global $wp_query;

        // Navigation tiles CSS — loaded on all dashboard pages.
        wp_enqueue_style(
            'cca-nav-tiles',
            CCA_PLUGIN_URL . 'assets/css/nav-tiles.css',
            array(),
            CCA_VERSION
        );

        // Products landing page assets
        if ( isset( $wp_query->query_vars['cca-products'] ) ) {
            wp_enqueue_style(
                'cca-products-landing',
                CCA_PLUGIN_URL . 'assets/css/products-landing.css',
                array(),
                CCA_VERSION
            );

            wp_localize_script(
                'jquery',
                'ccaAjax',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_delete_product_nonce' ),
                )
            );
        }

        // Cigar Auctions page assets
        if ( isset( $wp_query->query_vars['cigar-auctions'] ) ) {
            wp_enqueue_style(
                'cca-auction-form',
                CCA_PLUGIN_URL . 'assets/css/auction-form.css',
                array(),
                CCA_VERSION
            );

            wp_enqueue_script(
                'cca-auction-form',
                CCA_PLUGIN_URL . 'assets/js/auction-form.js',
                array( 'jquery' ),
                CCA_VERSION,
                true
            );

            wp_localize_script(
                'cca-auction-form',
                'ccaCigarData',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_cigar_data_nonce' ),
                )
            );

            wp_localize_script(
                'cca-auction-form',
                'ccaAjax',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_delete_product_nonce' ),
                )
            );
        }

        // Accessories page assets
        if ( isset( $wp_query->query_vars['accessories-dashboard'] ) ) {
            wp_enqueue_media();

            wp_enqueue_style(
                'cca-auction-form-shared',
                CCA_PLUGIN_URL . 'assets/css/auction-form.css',
                array(),
                CCA_VERSION
            );

            wp_enqueue_style(
                'cca-accessories-form',
                CCA_PLUGIN_URL . 'assets/css/accessories-form.css',
                array( 'cca-auction-form-shared' ),
                CCA_VERSION
            );

            wp_enqueue_script(
                'cca-accessories-form',
                CCA_PLUGIN_URL . 'assets/js/accessories-form.js',
                array( 'jquery' ),
                CCA_VERSION,
                true
            );

            wp_localize_script(
                'cca-accessories-form',
                'ccaAccessoriesData',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_ajax_nonce' ),
                )
            );
        }

        // Buy Now Cigars page assets
        if ( isset( $wp_query->query_vars['buy-now-cigars'] ) ) {
            wp_enqueue_style(
                'cca-auction-form-shared',
                CCA_PLUGIN_URL . 'assets/css/auction-form.css',
                array(),
                CCA_VERSION
            );

            wp_enqueue_style(
                'cca-buy-now-form',
                CCA_PLUGIN_URL . 'assets/css/buy-now-form.css',
                array( 'cca-auction-form-shared' ),
                CCA_VERSION
            );

            wp_enqueue_script(
                'cca-buy-now-form',
                CCA_PLUGIN_URL . 'assets/js/buy-now-form.js',
                array( 'jquery' ),
                CCA_VERSION,
                true
            );

            wp_localize_script(
                'cca-buy-now-form',
                'ccaBuyNowData',
                array(
                    'ajaxurl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'cca_cigar_data_nonce' ),
                )
            );
        }
    }

    // -------------------------------------------------------
    // Products landing URL helper
    // -------------------------------------------------------

    /**
     * @return string
     */
    public static function get_products_url() {
        return dokan_get_navigation_url( 'cca-products' );
    }

    // -------------------------------------------------------
    // Cigar Auctions URL helpers
    // -------------------------------------------------------

    /**
     * @return string
     */
    public static function get_listing_url() {
        return dokan_get_navigation_url( 'cigar-auctions' );
    }

    /**
     * @return string
     */
    public static function get_add_url() {
        return add_query_arg( 'cca_action', 'add', dokan_get_navigation_url( 'cigar-auctions' ) );
    }

    /**
     * @param int $product_id
     * @return string
     */
    public static function get_edit_url( $product_id ) {
        return add_query_arg(
            array(
                'cca_action'     => 'edit',
                'cca_product_id' => $product_id,
            ),
            dokan_get_navigation_url( 'cigar-auctions' )
        );
    }

    // -------------------------------------------------------
    // Accessories URL helpers
    // -------------------------------------------------------

    /**
     * @return string
     */
    public static function get_accessories_listing_url() {
        return dokan_get_navigation_url( 'accessories-dashboard' );
    }

    /**
     * @return string
     */
    public static function get_accessories_add_url() {
        return add_query_arg( 'cca_action', 'add', dokan_get_navigation_url( 'accessories-dashboard' ) );
    }

    /**
     * @param int $product_id
     * @return string
     */
    public static function get_accessories_edit_url( $product_id ) {
        return add_query_arg(
            array(
                'cca_action'     => 'edit',
                'cca_product_id' => $product_id,
            ),
            dokan_get_navigation_url( 'accessories-dashboard' )
        );
    }

    // -------------------------------------------------------
    // Buy Now Cigars URL helpers
    // -------------------------------------------------------

    /**
     * @return string
     */
    public static function get_buy_now_url() {
        return dokan_get_navigation_url( 'buy-now-cigars' );
    }

    /**
     * @return string
     */
    public static function get_buy_now_add_url() {
        return add_query_arg( 'cca_action', 'add', dokan_get_navigation_url( 'buy-now-cigars' ) );
    }

    /**
     * @param int $product_id
     * @return string
     */
    public static function get_buy_now_edit_url( $product_id ) {
        return add_query_arg(
            array(
                'cca_action'     => 'edit',
                'cca_product_id' => $product_id,
            ),
            dokan_get_navigation_url( 'buy-now-cigars' )
        );
    }
}
