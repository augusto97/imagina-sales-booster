<?php
/**
 * Clip Coupon Module
 *
 * A coupon ticket on the product page that is applied with one click.
 * Uses native WooCommerce coupons marked with _wsb_clip_coupon = yes.
 *
 * Flow (no page reload):
 *  - Clicking clips the coupon: it is remembered in the shopper's WooCommerce
 *    session and applied to the cart right away when the cart qualifies.
 *  - With an empty cart, or a minimum spend not met yet, it stays clipped and
 *    is applied automatically as soon as the cart qualifies (product added,
 *    quantity changed, cart/checkout opened).
 *  - Removing the coupon from the cart un-clips it; ordering marks it used.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Clip_Coupon {

    const MODULE_ID = 'clip_coupon';

    /** WooCommerce session key: clipped codes => coupon ID. */
    const SESSION_KEY = 'wsb_clipped_coupons';

    /**
     * Endpoints and cart hooks. Registered on every request (cheap: each
     * callback returns at once when the shopper has clipped nothing).
     */
    public static function register_hooks(): void {
        add_action( 'wp_ajax_wsb_clip_coupon', array( __CLASS__, 'ajax_clip' ) );
        add_action( 'wp_ajax_nopriv_wsb_clip_coupon', array( __CLASS__, 'ajax_clip' ) );
        add_action( 'wp_ajax_wsb_clip_coupon_state', array( __CLASS__, 'ajax_state' ) );
        add_action( 'wp_ajax_nopriv_wsb_clip_coupon_state', array( __CLASS__, 'ajax_state' ) );

        // Apply clipped coupons once the cart qualifies.
        add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'apply_pending' ), 20, 0 );
        add_action( 'woocommerce_after_cart_item_quantity_update', array( __CLASS__, 'apply_pending' ), 20, 0 );
        add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'apply_pending' ), 5, 0 );

        add_action( 'woocommerce_removed_coupon', array( __CLASS__, 'maybe_unclip' ) );
        add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'mark_used' ), 20, 1 );
        add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'mark_used' ), 20, 1 );
    }

    /* ── Endpoints ─────────────────────────────────────────── */

    /**
     * Clip a coupon. Responds with the new state so the block updates in place.
     */
    public static function ajax_clip(): void {
        // Guests: no nonce required (it goes stale on page-cached pages and
        // the action then failed; WooCommerce's own add-to-cart works the same way).
        if ( is_user_logged_in() && ! check_ajax_referer( 'wsb_clip_coupon', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ), 403 );
        }

        $code   = isset( $_POST['coupon_code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['coupon_code'] ) ) : '';
        $coupon = $code ? new WC_Coupon( $code ) : null;

        // Only coupons the store marked as clippable — this endpoint must not
        // become a way to probe or apply arbitrary codes.
        if ( ! $coupon || ! $coupon->get_id() || 'yes' !== $coupon->get_meta( '_wsb_clip_coupon' ) || ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
            wp_send_json_error( array( 'state' => 'error' ) );
        }
        if ( self::is_exhausted( $coupon ) ) {
            wp_send_json_error( array( 'state' => 'exhausted' ) );
        }

        // Guests have no session cookie until their cart has items; without
        // one the clip would be forgotten on the next page.
        if ( ! WC()->session->has_session() ) {
            WC()->session->set_customer_session_cookie( true );
        }

        $clipped = self::get_clipped();
        if ( ! isset( $clipped[ $coupon->get_code() ] ) ) {
            $clipped[ $coupon->get_code() ] = $coupon->get_id();
            WC()->session->set( self::SESSION_KEY, $clipped );

            // Record the clip for the analytics dashboard (once per shopper).
            WSB_DB::clip_coupon( $coupon->get_id(), (string) WC()->session->get_customer_id(), get_current_user_id() );
        }

        if ( ! WC()->cart->is_empty() ) {
            self::try_apply( $coupon );
        }

        wp_send_json_success( self::describe_state( $coupon ) );
    }

    /**
     * Current state of the given codes (after the cart changes on the page).
     */
    public static function ajax_state(): void {
        // Guests: no nonce required (it goes stale on page-cached pages and
        // the action then failed; WooCommerce's own add-to-cart works the same way).
        if ( is_user_logged_in() && ! check_ajax_referer( 'wsb_clip_coupon', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ), 403 );
        }
        $codes = isset( $_POST['codes'] ) ? array_map( 'wc_format_coupon_code', (array) wp_unslash( $_POST['codes'] ) ) : array();
        $out   = array();
        foreach ( array_slice( array_filter( $codes ), 0, 5 ) as $code ) {
            $coupon = new WC_Coupon( $code );
            if ( $coupon->get_id() && 'yes' === $coupon->get_meta( '_wsb_clip_coupon' ) ) {
                $out[ $coupon->get_code() ] = self::describe_state( $coupon );
            }
        }
        wp_send_json_success( $out );
    }

    /* ── Cart integration ──────────────────────────────────── */

    /**
     * Apply every clipped coupon the cart now qualifies for.
     */
    public static function apply_pending(): void {
        if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart || WC()->cart->is_empty() ) {
            return;
        }
        foreach ( self::get_clipped() as $code => $coupon_id ) {
            if ( WC()->cart->has_discount( $code ) ) {
                continue;
            }
            $coupon = new WC_Coupon( $code );
            if ( $coupon->get_id() ) {
                self::try_apply( $coupon );
            }
        }
    }

    /**
     * Apply a coupon only if WooCommerce considers it valid for the cart, and
     * without adding WooCommerce's own notices — the block shows the outcome.
     *
     * @return true|WP_Error
     */
    private static function try_apply( WC_Coupon $coupon ) {
        $cart = WC()->cart;
        if ( $cart->has_discount( $coupon->get_code() ) ) {
            return true;
        }

        $valid = ( new WC_Discounts( $cart ) )->is_coupon_valid( $coupon );
        if ( is_wp_error( $valid ) ) {
            return $valid;
        }

        $notices = WC()->session->get( 'wc_notices', array() );
        $cart->apply_coupon( $coupon->get_code() );
        WC()->session->set( 'wc_notices', $notices );

        return $cart->has_discount( $coupon->get_code() ) ? true : new WP_Error( 'wsb_not_applied' );
    }

    /**
     * The shopper removed the coupon from the cart: forget the clip too, so it
     * is not silently re-applied. Removals WooCommerce makes on its own (an
     * invalid coupon) keep the clip so it returns once the cart qualifies.
     *
     * @param string $code Coupon code.
     */
    public static function maybe_unclip( $code ): void {
        if ( ! WC()->session ) {
            return;
        }
        // phpcs:disable WordPress.Security.NonceVerification -- read-only detection of WooCommerce's own removal requests.
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
        $user = isset( $_GET['remove_coupon'] )
            || ( isset( $_GET['wc-ajax'] ) && 'remove_coupon' === $_GET['wc-ajax'] )
            || false !== strpos( $uri, 'remove-coupon' );
        // phpcs:enable
        if ( ! $user ) {
            return;
        }
        $clipped = self::get_clipped();
        $code    = wc_format_coupon_code( $code );
        if ( isset( $clipped[ $code ] ) ) {
            unset( $clipped[ $code ] );
            WC()->session->set( self::SESSION_KEY, $clipped );
        }
    }

    /**
     * An order used a clipped coupon: mark the clip as used for the dashboard.
     *
     * @param int|WC_Order $order Order or order ID.
     */
    public static function mark_used( $order ): void {
        global $wpdb;
        $order = $order instanceof WC_Order ? $order : wc_get_order( $order );
        if ( ! $order || ! WC()->session ) {
            return;
        }
        $clipped = self::get_clipped();
        if ( ! $clipped ) {
            return;
        }
        $session_id = (string) WC()->session->get_customer_id();
        foreach ( $order->get_coupon_codes() as $code ) {
            $code = wc_format_coupon_code( $code );
            if ( empty( $clipped[ $code ] ) ) {
                continue;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$wpdb->prefix}wsb_coupon_clips SET used = 1 WHERE coupon_id = %d AND session_id = %s AND used = 0 LIMIT 1",
                (int) $clipped[ $code ],
                $session_id
            ) );
            unset( $clipped[ $code ] );
        }
        WC()->session->set( self::SESSION_KEY, $clipped );
    }

    /* ── State ─────────────────────────────────────────────── */

    /**
     * @return array<string,int> Clipped code => coupon ID.
     */
    private static function get_clipped(): array {
        if ( ! function_exists( 'WC' ) || ! WC()->session ) {
            return array();
        }
        $clipped = WC()->session->get( self::SESSION_KEY, array() );
        return is_array( $clipped ) ? $clipped : array();
    }

    private static function is_exhausted( WC_Coupon $coupon ): bool {
        return $coupon->get_usage_limit() > 0 && $coupon->get_usage_count() >= $coupon->get_usage_limit();
    }

    /**
     * available | applied | pending (clipped, waiting for the cart to
     * qualify) | exhausted — plus, while pending, how much more to spend.
     */
    private static function describe_state( WC_Coupon $coupon ): array {
        if ( self::is_exhausted( $coupon ) ) {
            return array( 'state' => 'exhausted' );
        }
        $code = $coupon->get_code();
        if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->has_discount( $code ) ) {
            return array( 'state' => 'applied' );
        }
        if ( ! isset( self::get_clipped()[ $code ] ) ) {
            return array( 'state' => 'available' );
        }

        $out = array( 'state' => 'pending', 'remaining' => '' );
        $min = (float) $coupon->get_minimum_amount();
        if ( $min > 0 && WC()->cart ) {
            $subtotal  = (float) WC()->cart->get_subtotal() + ( WC()->cart->display_prices_including_tax() ? (float) WC()->cart->get_subtotal_tax() : 0 );
            $remaining = $min - $subtotal;
            if ( $remaining > 0 ) {
                $out['remaining'] = html_entity_decode( wp_strip_all_tags( wc_price( $remaining ) ), ENT_QUOTES, 'UTF-8' );
            }
        }
        return $out;
    }

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'text_available'  => __( 'Save {amount} with this coupon', 'wsb-pro' ),
            'text_applied'    => __( 'Coupon applied!', 'wsb-pro' ),
            'text_error'      => __( 'Could not apply coupon', 'wsb-pro' ),
            'text_pending'    => __( 'It will be applied when you buy this product', 'wsb-pro' ),
            'text_min'        => __( 'Add {amount} more to use it', 'wsb-pro' ),
            'text_exhausted'  => __( 'Coupon exhausted', 'wsb-pro' ),
            'badge_label'     => __( 'Coupon', 'wsb-pro' ),
            'clip_label'      => __( 'Apply', 'wsb-pro' ),
            'badge_applied'   => __( 'Applied', 'wsb-pro' ),
            'badge_pending'   => __( 'Saved', 'wsb-pro' ),
            'show_details'    => true,
            'width'           => 'full',
            'margin_top'      => 12,
            'margin_bottom'   => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'default',
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#CFE3D8',
            'text_color'    => '#111827',
            'check_color'   => '#0B7A4B',
            'border_radius' => WSB_UI::radius(),
        ) );

        $coupons = $this->get_clip_coupons( $product );

        /**
         * Filter the clippable coupons shown for this product.
         *
         * @param array      $coupons Each entry: coupon, savings, applied.
         * @param WC_Product $product Product being rendered.
         */
        $coupons = apply_filters( 'wsb/clip_coupon/coupons', $coupons, $product );
        if ( empty( $coupons ) ) return;

        $style  = isset( self::LOOKS[ $d['style'] ] ) || 'minimal' === $d['style'] ? $d['style'] : 'default';
        $colors = self::LOOKS[ $style ] ?? array( 'bg' => $d['bg_color'], 'border' => $d['border_color'], 'text' => $d['text_color'], 'accent' => $d['check_color'] );
        $accent = sanitize_hex_color( (string) $colors['accent'] ) ?: '#0B7A4B';
        $css    = WSB_UI::vars( 'wsb-cc', array( 'accent' => $accent, 'on-accent' => WSB_UI::on( $accent ) ) + $colors )
            . sprintf( '--wsb-cc-radius:%dpx;', absint( $d['border_radius'] ) );
        $margins = array( absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) );

        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce    = wp_create_nonce( 'wsb_clip_coupon' );

        $last = count( $coupons ) - 1;
        foreach ( array_values( $coupons ) as $i => $cd ) :
            $coupon = $cd['coupon'];
            $code   = $coupon->get_code();
            $amount = $cd['savings'];
            $state  = $cd['state'] ?? ( ! empty( $cd['applied'] ) ? array( 'state' => 'applied' ) : array( 'state' => 'available' ) );
            $text   = str_replace( '{amount}', $amount, $s['text_available'] );
            $done   = in_array( $state['state'], array( 'applied', 'pending' ), true );

            switch ( $state['state'] ) {
                case 'applied':
                    $shown = $s['text_applied'];
                    break;
                case 'pending':
                    $shown = ! empty( $state['remaining'] ) ? str_replace( '{amount}', $state['remaining'], $s['text_min'] ) : $s['text_pending'];
                    break;
                case 'exhausted':
                    $shown = $s['text_exhausted'];
                    break;
                default:
                    $shown = $text;
            }
            // Long amounts ("S/ 1,250.00") step down to fit the stub.
            $len     = mb_strlen( $amount );
            $details = $s['show_details'] ? $this->details( $coupon ) : array();
            $allowed = $cd['variations'] ?? null;
            $button  = array( 'available' => $s['clip_label'], 'pending' => $s['badge_pending'], 'applied' => $s['badge_applied'] )[ $state['state'] ] ?? '';
            // Coupons come one under another, close together.
            $margin  = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;', $i ? 8 : $margins[0], $i === $last ? $margins[1] : 0 );
            $classes = 'wsb-cc wsb-cc--' . $style
                . ( 'auto' === $s['width'] ? ' wsb-cc--fit' : '' )
                . ( $done ? ' wsb-cc--clipped' : '' )
                . ( 'pending' === $state['state'] ? ' wsb-cc--pending' : '' )
                . ( 'exhausted' === $state['state'] ? ' wsb-cc--exhausted' : '' );
        ?>
            <div class="<?php echo esc_attr( $classes ); ?>"
                 data-wsb-module="clip_coupon"
                 data-wsb-cc
                 data-code="<?php echo esc_attr( $code ); ?>"
                 data-ajax="<?php echo esc_attr( $ajax_url ); ?>"
                 data-nonce="<?php echo esc_attr( $nonce ); ?>"
                 data-text-clip="<?php echo esc_attr( $text ); ?>"
                 data-text-done="<?php echo esc_attr( $s['text_applied'] ); ?>"
                 data-text-error="<?php echo esc_attr( $s['text_error'] ); ?>"
                 data-text-pending="<?php echo esc_attr( $s['text_pending'] ); ?>"
                 data-text-min="<?php echo esc_attr( $s['text_min'] ); ?>"
                 data-text-exhausted="<?php echo esc_attr( $s['text_exhausted'] ); ?>"
                 data-state="<?php echo esc_attr( $state['state'] ); ?>"
                 data-badge-done="<?php echo esc_attr( $s['badge_applied'] ); ?>"
                 data-badge-pending="<?php echo esc_attr( $s['badge_pending'] ); ?>"
                 data-clip-label="<?php echo esc_attr( $s['clip_label'] ); ?>"
                 <?php if ( is_array( $allowed ) ) : ?>data-variations="<?php echo esc_attr( wp_json_encode( array_values( $allowed ) ) ); ?>"<?php endif; ?>
                 role="group"
                 aria-label="<?php echo esc_attr( $text ); ?>"
                 style="<?php echo esc_attr( $css . $margin ); ?>">

                <span class="wsb-cc__stub" aria-hidden="true">
                    <span class="wsb-cc__amount<?php echo $len > 8 ? ' wsb-cc__amount--xs' : ( $len > 5 ? ' wsb-cc__amount--s' : '' ); ?>"><?php echo esc_html( $amount ); ?></span>
                    <?php if ( '' !== trim( (string) $s['badge_label'] ) ) : ?>
                    <span class="wsb-cc__kind"><?php echo esc_html( $s['badge_label'] ); ?></span>
                    <?php endif; ?>
                    <?php echo WSB_UI::icon( 'ticket', 'wsb-cc__ticket', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                </span>
                <span class="wsb-cc__body">
                    <span class="wsb-cc__text" data-wsb-cc-text aria-live="polite"><?php echo esc_html( $shown ); ?></span>
                    <?php if ( $details ) : ?>
                    <span class="wsb-cc__details"><span><?php echo implode( '</span> <span>', array_map( 'esc_html', $details ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span>
                    <?php endif; ?>
                </span>
                <button type="button" class="wsb-cc__btn" data-wsb-cc-btn<?php echo 'available' === $state['state'] ? '' : ' aria-disabled="true"'; ?>>
                    <?php echo WSB_UI::icon( 'check', 'wsb-cc__tick', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <span data-wsb-cc-btn-text><?php echo esc_html( $button ); ?></span>
                </button>
            </div>
        <?php endforeach;
    }

    /** Marketplace looks: their own colours on the same ticket. */
    const LOOKS = array(
        'amazon'       => array( 'bg' => '#FFFFFF', 'border' => '#9CCBBE', 'text' => '#0F1111', 'accent' => '#067D62' ),
        'temu'         => array( 'bg' => '#FFF6EE', 'border' => '#FFC79A', 'text' => '#222222', 'accent' => '#C64B00' ),
        'aliexpress'   => array( 'bg' => '#FFF5F2', 'border' => '#FFBDAD', 'text' => '#191919', 'accent' => '#D32600' ),
        'mercadolibre' => array( 'bg' => '#FFFFFF', 'border' => '#BFD6F7', 'text' => '#333333', 'accent' => '#2968C8' ),
    );

    /** Conditions worth knowing before clipping: minimum spend and expiry. */
    private function details( WC_Coupon $coupon ): array {
        $out = array();
        $min = (float) $coupon->get_minimum_amount();
        if ( $min > 0 ) {
            /* translators: %s: amount */
            $out[] = sprintf( __( 'Minimum %s', 'wsb-pro' ), html_entity_decode( wp_strip_all_tags( wc_price( $min ) ), ENT_QUOTES, 'UTF-8' ) );
        }
        $expiry = $coupon->get_date_expires();
        if ( $expiry ) {
            /* translators: %s: date */
            $out[] = sprintf( __( 'Until %s', 'wsb-pro' ), wp_date( 'j M', $expiry->getTimestamp() ) );
        }
        return $out;
    }

    /** Cheap: the store has clippable coupons at all (cached ID list). */
    public function has_content( $product, array $config ): bool {
        if ( has_filter( 'wsb/clip_coupon/coupons' ) ) return true;
        $ids = get_transient( 'wsb_clip_coupon_ids' );
        return ! is_array( $ids ) || ! empty( $ids );
    }

    public function get_ajax_data( $product ) {
        return array();
    }

    public function is_critical() {
        return true;
    }

    private function get_clip_coupons( $product ) {
        // The set of clippable coupons changes only when an operator edits a
        // coupon, so the ID lookup (a meta_query costing several joins) is
        // cached; per-product validity is still evaluated on every request.
        $ids = get_transient( 'wsb_clip_coupon_ids' );

        if ( ! is_array( $ids ) ) {
            $ids = get_posts( array(
                'post_type'      => 'shop_coupon',
                'post_status'    => 'publish',
                // Fetch all clippable coupons (bounded); at most 3 valid ones
                // are shown per product below. Limiting here, before the
                // per-product checks, hid category-specific coupons.
                'posts_per_page' => 20,
                'no_found_rows'  => true,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => '_wsb_clip_coupon', 'value' => 'yes' ),
                ),
            ) );
            set_transient( 'wsb_clip_coupon_ids', $ids, HOUR_IN_SECONDS );
        }

        if ( empty( $ids ) ) {
            return array();
        }

        // All coupon posts + meta in two queries instead of two per coupon.
        _prime_post_caches( array_map( 'absint', $ids ), false, true );

        $result = array();
        foreach ( $ids as $coupon_id ) {
            $coupon = new WC_Coupon( $coupon_id );
            if ( ! $coupon->get_id() ) continue;
            if ( ! $this->is_valid_for_product( $coupon, $product ) ) continue;
            $variations = $this->valid_variations( $coupon, $product );
            if ( array() === $variations ) continue;

            if ( count( $result ) >= 3 ) break;

            $state    = self::describe_state( $coupon );
            $result[] = array(
                'coupon'  => $coupon,
                'savings' => $this->format_savings( $coupon, $product ),
                'state'   => $state,
                'applied' => 'applied' === $state['state'],
                // Variation IDs it works on, or null = all of them.
                'variations' => $variations,
            );
        }
        return $result;
    }

    /**
     * Whether the coupon can discount this product: product and category
     * restrictions, sale-item exclusion and expiry. A coupon whose usage
     * limit is reached is still shown, in its "exhausted" state.
     */
    private function is_valid_for_product( $coupon, $product ) {
        // A coupon may be limited to some variations of a product (which ones
        // can use it: valid_variations()).
        $variable = $product->is_type( 'variable' );
        $ids      = array_filter( array( $product->get_id(), $product->get_parent_id() ) );
        $cats = wc_get_product_cat_ids( $product->get_parent_id() ?: $product->get_id() );

        $only = $coupon->get_product_ids();
        if ( $only && ! array_intersect( $variable ? array_merge( $ids, $product->get_children() ) : $ids, $only ) ) return false;
        if ( array_intersect( $ids, $coupon->get_excluded_product_ids() ) ) return false;

        $only_cats = $coupon->get_product_categories();
        if ( $only_cats && ! array_intersect( $cats, $only_cats ) ) return false;
        if ( array_intersect( $cats, $coupon->get_excluded_product_categories() ) ) return false;

        if ( ! $variable && $coupon->get_exclude_sale_items() && $product->is_on_sale() ) return false;

        $expiry = $coupon->get_date_expires();
        if ( $expiry && $expiry->getTimestamp() < time() ) return false;

        return true;
    }

    /**
     * Variations of the product this coupon can discount: null when it makes
     * no difference (all of them), or their IDs — the ticket then follows the
     * chosen variation.
     *
     * @return int[]|null
     */
    private function valid_variations( WC_Coupon $coupon, $product ): ?array {
        if ( ! $product->is_type( 'variable' ) ) return null;
        $children = array_map( 'intval', $product->get_children() );
        $only     = array_map( 'intval', $coupon->get_product_ids() );
        $not      = array_map( 'intval', $coupon->get_excluded_product_ids() );
        $no_sale  = $coupon->get_exclude_sale_items() && $product->is_on_sale();

        $ok = array_filter( $children, static function ( $id ) use ( $only, $not, $no_sale, $product ) {
            if ( $only && ! in_array( $id, $only, true ) && ! in_array( $product->get_id(), $only, true ) ) return false;
            if ( in_array( $id, $not, true ) ) return false;
            if ( ! $no_sale ) return true;
            $v = wc_get_product( $id );
            return $v && ! $v->is_on_sale();
        } );
        return count( $ok ) === count( $children ) ? null : array_values( $ok );
    }

    private function format_savings( $coupon, $product ) {
        $type = $coupon->get_discount_type();
        $amount = $coupon->get_amount();
        if ( 'percent' === $type ) return wc_format_localized_decimal( (float) $amount ) . '%';
        return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
    }

}
