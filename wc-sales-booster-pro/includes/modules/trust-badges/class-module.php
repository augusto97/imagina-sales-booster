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

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => '',
            'show_visa'      => true,
            'show_mastercard' => true,
            'show_amex'      => true,
            'show_paypal'    => true,
            'show_stripe'    => false,
            'show_apple_pay' => false,
            'show_google_pay' => false,
            'show_mercadopago' => false,
            'show_ssl'       => true,
            'show_money_back' => true,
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
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        $gray_class = $d['grayscale'] ? ' wsb-tb--grayscale' : '';

        ?>
        <div class="wsb-tb<?php echo esc_attr( $gray_class ); ?>"
             data-wsb-module="trust_badges"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
            <span class="wsb-tb__title"><?php echo esc_html( $s['title'] ); ?></span>
            <?php endif; ?>

            <div class="wsb-tb__badges">
                <?php foreach ( $badges as $id => $badge ) : ?>
                <div class="wsb-tb__badge" aria-label="<?php echo esc_attr( $badge['label'] ); ?>">
                    <svg width="<?php echo $dims['w']; ?>" height="<?php echo $dims['h']; ?>" viewBox="0 0 40 26" aria-hidden="true">
                        <?php echo $badge['svg']; // phpcs:ignore ?>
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
                <div class="wsb-tb__badge" aria-label="<?php echo esc_attr( $label ); ?>">
                    <img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $label ); ?>"
                         width="<?php echo $dims['w']; ?>" height="<?php echo $dims['h']; ?>"
                         style="width:<?php echo $dims['w']; ?>px;height:<?php echo $dims['h']; ?>px;object-fit:contain;"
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

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    private function resolve_badges( array $s ): array {
        $result = array();

        // Manual toggle per badge.
        $toggle_map = array(
            'visa' => 'show_visa', 'mastercard' => 'show_mastercard', 'amex' => 'show_amex',
            'paypal' => 'show_paypal', 'stripe' => 'show_stripe',
            'apple_pay' => 'show_apple_pay', 'google_pay' => 'show_google_pay',
            'mercadopago' => 'show_mercadopago',
            'ssl_secure' => 'show_ssl', 'money_back' => 'show_money_back',
        );

        foreach ( $toggle_map as $badge_id => $setting_key ) {
            if ( ! empty( $s[ $setting_key ] ) && isset( self::$badge_registry[ $badge_id ] ) ) {
                $result[ $badge_id ] = self::$badge_registry[ $badge_id ];
            }
        }

        // Auto-detect active WC gateways.
        if ( ! empty( $s['auto_detect'] ) ) {
            $active = $this->get_active_gateways();
            foreach ( self::$badge_registry as $id => $badge ) {
                if ( ! empty( $badge['gateway'] ) && in_array( $badge['gateway'], $active, true ) && ! isset( $result[ $id ] ) ) {
                    $result[ $id ] = $badge;
                }
            }
        }

        return $result;
    }

    /**
     * IDs of the store's available payment gateways.
     *
     * Cached in a transient rather than the object cache: without a persistent
     * backend wp_cache_* only lives for the request, so every page load paid
     * for get_available_payment_gateways(), which loads each gateway's
     * settings from the options table.
     *
     * @return array
     */
    private function get_active_gateways(): array {
        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) return array();

        $cached = get_transient( 'wsb_active_gateways' );
        if ( is_array( $cached ) ) return $cached;

        $ids = array_keys( WC()->payment_gateways()->get_available_payment_gateways() );
        set_transient( 'wsb_active_gateways', $ids, HOUR_IN_SECONDS );

        return $ids;
    }
}
