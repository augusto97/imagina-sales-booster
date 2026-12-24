<?php
/**
 * Plugin Name: WooCommerce Sales Booster Pro
 * Plugin URI: https://example.com/wc-sales-booster-pro
 * Description: 31 conversion-optimized modules for WooCommerce product pages, cart and checkout, with a powerful conditional rule engine.
 * Version: 5.0.0
 * Author: Imagina
 * Author URI: https://example.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wsb-pro
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * WC tested up to: 11.4
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants.
define( 'WSB_VERSION', '5.0.0' );
define( 'WSB_PLUGIN_FILE', __FILE__ );
define( 'WSB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WSB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WSB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WSB_MIN_PHP', '7.4' );
define( 'WSB_MIN_WP', '6.0' );
define( 'WSB_MIN_WC', '8.0' );

/**
 * Check requirements before loading.
 */
function wsb_check_requirements(): bool {
    if ( version_compare( PHP_VERSION, WSB_MIN_PHP, '<' ) ) {
        add_action( 'admin_notices', static function () {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html(
                    sprintf(
                        /* translators: 1: Required PHP version, 2: Current PHP version */
                        __( 'WooCommerce Sales Booster Pro requires PHP %1$s or higher. You are running %2$s.', 'wsb-pro' ),
                        WSB_MIN_PHP,
                        PHP_VERSION
                    )
                )
            );
        } );
        return false;
    }

    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', static function () {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__( 'WooCommerce Sales Booster Pro requires WooCommerce to be installed and active.', 'wsb-pro' )
            );
        } );
        return false;
    }

    return true;
}

/**
 * Declare HPOS compatibility.
 */
add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'product_block_editor', __FILE__, true );
    }
} );

/**
 * Activation hook.
 */
function wsb_activate(): void {
    // Don't create tables if WooCommerce isn't active.
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    require_once WSB_PLUGIN_DIR . 'includes/class-wsb-activator.php';
    WSB_Activator::activate();
}
register_activation_hook( __FILE__, 'wsb_activate' );

/**
 * Deactivation hook.
 */
function wsb_deactivate(): void {
    require_once WSB_PLUGIN_DIR . 'includes/class-wsb-deactivator.php';
    WSB_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'wsb_deactivate' );

/**
 * Initialize the plugin after plugins are loaded.
 */
// Priority 20 ensures WooCommerce (priority 10) is loaded first.
add_action( 'plugins_loaded', static function () {
    if ( ! wsb_check_requirements() ) {
        return;
    }

    // Load textdomain on init — WordPress 6.7+ warns when a domain is loaded
    // (or used) before then.
    add_action( 'init', static function () {
        load_plugin_textdomain( 'wsb-pro', false, dirname( WSB_PLUGIN_BASENAME ) . '/languages' );

        // Any Spanish locale (es_PE, es_MX, es_AR…) uses the bundled es_ES
        // translation unless a file for that exact locale exists. Loaded
        // explicitly: WordPress' just-in-time loader only looks for the
        // exact locale.
        $locale = determine_locale();
        if ( 0 === strpos( $locale, 'es' ) && 'es_ES' !== $locale ) {
            $file = 'wsb-pro-' . $locale . '.mo';
            if ( ! is_readable( WP_LANG_DIR . '/plugins/' . $file ) && ! is_readable( WSB_PLUGIN_DIR . 'languages/' . $file ) ) {
                load_textdomain( 'wsb-pro', WSB_PLUGIN_DIR . 'languages/wsb-pro-es_ES.mo', $locale );
            }
        }
    }, 1 );

    // Autoloader.
    spl_autoload_register( static function ( string $class ) {
        $prefix = 'WSB_';
        if ( strpos( $class, $prefix ) !== 0 ) {
            return;
        }

        $relative = substr( $class, strlen( $prefix ) );
        $relative = strtolower( str_replace( '_', '-', $relative ) );

        // Map class names to file paths.
        $maps = array(
            // Core classes.
            'loader'          => 'includes/class-wsb-loader.php',
            'activator'       => 'includes/class-wsb-activator.php',
            'deactivator'     => 'includes/class-wsb-deactivator.php',
            'rule-engine'     => 'includes/core/class-wsb-rule-engine.php',
            'module-manager'  => 'includes/core/class-wsb-module-manager.php',
            'asset-manager'   => 'includes/core/class-wsb-asset-manager.php',
            'cache-manager'   => 'includes/core/class-wsb-cache-manager.php',
            'ajax-handler'    => 'includes/core/class-wsb-ajax-handler.php',
            'cron-manager'    => 'includes/core/class-wsb-cron-manager.php',
            'db'              => 'includes/core/class-wsb-db.php',
            'ui'              => 'includes/core/class-wsb-ui.php',
            'picker'          => 'includes/core/class-wsb-picker.php',
            'products'        => 'includes/core/class-wsb-products.php',
            'presets'         => 'includes/admin/class-wsb-presets.php',
            'overrides'       => 'includes/core/class-wsb-overrides.php',
            'ab-tests'        => 'includes/core/class-wsb-ab-tests.php',
            'time'            => 'includes/core/class-wsb-time.php',
            // Admin.
            'admin'           => 'includes/admin/class-wsb-admin.php',
            'rest-api'        => 'includes/admin/class-wsb-rest-api.php',
            // Integrations.
            'gutenberg'       => 'includes/integrations/class-wsb-gutenberg.php',
            'elementor'       => 'includes/integrations/class-wsb-elementor.php',
            'shortcodes'      => 'includes/integrations/class-wsb-shortcodes.php',
        );

        if ( isset( $maps[ $relative ] ) ) {
            $file = WSB_PLUGIN_DIR . $maps[ $relative ];
            if ( file_exists( $file ) ) {
                require_once $file;
            }
        }
    } );

    // Boot the plugin.
    require_once WSB_PLUGIN_DIR . 'includes/class-wsb-loader.php';
    $loader = new WSB_Loader();
    $loader->init();
}, 20 );
