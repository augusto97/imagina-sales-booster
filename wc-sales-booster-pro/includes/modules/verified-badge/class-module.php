<?php
/**
 * Verified Badge Module
 *
 * Shows "Official Store" / "Verified Seller" badge near product title.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Verified_Badge {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'badge_text'    => __( 'Official Store', 'wsb-pro' ),
            'tooltip'       => __( 'This is an authorized seller', 'wsb-pro' ),
            'show_tooltip'  => true,
            'icon'          => 'verified',
            'show_icon'     => true,
            'size'          => 'medium',
            'margin_top'    => 4,
            'margin_bottom' => 4,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'pill',
            'bg_color'      => '#EFF6FF',
            'text_color'    => '#1D4ED8',
            'icon_color'    => '#2563EB',
            'border_color'  => '#BFDBFE',
            'border_radius' => '20',
            'font_size'     => '12',
            'font_weight'   => '600',
            'padding'       => '3px 10px',
        ) );

        if ( empty( $s['badge_text'] ) ) return;

        $icons = array(
            'verified' => '✓',
            'shield'   => '🛡️',
            'star'     => '⭐',
            'check'    => '✅',
            'crown'    => '👑',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '✓' ) : '';

        $style_class = 'wsb-vb--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-vb--size-' . sanitize_html_class( $s['size'] );
        $tooltip     = ( $s['show_tooltip'] ?? true ) ? ( $s['tooltip'] ?? '' ) : '';

        $css = sprintf(
            '--wsb-vb-bg:%s;--wsb-vb-text:%s;--wsb-vb-icon:%s;--wsb-vb-border:%s;border-radius:%spx;font-size:%spx;font-weight:%s;padding:%s;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ), esc_attr( $d['border_color'] ),
            absint( $d['border_radius'] ), absint( $d['font_size'] ),
            esc_attr( $d['font_weight'] ), esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );

        ?>
        <div class="wsb-vb <?php echo esc_attr( trim( "$style_class $size_class" ) ); ?><?php echo $tooltip ? ' wsb-vb--has-tip' : ''; ?>"
             data-wsb-module="verified_badge"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $icon ) ) : ?>
            <span class="wsb-vb__icon"><?php echo $icon; ?></span>
            <?php endif; ?>

            <span class="wsb-vb__text"><?php echo esc_html( $s['badge_text'] ); ?></span>

            <?php if ( $tooltip ) : ?>
            <span class="wsb-vb__tip"><?php echo esc_html( $tooltip ); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return true; }
}
