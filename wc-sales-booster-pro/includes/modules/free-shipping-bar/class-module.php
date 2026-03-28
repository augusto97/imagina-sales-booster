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

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'threshold'       => 0,
            'message_before'  => __( 'Add {remaining} more for <strong>FREE shipping</strong>!', 'wsb-pro' ),
            'message_after'   => __( '🎉 You qualify for FREE shipping!', 'wsb-pro' ),
            'show_icon'       => true,
            'icon'            => 'truck',
            'size'            => 'medium',
            'width'           => 'auto',
            'margin_top'      => 10,
            'margin_bottom'   => 10,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => '#F0FDF4',
            'bar_bg'        => '#E5E7EB',
            'bar_fill'      => '#10B981',
            'bar_complete'  => '#059669',
            'text_color'    => '#1E293B',
            'border_color'  => '#D1FAE5',
            'bar_height'    => '8',
            'border_radius' => '8',
            'padding'       => '12px 14px',
        ) );

        $threshold = $this->resolve_threshold( $s );
        if ( $threshold <= 0 ) return;

        $cart_total = $this->get_cart_total();
        $remaining  = max( 0, $threshold - $cart_total );
        $progress   = min( 100, ( $cart_total / $threshold ) * 100 );
        $is_met     = $remaining <= 0;

        $formatted_remaining = function_exists( 'wc_price' ) ? wp_strip_all_tags( wc_price( $remaining ) ) : '$' . number_format( $remaining, 2 );
        $message = $is_met ? $s['message_after'] : str_replace( '{remaining}', '<strong>' . $formatted_remaining . '</strong>', $s['message_before'] );

        $icons = array( 'truck' => '🚚', 'gift' => '🎁', 'star' => '⭐', 'check' => '✅' );
        $icon  = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '🚚' ) : '';

        $style_class = 'wsb-fsb--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-fsb--size-' . sanitize_html_class( $s['size'] );
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );
        $bar_color   = $is_met ? $d['bar_complete'] : $d['bar_fill'];

        $css = sprintf(
            '--wsb-fsb-bg:%s;--wsb-fsb-bar-bg:%s;--wsb-fsb-bar-fill:%s;--wsb-fsb-text:%s;--wsb-fsb-border:%s;--wsb-fsb-bar-h:%spx;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ), esc_attr( $d['bar_bg'] ),
            esc_attr( $bar_color ), esc_attr( $d['text_color'] ),
            esc_attr( $d['border_color'] ), absint( $d['bar_height'] ),
            absint( $d['border_radius'] ), esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-fsb <?php echo esc_attr( trim( "$style_class $size_class" ) ); ?><?php echo $is_met ? ' wsb-fsb--complete' : ''; ?>"
             data-wsb-module="free_shipping_bar"
             data-threshold="<?php echo esc_attr( $threshold ); ?>"
             style="<?php echo $css; ?>">

            <div class="wsb-fsb__header">
                <?php if ( ! empty( $icon ) ) : ?>
                <span class="wsb-fsb__icon"><?php echo $icon; ?></span>
                <?php endif; ?>
                <span class="wsb-fsb__message" data-wsb-fsb-message><?php echo wp_kses_post( $message ); ?></span>
            </div>

            <div class="wsb-fsb__track">
                <div class="wsb-fsb__fill" data-wsb-fsb-fill
                     style="width:<?php echo esc_attr( round( $progress, 1 ) ); ?>%;">
                </div>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'cart_total' => $this->get_cart_total() );
    }

    public function is_critical(): bool { return false; }

    private function resolve_threshold( array $s ): float {
        $t = floatval( $s['threshold'] ?? 0 );
        if ( $t > 0 ) return $t;

        $cached = get_transient( 'wsb_free_shipping_threshold' );
        if ( false !== $cached ) return floatval( $cached );

        $t = $this->detect_wc_threshold();
        set_transient( 'wsb_free_shipping_threshold', $t, HOUR_IN_SECONDS );
        return $t;
    }

    private function detect_wc_threshold(): float {
        if ( ! function_exists( 'WC' ) || ! class_exists( 'WC_Shipping_Zones' ) ) return 0;

        $zones = WC_Shipping_Zones::get_zones();
        $default = WC_Shipping_Zones::get_zone( 0 );
        if ( $default ) {
            $zones[] = array( 'shipping_methods' => $default->get_shipping_methods() );
        }

        $min = 0;
        foreach ( $zones as $z ) {
            foreach ( ( $z['shipping_methods'] ?? array() ) as $m ) {
                if ( 'free_shipping' !== $m->id || 'yes' !== $m->enabled ) continue;
                $req = $m->get_option( 'requires', '' );
                if ( in_array( $req, array( 'min_amount', 'either', 'both' ), true ) ) {
                    $amt = floatval( $m->get_option( 'min_amount', 0 ) );
                    if ( $amt > 0 && ( 0 === $min || $amt < $min ) ) $min = $amt;
                }
            }
        }
        return $min;
    }

    private function get_cart_total(): float {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) return 0;
        return floatval( WC()->cart->get_displayed_subtotal() );
    }
}
