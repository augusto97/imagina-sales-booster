<?php
/**
 * REST API endpoints for React admin.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Rest_API {

    /** @var WSB_Module_Manager */
    private $module_manager;

    /** @var WSB_Cache_Manager */
    private $cache;

    private const NAMESPACE = 'wsb/v1';

    public function __construct( WSB_Module_Manager $module_manager, WSB_Cache_Manager $cache ) {
        $this->module_manager = $module_manager;
        $this->cache          = $cache;
    }

    /**
     * Register all REST routes.
     */
    public function register_routes(): void {
        // Modules.
        register_rest_route( self::NAMESPACE, '/modules', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_modules' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/modules/(?P<id>[a-z_]+)', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_module' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_module' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        // Live preview.
        register_rest_route( self::NAMESPACE, '/modules/(?P<id>[a-z_]+)/preview', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'preview_module' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Module rules.
        register_rest_route( self::NAMESPACE, '/modules/(?P<id>[a-z_]+)/rules', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_module_rules' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_module_rules' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        // Condition types (for Rule Builder UI).
        register_rest_route( self::NAMESPACE, '/condition-types', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_condition_types' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Settings.
        register_rest_route( self::NAMESPACE, '/settings', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_settings' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_settings' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        // Settings import/export.
        register_rest_route( self::NAMESPACE, '/settings/export', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'export_settings' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/settings/import', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'import_settings' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/settings/reset', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'reset_settings' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Analytics.
        register_rest_route( self::NAMESPACE, '/analytics', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_analytics' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Health.
        register_rest_route( self::NAMESPACE, '/health', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_health' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Product search.
        register_rest_route( self::NAMESPACE, '/products/search', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'search_products' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Categories.
        register_rest_route( self::NAMESPACE, '/categories', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_categories' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // Tags.
        register_rest_route( self::NAMESPACE, '/tags', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_tags' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // CPT endpoints: Size Guides.
        $this->register_cpt_routes( 'size-guides', 'wsb_size_guide' );
        // FAQ Sets.
        $this->register_cpt_routes( 'faq-sets', 'wsb_faq_set' );
        // A+ Templates.
        $this->register_cpt_routes( 'aplus-templates', 'wsb_aplus_template' );

        // Flash Sales (custom endpoints, not generic CPT).
        register_rest_route( self::NAMESPACE, '/flash-sales', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'list_flash_sales' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'create_flash_sale' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        register_rest_route( self::NAMESPACE, '/flash-sales/(?P<id>\d+)', array(
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'update_flash_sale' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'DELETE',
                'callback'            => array( $this, 'delete_flash_sale' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        register_rest_route( self::NAMESPACE, '/flash-sales/(?P<id>\d+)/cancel', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'cancel_flash_sale' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

    }

    /**
     * Register CRUD routes for a CPT.
     */
    private function register_cpt_routes( string $base, string $post_type ): void {
        register_rest_route( self::NAMESPACE, '/' . $base, array(
            array(
                'methods'             => 'GET',
                'callback'            => function ( $request ) use ( $post_type ) {
                    return $this->list_cpt( $request, $post_type );
                },
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => function ( $request ) use ( $post_type ) {
                    return $this->create_cpt( $request, $post_type );
                },
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        register_rest_route( self::NAMESPACE, '/' . $base . '/(?P<id>\d+)', array(
            array(
                'methods'             => 'GET',
                'callback'            => function ( $request ) use ( $post_type ) {
                    return $this->get_cpt( $request, $post_type );
                },
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => function ( $request ) use ( $post_type ) {
                    return $this->update_cpt( $request, $post_type );
                },
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'DELETE',
                'callback'            => function ( $request ) use ( $post_type ) {
                    return $this->delete_cpt( $request, $post_type );
                },
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );
    }

    /**
     * Check admin permission.
     */
    public function check_admin_permission(): bool {
        return current_user_can( 'manage_woocommerce' );
    }

    // ─── Modules ─────────────────────────────────────────

    public function get_modules(): WP_REST_Response {
        $registry = $this->module_manager->get_registry();
        $modules  = array();

        foreach ( $registry as $id => $def ) {
            $config = $this->module_manager->get_config( $id );
            $modules[] = array(
                'id'       => $id,
                'name'     => $def['name'],
                'category' => $def['category'],
                'icon'     => $def['icon'],
                'desc'     => $def['desc'],
                'phase'    => $def['phase'],
                'hook'     => $def['hook'],
                'priority' => $def['priority'],
                'enabled'  => ! empty( $config['enabled'] ),
                'config'   => $config,
            );
        }

        return new WP_REST_Response( $modules, 200 );
    }

    public function get_module( WP_REST_Request $request ): WP_REST_Response {
        $id  = sanitize_text_field( $request->get_param( 'id' ) );
        $def = $this->module_manager->get_registry_entry( $id );

        if ( ! $def ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }

        $config = $this->module_manager->get_config( $id );

        return new WP_REST_Response( array(
            'id'       => $id,
            'name'     => $def['name'],
            'category' => $def['category'],
            'icon'     => $def['icon'],
            'desc'     => $def['desc'],
            'hook'     => $def['hook'],
            'priority' => $def['priority'],
            'enabled'  => ! empty( $config['enabled'] ),
            'config'   => $config,
        ), 200 );
    }

    public function update_module( WP_REST_Request $request ): WP_REST_Response {
        $id     = sanitize_text_field( $request->get_param( 'id' ) );
        $def    = $this->module_manager->get_registry_entry( $id );

        if ( ! $def ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }

        $body   = $request->get_json_params();
        $config = $this->module_manager->get_config( $id );
        $config = array_merge( $config, $this->sanitize_module_config( $body ) );

        $this->module_manager->save_config( $id, $config );

        return new WP_REST_Response( array( 'success' => true, 'config' => $config ), 200 );
    }

    // ─── Live Preview ────────────────────────────────────

    /**
     * Render a module with the settings currently open in the editor.
     *
     * The module's own PHP render() is used so the preview is the same code
     * path as the front end — no second implementation to drift out of sync.
     * Display rules are deliberately NOT evaluated: the operator is looking at
     * what the block is, not deciding whether it would show on one product.
     */
    public function preview_module( WP_REST_Request $request ): WP_REST_Response {
        $id  = sanitize_key( $request->get_param( 'id' ) );
        $def = $this->module_manager->get_registry_entry( $id );

        if ( ! $def ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }

        $body = $request->get_json_params();
        $body = is_array( $body ) ? $body : array();

        // Merge the unsaved editor state over the stored config so the preview
        // reflects what the operator is looking at, not what is on disk.
        $config = array_merge(
            $this->module_manager->get_config( $id ),
            $this->sanitize_module_config( $body )
        );

        $product = $this->get_preview_product( $body['preview_product_id'] ?? 0, $id );

        if ( ! $product ) {
            return new WP_REST_Response( array(
                'html'   => '',
                'css'    => '',
                'reason' => 'no_product',
            ), 200 );
        }

        $instance = $this->module_manager->get_module( $id );
        if ( ! $instance || ! method_exists( $instance, 'render' ) ) {
            return new WP_REST_Response( array( 'html' => '', 'css' => '', 'reason' => 'no_renderer' ), 200 );
        }

        // Modules read the global $product; some also call is_product().
        $previous           = $GLOBALS['product'] ?? null;
        $GLOBALS['product'] = $product;

        require_once WSB_PLUGIN_DIR . 'includes/admin/class-wsb-preview.php';

        try {
            // Rendered inside a demo context so the block is always visible —
            // see WSB_Preview for why the storefront's "stay quiet when there
            // is nothing to say" behaviour is deliberately suspended here.
            $result = WSB_Preview::render( $id, $instance, $config, $product );
        } catch ( \Throwable $e ) {
            $GLOBALS['product'] = $previous;
            return new WP_REST_Response( array(
                'html'   => '',
                'css'    => '',
                'reason' => 'error',
                'detail' => $e->getMessage(),
            ), 200 );
        }

        $html = $result['html'];
        $demo = ! empty( $result['demo'] );

        $GLOBALS['product'] = $previous;

        $css_file = WSB_PLUGIN_DIR . 'includes/modules/' . $def['class'] . '/frontend.css';
        $css      = file_exists( $css_file )
            ? (string) file_get_contents( $css_file ) // phpcs:ignore WordPress.WP.AlternativeFunctions
            : '';

        $js_file = WSB_PLUGIN_DIR . 'includes/modules/' . $def['class'] . '/frontend.js';
        $js      = file_exists( $js_file )
            ? (string) file_get_contents( $js_file ) // phpcs:ignore WordPress.WP.AlternativeFunctions
            : '';

        return new WP_REST_Response( array(
            'html'    => $html,
            'css'     => $css,
            'js'      => $js,
            'demo'    => $demo,
            'reason'  => '' === trim( $html ) ? 'empty' : '',
            'product' => array(
                'id'   => $product->get_id(),
                'name' => $product->get_name(),
            ),
        ), 200 );
    }

    /**
     * Pick a product to render the preview against.
     *
     * Prefers an explicit choice, then a product that is on sale and in stock
     * (the state most modules have something to say about), then anything
     * published.
     *
     * @param mixed  $requested Requested product ID.
     * @param string $module_id Module being previewed.
     * @return WC_Product|null
     */
    private function get_preview_product( $requested, string $module_id = '' ) {
        $requested = absint( $requested );

        if ( $requested ) {
            $product = wc_get_product( $requested );
            if ( $product ) {
                return $product;
            }
        }

        // Back in Stock only renders for a product that is out of stock, so a
        // default in-stock sample would always preview as empty.
        if ( 'back_in_stock' === $module_id ) {
            $out = wc_get_products( array(
                'limit'        => 1,
                'status'       => 'publish',
                'stock_status' => 'outofstock',
                'return'       => 'objects',
            ) );
            if ( ! empty( $out ) ) {
                return $out[0];
            }
        }

        $on_sale = wc_get_products( array(
            'limit'        => 1,
            'status'       => 'publish',
            'stock_status' => 'instock',
            'include'      => wc_get_product_ids_on_sale(),
            'return'       => 'objects',
        ) );

        if ( ! empty( $on_sale ) ) {
            return $on_sale[0];
        }

        $any = wc_get_products( array(
            'limit'   => 1,
            'status'  => 'publish',
            'orderby' => 'date',
            'order'   => 'DESC',
            'return'  => 'objects',
        ) );

        return ! empty( $any ) ? $any[0] : null;
    }

    // ─── Module Rules ────────────────────────────────────

    public function get_module_rules( WP_REST_Request $request ): WP_REST_Response {
        $id     = sanitize_text_field( $request->get_param( 'id' ) );
        $config = $this->module_manager->get_config( $id );
        $rules  = isset( $config['rules'] ) ? $config['rules'] : array(
            'status'     => 'active',
            'logic'      => 'show_when',
            'conditions' => array( 'relation' => 'OR', 'groups' => array() ),
            'exclusions' => array( 'relation' => 'OR', 'rules' => array() ),
            'schedule'   => array(),
            'priority'   => 10,
        );

        return new WP_REST_Response( $rules, 200 );
    }

    public function update_module_rules( WP_REST_Request $request ): WP_REST_Response {
        $id = sanitize_key( $request->get_param( 'id' ) );

        if ( ! $this->module_manager->get_registry_entry( $id ) ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }

        $rules = $request->get_json_params();
        if ( ! is_array( $rules ) ) {
            return new WP_REST_Response( array( 'message' => 'Invalid payload.' ), 400 );
        }

        $config          = $this->module_manager->get_config( $id );
        $config['rules'] = $this->sanitize_rules( $rules );

        $this->module_manager->save_config( $id, $config );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ─── Condition Types ─────────────────────────────────

    public function get_condition_types(): WP_REST_Response {
        $engine = new WSB_Rule_Engine( $this->cache );
        return new WP_REST_Response( $engine->get_condition_types(), 200 );
    }

    // ─── Settings ────────────────────────────────────────

    public function get_settings(): WP_REST_Response {
        $settings = json_decode( get_option( 'wsb_global_settings', '{}' ), true );
        return new WP_REST_Response( $settings, 200 );
    }

    public function update_settings( WP_REST_Request $request ): WP_REST_Response {
        $data     = $request->get_json_params();
        $sanitized = $this->sanitize_settings( $data );

        update_option( 'wsb_global_settings', wp_json_encode( $sanitized ), true );

        return new WP_REST_Response( array( 'success' => true, 'settings' => $sanitized ), 200 );
    }

    public function export_settings(): WP_REST_Response {
        $export = array(
            'version'  => WSB_VERSION,
            'settings' => json_decode( get_option( 'wsb_global_settings', '{}' ), true ),
            'modules'  => array(),
        );

        foreach ( $this->module_manager->get_registry() as $id => $def ) {
            $export['modules'][ $id ] = $this->module_manager->get_config( $id );
        }

        return new WP_REST_Response( $export, 200 );
    }

    public function import_settings( WP_REST_Request $request ): WP_REST_Response {
        $data = $request->get_json_params();

        if ( ! empty( $data['settings'] ) ) {
            update_option( 'wsb_global_settings', wp_json_encode( $this->sanitize_settings( (array) $data['settings'] ) ), true );
        }

        if ( ! empty( $data['modules'] ) && is_array( $data['modules'] ) ) {
            foreach ( $data['modules'] as $id => $config ) {
                $id = sanitize_key( $id );

                if ( ! $this->module_manager->get_registry_entry( $id ) || ! is_array( $config ) ) {
                    continue;
                }

                // Imported payloads are untrusted — run them through the same
                // sanitizer as the regular update endpoint.
                $clean = $this->sanitize_module_config( $config );

                if ( isset( $config['rules'] ) && is_array( $config['rules'] ) ) {
                    $clean['rules'] = $this->sanitize_rules( $config['rules'] );
                }

                $this->module_manager->save_config( $id, $clean );
            }
        }

        $this->cache->flush();

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    /**
     * Reset every module config and the global settings to defaults.
     */
    public function reset_settings(): WP_REST_Response {
        foreach ( $this->module_manager->get_registry() as $id => $def ) {
            delete_option( 'wsb_module_' . $id );
        }

        delete_option( 'wsb_global_settings' );

        $this->cache->flush();

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ─── Analytics ───────────────────────────────────────

    public function get_analytics( WP_REST_Request $request ): WP_REST_Response {
        $start  = sanitize_text_field( $request->get_param( 'start' ) ?: gmdate( 'Y-m-d', strtotime( '-30 days' ) ) );
        $end    = sanitize_text_field( $request->get_param( 'end' ) ?: gmdate( 'Y-m-d' ) );
        $module = $request->get_param( 'module' ) ? sanitize_text_field( $request->get_param( 'module' ) ) : null;

        $data = WSB_DB::get_analytics( $start, $end, $module );

        return new WP_REST_Response( $data, 200 );
    }

    // ─── Health ──────────────────────────────────────────

    public function get_health(): WP_REST_Response {
        $health = array(
            'php_version'      => PHP_VERSION,
            'wp_version'       => get_bloginfo( 'version' ),
            'wc_version'       => defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A',
            'plugin_version'   => WSB_VERSION,
            'db_version'       => get_option( 'wsb_db_version', '0' ),
            'object_cache'     => wp_using_ext_object_cache(),
            'analytics_rows'   => $this->count_table_rows( 'wsb_analytics' ),
            'waitlist_rows'    => $this->count_table_rows( 'wsb_waitlist' ),
            'coupon_clip_rows' => $this->count_table_rows( 'wsb_coupon_clips' ),
            'tables_ok'        => WSB_Activator::tables_exist(),
            'active_modules'   => 0,
            'total_modules'    => count( $this->module_manager->get_registry() ),
        );

        foreach ( $this->module_manager->get_registry() as $id => $def ) {
            $config = $this->module_manager->get_config( $id );
            if ( ! empty( $config['enabled'] ) ) {
                $health['active_modules']++;
            }
        }

        return new WP_REST_Response( $health, 200 );
    }

    /**
     * Count rows in a plugin table, returning null when it does not exist.
     *
     * Guards against a fatal SQL error on installs where activation was
     * skipped (e.g. WooCommerce was inactive at the time).
     *
     * @param string $suffix Table name without the WP prefix.
     * @return int|null
     */
    private function count_table_rows( string $suffix ): ?int {
        global $wpdb;

        $table = $wpdb->prefix . $suffix;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
        if ( $exists !== $table ) {
            return null;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
    }

    // ─── Product Search ──────────────────────────────────

    public function search_products( WP_REST_Request $request ): WP_REST_Response {
        $query = sanitize_text_field( $request->get_param( 'q' ) ?: '' );
        $ids   = $request->get_param( 'ids' );

        // Lookup by specific IDs (for loading selected products by ID).
        if ( $ids ) {
            $id_list = array_filter( array_map( 'absint', explode( ',', $ids ) ) );
            $results = array();
            foreach ( $id_list as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p ) {
                    $results[] = array(
                        'id'    => $p->get_id(),
                        'name'  => $p->get_name(),
                        'price' => $p->get_price(),
                        'image' => wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ),
                    );
                }
            }
            return new WP_REST_Response( $results, 200 );
        }

        // Text search — require at least a query to avoid returning all products.
        if ( empty( $query ) ) {
            return new WP_REST_Response( array(), 200 );
        }

        $products = wc_get_products( array(
            'limit'  => 20,
            'status' => 'publish',
            'return' => 'objects',
            's'      => $query,
        ) );

        $results = array();

        foreach ( $products as $p ) {
            $results[] = array(
                'id'    => $p->get_id(),
                'name'  => $p->get_name(),
                'price' => $p->get_price(),
                'image' => wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ),
            );
        }

        return new WP_REST_Response( $results, 200 );
    }

    // ─── Categories ──────────────────────────────────────

    public function get_categories(): WP_REST_Response {
        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'name',
        ) );

        $categories = array();
        foreach ( $terms as $term ) {
            $categories[] = array(
                'id'     => $term->term_id,
                'name'   => $term->name,
                'slug'   => $term->slug,
                'parent' => $term->parent,
                'count'  => $term->count,
            );
        }

        return new WP_REST_Response( $categories, 200 );
    }

    // ─── Tags ────────────────────────────────────────

    public function get_tags(): WP_REST_Response {
        $terms = get_terms( array(
            'taxonomy'   => 'product_tag',
            'hide_empty' => false,
            'orderby'    => 'name',
        ) );

        $tags = array();
        if ( ! is_wp_error( $terms ) ) {
            foreach ( $terms as $term ) {
                $tags[] = array(
                    'id'    => $term->term_id,
                    'name'  => $term->name,
                    'slug'  => $term->slug,
                    'count' => $term->count,
                );
            }
        }

        return new WP_REST_Response( $tags, 200 );
    }

    // ─── CPT CRUD ────────────────────────────────────────

    private function list_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $posts = get_posts( array(
            'post_type'      => $post_type,
            'posts_per_page' => 100,
            'post_status'    => 'any',
            'orderby'        => 'modified',
            'order'          => 'DESC',
        ) );

        $items = array();
        foreach ( $posts as $post ) {
            $items[] = $this->format_cpt_post( $post );
        }

        return new WP_REST_Response( $items, 200 );
    }

    private function get_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $post = get_post( absint( $request->get_param( 'id' ) ) );

        if ( ! $post || $post->post_type !== $post_type ) {
            return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
        }

        return new WP_REST_Response( $this->format_cpt_post( $post ), 200 );
    }

    private function create_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $data = $request->get_json_params();

        $post_id = wp_insert_post( array(
            'post_type'    => $post_type,
            'post_title'   => sanitize_text_field( $data['title'] ?? '' ),
            'post_content' => wp_kses_post( $data['content'] ?? '' ),
            'post_status'  => 'publish',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return new WP_REST_Response( array( 'message' => $post_id->get_error_message() ), 500 );
        }

        $this->save_cpt_meta( $post_id, $post_type, $data['meta'] ?? array() );

        return new WP_REST_Response( $this->format_cpt_post( get_post( $post_id ) ), 201 );
    }

    private function update_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );

        if ( ! $post || $post->post_type !== $post_type ) {
            return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
        }

        $data = $request->get_json_params();

        wp_update_post( array(
            'ID'           => $post_id,
            'post_title'   => sanitize_text_field( $data['title'] ?? $post->post_title ),
            'post_content' => wp_kses_post( $data['content'] ?? $post->post_content ),
        ) );

        $this->save_cpt_meta( $post_id, $post_type, $data['meta'] ?? array() );

        return new WP_REST_Response( $this->format_cpt_post( get_post( $post_id ) ), 200 );
    }

    /**
     * Save a CPT's meta from the admin app: only known keys, each sanitised
     * for what it holds (never trust the React app).
     */
    private function save_cpt_meta( int $post_id, string $post_type, $meta ): void {
        if ( ! is_array( $meta ) ) return;

        if ( 'wsb_size_guide' === $post_type ) {
            $table = static function ( $v ) {
                if ( is_string( $v ) ) $v = json_decode( $v, true );
                if ( ! is_array( $v ) ) return array();
                $headers = array_slice( array_map( 'sanitize_text_field', array_map( 'strval', (array) ( $v['headers'] ?? array() ) ) ), 0, 20 );
                $rows    = array();
                foreach ( array_slice( (array) ( $v['rows'] ?? array() ), 0, 100 ) as $row ) {
                    $rows[] = array_slice( array_map( 'sanitize_text_field', array_map( 'strval', (array) $row ) ), 0, 20 );
                }
                return $headers ? array( 'headers' => $headers, 'rows' => $rows ) : array();
            };
            $fields = array(
                '_wsb_sg_table'      => $table,
                '_wsb_sg_conversion' => $table,
                '_wsb_sg_image'      => static function ( $v ) { return esc_url_raw( (string) $v ); },
                '_wsb_sg_fit_notes'  => static function ( $v ) { return sanitize_textarea_field( (string) $v ); },
                '_wsb_sg_categories' => static function ( $v ) { return implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ) ); },
            );
            foreach ( $fields as $key => $clean ) {
                if ( ! array_key_exists( $key, $meta ) ) continue;
                $value = $clean( $meta[ $key ] );
                ( '' === $value || array() === $value ) ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
            }
            if ( array_key_exists( '_wsb_sg_categories', $meta ) ) {
                $this->assign_guide_to_categories( $post_id, (string) get_post_meta( $post_id, '_wsb_sg_categories', true ) );
            }
            return;
        }

        // Other content types: own keys only, text sanitised.
        foreach ( $meta as $key => $value ) {
            $key = sanitize_key( $key );
            if ( 0 !== strpos( $key, '_wsb_' ) ) continue;
            update_post_meta( $post_id, $key, is_array( $value ) ? map_deep( $value, 'sanitize_text_field' ) : wp_kses_post( (string) $value ) );
        }
    }

    /**
     * Point the chosen categories at this guide — and release categories
     * that were unticked (before, they kept the guide forever).
     */
    private function assign_guide_to_categories( int $guide_id, string $cat_string ): void {
        $wanted = array_filter( array_map( 'absint', explode( ',', $cat_string ) ) );
        $current = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'fields'     => 'ids',
            'number'     => 500,
            'meta_query' => array( array( 'key' => '_wsb_size_guide_id', 'value' => $guide_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
        ) );
        foreach ( is_array( $current ) ? $current : array() as $cat_id ) {
            if ( ! in_array( (int) $cat_id, $wanted, true ) ) delete_term_meta( (int) $cat_id, '_wsb_size_guide_id' );
        }
        foreach ( $wanted as $cat_id ) {
            update_term_meta( $cat_id, '_wsb_size_guide_id', $guide_id );
        }
    }

    private function delete_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );

        if ( ! $post || $post->post_type !== $post_type ) {
            return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
        }

        if ( 'wsb_size_guide' === $post_type ) {
            $this->assign_guide_to_categories( $post_id, '' );
        }
        wp_delete_post( $post_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    private function format_cpt_post( WP_Post $post ): array {
        // Build clean meta — get_post_meta with 3rd param = true returns single values
        // and properly unserializes PHP serialized data.
        $meta_keys = array(
            '_wsb_sg_table', '_wsb_sg_image', '_wsb_sg_fit_notes',
            '_wsb_sg_conversion', '_wsb_sg_categories',
            '_wsb_fs_status', '_wsb_fs_product_ids', '_wsb_fs_sale_price',
            '_wsb_fs_start', '_wsb_fs_end', '_wsb_fs_recurring',
        );

        $meta = array();
        foreach ( $meta_keys as $key ) {
            $val = get_post_meta( $post->ID, $key, true );
            if ( '' !== $val && false !== $val ) {
                $meta[ $key ] = $val;
            }
        }

        return array(
            'id'       => $post->ID,
            'title'    => $post->post_title,
            'content'  => $post->post_content,
            'status'   => $post->post_status,
            'created'  => $post->post_date,
            'modified' => $post->post_modified,
            'meta'     => $meta,
        );
    }

    // ─── Flash Sales ─────────────────────────────────────

    public function list_flash_sales(): WP_REST_Response {
        $posts = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'posts_per_page' => 100,
            'post_status'    => 'any',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $sales = array();
        foreach ( $posts as $post ) {
            $sales[] = array(
                'id'          => $post->ID,
                'title'       => $post->post_title,
                'status'      => get_post_meta( $post->ID, '_wsb_fs_status', true ) ?: 'scheduled',
                'product_ids' => array_map( 'intval', (array) ( get_post_meta( $post->ID, '_wsb_fs_product_ids', true ) ?: array() ) ),
                'sale_price'  => (string) get_post_meta( $post->ID, '_wsb_fs_sale_price', true ),
                'start'       => get_post_meta( $post->ID, '_wsb_fs_start', true ) ?: '',
                'end'         => get_post_meta( $post->ID, '_wsb_fs_end', true ) ?: '',
                'created'     => $post->post_date,
            );
        }

        return new WP_REST_Response( $sales, 200 );
    }

    private function flash_sale_engine(): WSB_Module_Flash_Sale_Scheduler {
        require_once WSB_PLUGIN_DIR . 'includes/modules/flash-sale-scheduler/class-module.php';
        return new WSB_Module_Flash_Sale_Scheduler();
    }

    /** Price rule from a request: discount_percent wins when given, else sale_price. */
    private function flash_sale_rule( array $data ): ?array {
        if ( isset( $data['discount_percent'] ) && floatval( $data['discount_percent'] ) > 0 ) {
            return array( 'type' => 'percent', 'value' => floatval( $data['discount_percent'] ) );
        }
        if ( isset( $data['sale_price'] ) && '' !== $data['sale_price'] ) {
            return array( 'type' => 'fixed', 'value' => floatval( $data['sale_price'] ) );
        }
        return null;
    }

    public function create_flash_sale( WP_REST_Request $request ): WP_REST_Response {
        $data = (array) $request->get_json_params();

        $product_ids  = isset( $data['product_ids'] ) ? array_map( 'absint', (array) $data['product_ids'] ) : array();
        $scope        = sanitize_key( $data['scope'] ?? 'products' );
        $term_ids     = array_map( 'absint', (array) ( 'categories' === $scope ? ( $data['category_ids'] ?? array() ) : ( 'tags' === $scope ? ( $data['tag_ids'] ?? array() ) : array() ) ) );

        // Categories / tags → their products (published, up to 500).
        if ( $term_ids ) {
            $taxonomy = 'categories' === $scope ? 'product_cat' : 'product_tag';
            $found    = wc_get_products( array(
                'limit'     => 500,
                'status'    => 'publish',
                'return'    => 'ids',
                'tax_query' => array( array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $term_ids ) ),
            ) );
            $product_ids = array_merge( $product_ids, array_map( 'intval', $found ) );
        }

        if ( ! $product_ids ) {
            return new WP_REST_Response( array( 'message' => __( 'No products found for the selected criteria.', 'wsb-pro' ) ), 400 );
        }
        $rule = $this->flash_sale_rule( $data );
        if ( ! $rule ) {
            return new WP_REST_Response( array( 'message' => __( 'Set a discount or a sale price.', 'wsb-pro' ) ), 400 );
        }

        $result = $this->flash_sale_engine()->create( array(
            'product_ids' => $product_ids,
            'rule'        => $rule,
            'start'       => sanitize_text_field( $data['start'] ?? '' ),
            'end'         => sanitize_text_field( $data['end'] ?? '' ),
            'title'       => sanitize_text_field( $data['title'] ?? '' ),
        ) );
        if ( is_wp_error( $result ) ) {
            return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
        }

        return new WP_REST_Response( array(
            'success' => true,
            'id'      => $result['id'],
            'skipped' => $result['skipped'],
            'status'  => get_post_meta( $result['id'], '_wsb_fs_status', true ),
        ), 201 );
    }

    public function update_flash_sale( WP_REST_Request $request ): WP_REST_Response {
        $sale_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $sale_id );
        if ( ! $post || 'wsb_flash_sale' !== $post->post_type ) {
            return new WP_REST_Response( array( 'message' => __( 'Flash sale not found.', 'wsb-pro' ) ), 404 );
        }

        $data = (array) $request->get_json_params();
        $args = array(
            'title' => sanitize_text_field( $data['title'] ?? '' ),
            'start' => sanitize_text_field( $data['start'] ?? '' ),
            'end'   => sanitize_text_field( $data['end'] ?? '' ),
        );
        $rule = $this->flash_sale_rule( $data );
        if ( $rule ) {
            $args['rule'] = $rule;
        }

        $result = $this->flash_sale_engine()->update( $sale_id, $args );
        if ( is_wp_error( $result ) ) {
            return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
        }
        return new WP_REST_Response( array( 'success' => true, 'status' => get_post_meta( $sale_id, '_wsb_fs_status', true ) ), 200 );
    }

    public function cancel_flash_sale( WP_REST_Request $request ): WP_REST_Response {
        $sale_id = absint( $request->get_param( 'id' ) );
        if ( ! $this->flash_sale_engine()->cancel_sale( $sale_id ) ) {
            return new WP_REST_Response( array( 'message' => __( 'Flash sale not found.', 'wsb-pro' ) ), 404 );
        }
        return new WP_REST_Response( array( 'success' => true, 'status' => get_post_meta( $sale_id, '_wsb_fs_status', true ) ), 200 );
    }

    public function delete_flash_sale( WP_REST_Request $request ): WP_REST_Response {
        $sale_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $sale_id );
        if ( ! $post || 'wsb_flash_sale' !== $post->post_type ) {
            return new WP_REST_Response( array( 'message' => __( 'Not found.', 'wsb-pro' ) ), 404 );
        }

        // Only finished campaigns can be deleted: a running (or half-applied)
        // one must first restore the prices it changed.
        $status = get_post_meta( $sale_id, '_wsb_fs_status', true );
        if ( ! in_array( $status, array( 'expired', 'cancelled' ), true ) ) {
            $engine = $this->flash_sale_engine();
            $engine->cancel_sale( $sale_id );
            if ( 'cancelled' !== get_post_meta( $sale_id, '_wsb_fs_status', true ) ) {
                return new WP_REST_Response( array( 'message' => __( 'Prices are being restored; delete it again in a minute.', 'wsb-pro' ) ), 409 );
            }
        }

        wp_delete_post( $sale_id, true );
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    // ─── Sanitization helpers ────────────────────────────

    /**
     * WooCommerce hooks a module is allowed to attach to.
     *
     * Prevents an operator from binding module output to an arbitrary action
     * (e.g. an admin-only hook) via a crafted request.
     */
    private const ALLOWED_HOOKS = array(
        'woocommerce_before_single_product',
        'woocommerce_before_single_product_summary',
        'woocommerce_single_product_summary',
        'woocommerce_before_add_to_cart_form',
        'woocommerce_before_add_to_cart_button',
        'woocommerce_after_add_to_cart_button',
        'woocommerce_after_add_to_cart_form',
        'woocommerce_product_meta_start',
        'woocommerce_product_meta_end',
        'woocommerce_after_single_product_summary',
        'woocommerce_after_single_product',
        'woocommerce_product_thumbnails',
        'woocommerce_share',
        'woocommerce_before_shop_loop_item_title',
        'woocommerce_after_shop_loop_item',
        'woocommerce_after_shop_loop_item_title',
        'wp_footer',
        'wp_body_open',
    );

    /**
     * Settings keys whose value is display copy and may contain inline HTML.
     *
     * These get wp_kses() with a small tag allowlist instead of
     * sanitize_text_field(), which would silently strip the formatting
     * the module's own defaults rely on.
     */
    private const HTML_SETTING_SUFFIXES = array(
        'message', 'message_before', 'message_after', 'text', 'label',
        'heading', 'description', 'title', 'body', 'footer', 'template',
        'success_message', 'error_message', 'already_message', 'notice',
    );

    private function sanitize_module_config( array $data ): array {
        $sanitized = array();

        if ( isset( $data['enabled'] ) ) {
            $sanitized['enabled'] = (bool) $data['enabled'];
        }

        if ( isset( $data['hook'] ) ) {
            $hook = sanitize_text_field( $data['hook'] );
            if ( in_array( $hook, self::ALLOWED_HOOKS, true ) ) {
                $sanitized['hook'] = $hook;
            }
        }

        if ( isset( $data['priority'] ) ) {
            $sanitized['priority'] = min( 200, absint( $data['priority'] ) );
        }

        if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
            $sanitized['settings'] = $this->sanitize_setting_values( $data['settings'] );
        }

        if ( isset( $data['design'] ) && is_array( $data['design'] ) ) {
            // Design values are colours, sizes and style keys — never markup,
            // and never something that can escape a CSS declaration.
            $sanitized['design'] = map_deep( map_deep( $data['design'], 'sanitize_text_field' ), array( __CLASS__, 'css_value' ) );
        }

        return $sanitized;
    }

    /**
     * A value that ends up inside a style attribute: drop what could close
     * the declaration or load something (";", braces, quotes, url(),
     * expression(), @import, comments).
     *
     * @param mixed $value Value.
     * @return mixed
     */
    public static function css_value( $value ) {
        if ( ! is_string( $value ) ) return $value;
        $value = preg_replace( '/url\s*\(|expression\s*\(|@import|javascript:|\/\*|\*\//i', '', $value );
        return trim( str_replace( array( ';', '{', '}', '<', '>', '"', "'", '\\' ), '', $value ) );
    }

    /**
     * Sanitize module settings, preserving inline HTML on display-copy fields.
     *
     * @param array $settings Raw settings.
     * @return array
     */
    private function sanitize_setting_values( array $settings ): array {
        $allowed_html = array(
            'strong' => array(),
            'b'      => array(),
            'em'     => array(),
            'i'      => array(),
            'br'     => array(),
            'span'   => array( 'class' => array(), 'style' => array() ),
            'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
        );

        $clean = array();

        foreach ( $settings as $key => $value ) {
            $key = sanitize_key( $key );

            if ( is_array( $value ) ) {
                $clean[ $key ] = $this->sanitize_setting_values( $value );
                continue;
            }

            if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
                $clean[ $key ] = $value;
                continue;
            }

            $value = (string) $value;

            if ( preg_match( '/(^|_)(color|bg)$/', $key ) ) {
                $clean[ $key ] = self::css_value( sanitize_text_field( $value ) ); // colours used in style attributes
            } elseif ( $this->is_html_setting( $key ) ) {
                $clean[ $key ] = wp_kses( $value, $allowed_html );
            } elseif ( 0 === strpos( $key, 'url' ) || false !== strpos( $key, '_url' ) ) {
                $clean[ $key ] = esc_url_raw( $value );
            } else {
                $clean[ $key ] = sanitize_text_field( $value );
            }
        }

        return $clean;
    }

    /**
     * Whether a settings key holds display copy that may contain HTML.
     *
     * @param string $key Setting key.
     * @return bool
     */
    private function is_html_setting( string $key ): bool {
        foreach ( self::HTML_SETTING_SUFFIXES as $suffix ) {
            if ( $key === $suffix || substr( $key, -strlen( '_' . $suffix ) ) === '_' . $suffix ) {
                return true;
            }
        }
        return false;
    }

    private function sanitize_rules( array $rules ): array {
        $clean = array();

        $clean['status']   = isset( $rules['status'] ) ? sanitize_text_field( $rules['status'] ) : 'active';
        $clean['logic']    = isset( $rules['logic'] ) ? sanitize_text_field( $rules['logic'] ) : 'show_when';
        $clean['priority'] = isset( $rules['priority'] ) ? absint( $rules['priority'] ) : 10;

        if ( isset( $rules['conditions'] ) ) {
            $clean['conditions'] = $this->sanitize_condition_group( $rules['conditions'] );
        }

        if ( isset( $rules['exclusions'] ) ) {
            $clean['exclusions'] = $this->sanitize_condition_group( $rules['exclusions'] );
        }

        if ( isset( $rules['schedule'] ) && is_array( $rules['schedule'] ) ) {
            $clean['schedule'] = map_deep( $rules['schedule'], 'sanitize_text_field' );
        }

        return $clean;
    }

    private function sanitize_condition_group( array $group ): array {
        $clean = array();
        $clean['relation'] = isset( $group['relation'] ) ? sanitize_text_field( $group['relation'] ) : 'OR';

        if ( isset( $group['groups'] ) && is_array( $group['groups'] ) ) {
            $clean['groups'] = array();
            foreach ( $group['groups'] as $g ) {
                $clean['groups'][] = $this->sanitize_condition_group( $g );
            }
        }

        if ( isset( $group['rules'] ) && is_array( $group['rules'] ) ) {
            $clean['rules'] = array();
            foreach ( $group['rules'] as $rule ) {
                if ( ! is_array( $rule ) ) {
                    continue;
                }
                $clean['rules'][] = array(
                    'type'     => sanitize_key( $rule['type'] ?? '' ),
                    'operator' => sanitize_key( $rule['operator'] ?? 'is' ),
                    'value'    => $this->sanitize_rule_value( $rule['value'] ?? null ),
                );
            }
        }

        return $clean;
    }

    /**
     * Sanitize a condition value, which may be a scalar, list or key/value map.
     *
     * @param mixed $value Raw value.
     * @return mixed
     */
    private function sanitize_rule_value( $value ) {
        if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
            return $value;
        }

        if ( is_array( $value ) ) {
            $clean = array();
            foreach ( $value as $k => $v ) {
                $clean[ is_int( $k ) ? $k : sanitize_key( $k ) ] = $this->sanitize_rule_value( $v );
            }
            return $clean;
        }

        return sanitize_text_field( (string) $value );
    }

    private function sanitize_settings( array $data ): array {
        return array(
            'license_key'              => sanitize_text_field( $data['license_key'] ?? '' ),
            'analytics_enabled'        => ! empty( $data['analytics_enabled'] ),
            'analytics_retention_days' => absint( $data['analytics_retention_days'] ?? 90 ),
            'default_position'         => sanitize_text_field( $data['default_position'] ?? 'auto' ),
            'lazy_load'                => ! empty( $data['lazy_load'] ),
            'object_cache'             => ! empty( $data['object_cache'] ),
            'debug_mode'               => ! empty( $data['debug_mode'] ),
            'enable_svg_upload'        => ! empty( $data['enable_svg_upload'] ),
        );
    }
}
