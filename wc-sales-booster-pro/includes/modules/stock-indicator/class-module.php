<?php
/**
 * Smart Stock Indicator Module
 *
 * Progress bar + message when the real stock is at or below a threshold.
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
            'bar_height'    => '8',
            'color_green'   => '#10B981',
            'color_yellow'  => '#F59E0B',
            'color_red'     => '#EF4444',
            'text_color'    => '#374151',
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
            $current = array( 'message' => '', 'width' => 0, 'color' => $d['color_red'], 'critical' => false, 'stock' => 0 );
        } else {
            $current = self::state( $product, $s, $d, ! empty( $s['show_sold_percent'] ) );
            if ( ! $current ) return;
        }

        $icons = array( 'fire' => '🔥', 'warning' => '⚠️', 'bolt' => '⚡', 'clock' => '⏰', 'none' => '' );
        $icon  = ! empty( $s['show_icon'] ) ? ( $icons[ $s['icon'] ] ?? $icons['fire'] ) : '';

        $width_css = in_array( $s['width'], array( '100%', '300px', '400px' ), true ) ? 'max-width:' . $s['width'] . ';' : '';
        $css = sprintf(
            '--wsb-si-bg:%s;--wsb-si-text:%s;--wsb-si-fill:%s;--wsb-si-height:%dpx;--wsb-si-radius:%dpx;margin-top:%dpx;margin-bottom:%dpx;%s',
            $d['bg_color'], $d['text_color'], $current['color'],
            absint( $d['bar_height'] ) ?: 8, absint( $d['border_radius'] ),
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), $width_css
        );

        $classes = 'wsb-stock-indicator wsb-stock-indicator--size-' . ( sanitize_html_class( $s['size'] ) ?: 'medium' )
            . ( $current['critical'] ? ' wsb-stock-indicator--critical' : '' );
        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="stock_indicator"
             data-wsb-stock-indicator
             <?php if ( $is_variable ) : ?>data-wsb-si-variations="<?php echo esc_attr( wp_json_encode( $states ) ); ?>" hidden<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>">
            <div class="wsb-stock-indicator__bar" aria-hidden="true">
                <div class="wsb-stock-indicator__fill" data-wsb-si-fill style="width:<?php echo esc_attr( $current['width'] ); ?>%"></div>
            </div>
            <p class="wsb-stock-indicator__message" role="status">
                <?php if ( $icon ) : ?><span class="wsb-stock-indicator__icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></span><?php endif; ?>
                <span data-wsb-si-message><?php echo esc_html( $current['message'] ); ?></span>
            </p>
        </div>
        <?php
    }

    public static function settings( array $settings ): array {
        return wp_parse_args( $settings, array(
            'threshold'          => 15,
            'message_template'   => __( 'Hurry! Only {stock} left in stock.', 'wsb-pro' ),
            'show_sold_percent'  => false,
            'sold_message'       => __( '{percent}% sold — only {stock} left', 'wsb-pro' ),
            'color_green_above'  => 10,
            'color_yellow_above' => 5,
            'icon'               => 'fire',
            'show_icon'          => true,
            'size'               => 'medium',
            'width'              => 'auto',
            'margin_top'         => 12,
            'margin_bottom'      => 12,
        ) );
    }

    /**
     * What to show for one product/variation, or null when nothing should
     * be shown (no stock tracking, not in stock, backorder, above threshold).
     */
    public static function state( $product, array $s, array $d, bool $sold_mode ): ?array {
        if ( ! $product->managing_stock() || 'instock' !== $product->get_stock_status() ) return null;

        $stock     = (int) $product->get_stock_quantity();
        $threshold = absint( $s['threshold'] );
        if ( $stock <= 0 || $threshold <= 0 || $stock > $threshold ) return null;

        $green  = absint( $s['color_green_above'] );
        $yellow = absint( $s['color_yellow_above'] );
        $color  = $stock > $green ? $d['color_green'] : ( $stock > $yellow ? $d['color_yellow'] : $d['color_red'] );

        $width   = max( 4, min( 100, round( $stock / $threshold * 100, 1 ) ) );
        $num     = number_format_i18n( $stock );
        $message = str_replace( '{stock}', $num, (string) $s['message_template'] );

        // Real share sold: units sold / (units sold + units left).
        if ( $sold_mode ) {
            $sold = (int) $product->get_total_sales();
            if ( $sold > 0 ) {
                $pct     = (int) floor( $sold / ( $sold + $stock ) * 100 );
                $message = str_replace( array( '{percent}', '{stock}' ), array( $pct, $num ), (string) $s['sold_message'] );
                $width   = max( 4, $pct );
            }
        }

        return array(
            'stock'    => $stock,
            'message'  => trim( $message ),
            'width'    => $width,
            'color'    => $color,
            'critical' => $stock <= 2,
        );
    }

    /** Low stock now (variable products: decided per variation in the browser). */
    public function has_content( $product, array $config ): bool {
        if ( $product->is_type( 'variable' ) ) return true;
        $s = self::settings( $config['settings'] ?? array() );
        return $product->managing_stock() && 'instock' === $product->get_stock_status()
            && (int) $product->get_stock_quantity() > 0 && (int) $product->get_stock_quantity() <= absint( $s['threshold'] );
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
