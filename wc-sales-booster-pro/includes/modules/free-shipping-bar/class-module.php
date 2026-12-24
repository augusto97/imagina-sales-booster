<?php
/**
 * Free Shipping Bar Module
 *
 * Progress bar showing how close the customer is to free shipping.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Free_Shipping_Bar {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'threshold'       => 0,
            'message_empty'   => __( 'FREE shipping on orders over {threshold}', 'wsb-pro' ),
            'message_before'  => __( 'Add {remaining} more for FREE shipping', 'wsb-pro' ),
            'message_after'   => __( 'You have FREE shipping', 'wsb-pro' ),
            'show_icon'       => true,
            'icon'            => 'truck',
            'show_marker'     => true,
            'show_amounts'    => false,
            'size'            => 'medium',
            'width'           => 'full',
            'margin_top'      => 12,
            'margin_bottom'   => 12,
            'show_in_cart'     => true,
            'show_in_checkout' => true,
            'show_in_popup'    => true,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => '#FFFFFF',
            'bar_bg'        => '#E5E7EB',
            'bar_fill'      => WSB_UI::accent(),
            'bar_complete'  => '#0B7A4B',
            'text_color'    => '#111827',
            'border_color'  => '#E5E7EB',
            'bar_height'    => 6,
            'border_radius' => WSB_UI::radius(),
            'padding'       => '14px 16px',
        ) );

        $state = self::compute( $s );
        if ( ! $state ) return;

        $classes = array( 'wsb-fsb', 'wsb-fsb--' . sanitize_html_class( $d['style'] ), 'wsb-fsb--size-' . sanitize_html_class( $s['size'] ) );
        if ( $state['is_met'] ) $classes[] = 'wsb-fsb--complete';
        if ( 'full' !== $s['width'] ) $classes[] = 'wsb-fsb--fit';

        $css = WSB_UI::vars( 'wsb-fsb', array(
            'bg'       => $d['bg_color'],
            'bar-bg'   => $d['bar_bg'],
            'bar-fill' => $d['bar_fill'],
            'done'     => $d['bar_complete'],
            'text'     => $d['text_color'],
            'border'   => $d['border_color'],
        ) ) . sprintf(
            '--wsb-fsb-bar-h:%dpx;--wsb-fsb-radius:%dpx;--wsb-fsb-p:%s;padding:%s;margin-top:%dpx;margin-bottom:%dpx;',
            max( 2, absint( $d['bar_height'] ) ), absint( $d['border_radius'] ), number_format( $state['progress'] / 100, 3, '.', '' ),
            preg_match( '/^(\d+(px)?\s*){1,4}$/', trim( (string) $d['padding'] ) ) ? trim( $d['padding'] ) : '14px 16px',
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );
        $icon = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'], 'wsb-fsb__ico', 20 ) ?: WSB_UI::icon( 'truck', 'wsb-fsb__ico', 20 ) ) : '';

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="free_shipping_bar"
             data-wsb-fsb
             data-wsb-product="<?php echo esc_attr( $product ? $product->get_id() : 0 ); ?>"
             data-wsb-fsb-total="<?php echo esc_attr( $state['total'] ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <div class="wsb-fsb__header">
                <?php if ( $icon ) : ?>
                <span class="wsb-fsb__icon" aria-hidden="true"><?php echo $icon . WSB_UI::icon( 'check-circle', 'wsb-fsb__done', 20 ); // phpcs:ignore -- static markup. ?></span>
                <?php endif; ?>
                <span class="wsb-fsb__message" data-wsb-fsb-message aria-live="polite"><?php echo wp_kses_post( $state['message'] ); ?></span>
            </div>

            <div class="wsb-fsb__track" role="progressbar" aria-label="<?php esc_attr_e( 'Progress towards free shipping', 'wsb-pro' ); ?>" aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?php echo esc_attr( (int) $state['progress'] ); ?>" data-wsb-fsb-track>
                <span class="wsb-fsb__rail"><span class="wsb-fsb__fill"></span></span>
                <?php if ( $s['show_marker'] ) : ?><span class="wsb-fsb__marker"></span><?php endif; ?>
            </div>
            <?php if ( $s['show_amounts'] ) : ?>
            <div class="wsb-fsb__amounts"><span data-wsb-fsb-total-text><?php echo esc_html( $state['total_text'] ); ?></span><span><?php echo esc_html( $state['threshold_text'] ); ?></span></div>
            <?php endif; ?>
        </div>
        <?php
    }

    /** A free-shipping threshold exists for this shopper. */
    public function has_content( $product, array $config ): bool {
        return null !== self::compute( $this->settings( $config ) );
    }

    /** Live state for the AJAX refresh after the cart changes on the page. */
    public function get_ajax_data( $product, array $config = array() ): array {
        $state = self::compute( $this->settings( $config ) );
        if ( ! $state ) {
            return array( 'hidden' => true );
        }
        $state['message'] = wp_kses_post( $state['message'] );
        return $state;
    }

    public function is_critical(): bool { return false; }

    /**
     * Invalidate the detected threshold when shipping settings change.
     */
    public static function register_hooks(): void {
        $flush = static function () {
            delete_transient( 'wsb_fsb_thresholds' );
            delete_transient( 'wsb_gb_free_shipping' ); // Guarantee Box {free_shipping_min}
        };
        add_action( 'woocommerce_shipping_zone_method_added', $flush );
        add_action( 'woocommerce_shipping_zone_method_deleted', $flush );
        add_action( 'woocommerce_shipping_zone_method_status_toggled', $flush );
        add_action( 'woocommerce_delete_shipping_zone', $flush );
        add_action( 'woocommerce_update_options_shipping', $flush );
        add_action( 'updated_option', static function ( $option ) use ( $flush ) {
            if ( 0 === strpos( $option, 'woocommerce_free_shipping_' ) ) {
                $flush();
            }
        } );
    }

    /**
     * Everything the bar shows, computed the way WooCommerce's Free Shipping
     * method decides eligibility — so the bar never promises free shipping
     * that checkout then refuses.
     *
     * @return array|null Null when there is no threshold (nothing to show).
     */
    public static function compute( array $s ): ?array {
        $rule = self::resolve_rule( $s );
        if ( ! $rule || $rule['amount'] <= 0 ) {
            return null;
        }

        $threshold = (float) $rule['amount'];
        /** Cart amount that counts (the admin preview supplies a sample). */
        $total     = (float) apply_filters( 'wsb/free_shipping_bar/total', self::qualifying_total( $rule['ignore_discounts'] ), $threshold );
        $remaining = max( 0, $threshold - $total );
        $is_met    = $remaining <= 0;
        $progress  = round( min( 100, max( 0, $total / $threshold * 100 ) ), 1 );

        $money = static function ( float $n ) {
            return html_entity_decode( wp_strip_all_tags( wc_price( $n ) ), ENT_QUOTES, 'UTF-8' );
        };
        // Nothing in the cart yet: state the offer instead of "add … more".
        $template = $is_met ? $s['message_after'] : ( $total <= 0 && '' !== trim( (string) ( $s['message_empty'] ?? '' ) ) ? $s['message_empty'] : $s['message_before'] );
        $message  = strtr( (string) $template, array(
            '{remaining}' => '<strong>' . esc_html( $money( $remaining ) ) . '</strong>',
            '{threshold}' => '<strong>' . esc_html( $money( $threshold ) ) . '</strong>',
        ) );

        return array(
            'threshold' => $threshold,
            'total'     => $total,
            'remaining' => $remaining,
            'progress'  => $progress,
            'is_met'    => $is_met,
            'message'   => $message,
            'total_text'     => $money( $total ),
            'threshold_text' => $money( $threshold ),
        );
    }

    /**
     * Threshold + whether coupons count, from the manual setting or from the
     * Free Shipping method of the shopper's shipping zone.
     *
     * @return array|null { amount: float, ignore_discounts: bool }
     */
    private static function resolve_rule( array $s ): ?array {
        $manual = floatval( $s['threshold'] ?? 0 );
        if ( $manual > 0 ) {
            return array( 'amount' => $manual, 'ignore_discounts' => false );
        }
        if ( ! function_exists( 'WC' ) || ! class_exists( 'WC_Shipping_Zones' ) ) {
            return null;
        }

        // Per-zone rules, detected once and cached (cleared when shipping
        // settings change — see register_hooks()).
        $rules = get_transient( 'wsb_fsb_thresholds' );
        if ( ! is_array( $rules ) ) {
            $rules = self::detect_rules();
            set_transient( 'wsb_fsb_thresholds', $rules, DAY_IN_SECONDS );
        }
        if ( empty( $rules['zones'] ) ) {
            return null;
        }

        // The shopper's zone, when their address is known (WooCommerce
        // geolocation or a previous checkout); otherwise the lowest threshold.
        require_once WSB_PLUGIN_DIR . 'includes/modules/guarantee-box/class-module.php';
        $zone_id = WSB_Module_Guarantee_Box::shopper_zone_id();

        if ( null !== $zone_id ) {
            // A zone without free shipping: nothing to promise.
            return $rules['zones'][ $zone_id ] ?? null;
        }
        return $rules['lowest'];
    }

    /**
     * @return array{zones: array<int,array>, lowest: ?array}
     */
    private static function detect_rules(): array {
        $zones = WC_Shipping_Zones::get_zones();
        $zones[] = array( 'id' => 0, 'shipping_methods' => WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods() );

        $out    = array( 'zones' => array(), 'lowest' => null );
        foreach ( $zones as $z ) {
            $zone_id = (int) ( $z['id'] ?? $z['zone_id'] ?? 0 );
            foreach ( ( $z['shipping_methods'] ?? array() ) as $m ) {
                if ( 'free_shipping' !== $m->id || 'yes' !== $m->enabled ) continue;
                if ( ! in_array( $m->get_option( 'requires', '' ), array( 'min_amount', 'either', 'both' ), true ) ) continue;
                $amount = floatval( $m->get_option( 'min_amount', 0 ) );
                if ( $amount <= 0 ) continue;

                $rule = array( 'amount' => $amount, 'ignore_discounts' => 'yes' === $m->get_option( 'ignore_discounts', 'no' ) );
                if ( ! isset( $out['zones'][ $zone_id ] ) || $amount < $out['zones'][ $zone_id ]['amount'] ) {
                    $out['zones'][ $zone_id ] = $rule;
                }
                if ( ! $out['lowest'] || $amount < $out['lowest']['amount'] ) {
                    $out['lowest'] = $rule;
                }
            }
        }
        return $out;
    }

    /**
     * Cart amount compared against the threshold, as WC_Shipping_Free_Shipping
     * does: displayed subtotal, minus coupon discounts unless the method is set
     * to ignore them.
     */
    private static function qualifying_total( bool $ignore_discounts ): float {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            return 0.0;
        }
        $cart  = WC()->cart;
        $total = (float) $cart->get_displayed_subtotal();
        if ( ! $ignore_discounts ) {
            $total -= (float) $cart->get_discount_total();
            if ( $cart->display_prices_including_tax() ) {
                $total -= (float) $cart->get_discount_tax();
            }
        }
        return max( 0.0, round( $total, wc_get_price_decimals() ) );
    }
}
