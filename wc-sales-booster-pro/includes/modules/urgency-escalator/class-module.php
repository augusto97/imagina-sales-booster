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

    /** SVG icon paths. */
    private static $icons = array(
        'info'    => '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>',
        'warning' => '<path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>',
        'fire'    => '<path d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/>',
    );

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'source'          => 'sale_end',
            'custom_end_date' => '',
            'level_1_message' => __( 'Sale ending soon', 'wsb-pro' ),
            'level_2_message' => __( 'Sale ends in {days_text}!', 'wsb-pro' ),
            'level_3_message' => __( 'Last day! Sale ends today!', 'wsb-pro' ),
            'level_4_message' => __( 'Only {hours} hours left!', 'wsb-pro' ),
            'level_5_message' => __( 'Last minutes! Act NOW!', 'wsb-pro' ),
            'size'            => 'medium',
            'show_icon'       => true,
            'expired_action'  => 'hide',
            'expired_message' => __( 'This offer has ended.', 'wsb-pro' ),
            'width'           => 'auto',
            'alignment'       => 'left',
            'margin_top'      => 8,
            'margin_bottom'   => 8,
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
            // Level colors (text/icon for each level).
            'color_normal'      => '#6B7280',
            'color_warning'     => '#92400E',
            'color_urgent'      => '#991B1B',
            // Backgrounds per level.
            'bg_normal'         => '#F3F4F6',
            'bg_warning'        => '#FFFBEB',
            'bg_urgent'         => '#FEF2F2',
            // Borders per level.
            'border_normal'     => '#D1D5DB',
            'border_warning'    => '#FDE68A',
            'border_urgent'     => '#FECACA',
            'border_radius'     => '6',
            'font_weight'       => '600',
        ) );

        // Resolve end timestamp.
        $end_ts = $this->get_end_timestamp( $product, $s );
        if ( ! $end_ts ) {
            return;
        }

        $remaining_secs = $end_ts - time();

        // Texts saved before {days_text} existed read "1 days" on the last day.
        for ( $i = 1; $i <= 5; $i++ ) {
            $s[ "level_{$i}_message" ] = str_replace( array( '{days} days', '{days} días' ), '{days_text}', (string) $s[ "level_{$i}_message" ] );
        }

        // One entry per level (colours/icon/animation). Messages stay as
        // templates: {days}, {hours} and {minutes} are filled with the live
        // remaining time here and, as time passes, by the script.
        $levels = array(
            1 => array( 'message' => $s['level_1_message'], 'color' => $d['color_normal'], 'bg' => $d['bg_normal'], 'border' => $d['border_normal'], 'icon' => 'info', 'animation' => 'none' ),
            2 => array( 'message' => $s['level_2_message'], 'color' => $d['color_warning'], 'bg' => $d['bg_warning'], 'border' => $d['border_warning'], 'icon' => 'warning', 'animation' => 'none' ),
            3 => array( 'message' => $s['level_3_message'], 'color' => $d['color_urgent'], 'bg' => $d['bg_urgent'], 'border' => $d['border_urgent'], 'icon' => 'fire', 'animation' => 'none' ),
            4 => array( 'message' => $s['level_4_message'], 'color' => $d['color_urgent'], 'bg' => $d['bg_urgent'], 'border' => $d['border_urgent'], 'icon' => 'fire', 'animation' => 'pulse' ),
            5 => array( 'message' => $s['level_5_message'], 'color' => $d['color_urgent'], 'bg' => $d['bg_urgent'], 'border' => $d['border_urgent'], 'icon' => 'fire', 'animation' => 'shake' ),
        );

        if ( $remaining_secs <= 0 ) {
            if ( 'hide' === $s['expired_action'] ) {
                return;
            }
            $active = array(
                'message'   => $s['expired_message'],
                'color'     => $d['color_normal'],
                'bg'        => $d['bg_normal'],
                'border'    => $d['border_normal'],
                'icon'      => 'info',
                'animation' => 'none',
            );
        } else {
            $active            = $levels[ self::level_for( $remaining_secs ) ];
            $active['message'] = self::fill( $active['message'], $remaining_secs );
        }

        // Variable products: each variation has its own sale end.
        $variation_ends = 'sale_end' === $s['source'] && $product->is_type( 'variable' ) ? $this->variation_sale_ends( $product ) : array();

        $icon_svg  = self::$icons[ $active['icon'] ?? 'info' ] ?? self::$icons['info'];
        $animation = $active['animation'] ?? 'none';

        $size_class = 'wsb-urgency-escalator--size-' . sanitize_html_class( $s['size'] );
        $anim_class = 'none' !== $animation ? 'wsb-urgency-escalator--' . sanitize_html_class( $animation ) : '';

        // Width.
        $width_css = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        // Alignment.
        $align_map = array( 'left' => '', 'center' => 'margin-left:auto;margin-right:auto;', 'right' => 'margin-left:auto;' );
        $align_css = $align_map[ $s['alignment'] ] ?? '';

        $css = sprintf(
            '--wsb-ue-bg:%s;--wsb-ue-text:%s;--wsb-ue-border:%s;--wsb-ue-icon:%s;border-radius:%spx;font-weight:%s;margin-top:%dpx;margin-bottom:%dpx;%s%s',
            esc_attr( $active['bg'] ?? $d['bg_normal'] ),
            esc_attr( $active['color'] ?? $d['color_normal'] ),
            esc_attr( $active['border'] ?? $d['border_normal'] ),
            esc_attr( $active['color'] ?? $d['color_normal'] ),
            absint( $d['border_radius'] ),
            esc_attr( $d['font_weight'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css,
            $align_css
        );

        $levels_json = wp_json_encode( $levels );

        ?>
        <div class="wsb-urgency-escalator <?php echo esc_attr( $size_class . ' ' . $anim_class ); ?>"
             data-wsb-module="urgency_escalator"
             data-wsb-ue-end="<?php echo esc_attr( $end_ts ); ?>"
             data-wsb-ue-levels="<?php echo esc_attr( $levels_json ); ?>"
             <?php if ( $variation_ends ) : ?>data-wsb-ue-variation-ends="<?php echo esc_attr( wp_json_encode( $variation_ends ) ); ?>"<?php endif; ?>
             data-wsb-ue-days="<?php echo esc_attr( _n( '%d day', '%d days', 1, 'wsb-pro' ) . '|' . _n( '%d day', '%d days', 2, 'wsb-pro' ) ); ?>"
             data-wsb-ue-expired="<?php echo 'message' === $s['expired_action'] ? esc_attr( $s['expired_message'] ) : ''; ?>"
             style="<?php echo esc_attr( $css ); ?>"
             role="status"
             aria-live="polite">

            <?php if ( $s['show_icon'] ) : ?>
            <span class="wsb-urgency-escalator__icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput ?>
                </svg>
            </span>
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

    /** "1 day" / "2 days". */
    private static function days_text( int $days ): string {
        /* translators: %d: number of days left */
        return sprintf( _n( '%d day', '%d days', $days, 'wsb-pro' ), $days );
    }

    /**
     * Fill {days_text} ("1 day", "2 days"), {days}, {hours}, {minutes} — whole units left (2 days 3 h → "2"),
     * never below 1.
     */
    public static function fill( string $template, int $remaining_secs ): string {
        $days = max( 1, (int) floor( $remaining_secs / DAY_IN_SECONDS ) );
        return str_replace(
            array( '{days_text}', '{days}', '{hours}', '{minutes}' ),
            array(
                self::days_text( $days ),
                (string) max( 1, (int) floor( $remaining_secs / DAY_IN_SECONDS ) ),
                (string) max( 1, (int) floor( $remaining_secs / HOUR_IN_SECONDS ) ),
                (string) max( 1, (int) floor( $remaining_secs / MINUTE_IN_SECONDS ) ),
            ),
            $template
        );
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
