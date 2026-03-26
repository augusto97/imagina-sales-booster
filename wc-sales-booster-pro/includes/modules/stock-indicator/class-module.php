<?php
/**
 * Smart Stock Indicator Module
 *
 * Visual progress bar showing remaining stock when below threshold.
 * Reads settings from admin config stored under 'settings' and 'design' keys.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Stock_Indicator {

    /**
     * Render the stock indicator.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'threshold'          => 15,
            'message_template'   => __( 'Hurry! Only {stock} left in stock.', 'wsb-pro' ),
            'show_sold_percent'  => false,
            'sold_message'       => __( '{percent}% sold — only {stock} left', 'wsb-pro' ),
            'color_green_above'  => 10,
            'color_yellow_above' => 5,
            'icon'               => 'fire',
            'show_icon'          => true,
            'size'               => 'medium',
            'alignment'          => 'left',
            'width'              => 'auto',
            'margin_top'         => 12,
            'margin_bottom'      => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bar_height'    => '8',
            'color_green'   => '#10B981',
            'color_yellow'  => '#F59E0B',
            'color_red'     => '#EF4444',
            'text_color'    => '#374151',
            'bg_color'      => '#E5E7EB',
            'border_radius' => '4',
        ) );

        $threshold   = absint( $s['threshold'] );
        $is_variable = $product->is_type( 'variable' );
        $stock       = $product->get_stock_quantity();
        $manages     = $product->managing_stock();

        // Don't render if stock management is off (and not variable).
        if ( ! $is_variable && ! $manages ) {
            return;
        }

        // For simple products, check threshold.
        if ( ! $is_variable && ( null === $stock || $stock > $threshold ) ) {
            return;
        }

        // Determine bar color based on stock level.
        $green_above  = absint( $s['color_green_above'] );
        $yellow_above = absint( $s['color_yellow_above'] );

        if ( null === $stock || $stock >= $green_above ) {
            $bar_color = $d['color_green'];
        } elseif ( $stock >= $yellow_above ) {
            $bar_color = $d['color_yellow'];
        } else {
            $bar_color = $d['color_red'];
        }

        // Bar width percentage.
        $bar_width = $threshold > 0 ? max( 2, min( 100, round( ( $stock / $threshold ) * 100, 1 ) ) ) : 0;

        // Message.
        if ( $s['show_sold_percent'] && $threshold > 0 ) {
            $sold_pct = max( 0, min( 100, round( ( ( $threshold - ( $stock ?? 0 ) ) / $threshold ) * 100 ) ) );
            $message  = str_replace(
                array( '{percent}', '{stock}' ),
                array( $sold_pct, $stock ?? 0 ),
                $s['sold_message']
            );
        } else {
            $message = str_replace( '{stock}', $stock ?? 0, $s['message_template'] );
        }

        // Icon map.
        $icons = array(
            'fire'    => '🔥',
            'warning' => '⚠️',
            'bolt'    => '⚡',
            'clock'   => '⏰',
            'none'    => '',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? $icons['fire'] ) : '';

        // Size class.
        $size_class = 'wsb-stock-indicator--size-' . sanitize_html_class( $s['size'] );

        // Width.
        $width_css = 'auto' === $s['width'] ? '' : 'max-width:' . esc_attr( $s['width'] ) . ';';

        // Inline CSS vars.
        $css = sprintf(
            '--wsb-si-bg:%s;--wsb-si-text:%s;--wsb-si-fill:%s;--wsb-si-height:%spx;--wsb-si-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $bar_color ),
            absint( $d['bar_height'] ),
            absint( $d['border_radius'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        // Color levels JSON for JS (variable products).
        $levels_json = wp_json_encode( array(
            'green_above'  => $green_above,
            'yellow_above' => $yellow_above,
            'color_green'  => $d['color_green'],
            'color_yellow' => $d['color_yellow'],
            'color_red'    => $d['color_red'],
        ) );

        ?>
        <div class="wsb-stock-indicator wsb-stock-indicator--animate <?php echo $size_class; ?>"
             data-wsb-module="stock_indicator"
             data-wsb-stock-indicator
             data-threshold="<?php echo esc_attr( $threshold ); ?>"
             data-stock="<?php echo esc_attr( $stock ); ?>"
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             data-color-levels="<?php echo esc_attr( $levels_json ); ?>"
             data-show-sold="<?php echo $s['show_sold_percent'] ? '1' : '0'; ?>"
             data-message-template="<?php echo esc_attr( $s['message_template'] ); ?>"
             data-sold-message="<?php echo esc_attr( $s['sold_message'] ?? '' ); ?>"
             style="<?php echo $is_variable ? 'display:none;' : ''; ?><?php echo $css; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Stock availability', 'wsb-pro' ); ?>">

            <div class="wsb-stock-indicator__bar">
                <div class="wsb-stock-indicator__fill"
                     data-wsb-si-fill
                     style="width:<?php echo esc_attr( $bar_width ); ?>%;background-color:<?php echo esc_attr( $bar_color ); ?>;"
                     role="progressbar"
                     aria-valuenow="<?php echo esc_attr( $stock ); ?>"
                     aria-valuemin="0"
                     aria-valuemax="<?php echo esc_attr( $threshold ); ?>">
                </div>
            </div>

            <p class="wsb-stock-indicator__message" data-wsb-si-message>
                <?php if ( ! empty( $icon ) ) : ?>
                    <span class="wsb-stock-indicator__icon" aria-hidden="true"><?php echo $icon; ?></span>
                <?php endif; ?>
                <?php echo esc_html( $message ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Get AJAX data.
     *
     * @param WC_Product $product Product.
     * @return array
     */
    public function get_ajax_data( $product ): array {
        return array(
            'stock_quantity' => $product->get_stock_quantity(),
            'manage_stock'   => $product->managing_stock(),
            'stock_status'   => $product->get_stock_status(),
        );
    }

    /**
     * Is above the fold.
     */
    public function is_critical(): bool {
        return true;
    }
}
