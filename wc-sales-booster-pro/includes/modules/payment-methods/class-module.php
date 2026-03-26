<?php
/**
 * Payment Methods Module
 *
 * Strip of logos for active WooCommerce payment gateways.
 * Auto-detects active gateways and maps IDs to SVG logos.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Payment_Methods {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'payment_methods';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'badges'    => array(),          // Empty = auto-detect from WC gateways.
        'size'      => 'medium',         // small | medium | large
        'alignment' => 'center',         // left | center | right
        'grayscale' => false,
        'title'     => '',
        'colors'    => array(
            'background' => 'transparent',
            'border'     => '#E5E7EB',
        ),
    );

    /**
     * Mapping of WooCommerce gateway IDs to known badge identifiers.
     *
     * @var array
     */
    private static $gateway_map = array(
        'paypal'                => 'paypal',
        'ppcp-gateway'          => 'paypal',
        'stripe'                => 'stripe',
        'stripe_cc'             => 'stripe',
        'bacs'                  => 'bank',
        'cheque'                => 'cheque',
        'cod'                   => 'cod',
        'woocommerce_payments'  => 'woocommerce',
        'square_credit_card'    => 'square',
        'klarna_payments'       => 'klarna',
        'afterpay'              => 'afterpay',
        'amazon_payments_advanced' => 'amazon',
        'braintree_credit_card' => 'braintree',
        'mollie_wc_gateway_ideal'       => 'ideal',
        'mollie_wc_gateway_creditcard'  => 'creditcard',
        'mercadopago'           => 'mercadopago',
    );

    /**
     * SVG logo markup indexed by badge identifier.
     *
     * Each SVG is a compact, inline-friendly representation.
     *
     * @var array
     */
    private static $badge_svgs = array(
        'visa'        => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#1A1F71"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="12" font-weight="700" fill="#fff" text-anchor="middle">VISA</text></svg>',
        'mastercard'  => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#252525"/><circle cx="19" cy="16" r="9" fill="#EB001B"/><circle cx="29" cy="16" r="9" fill="#F79E1B"/><path d="M24 9.34A8.97 8.97 0 0 1 28 16a8.97 8.97 0 0 1-4 6.66A8.97 8.97 0 0 1 20 16a8.97 8.97 0 0 1 4-6.66z" fill="#FF5F00"/></svg>',
        'amex'        => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#2E77BC"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="9" font-weight="700" fill="#fff" text-anchor="middle">AMEX</text></svg>',
        'paypal'      => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#003087"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#fff" text-anchor="middle">PayPal</text></svg>',
        'stripe'      => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#635BFF"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#fff" text-anchor="middle">Stripe</text></svg>',
        'apple_pay'   => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#000"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="9" font-weight="600" fill="#fff" text-anchor="middle">Apple Pay</text></svg>',
        'google_pay'  => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#fff" stroke="#E5E7EB"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="9" font-weight="600" fill="#5F6368" text-anchor="middle">G Pay</text></svg>',
        'klarna'      => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#FFB3C7"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#0A0B09" text-anchor="middle">Klarna</text></svg>',
        'afterpay'    => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#B2FCE4"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="8" font-weight="700" fill="#000" text-anchor="middle">Afterpay</text></svg>',
        'mercadopago' => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#00B1EA"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="7" font-weight="700" fill="#fff" text-anchor="middle">MercadoPago</text></svg>',
        'bank'        => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#6B7280"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="9" font-weight="600" fill="#fff" text-anchor="middle">Bank</text></svg>',
        'cod'         => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#6B7280"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="9" font-weight="600" fill="#fff" text-anchor="middle">COD</text></svg>',
        'ssl'         => '<svg viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg"><rect width="48" height="32" rx="4" fill="#10B981"/><text x="24" y="20" font-family="Arial,sans-serif" font-size="10" font-weight="700" fill="#fff" text-anchor="middle">SSL</text></svg>',
    );

    /**
     * Default card badges to show alongside gateway-specific badges.
     *
     * @var array
     */
    private static $default_card_badges = array( 'visa', 'mastercard', 'amex' );

    /**
     * Render the payment methods strip on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $badges = $this->resolve_badges( $config );

        if ( empty( $badges ) ) {
            return;
        }

        $size      = in_array( $config['size'], array( 'small', 'medium', 'large' ), true )
            ? $config['size']
            : 'medium';
        $alignment = in_array( $config['alignment'], array( 'left', 'center', 'right' ), true )
            ? $config['alignment']
            : 'center';
        $grayscale = (bool) $config['grayscale'];

        $wrapper_class  = 'wsb-payment-methods';
        $wrapper_class .= ' wsb-payment-methods--' . esc_attr( $size );
        $wrapper_class .= ' wsb-payment-methods--' . esc_attr( $alignment );
        if ( $grayscale ) {
            $wrapper_class .= ' wsb-payment-methods--grayscale';
        }

        $inline_style = sprintf(
            '--wsb-pm-bg:%s;--wsb-pm-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] )
        );

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="payment_methods"
             data-wsb-payment-methods
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="img"
             aria-label="<?php esc_attr_e( 'Accepted payment methods', 'wsb-pro' ); ?>">

            <?php if ( ! empty( $config['title'] ) ) : ?>
                <span class="wsb-payment-methods__title">
                    <?php echo esc_html( $config['title'] ); ?>
                </span>
            <?php endif; ?>

            <div class="wsb-payment-methods__list">
                <?php foreach ( $badges as $badge_id ) :
                    $svg   = isset( self::$badge_svgs[ $badge_id ] ) ? self::$badge_svgs[ $badge_id ] : '';
                    $label = ucfirst( str_replace( '_', ' ', $badge_id ) );

                    if ( empty( $svg ) ) {
                        continue;
                    }
                    ?>
                    <span class="wsb-payment-methods__badge"
                          data-wsb-pm-badge="<?php echo esc_attr( $badge_id ); ?>"
                          title="<?php echo esc_attr( $label ); ?>"
                          role="img"
                          aria-label="<?php echo esc_attr( $label ); ?>">
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG.
                        echo $svg;
                        ?>
                    </span>
                <?php endforeach; ?>
            </div>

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
        return array(
            'badges' => $this->resolve_badges(
                get_option( 'wsb_module_payment_methods', array() )
            ),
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
     * Resolve the list of badge identifiers to display.
     *
     * If the admin configured specific badges, use those.
     * Otherwise auto-detect from active WooCommerce payment gateways.
     *
     * @param array $config Module configuration.
     * @return array List of badge identifiers.
     */
    private function resolve_badges( $config ) {
        // Admin override: explicit badge list.
        if ( ! empty( $config['badges'] ) && is_array( $config['badges'] ) ) {
            return array_filter( $config['badges'], function ( $badge ) {
                return isset( self::$badge_svgs[ $badge ] );
            } );
        }

        // Auto-detect from WooCommerce.
        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
            return self::$default_card_badges;
        }

        $gateways = WC()->payment_gateways()->get_available_payment_gateways();
        $badges   = array();
        $seen     = array();

        // Add default card badges first.
        foreach ( self::$default_card_badges as $card ) {
            $badges[]      = $card;
            $seen[ $card ] = true;
        }

        // Map active gateways.
        foreach ( $gateways as $gateway_id => $gateway ) {
            $badge_id = isset( self::$gateway_map[ $gateway_id ] )
                ? self::$gateway_map[ $gateway_id ]
                : null;

            if ( $badge_id && ! isset( $seen[ $badge_id ] ) && isset( self::$badge_svgs[ $badge_id ] ) ) {
                $badges[]             = $badge_id;
                $seen[ $badge_id ]    = true;
            }
        }

        return $badges;
    }
}
