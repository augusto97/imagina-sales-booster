<?php
/**
 * Trust Badges Module
 *
 * Shows payment method logos and security seals below the add-to-cart button.
 * Auto-detects active WooCommerce payment gateways and displays relevant badges.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Trust_Badges {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'trust_badges';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'badges'     => array(),
        'size'       => 'medium', // small | medium | large
        'alignment'  => 'center', // center | left | right
        'grayscale'  => false,
        'show_label' => false,
        'colors'     => array(
            'background' => 'transparent',
            'border'     => '#e5e7eb',
            'text'       => '#6b7280',
        ),
    );

    /**
     * Built-in badge registry with SVG markup.
     *
     * Each badge: id, label, svg, gateway (WooCommerce gateway ID for auto-detect, empty if not a gateway).
     *
     * @var array
     */
    private static $badge_registry = array(
        'visa'        => array(
            'label'   => 'Visa',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#1A1F71"/><text x="20" y="17" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="sans-serif">VISA</text>',
        ),
        'mastercard'  => array(
            'label'   => 'Mastercard',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#252525"/><circle cx="16" cy="13" r="8" fill="#EB001B"/><circle cx="24" cy="13" r="8" fill="#F79E1B"/><path d="M20 7.27a8 8 0 0 1 0 11.46 8 8 0 0 1 0-11.46z" fill="#FF5F00"/>',
        ),
        'amex'        => array(
            'label'   => 'American Express',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#2E77BC"/><text x="20" y="15" fill="#fff" font-size="6" font-weight="700" text-anchor="middle" font-family="sans-serif">AMEX</text>',
        ),
        'paypal'      => array(
            'label'   => 'PayPal',
            'gateway' => 'ppcp-gateway',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#FFF" stroke="#ddd" stroke-width=".5"/><text x="20" y="15" fill="#003087" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">Pay</text><text x="31" y="15" fill="#009CDE" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">Pal</text>',
        ),
        'apple_pay'   => array(
            'label'   => 'Apple Pay',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#000"/><text x="20" y="16" fill="#fff" font-size="8" font-weight="500" text-anchor="middle" font-family="sans-serif">Pay</text>',
        ),
        'google_pay'  => array(
            'label'   => 'Google Pay',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#FFF" stroke="#ddd" stroke-width=".5"/><text x="20" y="15" fill="#5F6368" font-size="7" font-weight="500" text-anchor="middle" font-family="sans-serif">G Pay</text>',
        ),
        'stripe'      => array(
            'label'   => 'Stripe',
            'gateway' => 'stripe',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#635BFF"/><text x="20" y="16" fill="#fff" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">stripe</text>',
        ),
        'ssl_secure'  => array(
            'label'   => 'SSL Secure',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#f0fdf4" stroke="#86efac" stroke-width=".5"/><path d="M20 6a4 4 0 0 0-4 4v2h-1a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-6a1 1 0 0 0-1-1h-1v-2a4 4 0 0 0-4-4zm-2 6v-2a2 2 0 1 1 4 0v2h-4z" fill="#16a34a"/>',
        ),
        'money_back'  => array(
            'label'   => 'Money Back',
            'gateway' => '',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#eff6ff" stroke="#93c5fd" stroke-width=".5"/><path d="M20 5l-7 3.5v5.25c0 4.56 2.99 8.83 7 9.75 4.01-.92 7-5.19 7-9.75V8.5L20 5zm-1.5 12.5l-3-3 1.06-1.06L18.5 15.38l4.94-4.94L24.5 11.5l-6 6z" fill="#3b82f6"/>',
        ),
        'mercadopago' => array(
            'label'   => 'MercadoPago',
            'gateway' => 'woo-mercado-pago-basic',
            'svg'     => '<rect width="40" height="26" rx="3" fill="#00B1EA"/><text x="20" y="16" fill="#fff" font-size="6" font-weight="700" text-anchor="middle" font-family="sans-serif">MP</text>',
        ),
    );

    /**
     * Size dimensions map.
     *
     * @var array
     */
    private static $size_map = array(
        'small'  => array( 'width' => 40, 'height' => 26 ),
        'medium' => array( 'width' => 56, 'height' => 36 ),
        'large'  => array( 'width' => 72, 'height' => 48 ),
    );

    /**
     * Render the trust badges on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $badges = $this->resolve_badges( $config );

        if ( empty( $badges ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $size      = isset( self::$size_map[ $config['size'] ] ) ? $config['size'] : 'medium';
        $dims      = self::$size_map[ $size ];
        $alignment = in_array( $config['alignment'], array( 'center', 'left', 'right' ), true )
            ? $config['alignment']
            : 'center';

        $inline_style = sprintf(
            '--wsb-tb-bg:%s;--wsb-tb-border:%s;--wsb-tb-text:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] )
        );

        $wrapper_class = 'wsb-trust-badges';
        $wrapper_class .= ' wsb-trust-badges--' . esc_attr( $alignment );
        $wrapper_class .= ' wsb-trust-badges--' . esc_attr( $size );

        if ( $config['grayscale'] ) {
            $wrapper_class .= ' wsb-trust-badges--grayscale';
        }

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="trust_badges"
             style="<?php echo $inline_style; ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Accepted payment methods and security', 'wsb-pro' ); ?>">

            <?php foreach ( $badges as $badge_id => $badge ) : ?>
            <div class="wsb-trust-badges__item"
                 role="listitem"
                 data-wsb-tb-badge="<?php echo esc_attr( $badge_id ); ?>"
                 aria-label="<?php echo esc_attr( $badge['label'] ); ?>">
                <svg class="wsb-trust-badges__icon"
                     width="<?php echo absint( $dims['width'] ); ?>"
                     height="<?php echo absint( $dims['height'] ); ?>"
                     viewBox="0 0 40 26"
                     aria-hidden="true">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG markup is hardcoded in registry.
                    echo $badge['svg'];
                    ?>
                </svg>
                <?php if ( $config['show_label'] ) : ?>
                <span class="wsb-trust-badges__label">
                    <?php echo esc_html( $badge['label'] ); ?>
                </span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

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
        return array();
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
     * Resolve the badges to display.
     *
     * If config has badges defined (with enabled status), use those.
     * Otherwise, auto-detect from active WooCommerce gateways plus defaults.
     *
     * @param array $config Module configuration.
     * @return array Associative array of badge_id => badge data.
     */
    private function resolve_badges( $config ) {
        $result = array();

        // If admin has explicitly configured badges, use that list.
        if ( ! empty( $config['badges'] ) ) {
            foreach ( $config['badges'] as $badge_conf ) {
                $id = isset( $badge_conf['id'] ) ? $badge_conf['id'] : '';
                if ( empty( $id ) ) {
                    continue;
                }
                $enabled = isset( $badge_conf['enabled'] ) ? (bool) $badge_conf['enabled'] : true;
                if ( ! $enabled ) {
                    continue;
                }
                if ( isset( self::$badge_registry[ $id ] ) ) {
                    $result[ $id ] = self::$badge_registry[ $id ];
                }
            }
            return $result;
        }

        // Auto-detect: start with gateway-based badges.
        $active_gateways = $this->get_active_gateway_ids();

        foreach ( self::$badge_registry as $badge_id => $badge ) {
            if ( ! empty( $badge['gateway'] ) && in_array( $badge['gateway'], $active_gateways, true ) ) {
                $result[ $badge_id ] = $badge;
            }
        }

        // Always include common card networks and security seals as defaults.
        $always_show = array( 'visa', 'mastercard', 'ssl_secure', 'money_back' );
        foreach ( $always_show as $default_id ) {
            if ( ! isset( $result[ $default_id ] ) && isset( self::$badge_registry[ $default_id ] ) ) {
                $result[ $default_id ] = self::$badge_registry[ $default_id ];
            }
        }

        return $result;
    }

    /**
     * Get active WooCommerce payment gateway IDs.
     *
     * @return array
     */
    private function get_active_gateway_ids() {
        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
            return array();
        }

        $cache_key = 'wsb_active_gateways';
        $cached    = wp_cache_get( $cache_key, 'wsb' );

        if ( false !== $cached ) {
            return $cached;
        }

        $gateways   = WC()->payment_gateways()->get_available_payment_gateways();
        $gateway_ids = array_keys( $gateways );

        wp_cache_set( $cache_key, $gateway_ids, 'wsb', 300 );

        return $gateway_ids;
    }
}
