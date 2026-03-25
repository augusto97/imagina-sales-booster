<?php
/**
 * Delivery Estimator Module
 *
 * Shows an estimated delivery date on the product page with a live countdown
 * to the daily cutoff time. Skips weekends and non-business days.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Delivery_Estimator {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'delivery_estimator';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'cutoff_time'        => '14:00',
        'shipping_days'      => 2,
        'exclude_weekends'   => true,
        'non_business_days'  => array(), // Array of 'Y-m-d' date strings.
        'date_format'        => 'l, F j',
        'message_template'   => 'Order within {time_remaining} to receive it by {delivery_date}',
        'fallback_message'   => 'Delivery estimate available at checkout',
        'delivery_label'     => 'Estimated delivery',
        'colors'             => array(
            'background'    => '#f0fdf4',
            'text'          => '#374151',
            'highlight'     => '#15803d',
            'icon'          => '#16a34a',
            'border'        => '#bbf7d0',
        ),
    );

    /**
     * Render the delivery estimator on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        // Do not render for out-of-stock products.
        if ( ! $product->is_in_stock() ) {
            return;
        }

        $cutoff_time       = sanitize_text_field( $config['cutoff_time'] );
        $shipping_days     = absint( $config['shipping_days'] );
        $exclude_weekends  = (bool) $config['exclude_weekends'];
        $non_business_days = is_array( $config['non_business_days'] ) ? $config['non_business_days'] : array();
        $date_format       = sanitize_text_field( $config['date_format'] );

        // Calculate delivery date server-side.
        $now            = current_datetime();
        $cutoff_today   = $this->parse_cutoff( $cutoff_time, $now );
        $is_before_cutoff = $now < $cutoff_today;

        // Start date: today if before cutoff, tomorrow otherwise.
        $start_date = $is_before_cutoff ? $now : $now->modify( '+1 day' );

        $delivery_date = $this->calculate_delivery_date(
            $start_date,
            $shipping_days,
            $exclude_weekends,
            $non_business_days
        );

        $delivery_formatted = wp_date( $date_format, $delivery_date->getTimestamp() );

        // Time remaining until cutoff (for the countdown).
        $cutoff_iso = $cutoff_today->format( 'c' );

        // Build the message for initial server-side render.
        if ( $is_before_cutoff ) {
            $diff      = $now->diff( $cutoff_today );
            $hours     = (int) $diff->h;
            $minutes   = (int) $diff->i;
            $time_remaining = '';

            if ( $hours > 0 ) {
                /* translators: %d: number of hours */
                $time_remaining .= sprintf( _n( '%dh', '%dh', $hours, 'wsb-pro' ), $hours ) . ' ';
            }
            /* translators: %d: number of minutes */
            $time_remaining .= sprintf( _n( '%dm', '%dm', $minutes, 'wsb-pro' ), $minutes );

            $message = str_replace(
                array( '{time_remaining}', '{delivery_date}' ),
                array( trim( $time_remaining ), $delivery_formatted ),
                $config['message_template']
            );
        } else {
            $message = str_replace(
                '{delivery_date}',
                $delivery_formatted,
                esc_html( $config['delivery_label'] ) . ': {delivery_date}'
            );
        }

        $inline_style = sprintf(
            '--wsb-de-bg:%s;--wsb-de-text:%s;--wsb-de-highlight:%s;--wsb-de-icon:%s;--wsb-de-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['highlight'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['border'] )
        );

        // Non-business days JSON for JS recalculation.
        $non_business_json = wp_json_encode( array_values( $non_business_days ) );

        ?>
        <div class="wsb-delivery-estimator"
             data-wsb-module="delivery_estimator"
             data-wsb-delivery
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             data-cutoff-time="<?php echo esc_attr( $cutoff_time ); ?>"
             data-cutoff-iso="<?php echo esc_attr( $cutoff_iso ); ?>"
             data-shipping-days="<?php echo esc_attr( $shipping_days ); ?>"
             data-exclude-weekends="<?php echo $exclude_weekends ? '1' : '0'; ?>"
             data-non-business="<?php echo esc_attr( $non_business_json ); ?>"
             data-date-format="<?php echo esc_attr( $date_format ); ?>"
             data-message-template="<?php echo esc_attr( $config['message_template'] ); ?>"
             data-delivery-label="<?php echo esc_attr( $config['delivery_label'] ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Delivery estimate', 'wsb-pro' ); ?>">

            <div class="wsb-delivery-estimator__icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                    <path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zM18 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                </svg>
            </div>

            <div class="wsb-delivery-estimator__content">
                <p class="wsb-delivery-estimator__message" data-wsb-de-message>
                    <?php echo esc_html( $message ); ?>
                </p>

                <?php if ( $is_before_cutoff ) : ?>
                    <p class="wsb-delivery-estimator__countdown" data-wsb-de-countdown>
                        <span class="wsb-delivery-estimator__countdown-label">
                            <?php esc_html_e( 'Order within', 'wsb-pro' ); ?>
                        </span>
                        <span class="wsb-delivery-estimator__countdown-time" data-wsb-de-time></span>
                    </p>
                <?php endif; ?>

                <p class="wsb-delivery-estimator__date" data-wsb-de-date>
                    <span class="wsb-delivery-estimator__date-label">
                        <?php echo esc_html( $config['delivery_label'] ); ?>:
                    </span>
                    <strong><?php echo esc_html( $delivery_formatted ); ?></strong>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array(
            'in_stock'     => $product->is_in_stock(),
            'stock_status' => $product->get_stock_status(),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }

    /**
     * Parse the cutoff time string into a DateTimeImmutable for today.
     *
     * @param string             $cutoff_time HH:MM format.
     * @param DateTimeImmutable  $now         Current datetime.
     * @return DateTimeImmutable
     */
    private function parse_cutoff( $cutoff_time, $now ) {
        $parts = explode( ':', $cutoff_time );
        $hour  = isset( $parts[0] ) ? absint( $parts[0] ) : 14;
        $min   = isset( $parts[1] ) ? absint( $parts[1] ) : 0;

        return $now->setTime( $hour, $min, 0 );
    }

    /**
     * Calculate the delivery date from a start date, adding business days.
     *
     * @param DateTimeImmutable $start_date       The starting date.
     * @param int               $shipping_days    Number of shipping/business days.
     * @param bool              $exclude_weekends Whether to skip Saturday and Sunday.
     * @param array             $non_business     Array of 'Y-m-d' non-business dates.
     * @return DateTimeImmutable
     */
    private function calculate_delivery_date( $start_date, $shipping_days, $exclude_weekends, $non_business ) {
        $date           = $start_date;
        $days_added     = 0;
        $max_iterations = $shipping_days + 60; // Safety limit.
        $iteration      = 0;

        while ( $days_added < $shipping_days && $iteration < $max_iterations ) {
            $date = $date->modify( '+1 day' );
            $iteration++;

            // Skip weekends.
            if ( $exclude_weekends ) {
                $dow = (int) $date->format( 'N' ); // 6=Sat, 7=Sun.
                if ( $dow >= 6 ) {
                    continue;
                }
            }

            // Skip non-business days.
            $date_str = $date->format( 'Y-m-d' );
            if ( in_array( $date_str, $non_business, true ) ) {
                continue;
            }

            $days_added++;
        }

        return $date;
    }
}
