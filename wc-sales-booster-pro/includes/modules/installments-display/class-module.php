<?php
/**
 * Installments / BNPL Display Module
 *
 * Shows "4 interest-free payments of $24.99" below price.
 * Auto-calculates from product price. Updates on variation change via JS.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Installments_Display {

    const MODULE_ID = 'installments_display';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'installments_count' => 4,
            'interest'           => 'free',
            'message'            => __( '{count} interest-free payments of {price}', 'wsb-pro' ),
            'message_interest'   => __( '{count} payments of {price}', 'wsb-pro' ),
            'min_price'          => 0,
            'show_icon'          => true,
            'show_logo'          => false,
            'logo_url'           => '',
            'gateway_name'       => '',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'inline',
            'bg_color'      => '#F9FAFB',
            'text_color'    => '#374151',
            'price_color'   => '#111827',
            'icon_color'    => '#6366F1',
            'border_color'  => '#E5E7EB',
            'border_radius' => '6',
        ) );

        $price = (float) $product->get_price();
        if ( $price <= 0 || $price < (float) $s['min_price'] ) return;

        $count = max( 1, (int) $s['installments_count'] );
        $installment = $price / $count;

        $template = 'free' === $s['interest'] ? $s['message'] : $s['message_interest'];
        $message = str_replace(
            array( '{count}', '{price}' ),
            array( $count, wp_strip_all_tags( wc_price( $installment ) ) ),
            $template
        );

        if ( ! empty( $s['gateway_name'] ) ) {
            $message .= ' ' . esc_html( $s['gateway_name'] );
        }

        $style = sanitize_html_class( $d['style'] );
        $css = sprintf(
            '--wsb-inst-bg:%s;--wsb-inst-text:%s;--wsb-inst-price:%s;--wsb-inst-icon:%s;--wsb-inst-border:%s;--wsb-inst-radius:%spx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['price_color'] ), esc_attr( $d['icon_color'] ),
            esc_attr( $d['border_color'] ), (int) $d['border_radius']
        );

        ?>
        <div class="wsb-inst wsb-inst--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="installments_display"
             data-wsb-price="<?php echo esc_attr( $price ); ?>"
             data-wsb-count="<?php echo esc_attr( $count ); ?>"
             data-wsb-currency-symbol="<?php echo esc_attr( get_woocommerce_currency_symbol() ); ?>"
             data-wsb-decimals="<?php echo esc_attr( wc_get_price_decimals() ); ?>"
             data-wsb-thousand-sep="<?php echo esc_attr( wc_get_price_thousand_separator() ); ?>"
             data-wsb-decimal-sep="<?php echo esc_attr( wc_get_price_decimal_separator() ); ?>"
             style="<?php echo $css; ?>">

            <?php if ( $s['show_logo'] && ! empty( $s['logo_url'] ) ) : ?>
                <img class="wsb-inst__logo" src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="" loading="lazy" />
            <?php elseif ( $s['show_icon'] ) : ?>
                <span class="wsb-inst__icon" aria-hidden="true">💳</span>
            <?php endif; ?>

            <span class="wsb-inst__text" data-wsb-inst-text><?php echo esc_html( $message ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'price' => (float) $product->get_price() );
    }

    public function is_critical(): bool {
        return true;
    }
}
