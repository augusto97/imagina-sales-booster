<?php
/**
 * Countdown Timer Module
 *
 * Shows countdown to sale end date. Supports fixed (WooCommerce sale schedule),
 * evergreen (cookie-based per visitor), and recurring types.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Countdown_Timer {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'countdown_timer';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'type'               => 'fixed',       // fixed | evergreen
        'end_date'           => '',            // ISO 8601 date for fixed type
        'evergreen_duration' => 24,            // hours for evergreen type
        'design_style'       => 'flip-clock',  // flip-clock | progress-bar | minimal | circular
        'expired_message'    => '',            // message to show on expiry, empty = hide
        'show_days'          => true,
        'colors'             => array(
            'background' => '#1a1a2e',
            'text'       => '#ffffff',
            'accent'     => '#e94560',
            'label'      => '#a0a0b0',
        ),
        'labels'             => array(
            'days'    => '',
            'hours'   => '',
            'minutes' => '',
            'seconds' => '',
        ),
    );

    /**
     * Render the countdown timer on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $end_time = $this->get_end_time( $product, $config );

        if ( empty( $end_time ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $labels = wp_parse_args(
            isset( $config['labels'] ) ? $config['labels'] : array(),
            array(
                'days'    => __( 'Days', 'wsb-pro' ),
                'hours'   => __( 'Hours', 'wsb-pro' ),
                'minutes' => __( 'Min', 'wsb-pro' ),
                'seconds' => __( 'Sec', 'wsb-pro' ),
            )
        );

        $style  = esc_attr( $config['design_style'] );
        $type   = esc_attr( $config['type'] );

        $expired_message = ! empty( $config['expired_message'] )
            ? esc_attr( $config['expired_message'] )
            : '';

        $show_days = $config['show_days'] ? '1' : '0';

        $evergreen_duration = absint( $config['evergreen_duration'] );

        // Build inline CSS variables for color overrides.
        $inline_style = sprintf(
            '--wsb-ct-bg:%s;--wsb-ct-text:%s;--wsb-ct-accent:%s;--wsb-ct-label:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['label'] )
        );

        ?>
        <div class="wsb-countdown wsb-countdown--<?php echo $style; ?>"
             data-wsb-module="countdown_timer"
             data-wsb-countdown
             data-end-time="<?php echo esc_attr( $end_time ); ?>"
             data-type="<?php echo $type; ?>"
             data-design="<?php echo $style; ?>"
             data-show-days="<?php echo $show_days; ?>"
             data-expired-message="<?php echo $expired_message; ?>"
             data-evergreen-duration="<?php echo $evergreen_duration; ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             aria-label="<?php esc_attr_e( 'Sale countdown timer', 'wsb-pro' ); ?>"
             role="timer">

            <div class="wsb-countdown__header">
                <span class="wsb-countdown__icon" aria-hidden="true">&#9200;</span>
                <span class="wsb-countdown__title">
                    <?php esc_html_e( 'Sale ends in', 'wsb-pro' ); ?>
                </span>
            </div>

            <div class="wsb-countdown__timer">
                <?php if ( $config['show_days'] ) : ?>
                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-days>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $labels['days'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>
                <?php endif; ?>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-hours>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $labels['hours'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-minutes>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $labels['minutes'] ); ?></span>
                </div>
                <span class="wsb-countdown__separator" aria-hidden="true">:</span>

                <div class="wsb-countdown__unit">
                    <span class="wsb-countdown__digits" data-wsb-ct-seconds>00</span>
                    <span class="wsb-countdown__label"><?php echo esc_html( $labels['seconds'] ); ?></span>
                </div>
            </div>

            <div class="wsb-countdown__expired" data-wsb-ct-expired style="display:none;">
                <?php
                if ( ! empty( $config['expired_message'] ) ) {
                    echo esc_html( $config['expired_message'] );
                }
                ?>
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
        $sale_end = $product->get_date_on_sale_to();

        return array(
            'end_time'  => $sale_end ? $sale_end->date( 'c' ) : '',
            'on_sale'   => $product->is_on_sale(),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return true;
    }

    /**
     * Determine the end time based on type and product.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return string ISO 8601 date string or empty.
     */
    private function get_end_time( $product, $config ) {
        if ( 'evergreen' === $config['type'] ) {
            // For evergreen, JS handles cookie-based timing.
            // Return a placeholder; JS will compute the real end time.
            return 'evergreen';
        }

        // Fixed type: use product sale end date or manual end_date from config.
        if ( ! empty( $config['end_date'] ) ) {
            return $config['end_date'];
        }

        $sale_end = $product->get_date_on_sale_to();

        if ( $sale_end ) {
            return $sale_end->date( 'c' );
        }

        return '';
    }
}
