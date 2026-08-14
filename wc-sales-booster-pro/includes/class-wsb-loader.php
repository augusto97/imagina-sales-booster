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

        // SVG upload support (if enabled in settings).
        $this->maybe_enable_svg_uploads();

        // Apply pending database schema upgrades (file-replacement updates
        // never fire the activation hook).
        add_action( 'admin_init', array( 'WSB_Activator', 'maybe_upgrade' ) );

        // Re-schedule any cron that is missing. Installs activated before the
        // custom intervals were available at activation time are missing their
        // six-hourly jobs; this repairs them without a re-activation.
        add_action( 'admin_init', array( 'WSB_Activator', 'verify_crons' ), 20 );

        // Register custom post types.
        add_action( 'init', array( $this, 'register_post_types' ) );

        // Register custom cron schedules.
        add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );

        // Back in Stock: subscription endpoint + restock notifications.
        require_once WSB_PLUGIN_DIR . 'includes/modules/back-in-stock/class-module.php';
        WSB_Module_Back_In_Stock::register_hooks();

        // Mini Cart: AJAX handler to get all cart items as HTML.
        $mini_cart_handler = function () {
            check_ajax_referer( 'wsb_frontend', 'nonce' );

            if ( ! function_exists( 'WC' ) || ! WC()->cart ) wp_send_json_error();

            $cart  = WC()->cart;
            $items = array();

            foreach ( $cart->get_cart() as $key => $item ) {
                $product = $item['data'];
                if ( ! $product ) continue;
                $items[] = array(
                    'name'     => $product->get_name(),
                    'price'    => html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ) ),
                    'qty'      => $item['quantity'],
                    'image'    => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_gallery_thumbnail' ) ?: '',
                    'subtotal' => html_entity_decode( wp_strip_all_tags( wc_price( $item['line_total'] ) ) ),
                    'url'      => $product->get_permalink(),
                );
            }

            wp_send_json_success( array(
                'items'     => $items,
                'subtotal'  => html_entity_decode( wp_strip_all_tags( wc_price( $cart->get_subtotal() ) ) ),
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

            if ( ! function_exists( 'WC' ) || ! WC()->cart ) wp_send_json_error();

            wc_clear_notices();
            WC()->cart->apply_coupon( $code );
            wc_clear_notices();

            // Record the clip for the analytics dashboard.
            $coupon = new WC_Coupon( $code );
            if ( $coupon->get_id() ) {
                WSB_DB::clip_coupon(
                    $coupon->get_id(),
                    (string) ( WC()->session ? WC()->session->get_customer_id() : '' ),
                    get_current_user_id()
                );
            }

            // Don't try to read cart state — it's unreliable in AJAX.
            // JS will reload the page to get the real state.
            wp_send_json_success();
        };
        add_action( 'wp_ajax_wsb_clip_coupon', $clip_coupon_handler );
        add_action( 'wp_ajax_nopriv_wsb_clip_coupon', $clip_coupon_handler );

        // Initialize frontend hooks.
        if ( ! is_admin() || wp_doing_ajax() ) {
            // Load every WSB transient in one query so the per-module
            // get_transient() calls that follow cost nothing.
            add_action( 'wp', array( $this->cache_manager, 'prime' ), 1 );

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
                delete_transient( 'wsb_clip_coupon_ids' );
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
        // Single source of truth, shared with the activator.
        return array_merge( $schedules, WSB_Activator::custom_schedules() );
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

        // Block template (FSE) compatibility: classic WooCommerce hooks do not
        // fire in block-built product templates, so modules are injected around
        // the equivalent WooCommerce blocks instead.
        require_once WSB_PLUGIN_DIR . 'includes/integrations/class-wsb-block-templates.php';
        $block_templates = new WSB_Block_Templates( $this->module_manager );
        $block_templates->init();
    }

    /**
     * SVG elements permitted after sanitization.
     */
    private const SVG_ALLOWED_TAGS = array(
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textpath',
        'lineargradient', 'radialgradient', 'stop', 'pattern',
        'clippath', 'mask', 'filter',
        'fegaussianblur', 'feoffset', 'feblend', 'femerge', 'femergenode',
        'fecolormatrix', 'fecomposite', 'feflood',
        'marker', 'style',
    );

    /**
     * SVG attributes permitted after sanitization.
     */
    private const SVG_ALLOWED_ATTRS = array(
        'id', 'class', 'style', 'transform', 'viewbox', 'xmlns', 'xmlns:xlink',
        'version', 'width', 'height', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
        'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'dx', 'dy',
        'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray',
        'stroke-dashoffset', 'stroke-opacity', 'stroke-miterlimit',
        'opacity', 'offset', 'stop-color', 'stop-opacity',
        'gradientunits', 'gradienttransform', 'spreadmethod',
        'patternunits', 'clip-path', 'clip-rule', 'mask', 'filter',
        'font-family', 'font-size', 'font-weight', 'font-style',
        'text-anchor', 'dominant-baseline', 'letter-spacing',
        'preserveaspectratio', 'aria-hidden', 'aria-label', 'role',
        'in', 'in2', 'result', 'stddeviation', 'type', 'values', 'mode',
        'markerwidth', 'markerheight', 'refx', 'refy', 'orient',
    );

    /**
     * Sanitize an uploaded SVG with a tag/attribute allowlist.
     *
     * The previous implementation matched a list of dangerous patterns, which
     * is trivially bypassed with entity or namespace tricks. Parsing the
     * document and dropping everything not explicitly permitted fails closed
     * instead.
     *
     * @param array $file Upload array.
     * @return array
     */
    public function sanitize_svg_upload( $file ) {
        if ( 'image/svg+xml' !== ( $file['type'] ?? '' ) ) {
            return $file;
        }

        if ( ! class_exists( 'DOMDocument' ) ) {
            $file['error'] = __( 'SVG uploads require the PHP DOM extension.', 'wsb-pro' );
            return $file;
        }

        $content = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        if ( false === $content || '' === trim( $content ) ) {
            $file['error'] = __( 'The SVG file could not be read.', 'wsb-pro' );
            return $file;
        }

        // Reject external entity declarations outright (XXE / billion laughs).
        if ( preg_match( '/<!(?:DOCTYPE|ENTITY)/i', $content ) ) {
            $file['error'] = __( 'This SVG file contains a document type declaration and was blocked.', 'wsb-pro' );
            return $file;
        }

        $previous = libxml_use_internal_errors( true );

        $dom                     = new DOMDocument();
        $dom->preserveWhiteSpace = false;

        $loaded = $dom->loadXML( $content, LIBXML_NONET | LIBXML_NOENT );

        libxml_clear_errors();
        libxml_use_internal_errors( $previous );

        if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->nodeName ) ) {
            $file['error'] = __( 'This file is not a valid SVG image.', 'wsb-pro' );
            return $file;
        }

        $this->strip_svg_node( $dom->documentElement );

        $clean = $dom->saveXML();
        if ( false === $clean ) {
            $file['error'] = __( 'The SVG file could not be sanitized.', 'wsb-pro' );
            return $file;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions
        file_put_contents( $file['tmp_name'], $clean );

        return $file;
    }

    /**
     * Recursively remove disallowed elements and attributes from an SVG node.
     *
     * @param DOMElement $node Node to clean.
     */
    private function strip_svg_node( DOMElement $node ): void {
        // Walk children backwards so removals do not shift the live NodeList.
        for ( $i = $node->childNodes->length - 1; $i >= 0; $i-- ) {
            $child = $node->childNodes->item( $i );

            if ( $child instanceof DOMElement ) {
                if ( ! in_array( strtolower( $child->nodeName ), self::SVG_ALLOWED_TAGS, true ) ) {
                    $node->removeChild( $child );
                    continue;
                }
                $this->strip_svg_node( $child );
            } elseif ( $child instanceof DOMProcessingInstruction || $child instanceof DOMComment ) {
                $node->removeChild( $child );
            }
        }

        if ( ! $node->hasAttributes() ) {
            return;
        }

        for ( $i = $node->attributes->length - 1; $i >= 0; $i-- ) {
            $attr = $node->attributes->item( $i );
            $name = strtolower( $attr->nodeName );
            $val  = $attr->nodeValue;

            // Drop anything not on the allowlist (covers every on* handler).
            if ( ! in_array( $name, self::SVG_ALLOWED_ATTRS, true ) ) {
                $node->removeAttribute( $attr->nodeName );
                continue;
            }

            // Even allowed attributes must not carry a script or remote URL.
            $normalized = strtolower( preg_replace( '/\s+/', '', html_entity_decode( (string) $val ) ) );
            if ( false !== strpos( $normalized, 'javascript:' )
                || false !== strpos( $normalized, 'data:text/html' )
                || false !== strpos( $normalized, 'vbscript:' ) ) {
                $node->removeAttribute( $attr->nodeName );
            }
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

        // Sanitize SVG on upload using an allowlist.
        add_filter( 'wp_handle_upload_prefilter', array( $this, 'sanitize_svg_upload' ) );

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
