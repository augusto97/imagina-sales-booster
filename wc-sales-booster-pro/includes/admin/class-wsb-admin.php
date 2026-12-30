<?php
/**
 * Admin pages registration.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Admin {

    /** @var string|false Hook suffix of the registered admin page. */
    private $page_hook = false;

    /**
     * Initialize admin hooks.
     */
    public function init(): void {
        // Priority 60 puts the item after WooCommerce's own submenu entries.
        add_action( 'admin_menu', array( $this, 'add_menu_pages' ), 60 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Register the admin page as a WooCommerce submenu.
     *
     * The plugin extends WooCommerce, so it belongs under that menu rather
     * than claiming a top-level slot of its own.
     */
    public function add_menu_pages(): void {
        // Keep the returned suffix rather than hard-coding it: it changes with
        // the parent menu (it was "toplevel_page_wsb-pro" while this was a
        // top-level entry), and a stale string means assets never enqueue.
        $this->page_hook = add_submenu_page(
            'woocommerce',
            __( 'Imagina Sales Booster', 'wsb-pro' ),
            __( 'Imagina Sales Booster', 'wsb-pro' ),
            'manage_woocommerce',
            'wsb-pro',
            array( $this, 'render_admin_page' )
        );
    }

    /**
     * Render the admin page shell (React app mounts here).
     *
     * The app renders inside the normal WordPress admin canvas — the admin bar
     * and the main menu stay visible. An earlier version took over the whole
     * viewport to dodge style collisions, but that left people unsure how to
     * get back to WordPress; the collisions are handled by the reset layer in
     * base.css instead.
     */
    public function render_admin_page(): void {
        echo '<div id="wsb-admin-root" class="wsb-admin"><div class="wsb-boot">' .
            esc_html__( 'Loading…', 'wsb-pro' ) .
            '</div></div>';
    }

    /**
     * Enqueue admin assets (React app).
     *
     * @param string $hook_suffix Current admin page hook.
     */
    public function enqueue_admin_assets( string $hook_suffix ): void {
        if ( ! $this->page_hook || $hook_suffix !== $this->page_hook ) {
            return;
        }

        $build_dir = WSB_PLUGIN_DIR . 'admin-ui/build/';
        $build_url = WSB_PLUGIN_URL . 'admin-ui/build/';

        // Enqueue the built React app.
        if ( file_exists( $build_dir . 'admin.js' ) ) {
            wp_enqueue_media(); // Image fields: choose from the media library.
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
                'language'   => self::admin_language(),
                'autoLanguage' => 0 === strpos( get_user_locale(), 'es' ) ? 'es' : 'en',
                'icons'      => WSB_UI::ICONS,
                'iconAliases' => WSB_UI::ALIASES,
                'brand'      => WSB_UI::brand(),
                'themeColors' => WSB_UI::theme_colors(),
                'currency'   => get_woocommerce_currency(),
                'currSymbol' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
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
     * Language of the plugin's admin panel: the one chosen in its Settings,
     * or (Automatic) the WordPress profile language of the current user.
     */
    public static function admin_language(): string {
        $settings = json_decode( (string) get_option( 'wsb_global_settings', '' ), true );
        $choice   = is_array( $settings ) ? (string) ( $settings['admin_language'] ?? 'auto' ) : 'auto';
        if ( in_array( $choice, array( 'en', 'es' ), true ) ) {
            return $choice;
        }
        return 0 === strpos( get_user_locale(), 'es' ) ? 'es' : 'en';
    }
}
