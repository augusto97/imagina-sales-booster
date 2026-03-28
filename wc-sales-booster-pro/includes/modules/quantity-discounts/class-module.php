<?php
/**
 * Quantity Discounts Module
 *
 * Table showing price tiers by quantity.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Quantity_Discounts {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'heading'        => __( 'Quantity Discounts', 'wsb-pro' ),
            'message'        => __( 'Buy more, save more!', 'wsb-pro' ),
            'col_qty'        => __( 'Quantity', 'wsb-pro' ),
            'col_price'      => __( 'Unit Price', 'wsb-pro' ),
            'col_discount'   => __( 'Discount', 'wsb-pro' ),
            'col_savings'    => __( 'You Save', 'wsb-pro' ),
            'tier1_qty'      => 3,
            'tier1_percent'  => 5,
            'tier2_qty'      => 5,
            'tier2_percent'  => 10,
            'tier3_qty'      => 10,
            'tier3_percent'  => 15,
            'tier4_qty'      => 0,
            'tier4_percent'  => 0,
            'tier5_qty'      => 0,
            'tier5_percent'  => 0,
            'show_savings'   => true,
            'size'           => 'medium',
            'width'          => 'auto',
            'margin_top'     => 12,
            'margin_bottom'  => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'           => 'striped',
            'bg_color'        => '#FFFFFF',
            'border_color'    => '#E5E7EB',
            'header_bg'       => '#F9FAFB',
            'header_text'     => '#374151',
            'text_color'      => '#1E293B',
            'highlight_bg'    => '#EEF2FF',
            'highlight_border' => '#6366F1',
            'discount_color'  => '#059669',
            'border_radius'   => '8',
            'padding'         => '0',
        ) );

        $regular = floatval( $product->get_regular_price() );
        if ( $regular <= 0 ) return;

        // Build tiers from settings.
        $tiers = array();
        for ( $i = 1; $i <= 5; $i++ ) {
            $qty = absint( $s["tier{$i}_qty"] ?? 0 );
            $pct = floatval( $s["tier{$i}_percent"] ?? 0 );
            if ( $qty > 0 && $pct > 0 ) {
                $tiers[] = array( 'min_qty' => $qty, 'percent' => $pct );
            }
        }

        if ( empty( $tiers ) ) return;

        // Sort by qty ascending.
        usort( $tiers, function( $a, $b ) { return $a['min_qty'] - $b['min_qty']; } );

        $style_class = 'wsb-qd--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-qd--size-' . sanitize_html_class( $s['size'] );
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-qd-bg:%s;--wsb-qd-border:%s;--wsb-qd-hdr-bg:%s;--wsb-qd-hdr-text:%s;--wsb-qd-text:%s;--wsb-qd-hl-bg:%s;--wsb-qd-hl-border:%s;--wsb-qd-discount:%s;border-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ), esc_attr( $d['border_color'] ),
            esc_attr( $d['header_bg'] ), esc_attr( $d['header_text'] ),
            esc_attr( $d['text_color'] ), esc_attr( $d['highlight_bg'] ),
            esc_attr( $d['highlight_border'] ), esc_attr( $d['discount_color'] ),
            absint( $d['border_radius'] ), absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ), $width_css
        );

        $tiers_json = wp_json_encode( array(
            'tiers' => $tiers, 'regular_price' => $regular,
            'currency_symbol' => get_woocommerce_currency_symbol(),
        ) );

        ?>
        <div class="wsb-qd <?php echo esc_attr( trim( "$style_class $size_class" ) ); ?>"
             data-wsb-module="quantity_discounts"
             data-wsb-qd-config="<?php echo esc_attr( $tiers_json ); ?>"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['heading'] ) ) : ?>
            <h4 class="wsb-qd__heading"><?php echo esc_html( $s['heading'] ); ?></h4>
            <?php endif; ?>

            <?php if ( ! empty( $s['message'] ) ) : ?>
            <p class="wsb-qd__message"><?php echo esc_html( $s['message'] ); ?></p>
            <?php endif; ?>

            <table class="wsb-qd__table">
                <thead>
                    <tr>
                        <th><?php echo esc_html( $s['col_qty'] ); ?></th>
                        <th><?php echo esc_html( $s['col_price'] ); ?></th>
                        <th><?php echo esc_html( $s['col_discount'] ); ?></th>
                        <?php if ( $s['show_savings'] ) : ?>
                        <th><?php echo esc_html( $s['col_savings'] ); ?></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $tiers as $idx => $tier ) :
                        $pct   = $tier['percent'];
                        $price = round( $regular * ( 1 - $pct / 100 ), 2 );
                        $qty   = $tier['min_qty'];
                        $save  = ( $regular - $price ) * $qty;
                        $next  = isset( $tiers[ $idx + 1 ] ) ? $tiers[ $idx + 1 ]['min_qty'] - 1 : null;
                        $range = $next ? sprintf( '%d – %d', $qty, $next ) : $qty . '+';
                    ?>
                    <tr class="wsb-qd__row" data-wsb-qd-min="<?php echo $qty; ?>">
                        <td class="wsb-qd__td wsb-qd__td--qty"><?php echo esc_html( $range ); ?></td>
                        <td class="wsb-qd__td wsb-qd__td--price"><?php echo wp_kses_post( wc_price( $price ) ); ?></td>
                        <td class="wsb-qd__td wsb-qd__td--discount"><span class="wsb-qd__pct">-<?php echo esc_html( $pct ); ?>%</span></td>
                        <?php if ( $s['show_savings'] ) : ?>
                        <td class="wsb-qd__td wsb-qd__td--savings"><?php echo wp_kses_post( wc_price( $save ) ); ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }
}
