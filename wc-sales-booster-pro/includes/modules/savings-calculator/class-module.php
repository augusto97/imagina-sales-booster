<?php
/**
 * Savings Calculator Module
 *
 * Shows the saving (amount and/or percentage) of a product on sale.
 * Prices are the ones the shop displays (incl./excl. tax as configured);
 * percentages are rounded down so a saving is never overstated.
 * Variable products: the range on load, then the chosen variation's own
 * saving (messages are prepared here, with WooCommerce's price format).
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Savings_Calculator {

    private static function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'message'         => __( 'You save {savings_amount} ({savings_percent}%)', 'wsb-pro' ),
            'range_message'   => __( 'Save between {min_amount} and {max_amount}', 'wsb-pro' ),
            'upto_message'    => __( 'Save up to {max_amount} ({max_percent}%)', 'wsb-pro' ),
            'before_choice'   => 'summary',
            'min_percent'     => 0,
            'show_icon'       => true,
            'icon'            => 'tag',
            'size'            => 'medium',
            'width'           => 'auto',
            'margin_top'      => 12,
            'margin_bottom'   => 12,
        ) );
    }

    public function render( $product, array $config ): void {
        if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) return;

        $s = self::settings( $config );
        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'badge',
            'bg_color'      => '#EDF7F1',
            'text_color'    => '#0B7A4B',
            'icon_color'    => '#0B7A4B',
            'border_color'  => '#D5EBDF',
            'border_radius' => WSB_UI::radius(),
            'font_size'     => '13',
            'font_weight'   => '500',
            'padding'       => '4px 10px',
        ) );

        $data = self::calculate( $product, absint( $s['min_percent'] ) );
        if ( ! $data ) return;

        $message = self::message( $data, $s );
        if ( '' === $message ) return;

        // Variable product: each on-sale variation's own message ('' = hide).
        $variations = array();
        if ( $product->is_type( 'variable' ) ) {
            foreach ( $data['variations'] as $vid => $v ) {
                $variations[ $vid ] = $v ? self::fill( $s['message'], $v ) : '';
            }
        }
        $waiting = $variations && 'hide' === $s['before_choice'];

        $icon  = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'tag' ) ) : '';
        $style = in_array( $d['style'], array( 'card', 'clean', 'badge', 'accent' ), true ) ? $d['style'] : 'badge';

        // Size scales the chosen font size (small −1px, large +2px).
        $font = max( 10, absint( $d['font_size'] ) ?: 13 ) + ( array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0 );
        $css  = WSB_UI::vars( 'wsb-sc', array(
            'bg'     => $d['bg_color'],
            'text'   => $d['text_color'],
            'icon'   => $d['icon_color'],
            'border' => $d['border_color'],
        ) ) . sprintf(
            '--wsb-sc-ico:%dpx;font-size:%dpx;font-weight:%d;margin-top:%dpx;margin-bottom:%dpx;',
            $font + ( 'clean' === $style ? 5 : 3 ), $font, absint( $d['font_weight'] ) ?: 500, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );
        if ( 'clean' !== $style ) {
            $pad  = trim( (string) $d['padding'] );
            $css .= 'padding:' . ( preg_match( '/^(\d+(\.\d+)?(px|em|rem)?\s*){1,4}$/', $pad ) ? $pad : '4px 10px' ) . ';'
                . 'border-radius:' . ( 'badge' === $style ? 999 : absint( $d['border_radius'] ) ) . 'px;';
        }
        if ( 'full' === $s['width'] ) $css .= 'width:100%;';
        ?>
        <div class="wsb-savings wsb-savings--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="savings_calculator"
             <?php if ( $variations ) : ?>data-wsb-savings-variations="<?php echo esc_attr( wp_json_encode( $variations, JSON_HEX_AMP | JSON_HEX_TAG ) ); // esc_attr() leaves entities alone: keep them encoded ?>"<?php endif; ?>
             <?php echo $waiting ? 'data-wsb-savings-wait hidden' : ''; ?>
             style="<?php echo esc_attr( $css ); ?>">
            <?php if ( $icon ) : ?>
            <span class="wsb-savings__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG ?></span>
            <?php endif; ?>
            <span class="wsb-savings__text" data-wsb-savings-text><?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in fill() ?></span>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        return $product->is_on_sale() && null !== self::calculate( $product, absint( self::settings( $config )['min_percent'] ) );
    }

    public function get_ajax_data( $product ): array {
        return array( 'on_sale' => $product->is_on_sale() );
    }

    public function is_critical(): bool { return true; }

    /**
     * Message for the product as a whole.
     */
    public static function message( array $data, array $s ): string {
        if ( 'variable' !== $data['type'] ) {
            return self::fill( $s['message'], $data );
        }
        // Some variations not on sale: "between X and Y" would be false.
        if ( ! $data['all_on_sale'] ) {
            return self::fill( $s['upto_message'], $data );
        }
        if ( $data['is_range'] ) {
            return self::fill( $s['range_message'], $data );
        }
        return self::fill( $s['message'], $data['single'] );
    }

    /** A message ready to print: template escaped, its figures emphasised. */
    private static function fill( string $tpl, array $v ): string {
        $p = static function ( $n ) { return html_entity_decode( wp_strip_all_tags( wc_price( $n ) ), ENT_QUOTES, 'UTF-8' ); };
        $map = array();
        if ( isset( $v['saving'] ) ) {
            $map['{savings_amount}']  = $p( $v['saving'] );
            $map['{savings_percent}'] = $v['percent'];
            $map['{regular_price}']   = $p( $v['regular'] );
            $map['{sale_price}']      = $p( $v['sale'] );
        }
        if ( isset( $v['max_saving'] ) ) {
            $map['{min_amount}']  = $p( $v['min_saving'] );
            $map['{max_amount}']  = $p( $v['max_saving'] );
            $map['{min_percent}'] = $v['min_percent'];
            $map['{max_percent}'] = $v['max_percent'];
        }
        return trim( (string) preg_replace_callback( '/(\{[a-z_]+\})(\s?%)?/', static function ( $m ) use ( $map ) {
            if ( ! isset( $map[ $m[1] ] ) ) return $m[0];
            $figure = esc_html( $map[ $m[1] ] ) . ( $m[2] ?? '' );
            return '<strong class="wsb-savings__num">' . $figure . '</strong>';
        }, esc_html( $tpl ) ) );
    }

    private static function one( float $regular, float $sale ): ?array {
        if ( $regular <= 0 || $sale >= $regular ) return null;
        $saving = round( $regular - $sale, wc_get_price_decimals() );
        if ( $saving <= 0 ) return null;
        return array(
            'regular' => $regular,
            'sale'    => $sale,
            'saving'  => $saving,
            // Rounded down (+ epsilon for float noise): never overstated.
            'percent' => (int) floor( $saving / $regular * 100 + 1e-9 ),
        );
    }

    /**
     * Savings in display prices.
     *
     * @param WC_Product $product     Product.
     * @param int        $min_percent Discounts below this percentage don't count.
     */
    public static function calculate( $product, int $min_percent = 0 ): ?array {
        if ( $product->is_type( 'variable' ) ) {
            $prices = $product->get_variation_prices( true ); // display prices, visible variations
            if ( empty( $prices['regular_price'] ) ) return null;

            $vars = array(); $on = array();
            foreach ( $prices['regular_price'] as $vid => $rp ) {
                $one = self::one( (float) $rp, (float) ( $prices['price'][ $vid ] ?? $rp ) );
                if ( $one && $one['percent'] < $min_percent ) $one = null;
                $vars[ $vid ] = $one;
                if ( $one ) $on[ $vid ] = $one;
            }
            if ( ! $on ) return null;

            $savings  = wp_list_pluck( $on, 'saving' );
            $percents = wp_list_pluck( $on, 'percent' );
            return array(
                'type'        => 'variable',
                'variations'  => $vars,
                'all_on_sale' => count( $on ) === count( $vars ),
                'is_range'    => max( $savings ) - min( $savings ) > 0.001,
                'single'      => reset( $on ),
                'min_saving'  => min( $savings ),
                'max_saving'  => max( $savings ),
                'min_percent' => min( $percents ),
                'max_percent' => max( $percents ),
            );
        }

        $regular = (float) $product->get_regular_price();
        if ( $regular <= 0 ) return null;
        $one = self::one(
            (float) wc_get_price_to_display( $product, array( 'price' => $regular ) ),
            (float) wc_get_price_to_display( $product )
        );
        return $one && $one['percent'] >= $min_percent ? array( 'type' => 'simple' ) + $one : null;
    }
}
