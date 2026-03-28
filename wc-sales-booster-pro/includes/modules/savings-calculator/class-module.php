<?php
/**
 * Savings Calculator Module
 *
 * Shows savings amount and percentage when product is on sale.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Savings_Calculator {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'message'         => __( 'You save {savings_amount} ({savings_percent}%)', 'wsb-pro' ),
            'range_message'   => __( 'Save between {min_amount} and {max_amount}', 'wsb-pro' ),
            'show_icon'       => true,
            'icon'            => 'tag',
            'size'            => 'medium',
            'width'           => 'auto',
            'margin_top'      => 6,
            'margin_bottom'   => 6,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => '#ECFDF5',
            'text_color'    => '#065F46',
            'icon_color'    => '#10B981',
            'border_color'  => '#A7F3D0',
            'border_radius' => '6',
            'font_size'     => '13',
            'font_weight'   => '600',
            'padding'       => '8px 12px',
        ) );

        if ( ! $product->is_on_sale() ) return;

        $savings = $this->calculate( $product );
        if ( ! $savings ) return;

        // Build message.
        if ( 'variable' === $savings['type'] && $savings['is_range'] ) {
            $message = str_replace(
                array( '{min_amount}', '{max_amount}', '{min_percent}', '{max_percent}' ),
                array( $savings['formatted_min'], $savings['formatted_max'], $savings['min_percent'], $savings['max_percent'] ),
                $s['range_message']
            );
        } else {
            $message = str_replace(
                array( '{savings_amount}', '{savings_percent}', '{regular_price}', '{sale_price}' ),
                array(
                    $savings['formatted_amount'] ?? $savings['formatted_max'] ?? '',
                    $savings['savings_percent'] ?? $savings['max_percent'] ?? 0,
                    isset( $savings['regular_price'] ) ? wp_strip_all_tags( wc_price( $savings['regular_price'] ) ) : '',
                    isset( $savings['sale_price'] ) ? wp_strip_all_tags( wc_price( $savings['sale_price'] ) ) : '',
                ),
                $s['message']
            );
        }

        $icons = array( 'tag' => '🏷️', 'percent' => '💰', 'check' => '✅', 'fire' => '🔥' );
        $icon  = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '🏷️' ) : '';

        $style_class = 'wsb-savings--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-savings--size-' . sanitize_html_class( $s['size'] );
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-sc-bg:%s;--wsb-sc-text:%s;--wsb-sc-icon:%s;--wsb-sc-border:%s;border-radius:%spx;font-size:%spx;font-weight:%s;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ), esc_attr( $d['border_color'] ),
            absint( $d['border_radius'] ), absint( $d['font_size'] ),
            esc_attr( $d['font_weight'] ), esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] ),
            $width_css
        );

        // JS data for variable products.
        $is_variable = $product->is_type( 'variable' );
        $js_data     = '';
        if ( $is_variable ) {
            $var_prices = array();
            foreach ( $product->get_children() as $vid ) {
                $v = wc_get_product( $vid );
                if ( ! $v ) continue;
                $r = (float) $v->get_regular_price();
                $sp = $v->get_sale_price();
                $var_prices[ $vid ] = array( 'regular' => $r, 'sale' => '' !== $sp ? (float) $sp : $r );
            }
            $js_data = wp_json_encode( array(
                'variations'   => $var_prices,
                'message'      => $s['message'],
                'currencyArgs' => array(
                    'symbol' => get_woocommerce_currency_symbol(),
                    'decimal_sep' => wc_get_price_decimal_separator(),
                    'thousand_sep' => wc_get_price_thousand_separator(),
                    'decimals' => wc_get_price_decimals(),
                ),
            ) );
        }

        ?>
        <div class="wsb-savings <?php echo esc_attr( trim( "$style_class $size_class" ) ); ?>"
             data-wsb-module="savings_calculator"
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             <?php if ( $is_variable ) echo 'data-savings-config="' . esc_attr( $js_data ) . '"'; ?>
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $icon ) ) : ?>
            <span class="wsb-savings__icon"><?php echo $icon; ?></span>
            <?php endif; ?>

            <span class="wsb-savings__text" data-wsb-savings-text><?php echo esc_html( $message ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'on_sale' => $product->is_on_sale() );
    }

    public function is_critical(): bool { return true; }

    private function calculate( $product ): ?array {
        if ( $product->is_type( 'variable' ) ) {
            $prices = $product->get_variation_prices( true );
            if ( empty( $prices['regular_price'] ) ) return null;
            $min_s = PHP_FLOAT_MAX; $max_s = 0; $min_p = 100; $max_p = 0;
            foreach ( $prices['regular_price'] as $vid => $rp ) {
                $r = (float) $rp;
                $sp = isset( $prices['sale_price'][ $vid ] ) ? (float) $prices['sale_price'][ $vid ] : $r;
                if ( $r <= 0 || $sp >= $r ) continue;
                $sv = $r - $sp; $pct = round( ( $sv / $r ) * 100 );
                $min_s = min( $min_s, $sv ); $max_s = max( $max_s, $sv );
                $min_p = min( $min_p, $pct ); $max_p = max( $max_p, $pct );
            }
            if ( $max_s <= 0 ) return null;
            return array(
                'type' => 'variable', 'is_range' => abs( $min_s - $max_s ) > 0.01,
                'min_savings' => $min_s, 'max_savings' => $max_s,
                'min_percent' => $min_p, 'max_percent' => $max_p,
                'formatted_min' => wp_strip_all_tags( wc_price( $min_s ) ),
                'formatted_max' => wp_strip_all_tags( wc_price( $max_s ) ),
            );
        }

        $r = (float) $product->get_regular_price();
        $sp = (float) $product->get_sale_price();
        if ( $r <= 0 ) return null;
        $sv = $r - $sp;
        return array(
            'type' => 'simple', 'savings_amount' => $sv,
            'savings_percent' => round( ( $sv / $r ) * 100 ),
            'regular_price' => $r, 'sale_price' => $sp,
            'formatted_amount' => wp_strip_all_tags( wc_price( $sv ) ),
        );
    }
}
