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
 * - Up to three messages take turns in the bar.
 * - "Dismiss" hides this offer for N hours; a new offer shows again.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Offer_Bar {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'bar_position'   => 'top',
            'text'           => __( 'Free shipping on orders over {free_shipping_min}', 'wsb-pro' ),
            'text_2'         => '',
            'text_3'         => '',
            'rotate_seconds' => 5,
            'end_at'         => '',
            'cta_text'       => __( 'Shop Now', 'wsb-pro' ),
            'cta_url'        => '',
            'sticky'         => true,
            'dismissible'    => true,
            'dismiss_hours'  => 24,
            'animation'      => 'slide',
            'font_size'      => '14',
            'bar_height'     => 'normal',
            'show_icon'      => true,
            'icon_type'      => 'tag',
            'cta_style'      => 'filled',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'          => WSB_UI::accent(),
            'text_color'        => WSB_UI::on_accent(),
            'btn_bg_color'      => WSB_UI::on_accent(),
            'btn_text_color'    => WSB_UI::accent(),
            'btn_outline_color' => WSB_UI::on_accent(),
            'border_radius'     => '0',
        ) );

        // Optional end date (store time zone): after it, no bar.
        $end = self::end_timestamp( (string) $s['end_at'] );
        if ( $end && $end <= time() ) return;

        $icon = ! empty( $s['show_icon'] ) && 'none' !== $s['icon_type']
            ? ( WSB_UI::icon( (string) $s['icon_type'], 'wsb-offer-bar__icon' ) ?: WSB_UI::icon( 'tag', 'wsb-offer-bar__icon' ) )
            : '';

        $messages = array();
        foreach ( array( 'text', 'text_2', 'text_3' ) as $k ) {
            $m = $this->message( (string) $s[ $k ], $end );
            if ( '' !== $m ) $messages[] = $icon . $m;
        }
        if ( ! $messages ) return;

        $position  = in_array( $s['bar_position'], array( 'top', 'bottom' ), true ) ? $s['bar_position'] : 'top';
        $animation = in_array( $s['animation'], array( 'slide', 'shake', 'pulse', 'none' ), true ) ? $s['animation'] : 'slide';
        $height    = in_array( $s['bar_height'], array( 'compact', 'normal', 'tall' ), true ) ? $s['bar_height'] : 'normal';
        $outlined  = 'outlined' === $s['cta_style'];

        $css = WSB_UI::vars( 'wsb-ob', array(
            'bg'         => $d['bg_color'],
            'text'       => $d['text_color'],
            'cta-bg'     => $outlined ? 'transparent' : $d['btn_bg_color'],
            'cta-color'  => $outlined ? $d['btn_outline_color'] : $d['btn_text_color'],
            'cta-border' => $outlined ? $d['btn_outline_color'] : $d['btn_bg_color'],
        ) ) . sprintf( '--wsb-ob-font:%dpx;border-radius:%dpx;', absint( $s['font_size'] ) ?: 14, absint( $d['border_radius'] ) );

        $cta_url  = esc_url( (string) $s['cta_url'] );
        $cta_text = trim( (string) $s['cta_text'] );
        // A new offer (other text, link or end) is shown again to people
        // who dismissed the previous one.
        $more     = trim( $s['text_2'] . '|' . $s['text_3'], '| ' );
        $offer_id = substr( md5( $s['text'] . '|' . $s['cta_url'] . '|' . $s['end_at'] . ( '' !== $more ? '|' . $more : '' ) ), 0, 10 );

        $classes = array( 'wsb-offer-bar', 'wsb-offer-bar--' . $position, 'wsb-offer-bar--anim-' . $animation, 'wsb-offer-bar--' . $height );
        // Not sticky: it scrolls away with the page (a bottom bar always floats).
        if ( empty( $s['sticky'] ) && 'top' === $position ) $classes[] = 'wsb-offer-bar--static';
        if ( ! empty( $s['dismissible'] ) ) $classes[] = 'wsb-offer-bar--closable';
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             id="wsb-offer-bar"
             data-wsb-module="offer_bar"
             data-wsb-offer-bar
             data-wsb-ob-id="<?php echo esc_attr( $offer_id ); ?>"
             data-wsb-ob-position="<?php echo esc_attr( $position ); ?>"
             <?php if ( count( $messages ) > 1 ) : ?>data-wsb-ob-rotate="<?php echo esc_attr( max( 2, absint( $s['rotate_seconds'] ) ) ); ?>"<?php endif; ?>
             data-wsb-ob-dismiss-hours="<?php echo absint( $s['dismiss_hours'] ) ?: 24; ?>"
             <?php if ( $end ) : ?>data-wsb-ob-end="<?php echo esc_attr( $end ); ?>" data-wsb-ob-dfmt="<?php echo esc_attr( _x( '%dd', 'days, short', 'wsb-pro' ) ); ?>"<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Promotional offer', 'wsb-pro' ); ?>">
            <script>(function(){var b=document.getElementById('wsb-offer-bar');if(b&&document.cookie.indexOf('wsb_ob_dismissed=<?php echo esc_js( $offer_id ); ?>')!==-1){b.parentNode.removeChild(b);}else{document.documentElement.classList.add('wsb-has-ob-<?php echo esc_js( $position ); ?>');}})();</script>

            <div class="wsb-offer-bar__inner">
                <span class="wsb-offer-bar__messages">
                    <?php foreach ( $messages as $i => $html ) : ?>
                    <span class="wsb-offer-bar__text<?php echo $i ? '' : ' is-on'; ?>" data-wsb-ob-msg<?php echo $i ? ' aria-hidden="true"' : ''; ?>><?php
                        // Without a button, the message itself is the link.
                        // phpcs:disable WordPress.Security.EscapeOutput -- message() escapes; esc_url above.
                        echo $cta_url && '' === $cta_text ? '<a href="' . $cta_url . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>' . $html . '</a>' : $html;
                        // phpcs:enable
                    ?></span>
                    <?php endforeach; ?>
                </span>

                <?php if ( '' !== $cta_text && $cta_url ) : ?>
                <a class="wsb-offer-bar__cta" href="<?php echo $cta_url; // phpcs:ignore -- esc_url above. ?>"><?php echo esc_html( $cta_text ); ?></a>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $s['dismissible'] ) ) : ?>
            <button class="wsb-offer-bar__close" data-wsb-ob-close type="button" aria-label="<?php esc_attr_e( 'Dismiss', 'wsb-pro' ); ?>">
                <?php echo WSB_UI::icon( 'close', '', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            </button>
            <?php endif; ?>
        </div>
        <?php
    }

    /** One message ready to print (escaped), or '' when it cannot be shown. */
    private function message( string $text, int $end ): string {
        $text = trim( $text );
        if ( '' === $text ) return '';

        // {free_shipping_min}: the real minimum, or no message at all.
        if ( false !== strpos( $text, '{free_shipping_min}' ) ) {
            require_once WSB_PLUGIN_DIR . 'includes/modules/guarantee-box/class-module.php';
            $min = WSB_Module_Guarantee_Box::free_shipping_min();
            if ( null === $min ) return '';
            $text = $min > 0
                ? str_replace( '{free_shipping_min}', html_entity_decode( wp_strip_all_tags( wc_price( $min ) ), ENT_QUOTES, 'UTF-8' ), $text )
                : __( 'Free shipping on all orders', 'wsb-pro' );
        }

        // Text → markup with the countdown slot (no end date: nothing to count).
        $slot = $end ? '<strong class="wsb-offer-bar__countdown" data-wsb-ob-countdown>' . esc_html( self::format_left( $end - time() ) ) . '</strong>' : '';
        return trim( implode( $slot, array_map( 'esc_html', explode( '{countdown}', $text ) ) ) );
    }

    /** Something to say, and the offer has not ended. */
    public function has_content( $product, array $config ): bool {
        $s   = $config['settings'] ?? array();
        $end = self::end_timestamp( (string) ( $s['end_at'] ?? '' ) );
        return ( ! isset( $s['text'] ) || '' !== trim( $s['text'] . ( $s['text_2'] ?? '' ) . ( $s['text_3'] ?? '' ) ) ) && ( ! $end || $end > time() );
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
