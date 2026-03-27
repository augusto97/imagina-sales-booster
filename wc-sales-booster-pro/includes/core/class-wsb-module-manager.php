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

    /** @var array|null Active modules for current page (computed once). */
    private $active_for_page = null;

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
                'name'     => __( 'Countdown Timer', 'wsb-pro' ),
                'category' => 'urgency',
                'icon'     => 'timer',
                'desc'     => __( 'Shows countdown to sale end with multiple display styles.', 'wsb-pro' ),
                'class'    => 'countdown-timer',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 25,
                'phase'    => 1,
            ),
            'stock_indicator'   => array(
                'name'     => __( 'Smart Stock Indicator', 'wsb-pro' ),
                'category' => 'urgency',
                'icon'     => 'inventory',
                'desc'     => __( 'Visual progress bar showing remaining stock.', 'wsb-pro' ),
                'class'    => 'stock-indicator',
                'hook'     => 'woocommerce_before_add_to_cart_button',
                'priority' => 15,
                'phase'    => 1,
            ),
            'offer_bar'         => array(
                'name'     => __( 'Sticky Offer Bar', 'wsb-pro' ),
                'category' => 'urgency',
                'icon'     => 'campaign',
                'desc'     => __( 'Fixed bar promoting an offer at top or bottom of viewport.', 'wsb-pro' ),
                'class'    => 'offer-bar',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 2,
            ),
            'flash_sale_scheduler' => array(
                'name'     => __( 'Flash Sale Scheduler', 'wsb-pro' ),
                'category' => 'urgency',
                'icon'     => 'flash_on',
                'desc'     => __( 'Schedule flash sales with deal banners on product pages.', 'wsb-pro' ),
                'class'    => 'flash-sale-scheduler',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 15,
                'phase'    => 3,
            ),
            'urgency_escalator' => array(
                'name'     => __( 'Dynamic Urgency', 'wsb-pro' ),
                'category' => 'urgency',
                'icon'     => 'trending_up',
                'desc'     => __( 'Message that intensifies based on remaining time.', 'wsb-pro' ),
                'class'    => 'urgency-escalator',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 26,
                'phase'    => 3,
            ),
            // B: Social Proof.
            'recent_purchases'  => array(
                'name'     => __( 'Recent Purchases', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'notifications',
                'desc'     => __( 'Popup notifications showing real recent purchases.', 'wsb-pro' ),
                'class'    => 'recent-purchases',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 1,
            ),
            'visitors_counter'  => array(
                'name'     => __( 'Visitors Counter', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'visibility',
                'desc'     => __( 'Shows how many people are viewing this product.', 'wsb-pro' ),
                'class'    => 'visitors-counter',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 8,
                'phase'    => 2,
            ),
            'sales_counter'     => array(
                'name'     => __( 'Sales Counter', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'shopping_bag',
                'desc'     => __( 'Shows total number of people who bought this product.', 'wsb-pro' ),
                'class'    => 'sales-counter',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 7,
                'phase'    => 4,
            ),
            'best_seller_badge' => array(
                'name'     => __( 'Best Seller Badge', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'star',
                'desc'     => __( 'Auto-badge on top-selling products.', 'wsb-pro' ),
                'class'    => 'best-seller-badge',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 6,
                'phase'    => 1,
            ),
            'satisfaction_rate' => array(
                'name'     => __( 'Satisfaction Rate', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'thumb_up',
                'desc'     => __( 'Transforms reviews into a satisfaction percentage.', 'wsb-pro' ),
                'class'    => 'satisfaction-rate',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 11,
                'phase'    => 2,
            ),
            'bought_together'   => array(
                'name'     => __( 'Frequently Bought Together', 'wsb-pro' ),
                'category' => 'social',
                'icon'     => 'group_add',
                'desc'     => __( 'Shows products frequently purchased together.', 'wsb-pro' ),
                'class'    => 'bought-together',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 15,
                'phase'    => 3,
            ),
            // C: Trust & Objection Reduction.
            'guarantee_box'     => array(
                'name'     => __( 'Guarantee Box', 'wsb-pro' ),
                'category' => 'trust',
                'icon'     => 'verified_user',
                'desc'     => __( 'Visual block with icons communicating store guarantees.', 'wsb-pro' ),
                'class'    => 'guarantee-box',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 20,
                'phase'    => 1,
            ),
            'trust_badges'      => array(
                'name'     => __( 'Trust Badges', 'wsb-pro' ),
                'category' => 'trust',
                'icon'     => 'security',
                'desc'     => __( 'Payment method logos, security seals, and trust icons.', 'wsb-pro' ),
                'class'    => 'trust-badges',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 25,
                'phase'    => 1,
            ),
            'policy_express'    => array(
                'name'     => __( 'Policy Express', 'wsb-pro' ),
                'category' => 'trust',
                'icon'     => 'policy',
                'desc'     => __( 'Compact icon strip summarizing key policies.', 'wsb-pro' ),
                'class'    => 'policy-express',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 30,
                'phase'    => 2,
            ),
            'product_faq'       => array(
                'name'     => __( 'Product FAQ', 'wsb-pro' ),
                'category' => 'trust',
                'icon'     => 'help',
                'desc'     => __( 'FAQ accordion with product, category, and global levels.', 'wsb-pro' ),
                'class'    => 'product-faq',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 25,
                'phase'    => 2,
            ),
            'verified_badge'    => array(
                'name'     => __( 'Verified Badge', 'wsb-pro' ),
                'category' => 'trust',
                'icon'     => 'verified',
                'desc'     => __( 'Verified seller or official store badge.', 'wsb-pro' ),
                'class'    => 'verified-badge',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 4,
                'phase'    => 4,
            ),
            // D: Value & Savings.
            'savings_calculator' => array(
                'name'     => __( 'Savings Calculator', 'wsb-pro' ),
                'category' => 'value',
                'icon'     => 'savings',
                'desc'     => __( 'Shows savings amount and percentage on sale products.', 'wsb-pro' ),
                'class'    => 'savings-calculator',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 15,
                'phase'    => 1,
            ),
            'free_shipping_bar' => array(
                'name'     => __( 'Free Shipping Bar', 'wsb-pro' ),
                'category' => 'value',
                'icon'     => 'local_shipping',
                'desc'     => __( 'Progress bar showing remaining amount for free shipping.', 'wsb-pro' ),
                'class'    => 'free-shipping-bar',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 10,
                'phase'    => 1,
            ),
            'quantity_discounts' => array(
                'name'     => __( 'Quantity Discounts', 'wsb-pro' ),
                'category' => 'value',
                'icon'     => 'percent',
                'desc'     => __( 'Table showing price tiers by quantity.', 'wsb-pro' ),
                'class'    => 'quantity-discounts',
                'hook'     => 'woocommerce_before_add_to_cart_button',
                'priority' => 20,
                'phase'    => 3,
            ),
            'price_comparison'  => array(
                'name'     => __( 'Price Comparison', 'wsb-pro' ),
                'category' => 'value',
                'icon'     => 'compare_arrows',
                'desc'     => __( 'Enhanced price display with history and per-unit pricing.', 'wsb-pro' ),
                'class'    => 'price-comparison',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 10,
                'phase'    => 2,
            ),
            // E: Engagement & Direct Conversion.
            'sticky_add_to_cart' => array(
                'name'     => __( 'Sticky Add to Cart', 'wsb-pro' ),
                'category' => 'engagement',
                'icon'     => 'push_pin',
                'desc'     => __( 'Fixed bar appearing on scroll past original button.', 'wsb-pro' ),
                'class'    => 'sticky-add-to-cart',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 1,
            ),
            'added_to_cart_popup' => array(
                'name'     => __( 'Added to Cart Popup', 'wsb-pro' ),
                'category' => 'engagement',
                'icon'     => 'check_circle',
                'desc'     => __( 'Modal confirmation after adding to cart.', 'wsb-pro' ),
                'class'    => 'added-to-cart-popup',
                'hook'     => 'wp_footer',
                'priority' => 10,
                'phase'    => 2,
            ),
            'back_in_stock'     => array(
                'name'     => __( 'Back in Stock', 'wsb-pro' ),
                'category' => 'engagement',
                'icon'     => 'notifications_active',
                'desc'     => __( 'Email notification form for out-of-stock products.', 'wsb-pro' ),
                'class'    => 'back-in-stock',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 30,
                'phase'    => 3,
            ),
            'usp_bar'           => array(
                'name'     => __( 'USP Bar', 'wsb-pro' ),
                'category' => 'engagement',
                'icon'     => 'stars',
                'desc'     => __( 'Horizontal strip of key product benefits.', 'wsb-pro' ),
                'class'    => 'usp-bar',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 6,
                'phase'    => 1,
            ),
            'cart_reservation'  => array(
                'name'     => __( 'Cart Reservation', 'wsb-pro' ),
                'category' => 'engagement',
                'icon'     => 'lock_clock',
                'desc'     => __( 'Timer showing how long the item is reserved.', 'wsb-pro' ),
                'class'    => 'cart-reservation',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 5,
                'phase'    => 4,
            ),
            // F: Personalization.
            'geolocation'       => array(
                'name'     => __( 'Geolocation', 'wsb-pro' ),
                'category' => 'personalization',
                'icon'     => 'location_on',
                'desc'     => __( 'Detects visitor location for personalized content.', 'wsb-pro' ),
                'class'    => 'geolocation',
                'hook'     => '',
                'priority' => 0,
                'phase'    => 4,
            ),
            'role_based_content' => array(
                'name'     => __( 'Role-Based Content', 'wsb-pro' ),
                'category' => 'personalization',
                'icon'     => 'person',
                'desc'     => __( 'Different content blocks per user role.', 'wsb-pro' ),
                'class'    => 'role-based-content',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 35,
                'phase'    => 4,
            ),
            'personalized_recommendations' => array(
                'name'     => __( 'Personalized Recommendations', 'wsb-pro' ),
                'category' => 'personalization',
                'icon'     => 'recommend',
                'desc'     => __( 'Product recommendations based on browsing history.', 'wsb-pro' ),
                'class'    => 'personalized-recommendations',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 30,
                'phase'    => 4,
            ),
            // G: Shipping & Delivery.
            'delivery_estimator' => array(
                'name'     => __( 'Delivery Estimator', 'wsb-pro' ),
                'category' => 'shipping',
                'icon'     => 'schedule',
                'desc'     => __( 'Shows estimated delivery date on product page.', 'wsb-pro' ),
                'class'    => 'delivery-estimator',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 15,
                'phase'    => 1,
            ),
            'shipping_options'  => array(
                'name'     => __( 'Shipping Options', 'wsb-pro' ),
                'category' => 'shipping',
                'icon'     => 'local_shipping',
                'desc'     => __( 'Mini-table of shipping options with prices.', 'wsb-pro' ),
                'class'    => 'shipping-options',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 16,
                'phase'    => 2,
            ),
            'shipping_origin'   => array(
                'name'     => __( 'Shipping Origin', 'wsb-pro' ),
                'category' => 'shipping',
                'icon'     => 'warehouse',
                'desc'     => __( 'Local/international shipping badge.', 'wsb-pro' ),
                'class'    => 'shipping-origin',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 17,
                'phase'    => 4,
            ),
            // H: Payments & Financing.
            'installments_display' => array(
                'name'     => __( 'Installments Display', 'wsb-pro' ),
                'category' => 'payments',
                'icon'     => 'payments',
                'desc'     => __( 'Shows installment payment options below price.', 'wsb-pro' ),
                'class'    => 'installments-display',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 12,
                'phase'    => 1,
            ),
            // Payment Methods merged into Trust Badges (C2).
            'multi_currency'    => array(
                'name'     => __( 'Multi-Currency', 'wsb-pro' ),
                'category' => 'payments',
                'icon'     => 'currency_exchange',
                'desc'     => __( 'Shows price in visitor\'s currency alongside store currency.', 'wsb-pro' ),
                'class'    => 'multi-currency',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 13,
                'phase'    => 4,
            ),
            // I: Rich Content.
            'aplus_content'     => array(
                'name'     => __( 'A+ Content', 'wsb-pro' ),
                'category' => 'content',
                'icon'     => 'article',
                'desc'     => __( 'Visual section builder like Amazon A+ Content.', 'wsb-pro' ),
                'class'    => 'aplus-content',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 20,
                'phase'    => 3,
            ),
            'comparison_table'  => array(
                'name'     => __( 'Comparison Table', 'wsb-pro' ),
                'category' => 'content',
                'icon'     => 'table_chart',
                'desc'     => __( 'Product comparison table.', 'wsb-pro' ),
                'class'    => 'comparison-table',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 22,
                'phase'    => 3,
            ),
            'product_video'     => array(
                'name'     => __( 'Product Video', 'wsb-pro' ),
                'category' => 'content',
                'icon'     => 'videocam',
                'desc'     => __( 'Inline product video from multiple sources.', 'wsb-pro' ),
                'class'    => 'product-video',
                'hook'     => 'woocommerce_product_thumbnails',
                'priority' => 10,
                'phase'    => 3,
            ),
            'product_hotspots'  => array(
                'name'     => __( 'Product Hotspots', 'wsb-pro' ),
                'category' => 'content',
                'icon'     => 'touch_app',
                'desc'     => __( 'Interactive clickable points on product images.', 'wsb-pro' ),
                'class'    => 'product-hotspots',
                'hook'     => 'woocommerce_product_thumbnails',
                'priority' => 20,
                'phase'    => 4,
            ),
            // J: Reviews.
            'ai_review_summary' => array(
                'name'     => __( 'AI Review Summary', 'wsb-pro' ),
                'category' => 'reviews',
                'icon'     => 'auto_awesome',
                'desc'     => __( 'AI-generated summary of product reviews.', 'wsb-pro' ),
                'class'    => 'ai-review-summary',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 18,
                'phase'    => 4,
            ),
            'size_guide'        => array(
                'name'     => __( 'Size Guide', 'wsb-pro' ),
                'category' => 'reviews',
                'icon'     => 'straighten',
                'desc'     => __( 'Size guide with measurement tables and calculator.', 'wsb-pro' ),
                'class'    => 'size-guide',
                'hook'     => 'woocommerce_before_add_to_cart_form',
                'priority' => 10,
                'phase'    => 3,
            ),
            'review_filters'    => array(
                'name'     => __( 'Review Filters', 'wsb-pro' ),
                'category' => 'reviews',
                'icon'     => 'filter_list',
                'desc'     => __( 'Review filters by star, verified purchase, variation.', 'wsb-pro' ),
                'class'    => 'review-filters',
                'hook'     => 'woocommerce_after_single_product_summary',
                'priority' => 19,
                'phase'    => 4,
            ),
            // K: Gamification.
            'clip_coupon'       => array(
                'name'     => __( 'Clip Coupon', 'wsb-pro' ),
                'category' => 'gamification',
                'icon'     => 'confirmation_number',
                'desc'     => __( 'Amazon-style clip coupon on product page.', 'wsb-pro' ),
                'class'    => 'clip-coupon',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 14,
                'phase'    => 4,
            ),
            'points_display'    => array(
                'name'     => __( 'Points Display', 'wsb-pro' ),
                'category' => 'gamification',
                'icon'     => 'emoji_events',
                'desc'     => __( 'Loyalty points earned with purchase.', 'wsb-pro' ),
                'class'    => 'points-display',
                'hook'     => 'woocommerce_single_product_summary',
                'priority' => 16,
                'phase'    => 4,
            ),
            // L: Friction Reduction.
            'return_policy'     => array(
                'name'     => __( 'Return Policy', 'wsb-pro' ),
                'category' => 'friction',
                'icon'     => 'assignment_return',
                'desc'     => __( 'Express return policy with multi-level overrides.', 'wsb-pro' ),
                'class'    => 'return-policy',
                'hook'     => 'woocommerce_after_add_to_cart_form',
                'priority' => 22,
                'phase'    => 1,
            ),
            'chat_button'       => array(
                'name'     => __( 'Chat Button', 'wsb-pro' ),
                'category' => 'friction',
                'icon'     => 'chat',
                'desc'     => __( 'Contact button with pre-filled message.', 'wsb-pro' ),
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

            add_action( $hook, function () use ( $module_id ) {
                $this->render_module( $module_id );
            }, $priority );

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
    public function render_module( string $module_id ): void {
        global $product;

        if ( ! $product instanceof WC_Product ) {
            $product = wc_get_product( get_the_ID() );
        }

        if ( ! $product ) {
            return;
        }

        // Check rules.
        $rules = $this->get_rules( $module_id, $product );
        if ( ! $this->rule_engine->evaluate( $rules, $product ) ) {
            return;
        }

        // Get or create module instance.
        $instance = $this->get_module( $module_id );
        if ( $instance && method_exists( $instance, 'render' ) ) {
            $config = $this->get_config( $module_id );
            $instance->render( $product, $config );
        }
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
        $overrides = get_post_meta( $product->get_id(), '_wsb_overrides', true );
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
        if ( ! empty( $this->configs ) ) {
            return;
        }

        // Try cache first.
        $cached = $this->cache->get( 'all_module_configs' );
        if ( false !== $cached ) {
            $this->configs = $cached;
            return;
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $results = $wpdb->get_results(
            "SELECT option_name, option_value FROM {$wpdb->options}
             WHERE option_name LIKE 'wsb_module_%'
             LIMIT 100",
            ARRAY_A
        );

        foreach ( $results as $row ) {
            $module_id = str_replace( 'wsb_module_', '', $row['option_name'] );
            $this->configs[ $module_id ] = json_decode( $row['option_value'], true ) ?: array();
        }

        $this->cache->set( 'all_module_configs', $this->configs, HOUR_IN_SECONDS );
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
        $result = update_option( 'wsb_module_' . $module_id, wp_json_encode( $config ), false );
        $this->configs[ $module_id ] = $config;
        $this->cache->delete( 'all_module_configs' );
        return $result;
    }

    /**
     * Get active modules for the current page.
     *
     * @return array
     */
    public function get_active_modules_for_page(): array {
        if ( null !== $this->active_for_page ) {
            return $this->active_for_page;
        }

        $this->active_for_page = array();

        foreach ( $this->registry as $module_id => $def ) {
            $config = $this->get_config( $module_id );
            if ( ! empty( $config['enabled'] ) ) {
                $instance = $this->get_module( $module_id );
                if ( $instance ) {
                    $this->active_for_page[ $module_id ] = $instance;
                }
            }
        }

        return $this->active_for_page;
    }

    /**
     * Get the full module registry.
     *
     * @return array
     */
    public function get_registry(): array {
        return $this->registry;
    }

    /**
     * Get registry entry for a single module.
     *
     * @param string $module_id Module ID.
     * @return array|null
     */
    public function get_registry_entry( string $module_id ): ?array {
        return $this->registry[ $module_id ] ?? null;
    }
}
