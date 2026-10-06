<?php
/**
 * Delivery Estimator Module
 *
 * Shows estimated delivery date with optional countdown to cutoff.
 * Single clean output — no duplicated info.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Delivery_Estimator {

    const MODULE_ID = 'delivery_estimator';

    /** Defaults shared by render() and the AJAX refresh. */
    private static function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'cutoff_time'       => '14:00',
            'shipping_days'     => 2,
            'shipping_days_max' => 0,
            'exclude_weekends'  => true,
            'non_business_days' => '',
            'message_before'    => __( 'Order in the next {time_remaining} and receive it {delivery_date}', 'wsb-pro' ),
            'message_after'     => __( 'Receive it {delivery_date}', 'wsb-pro' ),
            'range_text'        => __( 'between {start} and {end}', 'wsb-pro' ),
            'relative_dates'    => true,
            'show_icon'         => true,
            'date_format'       => 'l, F j',
        ) );
    }

    /**
     * Nothing physical to deliver, or no date we can promise.
     */
    private static function applies_to( $product ): bool {
        if ( ! $product->is_in_stock() || $product->is_on_backorder() ) return false;
        if ( $product->is_virtual() || $product->is_downloadable() ) return false;
        if ( $product->is_type( 'external' ) ) return false;
        return true;
    }

    public function render( $product, array $config ): void {
        if ( ! self::applies_to( $product ) ) return;

        $s = self::settings( $config );
        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'minimal',
            'bg_color'      => '#F0FDF4',
            'text_color'    => '#374151',
            'highlight'     => '#15803D',
            'icon_color'    => '#16A34A',
            'border_color'  => '#BBF7D0',
            'border_radius' => '8',
        ) );

        $state = self::compute( $s );
        $style = sanitize_html_class( $d['style'] );
        $css   = sprintf(
            '--wsb-de-bg:%s;--wsb-de-text:%s;--wsb-de-hi:%s;--wsb-de-icon:%s;--wsb-de-border:%s;--wsb-de-radius:%spx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['highlight'] ), esc_attr( $d['icon_color'] ),
            esc_attr( $d['border_color'] ), (int) $d['border_radius']
        );

        ?>
        <div class="wsb-de wsb-de--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="delivery_estimator"
             data-wsb-delivery
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-state="<?php echo esc_attr( wp_json_encode( $state ) ); ?>"
             style="<?php echo esc_attr( $css ); ?>"
             role="status">

            <?php if ( $s['show_icon'] ) : ?>
                <span class="wsb-de__icon" aria-hidden="true">🚚</span>
            <?php endif; ?>

            <span class="wsb-de__text" data-wsb-de-message><?php echo wp_kses( $state['now_html'], array( 'strong' => array() ) ); ?></span>
        </div>
        <?php
    }

    /**
     * Everything the block shows, in the store's timezone and language.
     *
     * - The order is dispatched today if today is a business day and the
     *   cutoff has not passed; otherwise on the next business day.
     * - Delivery = dispatch day + transit days, counting business days only
     *   (no weekends if excluded, no holidays).
     *
     * @return array {
     *   cutoff: int      Today's cutoff (unix) while still ahead, else 0.
     *   before: string   Message while the cutoff is ahead ({time_remaining} left in).
     *   after: string    Message once it has passed.
     *   now_html: string Message for this moment (countdown filled in).
     *   valid_until: int When this data goes stale (next midnight, store time).
     * }
     */
    public static function compute( array $s, ?DateTimeImmutable $now = null ): array {
        $now     = $now ?: new DateTimeImmutable( 'now', wp_timezone() );
        $closed  = self::parse_non_business( $s['non_business_days'] );
        $no_we   = (bool) $s['exclude_weekends'];
        $is_biz  = static function ( DateTimeImmutable $day ) use ( $closed, $no_we ) {
            if ( $no_we && (int) $day->format( 'N' ) >= 6 ) return false;
            return ! in_array( $day->format( 'Y-m-d' ), $closed, true );
        };
        $next_biz = static function ( DateTimeImmutable $day ) use ( $is_biz ) {
            for ( $i = 0; $i < 60; $i++ ) {
                $day = $day->modify( '+1 day' );
                if ( $is_biz( $day ) ) break;
            }
            return $day;
        };
        $add_biz = static function ( DateTimeImmutable $day, int $n ) use ( $next_biz ) {
            for ( $i = 0; $i < $n; $i++ ) $day = $next_biz( $day );
            return $day;
        };

        $cutoff = self::parse_cutoff( (string) $s['cutoff_time'], $now );
        $min    = absint( $s['shipping_days'] );
        $max    = max( $min, absint( $s['shipping_days_max'] ) );

        // Dispatch day for an order placed now, and for one placed after today's cutoff.
        $ships_today   = $is_biz( $now ) && $now < $cutoff;
        $dispatch_now  = $ships_today ? $now : $next_biz( $now );
        $dispatch_late = $next_biz( $now );

        $before = $ships_today ? str_replace( '{delivery_date}', self::date_text( $add_biz( $dispatch_now, $min ), $add_biz( $dispatch_now, $max ), $now, $s ), $s['message_before'] ) : '';
        $after  = str_replace( '{delivery_date}', self::date_text( $add_biz( $dispatch_late, $min ), $add_biz( $dispatch_late, $max ), $now, $s ), $s['message_after'] );

        $cutoff_ts = $ships_today ? $cutoff->getTimestamp() : 0;
        $now_html  = $ships_today
            ? str_replace( '{time_remaining}', '<strong>' . esc_html( self::remaining( $cutoff_ts - $now->getTimestamp() ) ) . '</strong>', $before )
            : $after;

        return array(
            'cutoff'      => $cutoff_ts,
            'before'      => $before,
            'after'       => $after,
            'now_html'    => $now_html,
            'valid_until' => $now->setTime( 0, 0 )->modify( '+1 day' )->getTimestamp(),
            'now'         => $now->getTimestamp(),
        );
    }

    /** "2h 34m" / "34m" — never "0m" while time is left. */
    private static function remaining( int $secs ): string {
        $total = max( 1, (int) ceil( max( 0, $secs ) / 60 ) ); // whole minutes, rounded up
        $h     = intdiv( $total, 60 );
        $m     = $total % 60;
        return ( $h > 0 ? $h . 'h ' : '' ) . $m . 'm';
    }

    /** One date or a range, bold, "today"/"tomorrow" when enabled. */
    private static function date_text( DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now, array $s ): string {
        $fmt = static function ( DateTimeImmutable $d ) use ( $now, $s ) {
            if ( ! empty( $s['relative_dates'] ) ) {
                $days = (int) $now->setTime( 0, 0 )->diff( $d->setTime( 0, 0 ) )->format( '%r%a' );
                if ( 0 === $days ) return __( 'today', 'wsb-pro' );
                if ( 1 === $days ) return __( 'tomorrow', 'wsb-pro' );
            }
            return wp_date( (string) $s['date_format'], $d->getTimestamp() );
        };
        if ( $from->format( 'Y-m-d' ) === $to->format( 'Y-m-d' ) ) {
            return '<strong>' . esc_html( $fmt( $from ) ) . '</strong>';
        }
        return str_replace(
            array( '{start}', '{end}' ),
            array( '<strong>' . esc_html( $fmt( $from ) ) . '</strong>', '<strong>' . esc_html( $fmt( $to ) ) . '</strong>' ),
            esc_html( (string) $s['range_text'] )
        );
    }

    /** Fresh data for a page served from a cache of an earlier day. */
    public function has_content( $product, array $config ): bool {
        return self::applies_to( $product );
    }

    public function get_ajax_data( $product, array $config = array() ) {
        if ( ! self::applies_to( $product ) ) {
            return array( 'hidden' => true );
        }
        return self::compute( self::settings( $config ) );
    }

    public function is_critical() {
        return false;
    }

    private static function parse_non_business( $input ) {
        if ( is_array( $input ) ) return $input;
        if ( empty( $input ) ) return array();
        // Support both comma-separated and newline-separated.
        $input = str_replace( array( "\r\n", "\r", "\n" ), ',', $input );
        return array_filter( array_map( 'trim', explode( ',', $input ) ) );
    }

    private static function parse_cutoff( $cutoff_time, $now ) {
        $parts = explode( ':', $cutoff_time );
        return $now->setTime( min( 23, absint( $parts[0] ?? 14 ) ), min( 59, absint( $parts[1] ?? 0 ) ), 0 );
    }

}
