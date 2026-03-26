<?php
/**
 * Savings Calculator Module
 *
 * Shows savings amount and percentage when a product is on sale.
 * For variable products, displays a savings range across all variations.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Savings_Calculator {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'savings_calculator';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'message_format' => 'You save {savings_amount} ({savings_percent}%)',
        'show_amount'    => true,
        'show_percent'   => true,
        'icon'           => 'tag',  // tag | discount | none
        'colors'         => array(
            'background' => '#ecfdf5',
            'text'       => '#065f46',
            'accent'     => '#10B981',
            'icon'       => '#10B981',
        ),
    );

    /**
     * Render the savings calculator on the frontend.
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

        // Product must be on sale.
        if ( ! $product->is_on_sale() ) {
            return;
        }

        $is_variable = $product->is_type( 'variable' );
        $savings_data = $this->calculate_savings( $product );

        if ( empty( $savings_data ) ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-sc-bg:%s;--wsb-sc-text:%s;--wsb-sc-accent:%s;--wsb-sc-icon:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['icon'] )
        );

        // Build the display message.
        $message = $this->build_message( $savings_data, $config );

        // Icon SVG.
        $icon_html = $this->get_icon( $config['icon'] );

        // Prepare data for JS (variable products).
        $js_data = '';
        if ( $is_variable ) {
            $variation_prices = $this->get_variation_prices( $product );
            $js_data = wp_json_encode( array(
                'variations'    => $variation_prices,
                'messageFormat' => $config['message_format'],
                'showAmount'    => $config['show_amount'],
                'showPercent'   => $config['show_percent'],
                'currencyArgs'  => $this->get_currency_args(),
            ) );
        }

        ?>
        <div class="wsb-savings"
             data-wsb-module="savings_calculator"
             data-wsb-savings
             data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             <?php if ( $is_variable ) : ?>
             data-savings-config="<?php echo esc_attr( $js_data ); ?>"
             <?php endif; ?>
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Product savings', 'wsb-pro' ); ?>">

            <?php if ( ! empty( $icon_html ) ) : ?>
            <span class="wsb-savings__icon" aria-hidden="true">
                <?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is hardcoded ?>
            </span>
            <?php endif; ?>

            <span class="wsb-savings__text" data-wsb-savings-text>
                <?php echo esc_html( $message ); ?>
            </span>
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
        $savings_data = $this->calculate_savings( $product );

        return array(
            'on_sale' => $product->is_on_sale(),
            'savings' => $savings_data,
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
     * Calculate savings for a product.
     *
     * @param WC_Product $product The product.
     * @return array|null Savings data or null if not on sale.
     */
    private function calculate_savings( $product ) {
        if ( ! $product->is_on_sale() ) {
            return null;
        }

        if ( $product->is_type( 'variable' ) ) {
            return $this->calculate_variable_savings( $product );
        }

        $regular_price = (float) $product->get_regular_price();
        $sale_price    = (float) $product->get_sale_price();

        if ( $regular_price <= 0 ) {
            return null;
        }

        $savings_amount  = $regular_price - $sale_price;
        $savings_percent = round( ( $savings_amount / $regular_price ) * 100 );

        return array(
            'type'            => 'simple',
            'savings_amount'  => $savings_amount,
            'savings_percent' => $savings_percent,
            'regular_price'   => $regular_price,
            'sale_price'      => $sale_price,
            'formatted_amount' => wp_strip_all_tags( wc_price( $savings_amount ) ),
        );
    }

    /**
     * Calculate savings range for variable products.
     *
     * @param WC_Product_Variable $product The variable product.
     * @return array|null
     */
    private function calculate_variable_savings( $product ) {
        $variation_prices = $product->get_variation_prices( true );

        if ( empty( $variation_prices['regular_price'] ) || empty( $variation_prices['sale_price'] ) ) {
            return null;
        }

        $min_savings = PHP_FLOAT_MAX;
        $max_savings = 0;
        $min_percent = 100;
        $max_percent = 0;

        foreach ( $variation_prices['regular_price'] as $variation_id => $regular_price ) {
            $regular = (float) $regular_price;
            $sale    = isset( $variation_prices['sale_price'][ $variation_id ] )
                ? (float) $variation_prices['sale_price'][ $variation_id ]
                : $regular;

            if ( $regular <= 0 || $sale >= $regular ) {
                continue;
            }

            $savings = $regular - $sale;
            $percent = round( ( $savings / $regular ) * 100 );

            $min_savings = min( $min_savings, $savings );
            $max_savings = max( $max_savings, $savings );
            $min_percent = min( $min_percent, $percent );
            $max_percent = max( $max_percent, $percent );
        }

        if ( $max_savings <= 0 ) {
            return null;
        }

        $is_range = abs( $min_savings - $max_savings ) > 0.01;

        return array(
            'type'            => 'variable',
            'is_range'        => $is_range,
            'min_savings'     => $min_savings,
            'max_savings'     => $max_savings,
            'min_percent'     => $min_percent,
            'max_percent'     => $max_percent,
            'formatted_min'   => wp_strip_all_tags( wc_price( $min_savings ) ),
            'formatted_max'   => wp_strip_all_tags( wc_price( $max_savings ) ),
        );
    }

    /**
     * Get variation prices for JS.
     *
     * @param WC_Product_Variable $product The variable product.
     * @return array Variation ID => { regular, sale } prices.
     */
    private function get_variation_prices( $product ) {
        $prices = array();
        $children = $product->get_children();

        foreach ( $children as $variation_id ) {
            $variation = wc_get_product( $variation_id );

            if ( ! $variation || ! $variation->exists() ) {
                continue;
            }

            $regular = (float) $variation->get_regular_price();
            $sale    = $variation->get_sale_price();

            $prices[ $variation_id ] = array(
                'regular' => $regular,
                'sale'    => '' !== $sale ? (float) $sale : $regular,
            );
        }

        return $prices;
    }

    /**
     * Build display message from savings data and config.
     *
     * @param array $savings_data Calculated savings.
     * @param array $config       Module config.
     * @return string
     */
    private function build_message( $savings_data, $config ) {
        if ( 'variable' === $savings_data['type'] && $savings_data['is_range'] ) {
            $amount_str = '';
            if ( $config['show_amount'] ) {
                $amount_str = sprintf(
                    /* translators: %1$s: minimum savings, %2$s: maximum savings */
                    __( 'Save between %1$s and %2$s', 'wsb-pro' ),
                    $savings_data['formatted_min'],
                    $savings_data['formatted_max']
                );
            }

            if ( $config['show_percent'] && $config['show_amount'] ) {
                $amount_str .= sprintf( ' (%d%%–%d%%)', $savings_data['min_percent'], $savings_data['max_percent'] );
            } elseif ( $config['show_percent'] ) {
                $amount_str = sprintf(
                    /* translators: %1$d: minimum percent, %2$d: maximum percent */
                    __( 'Save %1$d%%–%2$d%%', 'wsb-pro' ),
                    $savings_data['min_percent'],
                    $savings_data['max_percent']
                );
            }

            return $amount_str;
        }

        // Simple product or variable with same savings across all variations.
        $formatted_amount = isset( $savings_data['formatted_amount'] )
            ? $savings_data['formatted_amount']
            : ( isset( $savings_data['formatted_max'] ) ? $savings_data['formatted_max'] : '' );

        $percent = isset( $savings_data['savings_percent'] )
            ? $savings_data['savings_percent']
            : ( isset( $savings_data['max_percent'] ) ? $savings_data['max_percent'] : 0 );

        $message = $config['message_format'];

        // Build replacements based on what is enabled.
        $amount_display = $config['show_amount'] ? $formatted_amount : '';
        $percent_display = $config['show_percent'] ? $percent . '%' : '';

        $message = str_replace( '{savings_amount}', $amount_display, $message );
        $message = str_replace( '{savings_percent}', $percent_display, $message );
        $message = str_replace( '{regular_price}', isset( $savings_data['regular_price'] ) ? wp_strip_all_tags( wc_price( $savings_data['regular_price'] ) ) : '', $message );
        $message = str_replace( '{sale_price}', isset( $savings_data['sale_price'] ) ? wp_strip_all_tags( wc_price( $savings_data['sale_price'] ) ) : '', $message );

        // Clean up empty parentheses or dashes left when a display option is off.
        $message = preg_replace( '/\(\s*\)/', '', $message );
        $message = trim( preg_replace( '/\s{2,}/', ' ', $message ) );

        return $message;
    }

    /**
     * Get the icon HTML.
     *
     * @param string $icon Icon type: tag, discount, or none.
     * @return string SVG HTML or empty.
     */
    private function get_icon( $icon ) {
        if ( 'none' === $icon ) {
            return '';
        }

        if ( 'discount' === $icon ) {
            return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="2"/><circle cx="15" cy="15" r="2"/><line x1="7.5" y1="16.5" x2="16.5" y2="7.5"/><path d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg>';
        }

        // Default: tag icon.
        return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>';
    }

    /**
     * Get WooCommerce currency formatting args for JS.
     *
     * @return array
     */
    private function get_currency_args() {
        return array(
            'symbol'           => get_woocommerce_currency_symbol(),
            'decimal_sep'      => wc_get_price_decimal_separator(),
            'thousand_sep'     => wc_get_price_thousand_separator(),
            'decimals'         => wc_get_price_decimals(),
            'price_format'     => get_woocommerce_price_format(),
        );
    }
}
