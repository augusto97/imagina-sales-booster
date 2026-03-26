<?php
/**
 * Quantity Discounts Module
 *
 * Displays a table of price tiers by quantity with unit price,
 * discount percentage, and total savings. Highlights the tier
 * matching the current quantity selection.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Quantity_Discounts {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'quantity_discounts';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'tiers'             => array(),
        'table_style'       => 'striped', // striped | bordered | minimal
        'highlight_current' => true,
        'message'           => '',
        'heading'           => '',
        'colors'            => array(
            'background'       => '#ffffff',
            'border'           => '#e2e8f0',
            'header_bg'        => '#f8fafc',
            'header_text'      => '#374151',
            'text'             => '#1e293b',
            'highlight_bg'     => '#eef2ff',
            'highlight_border' => '#6366f1',
        ),
    );

    /**
     * Get default tiers for demonstration.
     *
     * @param float $regular_price The product regular price.
     * @return array
     */
    private function get_default_tiers( $regular_price ) {
        if ( $regular_price <= 0 ) {
            return array();
        }

        return array(
            array(
                'min_qty' => 1,
                'price'   => $regular_price,
                'label'   => '',
            ),
            array(
                'min_qty' => 3,
                'price'   => round( $regular_price * 0.95, 2 ),
                'label'   => __( 'Save 5%', 'wsb-pro' ),
            ),
            array(
                'min_qty' => 5,
                'price'   => round( $regular_price * 0.90, 2 ),
                'label'   => __( 'Save 10%', 'wsb-pro' ),
            ),
            array(
                'min_qty' => 10,
                'price'   => round( $regular_price * 0.85, 2 ),
                'label'   => __( 'Save 15%', 'wsb-pro' ),
            ),
        );
    }

    /**
     * Render the quantity discount table on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $regular_price = floatval( $product->get_regular_price() );

        $tiers = ! empty( $config['tiers'] ) ? $config['tiers'] : $this->get_default_tiers( $regular_price );

        if ( empty( $tiers ) || $regular_price <= 0 ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $heading = ! empty( $config['heading'] )
            ? $config['heading']
            : __( 'Quantity Discounts', 'wsb-pro' );

        $message = ! empty( $config['message'] )
            ? $config['message']
            : __( 'Buy more, save more!', 'wsb-pro' );

        $table_style       = esc_attr( $config['table_style'] );
        $highlight_current = (bool) $config['highlight_current'];

        $inline_style = sprintf(
            '--wsb-qd-bg:%s;--wsb-qd-border:%s;--wsb-qd-header-bg:%s;--wsb-qd-header-text:%s;--wsb-qd-text:%s;--wsb-qd-hl-bg:%s;--wsb-qd-hl-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['header_bg'] ),
            esc_attr( $colors['header_text'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['highlight_bg'] ),
            esc_attr( $colors['highlight_border'] )
        );

        $tiers_json = wp_json_encode( array(
            'tiers'            => $tiers,
            'regular_price'    => $regular_price,
            'highlight'        => $highlight_current,
            'currency_symbol'  => get_woocommerce_currency_symbol(),
        ) );

        ?>
        <div class="wsb-quantity-discounts wsb-quantity-discounts--<?php echo $table_style; ?>"
             data-wsb-module="quantity_discounts"
             data-wsb-qd-config="<?php echo esc_attr( $tiers_json ); ?>"
             style="<?php echo $inline_style; ?>">

            <h4 class="wsb-quantity-discounts__heading">
                <?php echo esc_html( $heading ); ?>
            </h4>

            <?php if ( $message ) : ?>
            <p class="wsb-quantity-discounts__message">
                <?php echo esc_html( $message ); ?>
            </p>
            <?php endif; ?>

            <table class="wsb-quantity-discounts__table">
                <thead>
                    <tr>
                        <th class="wsb-quantity-discounts__th"><?php esc_html_e( 'Quantity', 'wsb-pro' ); ?></th>
                        <th class="wsb-quantity-discounts__th"><?php esc_html_e( 'Unit Price', 'wsb-pro' ); ?></th>
                        <th class="wsb-quantity-discounts__th"><?php esc_html_e( 'Discount', 'wsb-pro' ); ?></th>
                        <th class="wsb-quantity-discounts__th"><?php esc_html_e( 'You Save', 'wsb-pro' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $tiers as $index => $tier ) :
                        $tier_price   = floatval( $tier['price'] );
                        $min_qty      = absint( $tier['min_qty'] );
                        $discount_pct = $regular_price > 0 ? round( ( 1 - $tier_price / $regular_price ) * 100, 1 ) : 0;
                        $savings      = ( $regular_price - $tier_price ) * $min_qty;
                    ?>
                    <tr class="wsb-quantity-discounts__row" data-wsb-qd-min="<?php echo esc_attr( $min_qty ); ?>">
                        <td class="wsb-quantity-discounts__td wsb-quantity-discounts__td--qty">
                            <?php
                            $next_tier = isset( $tiers[ $index + 1 ] ) ? $tiers[ $index + 1 ] : null;
                            if ( $next_tier ) {
                                printf( '%d – %d', $min_qty, absint( $next_tier['min_qty'] ) - 1 );
                            } else {
                                printf( '%d+', $min_qty );
                            }
                            ?>
                            <?php if ( ! empty( $tier['label'] ) ) : ?>
                                <span class="wsb-quantity-discounts__label"><?php echo esc_html( $tier['label'] ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="wsb-quantity-discounts__td wsb-quantity-discounts__td--price">
                            <?php echo wp_kses_post( wc_price( $tier_price ) ); ?>
                        </td>
                        <td class="wsb-quantity-discounts__td wsb-quantity-discounts__td--discount">
                            <?php if ( $discount_pct > 0 ) : ?>
                                <?php printf( '%s%%', esc_html( $discount_pct ) ); ?>
                            <?php else : ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                        <td class="wsb-quantity-discounts__td wsb-quantity-discounts__td--savings">
                            <?php if ( $savings > 0 ) : ?>
                                <?php echo wp_kses_post( wc_price( $savings ) ); ?>
                            <?php else : ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
