<?php
/**
 * Installments Display module.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Installments_Display {

    /**
     * Render the installments display.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Module config.
     */
    public function render( $product, array $config ): void {
        $defaults = array(
            'installments_count' => 4,
            'gateway'            => 'generic',
            'message_template'   => __( '{installments_count} interest-free payments of {installment_price}', 'wsb-pro' ),
            'show_logo'          => true,
            'min_price'          => 0,
            'logo_url'           => '',
        );

        $settings = array_merge( $defaults, $config['settings'] ?? array() );
        $price    = (float) $product->get_price();

        if ( $price <= 0 || $price < (float) $settings['min_price'] ) {
            return;
        }

        $count             = max( 1, (int) $settings['installments_count'] );
        $installment_price = $price / $count;

        $message = str_replace(
            array( '{installments_count}', '{installment_price}' ),
            array( $count, wp_strip_all_tags( wc_price( $installment_price ) ) ),
            $settings['message_template']
        );

        echo '<div class="wsb-installments" data-wsb-module="installments_display"';
        echo ' data-wsb-price="' . esc_attr( $price ) . '"';
        echo ' data-wsb-count="' . esc_attr( $count ) . '"';
        echo ' data-wsb-currency-symbol="' . esc_attr( get_woocommerce_currency_symbol() ) . '"';
        echo ' data-wsb-decimals="' . esc_attr( wc_get_price_decimals() ) . '"';
        echo ' data-wsb-thousand-sep="' . esc_attr( wc_get_price_thousand_separator() ) . '"';
        echo ' data-wsb-decimal-sep="' . esc_attr( wc_get_price_decimal_separator() ) . '"';
        echo '>';

        if ( $settings['show_logo'] && ! empty( $settings['logo_url'] ) ) {
            echo '<img class="wsb-installments__logo" src="' . esc_url( $settings['logo_url'] ) . '" alt="" loading="lazy" />';
        }

        echo '<span class="wsb-installments__icon">';
        echo '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>';
        echo '</span>';

        echo '<span class="wsb-installments__text">' . esc_html( $message ) . '</span>';
        echo '</div>';
    }

    /**
     * Get AJAX data.
     *
     * @param WC_Product $product Product.
     * @return array
     */
    public function get_ajax_data( $product ): array {
        return array(
            'price' => (float) $product->get_price(),
        );
    }

    /**
     * Is above the fold.
     */
    public function is_critical(): bool {
        return true;
    }
}
