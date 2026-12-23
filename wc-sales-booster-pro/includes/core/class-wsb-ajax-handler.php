<?php
/**
 * Single consolidated AJAX endpoint for all frontend dynamic data.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Ajax_Handler {

    /** @var WSB_Module_Manager */
    private $module_manager;

    public function __construct( WSB_Module_Manager $module_manager ) {
        $this->module_manager = $module_manager;
    }

    /**
     * Register AJAX hooks.
     */
    public function init(): void {
        add_action( 'wp_ajax_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
        add_action( 'wp_ajax_nopriv_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
        add_action( 'wp_ajax_wsb_load_more_recs', array( $this, 'handle_load_more_recs' ) );
        add_action( 'wp_ajax_nopriv_wsb_load_more_recs', array( $this, 'handle_load_more_recs' ) );
        add_action( 'wp_ajax_wsb_track', array( $this, 'handle_track' ) );
        add_action( 'wp_ajax_nopriv_wsb_track', array( $this, 'handle_track' ) );

        // Conversions: an order containing a product whose page showed modules.
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'record_conversions' ), 20, 1 );
        add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'record_conversions' ), 20, 1 );

        // Direct sales: what was added with a module's own button.
        add_action( 'woocommerce_add_to_cart', array( $this, 'remember_source' ), 20, 1 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'mark_order_line' ), 20, 2 );
        add_filter( 'woocommerce_hidden_order_itemmeta', static function ( $keys ) {
            $keys[] = self::SOURCE_META;
            return $keys;
        } );
    }

    /**
     * Nonce check for the public, read-only endpoints.
     *
     * Logged-in users must send a valid nonce (their pages are not
     * page-cached). For guests the nonce protects nothing — anyone gets one
     * by loading a page — but it goes stale behind a page cache after
     * 12–24 h, and every dynamic block on cached pages then stopped
     * updating; so for guests a stale or missing one is accepted.
     */
    public static function public_nonce_ok(): bool {
        return ! is_user_logged_in() || false !== check_ajax_referer( 'wsb_frontend', 'nonce', false );
    }

    /** Order line meta: the module whose button added the product. */
    const SOURCE_META = '_wsb_source';

    /** @var string Module adding products in this request (server-side adds). */
    public static $source = '';

    /**
     * Remember which module's button added a cart line. Kept in the shopper's
     * WooCommerce session, which adding to the cart writes anyway.
     */
    public function remember_source( $cart_key ): void {
        // phpcs:ignore WordPress.Security.NonceVerification -- a label checked against the registry.
        $source = self::$source ?: sanitize_key( wp_unslash( $_REQUEST['wsb_src'] ?? '' ) );
        if ( ! $source || ! WC()->session || ! $this->module_manager->get_registry_entry( $source ) ) {
            return;
        }
        $map = (array) WC()->session->get( 'wsb_sources', array() );
        // The shopper had already chosen this product without help.
        $item = WC()->cart ? WC()->cart->get_cart_item( $cart_key ) : array();
        if ( ! isset( $map[ $cart_key ] ) && $item && (float) $item['quantity'] > (float) ( $_REQUEST['quantity'] ?? 1 ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
            return;
        }
        $map[ $cart_key ] = $source;
        WC()->session->set( 'wsb_sources', array_slice( $map, -50, null, true ) );
    }

    /** Copy the module to the order line. */
    public function mark_order_line( $item, $cart_key ): void {
        $source = WC()->session ? ( (array) WC()->session->get( 'wsb_sources', array() ) )[ $cart_key ] ?? '' : '';
        if ( $source ) {
            $item->add_meta_data( self::SOURCE_META, $source, true );
        }
    }

    /** Cookie listing which modules each recently viewed product showed. */
    const SEEN_COOKIE = 'wsb_seen';

    /**
     * Analytics beacon: impressions and clicks reported by the browser.
     *
     * Sent once per page after load (and on interaction), so the visitor's
     * page render stays read-only and cached pages are counted too.
     * Body: events = JSON list of {m: module_id, p: product_id, t: impression|click},
     * or {m, t: visit, v: test start, h: a|b} once per visitor and A/B test.
     */
    public function handle_track(): void {
        if ( ! self::public_nonce_ok() || ! $this->module_manager->analytics_enabled() ) {
            wp_send_json_success();
        }

        // Per-IP limit, so a script cannot inflate the numbers or flood the
        // table. Over the limit the beacon is dropped quietly.
        if ( ! self::track_allowed() ) {
            wp_send_json_success();
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and validated field by field below.
        $raw    = isset( $_POST['events'] ) ? json_decode( wp_unslash( (string) $_POST['events'] ), true ) : array();
        $known  = $this->module_manager->get_registry();
        $events = array();

        foreach ( array_slice( (array) $raw, 0, 40 ) as $e ) {
            $module = sanitize_key( $e['m'] ?? '' );
            $type   = in_array( $e['t'] ?? '', array( 'impression', 'click' ), true ) ? $e['t'] : '';
            $pid    = absint( $e['p'] ?? 0 );
            if ( 'visit' === ( $e['t'] ?? '' ) && ( WSB_AB_Tests::running()[ $module ] ?? '' ) === (string) ( $e['v'] ?? '-' ) ) {
                $key            = WSB_AB_Tests::key( $module, (string) $e['v'], (string) ( $e['h'] ?? 'a' ) );
                $events[ $key ] = array( 'module' => $key, 'product_id' => 0, 'event_type' => 'visit' );
                continue;
            }
            if ( ! $type || ! isset( $known[ $module ] ) ) {
                continue;
            }
            $events[ $module . ':' . $pid . ':' . $type ] = array( 'module' => $module, 'product_id' => $pid, 'event_type' => $type );
        }

        // Only real, published products (0 = not product-specific): invented
        // IDs would each create table rows.
        $pids = array_values( array_unique( array_filter( wp_list_pluck( $events, 'product_id' ) ) ) );
        if ( $pids ) {
            global $wpdb;
            $in   = implode( ',', array_fill( 0, count( $pids ), '%d' ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.PreparedSQL
            $real = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID IN ($in) AND post_type IN ('product','product_variation') AND post_status = 'publish' LIMIT 40", $pids ) ) );
            $events = array_filter( $events, static function ( $ev ) use ( $real ) {
                return 0 === $ev['product_id'] || in_array( $ev['product_id'], $real, true );
            } );
        }

        if ( $events ) {
            WSB_DB::record_events_batch( array_values( $events ) );
        }
        wp_send_json_success();
    }

    /**
     * Cloudflare's published edge ranges (cloudflare.com/ips). Filterable
     * with wsb/cloudflare_ranges should they change.
     */
    const CLOUDFLARE_RANGES = array(
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    );

    /**
     * The visitor's IP for rate limits.
     *
     * REMOTE_ADDR, except behind Cloudflare: when the connection comes from
     * one of Cloudflare's own addresses, the visitor is in CF-Connecting-IP.
     * The header is only trusted from Cloudflare — anyone connecting to the
     * server directly could forge it. Other proxies: wsb/client_ip filter.
     */
    public static function client_ip(): string {
        $remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $ip     = $remote;
        if ( $remote && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
            $cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
            if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
                foreach ( (array) apply_filters( 'wsb/cloudflare_ranges', self::CLOUDFLARE_RANGES ) as $range ) {
                    if ( self::ip_in_range( $remote, (string) $range ) ) {
                        $ip = $cf;
                        break;
                    }
                }
            }
        }
        /** Visitor IP for rate limits (e.g. for another proxy / CDN). */
        return (string) apply_filters( 'wsb/client_ip', apply_filters( 'wsb/analytics/client_ip', $ip ) );
    }

    /** Whether an IPv4/IPv6 address is inside a CIDR range. */
    public static function ip_in_range( string $ip, string $cidr ): bool {
        if ( false === strpos( $cidr, '/' ) ) return $ip === $cidr;
        list( $net, $bits ) = explode( '/', $cidr, 2 );
        $ip_bin  = @inet_pton( $ip );  // phpcs:ignore WordPress.PHP.NoSilencedErrors
        $net_bin = @inet_pton( $net ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
        if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) return false;
        $bits  = (int) $bits;
        $bytes = intdiv( $bits, 8 );
        if ( substr( $ip_bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) return false;
        $rest = $bits % 8;
        if ( 0 === $rest ) return true;
        $mask = chr( ( 0xff << ( 8 - $rest ) ) & 0xff );
        return ( $ip_bin[ $bytes ] & $mask ) === ( $net_bin[ $bytes ] & $mask );
    }

    /**
     * Whether this visitor may send another analytics beacon: at most
     * wsb/analytics/rate_limit beacons (default 100) per 10 minutes per IP.
     * A real visitor sends one per page view plus one per first click on a
     * module. Counted in the object cache when there is a persistent one,
     * else in a short-lived transient.
     */
    public static function track_allowed(): bool {
        $limit = (int) apply_filters( 'wsb/analytics/rate_limit', 100 );
        if ( $limit <= 0 ) return true;

        $ip = self::client_ip();
        if ( '' === $ip ) return true;

        $window = 10 * MINUTE_IN_SECONDS;
        $key    = 'wsb_trk_' . md5( $ip . '|' . floor( time() / $window ) );

        if ( wp_using_ext_object_cache() ) {
            wp_cache_add( $key, 0, 'wsb', $window );
            $n = (int) wp_cache_incr( $key, 1, 'wsb' );
        } else {
            $n = (int) get_transient( $key ) + 1;
            set_transient( $key, $n, $window );
        }
        return $n <= $limit;
    }

    /**
     * Credit a conversion to every module the buyer saw on the page of a
     * product they then ordered.
     *
     * @param int|WC_Order $order Order or order ID.
     */
    public function record_conversions( $order ): void {
        if ( ! $this->module_manager->analytics_enabled() ) {
            return;
        }
        $order = $order instanceof WC_Order ? $order : wc_get_order( $order );
        if ( ! $order || $order->get_meta( '_wsb_conversions_recorded' ) ) {
            return;
        }

        // Format: "pid:i.i.i|pid:i.i" — module indexes into the registry.
        $ids  = array_keys( $this->module_manager->get_registry() );
        $seen = array();
        foreach ( explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ self::SEEN_COOKIE ] ?? '' ) ) ) as $chunk ) {
            $parts = explode( ':', $chunk, 2 );
            if ( 2 !== count( $parts ) ) {
                continue;
            }
            foreach ( explode( '.', $parts[1] ) as $idx ) {
                if ( ctype_digit( $idx ) && isset( $ids[ (int) $idx ] ) ) {
                    $seen[ absint( $parts[0] ) ][] = $ids[ (int) $idx ];
                }
            }
        }

        // Money is only added up in the store's own currency.
        $in_currency = $order->get_currency() === get_option( 'woocommerce_currency' );

        $events = array();
        foreach ( $order->get_items() as $item ) {
            $pid    = (int) $item->get_product_id();
            // What the shopper pays for the line: after discounts, with tax.
            $amount = $in_currency ? (float) $item->get_total() + (float) $item->get_total_tax() : 0.0;
            $found  = array();
            foreach ( array_unique( $seen[ $pid ] ?? array() ) as $module ) {
                $found[] = array( $module, 'conversion' );
            }
            $source = (string) $item->get_meta( self::SOURCE_META );
            if ( $source ) {
                $found[] = array( $source, 'direct' );
            }
            foreach ( $found as list( $module, $type ) ) {
                $key = $module . ':' . $pid . ':' . $type;
                if ( ! isset( $events[ $key ] ) ) {
                    $events[ $key ] = array( 'module' => $module, 'product_id' => $pid, 'event_type' => $type, 'amount' => 0.0 );
                }
                $events[ $key ]['amount'] += $amount;
            }
        }
        $events = array_merge( array_values( $events ), WSB_AB_Tests::order_events( $order, $in_currency ? (float) $order->get_total() : 0.0 ) );

        if ( $events ) {
            WSB_DB::record_events_batch( array_values( $events ) );
            $order->update_meta_data( '_wsb_conversions_recorded', 1 );
            $order->save_meta_data();
        }
    }

    /**
     * Handle the consolidated AJAX endpoint.
     */
    public function handle_dynamic_data(): void {
        if ( ! self::public_nonce_ok() ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $modules    = isset( $_POST['modules'] ) ? array_map( 'sanitize_text_field', (array) $_POST['modules'] ) : array();

        // On the cart, home… only blocks that do not depend on a product.
        if ( ! $product_id ) {
            $modules = array_values( array_intersect( $modules, array( 'free_shipping_bar' ) ) );
        }
        if ( empty( $modules ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wsb-pro' ) ) );
        }

        $product = $product_id ? wc_get_product( $product_id ) : null;
        // Only products a visitor can see (no data about drafts / private ones).
        $parent  = $product && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
        if ( $product_id && ( ! $product || ! $parent || ( 'publish' !== $parent->get_status() && ! current_user_can( 'edit_post', $parent->get_id() ) ) ) ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'wsb-pro' ) ) );
        }

        $response = array();

        foreach ( $modules as $module_id ) {
            $module_id = sanitize_key( $module_id );

            // Only serve data for modules the operator actually enabled.
            $config = $this->module_manager->config_for( $module_id, $product );
            if ( empty( $config['enabled'] ) ) {
                continue;
            }

            $module = $this->module_manager->get_module( $module_id );
            if ( $module && method_exists( $module, 'get_ajax_data' ) ) {
                $response[ $module_id ] = $module->get_ajax_data( $product, $config );
            }
        }

        wp_send_json_success( $response );
    }

    /**
     * Handle AJAX load more recommendations.
     * Returns rendered HTML cards for the next batch.
     */
    public function handle_load_more_recs(): void {
        if ( ! self::public_nonce_ok() ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ), 403 );
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $per_load   = isset( $_POST['per_load'] ) ? min( 12, max( 1, absint( $_POST['per_load'] ) ) ) : 6;

        // Cap the exclusion list: an unbounded NOT IN() is a cheap DoS vector.
        $exclude = isset( $_POST['exclude'] ) ? array_map( 'absint', (array) $_POST['exclude'] ) : array();
        $exclude = array_slice( array_values( array_unique( array_filter( $exclude ) ) ), 0, 100 );

        // Display settings come from the stored module config, never from the
        // request — the client must not be able to dictate rendered copy.
        $config   = $this->module_manager->get_config( 'personalized_recommendations' );
        $settings = isset( $config['settings'] ) && is_array( $config['settings'] ) ? $config['settings'] : array();

        $s = wp_parse_args( $settings, array(
            'source'        => 'mixed',
            'fallback'      => 'popular',
            'show_price'    => true,
            'show_rating'   => true,
            'show_sold'     => false,
            'sold_text'     => '{count} sold',
            'show_shipping' => false,
            'shipping_text' => '',
            'show_button'   => false,
            'button_text'   => __( 'Add to Cart', 'wsb-pro' ),
        ) );

        $source        = sanitize_key( $s['source'] );
        $fallback      = sanitize_key( $s['fallback'] );
        $show_price    = ! empty( $s['show_price'] );
        $show_rating   = ! empty( $s['show_rating'] );
        $show_sold     = ! empty( $s['show_sold'] );
        $sold_text     = (string) $s['sold_text'];
        $show_shipping = ! empty( $s['show_shipping'] );
        $shipping_text = (string) $s['shipping_text'];
        $show_button   = ! empty( $s['show_button'] );
        $button_text   = (string) $s['button_text'];

        if ( empty( $config['enabled'] ) ) {
            wp_send_json_error();
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error();
        }

        // Query products excluding already shown ones.
        $args = array(
            'status'     => 'publish',
            'visibility' => 'catalog', 'stock_status' => 'instock',
            'limit'      => $per_load,
            'exclude'    => $exclude,
            'orderby'    => 'popularity',
            'order'      => 'DESC',
        );

        // wc_get_products() takes term slugs, not IDs.
        $slugs = static function ( array $ids, string $tax ): array {
            $terms = $ids ? get_terms( array( 'taxonomy' => $tax, 'include' => $ids, 'fields' => 'id=>slug', 'hide_empty' => false ) ) : array();
            return is_array( $terms ) ? array_values( $terms ) : array();
        };
        if ( 'mixed' === $source || 'same_category' === $source ) {
            $cats = $slugs( $product->get_category_ids(), 'product_cat' );
            if ( $cats ) $args['category'] = $cats;
        }
        if ( 'similar_tags' === $source ) {
            $tags = $slugs( $product->get_tag_ids(), 'product_tag' );
            if ( $tags ) $args['tag'] = $tags;
        }

        $products = wc_get_products( $args );

        // Fallback if not enough.
        if ( count( $products ) < $per_load ) {
            $remaining = $per_load - count( $products );
            $all_exclude = $exclude;
            foreach ( $products as $p ) $all_exclude[] = $p->get_id();
            $fb = wc_get_products( array(
                'status'     => 'publish',
                'visibility' => 'catalog', 'stock_status' => 'instock',
                'limit'      => $remaining,
                'exclude' => $all_exclude,
                'orderby' => 'popular' === $fallback ? 'popularity' : 'date',
                'order'   => 'DESC',
            ) );
            $products = array_merge( $products, $fb );
        }

        if ( empty( $products ) ) {
            wp_send_json_success( array( 'html' => '', 'ids' => array() ) );
        }

        // Render HTML cards.
        WSB_Products::prime( array_map( static function ( $p ) { return $p->get_id(); }, $products ) );
        ob_start();
        foreach ( $products as $rec ) {
            $sold_count   = (int) $rec->get_total_sales();
            $discount_pct = WSB_Products::discount_percent( $rec );
            ?>
            <div class="wsb-recs__card" data-product-id="<?php echo esc_attr( $rec->get_id() ); ?>">
                <a href="<?php echo esc_url( $rec->get_permalink() ); ?>" class="wsb-recs__link">
                    <div class="wsb-recs__img">
                        <?php echo $rec->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
                        <?php if ( $discount_pct > 0 ) : ?>
                            <span class="wsb-recs__badge">-<?php echo $discount_pct; ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="wsb-recs__info">
                        <h4 class="wsb-recs__name"><?php echo esc_html( $rec->get_name() ); ?></h4>
                        <?php if ( $show_rating && $rec->get_review_count() > 0 ) : ?>
                            <span class="wsb-recs__rating">⭐ <?php echo esc_html( number_format( (float) $rec->get_average_rating(), 1 ) ); ?> <span class="wsb-recs__rating-count">(<?php echo $rec->get_review_count(); ?>)</span></span>
                        <?php endif; ?>
                        <?php if ( $show_price ) : ?>
                            <span class="wsb-recs__price"><?php echo $rec->get_price_html(); // phpcs:ignore ?></span>
                        <?php endif; ?>
                        <?php if ( $show_sold && $sold_count > 0 ) : ?>
                            <span class="wsb-recs__sold"><?php echo esc_html( str_replace( '{count}', number_format( $sold_count ), $sold_text ) ); ?></span>
                        <?php endif; ?>
                        <?php if ( $show_shipping && $shipping_text ) : ?>
                            <span class="wsb-recs__shipping"><?php echo esc_html( $shipping_text ); ?></span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php if ( $show_button && $rec->is_purchasable() && $rec->is_in_stock() && $rec->supports( 'ajax_add_to_cart' ) ) : ?>
                    <button class="wsb-recs__btn" data-wsb-add-to-cart="<?php echo esc_attr( $rec->get_id() ); ?>">
                        <?php echo esc_html( $button_text ); ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php
        }
        $html = ob_get_clean();

        $new_ids = array_map( function( $p ) { return $p->get_id(); }, $products );

        wp_send_json_success( array(
            'html' => $html,
            'ids'  => $new_ids,
        ) );
    }
}
