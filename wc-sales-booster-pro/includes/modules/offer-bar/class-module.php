<?php
/**
 * Sticky Offer Bar Module
 *
 * Fixed bar at top or bottom of viewport promoting an offer.
 * Reads settings from admin config stored under 'settings' and 'design' keys.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Offer_Bar {

    /**
     * Render the offer bar.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'bar_position'  => 'top',
            'text'          => __( 'Free shipping on orders over $50!', 'wsb-pro' ),
            'cta_text'      => __( 'Shop Now', 'wsb-pro' ),
            'cta_url'       => '',
            'dismissible'   => true,
            'dismiss_hours' => 24,
            'animation'     => 'slide',
            'font_size'     => '14',
            'bar_height'    => 'normal',
            'show_icon'     => true,
            'icon_type'     => 'tag',
            'cta_style'     => 'outlined',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'          => '#4F46E5',
            'text_color'        => '#FFFFFF',
            'btn_bg_color'      => '#FFFFFF',
            'btn_text_color'    => '#4F46E5',
            'btn_outline_color' => '#FFFFFF',
            'border_radius'     => '0',
        ) );

        // Validate position.
        $position = in_array( $s['bar_position'], array( 'top', 'bottom' ), true ) ? $s['bar_position'] : 'top';
        $animation = in_array( $s['animation'], array( 'slide', 'shake', 'pulse', 'none' ), true ) ? $s['animation'] : 'slide';

        // Icons.
        $icons = array(
            'tag'      => '🏷️',
            'truck'    => '🚚',
            'gift'     => '🎁',
            'star'     => '⭐',
            'fire'     => '🔥',
            'percent'  => '💰',
            'none'     => '',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon_type'] ] ?? '' ) : '';

        // Height padding.
        $height_map = array( 'compact' => '6px 48px 6px 16px', 'normal' => '10px 48px 10px 16px', 'tall' => '16px 48px 16px 16px' );
        $padding = $height_map[ $s['bar_height'] ] ?? $height_map['normal'];

        // CTA style.
        $cta_outlined = 'outlined' === $s['cta_style'];
        $outline_color = esc_attr( $d['btn_outline_color'] );
        $cta_bg = $cta_outlined ? 'transparent' : esc_attr( $d['btn_bg_color'] );
        $cta_border = $cta_outlined ? '1px solid ' . $outline_color : '1px solid ' . esc_attr( $d['btn_bg_color'] );
        $cta_color = $cta_outlined ? $outline_color : esc_attr( $d['btn_text_color'] );

        // Build inline CSS.
        $css = sprintf(
            '--wsb-ob-bg:%s;--wsb-ob-text:%s;--wsb-ob-cta-bg:%s;--wsb-ob-cta-color:%s;--wsb-ob-cta-border:%s;padding:%s;font-size:%spx;border-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            $cta_bg,
            $cta_color,
            $cta_border,
            $padding,
            absint( $s['font_size'] ),
            absint( $d['border_radius'] )
        );

        $classes = array(
            'wsb-offer-bar',
            'wsb-offer-bar--' . $position,
            'wsb-offer-bar--anim-' . $animation,
        );

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="offer_bar"
             data-wsb-offer-bar
             data-wsb-ob-position="<?php echo esc_attr( $position ); ?>"
             data-wsb-ob-dismiss-hours="<?php echo absint( $s['dismiss_hours'] ); ?>"
             style="<?php echo $css; ?>"
             role="complementary"
             aria-label="<?php esc_attr_e( 'Promotional offer', 'wsb-pro' ); ?>">

            <div class="wsb-offer-bar__inner">
                <?php if ( ! empty( $icon ) ) : ?>
                    <span class="wsb-offer-bar__icon" aria-hidden="true"><?php echo $icon; ?></span>
                <?php endif; ?>

                <span class="wsb-offer-bar__text">
                    <?php echo esc_html( $s['text'] ); ?>
                </span>

                <?php if ( ! empty( $s['cta_text'] ) ) : ?>
                <a class="wsb-offer-bar__cta"
                   href="<?php echo esc_url( $s['cta_url'] ?: '#' ); ?>"
                   style="background:var(--wsb-ob-cta-bg);color:var(--wsb-ob-cta-color);border:var(--wsb-ob-cta-border);">
                    <?php echo esc_html( $s['cta_text'] ); ?>
                </a>
                <?php endif; ?>
            </div>

            <?php if ( $s['dismissible'] ) : ?>
            <button class="wsb-offer-bar__close"
                    data-wsb-ob-close
                    type="button"
                    aria-label="<?php esc_attr_e( 'Dismiss', 'wsb-pro' ); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                </svg>
            </button>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return false;
    }
}
