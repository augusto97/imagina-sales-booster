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
            'show_days'        => true,
            'label_text'       => __( 'Offer ends in:', 'wsb-pro' ),
            'label_days'       => __( 'Days', 'wsb-pro' ),
            'label_hours'      => __( 'Hours', 'wsb-pro' ),
            'label_minutes'    => __( 'Min', 'wsb-pro' ),
            'label_seconds'    => __( 'Sec', 'wsb-pro' ),
            'size'             => 'medium',
            'width'            => 'auto',
            'alignment'        => 'left',
            'show_icon'        => true,
            'icon_type'        => 'clock',
            'border_style'     => 'none',
            'padding'          => 'normal',
            'margin_top'       => 16,
            'margin_bottom'    => 16,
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
            'design_style' => 'flip-clock',
            'bg_color'     => '#1a1a2e',
            'text_color'   => '#ffffff',
            'accent_color' => '#e94560',
            'label_color'  => '#a0a0b0',
            'border_color' => '#e94560',
            'border_radius' => '8',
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

        // Icon map.
        $icons = array(
            'clock' => '&#9200;',
            'fire'  => '&#128293;',
            'bell'  => '&#128276;',
            'bolt'  => '&#9889;',
            'none'  => '',
        );
        $icon = $icons[ $s['icon_type'] ] ?? $icons['clock'];

        // Size map → CSS class modifier.
        $size_class = 'wsb-countdown--size-' . sanitize_html_class( $s['size'] );

        // Width.
        $width_style = 'auto' === $s['width'] ? '' : 'max-width:' . esc_attr( $s['width'] ) . ';';

        // Alignment.
        $align_map = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );
        $align_val = $align_map[ $s['alignment'] ] ?? 'flex-start';

        // Padding map.
        $pad_map = array( 'compact' => '8px 12px', 'normal' => '16px', 'spacious' => '24px 28px' );
        $pad_val = $pad_map[ $s['padding'] ] ?? '16px';

        // Border.
        $border_val = 'none' !== $s['border_style']
            ? '1px ' . esc_attr( $s['border_style'] ) . ' ' . esc_attr( $d['border_color'] )
            : 'none';

        // Build inline CSS variables.
        $css_vars = sprintf(
            '--wsb-ct-bg:%s;--wsb-ct-text:%s;--wsb-ct-accent:%s;--wsb-ct-label:%s;--wsb-ct-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['accent_color'] ),
            esc_attr( $d['label_color'] ),
            absint( $d['border_radius'] )
        );
        $css_vars .= sprintf(
            'padding:%s;border:%s;margin-top:%dpx;margin-bottom:%dpx;%salign-self:%s;',
            $pad_val,
            $border_val,
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_style,
            $align_val
        );

        $style = sanitize_html_class( $d['design_style'] );

        ?>
        <div class="wsb-countdown wsb-countdown--<?php echo esc_attr( $style ); ?> <?php echo esc_attr( $size_class ); ?><?php echo $expired ? ' wsb-countdown--expired' : ''; ?>"
             data-wsb-module="countdown_timer"
             data-wsb-countdown
             data-end-time="<?php echo esc_attr( $end_time ); ?>"
             <?php if ( $variation_ends ) : ?>data-variation-ends="<?php echo esc_attr( wp_json_encode( $variation_ends ) ); ?>"<?php endif; ?>
             data-type="<?php echo esc_attr( $s['timer_type'] ); ?>"
             data-design="<?php echo esc_attr( $style ); ?>"
             data-show-days="<?php echo $s['show_days'] ? '1' : '0'; ?>"
             data-expired-message="<?php echo 'message' === $s['expired_action'] ? esc_attr( $s['expired_message'] ) : ''; ?>"
             data-period="<?php echo esc_attr( $period ); ?>"
             data-evergreen-duration="<?php echo absint( $s['evergreen_hours'] ); ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo esc_attr( $css_vars ); ?>"
             aria-label="<?php esc_attr_e( 'Sale countdown timer', 'wsb-pro' ); ?>"
             role="timer">

            <?php if ( ! empty( $s['label_text'] ) ) : ?>
            <div class="wsb-countdown__header" data-wsb-ct-header<?php echo $expired ? ' hidden' : ''; ?>>
                <?php if ( $s['show_icon'] && ! empty( $icon ) ) : ?>
                    <span class="wsb-countdown__icon" aria-hidden="true"><?php echo $icon; ?></span>
                <?php endif; ?>
                <span class="wsb-countdown__title"><?php echo esc_html( $s['label_text'] ); ?></span>
            </div>
            <?php endif; ?>

            <div class="wsb-countdown__timer"<?php echo $expired ? ' hidden' : ''; ?>>
                <?php if ( $s['show_days'] ) : ?>
                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-days><?php echo esc_html( $two( $days ) ); ?></span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_days'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>
                <?php endif; ?>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-hours><?php echo esc_html( $two( $hours ) ); ?></span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_hours'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-minutes><?php echo esc_html( $two( $minutes ) ); ?></span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_minutes'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-seconds><?php echo esc_html( $two( $seconds ) ); ?></span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_seconds'] ); ?></span>
                </div>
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

    /**
     * Get AJAX data.
     *
     * @param WC_Product $product Product.
     * @return array
     */
    /** A deadline to count down to that has not passed (or a message for it). */
    public function has_content( $product, array $config ): bool {
        $s   = $this->settings( $config );
        $end = $this->get_end_time( $product, $s );
        if ( empty( $end ) ) return false;
        if ( 'evergreen' === $end ) return true;
        $ts = (int) WSB_Time::to_timestamp( $end );
        return ! ( $ts && $ts <= time() && 'message' !== $s['expired_action'] );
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
