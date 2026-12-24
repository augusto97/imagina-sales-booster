<?php
/**
 * Urgency Escalator Module
 *
 * Message that intensifies based on remaining time to deadline.
 * Reads settings from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Urgency_Escalator {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'source'          => 'sale_end',
            'custom_end_date' => '',
            'level_1_message' => __( 'This offer ends in {days_text}', 'wsb-pro' ),
            'level_2_message' => __( 'Only {days_text} left on this offer', 'wsb-pro' ),
            'level_3_message' => __( 'Last day of this offer', 'wsb-pro' ),
            'level_4_message' => __( 'Only {hours_text} left on this offer', 'wsb-pro' ),
            'level_5_message' => __( 'Only {minutes_text} left on this offer', 'wsb-pro' ),
            'size'            => 'medium',
            'show_icon'       => true,
            'expired_action'  => 'hide',
            'expired_message' => __( 'This offer has ended.', 'wsb-pro' ),
            'width'           => 'auto',
            'alignment'       => 'left',
            'icon_normal'     => 'clock',
            'icon_warning'    => 'timer',
            'icon_urgent'     => 'fire',
            'animation'       => true,
            'margin_top'      => 12,
            'margin_bottom'   => 12,
        ) );
    }

    /**
     * Render the urgency escalator.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'             => 'line',
            // Level colors (text/icon for each level).
            'color_normal'      => '#5B6270',
            'color_warning'     => '#9A5B00',
            'color_urgent'      => '#B42318',
            // Backgrounds and borders per level (boxed styles).
            'bg_normal'         => '#F6F7F8',
            'bg_warning'        => '#FFF7E8',
            'bg_urgent'         => '#FEF3F1',
            'border_normal'     => '#E5E7EB',
            'border_warning'    => '#F3DDB3',
            'border_urgent'     => '#F6CFC9',
            'border_radius'     => WSB_UI::radius(),
            'font_weight'       => '600',
        ) );

        // A shop that had chosen its own backgrounds (before the one-line
        // style existed) keeps its boxes.
        if ( ! isset( $config['design']['style'] ) ) {
            foreach ( array( 'bg_normal' => '#F3F4F6 #F6F7F8', 'bg_warning' => '#FFFBEB #FFF7E8', 'bg_urgent' => '#FEF2F2 #FEF3F1' ) as $k => $stock ) {
                if ( false === strpos( $stock, strtoupper( (string) $d[ $k ] ) ) ) $d['style'] = 'soft';
            }
        }

        // Resolve end timestamp.
        $end_ts = $this->get_end_timestamp( $product, $s );
        if ( ! $end_ts ) {
            return;
        }

        $remaining_secs = $end_ts - time();

        // Texts saved before {days_text}, {hours_text} and {minutes_text}
        // existed read "1 days", "1 hours", "1 minutes".
        $plural = array(
            '{days} days' => '{days_text}', '{days} días' => '{days_text}',
            '{hours} hours' => '{hours_text}', '{hours} horas' => '{hours_text}',
            '{minutes} minutes' => '{minutes_text}', '{minutes} minutos' => '{minutes_text}',
        );

        // One entry per level (colours/icon/emphasis). Messages stay as
        // templates: the placeholders are filled with the live remaining time
        // here and, as time passes, by the script.
        $levels = array();
        foreach ( array( 1 => 'normal', 2 => 'warning', 3 => 'urgent', 4 => 'urgent', 5 => 'urgent' ) as $i => $tone ) {
            $levels[ $i ] = array(
                'message' => strtr( (string) $s[ "level_{$i}_message" ], $plural ),
                'color'   => $d[ "color_{$tone}" ],
                'bg'      => $d[ "bg_{$tone}" ],
                'border'  => $d[ "border_{$tone}" ],
                'icon'    => $s['show_icon'] ? self::icon( (string) $s[ "icon_{$tone}" ], $tone ) : '',
            );
        }

        if ( $remaining_secs <= 0 ) {
            if ( 'hide' === $s['expired_action'] ) {
                return;
            }
            $level             = 0;
            $active            = $levels[1];
            $active['message'] = $s['expired_message'];
        } else {
            $level             = self::level_for( $remaining_secs );
            $active            = $levels[ $level ];
            $active['message'] = self::fill( $active['message'], $remaining_secs );
        }

        // Variable products: each variation has its own sale end.
        $variation_ends = 'sale_end' === $s['source'] && $product->is_type( 'variable' ) ? $this->variation_sale_ends( $product ) : array();

        $style   = in_array( $d['style'], array( 'line', 'soft', 'accent' ), true ) ? $d['style'] : 'line';
        $classes = array(
            'wsb-urgency-escalator',
            'wsb-urgency-escalator--' . $style,
            'wsb-urgency-escalator--size-' . sanitize_html_class( $s['size'] ),
            'wsb-urgency-escalator--align-' . sanitize_html_class( $s['alignment'] ),
        );
        if ( $s['animation'] ) $classes[] = 'wsb-urgency-escalator--animated';

        $css = WSB_UI::vars( 'wsb-ue', array( 'bg' => $active['bg'], 'text' => $active['color'], 'border' => $active['border'] ) )
            . sprintf(
                '--wsb-ue-radius:%dpx;font-weight:%d;margin-top:%dpx;margin-bottom:%dpx;',
                absint( $d['border_radius'] ), absint( $d['font_weight'] ) ?: 600, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
            );
        if ( 'full' === $s['width'] ) {
            $css .= 'width:100%;';
        } elseif ( preg_match( '/^\d{1,4}px$/', (string) $s['width'] ) ) {
            $css .= 'width:' . $s['width'] . ';';
        }

        ?>
        <div class="wsb-urgency-escalator <?php echo esc_attr( implode( ' ', array_slice( $classes, 1 ) ) ); ?>"
             data-wsb-module="urgency_escalator"
             data-level="<?php echo esc_attr( $level ); ?>"
             data-wsb-ue-end="<?php echo esc_attr( $end_ts ); ?>"
             data-wsb-ue-levels="<?php echo esc_attr( wp_json_encode( $levels ) ); ?>"
             <?php if ( $variation_ends ) : ?>data-wsb-ue-variation-ends="<?php echo esc_attr( wp_json_encode( $variation_ends ) ); ?>"<?php endif; ?>
             data-wsb-ue-days="<?php echo esc_attr( _n( '%d day', '%d days', 1, 'wsb-pro' ) . '|' . _n( '%d day', '%d days', 2, 'wsb-pro' ) ); ?>"
             data-wsb-ue-hours="<?php echo esc_attr( __( '1 hour', 'wsb-pro' ) . '|' . __( '%d hours', 'wsb-pro' ) ); ?>"
             data-wsb-ue-minutes="<?php echo esc_attr( __( '1 minute', 'wsb-pro' ) . '|' . __( '%d minutes', 'wsb-pro' ) ); ?>"
             data-wsb-ue-expired="<?php echo 'message' === $s['expired_action'] ? esc_attr( $s['expired_message'] ) : ''; ?>"
             style="<?php echo esc_attr( $css ); ?>"
             role="status"
             aria-live="polite">

            <?php if ( $s['show_icon'] ) : ?>
            <span class="wsb-urgency-escalator__icon" aria-hidden="true" data-wsb-ue-icon><?php echo $active['icon']; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WSB_UI::icon(). ?></span>
            <?php endif; ?>

            <span class="wsb-urgency-escalator__message" data-wsb-ue-message><?php echo esc_html( $active['message'] ); ?></span>
        </div>
        <?php
    }

    /**
     * Level for the remaining time, as described in the settings:
     * 1 = more than 3 days, 2 = 1–3 days, 3 = last day (> 6 h),
     * 4 = last 6 hours, 5 = last hour.
     */
    public static function level_for( int $remaining_secs ): int {
        $h = $remaining_secs / HOUR_IN_SECONDS;
        if ( $h > 72 ) return 1;
        if ( $h > 24 ) return 2;
        if ( $h > 6 ) return 3;
        if ( $h > 1 ) return 4;
        return 5;
    }

    /** A level's icon; an unknown name falls back to that level's default. */
    private static function icon( string $name, string $tone ): string {
        return WSB_UI::icon( $name, '', 20 ) ?: WSB_UI::icon( array( 'normal' => 'clock', 'warning' => 'timer', 'urgent' => 'fire' )[ $tone ], '', 20 );
    }

    /** "1 day" / "2 days". */
    private static function days_text( int $days ): string {
        /* translators: %d: number of days left */
        return sprintf( _n( '%d day', '%d days', $days, 'wsb-pro' ), $days );
    }

    /**
     * Fill {days_text}, {hours_text}, {minutes_text} ("1 day", "2 days") and
     * {days}, {hours}, {minutes} (just the number) — whole units left
     * (2 days 3 h → "2"), never below 1.
     */
    public static function fill( string $template, int $remaining_secs ): string {
        $days    = max( 1, intdiv( $remaining_secs, DAY_IN_SECONDS ) );
        $hours   = max( 1, intdiv( $remaining_secs, HOUR_IN_SECONDS ) );
        $minutes = max( 1, intdiv( $remaining_secs, MINUTE_IN_SECONDS ) );
        return strtr( $template, array(
            '{days_text}'    => self::days_text( $days ),
            '{hours_text}'   => 1 === $hours ? __( '1 hour', 'wsb-pro' ) : sprintf( __( '%d hours', 'wsb-pro' ), $hours ),
            '{minutes_text}' => 1 === $minutes ? __( '1 minute', 'wsb-pro' ) : sprintf( __( '%d minutes', 'wsb-pro' ), $minutes ),
            '{days}'         => (string) $days,
            '{hours}'        => (string) $hours,
            '{minutes}'      => (string) $minutes,
        ) );
    }

    /**
     * Deadline: a custom date (store timezone), or the product's sale end —
     * only while the sale is running, and per variation on variable products.
     */
    private function get_end_timestamp( $product, array $s ) {
        if ( 'custom' === $s['source'] ) {
            $ts = ! empty( $s['custom_end_date'] ) ? WSB_Time::to_timestamp( $s['custom_end_date'] ) : false;
            return $ts ?: false;
        }

        if ( ! $product->is_on_sale() ) {
            return false; // no sale running (or one that starts later)
        }
        if ( $product->is_type( 'variable' ) ) {
            $ends = $this->variation_sale_ends( $product );
            return $ends ? min( $ends ) : false;
        }
        $sale_end = $product->get_date_on_sale_to();
        return $sale_end ? $sale_end->getTimestamp() : false;
    }

    /**
     * @return array<int,int> Variation ID => sale end timestamp (variations on sale).
     */
    private function variation_sale_ends( $product ): array {
        $ends = array();
        foreach ( $product->get_children() as $child_id ) {
            $v = wc_get_product( $child_id );
            if ( $v && $v->is_on_sale() && $v->get_date_on_sale_to() ) {
                $ends[ (int) $child_id ] = $v->get_date_on_sale_to()->getTimestamp();
            }
        }
        return $ends;
    }

    public function has_content( $product, array $config ): bool {
        $s  = $this->settings( $config );
        $ts = (int) $this->get_end_timestamp( $product, $s );
        return $ts && ! ( $ts <= time() && 'hide' === $s['expired_action'] );
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return false;
    }
}
