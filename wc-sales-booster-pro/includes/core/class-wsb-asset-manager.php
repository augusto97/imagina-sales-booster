<?php
/**
 * Asset manager — conditional CSS/JS loading.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Asset_Manager {

    /** Modules whose blocks use the visual option picker / quick-choice window. */
    const PICKER_MODULES = array( 'bought_together', 'cart_addons', 'sticky_add_to_cart', 'personalized_recommendations', 'comparison_table', 'added_to_cart_popup' );

    /** @var WSB_Module_Manager */
    private $module_manager;

    /** @var array Module ID => absolute path of CSS to inline in head. */
    private $critical_files = array();

    /** @var bool Whether any module renders on this page. */
    private $has_modules = false;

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
        $active_modules = $this->module_manager->get_active_modules_for_page() + $this->early;

        if ( empty( $active_modules ) ) {
            return;
        }

        $this->has_modules = true;

        $css = array();
        $js  = array();
        foreach ( $active_modules as $module_id => $module ) {
            $this->enqueued[ $module_id ] = true;
            $file = self::module_file( $module_id, 'css' );
            if ( $file ) {
                if ( method_exists( $module, 'is_critical' ) && $module->is_critical() ) {
                    // Collected now, cached as one blob in print_critical_css().
                    $this->critical_files[ $module_id ] = $file;
                } else {
                    $css[ $module_id ] = $file;
                }
            }
            $file = self::module_file( $module_id, 'js' );
            if ( $file ) {
                $js[ $module_id ] = $file;
            }
        }

        if ( array_intersect( self::PICKER_MODULES, array_keys( $active_modules ) ) ) {
            $this->enqueued['ui'] = true;
            $css = array( 'ui' => self::ui_file( 'css' ) ) + $css;
            $js  = array( 'picker' => self::ui_file( 'js' ) ) + $js;
        }

        // One stylesheet and one script for the page instead of one of each
        // per module (some 40 requests with everything on).
        $bundle = count( $css ) > 1 ? self::bundle( $css, 'css' ) : '';
        if ( $bundle ) {
            wp_enqueue_style( 'wsb-modules', $bundle, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters -- the name carries the hash.
        } else {
            foreach ( $css as $module_id => $file ) {
                wp_enqueue_style( 'wsb-' . $module_id, self::file_url( $file ), array(), WSB_VERSION );
            }
        }

        // Analytics is reported by core.js, so it loads whenever tracking is on
        // even if none of the page's modules ship JS of their own.
        if ( ! $js && ! $this->module_manager->analytics_enabled() ) {
            return;
        }

        $bundle = $js ? self::bundle( array( 'core' => self::core_file() ) + $js, 'js' ) : '';
        $this->enqueue_core( $bundle );
        if ( ! $bundle ) {
            foreach ( $js as $module_id => $file ) {
                wp_enqueue_script( 'wsb-' . $module_id, self::file_url( $file ), array( 'wsb-frontend-core' ), WSB_VERSION, true );
            }
        }
    }

    /**
     * Load the core script (or the page's bundle, which contains it) once,
     * with its data.
     */
    private function enqueue_core( string $bundle = '' ): void {
        if ( wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
            return;
        }
        wp_register_script( 'wsb-frontend-core', $bundle ?: self::file_url( self::core_file() ), array(), $bundle ? null : WSB_VERSION, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
        wp_enqueue_script( 'wsb-frontend-core' );
        wp_localize_script( 'wsb-frontend-core', 'wsbData', $this->frontend_data() );
    }

    /** Path of a module's stylesheet/script (minified unless SCRIPT_DEBUG), or ''. */
    private static function module_file( string $module_id, string $type ): string {
        return self::pick( WSB_PLUGIN_DIR . 'includes/modules/' . str_replace( '_', '-', $module_id ) . '/frontend', $type );
    }

    private static function core_file(): string {
        return self::pick( WSB_PLUGIN_DIR . 'assets/frontend/js/core', 'js' );
    }

    /** Shared option picker: its stylesheet or script. */
    public static function ui_file( string $type ): string {
        return self::pick( WSB_PLUGIN_DIR . 'assets/frontend/' . ( 'css' === $type ? 'css/ui' : 'js/picker' ), $type );
    }

    private static function pick( string $base, string $type ): string {
        $debug = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
        foreach ( $debug ? array( '.', '.min.' ) : array( '.min.', '.' ) as $dot ) {
            if ( file_exists( $base . $dot . $type ) ) {
                return $base . $dot . $type;
            }
        }
        return '';
    }

    private static function file_url( string $file ): string {
        return WSB_PLUGIN_URL . substr( $file, strlen( WSB_PLUGIN_DIR ) );
    }

    /**
     * Join several files into one in uploads/wsb-cache and return its URL.
     *
     * '' (load them one by one) when turned off, with SCRIPT_DEBUG, or when
     * the folder is not writable or has no known public address.
     *
     * @param array<string,string> $files ID => path.
     * @param string               $type  css|js.
     */
    private static function bundle( array $files, string $type ): string {
        $settings = json_decode( (string) get_option( 'wsb_global_settings', '{}' ), true );
        $on       = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && ! empty( $settings['combine_files'] ?? true );
        /**
         * Whether to join the modules' files into one stylesheet and one script.
         *
         * @param bool   $on   Current choice (Settings → Performance).
         * @param string $type css|js.
         */
        if ( ! apply_filters( 'wsb/bundle_assets', $on, $type ) ) {
            return '';
        }

        $base = self::cache_url();
        if ( ! $base ) {
            return '';
        }

        // File times in the name: an edited file is never served stale.
        $stamp = '';
        foreach ( $files as $id => $file ) {
            $stamp .= $id . ':' . (int) @filemtime( $file ) . '|'; // phpcs:ignore WordPress.PHP.NoSilencedErrors
        }
        $name = 'wsb-' . sanitize_file_name( WSB_VERSION ) . '-' . substr( md5( $stamp ), 0, 12 ) . '.' . $type;
        $path = self::cache_dir() . '/' . $name;

        if ( ! is_readable( $path ) ) {
            $out = '';
            foreach ( $files as $file ) {
                $raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
                if ( false === $raw ) {
                    return '';
                }
                $out .= rtrim( $raw ) . ( 'js' === $type ? ";\n" : "\n" );
            }
            if ( ! self::write( $path, $out ) ) {
                return '';
            }
        }
        return $base . '/' . $name;
    }

    /** Atomic write: a concurrent request never reads half a file. */
    private static function write( string $path, string $content ): bool {
        $tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
        if ( strlen( $content ) !== @file_put_contents( $tmp, $content ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
            @unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
            return false;
        }
        return @rename( $tmp, $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
    }

    /**
     * Public address of uploads/wsb-cache, or '' when it cannot be derived:
     * uploads outside wp-content (or offloaded to another server) may have
     * an address where this file does not exist.
     */
    public static function cache_url(): string {
        $dir  = wp_normalize_path( self::cache_dir() );
        $root = untrailingslashit( wp_normalize_path( WP_CONTENT_DIR ) );
        if ( ! $dir || 0 !== strpos( $dir, $root . '/' ) ) {
            return '';
        }
        return set_url_scheme( content_url( substr( $dir, strlen( $root ) ) ) );
    }

    /** How prices are written, for the scripts. */
    public static function currency_data(): array {
        return array(
            'symbol'       => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
            'decimals'     => wc_get_price_decimals(),
            'decimal_sep'  => wc_get_price_decimal_separator(),
            'thousand_sep' => wc_get_price_thousand_separator(),
            'price_format' => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
        );
    }

    /** Data for the frontend scripts (window.wsbData). */
    private function frontend_data(): array {
        $track = $this->module_manager->analytics_enabled();
        return array(
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'nonce'     => wp_create_nonce( 'wsb_frontend' ),
                'productId' => is_product() ? get_queried_object_id() : 0,
                'wcAjaxUrl' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
                'close'     => __( 'Close', 'wsb-pro' ),
                'track'     => $track ? 1 : 0,
                'modules'   => array_keys( $this->module_manager->get_registry() ),
                'currency'  => self::currency_data(),
            );
    }

    /** @var array Modules rendered before the page's assets were chosen. */
    private $early = array();

    /** @var array Modules whose assets are already enqueued. */
    private $enqueued = array();

    /**
     * A module rendered outside the planned surfaces (shortcode / block on
     * a regular page): enqueue its stylesheet and script now. WordPress
     * prints late styles and footer scripts at wp_footer.
     */
    public function late_enqueue( string $module_id, $module ): void {
        if ( isset( $this->enqueued[ $module_id ] ) || did_action( 'wp_footer' ) ) return;
        // Block themes build the whole page before wp_enqueue_scripts runs:
        // leave it for the page's joined files instead of adding its own.
        if ( ! did_action( 'wp_enqueue_scripts' ) ) {
            $this->early[ $module_id ] = $module;
            return;
        }
        $this->enqueued[ $module_id ] = true;

        if ( in_array( $module_id, self::PICKER_MODULES, true ) && empty( $this->enqueued['ui'] ) ) {
            $this->enqueued['ui'] = true;
            wp_enqueue_style( 'wsb-ui', self::file_url( self::ui_file( 'css' ) ), array(), WSB_VERSION );
            $this->enqueue_core();
            wp_enqueue_script( 'wsb-picker', self::file_url( self::ui_file( 'js' ) ), array( 'wsb-frontend-core' ), WSB_VERSION, true );
        }

        $css = self::module_file( $module_id, 'css' );
        if ( $css ) {
            wp_enqueue_style( 'wsb-' . $module_id, self::file_url( $css ), array(), WSB_VERSION );
        }
        $js = self::module_file( $module_id, 'js' );
        if ( $js ) {
            $this->enqueue_core();
            wp_enqueue_script( 'wsb-' . $module_id, self::file_url( $js ), array( 'wsb-frontend-core' ), WSB_VERSION, true );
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
            $tag = str_replace( ' src=', ' defer src=', $tag );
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
        // Trim around punctuation (not "+" or ":", which need their spaces in
        // calc() and in descendant selectors).
        $css = preg_replace( '/\s*([{};,>~])\s*/', '$1', $css );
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
    const BASE_CSS = '[data-wsb-module]+.woocommerce-product-rating{margin-top:0}'
        // Shoppers who ask their device for less motion get none from us.
        . '@media (prefers-reduced-motion:reduce){[data-wsb-module],[data-wsb-module] *,[data-wsb-module] ::before,[data-wsb-module] ::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}}';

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

    /**
     * Plugin update: remove files of earlier versions, except the bundles of
     * the version just replaced — pages in a full-page cache (or a browser)
     * still point to them.
     */
    public static function clear_cache_dir( string $previous = '' ): void {
        $dir = self::cache_dir();
        if ( ! $dir ) return;
        $keep = array( 'wsb-' . sanitize_file_name( WSB_VERSION ) . '-' );
        if ( $previous ) {
            $keep[] = 'wsb-' . sanitize_file_name( $previous ) . '-';
        }
        foreach ( (array) glob( $dir . '/*' ) as $f ) {
            $name = basename( $f );
            if ( ! preg_match( '/^(ccss|wsb)-.*\.(css|js|tmp)$/', $name ) ) continue;
            foreach ( $keep as $prefix ) {
                if ( 0 === strpos( $name, $prefix ) ) continue 2;
            }
            @unlink( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
        }
    }

    public function print_critical_css(): void {
        if ( ! $this->has_modules ) {
            return;
        }
        if ( empty( $this->critical_files ) ) {
            echo '<style id="wsb-critical-css">' . WSB_UI::tokens() . self::BASE_CSS . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
                    $css .= '.min.css' === substr( $f, -8 ) ? trim( $raw ) : self::minify_css( $raw );
                }
            }
            $css = self::BASE_CSS . $css;
            if ( $file ) {
                self::write( $file, $css );
            }
        }

        if ( '' === $css ) {
            return;
        }

        echo '<style id="wsb-critical-css" data-wsb-modules="' . esc_attr( implode( ',', array_keys( $this->critical_files ) ) ) . '">';
        echo WSB_UI::tokens() . $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</style>';
    }
}
