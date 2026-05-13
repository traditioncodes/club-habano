<?php
/**
 * My Account page — desktop dashboard shell and header dropdown.
 *
 * Replaces the default WooCommerce sidebar with a left-rail nav
 * (avatar, vertical menu, log out) and renders a custom dashboard
 * landing view (header, stat cards, four section tables) on the
 * /my-account/ root. Existing WooCommerce endpoints (orders,
 * uwa-auctions, edit-account, subscriptions, etc.) continue to
 * render their own content inside the new layout.
 *
 * Data wiring for the dashboard tables is handled in follow-up
 * phases — this class only assembles the shell.
 *
 * @package CustomCigarAuction
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CCA_My_Account {

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action( 'init', array( $this, 'register_endpoints' ) );
        add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );
        add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'setup_my_account_page' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_my_account_assets' ) );
        add_filter( 'woodmart_account_element_dropdown', array( $this, 'custom_header_dropdown' ), 20 );
    }

    /**
     * Register custom WC account endpoints (items-sold, etc.).
     */
    public function register_endpoints() {
        add_rewrite_endpoint( 'items-sold', EP_ROOT | EP_PAGES );
    }

    /**
     * Tell WooCommerce about our endpoint query vars so
     * wc_get_account_endpoint_url() resolves correctly.
     */
    public function add_query_vars( $vars ) {
        $vars['items-sold'] = 'items-sold';
        return $vars;
    }

    /**
     * One-time rewrite flush after registering new endpoints.
     */
    public function maybe_flush_rewrite_rules() {
        if ( ! get_option( 'cca_myaccount_rewrite_flushed_v1' ) ) {
            flush_rewrite_rules();
            update_option( 'cca_myaccount_rewrite_flushed_v1', true );
        }
    }

    /**
     * Swap the default WC sidebar for our left-rail and replace the
     * default dashboard content handler.
     */
    public function setup_my_account_page() {
        if ( ! is_account_page() ) {
            return;
        }

        // Replace default sidebar with our own.
        remove_action( 'woocommerce_account_navigation', 'woocommerce_account_navigation' );
        add_action( 'woocommerce_account_navigation', array( $this, 'render_sidebar' ) );

        // Replace the default content handler so we control the dashboard view.
        remove_action( 'woocommerce_account_content', 'woocommerce_account_content', 10 );
        add_action( 'woocommerce_account_content', array( $this, 'render_account_content' ), 10 );
    }

    /**
     * Render the dashboard view on the my-account root, otherwise let
     * the matching WC endpoint render its content as normal.
     */
    public function render_account_content() {
        global $wp;

        // The uwa-auctions endpoint hosts both Active Bids (default) and
        // Watchlist (?display=watchlist) views — render our own templates
        // instead of UWA's default output.
        if ( isset( $wp->query_vars['uwa-auctions'] ) ) {
            $display = isset( $_GET['display'] ) ? sanitize_text_field( wp_unslash( $_GET['display'] ) ) : '';
            $current_user = get_user_by( 'id', get_current_user_id() );

            if ( 'watchlist' === $display ) {
                include CCA_PLUGIN_DIR . 'templates/my-account/watchlist.php';
            } else {
                include CCA_PLUGIN_DIR . 'templates/my-account/active-bids.php';
            }
            return;
        }

        // Orders list — render our own template instead of WC's default.
        // The single-order view (view-order endpoint) is left to WC.
        if ( isset( $wp->query_vars['orders'] ) ) {
            $current_user = get_user_by( 'id', get_current_user_id() );
            include CCA_PLUGIN_DIR . 'templates/my-account/orders.php';
            return;
        }

        // Items Sold — sellers only.
        if ( isset( $wp->query_vars['items-sold'] ) ) {
            $current_user = get_user_by( 'id', get_current_user_id() );
            include CCA_PLUGIN_DIR . 'templates/my-account/items-sold.php';
            return;
        }

        foreach ( $wp->query_vars as $key => $value ) {
            if ( 'page' === $key || 'pagename' === $key || 'page_id' === $key ) {
                continue;
            }
            if ( has_action( 'woocommerce_account_' . $key . '_endpoint' ) ) {
                do_action( 'woocommerce_account_' . $key . '_endpoint', $value );
                return;
            }
        }

        // No endpoint matched — render our dashboard.
        $current_user = get_user_by( 'id', get_current_user_id() );
        include CCA_PLUGIN_DIR . 'templates/my-account/dashboard.php';
    }

    /**
     * Render the left-rail sidebar: avatar block + vertical nav + log out.
     */
    public function render_sidebar() {
        $user_id  = get_current_user_id();
        $user     = get_user_by( 'id', $user_id );

        if ( ! $user ) {
            return;
        }

        $selling_enabled = 'yes' === get_user_meta( $user_id, 'dokan_enable_selling', true );
        $active          = $this->get_active_item();

        $items = array(
            'dashboard' => array(
                'label' => __( 'Dashboard', 'custom-cigar-auction' ),
                'url'   => wc_get_page_permalink( 'myaccount' ),
            ),
            'active-bids' => array(
                'label' => __( 'Active Bids', 'custom-cigar-auction' ),
                'url'   => wc_get_account_endpoint_url( 'uwa-auctions' ),
            ),
            'watchlist' => array(
                'label' => __( 'Watchlist', 'custom-cigar-auction' ),
                'url'   => wc_get_account_endpoint_url( 'uwa-auctions' ) . '?display=watchlist',
            ),
            'orders' => array(
                'label' => __( 'Orders', 'custom-cigar-auction' ),
                'url'   => wc_get_account_endpoint_url( 'orders' ),
            ),
            'listings' => array(
                'label'        => __( 'Listings', 'custom-cigar-auction' ),
                'url'          => home_url( '/dashboard/cca-products/' ),
                'sellers_only' => true,
            ),
            'items-sold' => array(
                'label'        => __( 'Items Sold', 'custom-cigar-auction' ),
                'url'          => wc_get_account_endpoint_url( 'items-sold' ),
                'sellers_only' => true,
            ),
            'wallet' => array(
                'label' => __( 'Wallet', 'custom-cigar-auction' ),
                'url'   => '#',
            ),
            'subscription' => array(
                'label' => __( 'Subscription', 'custom-cigar-auction' ),
                'url'   => wc_get_account_endpoint_url( 'subscriptions' ),
            ),
            'settings' => array(
                'label' => __( 'Settings', 'custom-cigar-auction' ),
                'url'   => wc_get_account_endpoint_url( 'edit-account' ),
            ),
        );

        $display_name = $user->display_name ? $user->display_name : $user->user_login;
        $handle       = $user->user_login;
        $avatar_url   = get_avatar_url( $user_id, array( 'size' => 282 ) );
        $logout_url   = wc_get_account_endpoint_url( 'customer-logout' );
        ?>
        <aside class="cca-myaccount-sidebar" aria-label="<?php esc_attr_e( 'Account navigation', 'custom-cigar-auction' ); ?>">
            <div class="cca-myaccount-sidebar__user">
                <div class="cca-myaccount-sidebar__avatar">
                    <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $display_name ); ?>" />
                </div>
                <p class="cca-myaccount-sidebar__name"><?php echo esc_html( $display_name ); ?></p>
                <p class="cca-myaccount-sidebar__handle"><?php echo esc_html( $handle ); ?></p>
            </div>

            <nav class="cca-myaccount-sidebar__nav">
                <?php foreach ( $items as $key => $item ) :
                    if ( ! empty( $item['sellers_only'] ) && ! $selling_enabled ) {
                        continue;
                    }
                    $classes = 'cca-myaccount-sidebar__link' . ( $key === $active ? ' is-active' : '' );
                    ?>
                    <a href="<?php echo esc_url( $item['url'] ); ?>" class="<?php echo esc_attr( $classes ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
                <?php endforeach; ?>
            </nav>

            <hr class="cca-myaccount-sidebar__divider" />

            <div class="cca-myaccount-sidebar__logout">
                <a href="<?php echo esc_url( $logout_url ); ?>" class="cca-myaccount-sidebar__link"><?php esc_html_e( 'Log Out', 'custom-cigar-auction' ); ?></a>
            </div>
        </aside>
        <?php
    }

    /**
     * Resolve the active sidebar item from the current WC endpoint.
     */
    private function get_active_item() {
        global $wp;

        if ( isset( $wp->query_vars['uwa-auctions'] ) ) {
            if ( isset( $_GET['display'] ) && 'watchlist' === sanitize_text_field( wp_unslash( $_GET['display'] ) ) ) {
                return 'watchlist';
            }
            return 'active-bids';
        }

        if ( isset( $wp->query_vars['orders'] ) || isset( $wp->query_vars['view-order'] ) ) {
            return 'orders';
        }

        if ( isset( $wp->query_vars['items-sold'] ) ) {
            return 'items-sold';
        }

        if ( isset( $wp->query_vars['subscriptions'] ) || isset( $wp->query_vars['view-subscription'] ) ) {
            return 'subscription';
        }

        if ( isset( $wp->query_vars['edit-account'] ) ) {
            return 'settings';
        }

        return 'dashboard';
    }

    /**
     * Enqueue dashboard CSS and JS on the My Account page.
     */
    public function enqueue_my_account_assets() {
        if ( ! is_account_page() ) {
            return;
        }

        wp_enqueue_style(
            'cca-myaccount-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Roboto+Condensed:wght@600&display=swap',
            array(),
            null
        );

        wp_enqueue_style(
            'cca-myaccount',
            CCA_PLUGIN_URL . 'assets/css/my-account/my-account.css',
            array( 'cca-myaccount-fonts' ),
            CCA_VERSION
        );

        wp_enqueue_script(
            'cca-myaccount',
            CCA_PLUGIN_URL . 'assets/js/my-account.js',
            array( 'jquery' ),
            CCA_VERSION,
            true
        );
    }

    /**
     * Customize the header account dropdown menu.
     *
     * @param string $dropdown The dropdown HTML from Woodmart.
     * @return string Modified dropdown HTML.
     */
    public function custom_header_dropdown( $dropdown ) {
        $items = array(
            'Active Bids' => wc_get_account_endpoint_url( 'uwa-auctions' ),
            'Watchlist'   => wc_get_account_endpoint_url( 'uwa-auctions' ) . '?display=watchlist',
            'Orders'      => wc_get_account_endpoint_url( 'orders' ),
        );

        $user_id = get_current_user_id();
        if ( class_exists( 'WeDevs_Dokan' ) && 'yes' === get_user_meta( $user_id, 'dokan_enable_selling', true ) ) {
            $items['Seller Dashboard'] = home_url( '/dashboard/cca-products/' );
        }

        $items['Subscriptions']   = wc_get_account_endpoint_url( 'subscriptions' );
        $items['Account Details'] = wc_get_account_endpoint_url( 'edit-account' );
        $items['Logout']          = wc_get_account_endpoint_url( 'customer-logout' );

        $out = '<ul class="wd-sub-menu">';
        foreach ( $items as $label => $url ) {
            $out .= '<li class="woocommerce-MyAccount-navigation-link"><a href="' . esc_url( $url ) . '"><span>' . esc_html( $label ) . '</span></a></li>';
        }
        $out .= '</ul>';

        return preg_replace( '/<ul.*<\/ul>/s', $out, $dropdown );
    }
}
