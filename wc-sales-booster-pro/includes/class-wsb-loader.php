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
        // Ensure WC redirects back to product page after add-to-cart
        // so our popup can detect ?added-to-cart=ID parameter.
        add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
            if ( ! empty( $_POST['add-to-cart'] ) && wp_get_referer() ) {
                return add_query_arg( 'added-to-cart', absint( $_POST['add-to-cart'] ), wp_get_referer() );
            }
            return $url;
        } );

        // Core services.
        $this->cache_manager  = new WSB_Cache_Manager();
        $this->rule_engine    = new WSB_Rule_Engine( $this->cache_manager );
        $this->module_manager = new WSB_Module_Manager( $this->rule_engine, $this->cache_manager );
        $this->asset_manager  = new WSB_Asset_Manager( $this->module_manager );
        $this->ajax_handler   = new WSB_Ajax_Handler( $this->module_manager );
        $this->cron_manager   = new WSB_Cron_Manager( $this->cache_manager );

        // SVG upload support (if enabled in settings).
        $this->maybe_enable_svg_uploads();

        // Register custom post types.
        add_action( 'init', array( $this, 'register_post_types' ) );

        // Register custom cron schedules.
        add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );

        // Mini Cart: AJAX handler to get all cart items as HTML.
        $mini_cart_handler = function () {
            if ( ! WC()->cart ) wp_send_json_error();

            $cart  = WC()->cart;
            $items = array();

            foreach ( $cart->get_cart() as $key => $item ) {
                $product = $item['data'];
                if ( ! $product ) continue;
                $items[] = array(
                    'name'     => $product->get_name(),
                    'price'    => wp_strip_all_tags( wc_price( $product->get_price() ) ),
                    'qty'      => $item['quantity'],
                    'image'    => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_gallery_thumbnail' ) ?: '',
                    'subtotal' => wp_strip_all_tags( wc_price( $item['line_total'] ) ),
                    'url'      => $product->get_permalink(),
                );
            }

            wp_send_json_success( array(
                'items'     => $items,
                'subtotal'  => wp_strip_all_tags( wc_price( $cart->get_subtotal() ) ),
                'count'     => $cart->get_cart_contents_count(),
                'cart_url'  => wc_get_cart_url(),
                'checkout_url' => wc_get_checkout_url(),
            ) );
        };
        add_action( 'wp_ajax_wsb_mini_cart', $mini_cart_handler );
        add_action( 'wp_ajax_nopriv_wsb_mini_cart', $mini_cart_handler );

        // Clip Coupon: AJAX handler for applying coupons.
        $clip_coupon_handler = function () {
            check_ajax_referer( 'wsb_clip_coupon', 'nonce' );
            $code = isset( $_POST['coupon_code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['coupon_code'] ) ) : '';
            if ( empty( $code ) ) wp_send_json_error();

            wc_clear_notices();
            WC()->cart->apply_coupon( $code );
            wc_clear_notices();

            // Don't try to read cart state — it's unreliable in AJAX.
            // JS will reload the page to get the real state.
            wp_send_json_success();
        };
        add_action( 'wp_ajax_wsb_clip_coupon', $clip_coupon_handler );
        add_action( 'wp_ajax_nopriv_wsb_clip_coupon', $clip_coupon_handler );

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

            // Product Video: per-product video URL field in product editor.
            add_action( 'woocommerce_product_options_general_product_data', function () {
                echo '<div class="options_group">';
                woocommerce_wp_text_input( array(
                    'id'          => '_wsb_video_url',
                    'label'       => __( '🎬 Product Video URL', 'wsb-pro' ),
                    'desc_tip'    => true,
                    'description' => __( 'Paste a YouTube, Vimeo, or MP4 URL for this product.', 'wsb-pro' ),
                    'placeholder' => 'https://www.youtube.com/watch?v=...',
                ) );
                echo '</div>';
            } );
            add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
                $url = isset( $_POST['_wsb_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['_wsb_video_url'] ) ) : '';
                update_post_meta( $post_id, '_wsb_video_url', $url );
            } );

            // Size Guide: per-product simple table + guide ID fields.
            add_action( 'woocommerce_product_options_general_product_data', function () {
                echo '<div class="options_group">';
                woocommerce_wp_textarea_input( array(
                    'id'          => '_wsb_size_table',
                    'label'       => __( '📏 Size Guide Table', 'wsb-pro' ),
                    'desc_tip'    => true,
                    'description' => __( 'CSV format. First line = headers. Example: Size, Chest, Waist / S, 86-91, 71-76 / M, 91-97, 76-81', 'wsb-pro' ),
                    'placeholder' => "Size, Chest (cm), Waist (cm)\nS, 86-91, 71-76\nM, 91-97, 76-81\nL, 97-102, 81-86",
                    'rows'        => 5,
                ) );
                echo '</div>';
            } );
            add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
                if ( isset( $_POST['_wsb_size_table'] ) ) {
                    update_post_meta( $post_id, '_wsb_size_table', sanitize_textarea_field( wp_unslash( $_POST['_wsb_size_table'] ) ) );
                }
            } );

            // Clip Coupon: add "Show as Clip Coupon" checkbox to WC coupon editor.
            add_action( 'woocommerce_coupon_options', function ( $coupon_id ) {
                woocommerce_wp_checkbox( array(
                    'id'          => '_wsb_clip_coupon',
                    'label'       => __( '✂️ Show as Clip Coupon', 'wsb-pro' ),
                    'description' => __( 'Display this coupon as a clippable checkbox on the product page (Amazon-style).', 'wsb-pro' ),
                    'value'       => get_post_meta( $coupon_id, '_wsb_clip_coupon', true ),
                ) );
            } );
            add_action( 'woocommerce_coupon_options_save', function ( $post_id ) {
                $val = isset( $_POST['_wsb_clip_coupon'] ) ? 'yes' : '';
                update_post_meta( $post_id, '_wsb_clip_coupon', $val );
            } );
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

    /**
     * Enable SVG uploads if the setting is active.
     */
    private function maybe_enable_svg_uploads(): void {
        $settings = json_decode( get_option( 'wsb_global_settings', '{}' ), true );
        if ( empty( $settings['enable_svg_upload'] ) ) {
            return;
        }

        // Allow SVG mime type in uploads.
        add_filter( 'upload_mimes', static function ( array $mimes ): array {
            $mimes['svg']  = 'image/svg+xml';
            $mimes['svgz'] = 'image/svg+xml';
            return $mimes;
        } );

        // Fix SVG file type detection (WordPress sometimes fails to detect it).
        add_filter( 'wp_check_filetype_and_ext', static function ( $data, $file, $filename ) {
            $ext = pathinfo( $filename, PATHINFO_EXTENSION );
            if ( 'svg' === strtolower( $ext ) ) {
                $data['ext']  = 'svg';
                $data['type'] = 'image/svg+xml';
            }
            return $data;
        }, 10, 3 );

        // Sanitize SVG on upload — strip dangerous content.
        add_filter( 'wp_handle_upload_prefilter', static function ( $file ) {
            if ( 'image/svg+xml' !== ( $file['type'] ?? '' ) ) {
                return $file;
            }

            $content = file_get_contents( $file['tmp_name'] ); // phpcs:ignore

            // Block dangerous patterns.
            $dangerous = array(
                '/<script/i',
                '/on\w+\s*=/i',          // onclick, onload, onerror, etc.
                '/<foreignObject/i',
                '/<iframe/i',
                '/<embed/i',
                '/<object/i',
                '/javascript\s*:/i',
                '/data\s*:/i',
                '/xlink:href\s*=\s*["\'](?!#)/i', // external xlink refs
            );

            foreach ( $dangerous as $pattern ) {
                if ( preg_match( $pattern, $content ) ) {
                    $file['error'] = __( 'This SVG file contains potentially unsafe content and was blocked.', 'wsb-pro' );
                    return $file;
                }
            }

            return $file;
        } );

        // Enable SVG preview in Media Library.
        add_filter( 'wp_prepare_attachment_for_js', static function ( $response ) {
            if ( 'image/svg+xml' === ( $response['mime'] ?? '' ) ) {
                $url = $response['url'] ?? '';
                if ( $url ) {
                    $response['image'] = array(
                        'src'    => $url,
                        'width'  => 100,
                        'height' => 100,
                    );
                }
            }
            return $response;
        } );
    }
}
