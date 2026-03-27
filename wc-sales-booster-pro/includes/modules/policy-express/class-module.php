<?php
/**
 * Policy Express Module
 *
 * Compact icon strip summarizing key store policies.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Policy_Express {

    private static $icons = array(
        'truck'   => '🚚',
        'refresh' => '🔄',
        'shield'  => '🛡️',
        'headset' => '🎧',
        'lock'    => '🔒',
        'star'    => '⭐',
        'check'   => '✅',
        'gift'    => '🎁',
        'clock'   => '⏰',
        'heart'   => '❤️',
        'award'   => '🏆',
        'percent' => '💰',
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'items_count'     => 4,
            'item1_icon'      => 'truck',
            'item1_text'      => __( 'Free Shipping', 'wsb-pro' ),
            'item1_tooltip'   => __( 'Free shipping on all orders', 'wsb-pro' ),
            'item2_icon'      => 'refresh',
            'item2_text'      => __( '30-Day Returns', 'wsb-pro' ),
            'item2_tooltip'   => __( 'Hassle-free returns within 30 days', 'wsb-pro' ),
            'item3_icon'      => 'shield',
            'item3_text'      => __( '1-Year Warranty', 'wsb-pro' ),
            'item3_tooltip'   => __( 'Full manufacturer warranty', 'wsb-pro' ),
            'item4_icon'      => 'headset',
            'item4_text'      => __( '24/7 Support', 'wsb-pro' ),
            'item4_tooltip'   => __( 'Contact us anytime', 'wsb-pro' ),
            'item5_icon'      => 'check',
            'item5_text'      => '',
            'item5_tooltip'   => '',
            'item6_icon'      => 'gift',
            'item6_text'      => '',
            'item6_tooltip'   => '',
            'show_tooltips'   => true,
            'size'            => 'medium',
            'width'           => 'auto',
            'margin_top'      => 10,
            'margin_bottom'   => 10,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'layout'        => 'horizontal',
            'separator'     => 'pipe',
            'style'         => 'clean',
            'text_color'    => '#374151',
            'icon_color'    => '#6366F1',
            'bg_color'      => 'transparent',
            'border_color'  => '#E5E7EB',
            'border_radius' => '6',
            'font_size'     => '13',
            'padding'       => '8px 0',
        ) );

        // Build items.
        $items = array();
        $count = min( 6, absint( $s['items_count'] ) );
        for ( $i = 1; $i <= $count; $i++ ) {
            $text = $s[ "item{$i}_text" ] ?? '';
            if ( empty( $text ) ) continue;
            $items[] = array(
                'icon'    => $s[ "item{$i}_icon" ] ?? 'check',
                'text'    => $text,
                'tooltip' => $s[ "item{$i}_tooltip" ] ?? '',
            );
        }

        if ( empty( $items ) ) return;

        $layout_class = 'wsb-pe--' . sanitize_html_class( $d['layout'] );
        $sep_class    = 'wsb-pe--sep-' . sanitize_html_class( $d['separator'] );
        $style_class  = 'wsb-pe--style-' . sanitize_html_class( $d['style'] );
        $size_class   = 'wsb-pe--size-' . sanitize_html_class( $s['size'] );
        $width_css    = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-pe-text:%s;--wsb-pe-icon:%s;--wsb-pe-bg:%s;--wsb-pe-border:%s;font-size:%spx;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ),
            absint( $d['font_size'] ),
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-pe <?php echo esc_attr( trim( "$layout_class $sep_class $style_class $size_class" ) ); ?>"
             data-wsb-module="policy_express"
             style="<?php echo $css; ?>">
            <?php foreach ( $items as $i => $item ) :
                $emoji   = self::$icons[ $item['icon'] ] ?? '✅';
                $tooltip = $s['show_tooltips'] ? ( $item['tooltip'] ?? '' ) : '';
            ?>
                <?php if ( $i > 0 ) : ?><span class="wsb-pe__sep"></span><?php endif; ?>
                <div class="wsb-pe__item"<?php if ( $tooltip ) echo ' title="' . esc_attr( $tooltip ) . '"'; ?>>
                    <span class="wsb-pe__icon"><?php echo $emoji; ?></span>
                    <span class="wsb-pe__text"><?php echo esc_html( $item['text'] ); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }
}
