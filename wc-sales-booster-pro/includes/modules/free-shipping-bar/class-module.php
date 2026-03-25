<?php
/**
 * Free Shipping Bar Module
 *
 * Visual progress bar showing how close the customer is to qualifying
 * for free shipping. Updates dynamically via AJAX on cart changes.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Free_Shipping_Bar {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'free_shipping_bar';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'threshold'      => 0,     // 0 = auto-detect from WooCommerce.
        'message_before' => '',    // Template with {remaining} tag.
        'message_after'  => '',    // Message when threshold is reached.
        'icon'           => 'local_shipping',
        'colors'         => array(
            'background'   => '#f0fdf4',
            'bar_bg'       => '#e5e7eb',
            'bar_fill'     => '#10b981',
            'bar_complete' => '#059669',
            'text'         => '#1e293b',
            'highlight'    => '#059669',
            'border'       => '#d1fae5',
        ),
    );

    /**
     * Icon SVG paths.
     *
     * @var array
     */
    private static $icons = array(
        'local_shipping' => '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>',
        'redeem'          => '<path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.76l1-1.36 1 1.36L15.38 12 17 10.83 14.92 8H20v6z"/>',
    );

    /**
     * Render the free shipping bar on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $threshold = $this->resolve_threshold( $config );

        if ( $threshold <= 0 ) {
            return;
        }

        $cart_total = $this->get_cart_total();
        $remaining  = max( 0, $threshold - $cart_total );
        $progress   = min( 100, ( $cart_total / $threshold ) * 100 );
        $is_met     = $remaining <= 0;

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $message = $this->build_message( $config, $remaining, $is_met );

        $icon_name = ! empty( $config['icon'] ) && isset( self::$icons[ $config['icon'] ] )
            ? $config['icon']
            : 'local_shipping';

        $inline_style = sprintf(
            '--wsb-fsb-bg:%s;--wsb-fsb-bar-bg:%s;--wsb-fsb-bar-fill:%s;--wsb-fsb-bar-complete:%s;--wsb-fsb-text:%s;--wsb-fsb-highlight:%s;--wsb-fsb-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['bar_bg'] ),
            esc_attr( $colors['bar_fill'] ),
            esc_attr( $colors['bar_complete'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['highlight'] ),
            esc_attr( $colors['border'] )
        );

        $wrapper_class = 'wsb-shipping-bar';
        if ( $is_met ) {
            $wrapper_class .= ' wsb-shipping-bar--complete';
        }

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="free_shipping_bar"
             data-wsb-fsb
             data-threshold="<?php echo esc_attr( $threshold ); ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Free shipping progress', 'wsb-pro' ); ?>">

            <div class="wsb-shipping-bar__header">
                <span class="wsb-shipping-bar__icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG.
                        echo self::$icons[ $icon_name ];
                        ?>
                    </svg>
                </span>
                <span class="wsb-shipping-bar__message" data-wsb-fsb-message>
                    <?php echo wp_kses_post( $message ); ?>
                </span>
            </div>

            <div class="wsb-shipping-bar__track">
                <div class="wsb-shipping-bar__fill"
                     data-wsb-fsb-fill
                     style="width:<?php echo esc_attr( round( $progress, 1 ) ); ?>%;"
                     role="progressbar"
                     aria-valuenow="<?php echo esc_attr( round( $progress, 1 ) ); ?>"
                     aria-valuemin="0"
                     aria-valuemax="100">
                </div>
            </div>

            <?php if ( $is_met ) : ?>
            <div class="wsb-shipping-bar__celebration" data-wsb-fsb-celebration aria-hidden="true">
                <span class="wsb-shipping-bar__sparkle"></span>
                <span class="wsb-shipping-bar__sparkle"></span>
                <span class="wsb-shipping-bar__sparkle"></span>
            </div>
            <?php endif; ?>

        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        $config = wp_parse_args(
            get_option( 'wsb_module_free_shipping_bar', array() ),
            $this->defaults
        );

        $threshold  = $this->resolve_threshold( $config );
        $cart_total = $this->get_cart_total();
        $remaining  = max( 0, $threshold - $cart_total );
        $progress   = $threshold > 0 ? min( 100, ( $cart_total / $threshold ) * 100 ) : 0;
        $is_met     = $remaining <= 0;
        $message    = $this->build_message( $config, $remaining, $is_met );

        return array(
            'threshold'  => $threshold,
            'cart_total' => $cart_total,
            'remaining'  => $remaining,
            'progress'   => round( $progress, 1 ),
            'is_met'     => $is_met,
            'message'    => $message,
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }

    /**
     * Resolve the free shipping threshold.
     *
     * Uses configured value if set, otherwise auto-detects from
     * WooCommerce free shipping methods.
     *
     * @param array $config Module configuration.
     * @return float
     */
    private function resolve_threshold( $config ) {
        $threshold = floatval( $config['threshold'] );

        if ( $threshold > 0 ) {
            return $threshold;
        }

        // Auto-detect from WooCommerce free shipping methods.
        $cached = get_transient( 'wsb_free_shipping_threshold' );
        if ( false !== $cached ) {
            return floatval( $cached );
        }

        $threshold = $this->detect_wc_free_shipping_threshold();

        // Cache for 1 hour.
        set_transient( 'wsb_free_shipping_threshold', $threshold, HOUR_IN_SECONDS );

        return $threshold;
    }

    /**
     * Detect free shipping minimum amount from WooCommerce shipping methods.
     *
     * @return float
     */
    private function detect_wc_free_shipping_threshold() {
        if ( ! function_exists( 'WC' ) ) {
            return 0;
        }

        $zones = WC_Shipping_Zones::get_zones();

        // Also check the default zone (Rest of the World).
        $default_zone = WC_Shipping_Zones::get_zone( 0 );
        if ( $default_zone ) {
            $zones[] = array(
                'zone_id'          => 0,
                'shipping_methods' => $default_zone->get_shipping_methods(),
            );
        }

        $min_amount = 0;

        foreach ( $zones as $zone ) {
            $methods = isset( $zone['shipping_methods'] )
                ? $zone['shipping_methods']
                : array();

            foreach ( $methods as $method ) {
                if ( 'free_shipping' !== $method->id ) {
                    continue;
                }

                if ( 'yes' !== $method->enabled ) {
                    continue;
                }

                $requires = $method->get_option( 'requires', '' );

                if ( in_array( $requires, array( 'min_amount', 'either', 'both' ), true ) ) {
                    $amount = floatval( $method->get_option( 'min_amount', 0 ) );
                    if ( $amount > 0 && ( 0 === $min_amount || $amount < $min_amount ) ) {
                        $min_amount = $amount;
                    }
                }
            }
        }

        return $min_amount;
    }

    /**
     * Get current cart total (subtotal excluding tax).
     *
     * @return float
     */
    private function get_cart_total() {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            return 0;
        }

        return floatval( WC()->cart->get_displayed_subtotal() );
    }

    /**
     * Build the display message based on progress.
     *
     * @param array $config    Module configuration.
     * @param float $remaining Amount remaining.
     * @param bool  $is_met    Whether the threshold is met.
     * @return string
     */
    private function build_message( $config, $remaining, $is_met ) {
        if ( $is_met ) {
            if ( ! empty( $config['message_after'] ) ) {
                return $config['message_after'];
            }
            return __( 'You qualify for FREE shipping!', 'wsb-pro' );
        }

        $formatted_remaining = function_exists( 'wc_price' )
            ? wc_price( $remaining )
            : '$' . number_format( $remaining, 2 );

        if ( ! empty( $config['message_before'] ) ) {
            return str_replace( '{remaining}', $formatted_remaining, $config['message_before'] );
        }

        /* translators: %s: remaining amount for free shipping */
        return sprintf(
            __( 'Add %s more for <strong>FREE shipping</strong>!', 'wsb-pro' ),
            $formatted_remaining
        );
    }
}
