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

    /**
     * Render the countdown timer.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        // Admin saves under $config['settings'] and $config['design'].
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'timer_type'       => 'fixed',
            'evergreen_hours'  => 24,
            'custom_end_date'  => '',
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
        <div class="wsb-countdown wsb-countdown--<?php echo $style; ?> <?php echo $size_class; ?>"
             data-wsb-module="countdown_timer"
             data-wsb-countdown
             data-end-time="<?php echo esc_attr( $end_time ); ?>"
             data-type="<?php echo esc_attr( $s['timer_type'] ); ?>"
             data-design="<?php echo $style; ?>"
             data-show-days="<?php echo $s['show_days'] ? '1' : '0'; ?>"
             data-expired-message="<?php echo 'message' === $s['expired_action'] ? esc_attr( $s['expired_message'] ) : ''; ?>"
             data-evergreen-duration="<?php echo absint( $s['evergreen_hours'] ); ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $css_vars; ?>"
             aria-label="<?php esc_attr_e( 'Sale countdown timer', 'wsb-pro' ); ?>"
             role="timer">

            <?php if ( ! empty( $s['label_text'] ) ) : ?>
            <div class="wsb-countdown__header">
                <?php if ( $s['show_icon'] && ! empty( $icon ) ) : ?>
                    <span class="wsb-countdown__icon" aria-hidden="true"><?php echo $icon; ?></span>
                <?php endif; ?>
                <span class="wsb-countdown__title"><?php echo esc_html( $s['label_text'] ); ?></span>
            </div>
            <?php endif; ?>

            <div class="wsb-countdown__timer">
                <?php if ( $s['show_days'] ) : ?>
                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-days>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_days'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>
                <?php endif; ?>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-hours>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_hours'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-minutes>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_minutes'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-seconds>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $s['label_seconds'] ); ?></span>
                </div>
            </div>

            <div class="wsb-countdown__expired" data-wsb-ct-expired style="display:none;"></div>
        </div>
        <?php
    }

    /**
     * Get AJAX data.
     *
     * @param WC_Product $product Product.
     * @return array
     */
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

        // Custom end date from admin.
        if ( ! empty( $s['custom_end_date'] ) ) {
            return WSB_Time::to_iso( $s['custom_end_date'] );
        }

        // WooCommerce sale end date.
        $sale_end = $product->get_date_on_sale_to();
        if ( $sale_end ) {
            return $sale_end->date( 'c' );
        }

        return '';
    }
}
