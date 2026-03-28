<?php
/**
 * Price Comparison Module
 *
 * Enhanced price display: strikethrough, savings, per-unit price, price history.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Price_Comparison {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'show_savings'       => true,
            'savings_text'       => __( 'Save {amount} ({percent}%)', 'wsb-pro' ),
            'show_per_unit'      => false,
            'unit_measure'       => '',
            'unit_quantity'      => 1,
            'per_unit_text'      => __( '{price}/{unit}', 'wsb-pro' ),
            'show_price_history' => false,
            'history_days'       => 30,
            'history_text'       => __( 'Lowest price in last {days} days: {price}', 'wsb-pro' ),
            'show_arrow'         => true,
            'size'               => 'medium',
            'margin_top'         => 6,
            'margin_bottom'      => 6,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'regular_color'  => '#6B7280',
            'sale_color'     => '#111827',
            'savings_color'  => '#059669',
            'savings_bg'     => '#ECFDF5',
            'per_unit_color' => '#6B7280',
            'history_color'  => '#6B7280',
            'arrow_color'    => '#EF4444',
            'sale_size'      => '22',
            'regular_size'   => '14',
        ) );

        $regular = $product->get_regular_price();
        $sale    = $product->get_sale_price();
        $active  = $product->get_price();
        $on_sale = $product->is_on_sale();
        $is_var  = $product->is_type( 'variable' );

        if ( $is_var ) {
            $regular = $product->get_variation_regular_price( 'min' );
            $sale    = $product->get_variation_sale_price( 'min' );
            $active  = $product->get_variation_price( 'min' );
        }

        if ( '' === $regular && '' === $active ) return;

        // Savings.
        $sv_amt = 0; $sv_pct = 0;
        if ( $on_sale && is_numeric( $regular ) && is_numeric( $sale ) && (float) $regular > 0 ) {
            $sv_amt = (float) $regular - (float) $sale;
            $sv_pct = round( ( $sv_amt / (float) $regular ) * 100 );
        }

        $savings_label = str_replace(
            array( '{amount}', '{percent}' ),
            array( wp_strip_all_tags( wc_price( $sv_amt ) ), $sv_pct ),
            $s['savings_text']
        );

        // Per-unit.
        $per_unit = '';
        if ( $s['show_per_unit'] && ! empty( $s['unit_measure'] ) && is_numeric( $active ) ) {
            $uqty = max( 1, (float) $s['unit_quantity'] );
            $per_unit = str_replace(
                array( '{price}', '{unit}' ),
                array( wp_strip_all_tags( wc_price( (float) $active / $uqty ) ), $s['unit_measure'] ),
                $s['per_unit_text']
            );
        }

        // Price history.
        $history = '';
        if ( $s['show_price_history'] ) {
            $lowest = $this->get_lowest( $product->get_id(), absint( $s['history_days'] ) );
            if ( null !== $lowest ) {
                $history = str_replace(
                    array( '{days}', '{price}' ),
                    array( $s['history_days'], wp_strip_all_tags( wc_price( $lowest ) ) ),
                    $s['history_text']
                );
            }
        }

        $size_class = 'wsb-pc--size-' . sanitize_html_class( $s['size'] );

        $css = sprintf(
            '--wsb-pc-regular:%s;--wsb-pc-sale:%s;--wsb-pc-savings:%s;--wsb-pc-savings-bg:%s;--wsb-pc-per-unit:%s;--wsb-pc-history:%s;--wsb-pc-arrow:%s;--wsb-pc-sale-size:%spx;--wsb-pc-regular-size:%spx;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['regular_color'] ), esc_attr( $d['sale_color'] ),
            esc_attr( $d['savings_color'] ), esc_attr( $d['savings_bg'] ),
            esc_attr( $d['per_unit_color'] ), esc_attr( $d['history_color'] ),
            esc_attr( $d['arrow_color'] ), absint( $d['sale_size'] ),
            absint( $d['regular_size'] ), absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] )
        );

        ?>
        <div class="wsb-pc <?php echo esc_attr( $size_class ); ?><?php echo $on_sale ? ' wsb-pc--on-sale' : ''; ?>"
             data-wsb-module="price_comparison"
             style="<?php echo $css; ?>">

            <?php if ( $on_sale ) : ?>
            <div class="wsb-pc__prices">
                <span class="wsb-pc__regular"><del><?php echo wp_kses_post( wc_price( $regular ) ); ?></del></span>
                <?php if ( $s['show_arrow'] ) : ?>
                <span class="wsb-pc__arrow">→</span>
                <?php endif; ?>
                <span class="wsb-pc__sale"><?php echo wp_kses_post( wc_price( $sale ) ); ?></span>
                <?php if ( $s['show_savings'] && $sv_amt > 0 ) : ?>
                <span class="wsb-pc__savings"><?php echo esc_html( $savings_label ); ?></span>
                <?php endif; ?>
            </div>
            <?php else : ?>
            <div class="wsb-pc__prices">
                <span class="wsb-pc__current"><?php echo wp_kses_post( wc_price( $active ) ); ?></span>
            </div>
            <?php endif; ?>

            <?php if ( ! empty( $per_unit ) ) : ?>
            <div class="wsb-pc__per-unit"><?php echo esc_html( $per_unit ); ?></div>
            <?php endif; ?>

            <?php if ( ! empty( $history ) ) : ?>
            <div class="wsb-pc__history"><?php echo esc_html( $history ); ?></div>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'on_sale' => $product->is_on_sale() );
    }

    public function is_critical(): bool { return true; }

    private function get_lowest( int $pid, int $days ): ?float {
        $key = 'wsb_lowest_' . $pid . '_' . $days;
        $c   = get_transient( $key );
        if ( false !== $c ) return (float) $c;

        $history = get_post_meta( $pid, '_price_history', true );
        if ( ! is_array( $history ) ) return null;

        $cutoff = gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );
        $low    = null;
        foreach ( $history as $e ) {
            if ( ! isset( $e['date'], $e['price'] ) || $e['date'] < $cutoff ) continue;
            $p = (float) $e['price'];
            if ( null === $low || $p < $low ) $low = $p;
        }

        if ( null !== $low ) set_transient( $key, $low, 6 * HOUR_IN_SECONDS );
        return $low;
    }
}
