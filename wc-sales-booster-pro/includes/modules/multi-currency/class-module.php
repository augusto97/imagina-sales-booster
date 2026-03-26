<?php
/**
 * Multi-Currency module.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Multi_Currency {

    /**
     * Render the multi-currency display.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Module config.
     */
    public function render( $product, array $config ): void {
        $defaults = array(
            'currencies'       => array(
                array( 'code' => 'EUR', 'rate' => 0.92, 'symbol' => '€' ),
                array( 'code' => 'GBP', 'rate' => 0.79, 'symbol' => '£' ),
            ),
            'source'           => 'manual',
            'show_approximate' => true,
            'max_display'      => 1,
        );

        $config     = array_merge( $defaults, $config['settings'] ?? array() );
        $price      = (float) $product->get_price();
        $currencies = $config['currencies'];

        if ( empty( $currencies ) || $price <= 0 ) {
            return;
        }

        $store_currency = get_woocommerce_currency();
        $store_symbol   = get_woocommerce_currency_symbol();
        $display_count  = 0;

        echo '<div class="wsb-multi-currency" data-wsb-module="multi_currency" data-wsb-price="' . esc_attr( $price ) . '">';

        foreach ( $currencies as $currency ) {
            if ( $display_count >= (int) $config['max_display'] ) {
                break;
            }

            $code = sanitize_text_field( $currency['code'] ?? '' );
            $rate = (float) ( $currency['rate'] ?? 0 );
            $sym  = sanitize_text_field( $currency['symbol'] ?? $code );

            if ( $rate <= 0 || $code === $store_currency ) {
                continue;
            }

            $converted = $price * $rate;
            $approx    = $config['show_approximate'] ? '≈ ' : '';

            echo '<span class="wsb-multi-currency__item" data-rate="' . esc_attr( $rate ) . '" data-symbol="' . esc_attr( $sym ) . '" data-code="' . esc_attr( $code ) . '">';
            echo '<span class="wsb-multi-currency__approx">' . esc_html( $approx ) . '</span>';
            echo '<span class="wsb-multi-currency__value">' . esc_html( $sym . number_format( $converted, 2 ) ) . '</span>';
            echo ' <span class="wsb-multi-currency__code">' . esc_html( $code ) . '</span>';
            echo '</span>';

            $display_count++;
        }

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
