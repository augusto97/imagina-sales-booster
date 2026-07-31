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

    /** @var array CSS to inline in head. */
    private $critical_css = array();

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

        foreach ( $active_modules as $module_id => $module ) {
            $this->enqueue_module_assets( $module_id, $module );
        }

        // Enqueue shared frontend data — only if the core script was registered
        // (it is registered lazily by the first module that ships JS).
        if ( wp_script_is( 'wsb-frontend-core', 'registered' ) ) {
            wp_enqueue_script( 'wsb-frontend-core' );
            wp_localize_script( 'wsb-frontend-core', 'wsbData', array(
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'nonce'     => wp_create_nonce( 'wsb_frontend' ),
                'productId' => is_product() ? get_queried_object_id() : 0,
            ) );
        }
    }

    /**
     * Enqueue assets for a specific module.
     *
     * @param string $module_id Module ID.
     * @param object $module    Module instance.
     */
    private function enqueue_module_assets( string $module_id, $module ): void {
        $module_dir = WSB_PLUGIN_DIR . 'includes/modules/' . str_replace( '_', '-', $module_id ) . '/';
        $module_url = WSB_PLUGIN_URL . 'includes/modules/' . str_replace( '_', '-', $module_id ) . '/';

        // CSS.
        $css_file = $module_dir . 'frontend.css';
        if ( file_exists( $css_file ) ) {
            if ( method_exists( $module, 'is_critical' ) && $module->is_critical() ) {
                // Inline critical CSS (minified + cached to avoid disk reads).
                $this->critical_css[] = $this->get_minified_css( $module_id, $css_file );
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
     * Read a module's CSS, minified and cached in a transient.
     *
     * Inlining raw files added ~53KB of unminified CSS to <head>. Minifying
     * once and caching keeps the critical path small without a build step.
     *
     * @param string $module_id Module ID.
     * @param string $css_file  Absolute path to the CSS file.
     * @return string
     */
    private function get_minified_css( string $module_id, string $css_file ): string {
        $cache_key = 'wsb_min_css_' . $module_id . '_' . WSB_VERSION;

        $cached = get_transient( $cache_key );
        if ( is_string( $cached ) ) {
            return $cached;
        }

        $css = file_get_contents( $css_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        if ( false === $css ) {
            return '';
        }

        $css = self::minify_css( $css );

        set_transient( $cache_key, $css, WEEK_IN_SECONDS );

        return $css;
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
     */
    public function print_critical_css(): void {
        if ( empty( $this->critical_css ) ) {
            return;
        }

        echo '<style id="wsb-critical-css">';
        echo implode( '', $this->critical_css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</style>';
    }
}
