<?php
/**
 * Module manager — registry, lifecycle, and evaluation.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Manager {

    /** @var WSB_Rule_Engine */
    private $rule_engine;

    /** @var WSB_Cache_Manager */
    private $cache;

    /** @var array Registered module definitions. */
    private $registry = array();

    /** @var array Loaded module instances. */
    private $instances = array();

    /** @var array Module configs (loaded once from DB). */
    private $configs = array();

    /** @var bool Whether configs have been loaded this request. */
    private $configs_loaded = false;

    /** @var array|null Active modules for current page (computed once). */
    private $active_for_page = null;

    /** @var bool|null Cached analytics_enabled setting. */
    private $analytics_on = null;

    public function __construct( WSB_Rule_Engine $rule_engine, WSB_Cache_Manager $cache ) {
        $this->rule_engine = $rule_engine;
        $this->cache       = $cache;
        $this->register_modules();
    }

    /**
     * Register all available modules.
     */
    private function register_modules(): void {
        $this->registry = array(
            // A: Urgency & Scarcity.
            'countdown_timer'   => array(
                'name'     => 'Countdown Timer',
                'category' => 'urgency',
                'icon'     => 'timer',
                'desc'     => 'Shows countdown to sale end with multiple display styles.',
                'class'    => 'countdown-timer',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 25,
                'phase'    => 1,
            ),
            'stock_indicator'   => array(
                'name'     => 'Smart Stock Indicator',
                'category' => 'urgency',
                'icon'     => 'inventory',
                'desc'     => 'Visual progress bar showing remaining stock.',
                'class'    => 'stock-indicator',
                'hook'     => 'woocommerce_before_add_to_cart_button',
                'priority' => 15,
                'phase'    => 1,
            ),
            'offer_bar'         => array(
                'name'     => 'Sticky Offer Bar',
                'category' => 'urgency',
                'icon'     => 'campaign',
                'desc'     => 'Fixed bar promoting an offer at top or bottom of viewport.',
                'class'    => 'offer-bar',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 2,
            ),
            'flash_sale_scheduler' => array(
                'name'     => 'Flash Sale Scheduler',
                'category' => 'urgency',
                'icon'     => 'flash_on',
                'desc'     => 'Schedule flash sales with deal banners on product pages.',
                'class'    => 'flash-sale-scheduler',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 15,
                'phase'    => 3,
            ),
            'urgency_escalator' => array(
                'name'     => 'Dynamic Urgency',
                'category' => 'urgency',
                'icon'     => 'trending_up',
                'desc'     => 'Message that intensifies based on remaining time.',
                'class'    => 'urgency-escalator',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 26,
                'phase'    => 3,
            ),
            // B: Social Proof.
            'recent_purchases'  => array(
                'name'     => 'Recent Purchases',
                'category' => 'social',
                'icon'     => 'notifications',
                'desc'     => 'Popup notifications showing real recent purchases.',
                'class'    => 'recent-purchases',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 1,
            ),
            'visitors_counter'  => array(
                'name'     => 'Visitors Counter',
                'category' => 'social',
                'icon'     => 'visibility',
                'desc'     => 'Shows how many people are viewing this product.',
                'class'    => 'visitors-counter',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 8,
                'phase'    => 2,
            ),
            'sales_counter'     => array(
                'name'     => 'Sales Counter',
                'category' => 'social',
                'icon'     => 'shopping_bag',
                'desc'     => 'Shows total number of people who bought this product.',
                'class'    => 'sales-counter',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 7,
                'phase'    => 4,
            ),
            'best_seller_badge' => array(
                'name'     => 'Best Seller Badge',
                'category' => 'social',
                'icon'     => 'star',
                'desc'     => 'Auto-badge on top-selling products.',
                'class'    => 'best-seller-badge',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 6,
                'phase'    => 1,
            ),
            'satisfaction_rate' => array(
                'name'     => 'Satisfaction Rate',
                'category' => 'social',
                'icon'     => 'thumb_up',
                'desc'     => 'Transforms reviews into a satisfaction percentage.',
                'class'    => 'satisfaction-rate',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 11,
                'phase'    => 2,
            ),
            'bought_together'   => array(
                'name'     => 'Frequently Bought Together',
                'category' => 'social',
                'icon'     => 'group_add',
                'desc'     => 'Shows products frequently purchased together.',
                'class'    => 'bought-together',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 15,
                'phase'    => 3,
            ),
            // C: Trust & Objection Reduction.
            'guarantee_box'     => array(
                'name'     => 'Guarantee Box',
                'category' => 'trust',
                'icon'     => 'verified_user',
                'desc'     => 'Guarantees, policies & trust icons with multiple layouts.',
                'class'    => 'guarantee-box',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 20,
                'phase'    => 1,
            ),
            'trust_badges'      => array(
                'name'     => 'Trust Badges',
                'category' => 'trust',
                'icon'     => 'security',
                'desc'     => 'Payment method logos, security seals, and trust icons.',
                'class'    => 'trust-badges',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 25,
                'phase'    => 1,
            ),
            // Policy Express merged into Guarantee Box.
            // Product FAQ removed — use a dedicated FAQ plugin.
            // Verified Badge removed — designed for marketplaces, not single-store ecommerce.
            // D: Value & Savings.
            'savings_calculator' => array(
                'name'     => 'Savings Calculator',
                'category' => 'value',
                'icon'     => 'savings',
                'desc'     => 'Shows savings amount and percentage on sale products.',
                'class'    => 'savings-calculator',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 15,
                'phase'    => 1,
            ),
            'free_shipping_bar' => array(
                'name'     => 'Free Shipping Bar',
                'category' => 'value',
                'icon'     => 'local_shipping',
                'desc'     => 'Progress bar showing remaining amount for free shipping.',
                'class'    => 'free-shipping-bar',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 10,
                'phase'    => 1,
            ),
            // E: Engagement & Direct Conversion.
            'sticky_add_to_cart' => array(
                'name'     => 'Sticky Add to Cart',
                'category' => 'engagement',
                'icon'     => 'push_pin',
                'desc'     => 'Fixed bar appearing on scroll past original button.',
                'class'    => 'sticky-add-to-cart',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 1,
            ),
            'added_to_cart_popup' => array(
                'name'     => 'Added to Cart Popup',
                'category' => 'engagement',
                'icon'     => 'check_circle',
                'desc'     => 'Modal confirmation after adding to cart.',
                'class'    => 'added-to-cart-popup',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 2,
            ),
            'back_in_stock'     => array(
                'name'     => 'Back in Stock',
                'category' => 'engagement',
                'icon'     => 'notifications_active',
                'desc'     => 'Email notification form for out-of-stock products.',
                'class'    => 'back-in-stock',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 30,
                'phase'    => 3,
            ),
            'usp_bar'           => array(
                'name'     => 'USP Bar',
                'category' => 'engagement',
                'icon'     => 'stars',
                'desc'     => 'Horizontal strip of key product benefits.',
                'class'    => 'usp-bar',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 6,
                'phase'    => 1,
            ),
            // F: Personalization.
            'personalized_recommendations' => array(
                'name'     => 'Personalized Recommendations',
                'category' => 'personalization',
                'icon'     => 'recommend',
                'desc'     => 'Product recommendations based on browsing history.',
                'class'    => 'personalized-recommendations',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 30,
                'phase'    => 4,
            ),
            // G: Shipping & Delivery.
            'delivery_estimator' => array(
                'name'     => 'Delivery Estimator',
                'category' => 'shipping',
                'icon'     => 'schedule',
                'desc'     => 'Shows estimated delivery date on product page.',
                'class'    => 'delivery-estimator',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 15,
                'phase'    => 1,
            ),
            // H: Payments & Financing.
            // Payment Methods merged into Trust Badges (C2).
            // I: Rich Content.
            'comparison_table'  => array(
                'name'     => 'Comparison Table',
                'category' => 'content',
                'icon'     => 'table_chart',
                'desc'     => 'Product comparison table.',
                'class'    => 'comparison-table',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 22,
                'phase'    => 3,
            ),
            'product_video'     => array(
                'name'     => 'Product Video',
                'category' => 'content',
                'icon'     => 'videocam',
                'desc'     => 'Inline product video from multiple sources.',
                'class'    => 'product-video',
                'hook'     => 'woocommerce_product_thumbnails',
                'priority' => 10,
                'phase'    => 3,
            ),
            // J: Reviews.
            'size_guide'        => array(
                'name'     => 'Size Guide',
                'category' => 'reviews',
                'icon'     => 'straighten',
                'desc'     => 'Size guide with measurement tables and calculator.',
                'class'    => 'size-guide',
                'hook'     => 'woocommerce_before_add_to_cart_form',
                'priority' => 10,
                'phase'    => 3,
            ),
            // K: Gamification.
            'clip_coupon'       => array(
                'name'     => 'Clip Coupon',
                'category' => 'gamification',
                'icon'     => 'confirmation_number',
                'desc'     => 'Amazon-style clip coupon on product page.',
                'class'    => 'clip-coupon',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 14,
                'phase'    => 4,
            ),
            // L: Friction Reduction.
            'return_policy'     => array(
                'name'     => 'Return Policy',
                'category' => 'friction',
                'icon'     => 'assignment_return',
                'desc'     => 'Express return policy with multi-level overrides.',
                'class'    => 'return-policy',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 22,
                'phase'    => 1,
            ),
            'chat_button'       => array(
                'name'     => 'Chat Button',
                'category' => 'friction',
                'icon'     => 'chat',
                'desc'     => 'Contact button with pre-filled message.',
                'class'    => 'chat-button',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 35,
                'phase'    => 2,
            ),
        );
    }

    /**
     * Initialize frontend hooks for active modules.
     */
    public function init_frontend(): void {
        // Batch-load all module configs in 1 query.
        $this->load_all_configs();

        // Register hooks for all enabled modules.
        foreach ( $this->registry as $module_id => $def ) {
            if ( empty( $def['hook'] ) ) {
                continue;
            }

            $config = $this->get_config( $module_id );
            if ( empty( $config['enabled'] ) ) {
                continue;
            }

            // Use configured hook/priority or defaults.
            $hook     = ! empty( $config['hook'] ) ? $config['hook'] : $def['hook'];
            $priority = ! empty( $config['priority'] ) ? (int) $config['priority'] : $def['priority'];

            // Best Seller Badge can be limited to the catalog only.
            $single_off = 'best_seller_badge' === $module_id
                && isset( $config['settings']['show_on_single'] )
                && ! $config['settings']['show_on_single'];

            if ( ! $single_off ) {
                add_action( $hook, function () use ( $module_id ) {
                    if ( ! $this->belongs_on_page( $module_id ) ) {
                        return;
                    }
                    $this->render_module( $module_id );
                }, $priority );
            }

            // Best Seller Badge: also register on catalog/archive pages.
            if ( 'best_seller_badge' === $module_id ) {
                $show_catalog = $config['settings']['show_on_catalog'] ?? true;
                if ( $show_catalog ) {
                    add_action( 'woocommerce_before_shop_loop_item_title', function () use ( $module_id ) {
                        $this->render_module( $module_id );
                    }, 10 );
                }
            }
        }
    }

    /**
     * Render a module on the frontend.
     *
     * @param string $module_id Module ID.
     */
    /** @var array "module:product" pairs already rendered at a hook position. */
    private $rendered_at_hook = array();

    /**
     * Render a module for the current product.
     *
     * @param string $module_id Module ID.
     * @param bool   $once      Hook positions: render each module at most once
     *                          per product per page. Several mechanisms can fire
     *                          the same position (WooCommerce's own block-template
     *                          compatibility layer, the add-to-cart block rendering
     *                          the classic form, our block bridge); without this
     *                          a module could appear twice. Explicit placements
     *                          (shortcode, block, widget) pass false.
     */
    public function render_module( string $module_id, bool $once = true ): void {
        global $product;

        $page_wide = in_array( $module_id, self::PAGE_WIDE, true );
        if ( $page_wide && ! ( function_exists( 'is_product' ) && is_product() ) ) {
            // About the store, not a product: on the shop page the global
            // product is just the last one of the list.
            $item = null;
        } else {
            if ( ! $product instanceof WC_Product ) {
                $product = wc_get_product( get_the_ID() );
            }
            $item = $product;
        }

        if ( ! $item && ! $page_wide ) {
            return;
        }

        // Check rules.
        $rules = $this->get_rules( $module_id, $item );
        if ( ! $this->rule_engine->evaluate( $rules, $item ) ) {
            return;
        }

        if ( $once ) {
            $key = $module_id . ':' . ( $item ? $item->get_id() : 0 );
            if ( isset( $this->rendered_at_hook[ $key ] ) ) {
                return;
            }
            $this->rendered_at_hook[ $key ] = true;
        }

        // Get or create module instance.
        $instance = $this->get_module( $module_id );
        if ( $instance && method_exists( $instance, 'render' ) ) {
            $config = $this->get_config( $module_id );
            // Impressions are reported by the browser (see WSB_Ajax_Handler::
            // handle_track), so rendering never writes to the database and
            // pages served from a full-page cache are still counted.
            ob_start();
            $instance->render( $item, $config );
            $html = (string) ob_get_clean();
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- module markup, escaped by each module.

            // Rendered somewhere the asset manager did not plan for (a
            // shortcode / block on a regular page): load its CSS/JS late.
            if ( '' !== trim( $html ) ) {
                do_action( 'wsb_module_rendered', $module_id, $instance );
            }
        }
    }

    /**
     * Whether impression tracking is switched on in global settings.
     *
     * @return bool
     */
    public function analytics_enabled(): bool {
        if ( null === $this->analytics_on ) {
            $settings           = json_decode( get_option( 'wsb_global_settings', '{}' ), true );
            $this->analytics_on = ! empty( $settings['analytics_enabled'] );
        }
        return $this->analytics_on;
    }

    /**
     * Get rules for a module considering inheritance.
     *
     * @param string     $module_id Module ID.
     * @param WC_Product $product   Product.
     * @return array
     */
    private function get_rules( string $module_id, $product ): array {
        // Level 1: Product-specific override.
        $overrides = $product instanceof WC_Product ? get_post_meta( $product->get_id(), '_wsb_overrides', true ) : '';
        if ( $overrides ) {
            $overrides = json_decode( $overrides, true );
            if ( isset( $overrides[ $module_id ]['rules'] ) ) {
                return $overrides[ $module_id ]['rules'];
            }
        }

        // Level 4: Global module rules (Level 2 & 3 resolved by rule engine conditions).
        $config = $this->get_config( $module_id );
        if ( isset( $config['rules'] ) && ! empty( $config['rules'] ) ) {
            return $config['rules'];
        }

        // No rules configured: if the module reached this point it's because
        // init_frontend() already confirmed it's enabled, so default to active
        // with no conditions (show on all products).
        return array(
            'status'     => 'active',
            'logic'      => 'show_when',
            'conditions' => array( 'relation' => 'OR', 'groups' => array() ),
        );
    }

    /**
     * Get a module instance.
     *
     * @param string $module_id Module ID.
     * @return object|null
     */
    public function get_module( string $module_id ) {
        if ( isset( $this->instances[ $module_id ] ) ) {
            return $this->instances[ $module_id ];
        }

        if ( ! isset( $this->registry[ $module_id ] ) ) {
            return null;
        }

        $def  = $this->registry[ $module_id ];
        $file = WSB_PLUGIN_DIR . 'includes/modules/' . $def['class'] . '/class-module.php';

        if ( ! file_exists( $file ) ) {
            return null;
        }

        require_once $file;
        $class_name = 'WSB_Module_' . str_replace( '-', '_', ucwords( $def['class'], '-' ) );

        if ( class_exists( $class_name ) ) {
            $this->instances[ $module_id ] = new $class_name();
            return $this->instances[ $module_id ];
        }

        return null;
    }

    /**
     * Batch-load all module configurations from DB.
     */
    private function load_all_configs(): void {
        if ( $this->configs_loaded ) {
            return;
        }

        global $wpdb;

        // One query for every module config, cached in memory for the request.
        //
        // This deliberately does NOT use a transient: reading a non-autoloaded
        // transient costs as many queries as this query does, so caching saved
        // nothing while making the plugin serve stale config for up to an hour
        // whenever an option was written by anything other than save_config()
        // — WP-CLI, a migration, a direct DB edit, or another plugin.
        //
        // `_` is a single-character wildcard in SQL, so it must be escaped for
        // the pattern to match only this plugin's option names.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_name, option_value FROM {$wpdb->options}
                 WHERE option_name LIKE %s
                 LIMIT 100",
                $wpdb->esc_like( 'wsb_module_' ) . '%'
            ),
            ARRAY_A
        );

        foreach ( $results as $row ) {
            $module_id = substr( $row['option_name'], strlen( 'wsb_module_' ) );
            $this->configs[ $module_id ] = json_decode( $row['option_value'], true ) ?: array();
        }

        // Mark as loaded even when the store is empty, so a site with no saved
        // configuration does not re-run the query for every get_config() call.
        $this->configs_loaded = true;
    }

    /**
     * Get configuration for a single module.
     *
     * @param string $module_id Module ID.
     * @return array
     */
    public function get_config( string $module_id ): array {
        $this->load_all_configs();
        return isset( $this->configs[ $module_id ] ) ? $this->configs[ $module_id ] : array();
    }

    /**
     * Save configuration for a module.
     *
     * @param string $module_id Module ID.
     * @param array  $config    Configuration data.
     * @return bool
     */
    public function save_config( string $module_id, array $config ): bool {
        update_option( 'wsb_module_' . $module_id, wp_json_encode( $config ), false );

        // Keep the in-memory copy in sync. update_option() returns false when
        // the stored value is unchanged, which is not a failure, so the write
        // is reported as successful either way.
        $this->configs[ $module_id ] = $config;

        return true;
    }

    /**
     * Hooks that only fire on product archive / catalog pages.
     */
    private const ARCHIVE_HOOKS = array(
        'woocommerce_before_shop_loop_item_title',
        'woocommerce_after_shop_loop_item',
        'woocommerce_after_shop_loop_item_title',
        'woocommerce_shop_loop_item_title',
    );

    /**
     * Hooks that are not tied to the product template (footer / floating).
     */
    /** Blocks about the store rather than a product: they work on any page. */
    private const PAGE_WIDE = array( 'offer_bar' );

    /**
     * Whether a module hooked to a site-wide position (footer) belongs on
     * the page being viewed.
     */
    private function belongs_on_page( string $module_id ): bool {
        if ( 'sticky_add_to_cart' === $module_id ) {
            // It repeats the product page's own button.
            return ! function_exists( 'is_product' ) || is_product() || ! ( is_shop() || is_product_taxonomy() );
        }
        if ( in_array( $module_id, self::PAGE_WIDE, true ) ) {
            if ( function_exists( 'is_checkout' ) && is_checkout() ) {
                return false; // nothing to click away to while paying
            }
            $config = $this->get_config( $module_id );
            if ( 'shop' === ( $config['settings']['show_on'] ?? 'all' ) ) {
                return is_product() || is_shop() || is_product_taxonomy();
            }
        }
        return true;
    }

    private const GLOBAL_HOOKS = array( 'wp_footer', 'wp_head', 'wp_body_open' );

    /**
     * Get modules that will actually render on the current page.
     *
     * Unlike a plain "enabled" check, this evaluates the rule engine against
     * the queried product and filters by page context, so assets are only
     * loaded for modules whose output really appears. Modules that are
     * enabled but hidden by their rules contribute zero bytes.
     *
     * @return array Module ID => instance.
     */
    public function get_active_modules_for_page(): array {
        if ( null !== $this->active_for_page ) {
            return $this->active_for_page;
        }

        $this->active_for_page = array();

        $is_single  = function_exists( 'is_product' ) && is_product();
        $is_archive = function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() );

        // Resolve the product for rule evaluation on single product pages.
        $product = null;
        if ( $is_single ) {
            $product = wc_get_product( get_queried_object_id() );
        }

        $candidates = array();
        foreach ( $this->registry as $module_id => $def ) {
            $config = $this->get_config( $module_id );

            if ( empty( $config['enabled'] ) ) {
                continue;
            }
            if ( ! $is_single && ! $is_archive && ! in_array( $module_id, self::PAGE_WIDE, true ) ) {
                continue;
            }
            if ( ! $this->belongs_on_page( $module_id ) ) {
                continue;
            }

            $hook = ! empty( $config['hook'] ) ? $config['hook'] : ( $def['hook'] ?? '' );

            // Backend-only modules never need assets.
            if ( empty( $hook ) ) {
                continue;
            }

            $is_archive_hook = in_array( $hook, self::ARCHIVE_HOOKS, true );
            $is_global_hook  = in_array( $hook, self::GLOBAL_HOOKS, true );

            // Page context must match the hook's rendering surface.
            if ( $is_archive_hook ) {
                if ( ! $is_archive && ! $is_single ) {
                    continue;
                }
            } elseif ( ! $is_global_hook ) {
                // Product-template hook: single product pages only.
                if ( ! $is_single ) {
                    // Best Seller Badge opts into the catalog separately.
                    // Same default as the hook registration: on unless turned off.
                    $catalog_optin = 'best_seller_badge' === $module_id
                        && ( $config['settings']['show_on_catalog'] ?? true );
                    if ( ! $catalog_optin || ! $is_archive ) {
                        continue;
                    }
                }
            }

            // Evaluate rules — skip modules the rule engine would hide.
            if ( $product instanceof WC_Product || in_array( $module_id, self::PAGE_WIDE, true ) ) {
                $rules = $this->get_rules( $module_id, $product );
                if ( ! $this->rule_engine->evaluate( $rules, $product ) ) {
                    continue;
                }
            }

            $candidates[ $module_id ] = $this->get_module( $module_id );
        }

        // Products listed by the blocks of this page, loaded all at once.
        if ( $product instanceof WC_Product ) {
            $ids = array();
            foreach ( $candidates as $module_id => $instance ) {
                if ( $instance && method_exists( $instance, 'related_ids' ) ) {
                    $ids = array_merge( $ids, $instance->related_ids( $product, $this->get_config( $module_id ) ) );
                }
            }
            WSB_Products::prime( $ids );
            WSB_Products::prime_variations( array( $product->get_id() ) );
        }

        foreach ( $candidates as $module_id => $instance ) {
            $config = $this->get_config( $module_id );

            // A module that has nothing to show for this product (cheap check,
            // e.g. back-in-stock on a product in stock) loads no CSS/JS.
            if ( $instance && ( $product instanceof WC_Product || in_array( $module_id, self::PAGE_WIDE, true ) ) && method_exists( $instance, 'has_content' )
                && ! $instance->has_content( $product, $config ) ) {
                continue;
            }
            if ( $instance ) {
                $this->active_for_page[ $module_id ] = $instance;
            }
        }

        return $this->active_for_page;
    }

    /**
     * Get the full module registry, with labels translated.
     *
     * The registry itself is built at plugins_loaded, before translations are
     * available — WordPress 6.7 emits a notice when __() runs that early. The
     * raw strings are therefore stored untranslated and localised here, which
     * is only ever called from admin and REST contexts (after init).
     *
     * @return array
     */
    public function get_registry(): array {
        $out = array();
        foreach ( $this->registry as $id => $def ) {
            $out[ $id ] = $this->translate_entry( $def );
        }
        return $out;
    }

    /**
     * Get registry entry for a single module, with labels translated.
     *
     * @param string $module_id Module ID.
     * @return array|null
     */
    public function get_registry_entry( string $module_id ): ?array {
        if ( ! isset( $this->registry[ $module_id ] ) ) {
            return null;
        }
        return $this->translate_entry( $this->registry[ $module_id ] );
    }

    /**
     * Localise the display strings of a registry entry.
     *
     * @param array $def Raw registry entry.
     * @return array
     */
    private function translate_entry( array $def ): array {
        // phpcs:disable WordPress.WP.I18n.NonSingularStringLiteralText
        $def['name'] = __( $def['name'], 'wsb-pro' );
        $def['desc'] = __( $def['desc'], 'wsb-pro' );
        // phpcs:enable

        return $def;
    }
}
