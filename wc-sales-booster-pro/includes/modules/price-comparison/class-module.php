<?php
/**
 * Price Comparison Module
 *
 * Enhanced price display with strikethrough, per-unit price calculation,
 * and lowest price in last N days (EU Omnibus Directive compliance).
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Price_Comparison {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'price_comparison';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'show_strikethrough' => true,
        'show_per_unit'      => false,
        'unit_measure'       => '',
        'unit_quantity'       => 1,
        'show_price_history' => false,
        'history_days'       => 30,
        'history_label'      => 'Lowest price in last {days} days: {price}',
        'show_savings'       => true,
        'savings_format'     => 'both',
        'arrow_style'        => 'arrow',
        'colors'             => array(
            'regular'    => '#6B7280',
            'sale'       => '#111827',
            'savings'    => '#10B981',
            'per_unit'   => '#6B7280',
            'history'    => '#6B7280',
            'arrow'      => '#EF4444',
        ),
    );

    /**
     * Render the enhanced price comparison display on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $product_id  = $product->get_id();
        $is_variable = $product->is_type( 'variable' );
        $is_on_sale  = $product->is_on_sale();

        // Get prices.
        $regular_price = $product->get_regular_price();
        $sale_price    = $product->get_sale_price();
        $active_price  = $product->get_price();

        // For variable products, get price range.
        if ( $is_variable ) {
            $regular_price = $product->get_variation_regular_price( 'min' );
            $sale_price    = $product->get_variation_sale_price( 'min' );
            $active_price  = $product->get_variation_price( 'min' );
        }

        // Nothing to enhance if no price.
        if ( '' === $regular_price && '' === $active_price ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-pc-regular:%s;--wsb-pc-sale:%s;--wsb-pc-savings:%s;--wsb-pc-per-unit:%s;--wsb-pc-history:%s;--wsb-pc-arrow:%s;',
            esc_attr( $colors['regular'] ),
            esc_attr( $colors['sale'] ),
            esc_attr( $colors['savings'] ),
            esc_attr( $colors['per_unit'] ),
            esc_attr( $colors['history'] ),
            esc_attr( $colors['arrow'] )
        );

        // Calculate savings.
        $savings_amount  = 0;
        $savings_percent = 0;

        if ( $is_on_sale && is_numeric( $regular_price ) && is_numeric( $sale_price ) && (float) $regular_price > 0 ) {
            $savings_amount  = (float) $regular_price - (float) $sale_price;
            $savings_percent = round( ( $savings_amount / (float) $regular_price ) * 100 );
        }

        // Get lowest price history.
        $lowest_price = null;

        if ( $config['show_price_history'] ) {
            $lowest_price = $this->get_lowest_price( $product_id, absint( $config['history_days'] ) );
        }

        // Per-unit price calculation.
        $per_unit_text = '';

        if ( $config['show_per_unit'] && ! empty( $config['unit_measure'] ) && is_numeric( $active_price ) ) {
            $unit_qty = max( 1, (float) $config['unit_quantity'] );
            $per_unit_price = (float) $active_price / $unit_qty;
            $per_unit_text  = wc_price( $per_unit_price ) . '/' . $config['unit_measure'];
        }

        // Prepare variation data for JS.
        $variation_data = array();

        if ( $is_variable ) {
            $variation_data = array(
                'showStrikethrough' => (bool) $config['show_strikethrough'],
                'showPerUnit'       => (bool) $config['show_per_unit'],
                'unitMeasure'       => $config['unit_measure'],
                'unitQuantity'      => (float) $config['unit_quantity'],
                'showSavings'       => (bool) $config['show_savings'],
                'savingsFormat'     => $config['savings_format'],
                'currencyFormat'    => array(
                    'symbol'    => get_woocommerce_currency_symbol(),
                    'position'  => get_option( 'woocommerce_currency_pos', 'left' ),
                    'decimals'  => wc_get_price_decimals(),
                    'separator' => wc_get_price_decimal_separator(),
                    'thousand'  => wc_get_price_thousand_separator(),
                ),
            );
        }

        ?>
        <div class="wsb-price-comparison<?php echo $is_on_sale ? ' wsb-price-comparison--on-sale' : ''; ?>"
             data-wsb-module="price_comparison"
             data-wsb-price-comparison
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             <?php if ( $is_variable ) : ?>
                 data-wsb-pc-config="<?php echo esc_attr( wp_json_encode( $variation_data ) ); ?>"
             <?php endif; ?>
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Product pricing', 'wsb-pro' ); ?>">

            <?php if ( $is_on_sale && $config['show_strikethrough'] ) : ?>
                <div class="wsb-price-comparison__prices">
                    <span class="wsb-price-comparison__regular" data-wsb-pc-regular>
                        <del><?php echo wp_kses_post( wc_price( $regular_price ) ); ?></del>
                    </span>

                    <?php if ( 'arrow' === $config['arrow_style'] ) : ?>
                        <span class="wsb-price-comparison__arrow" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </span>
                    <?php endif; ?>

                    <span class="wsb-price-comparison__sale" data-wsb-pc-sale>
                        <ins><?php echo wp_kses_post( wc_price( $sale_price ) ); ?></ins>
                    </span>

                    <?php if ( $config['show_savings'] && $savings_amount > 0 ) : ?>
                        <span class="wsb-price-comparison__savings" data-wsb-pc-savings>
                            <?php echo esc_html( $this->format_savings( $savings_amount, $savings_percent, $config ) ); ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <div class="wsb-price-comparison__prices">
                    <span class="wsb-price-comparison__current" data-wsb-pc-current>
                        <?php echo wp_kses_post( wc_price( $active_price ) ); ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $per_unit_text ) ) : ?>
                <div class="wsb-price-comparison__per-unit" data-wsb-pc-per-unit>
                    <?php echo wp_kses_post( $per_unit_text ); ?>
                </div>
            <?php endif; ?>

            <?php if ( $config['show_price_history'] && null !== $lowest_price ) : ?>
                <div class="wsb-price-comparison__history" data-wsb-pc-history>
                    <?php
                    $history_text = str_replace(
                        array( '{days}', '{price}' ),
                        array( absint( $config['history_days'] ), wp_kses_post( wc_price( $lowest_price ) ) ),
                        $config['history_label']
                    );
                    echo wp_kses_post( $history_text );
                    ?>
                </div>
            <?php endif; ?>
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
            'regular_price' => $product->get_regular_price(),
            'sale_price'    => $product->get_sale_price(),
            'price'         => $product->get_price(),
            'on_sale'       => $product->is_on_sale(),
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
     * Get the lowest recorded price in the last N days.
     *
     * Reads from _price_history post meta which stores an array of
     * {date, price} entries. Falls back to current price if no history.
     *
     * @param int $product_id Product ID.
     * @param int $days       Number of days to look back.
     * @return float|null Lowest price or null if no history.
     */
    private function get_lowest_price( $product_id, $days ) {
        // Try transient cache first.
        $cache_key = 'wsb_lowest_price_' . $product_id . '_' . $days;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return (float) $cached;
        }

        $history = get_post_meta( $product_id, '_price_history', true );

        if ( ! is_array( $history ) || empty( $history ) ) {
            return null;
        }

        $cutoff_date = gmdate( 'Y-m-d', strtotime( '-' . $days . ' days' ) );
        $lowest      = null;

        foreach ( $history as $entry ) {
            if ( ! isset( $entry['date'], $entry['price'] ) ) {
                continue;
            }

            if ( $entry['date'] < $cutoff_date ) {
                continue;
            }

            $price = (float) $entry['price'];

            if ( null === $lowest || $price < $lowest ) {
                $lowest = $price;
            }
        }

        if ( null !== $lowest ) {
            // Cache for 6 hours.
            set_transient( $cache_key, $lowest, 6 * HOUR_IN_SECONDS );
        }

        return $lowest;
    }

    /**
     * Format savings display text.
     *
     * @param float  $amount  Savings amount.
     * @param int    $percent Savings percentage.
     * @param array  $config  Module configuration.
     * @return string Formatted savings text.
     */
    private function format_savings( $amount, $percent, $config ) {
        $format = isset( $config['savings_format'] ) ? $config['savings_format'] : 'both';

        switch ( $format ) {
            case 'amount':
                /* translators: %s: savings amount */
                return sprintf( __( 'Save %s', 'wsb-pro' ), wp_strip_all_tags( wc_price( $amount ) ) );

            case 'percent':
                /* translators: %d: savings percentage */
                return sprintf( __( 'Save %d%%', 'wsb-pro' ), $percent );

            case 'both':
            default:
                /* translators: 1: savings amount, 2: savings percentage */
                return sprintf(
                    __( 'Save %1$s (%2$d%%)', 'wsb-pro' ),
                    wp_strip_all_tags( wc_price( $amount ) ),
                    $percent
                );
        }
    }
}
