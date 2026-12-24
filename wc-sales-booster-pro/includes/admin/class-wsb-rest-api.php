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

        // Exceptions of a module per product / category.
        register_rest_route( self::NAMESPACE, '/modules/(?P<id>[a-z_]+)/exceptions', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_exceptions' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array( $this, 'save_exceptions' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        // A/B tests.
        register_rest_route( self::NAMESPACE, '/ab-tests', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_ab_tests' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'change_ab_test' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
        ) );

        // Guided setup.
        register_rest_route( self::NAMESPACE, '/setup', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_setup' ),
                'permission_callback' => array( $this, 'check_admin_permission' ),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'apply_setup' ),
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

        // WooCommerce does not load the cart, session and customer on REST
        // requests (with pretty permalinks); several modules read them while
        // rendering (the Added-to-Cart popup failed with a fatal error).
        if ( function_exists( 'wc_load_cart' ) && function_exists( 'WC' ) && null === WC()->cart ) {
            wc_load_cart();
        }

        // Merge the unsaved editor state over the stored config so the preview
        // reflects what the operator is looking at, not what is on disk.
        $config = array_merge(
            $this->module_manager->get_config( $id ),
            $this->sanitize_module_config( $body )
        );

        $product = $this->get_preview_product( $body['preview_product_id'] ?? 0, $id );

        // A variation picked directly previews its product with it selected.
        $variation = null;
        if ( $product && $product->is_type( 'variation' ) ) {
            $variation = $product;
            $product   = wc_get_product( $product->get_parent_id() );
        }
        $requested_variation = (int) ( $body['preview_variation_id'] ?? 0 );
        if ( $product && $product->is_type( 'variable' ) && ! $variation ) {
            $variation = $this->get_preview_variation( $product, $requested_variation, $id );
        }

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

        require_once WSB_PLUGIN_DIR . 'includes/admin/class-wsb-preview.php';

        // The preview must always show the block. Each attempt renders in the
        // demo context (sample sale / stock / dates where the real product
        // lacks them — nothing is saved). If the chosen product or variation
        // still gives nothing, the preview moves on to another variation of
        // it, then to other products, and says so, instead of an empty panel.
        $previous = $GLOBALS['product'] ?? null;
        $error    = '';
        // Combinations the admin found rendered but hidden by the block's own
        // script (e.g. a variable product before a variation is chosen).
        $skip     = array_slice( array_map( 'sanitize_text_field', (array) ( $body['preview_skip'] ?? array() ) ), 0, 20 );
        $attempt  = function ( $p, $v ) use ( $id, $instance, $config, &$error, $skip ) {
            if ( in_array( $p->get_id() . ':' . ( $v ? $v->get_id() : 0 ), $skip, true ) ) return null;
            $p = wc_get_product( $p->get_id() ); // Fresh copy: demo state is applied in memory.
            $v = $v ? wc_get_product( $v->get_id() ) : null;
            if ( ! $p ) return null;
            $GLOBALS['product'] = $p;
            try {
                $r = WSB_Preview::render( $id, $instance, $config, $p, $v, true );
            } catch ( \Throwable $e ) {
                $error = $error ?: $e->getMessage();
                return null;
            }
            return '' !== trim( wp_strip_all_tags( $r['html'], true ) ) || preg_match( '/<(img|svg|iframe|button|input|video)\b/i', $r['html'] )
                ? array( $p, $v, $r )
                : null;
        };

        $fallback = '';
        $found    = $attempt( $product, $variation );
        if ( ! $found && $product->is_type( 'variable' ) ) {
            foreach ( array_slice( $product->get_children(), 0, 30 ) as $child ) {
                $c = wc_get_product( $child );
                if ( ! $c || ( $variation && $c->get_id() === $variation->get_id() ) ) continue;
                if ( $found = $attempt( $product, $c ) ) { $fallback = 'variation'; break; }
            }
        }
        if ( ! $found ) {
            $others = wc_get_products( array( 'limit' => 20, 'status' => 'publish', 'exclude' => array( $product->get_id() ), 'return' => 'objects' ) );
            $auto   = $this->get_preview_product( 0, $id );
            if ( $auto && $auto->get_id() !== $product->get_id() ) array_unshift( $others, $auto );
            foreach ( $others as $o ) {
                $ov = $o->is_type( 'variable' ) ? $this->get_preview_variation( $o, 0, $id ) : null;
                if ( $found = $attempt( $o, $ov ) ) { $fallback = 'product'; break; }
            }
        }
        $GLOBALS['product'] = $previous;

        if ( ! $found ) {
            return new WP_REST_Response( array(
                'html'   => '',
                'css'    => '',
                'reason' => $error ? 'error' : 'empty',
                'detail' => $error,
            ), 200 );
        }

        $asked_product   = $product;
        $asked_variation = $variation;
        list( $product, $variation, $result ) = $found;
        $real = $this->preview_real_state( $id, $instance, $config, $asked_product, $asked_variation );

        $html = $result['html'];
        $demo = ! empty( $result['demo'] ) || '' !== $fallback;

        $css_file = WSB_PLUGIN_DIR . 'includes/modules/' . $def['class'] . '/frontend.css';
        $css      = file_exists( $css_file )
            ? (string) file_get_contents( $css_file ) // phpcs:ignore WordPress.WP.AlternativeFunctions
            : '';

        $js_file = WSB_PLUGIN_DIR . 'includes/modules/' . $def['class'] . '/frontend.js';
        $js      = file_exists( $js_file )
            ? (string) file_get_contents( $js_file ) // phpcs:ignore WordPress.WP.AlternativeFunctions
            : '';

        // The store style, and the option picker for the blocks that use it.
        $base = WSB_UI::tokens();
        if ( in_array( $id, WSB_Asset_Manager::PICKER_MODULES, true ) ) {
            $base .= (string) file_get_contents( WSB_PLUGIN_DIR . 'assets/frontend/css/ui.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            $js    = 'window.wsbData=' . wp_json_encode( array( 'currency' => WSB_Asset_Manager::currency_data() ) ) . ';'
                . file_get_contents( WSB_PLUGIN_DIR . 'assets/frontend/js/core.js' ) // phpcs:ignore WordPress.WP.AlternativeFunctions
                . ';WSB.addToCart=function(){return Promise.resolve(false)};' // a preview buys nothing
                . file_get_contents( WSB_PLUGIN_DIR . 'assets/frontend/js/picker.js' ) . ';' . $js; // phpcs:ignore WordPress.WP.AlternativeFunctions
        }

        return new WP_REST_Response( array(
            'html'    => $html,
            'css'     => $base . $css,
            'js'      => $js,
            'demo'    => $demo,
            'reason'  => '',
            // Why the block is shown with another variation / product, or
            // with sample values: on the storefront the one chosen would not
            // show it (yet). The preview still shows what the block looks like.
            'fallback'        => $fallback,
            'asked'           => '' !== $fallback ? array(
                'product'   => html_entity_decode( wp_strip_all_tags( $asked_product->get_name() ), ENT_QUOTES, 'UTF-8' ),
                'variation' => $asked_variation ? html_entity_decode( wp_strip_all_tags( wc_get_formatted_variation( $asked_variation, true, false, false ) ), ENT_QUOTES, 'UTF-8' ) : '',
            ) : null,
            'storefront_hidden' => '' === $fallback && ! $real,
            'product' => array(
                'id'    => $product->get_id(),
                'name'  => html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ),
                'type'  => $product->get_type(),
                'image' => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) ?: '',
            ),
            // Variable product: the variation the preview selects, and the
            // data WooCommerce's variation form would hand to the scripts.
            'variation'       => $variation ? array(
                'id'    => $variation->get_id(),
                'label' => html_entity_decode( wp_strip_all_tags( wc_get_formatted_variation( $variation, true, false, false ) ), ENT_QUOTES, 'UTF-8' ),
            ) : null,
            'variation_event' => $result['variation_event'] ?? null,
            // Added-to-Cart popup: the item the preview "adds", so the popup
            // can be shown open as a shopper would see it.
            'added_item'      => 'added_to_cart_popup' === $id && class_exists( 'WSB_Module_Added_To_Cart_Popup' )
                ? WSB_Module_Added_To_Cart_Popup::describe_item( array( 'data' => $variation ?: $product, 'quantity' => 1, 'key' => 'preview', 'product_id' => $product->get_id(), 'variation_id' => $variation ? $variation->get_id() : 0 ) )
                : null,
            'jquery_url'      => $variation ? includes_url( 'js/jquery/jquery.min.js' ) : '',
        ), 200 );
    }

    /**
     * Whether the storefront would show the block for this product as it is
     * now (no sample values): a plain render of the real product. Only used
     * to tell the operator; the preview itself always shows the block.
     */
    private function preview_real_state( string $id, $instance, array $config, WC_Product $product, $variation ): bool {
        $fresh = wc_get_product( $product->get_id() );
        if ( ! $fresh ) return false;
        if ( $variation ) {
            $v = wc_get_product( $variation->get_id() );
            // What the block reacts to on the chosen variation.
            if ( in_array( $id, array( 'back_in_stock' ), true ) && $v && $v->is_in_stock() ) return false;
            if ( in_array( $id, array( 'savings_calculator', 'countdown_timer', 'urgency_escalator' ), true ) && $v && ! $v->is_on_sale() ) return false;
            if ( 'stock_indicator' === $id && $v && ( ! $v->managing_stock() || ! $v->is_in_stock() ) ) return false;
        }
        $prev               = $GLOBALS['product'] ?? null;
        $GLOBALS['product'] = $fresh;
        ob_start();
        try {
            $instance->render( $fresh, $config );
        } catch ( \Throwable $e ) {
            // Treated as "not shown".
        }
        $html               = (string) ob_get_clean();
        $GLOBALS['product'] = $prev;
        return '' !== trim( $html );
    }

    /**
     * The variation a variable product is previewed with: the one asked for
     * (-1 = none, the product as first shown), else the one that best shows
     * the module (an out-of-stock one for Back in Stock, a stock-tracked one
     * for the Stock Indicator, one on sale where savings matter).
     */
    private function get_preview_variation( WC_Product $product, int $requested, string $module_id ) {
        if ( -1 === $requested ) return null;
        $children = array_slice( $product->get_children(), 0, 100 );
        if ( $requested && in_array( $requested, $children, true ) ) {
            return wc_get_product( $requested );
        }
        $vars = array_values( array_filter( array_map( 'wc_get_product', $children ) ) );
        if ( ! $vars ) return null;
        $pick = static function ( callable $test ) use ( $vars ) {
            foreach ( $vars as $v ) { if ( $test( $v ) ) return $v; }
            return null;
        };
        switch ( $module_id ) {
            case 'back_in_stock':
                return $pick( static function ( $v ) { return ! $v->is_in_stock(); } ) ?: $vars[0];
            case 'stock_indicator':
                return $pick( static function ( $v ) { return $v->managing_stock() && $v->is_in_stock(); } ) ?: $vars[0];
            case 'savings_calculator':
            case 'countdown_timer':
            case 'urgency_escalator':
                return $pick( static function ( $v ) { return $v->is_on_sale() && $v->is_in_stock(); } ) ?: ( $pick( static function ( $v ) { return $v->is_in_stock(); } ) ?: $vars[0] );
            default:
                return $pick( static function ( $v ) { return $v->is_in_stock(); } ) ?: $vars[0];
        }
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

    // ─── Exceptions, A/B tests, guided setup ─────────────

    public function get_exceptions( WP_REST_Request $request ): WP_REST_Response {
        $id = sanitize_key( $request->get_param( 'id' ) );
        if ( ! $this->module_manager->get_registry_entry( $id ) ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }
        return new WP_REST_Response( WSB_Overrides::list_for( $id ), 200 );
    }

    /** Body: { scope: product|category, ids: [], mode, settings }. Without mode and settings the exception is removed. */
    public function save_exceptions( WP_REST_Request $request ): WP_REST_Response {
        $id   = sanitize_key( $request->get_param( 'id' ) );
        $body = (array) $request->get_json_params();
        if ( ! $this->module_manager->get_registry_entry( $id ) ) {
            return new WP_REST_Response( array( 'message' => 'Module not found.' ), 404 );
        }
        $scope     = 'category' === ( $body['scope'] ?? '' ) ? 'category' : 'product';
        $exception = $this->sanitize_exception( $body );
        foreach ( array_slice( array_unique( array_map( 'absint', (array) ( $body['ids'] ?? array() ) ) ), 0, 200 ) as $target ) {
            if ( 'category' === $scope ? term_exists( $target, 'product_cat' ) : 'product' === get_post_type( $target ) ) {
                WSB_Overrides::save( $scope, $target, $id, $exception );
            }
        }
        return new WP_REST_Response( WSB_Overrides::list_for( $id ), 200 );
    }

    private function sanitize_exception( array $data ): array {
        $mode     = in_array( $data['mode'] ?? '', array( 'show', 'hide' ), true ) ? $data['mode'] : '';
        $settings = is_array( $data['settings'] ?? null ) ? $this->sanitize_setting_values( $data['settings'] ) : array();
        return array( 'mode' => $mode, 'settings' => $settings );
    }

    public function get_ab_tests(): WP_REST_Response {
        return new WP_REST_Response( array( 'tests' => WSB_AB_Tests::results(), 'excluded' => WSB_AB_Tests::EXCLUDED ), 200 );
    }

    /** Body: { module, action: start|stop|delete }. */
    public function change_ab_test( WP_REST_Request $request ): WP_REST_Response {
        $body   = (array) $request->get_json_params();
        $module = sanitize_key( $body['module'] ?? '' );
        $action = $body['action'] ?? '';
        if ( ! $this->module_manager->get_registry_entry( $module ) || in_array( $module, WSB_AB_Tests::EXCLUDED, true ) ) {
            return new WP_REST_Response( array( 'message' => __( 'This module cannot be tested.', 'wsb-pro' ) ), 400 );
        }
        if ( 'start' === $action ) {
            if ( ! $this->module_manager->analytics_enabled() ) {
                return new WP_REST_Response( array( 'message' => __( 'Turn analytics on in Settings first.', 'wsb-pro' ) ), 400 );
            }
            if ( empty( $this->module_manager->get_config( $module )['enabled'] ) ) {
                return new WP_REST_Response( array( 'message' => __( 'Switch the module on first.', 'wsb-pro' ) ), 400 );
            }
            WSB_AB_Tests::start( $module );
        } else {
            WSB_AB_Tests::stop( $module, 'delete' === $action );
        }
        return $this->get_ab_tests();
    }

    public function get_setup(): WP_REST_Response {
        $types = array();
        foreach ( WSB_Presets::types() as $id => $type ) {
            $types[] = array( 'id' => $id, 'label' => $type['label'], 'modules' => $type['modules'] );
        }
        $get = function ( string $module, string $key ) {
            return $this->module_manager->get_config( $module )['settings'][ $key ] ?? '';
        };
        return new WP_REST_Response( array(
            'types'   => $types,
            'enabled' => array_values( array_filter( array_keys( $this->module_manager->get_registry() ), function ( $id ) {
                return ! empty( $this->module_manager->get_config( $id )['enabled'] );
            } ) ),
            'answers' => array(
                'whatsapp'      => (string) $get( 'chat_button', 'whatsapp_number' ),
                'return_days'   => (string) $get( 'return_policy', 'days' ),
                'delivery_days' => (string) $get( 'delivery_estimator', 'shipping_days' ),
                'delivery_max'  => (string) $get( 'delivery_estimator', 'shipping_days_max' ),
                'free_shipping' => (string) $get( 'free_shipping_bar', 'threshold' ),
            ),
        ), 200 );
    }

    /** Body: { type, modules: [], answers: {} }. */
    public function apply_setup( WP_REST_Request $request ): WP_REST_Response {
        $body    = (array) $request->get_json_params();
        $raw     = (array) ( $body['answers'] ?? array() );
        $answers = array( 'whatsapp' => preg_replace( '/[^0-9]/', '', (string) ( $raw['whatsapp'] ?? '' ) ) );
        foreach ( array( 'return_days', 'delivery_days', 'delivery_max', 'free_shipping' ) as $key ) {
            $answers[ $key ] = absint( $raw[ $key ] ?? 0 );
        }
        $modules = array_map( 'sanitize_key', (array) ( $body['modules'] ?? array() ) );
        $on      = WSB_Presets::apply( $this->module_manager, sanitize_key( $body['type'] ?? '' ), $modules, $answers );
        return new WP_REST_Response( array( 'success' => true, 'activated' => $on ), 200 );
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
        WSB_UI::flush();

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

        $export['category_exceptions'] = WSB_Overrides::for_categories();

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

        foreach ( (array) ( $data['category_exceptions'] ?? array() ) as $term_id => $by_module ) {
            foreach ( term_exists( absint( $term_id ), 'product_cat' ) ? (array) $by_module : array() as $id => $exception ) {
                if ( $this->module_manager->get_registry_entry( sanitize_key( $id ) ) && is_array( $exception ) ) {
                    WSB_Overrides::save( 'category', absint( $term_id ), sanitize_key( $id ), $this->sanitize_exception( $exception ) );
                }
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

        delete_option( 'wsb_module_' . WSB_Overrides::CATEGORY_KEY );
        delete_option( 'wsb_module_' . WSB_AB_Tests::KEY );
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

        $health['checks'] = $this->health_checks( $health );

        return new WP_REST_Response( $health, 200 );
    }

    /**
     * Practical checks with a status (ok / warn / info) and what to do.
     */
    private function health_checks( array $h ): array {
        $out = array();
        $add = static function ( $label, $status, $detail ) use ( &$out ) {
            $out[] = array( 'label' => $label, 'status' => $status, 'detail' => $detail );
        };

        $add( 'Plugin tables', $h['tables_ok'] ? 'ok' : 'warn', $h['tables_ok'] ? 'All 3 tables exist.' : 'Some tables are missing: deactivate and reactivate the plugin to create them.' );

        $plain = '' === (string) get_option( 'permalink_structure' );
        $add( 'Permalinks', $plain ? 'info' : 'ok', $plain ? 'Plain permalinks: the plugin works, but "Post name" permalinks (Settings → Permalinks) are better for SEO and caching.' : 'Pretty permalinks.' );

        // Scheduled tasks: overdue by more than an hour means WP-Cron is not running.
        $overdue = array();
        foreach ( (array) _get_cron_array() as $ts => $hooks ) {
            foreach ( array_keys( (array) $hooks ) as $hook ) {
                if ( 0 === strpos( (string) $hook, 'wsb_' ) && (int) $ts < time() - HOUR_IN_SECONDS ) $overdue[] = $hook;
            }
        }
        $scheduled = 0;
        foreach ( array( 'wsb_recalculate_best_sellers', 'wsb_recalculate_satisfaction', 'wsb_cleanup_analytics', 'wsb_cleanup_coupon_clips', 'wsb_cleanup_waitlist', 'wsb_check_flash_sales' ) as $hook ) {
            if ( wp_next_scheduled( $hook ) ) $scheduled++;
        }
        if ( $scheduled < 6 ) {
            $add( 'Scheduled tasks', 'warn', sprintf( '%d of 6 tasks are scheduled. Deactivate and reactivate the plugin to schedule them again.', $scheduled ) );
        } elseif ( $overdue ) {
            $add( 'Scheduled tasks', 'warn', 'Some tasks are overdue (' . implode( ', ', array_unique( $overdue ) ) . '). WP-Cron is not running: if DISABLE_WP_CRON is set, add a server cron job that calls wp-cron.php every 5–15 minutes.' );
        } else {
            $add( 'Scheduled tasks', 'ok', defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'All 6 scheduled and running (server cron).' : 'All 6 scheduled and running.' );
        }

        $dir = class_exists( 'WSB_Asset_Manager' ) ? WSB_Asset_Manager::cache_dir() : '';
        $add( 'Cache folder', $dir ? 'ok' : 'warn', $dir ? 'uploads/wsb-cache is writable (critical CSS is cached as a file).' : 'uploads/wsb-cache cannot be written: critical CSS is rebuilt on every page. Make the uploads folder writable.' );

        // The joined files are read by browsers, not by PHP: make sure the
        // server really hands them out (some block scripts in uploads).
        $files = $dir ? (array) glob( $dir . '/wsb-' . WSB_VERSION . '-*.js' ) : array();
        $url   = class_exists( 'WSB_Asset_Manager' ) ? WSB_Asset_Manager::cache_url() : '';
        if ( $files && $url ) {
            $r    = wp_remote_head( $url . '/' . basename( $files[0] ), array( 'timeout' => 5 ) );
            $code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
            if ( $code >= 400 ) {
                $add( 'Combined files', 'warn', 'The server refuses to serve uploads/wsb-cache, so the blocks have no styles or scripts. Allow that folder, or turn off Settings → Combine Files.' );
            } elseif ( $code ) {
                $add( 'Combined files', 'ok', 'Styles and scripts are served as one file each.' );
            }
        }
        $add( 'Object cache', $h['object_cache'] ? 'ok' : 'info', $h['object_cache'] ? 'Persistent object cache detected.' : 'No persistent object cache (Redis / Memcached). Optional; it makes cached data faster.' );

        $g = json_decode( (string) get_option( 'wsb_global_settings', '{}' ), true );
        $add( 'Analytics', ! empty( $g['analytics_enabled'] ) ? 'ok' : 'info', ! empty( $g['analytics_enabled'] ) ? 'Recording impressions, clicks and conversions.' : 'Recording is off (Settings → Analytics).' );

        $cf = ! empty( $_SERVER['HTTP_CF_RAY'] ) || ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] );
        if ( $cf ) {
            $real = class_exists( 'WSB_Ajax_Handler' ) ? WSB_Ajax_Handler::client_ip() : '';
            $add( 'Cloudflare', 'ok', 'Cloudflare detected: rate limits use the real visitor IP' . ( $real ? ' (yours: ' . $real . ')' : '' ) . '.' );
        }

        $ssl = is_ssl();
        $add( 'HTTPS', $ssl ? 'ok' : 'warn', $ssl ? 'The site is served over HTTPS.' : 'The site is not on HTTPS: security seals and "encrypted checkout" claims are hidden automatically.' );

        return $out;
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
        $query = trim( sanitize_text_field( (string) ( $request->get_param( 'q' ) ?: '' ) ) );
        $ids   = $request->get_param( 'ids' );
        $limit = min( 50, max( 1, absint( $request->get_param( 'limit' ) ?: 20 ) ) );

        // Variations of one variable product (preview variation picker).
        $of = absint( $request->get_param( 'variations_of' ) );
        if ( $of ) {
            $parent = wc_get_product( $of );
            return new WP_REST_Response( $parent && $parent->is_type( 'variable' ) ? $this->product_variations( $parent ) : array(), 200 );
        }

        // Lookup by specific IDs (for loading selected products by ID).
        if ( $ids ) {
            $results = array();
            foreach ( array_slice( array_filter( array_map( 'absint', explode( ',', (string) $ids ) ) ), 0, 100 ) as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p ) $results[] = $this->product_summary( $p );
            }
            return new WP_REST_Response( $results, 200 );
        }

        // No text: the latest products, so a list is there to pick from.
        if ( '' === $query ) {
            $found = wc_get_products( array( 'limit' => $limit, 'status' => 'publish', 'type' => array( 'simple', 'variable', 'grouped', 'external' ), 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids' ) );
        } else {
            // Name, content, SKU — of the product or of any of its variations
            // (WooCommerce's own admin product search) — and the ID.
            $found = array();
            if ( ctype_digit( $query ) && wc_get_product( (int) $query ) ) {
                $found[] = (int) $query;
            }
            $store = WC_Data_Store::load( 'product' );
            $hits  = (array) $store->search_products( wc_clean( $query ), '', true, false, $limit * 2 );
            // Accent-insensitive fallback ("basica" finds "Básica") for
            // databases whose collation does not do it already.
            if ( ! $hits ) {
                global $wpdb;
                $needle = remove_accents( mb_strtolower( $query ) );
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                foreach ( (array) $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status IN ('publish','private') ORDER BY ID DESC LIMIT 2000" ) as $row ) {
                    if ( false !== strpos( remove_accents( mb_strtolower( $row->post_title ) ), $needle ) ) $hits[] = (int) $row->ID;
                    if ( count( $hits ) >= $limit ) break;
                }
            }
            foreach ( $hits as $hit ) {
                $p = wc_get_product( $hit );
                if ( ! $p ) continue;
                $found[] = $p->get_parent_id() ?: $p->get_id(); // a variation's SKU finds its product
            }
            $found = array_slice( array_values( array_unique( array_filter( $found ) ) ), 0, $limit );
        }

        $results = array();
        foreach ( $found as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && in_array( $p->get_status(), array( 'publish', 'private' ), true ) ) $results[] = $this->product_summary( $p );
        }
        return new WP_REST_Response( $results, 200 );
    }

    /** Product row for pickers. */
    private function product_summary( WC_Product $p ): array {
        return array(
            'id'           => $p->get_id(),
            'name'         => html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' ),
            'type'         => $p->get_type(),
            'sku'          => (string) $p->get_sku(),
            'price'        => $p->get_price(),
            'price_text'   => self::price_text( $p ),
            'stock_status' => $p->get_stock_status(),
            'on_sale'      => $p->is_on_sale(),
            'variations'   => $p->is_type( 'variable' ) ? count( $p->get_children() ) : 0,
            'image'        => wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) ?: '',
        );
    }

    /** Price as plain text ("$20.00 → $15.00"), without screen-reader copy. */
    private static function price_text( WC_Product $p ): string {
        $html = preg_replace( '#<span class="screen-reader-text">.*?</span>#s', '', (string) $p->get_price_html() );
        $html = str_replace( array( '</del>', '<ins' ), array( '</del> → ', '<ins' ), $html );
        return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
    }

    /** Variations of a variable product, labelled by their attributes. */
    private function product_variations( WC_Product $parent ): array {
        $out = array();
        foreach ( array_slice( $parent->get_children(), 0, 100 ) as $vid ) {
            $v = wc_get_product( $vid );
            if ( ! $v ) continue;
            $label = wc_get_formatted_variation( $v, true, false, false );
            $out[] = array(
                'id'           => $v->get_id(),
                'label'        => html_entity_decode( wp_strip_all_tags( $label ?: '#' . $vid ), ENT_QUOTES, 'UTF-8' ),
                'sku'          => (string) $v->get_sku(),
                'price_text'   => self::price_text( $v ),
                'stock_status' => $v->get_stock_status(),
                'stock'        => $v->managing_stock() ? (int) $v->get_stock_quantity() : null,
                'on_sale'      => $v->is_on_sale(),
            );
        }
        return $out;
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
        $clean['relation'] = isset( $group['relation'] ) && 'AND' === strtoupper( (string) $group['relation'] ) ? 'AND' : 'OR';

        if ( isset( $group['groups'] ) && is_array( $group['groups'] ) ) {
            $clean['groups'] = array();
            foreach ( $group['groups'] as $g ) {
                if ( ! is_array( $g ) ) continue;
                $sub = $this->sanitize_condition_group( $g );
                // A group left without any complete condition is dropped.
                if ( ! empty( $sub['rules'] ) || ! empty( $sub['groups'] ) ) {
                    $clean['groups'][] = $sub;
                }
            }
        }

        if ( isset( $group['rules'] ) && is_array( $group['rules'] ) ) {
            $clean['rules'] = array();
            foreach ( $group['rules'] as $rule ) {
                // Conditions added in the builder but never filled in are not saved.
                if ( ! is_array( $rule ) || '' === sanitize_key( $rule['type'] ?? '' ) ) {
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
            'combine_files'            => ! empty( $data['combine_files'] ?? true ),
            'lazy_load'                => ! empty( $data['lazy_load'] ),
            'object_cache'             => ! empty( $data['object_cache'] ),
            'debug_mode'               => ! empty( $data['debug_mode'] ),
            'enable_svg_upload'        => ! empty( $data['enable_svg_upload'] ),
            'brand_color'              => sanitize_hex_color( $data['brand_color'] ?? '' ) ?: '#111827',
            'corners'                  => in_array( $data['corners'] ?? 'soft', array( 'square', 'soft', 'round' ), true ) ? ( $data['corners'] ?? 'soft' ) : 'soft',
            'admin_language'           => in_array( $data['admin_language'] ?? 'auto', array( 'auto', 'en', 'es' ), true ) ? $data['admin_language'] : 'auto',
        );
    }
}
