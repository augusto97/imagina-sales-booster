<?php
/**
 * Smart Stock Indicator Module
 *
 * Status dot, message and progress bar when the real stock is at or below a threshold.
 * Only for items that track stock and can be bought now: nothing for
 * products without stock management, out of stock, or on backorder.
 * "% sold" uses real sales (units sold vs. units sold + left), never a
 * made-up starting stock, and is not used for variations (WooCommerce does
 * not count sales per variation).
 * Variable products: everything is prepared here per variation; the script
 * only shows the chosen one.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Stock_Indicator {

    public function render( $product, array $config ): void {
        if ( ! $product instanceof WC_Product ) return;

        $s = self::settings( $config['settings'] ?? array() );
        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bar_height'    => '4',
            'color_green'   => '#0B7A4B',
            'color_yellow'  => '#C2700A',
            'color_red'     => '#D92D20',
            'text_color'    => '#374151',
            'number_color'  => '#111827',
            'bg_color'      => '#E5E7EB',
            'border_radius' => '4',
        ) );

        $is_variable = $product->is_type( 'variable' );
        $states      = array();

        if ( $is_variable ) {
            foreach ( $product->get_children() as $vid ) {
                $v = wc_get_product( $vid );
                if ( $v && $v->is_purchasable() && $v->variation_is_visible() ) {
                    $states[ $vid ] = self::state( $v, $s, $d, false );
                }
            }
            $states = array_filter( $states );
            if ( ! $states ) return;
            // Nothing chosen yet: hidden until a low-stock variation is.
            $current = array( 'message' => '', 'width' => 0, 'color' => $d['color_red'], 'critical' => false, 'low' => true );
        } else {
            $current = self::state( $product, $s, $d, ! empty( $s['show_sold_percent'] ) );
            if ( ! $current ) return;
        }

        $icon = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'fire' ) ) : '';
        $size = array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0;

        // Auto: a short bar next to the text it belongs to.
        $width = array( '100%' => '100%', '300px' => '300px', '400px' => '400px' )[ $s['width'] ] ?? '260px';
        $css   = WSB_UI::vars( 'wsb-si', array(
            'bg'     => $d['bg_color'],
            'text'   => $d['text_color'],
            'number' => $d['number_color'],
            'fill'   => $current['color'],
        ) ) . sprintf(
            '--wsb-si-height:%dpx;--wsb-si-radius:%dpx;--wsb-si-ico:%dpx;--wsb-si-width:%s;font-size:%dpx;margin-top:%dpx;margin-bottom:%dpx;',
            absint( $d['bar_height'] ) ?: 4, absint( $d['border_radius'] ), 18 + $size, $width, 14 + $size, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );

        $classes = 'wsb-stock-indicator' . ( $current['critical'] ? ' wsb-stock-indicator--critical' : '' )
            . ( $current['low'] ? '' : ' wsb-stock-indicator--ok' )
            . ( $s['replace_wc'] ? ' wsb-stock-indicator--replace' : '' );
        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="stock_indicator"
             data-wsb-stock-indicator
             <?php if ( $is_variable ) : ?>data-wsb-si-variations="<?php echo esc_attr( wp_json_encode( $states, JSON_HEX_AMP | JSON_HEX_TAG ) ); // esc_attr() leaves entities alone: keep them encoded ?>" hidden<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>">
            <p class="wsb-stock-indicator__message" role="status">
                <span class="wsb-stock-indicator__icon" aria-hidden="true"><?php echo $icon ?: '<span class="wsb-stock-indicator__dot"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG ?></span>
                <span data-wsb-si-message><?php echo $current['message']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in markup() ?></span>
            </p>
            <?php if ( $s['show_bar'] ) : ?>
            <div class="wsb-stock-indicator__bar" aria-hidden="true">
                <div class="wsb-stock-indicator__fill" data-wsb-si-fill style="width:<?php echo esc_attr( $current['width'] ); ?>%"></div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /** A message ready to print: template escaped, its figures emphasised. */
    private static function markup( string $tpl, array $figures ): string {
        return trim( (string) preg_replace_callback( '/\{(stock|percent)\}(\s?%)?/', static function ( $m ) use ( $figures ) {
            return isset( $figures[ $m[1] ] )
                ? '<strong class="wsb-stock-indicator__num">' . esc_html( $figures[ $m[1] ] ) . ( $m[2] ?? '' ) . '</strong>'
                : $m[0];
        }, esc_html( $tpl ) ) );
    }

    public static function settings( array $settings ): array {
        return wp_parse_args( $settings, array(
            'threshold'          => 15,
            'message_template'   => __( 'Hurry! Only {stock} left in stock.', 'wsb-pro' ),
            'show_sold_percent'  => false,
            'sold_message'       => __( '{percent}% sold — only {stock} left', 'wsb-pro' ),
            'show_bar'           => true,
            'show_available'     => false,
            'available_message'  => __( 'In stock, ready to ship', 'wsb-pro' ),
            'replace_wc'         => true,
            'color_green_above'  => 10,
            'color_yellow_above' => 5,
            'icon'               => 'fire',
            'show_icon'          => false,
            'size'               => 'medium',
            'width'              => 'auto',
            'margin_top'         => 12,
            'margin_bottom'      => 12,
        ) );
    }

    /**
     * What to show for one product/variation, or null when nothing should
     * be shown (not in stock, backorder; no stock tracking or above the
     * threshold, unless the "available" message is on).
     */
    public static function state( $product, array $s, array $d, bool $sold_mode ): ?array {
        if ( 'instock' !== $product->get_stock_status() ) return null;

        $managed   = $product->managing_stock();
        $stock     = $managed ? (int) $product->get_stock_quantity() : 0;
        $threshold = absint( $s['threshold'] );
        // Sold out but still sold on backorder: neither "low" nor "available".
        if ( $managed && $stock <= 0 ) return null;
        if ( ! $managed || $threshold <= 0 || $stock > $threshold ) {
            $text = $s['show_available'] ? self::markup( (string) $s['available_message'], $managed ? array( 'stock' => number_format_i18n( $stock ) ) : array() ) : '';
            // An untracked product has no quantity to name.
            return '' === $text || false !== strpos( $text, '{stock}' ) ? null
                : array( 'message' => $text, 'width' => 0, 'color' => $d['color_green'], 'critical' => false, 'low' => false );
        }

        $green  = absint( $s['color_green_above'] );
        $yellow = absint( $s['color_yellow_above'] );
        $color  = $stock > $green ? $d['color_green'] : ( $stock > $yellow ? $d['color_yellow'] : $d['color_red'] );

        $width   = max( 4, min( 100, round( $stock / $threshold * 100, 1 ) ) );
        $num     = number_format_i18n( $stock );
        $message = self::markup( (string) $s['message_template'], array( 'stock' => $num ) );

        // Real share sold: units sold / (units sold + units left).
        if ( $sold_mode ) {
            $sold = (int) $product->get_total_sales();
            if ( $sold > 0 ) {
                $pct     = (int) floor( $sold / ( $sold + $stock ) * 100 );
                $message = self::markup( (string) $s['sold_message'], array( 'percent' => $pct, 'stock' => $num ) );
                $width   = max( 4, $pct );
            }
        }

        return array(
            'message'  => $message,
            'width'    => $width,
            'color'    => $color,
            'critical' => $stock <= 2,
            'low'      => true,
        );
    }

    /** Low stock now (variable products: decided per variation in the browser). */
    public function has_content( $product, array $config ): bool {
        if ( $product->is_type( 'variable' ) ) return true;
        $s = self::settings( $config['settings'] ?? array() );
        return null !== self::state( $product, $s, array( 'color_green' => '', 'color_yellow' => '', 'color_red' => '' ), false );
    }

    public function get_ajax_data( $product ): array {
        return array(
            'stock_quantity' => $product->get_stock_quantity(),
            'manage_stock'   => $product->managing_stock(),
            'stock_status'   => $product->get_stock_status(),
        );
    }

    public function is_critical(): bool {
        return true;
    }
}
