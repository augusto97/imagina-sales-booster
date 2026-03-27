<?php
/**
 * Guarantee Box Module
 *
 * Visual block with icons + text for store guarantees.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Guarantee_Box {

    private static $icons = array(
        'local_shipping' => '🚚',
        'replay'         => '🔄',
        'lock'           => '🔒',
        'headset_mic'    => '🎧',
        'verified'       => '✅',
        'star'           => '⭐',
        'thumb_up'       => '👍',
        'shield'         => '🛡️',
        'gift'           => '🎁',
        'clock'          => '⏰',
        'heart'          => '❤️',
        'award'          => '🏆',
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'item1_icon'  => 'local_shipping',
            'item1_title' => __( 'Free Shipping', 'wsb-pro' ),
            'item1_desc'  => __( 'Free shipping on all orders', 'wsb-pro' ),
            'item2_icon'  => 'replay',
            'item2_title' => __( 'Easy Returns', 'wsb-pro' ),
            'item2_desc'  => __( '30-day money-back guarantee', 'wsb-pro' ),
            'item3_icon'  => 'lock',
            'item3_title' => __( 'Secure Payment', 'wsb-pro' ),
            'item3_desc'  => __( 'SSL encrypted checkout', 'wsb-pro' ),
            'item4_icon'  => 'headset_mic',
            'item4_title' => __( '24/7 Support', 'wsb-pro' ),
            'item4_desc'  => __( 'We\'re here to help', 'wsb-pro' ),
            'items_count' => 4,
            'show_desc'   => true,
            'size'        => 'medium',
            'width'       => 'auto',
            'margin_top'  => 12,
            'margin_bottom' => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'layout'        => 'horizontal',
            'style'         => 'card',
            'bg_color'      => '#F8FAF9',
            'border_color'  => '#E2E8F0',
            'icon_color'    => '#10B981',
            'title_color'   => '#1E293B',
            'desc_color'    => '#64748B',
            'border_radius' => '8',
            'padding'       => '14px',
            'icon_size'     => '24',
        ) );

        // Build items from settings.
        $items = array();
        $count = min( 6, absint( $s['items_count'] ) );
        for ( $i = 1; $i <= $count; $i++ ) {
            $title = $s[ "item{$i}_title" ] ?? '';
            if ( empty( $title ) ) continue;
            $items[] = array(
                'icon'        => $s[ "item{$i}_icon" ] ?? 'verified',
                'custom_icon' => $s[ "item{$i}_custom_icon" ] ?? '',
                'title'       => $title,
                'desc'        => $s[ "item{$i}_desc" ] ?? '',
            );
        }

        if ( empty( $items ) ) return;

        $layout_class = 'wsb-guarantee--' . sanitize_html_class( $d['layout'] );
        $style_class  = 'wsb-guarantee--style-' . sanitize_html_class( $d['style'] );
        $size_class   = 'wsb-guarantee--size-' . sanitize_html_class( $s['size'] );
        $width_css    = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-gb-bg:%s;--wsb-gb-border:%s;--wsb-gb-icon:%s;--wsb-gb-title:%s;--wsb-gb-desc:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['title_color'] ),
            esc_attr( $d['desc_color'] ),
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-guarantee <?php echo esc_attr( trim( $layout_class . ' ' . $style_class . ' ' . $size_class ) ); ?>"
             data-wsb-module="guarantee_box"
             style="<?php echo $css; ?>">

            <?php foreach ( $items as $item ) :
                $custom = $item['custom_icon'] ?? '';
                $emoji  = self::$icons[ $item['icon'] ] ?? '✅';
                $isize  = absint( $d['icon_size'] );
            ?>
            <div class="wsb-guarantee__item">
                <?php if ( ! empty( $custom ) ) : ?>
                    <?php if ( strpos( trim( $custom ), '<svg' ) !== false ) : ?>
                        <span class="wsb-guarantee__icon wsb-guarantee__icon--svg" style="width:<?php echo $isize; ?>px;height:<?php echo $isize; ?>px"><?php echo wp_kses( $custom, self::allowed_svg_tags() ); ?></span>
                    <?php elseif ( strpos( $custom, 'http' ) === 0 ) : ?>
                        <span class="wsb-guarantee__icon"><img src="<?php echo esc_url( $custom ); ?>" alt="" style="width:<?php echo $isize; ?>px;height:<?php echo $isize; ?>px;object-fit:contain;" loading="lazy" /></span>
                    <?php else : ?>
                        <span class="wsb-guarantee__icon" style="font-size:<?php echo $isize; ?>px"><?php echo esc_html( $custom ); ?></span>
                    <?php endif; ?>
                <?php else : ?>
                    <span class="wsb-guarantee__icon" style="font-size:<?php echo $isize; ?>px"><?php echo $emoji; ?></span>
                <?php endif; ?>
                <div class="wsb-guarantee__text">
                    <span class="wsb-guarantee__title"><?php echo esc_html( $item['title'] ); ?></span>
                    <?php if ( $s['show_desc'] && ! empty( $item['desc'] ) ) : ?>
                    <span class="wsb-guarantee__desc"><?php echo esc_html( $item['desc'] ); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    /**
     * Allowed SVG tags and attributes for wp_kses sanitization.
     * Permits only safe SVG elements — no script, event handlers, or external refs.
     */
    private static function allowed_svg_tags(): array {
        $attrs = array(
            'class' => true, 'id' => true, 'style' => true,
            'width' => true, 'height' => true, 'viewBox' => true, 'viewbox' => true,
            'fill' => true, 'stroke' => true, 'stroke-width' => true,
            'stroke-linecap' => true, 'stroke-linejoin' => true,
            'opacity' => true, 'transform' => true,
            'cx' => true, 'cy' => true, 'r' => true, 'rx' => true, 'ry' => true,
            'x' => true, 'y' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true,
            'd' => true, 'points' => true, 'xmlns' => true, 'version' => true,
            'preserveAspectRatio' => true, 'preserveaspectratio' => true,
            'clip-rule' => true, 'fill-rule' => true, 'fill-opacity' => true,
            'stroke-opacity' => true, 'stroke-dasharray' => true, 'stroke-dashoffset' => true,
        );
        return array(
            'svg'      => $attrs,
            'path'     => $attrs,
            'circle'   => $attrs,
            'ellipse'  => $attrs,
            'rect'     => $attrs,
            'line'     => $attrs,
            'polyline' => $attrs,
            'polygon'  => $attrs,
            'g'        => $attrs,
            'defs'     => $attrs,
            'title'    => $attrs,
            'desc'     => $attrs,
            'use'      => array( 'href' => true, 'xlink:href' => true ) + $attrs,
        );
    }
}
