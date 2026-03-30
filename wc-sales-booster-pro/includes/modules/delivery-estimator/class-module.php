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

    public function render( $product, array $config ): void {
        if ( ! $product->is_in_stock() ) return;

        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'cutoff_time'       => '14:00',
            'shipping_days'     => 2,
            'exclude_weekends'  => true,
            'non_business_days' => '',
            'message_before'    => __( 'Order in the next {time_remaining} and receive it {delivery_date}', 'wsb-pro' ),
            'message_after'     => __( 'Receive it {delivery_date}', 'wsb-pro' ),
            'show_icon'         => true,
            'date_format'       => 'l, F j',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'minimal',
            'bg_color'      => '#F0FDF4',
            'text_color'    => '#374151',
            'highlight'     => '#15803D',
            'icon_color'    => '#16A34A',
            'border_color'  => '#BBF7D0',
            'border_radius' => '8',
        ) );

        $cutoff_time      = sanitize_text_field( $s['cutoff_time'] );
        $shipping_days    = absint( $s['shipping_days'] );
        $exclude_weekends = (bool) $s['exclude_weekends'];
        $non_business     = $this->parse_non_business( $s['non_business_days'] );

        $now           = current_datetime();
        $cutoff_today  = $this->parse_cutoff( $cutoff_time, $now );
        $before_cutoff = $now < $cutoff_today;
        $start_date    = $before_cutoff ? $now : $now->modify( '+1 day' );
        $delivery_date = $this->calculate_delivery_date( $start_date, $shipping_days, $exclude_weekends, $non_business );
        $delivery_fmt  = wp_date( $s['date_format'], $delivery_date->getTimestamp() );

        // Build single message.
        if ( $before_cutoff ) {
            $diff     = $now->diff( $cutoff_today );
            $time_str = ( (int) $diff->h > 0 ? $diff->h . 'h ' : '' ) . $diff->i . 'm';
            $message  = str_replace(
                array( '{time_remaining}', '{delivery_date}' ),
                array( '<strong>' . trim( $time_str ) . '</strong>', '<strong>' . $delivery_fmt . '</strong>' ),
                $s['message_before']
            );
        } else {
            $message = str_replace( '{delivery_date}', '<strong>' . $delivery_fmt . '</strong>', $s['message_after'] );
        }

        $style = sanitize_html_class( $d['style'] );
        $css   = sprintf(
            '--wsb-de-bg:%s;--wsb-de-text:%s;--wsb-de-hi:%s;--wsb-de-icon:%s;--wsb-de-border:%s;--wsb-de-radius:%spx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['highlight'] ), esc_attr( $d['icon_color'] ),
            esc_attr( $d['border_color'] ), (int) $d['border_radius']
        );

        $non_business_json = wp_json_encode( array_values( $non_business ) );

        ?>
        <div class="wsb-de wsb-de--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="delivery_estimator"
             data-wsb-delivery
             data-cutoff-time="<?php echo esc_attr( $cutoff_time ); ?>"
             data-shipping-days="<?php echo esc_attr( $shipping_days ); ?>"
             data-exclude-weekends="<?php echo $exclude_weekends ? '1' : '0'; ?>"
             data-non-business="<?php echo esc_attr( $non_business_json ); ?>"
             data-message-before="<?php echo esc_attr( $s['message_before'] ); ?>"
             data-message-after="<?php echo esc_attr( $s['message_after'] ); ?>"
             style="<?php echo $css; ?>"
             role="status">

            <?php if ( $s['show_icon'] ) : ?>
                <span class="wsb-de__icon" aria-hidden="true">🚚</span>
            <?php endif; ?>

            <span class="wsb-de__text" data-wsb-de-message><?php echo wp_kses( $message, array( 'strong' => array() ) ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array( 'in_stock' => $product->is_in_stock() );
    }

    public function is_critical() {
        return false;
    }

    private function parse_non_business( $input ) {
        if ( is_array( $input ) ) return $input;
        if ( empty( $input ) ) return array();
        // Support both comma-separated and newline-separated.
        $input = str_replace( array( "\r\n", "\r", "\n" ), ',', $input );
        return array_filter( array_map( 'trim', explode( ',', $input ) ) );
    }

    private function parse_cutoff( $cutoff_time, $now ) {
        $parts = explode( ':', $cutoff_time );
        return $now->setTime( absint( $parts[0] ?? 14 ), absint( $parts[1] ?? 0 ), 0 );
    }

    private function calculate_delivery_date( $start_date, $shipping_days, $exclude_weekends, $non_business ) {
        $date = $start_date;
        $added = 0;
        $i = 0;
        while ( $added < $shipping_days && $i < $shipping_days + 60 ) {
            $date = $date->modify( '+1 day' );
            $i++;
            if ( $exclude_weekends && (int) $date->format( 'N' ) >= 6 ) continue;
            if ( in_array( $date->format( 'Y-m-d' ), $non_business, true ) ) continue;
            $added++;
        }
        return $date;
    }
}
