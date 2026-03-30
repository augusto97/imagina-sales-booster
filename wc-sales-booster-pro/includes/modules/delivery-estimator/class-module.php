<?php
/**
 * Delivery Estimator Module
 *
 * Shows estimated delivery date with live countdown to daily cutoff.
 * Skips weekends and non-business days.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Delivery_Estimator {

    const MODULE_ID = 'delivery_estimator';

    public function render( $product, array $config ): void {
        if ( ! $product->is_in_stock() ) return;

        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'cutoff_time'       => '14:00',
            'shipping_days'     => 2,
            'exclude_weekends'  => true,
            'non_business_days' => '',
            'message_before'    => __( 'Order within {time_remaining} to receive it by {delivery_date}', 'wsb-pro' ),
            'message_after'     => __( 'Estimated delivery: {delivery_date}', 'wsb-pro' ),
            'countdown_label'   => __( 'Order within', 'wsb-pro' ),
            'delivery_label'    => __( 'Estimated delivery', 'wsb-pro' ),
            'show_icon'         => true,
            'show_countdown'    => true,
            'show_date_line'    => true,
            'date_format'       => 'l, F j',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => '#F0FDF4',
            'text_color'    => '#374151',
            'highlight'     => '#15803D',
            'icon_color'    => '#16A34A',
            'border_color'  => '#BBF7D0',
            'border_radius' => '8',
            'size'          => 'medium',
        ) );

        $cutoff_time      = sanitize_text_field( $s['cutoff_time'] );
        $shipping_days    = absint( $s['shipping_days'] );
        $exclude_weekends = (bool) $s['exclude_weekends'];
        $non_business     = $this->parse_non_business( $s['non_business_days'] );

        // Calculate delivery date server-side.
        $now           = current_datetime();
        $cutoff_today  = $this->parse_cutoff( $cutoff_time, $now );
        $before_cutoff = $now < $cutoff_today;
        $start_date    = $before_cutoff ? $now : $now->modify( '+1 day' );
        $delivery_date = $this->calculate_delivery_date( $start_date, $shipping_days, $exclude_weekends, $non_business );
        $delivery_fmt  = wp_date( $s['date_format'], $delivery_date->getTimestamp() );

        // Build message.
        if ( $before_cutoff ) {
            $diff = $now->diff( $cutoff_today );
            $time_str = ( (int) $diff->h > 0 ? $diff->h . 'h ' : '' ) . $diff->i . 'm';
            $message = str_replace(
                array( '{time_remaining}', '{delivery_date}' ),
                array( trim( $time_str ), $delivery_fmt ),
                $s['message_before']
            );
        } else {
            $message = str_replace( '{delivery_date}', $delivery_fmt, $s['message_after'] );
        }

        $style = sanitize_html_class( $d['style'] );
        $size  = sanitize_html_class( $d['size'] );

        $css = sprintf(
            '--wsb-de-bg:%s;--wsb-de-text:%s;--wsb-de-hi:%s;--wsb-de-icon:%s;--wsb-de-border:%s;--wsb-de-radius:%spx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['highlight'] ), esc_attr( $d['icon_color'] ),
            esc_attr( $d['border_color'] ), (int) $d['border_radius']
        );

        $non_business_json = wp_json_encode( array_values( $non_business ) );
        $classes = array( 'wsb-de', 'wsb-de--' . $style, 'wsb-de--size-' . $size );

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="delivery_estimator"
             data-wsb-delivery
             data-cutoff-time="<?php echo esc_attr( $cutoff_time ); ?>"
             data-cutoff-iso="<?php echo esc_attr( $cutoff_today->format( 'c' ) ); ?>"
             data-shipping-days="<?php echo esc_attr( $shipping_days ); ?>"
             data-exclude-weekends="<?php echo $exclude_weekends ? '1' : '0'; ?>"
             data-non-business="<?php echo esc_attr( $non_business_json ); ?>"
             data-message-before="<?php echo esc_attr( $s['message_before'] ); ?>"
             data-message-after="<?php echo esc_attr( $s['message_after'] ); ?>"
             data-delivery-label="<?php echo esc_attr( $s['delivery_label'] ); ?>"
             data-countdown-label="<?php echo esc_attr( $s['countdown_label'] ); ?>"
             style="<?php echo $css; ?>"
             role="status">

            <?php if ( $s['show_icon'] ) : ?>
                <div class="wsb-de__icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                        <path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zM18 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                    </svg>
                </div>
            <?php endif; ?>

            <div class="wsb-de__content">
                <p class="wsb-de__message" data-wsb-de-message><?php echo esc_html( $message ); ?></p>

                <?php if ( $s['show_countdown'] && $before_cutoff ) : ?>
                    <p class="wsb-de__countdown" data-wsb-de-countdown>
                        <span class="wsb-de__countdown-label"><?php echo esc_html( $s['countdown_label'] ); ?></span>
                        <span class="wsb-de__countdown-time" data-wsb-de-time></span>
                    </p>
                <?php endif; ?>

                <?php if ( $s['show_date_line'] ) : ?>
                    <p class="wsb-de__date" data-wsb-de-date>
                        <span class="wsb-de__date-label"><?php echo esc_html( $s['delivery_label'] ); ?>:</span>
                        <strong><?php echo esc_html( $delivery_fmt ); ?></strong>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array(
            'in_stock'     => $product->is_in_stock(),
            'stock_status' => $product->get_stock_status(),
        );
    }

    public function is_critical() {
        return false;
    }

    private function parse_non_business( $input ) {
        if ( is_array( $input ) ) return $input;
        if ( empty( $input ) ) return array();
        // Support comma-separated dates: "2026-12-25, 2026-01-01"
        return array_map( 'trim', explode( ',', $input ) );
    }

    private function parse_cutoff( $cutoff_time, $now ) {
        $parts = explode( ':', $cutoff_time );
        return $now->setTime( absint( $parts[0] ?? 14 ), absint( $parts[1] ?? 0 ), 0 );
    }

    private function calculate_delivery_date( $start_date, $shipping_days, $exclude_weekends, $non_business ) {
        $date       = $start_date;
        $days_added = 0;
        $max        = $shipping_days + 60;
        $i          = 0;

        while ( $days_added < $shipping_days && $i < $max ) {
            $date = $date->modify( '+1 day' );
            $i++;
            if ( $exclude_weekends && (int) $date->format( 'N' ) >= 6 ) continue;
            if ( in_array( $date->format( 'Y-m-d' ), $non_business, true ) ) continue;
            $days_added++;
        }

        return $date;
    }
}
