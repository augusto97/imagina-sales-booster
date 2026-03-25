<?php
/**
 * Stock Indicator Module
 *
 * Shows a visual progress bar when stock is below a configurable threshold.
 * Dynamically updates for variable products on variation change.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Stock_Indicator {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'stock_indicator';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'threshold'            => 15,
        'message_template'     => '{stock} left in stock',
        'show_sold_percentage' => false,
        'sold_message'         => '{percent}% sold — only {stock} left',
        'color_levels'         => array(
            'high'             => array( 'min' => 11, 'color' => '#10B981' ),
            'medium'           => array( 'min' => 5,  'color' => '#F59E0B' ),
            'low'              => array( 'min' => 0,  'color' => '#EF4444' ),
        ),
        'bar_height'           => '8px',
        'animate'              => true,
        'colors'               => array(
            'background'       => '#e5e7eb',
            'text'             => '#374151',
        ),
    );

    /**
     * Render the stock indicator on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $color_levels = wp_parse_args(
            isset( $config['color_levels'] ) ? $config['color_levels'] : array(),
            $this->defaults['color_levels']
        );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $threshold   = absint( $config['threshold'] );
        $is_variable = $product->is_type( 'variable' );

        // For simple products, get stock data now.
        $stock_quantity = $product->get_stock_quantity();
        $manage_stock   = $product->managing_stock();

        // Do not render if stock management is off and not variable.
        if ( ! $is_variable && ! $manage_stock ) {
            return;
        }

        // For simple products, check threshold.
        if ( ! $is_variable && ( null === $stock_quantity || $stock_quantity > $threshold ) ) {
            return;
        }

        $bar_color  = $this->get_bar_color( $stock_quantity, $color_levels );
        $bar_width  = $this->get_bar_width( $stock_quantity, $threshold );
        $message    = $this->build_message( $stock_quantity, $threshold, $config );

        $inline_style = sprintf(
            '--wsb-si-bg:%s;--wsb-si-text:%s;--wsb-si-fill:%s;--wsb-si-height:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $bar_color ),
            esc_attr( $config['bar_height'] )
        );

        // Encode color levels as JSON for JS use.
        $levels_json = wp_json_encode( $color_levels );

        ?>
        <div class="wsb-stock-indicator<?php echo $config['animate'] ? ' wsb-stock-indicator--animate' : ''; ?>"
             data-wsb-module="stock_indicator"
             data-wsb-stock-indicator
             data-threshold="<?php echo esc_attr( $threshold ); ?>"
             data-stock="<?php echo esc_attr( $stock_quantity ); ?>"
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             data-color-levels="<?php echo esc_attr( $levels_json ); ?>"
             data-show-sold="<?php echo $config['show_sold_percentage'] ? '1' : '0'; ?>"
             data-message-template="<?php echo esc_attr( $config['message_template'] ); ?>"
             data-sold-message="<?php echo esc_attr( $config['sold_message'] ); ?>"
             style="<?php echo $is_variable ? 'display:none;' : ''; ?><?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Stock availability indicator', 'wsb-pro' ); ?>">

            <div class="wsb-stock-indicator__bar">
                <div class="wsb-stock-indicator__fill"
                     data-wsb-si-fill
                     style="width:<?php echo esc_attr( $bar_width ); ?>%;background-color:<?php echo esc_attr( $bar_color ); ?>;"
                     role="progressbar"
                     aria-valuenow="<?php echo esc_attr( $stock_quantity ); ?>"
                     aria-valuemin="0"
                     aria-valuemax="<?php echo esc_attr( $threshold ); ?>">
                </div>
            </div>

            <p class="wsb-stock-indicator__message" data-wsb-si-message>
                <span class="wsb-stock-indicator__icon" aria-hidden="true">&#128293;</span>
                <?php echo esc_html( $message ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array(
            'stock_quantity' => $product->get_stock_quantity(),
            'manage_stock'   => $product->managing_stock(),
            'stock_status'   => $product->get_stock_status(),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return true;
    }

    /**
     * Determine the bar color based on stock quantity and levels.
     *
     * @param int|null $stock  Current stock quantity.
     * @param array    $levels Color level thresholds.
     * @return string Hex color code.
     */
    private function get_bar_color( $stock, $levels ) {
        if ( null === $stock ) {
            return $levels['high']['color'];
        }

        if ( $stock >= $levels['high']['min'] ) {
            return $levels['high']['color'];
        }

        if ( $stock >= $levels['medium']['min'] ) {
            return $levels['medium']['color'];
        }

        return $levels['low']['color'];
    }

    /**
     * Calculate the bar width as a percentage.
     *
     * @param int|null $stock     Current stock.
     * @param int      $threshold Maximum threshold.
     * @return float Percentage 0-100.
     */
    private function get_bar_width( $stock, $threshold ) {
        if ( null === $stock || $threshold <= 0 ) {
            return 0;
        }

        $width = ( $stock / $threshold ) * 100;

        return max( 0, min( 100, round( $width, 1 ) ) );
    }

    /**
     * Build the display message from template.
     *
     * @param int|null $stock     Current stock quantity.
     * @param int      $threshold Threshold.
     * @param array    $config    Module config.
     * @return string
     */
    private function build_message( $stock, $threshold, $config ) {
        $stock_val = null === $stock ? 0 : $stock;

        if ( $config['show_sold_percentage'] && $threshold > 0 ) {
            $sold_percent = round( ( ( $threshold - $stock_val ) / $threshold ) * 100 );
            $sold_percent = max( 0, min( 100, $sold_percent ) );
            $template = $config['sold_message'];

            return str_replace(
                array( '{percent}', '{stock}' ),
                array( $sold_percent, $stock_val ),
                $template
            );
        }

        return str_replace( '{stock}', $stock_val, $config['message_template'] );
    }
}
