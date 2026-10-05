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

    /**
     * Render the urgency escalator.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'source'          => 'sale_end',
            'custom_end_date' => '',
            'level_1_message' => __( 'Sale ending soon', 'wsb-pro' ),
            'level_2_message' => __( 'Sale ends in {days} days!', 'wsb-pro' ),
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

        $remaining_secs  = $end_ts - time();
        $hours_remaining = $remaining_secs / 3600;
        $days_remaining  = $remaining_secs / 86400;

        // Build thresholds with separate bg/text/border colors per level.
        $thresholds = array(
            array(
                'hours_remaining' => 72,
                'message'         => str_replace( '{days}', max( 1, (int) floor( $days_remaining ) ), $s['level_1_message'] ),
                'color'           => $d['color_normal'],
                'bg'              => $d['bg_normal'],
                'border'          => $d['border_normal'],
                'icon'            => 'info',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 24,
                'message'         => str_replace( '{days}', max( 1, (int) floor( $days_remaining ) ), $s['level_2_message'] ),
                'color'           => $d['color_warning'],
                'bg'              => $d['bg_warning'],
                'border'          => $d['border_warning'],
                'icon'            => 'warning',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 6,
                'message'         => $s['level_3_message'],
                'color'           => $d['color_urgent'],
                'bg'              => $d['bg_urgent'],
                'border'          => $d['border_urgent'],
                'icon'            => 'fire',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 1,
                'message'         => str_replace( '{hours}', max( 1, (int) ceil( $hours_remaining ) ), $s['level_4_message'] ),
                'color'           => $d['color_urgent'],
                'bg'              => $d['bg_urgent'],
                'border'          => $d['border_urgent'],
                'icon'            => 'fire',
                'animation'       => 'pulse',
            ),
            array(
                'hours_remaining' => 0,
                'message'         => $s['level_5_message'],
                'color'           => $d['color_urgent'],
                'bg'              => $d['bg_urgent'],
                'border'          => $d['border_urgent'],
                'icon'            => 'fire',
                'animation'       => 'shake',
            ),
        );

        if ( $remaining_secs <= 0 ) {
            if ( 'hide' === $s['expired_action'] ) {
                return;
            }
            // Show expired message.
            $active = array(
                'message'   => $s['expired_message'],
                'color'     => $d['color_normal'],
                'bg'        => $d['bg_normal'],
                'border'    => $d['border_normal'],
                'icon'      => 'info',
                'animation' => 'none',
            );
        } else {
            $active = $this->get_active_threshold( $hours_remaining, $thresholds );
            if ( ! $active ) {
                return;
            }
        }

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

        // JSON for JS to update thresholds dynamically.
        $thresholds_json = wp_json_encode( $thresholds );

        ?>
        <div class="wsb-urgency-escalator <?php echo esc_attr( $size_class . ' ' . $anim_class ); ?>"
             data-wsb-module="urgency_escalator"
             data-wsb-ue-end="<?php echo esc_attr( $end_ts ); ?>"
             data-wsb-ue-thresholds="<?php echo esc_attr( $thresholds_json ); ?>"
             style="<?php echo $css; ?>"
             role="status"
             aria-live="polite">

            <?php if ( $s['show_icon'] ) : ?>
            <span class="wsb-urgency-escalator__icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput ?>
                </svg>
            </span>
            <?php endif; ?>

            <span class="wsb-urgency-escalator__message" data-wsb-ue-message>
                <?php echo esc_html( $active['message'] ); ?>
            </span>
        </div>
        <?php
    }

    /**
     * Get end timestamp from product sale date or custom date.
     */
    private function get_end_timestamp( $product, array $s ) {
        if ( 'custom' === $s['source'] && ! empty( $s['custom_end_date'] ) ) {
            $ts = WSB_Time::to_timestamp( $s['custom_end_date'] );
            return $ts ?: false;
        }

        $sale_end = $product->get_date_on_sale_to();
        return $sale_end ? $sale_end->getTimestamp() : false;
    }

    /**
     * Find matching threshold.
     */
    private function get_active_threshold( float $hours_remaining, array $thresholds ): ?array {
        usort( $thresholds, static function ( $a, $b ) {
            return $b['hours_remaining'] - $a['hours_remaining'];
        } );

        $match = null;
        foreach ( $thresholds as $t ) {
            if ( $hours_remaining <= $t['hours_remaining'] ) {
                $match = $t;
            }
        }

        return $match ?? ( $hours_remaining > 0 ? $thresholds[0] : null );
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return false;
    }
}
