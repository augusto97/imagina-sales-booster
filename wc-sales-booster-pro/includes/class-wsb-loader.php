<?php
/**
 * Plugin loader — registers all hooks and initializes components.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Loader {

    /** @var WSB_Module_Manager */
    private $module_manager;

    /** @var WSB_Asset_Manager */
    private $asset_manager;

    /** @var WSB_Cache_Manager */
    private $cache_manager;

    /** @var WSB_Ajax_Handler */
    private $ajax_handler;

    /** @var WSB_Cron_Manager */
    private $cron_manager;

    /** @var WSB_Rule_Engine */
    private $rule_engine;

    /**
     * Initialize the plugin.
     */
    public function init(): void {
        // Core services.
        $this->cache_manager  = new WSB_Cache_Manager();
        $this->rule_engine    = new WSB_Rule_Engine( $this->cache_manager );
        $this->module_manager = new WSB_Module_Manager( $this->rule_engine, $this->cache_manager );
        $this->asset_manager  = new WSB_Asset_Manager( $this->module_manager );
        $this->ajax_handler   = new WSB_Ajax_Handler( $this->module_manager );
        $this->cron_manager   = new WSB_Cron_Manager( $this->cache_manager );

        // Register custom post types.
        add_action( 'init', array( $this, 'register_post_types' ) );

        // Register custom cron schedules.
        add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );

        // Initialize frontend hooks.
        if ( ! is_admin() || wp_doing_ajax() ) {
            $this->module_manager->init_frontend();
            $this->asset_manager->init();
            $this->ajax_handler->init();
        }

        // REST API (must be available on both admin and frontend for rest_api_init).
        $rest_api = new WSB_Rest_API( $this->module_manager, $this->cache_manager );
        add_action( 'rest_api_init', array( $rest_api, 'register_routes' ) );

        // Initialize admin.
        if ( is_admin() ) {
            $admin = new WSB_Admin();
            $admin->init();
        }

        // Cron hooks.
        $this->cron_manager->init();

        // Integrations.
        add_action( 'init', array( $this, 'init_integrations' ) );
    }

    /**
     * Register custom post types.
     */
    public function register_post_types(): void {
        $cpts = array(
            'wsb_size_guide'     => array(
                'label' => __( 'Size Guides', 'wsb-pro' ),
                'singular' => __( 'Size Guide', 'wsb-pro' ),
            ),
            'wsb_faq_set'        => array(
                'label' => __( 'FAQ Sets', 'wsb-pro' ),
                'singular' => __( 'FAQ Set', 'wsb-pro' ),
            ),
            'wsb_aplus_template' => array(
                'label' => __( 'A+ Templates', 'wsb-pro' ),
                'singular' => __( 'A+ Template', 'wsb-pro' ),
            ),
            'wsb_flash_sale'     => array(
                'label' => __( 'Flash Sales', 'wsb-pro' ),
                'singular' => __( 'Flash Sale', 'wsb-pro' ),
            ),
        );

        foreach ( $cpts as $slug => $labels ) {
            register_post_type( $slug, array(
                'labels'       => array(
                    'name'          => $labels['label'],
                    'singular_name' => $labels['singular'],
                ),
                'public'       => false,
                'show_ui'      => false,
                'supports'     => array( 'title', 'editor', 'custom-fields' ),
                'show_in_rest' => false,
                'capability_type' => 'page',
                'map_meta_cap'    => true,
            ) );
        }
    }

    /**
     * Add custom cron schedules.
     *
     * @param array $schedules Existing schedules.
     * @return array
     */
    public function add_cron_schedules( array $schedules ): array {
        $schedules['six_hours'] = array(
            'interval' => 6 * HOUR_IN_SECONDS,
            'display'  => __( 'Every Six Hours', 'wsb-pro' ),
        );
        $schedules['monthly'] = array(
            'interval' => 30 * DAY_IN_SECONDS,
            'display'  => __( 'Monthly', 'wsb-pro' ),
        );
        return $schedules;
    }

    /**
     * Initialize integration classes.
     */
    public function init_integrations(): void {
        // Shortcodes always available.
        $shortcodes = new WSB_Shortcodes( $this->module_manager );
        $shortcodes->init();

        // Gutenberg blocks.
        if ( function_exists( 'register_block_type' ) ) {
            $gutenberg = new WSB_Gutenberg( $this->module_manager );
            $gutenberg->init();
        }

        // Elementor widgets.
        if ( did_action( 'elementor/loaded' ) ) {
            $elementor = new WSB_Elementor( $this->module_manager );
            $elementor->init();
        }
    }
}
