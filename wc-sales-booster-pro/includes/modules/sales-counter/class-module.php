<?php
/**
 * Sales Counter Module
 *
 * Shows "1,247 people already bought this" using WooCommerce total_sales.
 * Reads settings from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Sales_Counter {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'message'       => __( '{count} customers bought this product', 'wsb-pro' ),
            'format'        => 'exact',
            'base_offset'   => 0,
            'min_to_show'   => 1,
            'icon'          => 'check',
            'show_icon'     => true,
            'size'          => 'medium',
            'width'         => 'auto',
            'margin_top'    => 6,
            'margin_bottom' => 6,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'text_color'    => '#166534',
            'icon_color'    => '#22C55E',
            'bg_color'      => '#F0FDF4',
            'border'        => 'none',
            'border_color'  => '#BBF7D0',
            'border_radius' => '6',
            'font_size'     => '13',
            'font_weight'   => '600',
            'padding'       => '6px 10px',
        ) );

        $total = (int) $product->get_total_sales() + absint( $s['base_offset'] );
        if ( $total < absint( $s['min_to_show'] ) ) {
            return;
        }

        $formatted = $this->format_count( $total, $s['format'] );
        $message   = str_replace( '{count}', $formatted, $s['message'] );

        $icons = array(
            'check'  => '✅',
            'bag'    => '🛍️',
            'people' => '👥',
            'star'   => '⭐',
            'fire'   => '🔥',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '' ) : '';

        $size_class = 'wsb-sales-counter--size-' . sanitize_html_class( $s['size'] );
        $width_css  = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );
        $border_css = 'none' !== $d['border'] ? '1px ' . esc_attr( $d['border'] ) . ' ' . esc_attr( $d['border_color'] ) : 'none';

        $css = sprintf(
            '--wsb-slc-text:%s;--wsb-slc-icon:%s;--wsb-slc-bg:%s;font-size:%spx;font-weight:%s;border:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['bg_color'] ),
            absint( $d['font_size'] ),
            esc_attr( $d['font_weight'] ),
            $border_css,
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-sales-counter <?php echo esc_attr( $size_class ); ?>"
             data-wsb-module="sales_counter"
             style="<?php echo $css; ?>"
             role="status">

            <?php if ( ! empty( $icon ) ) : ?>
            <span class="wsb-sales-counter__icon" aria-hidden="true"><?php echo $icon; ?></span>
            <?php endif; ?>

            <span class="wsb-sales-counter__text"><?php echo esc_html( $message ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'count' => (int) $product->get_total_sales() );
    }

    public function is_critical(): bool {
        return true;
    }

    private function format_count( int $count, string $format ): string {
        if ( 'rounded' === $format ) {
            if ( $count >= 1000000 ) return round( $count / 1000000, 1 ) . 'M';
            if ( $count >= 1000 ) return round( $count / 1000, 1 ) . 'K';
            if ( $count >= 100 ) return (string) ( (int) round( $count / 10 ) * 10 ) . '+';
            return (string) $count;
        }
        if ( 'friendly' === $format ) {
            return number_format( $count );
        }
        return (string) $count;
    }
}
