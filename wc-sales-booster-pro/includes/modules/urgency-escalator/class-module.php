<?php
/**
 * Urgency Escalator Module
 *
 * Message that automatically intensifies based on remaining time
 * until sale end or a custom deadline. Each threshold level has
 * its own message, color, icon, and optional animation.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Urgency_Escalator {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'urgency_escalator';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'source'     => 'sale_end', // sale_end | custom
        'custom_end' => '',
        'thresholds' => array(),
    );

    /**
     * Get the default escalation thresholds.
     *
     * @return array
     */
    private function get_default_thresholds() {
        return array(
            array(
                'hours_remaining' => 72,
                'message'         => __( 'Sale ending soon', 'wsb-pro' ),
                'color'           => '#6b7280',
                'icon'            => 'info',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 24,
                'message'         => __( 'Only a few days left!', 'wsb-pro' ),
                'color'           => '#f59e0b',
                'icon'            => 'warning',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 6,
                'message'         => __( 'Last hours! Don\'t miss out!', 'wsb-pro' ),
                'color'           => '#ef4444',
                'icon'            => 'fire',
                'animation'       => 'none',
            ),
            array(
                'hours_remaining' => 1,
                'message'         => __( 'Ending very soon!', 'wsb-pro' ),
                'color'           => '#ef4444',
                'icon'            => 'fire',
                'animation'       => 'pulse',
            ),
            array(
                'hours_remaining' => 0,
                'message'         => __( 'Last minutes! Act NOW!', 'wsb-pro' ),
                'color'           => '#ef4444',
                'icon'            => 'fire',
                'animation'       => 'shake',
            ),
        );
    }

    /**
     * SVG icons for urgency levels.
     *
     * @var array
     */
    private static $icons = array(
        'info'    => '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>',
        'warning' => '<path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>',
        'fire'    => '<path d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/>',
    );

    /**
     * Get the end timestamp from the product sale schedule or custom config.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return int|false Unix timestamp or false if not available.
     */
    private function get_end_timestamp( $product, $config ) {
        if ( 'custom' === $config['source'] && ! empty( $config['custom_end'] ) ) {
            $ts = strtotime( $config['custom_end'] );
            return $ts ? $ts : false;
        }

        $sale_end = $product->get_date_on_sale_to();
        if ( $sale_end ) {
            return $sale_end->getTimestamp();
        }

        return false;
    }

    /**
     * Find the matching threshold for a given number of remaining hours.
     *
     * @param float $hours_remaining Hours until deadline.
     * @param array $thresholds      Threshold definitions.
     * @return array|null The matching threshold or null.
     */
    private function get_active_threshold( $hours_remaining, $thresholds ) {
        // Sort thresholds by hours_remaining descending.
        usort( $thresholds, function ( $a, $b ) {
            return $b['hours_remaining'] - $a['hours_remaining'];
        } );

        $match = null;
        foreach ( $thresholds as $threshold ) {
            if ( $hours_remaining <= $threshold['hours_remaining'] ) {
                $match = $threshold;
            }
        }

        // If no threshold matched (time remaining > largest threshold), use the first (largest).
        if ( null === $match && $hours_remaining > 0 ) {
            $match = $thresholds[0];
        }

        return $match;
    }

    /**
     * Render the urgency escalator on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $end_ts = $this->get_end_timestamp( $product, $config );
        if ( ! $end_ts ) {
            return;
        }

        $now             = time();
        $remaining_secs  = $end_ts - $now;

        if ( $remaining_secs <= 0 ) {
            return;
        }

        $hours_remaining = $remaining_secs / 3600;
        $thresholds      = ! empty( $config['thresholds'] ) ? $config['thresholds'] : $this->get_default_thresholds();
        $active          = $this->get_active_threshold( $hours_remaining, $thresholds );

        if ( ! $active ) {
            return;
        }

        $icon_name = isset( $active['icon'] ) ? $active['icon'] : 'info';
        $icon_svg  = isset( self::$icons[ $icon_name ] ) ? self::$icons[ $icon_name ] : self::$icons['info'];
        $animation = isset( $active['animation'] ) ? $active['animation'] : 'none';
        $color     = isset( $active['color'] ) ? $active['color'] : '#6b7280';

        $inline_style = sprintf(
            '--wsb-ue-color:%s;',
            esc_attr( $color )
        );

        $classes = 'wsb-urgency-escalator';
        if ( 'none' !== $animation ) {
            $classes .= ' wsb-urgency-escalator--' . esc_attr( $animation );
        }

        // Encode thresholds for JS.
        $thresholds_json = wp_json_encode( $thresholds );

        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="urgency_escalator"
             data-wsb-ue-end="<?php echo esc_attr( $end_ts ); ?>"
             data-wsb-ue-thresholds="<?php echo esc_attr( $thresholds_json ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-live="polite">

            <span class="wsb-urgency-escalator__icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </svg>
            </span>

            <span class="wsb-urgency-escalator__message" data-wsb-ue-message>
                <?php echo esc_html( $active['message'] ); ?>
            </span>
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
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
