<?php
/**
 * Trust Badges Module
 *
 * Payment method logos, security seals and trust icons.
 * Auto-detects WC gateways + configurable badges.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Trust_Badges {

    private static $badge_registry = array(
        'visa'        => array( 'label' => 'Visa',             'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#1A1F71"/><text x="20" y="17" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="sans-serif">VISA</text>' ),
        'mastercard'  => array( 'label' => 'Mastercard',       'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#252525"/><circle cx="16" cy="13" r="8" fill="#EB001B"/><circle cx="24" cy="13" r="8" fill="#F79E1B"/><path d="M20 7.27a8 8 0 0 1 0 11.46 8 8 0 0 1 0-11.46z" fill="#FF5F00"/>' ),
        'amex'        => array( 'label' => 'Amex',             'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#2E77BC"/><text x="20" y="15" fill="#fff" font-size="6" font-weight="700" text-anchor="middle" font-family="sans-serif">AMEX</text>' ),
        'paypal'      => array( 'label' => 'PayPal',           'gateway' => 'ppcp-gateway',        'svg' => '<rect width="40" height="26" rx="3" fill="#FFF" stroke="#ddd" stroke-width=".5"/><text x="15" y="15" fill="#003087" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">Pay</text><text x="29" y="15" fill="#009CDE" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">Pal</text>' ),
        'stripe'      => array( 'label' => 'Stripe',           'gateway' => 'stripe',              'svg' => '<rect width="40" height="26" rx="3" fill="#635BFF"/><text x="20" y="16" fill="#fff" font-size="8" font-weight="700" text-anchor="middle" font-family="sans-serif">stripe</text>' ),
        'apple_pay'   => array( 'label' => 'Apple Pay',        'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#000"/><text x="20" y="16" fill="#fff" font-size="8" font-weight="500" text-anchor="middle" font-family="sans-serif"> Pay</text>' ),
        'google_pay'  => array( 'label' => 'Google Pay',       'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#FFF" stroke="#ddd" stroke-width=".5"/><text x="20" y="15" fill="#5F6368" font-size="7" font-weight="500" text-anchor="middle" font-family="sans-serif">G Pay</text>' ),
        'mercadopago' => array( 'label' => 'MercadoPago',      'gateway' => 'woo-mercado-pago-basic','svg' => '<rect width="40" height="26" rx="3" fill="#00B1EA"/><text x="20" y="16" fill="#fff" font-size="6" font-weight="700" text-anchor="middle" font-family="sans-serif">MP</text>' ),
        'ssl_secure'  => array( 'label' => 'SSL Secure',       'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#f0fdf4" stroke="#86efac" stroke-width=".5"/><path d="M20 6a4 4 0 0 0-4 4v2h-1a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-6a1 1 0 0 0-1-1h-1v-2a4 4 0 0 0-4-4zm-2 6v-2a2 2 0 1 1 4 0v2h-4z" fill="#16a34a"/>' ),
        'money_back'  => array( 'label' => 'Money Back',       'gateway' => '',                    'svg' => '<rect width="40" height="26" rx="3" fill="#eff6ff" stroke="#93c5fd" stroke-width=".5"/><path d="M20 5l-7 3.5v5.25c0 4.56 2.99 8.83 7 9.75 4.01-.92 7-5.19 7-9.75V8.5L20 5zm-1.5 12.5l-3-3 1.06-1.06L18.5 15.38l4.94-4.94L24.5 11.5l-6 6z" fill="#3b82f6"/>' ),
    );

    private static $size_map = array(
        'small'  => array( 'w' => 40, 'h' => 26 ),
        'medium' => array( 'w' => 56, 'h' => 36 ),
        'large'  => array( 'w' => 72, 'h' => 48 ),
    );

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => '',
            'show_visa'      => false,
            'show_mastercard' => false,
            'show_amex'      => false,
            'show_paypal'    => false,
            'show_stripe'    => false,
            'show_apple_pay' => false,
            'show_google_pay' => false,
            'show_mercadopago' => false,
            'show_ssl'       => true,
            'show_money_back' => false,
            'show_labels'    => false,
            'auto_detect'    => true,
            'custom1_url'    => '',
            'custom1_label'  => '',
            'custom2_url'    => '',
            'custom2_label'  => '',
            'custom3_url'    => '',
            'custom3_label'  => '',
            'size'           => 'medium',
            'width'          => 'auto',
            'margin_top'     => 10,
            'margin_bottom'  => 10,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'alignment'     => 'center',
            'grayscale'     => false,
            'bg_color'      => 'transparent',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => '6',
            'gap'           => '8',
            'padding'       => '8px 0',
        ) );

        // Resolve which badges to show.
        $badges = $this->resolve_badges( $s );
        if ( empty( $badges ) ) return;

        $dims      = self::$size_map[ $s['size'] ] ?? self::$size_map['medium'];
        $width_css = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );
        $border_css = 'none' !== $d['border'] ? '1px ' . esc_attr( $d['border'] ) . ' ' . esc_attr( $d['border_color'] ) : 'none';
        $align_map = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );

        $css = sprintf(
            'justify-content:%s;gap:%spx;background:%s;border:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            $align_map[ $d['alignment'] ] ?? 'center',
            absint( $d['gap'] ),
            esc_attr( $d['bg_color'] ),
            $border_css,
            absint( $d['border_radius'] ),
            preg_match( '/^(\d+(\.\d+)?(px|em|rem|%)?\s*){1,4}$/', trim( (string) $d['padding'] ) ) ? trim( $d['padding'] ) : '8px 0',
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        $gray_class = $d['grayscale'] ? ' wsb-tb--grayscale' : '';

        ?>
        <div class="wsb-tb<?php echo esc_attr( $gray_class ); ?>"
             data-wsb-module="trust_badges"
             style="<?php echo esc_attr( $css ); ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
            <span class="wsb-tb__title"><?php echo esc_html( $s['title'] ); ?></span>
            <?php endif; ?>

            <div class="wsb-tb__badges">
                <?php foreach ( $badges as $id => $badge ) : ?>
                <div class="wsb-tb__badge wsb-tb__badge--<?php echo esc_attr( $id ); ?>">
                    <?php if ( $s['show_labels'] ) : ?>
                    <svg width="<?php echo (int) $dims['w']; ?>" height="<?php echo (int) $dims['h']; ?>" viewBox="0 0 40 26" aria-hidden="true" focusable="false">
                    <?php else : ?>
                    <svg width="<?php echo (int) $dims['w']; ?>" height="<?php echo (int) $dims['h']; ?>" viewBox="0 0 40 26" role="img" aria-label="<?php echo esc_attr( $badge['label'] ); ?>" focusable="false">
                        <title><?php echo esc_html( $badge['label'] ); ?></title>
                    <?php endif; ?>
                        <?php echo $badge['svg']; // phpcs:ignore -- static markup from the registry above. ?>
                    </svg>
                    <?php if ( $s['show_labels'] ) : ?>
                    <span class="wsb-tb__label"><?php echo esc_html( $badge['label'] ); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <?php // Custom badges from uploaded images.
                for ( $c = 1; $c <= 3; $c++ ) :
                    $url   = $s[ "custom{$c}_url" ] ?? '';
                    $label = $s[ "custom{$c}_label" ] ?? '';
                    if ( empty( $url ) ) continue;
                ?>
                <div class="wsb-tb__badge wsb-tb__badge--custom">
                    <img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $s['show_labels'] ? '' : $label ); ?>"<?php echo $label ? ' title="' . esc_attr( $label ) . '"' : ''; ?>
                         width="<?php echo (int) $dims['w']; ?>" height="<?php echo (int) $dims['h']; ?>"
                         style="width:<?php echo (int) $dims['w']; ?>px;height:<?php echo (int) $dims['h']; ?>px;object-fit:contain;"
                         loading="lazy" />
                    <?php if ( $s['show_labels'] && ! empty( $label ) ) : ?>
                    <span class="wsb-tb__label"><?php echo esc_html( $label ); ?></span>
                    <?php endif; ?>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php
    }

    /** Badge definitions (used by the admin preview's sample). */
    public static function registry(): array { return self::$badge_registry; }

    public function has_content( $product, array $config ): bool {
        return (bool) $this->resolve_badges( $this->settings( $config ) );
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    /**
     * Gateways (by ID) and the badges they prove the store accepts.
     * Card processors mean the store takes the major card brands.
     */
    private static $gateway_badges = array(
        'stripe'                          => array( 'visa', 'mastercard', 'amex' ),
        'stripe_cc'                       => array( 'visa', 'mastercard', 'amex' ),
        'woocommerce_payments'            => array( 'visa', 'mastercard', 'amex' ),
        'ppcp-credit-card-gateway'        => array( 'visa', 'mastercard', 'amex' ),
        'square_credit_card'              => array( 'visa', 'mastercard', 'amex' ),
        'braintree_credit_card'           => array( 'visa', 'mastercard', 'amex' ),
        'authorize_net_cim_credit_card'   => array( 'visa', 'mastercard', 'amex' ),
        'woo-mercado-pago-custom'         => array( 'visa', 'mastercard', 'amex', 'mercadopago' ),
        'woo-mercado-pago-basic'          => array( 'mercadopago' ),
        'ppcp-gateway'                    => array( 'paypal' ),
        'paypal'                          => array( 'paypal' ),
        'ppec_paypal'                     => array( 'paypal' ),
        'braintree_paypal'                => array( 'paypal' ),
    );

    /**
     * Badges to show: the ones the admin switched on, plus (auto-detect)
     * the ones backed by an enabled WooCommerce gateway. The "SSL" seal is
     * never shown on a site that is not served over HTTPS — that would be a
     * false security claim.
     */
    private function resolve_badges( array $s ): array {
        $ids = array();

        $toggle_map = array(
            'visa' => 'show_visa', 'mastercard' => 'show_mastercard', 'amex' => 'show_amex',
            'paypal' => 'show_paypal', 'stripe' => 'show_stripe',
            'apple_pay' => 'show_apple_pay', 'google_pay' => 'show_google_pay',
            'mercadopago' => 'show_mercadopago',
            'ssl_secure' => 'show_ssl', 'money_back' => 'show_money_back',
        );
        foreach ( $toggle_map as $badge_id => $setting_key ) {
            if ( ! empty( $s[ $setting_key ] ) ) $ids[ $badge_id ] = true;
        }

        if ( ! empty( $s['auto_detect'] ) ) {
            foreach ( self::get_active_gateways() as $gateway ) {
                foreach ( self::$gateway_badges[ $gateway ] ?? array() as $badge_id ) {
                    $ids[ $badge_id ] = true;
                }
            }
        }

        if ( ! is_ssl() ) unset( $ids['ssl_secure'] );

        // Registry order, so the strip looks the same on every product.
        $result = array();
        foreach ( self::$badge_registry as $id => $badge ) {
            if ( isset( $ids[ $id ] ) ) $result[ $id ] = $badge;
        }
        return (array) apply_filters( 'wsb/trust_badges/badges', $result, $s );
    }

    /**
     * IDs of the payment gateways the store has enabled.
     *
     * Enabled gateways, not get_available_payment_gateways(): that one
     * depends on the current visitor's cart and address, and the result is
     * cached for everybody. Cached in a transient (flushed when a gateway's
     * settings or the active plugins change) so product pages do not load
     * every gateway's settings.
     *
     * @return string[]
     */
    public static function get_active_gateways(): array {
        $cached = get_transient( 'wsb_active_gateways' );
        if ( is_array( $cached ) ) return $cached;

        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) return array();

        $ids = array();
        foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
            if ( isset( $gateway->enabled ) && 'yes' === $gateway->enabled ) $ids[] = (string) $id;
        }
        set_transient( 'wsb_active_gateways', $ids, DAY_IN_SECONDS );

        return $ids;
    }

    /** Keep the gateway list fresh. */
    public static function register_hooks(): void {
        $flush = static function () { delete_transient( 'wsb_active_gateways' ); };
        add_action( 'updated_option', static function ( $option ) use ( $flush ) {
            if ( 0 === strpos( (string) $option, 'woocommerce_' ) && '_settings' === substr( (string) $option, -9 ) ) $flush();
        } );
        add_action( 'added_option', static function ( $option ) use ( $flush ) {
            if ( 0 === strpos( (string) $option, 'woocommerce_' ) && '_settings' === substr( (string) $option, -9 ) ) $flush();
        } );
        add_action( 'update_option_woocommerce_gateway_order', $flush );
        add_action( 'activated_plugin', $flush );
        add_action( 'deactivated_plugin', $flush );
    }
}
