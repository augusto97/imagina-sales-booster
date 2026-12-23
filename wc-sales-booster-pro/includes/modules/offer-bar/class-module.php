<?php
/**
 * Sticky Offer Bar Module
 *
 * Fixed bar at the top or bottom of the viewport promoting an offer.
 * - Merge tags: {free_shipping_min} (the shopper's real free-shipping
 *   minimum; the bar is not shown when the store has none) and
 *   {countdown} (time left until the optional end date; the bar is not
 *   shown once it has ended).
 * - The page makes room for it (it never covers the theme header) and
 *   other fixed bars (Sticky Add to Cart) sit next to it, not under it.
 * - "Dismiss" hides this offer for N hours; a new offer shows again.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Offer_Bar {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'bar_position'  => 'top',
            'text'          => __( 'Free shipping on orders over {free_shipping_min}', 'wsb-pro' ),
            'end_at'        => '',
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

        $text = trim( (string) $s['text'] );
        if ( '' === $text ) return;

        // {free_shipping_min}: the real minimum, or no bar at all.
        if ( false !== strpos( $text, '{free_shipping_min}' ) ) {
            require_once WSB_PLUGIN_DIR . 'includes/modules/guarantee-box/class-module.php';
            $min = WSB_Module_Guarantee_Box::free_shipping_min();
            if ( null === $min ) return;
            $text = $min > 0
                ? str_replace( '{free_shipping_min}', html_entity_decode( wp_strip_all_tags( wc_price( $min ) ), ENT_QUOTES, 'UTF-8' ), $text )
                : __( 'Free shipping on all orders', 'wsb-pro' );
        }

        // Optional end date (store time zone): after it, no bar.
        $end = self::end_timestamp( (string) $s['end_at'] );
        if ( $end && $end <= time() ) return;
        if ( false !== strpos( $text, '{countdown}' ) && ! $end ) {
            $text = trim( str_replace( '{countdown}', '', $text ) ); // no date: nothing to count
        }

        $position  = in_array( $s['bar_position'], array( 'top', 'bottom' ), true ) ? $s['bar_position'] : 'top';
        $animation = in_array( $s['animation'], array( 'slide', 'shake', 'pulse', 'none' ), true ) ? $s['animation'] : 'slide';

        $icons = array( 'tag' => '🏷️', 'truck' => '🚚', 'gift' => '🎁', 'star' => '⭐', 'fire' => '🔥', 'percent' => '💰', 'none' => '' );
        $icon  = ! empty( $s['show_icon'] ) ? ( $icons[ $s['icon_type'] ] ?? '' ) : '';

        $height_map = array( 'compact' => '6px 48px 6px 16px', 'normal' => '10px 48px 10px 16px', 'tall' => '16px 48px 16px 16px' );
        $padding    = $height_map[ $s['bar_height'] ] ?? $height_map['normal'];

        $outlined   = 'outlined' === $s['cta_style'];
        $cta_bg     = $outlined ? 'transparent' : $d['btn_bg_color'];
        $cta_border = '1px solid ' . ( $outlined ? $d['btn_outline_color'] : $d['btn_bg_color'] );
        $cta_color  = $outlined ? $d['btn_outline_color'] : $d['btn_text_color'];

        $css = sprintf(
            '--wsb-ob-bg:%s;--wsb-ob-text:%s;--wsb-ob-cta-bg:%s;--wsb-ob-cta-color:%s;--wsb-ob-cta-border:%s;padding:%s;font-size:%dpx;border-radius:%dpx;',
            $d['bg_color'], $d['text_color'], $cta_bg, $cta_color, $cta_border, $padding,
            absint( $s['font_size'] ) ?: 14, absint( $d['border_radius'] )
        );

        $cta_url = esc_url( (string) $s['cta_url'] );
        // A new offer (other text, link or end) is shown again to people
        // who dismissed the previous one.
        $offer_id = substr( md5( $s['text'] . '|' . $s['cta_url'] . '|' . $s['end_at'] ), 0, 10 );

        $classes = array( 'wsb-offer-bar', 'wsb-offer-bar--' . $position, 'wsb-offer-bar--anim-' . $animation );

        // Text → markup with the countdown slot (text itself is escaped).
        $parts = explode( '{countdown}', $text );
        $html  = '';
        foreach ( $parts as $i => $part ) {
            if ( $i > 0 ) {
                $html .= '<strong class="wsb-offer-bar__countdown" data-wsb-ob-countdown>' . esc_html( self::format_left( $end - time() ) ) . '</strong>';
            }
            $html .= esc_html( $part );
        }
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             id="wsb-offer-bar"
             data-wsb-module="offer_bar"
             data-wsb-offer-bar
             data-wsb-ob-id="<?php echo esc_attr( $offer_id ); ?>"
             data-wsb-ob-position="<?php echo esc_attr( $position ); ?>"
             data-wsb-ob-dismiss-hours="<?php echo absint( $s['dismiss_hours'] ) ?: 24; ?>"
             <?php if ( $end ) : ?>data-wsb-ob-end="<?php echo esc_attr( $end ); ?>" data-wsb-ob-dfmt="<?php echo esc_attr( _x( '%dd', 'days, short', 'wsb-pro' ) ); ?>"<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Promotional offer', 'wsb-pro' ); ?>">
            <script>(function(){var b=document.getElementById('wsb-offer-bar');if(b&&document.cookie.indexOf('wsb_ob_dismissed=<?php echo esc_js( $offer_id ); ?>')!==-1){b.parentNode.removeChild(b);}else{document.documentElement.classList.add('wsb-has-ob-<?php echo esc_js( $position ); ?>');}})();</script>

            <div class="wsb-offer-bar__inner">
                <?php if ( $icon ) : ?>
                    <span class="wsb-offer-bar__icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
                <?php endif; ?>

                <span class="wsb-offer-bar__text"><?php echo $html; // phpcs:ignore -- escaped above. ?></span>

                <?php if ( '' !== trim( (string) $s['cta_text'] ) && $cta_url ) : ?>
                <a class="wsb-offer-bar__cta" href="<?php echo $cta_url; // phpcs:ignore -- esc_url above. ?>"
                   style="background:var(--wsb-ob-cta-bg);color:var(--wsb-ob-cta-color);border:var(--wsb-ob-cta-border);">
                    <?php echo esc_html( $s['cta_text'] ); ?>
                </a>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $s['dismissible'] ) ) : ?>
            <button class="wsb-offer-bar__close" data-wsb-ob-close type="button" aria-label="<?php esc_attr_e( 'Dismiss', 'wsb-pro' ); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                    <path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                </svg>
            </button>
            <?php endif; ?>
        </div>
        <?php
    }

    /** Something to say, and the offer has not ended. */
    public function has_content( $product, array $config ): bool {
        $s   = $config['settings'] ?? array();
        $end = self::end_timestamp( (string) ( $s['end_at'] ?? '' ) );
        return ( ! isset( $s['text'] ) || '' !== trim( (string) $s['text'] ) ) && ( ! $end || $end > time() );
    }

    /** "YYYY-MM-DDTHH:MM" in the store's time zone → timestamp (0 = none). */
    public static function end_timestamp( string $value ): int {
        $value = trim( $value );
        if ( '' === $value ) return 0;
        try {
            return ( new DateTimeImmutable( str_replace( 'T', ' ', $value ), wp_timezone() ) )->getTimestamp();
        } catch ( Exception $e ) {
            return 0;
        }
    }

    /** Time left as "2d 04:05:06" / "04:05:06" (must match frontend.js). */
    public static function format_left( int $secs ): string {
        $secs = max( 0, $secs );
        $d    = intdiv( $secs, 86400 );
        $hms  = sprintf( '%02d:%02d:%02d', intdiv( $secs % 86400, 3600 ), intdiv( $secs % 3600, 60 ), $secs % 60 );
        /* translators: %d: days */
        return $d > 0 ? sprintf( _x( '%dd', 'days, short', 'wsb-pro' ), $d ) . ' ' . $hms : $hms;
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return false;
    }
}
