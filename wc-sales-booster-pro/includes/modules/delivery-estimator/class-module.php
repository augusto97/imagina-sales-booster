<?php
/**
 * Delivery Estimator Module
 *
 * Estimated delivery date with a countdown to today's cutoff, as one line or
 * with a small timeline (ordered → shipped → delivered).
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-holidays.php';

class WSB_Module_Delivery_Estimator {

    const MODULE_ID = 'delivery_estimator';

    /** Defaults shared by render() and the AJAX refresh. */
    private static function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'cutoff_time'       => '14:00',
            'handling_days'     => 0,
            'shipping_days'     => '',
            'shipping_days_max' => 0,
            'exclude_weekends'  => true,
            'holidays_country'  => 'auto',
            'non_business_days' => '',
            'message_before'    => __( 'Order in the next {time_remaining} and receive it {delivery_date}', 'wsb-pro' ),
            'message_after'     => __( 'Receive it {delivery_date}', 'wsb-pro' ),
            'range_text'        => __( 'between {start} and {end}', 'wsb-pro' ),
            'relative_dates'    => true,
            'show_icon'         => true,
            'icon'              => 'truck',
            'step1_label'       => __( 'Ordered', 'wsb-pro' ),
            'step2_label'       => __( 'Shipped', 'wsb-pro' ),
            'step3_label'       => __( 'Delivered', 'wsb-pro' ),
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
        if ( ! is_numeric( $s['shipping_days'] ) ) return; // The store has not said how long it takes.
        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'timeline',
            'bg_color'      => '#FFFFFF',
            'text_color'    => '#111827',
            'highlight'     => '#0B7A4B',
            'icon_color'    => WSB_UI::accent(),
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
        ) );

        $state = self::compute( $s );
        $style = sanitize_html_class( $d['style'] );
        $css   = WSB_UI::vars( 'wsb-de', array(
            'bg'      => $d['bg_color'],
            'text'    => $d['text_color'],
            'hi'      => $d['highlight'],
            'icon'    => $d['icon_color'],
            'border'  => $d['border_color'],
            'on-icon' => sanitize_hex_color( $d['icon_color'] ) ? WSB_UI::on( $d['icon_color'] ) : '',
        ) ) . sprintf( '--wsb-de-radius:%dpx;', absint( $d['border_radius'] ) );
        $icon  = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'], '', 20 ) ?: WSB_UI::icon( 'truck', '', 20 ) ) : '';

        ?>
        <div class="wsb-de wsb-de--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="delivery_estimator"
             data-wsb-delivery
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-state="<?php echo esc_attr( wp_json_encode( $state ) ); ?>"
             style="<?php echo esc_attr( $css ); ?>">
            <div class="wsb-de__row">
                <?php if ( $icon ) : ?><span class="wsb-de__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore -- static markup. ?></span><?php endif; ?>
                <span class="wsb-de__text" data-wsb-de-message><?php echo wp_kses( $state['now_html'], array( 'strong' => array() ) ); ?></span>
            </div>
            <?php if ( 'timeline' === $style ) : ?>
            <ol class="wsb-de__steps">
                <?php
                $dates = $state['cutoff'] ? $state['steps_before'] : $state['steps_after'];
                foreach ( array( 'bag', 'box', 'pin' ) as $i => $step_icon ) : ?>
                <li class="wsb-de__step">
                    <span class="wsb-de__dot" aria-hidden="true"><?php echo WSB_UI::icon( $step_icon, '', 16 ); // phpcs:ignore -- static markup. ?></span>
                    <span class="wsb-de__step-label"><?php echo esc_html( $s[ 'step' . ( $i + 1 ) . '_label' ] ); ?></span>
                    <span class="wsb-de__step-date" data-wsb-de-step><?php echo esc_html( $dates[ $i ] ); ?></span>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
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
     *   steps_before, steps_after: string[] Short dates of the timeline.
     *   now_html: string Message for this moment (countdown filled in).
     *   valid_until: int When this data goes stale (next midnight, store time).
     * }
     */
    public static function compute( array $s, ?DateTimeImmutable $now = null ): array {
        $now     = $now ?: new DateTimeImmutable( 'now', wp_timezone() );
        $closed  = self::parse_non_business( $s['non_business_days'] );
        foreach ( array( 0, 1 ) as $y ) {
            $closed = array_merge( $closed, WSB_Holidays::dates( (string) ( $s['holidays_country'] ?? 'auto' ), (int) $now->format( 'Y' ) + $y ) );
        }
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

        // Dispatch day for an order placed now, and for one placed after today's
        // cutoff; preparing the order takes "handling_days" more business days.
        $handling      = min( 60, absint( $s['handling_days'] ) );
        $ships_today   = $is_biz( $now ) && $now < $cutoff;
        $dispatch_now  = $add_biz( $ships_today ? $now : $next_biz( $now ), $handling );
        $dispatch_late = $add_biz( $next_biz( $now ), $handling );
        $steps         = static function ( DateTimeImmutable $sent ) use ( $add_biz, $min, $max, $now ) {
            return array( self::short_date( $now, $now, $now ), self::short_date( $sent, $sent, $now ), self::short_date( $add_biz( $sent, $min ), $add_biz( $sent, $max ), $now ) );
        };

        $before = $ships_today ? self::put( (string) $s['message_before'], '{delivery_date}', self::date_text( $add_biz( $dispatch_now, $min ), $add_biz( $dispatch_now, $max ), $now, $s ) ) : '';
        $after  = self::put( (string) $s['message_after'], '{delivery_date}', self::date_text( $add_biz( $dispatch_late, $min ), $add_biz( $dispatch_late, $max ), $now, $s ) );

        $cutoff_ts = $ships_today ? $cutoff->getTimestamp() : 0;
        $now_html  = $ships_today
            ? str_replace( '{time_remaining}', '<strong>' . esc_html( self::remaining( $cutoff_ts - $now->getTimestamp() ) ) . '</strong>', $before )
            : $after;

        return array(
            'cutoff'      => $cutoff_ts,
            'before'      => $before,
            'after'       => $after,
            'steps_before' => $ships_today ? $steps( $dispatch_now ) : array(),
            'steps_after' => $steps( $dispatch_late ),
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
            return self::article() . wp_date( self::localised( (string) $s['date_format'] ), $d->getTimestamp() );
        };
        // The article ("el lunes") stays out of the bold part.
        $bold = static function ( string $t ) {
            $a = self::article();
            return $a && 0 === strpos( $t, $a ) ? $a . '<strong>' . esc_html( substr( $t, strlen( $a ) ) ) . '</strong>' : '<strong>' . esc_html( $t ) . '</strong>';
        };
        if ( $from->format( 'Y-m-d' ) === $to->format( 'Y-m-d' ) ) {
            return $bold( $fmt( $from ) );
        }
        return self::put( self::put( esc_html( (string) $s['range_text'] ), '{start}', $bold( $fmt( $from ) ) ), '{end}', $bold( $fmt( $to ) ) );
    }

    /**
     * Fill a tag with a date that brings its own article, dropping the one
     * the text already has: "entre el {start}" → "entre el lunes" / "entre mañana".
     */
    private static function put( string $text, string $tag, string $value ): string {
        $a = self::article();
        return str_replace( $a ? array( $a . $tag, $tag ) : $tag, $value, $text );
    }

    /** Language of the page: "es", "en"… */
    private static function lang(): string {
        return strtolower( substr( determine_locale(), 0, 2 ) );
    }

    /** What goes before a date inside a sentence ("el lunes 28 de diciembre"). */
    private static function article(): string {
        return 'es' === self::lang() ? 'el ' : '';
    }

    /**
     * The chosen date format in the order the language uses: "Monday, March 30"
     * is "lunes 30 de marzo" in Spanish, "lundi 30 mars" in French.
     */
    private static function localised( string $format ): string {
        $lang = self::lang();
        if ( 'en' === $lang ) return $format;
        $of  = in_array( $lang, array( 'es', 'pt', 'gl' ), true ) ? ' \\d\\e ' : ( in_array( $lang, array( 'de', 'da', 'nb', 'fi', 'cs' ), true ) ? '. ' : ' ' );
        $map = array( 'l, F j' => 'l j' . $of . 'F', 'F j' => 'j' . $of . 'F', 'D, M j' => 'D j M', 'M j' => 'j M' );
        return $map[ $format ] ?? $format;
    }

    /** Short date or range for the timeline: "Today", "28 dic", "28 – 30 dic". */
    private static function short_date( DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now ): string {
        $fmt = static function ( DateTimeImmutable $d, string $f = 'M j' ) use ( $now ) {
            $days = (int) $now->setTime( 0, 0 )->diff( $d->setTime( 0, 0 ) )->format( '%r%a' );
            if ( 0 === $days ) return self::ucfirst( __( 'today', 'wsb-pro' ) );
            if ( 1 === $days ) return self::ucfirst( __( 'tomorrow', 'wsb-pro' ) );
            $t = wp_date( self::localised( $f ), $d->getTimestamp() );
            return in_array( self::lang(), array( 'es', 'pt', 'fr', 'it', 'ca', 'gl' ), true ) ? mb_strtolower( $t ) : $t;
        };
        if ( $from->format( 'Y-m-d' ) === $to->format( 'Y-m-d' ) ) return $fmt( $from );
        // Same month: say it once.
        $far = (int) $now->setTime( 0, 0 )->diff( $from->setTime( 0, 0 ) )->format( '%a' ) > 1;
        if ( $far && $from->format( 'Y-m' ) === $to->format( 'Y-m' ) ) {
            return 'en' === self::lang() ? $fmt( $from ) . ' – ' . $to->format( 'j' ) : $from->format( 'j' ) . ' – ' . $fmt( $to );
        }
        return $fmt( $from ) . ' – ' . $fmt( $to );
    }

    private static function ucfirst( string $t ): string {
        return mb_strtoupper( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 );
    }

    /** Fresh data for a page served from a cache of an earlier day. */
    public function has_content( $product, array $config ): bool {
        return self::applies_to( $product ) && is_numeric( self::settings( $config )['shipping_days'] );
    }

    public function get_ajax_data( $product, array $config = array() ) {
        if ( ! self::applies_to( $product ) || ! is_numeric( self::settings( $config )['shipping_days'] ) ) {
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
