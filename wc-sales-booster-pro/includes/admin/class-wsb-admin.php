<?php
/**
 * Admin pages registration.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Admin {

    /**
     * Initialize admin hooks.
     */
    public function init(): void {
        add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Register the admin menu page.
     */
    public function add_menu_pages(): void {
        add_menu_page(
            __( 'Sales Booster', 'wsb-pro' ),
            __( 'Sales Booster', 'wsb-pro' ),
            'manage_woocommerce',
            'wsb-pro',
            array( $this, 'render_admin_page' ),
            'dashicons-chart-line',
            56
        );
    }

    /**
     * Render the admin page shell (React app mounts here).
     */
    public function render_admin_page(): void {
        echo '<div id="wsb-admin-root" class="wsb-admin"></div>';
    }

    /**
     * Enqueue admin assets (React app).
     *
     * @param string $hook_suffix Current admin page hook.
     */
    public function enqueue_admin_assets( string $hook_suffix ): void {
        if ( 'toplevel_page_wsb-pro' !== $hook_suffix ) {
            return;
        }

        // Hide WP admin bar and sidebar for full-screen takeover.
        add_action( 'admin_head', array( $this, 'hide_wp_chrome' ) );

        $build_dir = WSB_PLUGIN_DIR . 'admin-ui/build/';
        $build_url = WSB_PLUGIN_URL . 'admin-ui/build/';

        // Enqueue the built React app.
        if ( file_exists( $build_dir . 'admin.js' ) ) {
            wp_enqueue_script(
                'wsb-admin-app',
                $build_url . 'admin.js',
                array(),
                WSB_VERSION,
                true
            );

            wp_localize_script( 'wsb-admin-app', 'wsbAdmin', array(
                'restUrl'    => esc_url_raw( rest_url( 'wsb/v1/' ) ),
                'nonce'      => wp_create_nonce( 'wp_rest' ),
                'adminUrl'   => admin_url(),
                'pluginUrl'  => WSB_PLUGIN_URL,
                'version'    => WSB_VERSION,
                'locale'     => get_locale(),
                'currency'   => get_woocommerce_currency(),
                'currSymbol' => get_woocommerce_currency_symbol(),
            ) );
        }

        if ( file_exists( $build_dir . 'admin.css' ) ) {
            wp_enqueue_style(
                'wsb-admin-app',
                $build_url . 'admin.css',
                array(),
                WSB_VERSION
            );
        }
    }

    /**
     * Hide WordPress admin chrome for full-screen experience.
     */
    public function hide_wp_chrome(): void {
        echo '<style>
            #wpcontent { margin-left: 0 !important; padding-left: 0 !important; }
            #adminmenumain, #adminmenuback, #adminmenuwrap,
            #wpadminbar, #wpfooter, .update-nag, .notice:not(.wsb-notice) {
                display: none !important;
            }
            html.wp-toolbar { padding-top: 0 !important; }
            #wpbody-content { padding-bottom: 0; }
            #wsb-admin-root {
                position: fixed;
                top: 0; left: 0; right: 0; bottom: 0;
                z-index: 99999;
                overflow: hidden;
            }
            .wsb-admin-layout__main {
                overflow-y: auto;
                height: 100vh;
            }
        </style>';
    }
}
