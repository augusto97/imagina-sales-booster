<?php
/**
 * Asset manager — conditional CSS/JS loading.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Asset_Manager {

    /** @var WSB_Module_Manager */
    private $module_manager;

    /** @var array Module ID => absolute path of CSS to inline in head. */
    private $critical_files = array();

    /** @var bool Whether any module renders on this page. */
    private $has_modules = false;

    /** @var array JS to load deferred. */
    private $deferred_js = array();

    public function __construct( WSB_Module_Manager $module_manager ) {
        $this->module_manager = $module_manager;
    }

    /**
     * Initialize asset hooks.
     */
    public function init(): void {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 20 );
        add_filter( 'script_loader_tag', array( $this, 'add_defer_attribute' ), 10, 2 );
        add_action( 'wp_head', array( $this, 'print_critical_css' ), 99 );
        add_action( 'wsb_module_rendered', array( $this, 'late_enqueue' ), 10, 2 );
    }

    /**
     * Enqueue CSS/JS only for active modules on the current page.
     */
    public function enqueue_frontend_assets(): void {
        if ( ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() ) {
            return;
        }

        $active_modules = $this->module_manager->get_active_modules_for_page();

        if ( empty( $active_modules ) ) {
            return;
        }

        $this->has_modules = true;

        foreach ( $active_modules as $module_id => $module ) {
            $this->enqueue_module_assets( $module_id, $module );
        }

        // Analytics is reported by core.js, so it loads whenever tracking is on
        // even if none of the page's modules ship JS of their own.
        $track = $this->module_manager->analytics_enabled();
        if ( $track && ! wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
            wp_register_script( 'wsb-frontend-core', WSB_PLUGIN_URL . 'assets/frontend/js/core.js', array(), WSB_VERSION, true );
        }

        // Enqueue shared frontend data — only if the core script was registered
        // (it is registered lazily by the first module that ships JS).
        if ( wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
            wp_enqueue_script( 'wsb-frontend-core' );
            wp_localize_script( 'wsb-frontend-core', 'wsbData', $this->frontend_data() );
        }
    }

    /** Data for the frontend scripts (window.wsbData). */
    private function frontend_data(): array {
        $track = $this->module_manager->analytics_enabled();
        return array(
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'nonce'     => wp_create_nonce( 'wsb_frontend' ),
                'productId' => is_product() ? get_queried_object_id() : 0,
                'wcAjaxUrl' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
                'track'     => $track ? 1 : 0,
                'modules'   => array_keys( $this->module_manager->get_registry() ),
                'currency'  => array(
                    'symbol'       => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
                    'decimals'     => wc_get_price_decimals(),
                    'decimal_sep'  => wc_get_price_decimal_separator(),
                    'thousand_sep' => wc_get_price_thousand_separator(),
                    'price_format' => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
                ),
            );
    }

    /** @var array Modules whose assets are already enqueued. */
    private $enqueued = array();

    /**
     * A module rendered outside the planned surfaces (shortcode / block on
     * a regular page): enqueue its stylesheet and script now. WordPress
     * prints late styles and footer scripts at wp_footer.
     */
    public function late_enqueue( string $module_id, $module ): void {
        if ( isset( $this->enqueued[ $module_id ] ) || did_action( 'wp_footer' ) ) return;
        $this->enqueued[ $module_id ] = true;

        $slug = str_replace( '_', '-', $module_id );
        $dir  = WSB_PLUGIN_DIR . 'includes/modules/' . $slug . '/';
        $url  = WSB_PLUGIN_URL . 'includes/modules/' . $slug . '/';
        if ( file_exists( $dir . 'frontend.css' ) && ! isset( $this->critical_files[ $module_id ] ) ) {
            wp_enqueue_style( 'wsb-' . $module_id, $url . 'frontend.css', array(), WSB_VERSION );
        }
        if ( file_exists( $dir . 'frontend.js' ) ) {
            if ( ! wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
                wp_register_script( 'wsb-frontend-core', WSB_PLUGIN_URL . 'assets/frontend/js/core.js', array(), WSB_VERSION, true );
            }
            if ( ! wp_script_is( 'wsb-frontend-core', 'enqueued' ) ) {
                wp_enqueue_script( 'wsb-frontend-core' );
                wp_localize_script( 'wsb-frontend-core', 'wsbData', $this->frontend_data() );
            }
            wp_enqueue_script( 'wsb-' . $module_id, $url . 'frontend.js', array( 'wsb-frontend-core' ), WSB_VERSION, true );
            wp_script_add_data( 'wsb-' . $module_id, 'strategy', 'defer' );
        }
    }

    /**
     * Enqueue assets for a specific module.
     *
     * @param string $module_id Module ID.
     * @param object $module    Module instance.
     */
    private function enqueue_module_assets( string $module_id, $module ): void {
        $this->enqueued[ $module_id ] = true;
        $module_dir = WSB_PLUGIN_DIR . 'includes/modules/' . str_replace( '_', '-', $module_id ) . '/';
        $module_url = WSB_PLUGIN_URL . 'includes/modules/' . str_replace( '_', '-', $module_id ) . '/';

        // CSS.
        $css_file = $module_dir . 'frontend.css';
        if ( file_exists( $css_file ) ) {
            if ( method_exists( $module, 'is_critical' ) && $module->is_critical() ) {
                // Collected now, minified and cached as one blob in
                // print_critical_css() — see the note there.
                $this->critical_files[ $module_id ] = $css_file;
            } else {
                wp_enqueue_style(
                    'wsb-' . $module_id,
                    $module_url . 'frontend.css',
                    array(),
                    WSB_VERSION
                );
            }
        }

        // JS.
        $js_file = $module_dir . 'frontend.js';
        if ( file_exists( $js_file ) ) {
            // Register core script first if not yet registered.
            if ( ! wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
                wp_register_script(
                    'wsb-frontend-core',
                    WSB_PLUGIN_URL . 'assets/frontend/js/core.js',
                    array(),
                    WSB_VERSION,
                    true
                );
            }

            wp_enqueue_script(
                'wsb-' . $module_id,
                $module_url . 'frontend.js',
                array( 'wsb-frontend-core' ),
                WSB_VERSION,
                true
            );
        }
    }

    /**
     * Add defer attribute to WSB scripts.
     *
     * @param string $tag    Script tag HTML.
     * @param string $handle Script handle.
     * @return string
     */
    public function add_defer_attribute( string $tag, string $handle ): string {
        if ( strpos( $handle, 'wsb-' ) === 0 ) {
            $tag = str_replace( ' src', ' defer src', $tag );
        }
        return $tag;
    }

    /**
     * Minify CSS: strip comments, collapse whitespace, trim around punctuation.
     *
     * @param string $css Raw CSS.
     * @return string
     */
    private static function minify_css( string $css ): string {
        // Strip comments.
        $css = preg_replace( '!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css );
        // Collapse whitespace.
        $css = preg_replace( '/\s+/', ' ', $css );
        // Trim around punctuation.
        $css = preg_replace( '/\s*([{}:;,>~+])\s*/', '$1', $css );
        // Drop the last semicolon of each block.
        $css = str_replace( ';}', '}', $css );

        return trim( (string) $css );
    }

    /**
     * Print critical CSS inline in head.
     *
     * The whole set is minified and stored under a SINGLE transient keyed by
     * the exact combination of critical modules on this page. Caching one blob
     * per module cost one database read per module — nine extra queries on a
     * page with nine critical modules, which is worse than simply reading the
     * files. One key means at most one read.
     */
    /**
     * Theme compatibility rules shared by every module.
     *
     * Several themes (Twenty Twenty-One, Astra…) pull the star rating up with
     * a negative top margin, assuming it follows the title directly; a module
     * placed between them would be overlapped.
     */
    const BASE_CSS = '[data-wsb-module]+.woocommerce-product-rating{margin-top:0}';

    /**
     * uploads/wsb-cache (created on demand), or '' when not writable.
     */
    public static function cache_dir(): string {
        static $dir = null;
        if ( null !== $dir ) return $dir;
        $up  = wp_upload_dir( null, false );
        $dir = empty( $up['error'] ) ? trailingslashit( $up['basedir'] ) . 'wsb-cache' : '';
        if ( $dir && ! is_dir( $dir ) ) {
            if ( wp_mkdir_p( $dir ) ) {
                @file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            } else {
                $dir = '';
            }
        }
        if ( $dir && ! wp_is_writable( $dir ) ) $dir = '';
        return $dir;
    }

    /** Remove cached files (plugin update / uninstall). */
    public static function clear_cache_dir(): void {
        $up  = wp_upload_dir( null, false );
        $dir = empty( $up['error'] ) ? trailingslashit( $up['basedir'] ) . 'wsb-cache' : '';
        if ( ! $dir || ! is_dir( $dir ) ) return;
        foreach ( (array) glob( $dir . '/ccss-*.css' ) as $f ) {
            @unlink( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        }
    }

    public function print_critical_css(): void {
        if ( ! $this->has_modules ) {
            return;
        }
        if ( empty( $this->critical_files ) ) {
            echo '<style id="wsb-critical-css">' . self::BASE_CSS . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }

        ksort( $this->critical_files );
        // File times in the key: an edited stylesheet is never served stale.
        $stamp = '';
        foreach ( $this->critical_files as $file ) {
            $stamp .= '|' . (int) @filemtime( $file );
        }
        $hash = md5( WSB_VERSION . '|' . implode( ',', array_keys( $this->critical_files ) ) . $stamp );

        // Cached as a static file (no database read or write on the visitor
        // page; before, each module combination was a ~30 KB transient).
        $file = self::cache_dir() ? self::cache_dir() . '/ccss-' . $hash . '.css' : '';
        $css  = $file && is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions

        if ( '' === $css ) {
            foreach ( $this->critical_files as $f ) {
                $raw = file_get_contents( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
                if ( false !== $raw ) {
                    $css .= self::minify_css( $raw );
                }
            }
            $css = self::BASE_CSS . $css;
            if ( $file ) {
                // Atomic write: a concurrent request never reads half a file.
                $tmp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
                if ( false !== @file_put_contents( $tmp, $css ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
                    @rename( $tmp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
                }
            }
        }

        if ( '' === $css ) {
            return;
        }

        echo '<style id="wsb-critical-css" data-wsb-modules="' . esc_attr( implode( ',', array_keys( $this->critical_files ) ) ) . '">';
        echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</style>';
    }
}
