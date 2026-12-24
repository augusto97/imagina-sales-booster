<?php
/**
 * Countdown Timer Module
 *
 * Shows countdown to sale end date or custom date. Supports fixed and evergreen types.
 * Reads settings from admin panel config stored under 'settings' and 'design' keys.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Countdown_Timer {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'timer_type'       => 'fixed',
            'evergreen_hours'  => 24,
            'custom_end_date'  => '',
            'recurring_time'   => '23:59',
            'expired_action'   => 'hide',
            'expired_message'  => __( 'This offer has ended.', 'wsb-pro' ),
            'show_within_days' => 0,
            'show_days'        => true,
            'show_seconds'     => true,
            'label_text'       => __( 'Offer ends in:', 'wsb-pro' ),
            'label_days'       => __( 'Days', 'wsb-pro' ),
            'label_hours'      => __( 'Hours', 'wsb-pro' ),
            'label_minutes'    => __( 'Min', 'wsb-pro' ),
            'label_seconds'    => __( 'Sec', 'wsb-pro' ),
            'layout'           => 'auto',
            'size'             => 'medium',
            'width'            => 'auto',
            'alignment'        => 'left',
            'show_icon'        => true,
            'icon_type'        => 'clock',
            'border_style'     => 'solid',
            'padding'          => 'normal',
            'margin_top'       => 12,
            'margin_bottom'    => 12,
        ) );
    }

    /**
     * Render the countdown timer.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        // Admin saves under $config['settings'] and $config['design'].
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'design_style'  => 'tiles',
            'digit_style'   => 'soft',
            'box_color'     => WSB_UI::accent(),
            'bg_color'      => '#FFFFFF',
            'text_color'    => '#111827',
            'accent_color'  => '#B42318',
            'label_color'   => '#5B6270',
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
        ) );

        // Resolve end time.
        $end_time = $this->get_end_time( $product, $s );
        if ( empty( $end_time ) ) {
            return;
        }

        // Already over (a past custom date): decided here, so the page never
        // flashes a timer that the script would hide a moment later.
        $end_ts  = 'evergreen' === $end_time ? 0 : (int) WSB_Time::to_timestamp( $end_time );
        $expired = $end_ts && $end_ts <= time();
        if ( $expired && 'message' !== $s['expired_action'] ) {
            return;
        }
        if ( ! $expired && $this->too_early( $product, $s, $end_ts ) ) {
            return;
        }

        // Digits rendered with the real remaining time (no "00:00:00" before
        // the script runs, nor without JavaScript).
        $left = 'evergreen' === $end_time ? absint( $s['evergreen_hours'] ) * HOUR_IN_SECONDS : max( 0, $end_ts - time() );
        $days    = intdiv( $left, DAY_IN_SECONDS );
        $hours   = intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS );
        $minutes = intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS );
        $seconds = $left % MINUTE_IN_SECONDS;
        if ( ! $s['show_days'] ) {
            $hours += $days * 24;
        }
        $two = static function ( $n ) { return str_pad( (string) $n, 2, '0', STR_PAD_LEFT ); };

        // Progress-bar design: how much of the offer's period is left.
        // Period = sale start → end when the sale has a start date; the
        // configured duration for evergreen; a day for recurring; otherwise
        // the last 7 days before the end.
        $period = DAY_IN_SECONDS * 7;
        if ( 'evergreen' === $end_time ) {
            $period = max( HOUR_IN_SECONDS, absint( $s['evergreen_hours'] ) * HOUR_IN_SECONDS );
        } elseif ( 'recurring' === $s['timer_type'] ) {
            $period = DAY_IN_SECONDS;
        } elseif ( empty( $s['custom_end_date'] ) && $product->get_date_on_sale_from() && $end_ts ) {
            $period = max( HOUR_IN_SECONDS, $end_ts - $product->get_date_on_sale_from()->getTimestamp() );
        }
        $progress = $period > 0 ? max( 0, min( 100, round( $left / $period * 100, 2 ) ) ) : 0;

        // Variable products: each variation has its own sale end.
        $variation_ends = 'fixed' === $s['timer_type'] && empty( $s['custom_end_date'] ) && $product->is_type( 'variable' )
            ? $this->variation_sale_ends( $product )
            : array();

        // The names saved by earlier versions (clock, fire, bell, bolt) are still valid.
        $icon = ! empty( $s['show_icon'] ) && 'none' !== $s['icon_type']
            ? ( WSB_UI::icon( (string) $s['icon_type'], 'wsb-countdown__icon' ) ?: WSB_UI::icon( 'clock', 'wsb-countdown__icon' ) )
            : '';

        $style = in_array( $d['design_style'], array( 'tiles', 'flip-clock', 'progress-bar', 'minimal', 'circular' ), true ) ? $d['design_style'] : 'tiles';
        $boxes = in_array( $d['digit_style'], array( 'soft', 'solid', 'outline' ), true ) ? $d['digit_style'] : 'soft';
        $box   = sanitize_hex_color( (string) $d['box_color'] ) ?: WSB_UI::accent();

        $classes = array(
            'wsb-countdown',
            'wsb-countdown--' . $style,
            'wsb-countdown--size-' . sanitize_html_class( $s['size'] ),
            'wsb-countdown--pad-' . sanitize_html_class( $s['padding'] ),
            'wsb-countdown--align-' . sanitize_html_class( $s['alignment'] ),
        );
        if ( in_array( $style, array( 'tiles', 'flip-clock' ), true ) ) $classes[] = 'wsb-countdown--boxes-' . $boxes;
        if ( 'stacked' === $s['layout'] ) $classes[] = 'wsb-countdown--stacked';
        if ( $expired ) $classes[] = 'wsb-countdown--expired';

        // Inline styles leave only units: the first letter is enough ("06h").
        $short  = in_array( $style, array( 'minimal', 'progress-bar' ), true );
        $labels = array();
        foreach ( array( 'days', 'hours', 'minutes', 'seconds' ) as $u ) {
            $l            = trim( (string) $s[ 'label_' . $u ] );
            $labels[ $u ] = $short ? mb_strtolower( mb_substr( $l, 0, 1 ) ) : $l;
        }

        // Units shown: value, and how full its dial is (circular style).
        $units = array();
        if ( $s['show_days'] ) $units['days'] = array( $days, min( 100, $period > 0 ? $days / max( 1, ceil( $period / DAY_IN_SECONDS ) ) * 100 : 0 ) );
        $units['hours']   = array( $hours, min( 100, $hours / 24 * 100 ) );
        $units['minutes'] = array( $minutes, $minutes / 60 * 100 );
        if ( $s['show_seconds'] ) $units['seconds'] = array( $seconds, $seconds / 60 * 100 );

        $css_vars = WSB_UI::vars( 'wsb-ct', array(
            'bg'     => $d['bg_color'],
            'text'   => $d['text_color'],
            'accent' => $d['accent_color'],
            'label'  => $d['label_color'],
            'border' => $d['border_color'],
            'box'    => $box,
            'on-box' => WSB_UI::on( $box ),
        ) );
        $css_vars .= sprintf( '--wsb-ct-radius:%dpx;margin-top:%dpx;margin-bottom:%dpx;', absint( $d['border_radius'] ), absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) );
        if ( in_array( $s['border_style'], array( 'none', 'solid', 'dashed' ), true ) ) {
            $css_vars .= '--wsb-ct-line:' . $s['border_style'] . ';';
        }
        if ( preg_match( '/^\d{1,4}(px|%)$/', (string) $s['width'] ) ) {
            $css_vars .= 'width:' . $s['width'] . ';';
        }

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="countdown_timer"
             data-wsb-countdown
             data-end-time="<?php echo esc_attr( $end_time ); ?>"
             <?php if ( $variation_ends ) : ?>data-variation-ends="<?php echo esc_attr( wp_json_encode( $variation_ends ) ); ?>"<?php endif; ?>
             data-type="<?php echo esc_attr( $s['timer_type'] ); ?>"
             data-design="<?php echo esc_attr( $style ); ?>"
             data-show-days="<?php echo $s['show_days'] ? '1' : '0'; ?>"
             data-expired-message="<?php echo 'message' === $s['expired_action'] ? esc_attr( $s['expired_message'] ) : ''; ?>"
             <?php if ( absint( $s['show_within_days'] ) && 'fixed' === $s['timer_type'] ) : ?>data-within="<?php echo esc_attr( absint( $s['show_within_days'] ) * DAY_IN_SECONDS ); ?>"<?php endif; ?>
             data-period="<?php echo esc_attr( $period ); ?>"
             data-evergreen-duration="<?php echo absint( $s['evergreen_hours'] ); ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo esc_attr( $css_vars ); ?>"
             aria-label="<?php echo esc_attr( trim( (string) $s['label_text'] ) ?: __( 'Sale countdown timer', 'wsb-pro' ) ); ?>"
             role="timer">

            <?php if ( ! empty( $s['label_text'] ) ) : ?>
            <div class="wsb-countdown__header" data-wsb-ct-header<?php echo $expired ? ' hidden' : ''; ?>>
                <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WSB_UI::icon(). ?>
                <span class="wsb-countdown__title"><?php echo esc_html( $s['label_text'] ); ?></span>
            </div>
            <?php endif; ?>

            <div class="wsb-countdown__timer"<?php echo $expired ? ' hidden' : ''; ?>>
                <?php $n = 0; foreach ( $units as $u => list( $value, $dial ) ) : ?>
                <?php if ( $n++ ) : ?><span class="wsb-countdown__separator" aria-hidden="true">:</span><?php endif; ?>
                <span class="wsb-countdown__unit"<?php if ( 'circular' === $style ) : ?> style="--p:<?php echo esc_attr( round( $dial, 1 ) ); ?>"<?php endif; ?>>
                    <span class="wsb-countdown__digits" data-wsb-ct-<?php echo esc_attr( $u ); ?>><?php echo esc_html( $two( $value ) ); ?></span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $labels[ $u ] ); ?></span>
                </span>
                <?php endforeach; ?>
            </div>

            <?php if ( 'progress-bar' === $style ) : ?>
            <div class="wsb-countdown__progress" role="presentation"<?php echo $expired ? ' hidden' : ''; ?>>
                <div class="wsb-countdown__progress-fill" data-wsb-ct-fill style="width:<?php echo esc_attr( $progress ); ?>%"></div>
            </div>
            <?php endif; ?>

            <div class="wsb-countdown__expired" data-wsb-ct-expired<?php echo $expired ? '' : ' hidden'; ?>><?php echo $expired ? esc_html( $s['expired_message'] ) : ''; ?></div>
        </div>
        <?php
    }

    /** A deadline to count down to that has not passed (or a message for it). */
    public function has_content( $product, array $config ): bool {
        $s   = $this->settings( $config );
        $end = $this->get_end_time( $product, $s );
        if ( empty( $end ) ) return false;
        if ( 'evergreen' === $end ) return true;
        $ts = (int) WSB_Time::to_timestamp( $end );
        if ( $ts > time() && $this->too_early( $product, $s, $ts ) ) return false;
        return ! ( $ts && $ts <= time() && 'message' !== $s['expired_action'] );
    }

    /**
     * "Only in the last N days": the deadline is still further away. On a
     * variable product the earliest sale end decides (the script then applies
     * the same limit to each chosen variation).
     */
    private function too_early( $product, array $s, int $end_ts ): bool {
        $within = 'fixed' === $s['timer_type'] ? absint( $s['show_within_days'] ) * DAY_IN_SECONDS : 0;
        return $within && $end_ts && $end_ts - time() > $within;
    }

    public function get_ajax_data( $product ): array {
        $sale_end = $product->get_date_on_sale_to();
        return array(
            'end_time' => $sale_end ? $sale_end->date( 'c' ) : '',
            'on_sale'  => $product->is_on_sale(),
        );
    }

    /**
     * Is above the fold.
     */
    public function is_critical(): bool {
        return true;
    }

    /**
     * Get end time based on type.
     *
     * @param WC_Product $product Product.
     * @param array      $s       Settings.
     * @return string
     */
    private function get_end_time( $product, array $s ): string {
        if ( 'evergreen' === $s['timer_type'] ) {
            return 'evergreen';
        }

        // Recurring: the next daily reset (store time), e.g. "today 23:59".
        if ( 'recurring' === $s['timer_type'] ) {
            return $this->next_daily( (string) $s['recurring_time'] );
        }

        // Custom end date from admin (store timezone).
        if ( ! empty( $s['custom_end_date'] ) ) {
            return WSB_Time::to_iso( $s['custom_end_date'] );
        }

        // The product's own sale end — only while the sale is running: a sale
        // scheduled to start later has an end date but no offer "ending" yet.
        if ( ! $product->is_on_sale() ) {
            return '';
        }
        if ( $product->is_type( 'variable' ) ) {
            $ends = $this->variation_sale_ends( $product );
            return $ends ? min( $ends ) : '';
        }
        $sale_end = $product->get_date_on_sale_to();
        return $sale_end ? $sale_end->date( 'c' ) : '';
    }

    /**
     * Sale end of every variation currently on sale (variation ID => ISO).
     * ISO strings with the same offset sort chronologically, so min() works.
     *
     * @return array<int,string>
     */
    private function variation_sale_ends( $product ): array {
        $ends = array();
        foreach ( $product->get_children() as $child_id ) {
            $v = wc_get_product( $child_id );
            if ( ! $v || ! $v->is_on_sale() ) {
                continue;
            }
            $to = $v->get_date_on_sale_to();
            if ( $to ) {
                $ends[ (int) $child_id ] = gmdate( 'c', $to->getTimestamp() );
            }
        }
        return $ends;
    }

    /**
     * Next occurrence of a daily time in the store's timezone.
     *
     * @param string $hhmm "HH:MM".
     * @return string ISO 8601 with offset.
     */
    private function next_daily( string $hhmm ): string {
        if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( $hhmm ), $m ) ) {
            $m = array( '', '23', '59' );
        }
        $now  = new DateTimeImmutable( 'now', wp_timezone() );
        $next = $now->setTime( (int) $m[1], (int) $m[2], 0 );
        if ( $next <= $now ) {
            $next = $next->modify( '+1 day' );
        }
        return $next->format( 'c' );
    }
}
