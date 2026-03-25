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

        // CPT endpoints: Size Guides.
        $this->register_cpt_routes( 'size-guides', 'wsb_size_guide' );
        // FAQ Sets.
        $this->register_cpt_routes( 'faq-sets', 'wsb_faq_set' );
        // A+ Templates.
        $this->register_cpt_routes( 'aplus-templates', 'wsb_aplus_template' );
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
        $id    = sanitize_text_field( $request->get_param( 'id' ) );
        $rules = $request->get_json_params();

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
            update_option( 'wsb_global_settings', wp_json_encode( $data['settings'] ), true );
        }

        if ( ! empty( $data['modules'] ) && is_array( $data['modules'] ) ) {
            foreach ( $data['modules'] as $id => $config ) {
                if ( $this->module_manager->get_registry_entry( sanitize_text_field( $id ) ) ) {
                    $this->module_manager->save_config( sanitize_text_field( $id ), $config );
                }
            }
        }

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
        global $wpdb;

        $health = array(
            'php_version'      => PHP_VERSION,
            'wp_version'       => get_bloginfo( 'version' ),
            'wc_version'       => defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A',
            'plugin_version'   => WSB_VERSION,
            'object_cache'     => wp_using_ext_object_cache(),
            'analytics_rows'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wsb_analytics" ),
            'waitlist_rows'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wsb_waitlist" ),
            'coupon_clip_rows' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wsb_coupon_clips" ),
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

    // ─── Product Search ──────────────────────────────────

    public function search_products( WP_REST_Request $request ): WP_REST_Response {
        $query = sanitize_text_field( $request->get_param( 'q' ) ?: '' );

        $args = array(
            'limit'  => 20,
            'status' => 'publish',
            'return' => 'objects',
        );

        if ( $query ) {
            $args['s'] = $query;
        }

        $products = wc_get_products( $args );
        $results  = array();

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

        if ( ! empty( $data['meta'] ) && is_array( $data['meta'] ) ) {
            foreach ( $data['meta'] as $key => $value ) {
                update_post_meta( $post_id, sanitize_key( $key ), $value );
            }
        }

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

        if ( ! empty( $data['meta'] ) && is_array( $data['meta'] ) ) {
            foreach ( $data['meta'] as $key => $value ) {
                update_post_meta( $post_id, sanitize_key( $key ), $value );
            }
        }

        return new WP_REST_Response( $this->format_cpt_post( get_post( $post_id ) ), 200 );
    }

    private function delete_cpt( WP_REST_Request $request, string $post_type ): WP_REST_Response {
        $post_id = absint( $request->get_param( 'id' ) );
        $post    = get_post( $post_id );

        if ( ! $post || $post->post_type !== $post_type ) {
            return new WP_REST_Response( array( 'message' => 'Not found.' ), 404 );
        }

        wp_delete_post( $post_id, true );

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    private function format_cpt_post( WP_Post $post ): array {
        return array(
            'id'       => $post->ID,
            'title'    => $post->post_title,
            'content'  => $post->post_content,
            'status'   => $post->post_status,
            'created'  => $post->post_date,
            'modified' => $post->post_modified,
            'meta'     => get_post_meta( $post->ID ),
        );
    }

    // ─── Sanitization helpers ────────────────────────────

    private function sanitize_module_config( array $data ): array {
        $sanitized = array();

        if ( isset( $data['enabled'] ) ) {
            $sanitized['enabled'] = (bool) $data['enabled'];
        }

        if ( isset( $data['hook'] ) ) {
            $sanitized['hook'] = sanitize_text_field( $data['hook'] );
        }

        if ( isset( $data['priority'] ) ) {
            $sanitized['priority'] = absint( $data['priority'] );
        }

        // Module-specific settings are stored as-is after sanitization.
        if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
            $sanitized['settings'] = map_deep( $data['settings'], 'sanitize_text_field' );
        }

        if ( isset( $data['design'] ) && is_array( $data['design'] ) ) {
            $sanitized['design'] = map_deep( $data['design'], 'sanitize_text_field' );
        }

        return $sanitized;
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
                $clean['rules'][] = array(
                    'type'     => sanitize_text_field( $rule['type'] ?? '' ),
                    'operator' => sanitize_text_field( $rule['operator'] ?? 'is' ),
                    'value'    => $rule['value'] ?? null,
                );
            }
        }

        return $clean;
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
        );
    }
}
