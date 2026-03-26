<?php
/**
 * Satisfaction Rate Module
 *
 * Transforms product reviews into a "95% buyer satisfaction" display
 * with a visual progress bar. Hides when insufficient reviews exist.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Satisfaction_Rate {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'satisfaction_rate';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'formula'     => 'percentage_4plus',
        'message'     => '{rate}% buyer satisfaction',
        'min_reviews' => 3,
        'bar_color'   => '#10B981',
        'show_bar'    => true,
        'show_count'  => true,
        'count_text'  => 'Based on {count} reviews',
        'bar_height'  => '6px',
        'colors'      => array(
            'text'       => '#374151',
            'background' => '#e5e7eb',
            'bar'        => '#10B981',
        ),
    );

    /**
     * Render the satisfaction rate on the frontend.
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

        $product_id   = $product->get_id();
        $review_count = $product->get_review_count();

        // Hide if below minimum reviews threshold.
        if ( $review_count < absint( $config['min_reviews'] ) ) {
            return;
        }

        $rate = $this->calculate_rate( $product_id, $config );

        if ( null === $rate ) {
            return;
        }

        $message    = str_replace( '{rate}', $rate, $config['message'] );
        $count_text = str_replace( '{count}', $review_count, $config['count_text'] );

        $inline_style = sprintf(
            '--wsb-sr-text:%s;--wsb-sr-bg:%s;--wsb-sr-bar:%s;--wsb-sr-height:%s;',
            esc_attr( $colors['text'] ),
            esc_attr( $colors['background'] ),
            esc_attr( $colors['bar'] ),
            esc_attr( $config['bar_height'] )
        );

        ?>
        <div class="wsb-satisfaction-rate"
             data-wsb-module="satisfaction_rate"
             data-wsb-satisfaction-rate
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-rate="<?php echo esc_attr( $rate ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php echo esc_attr( $message ); ?>">

            <div class="wsb-satisfaction-rate__header">
                <span class="wsb-satisfaction-rate__icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                </span>
                <span class="wsb-satisfaction-rate__value"><?php echo esc_html( $message ); ?></span>
            </div>

            <?php if ( $config['show_bar'] ) : ?>
                <div class="wsb-satisfaction-rate__bar">
                    <div class="wsb-satisfaction-rate__fill"
                         style="width:<?php echo esc_attr( $rate ); ?>%;"
                         role="progressbar"
                         aria-valuenow="<?php echo esc_attr( $rate ); ?>"
                         aria-valuemin="0"
                         aria-valuemax="100">
                    </div>
                </div>
            <?php endif; ?>

            <?php if ( $config['show_count'] ) : ?>
                <span class="wsb-satisfaction-rate__count">
                    <?php echo esc_html( $count_text ); ?>
                </span>
            <?php endif; ?>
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
        $config = wp_parse_args(
            get_option( 'wsb_module_satisfaction_rate', array() ),
            $this->defaults
        );

        $rate         = $this->calculate_rate( $product->get_id(), $config );
        $review_count = $product->get_review_count();

        return array(
            'rate'         => $rate,
            'review_count' => $review_count,
            'visible'      => null !== $rate && $review_count >= absint( $config['min_reviews'] ),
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
     * Calculate satisfaction rate for a product.
     *
     * Checks cron-generated cache first, falls back to live calculation.
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return int|null Satisfaction percentage (0-100) or null on failure.
     */
    private function calculate_rate( $product_id, $config ) {
        // Try cached rates from cron recalculation.
        $cached_rates = get_transient( 'wsb_satisfaction_rates' );

        if ( is_array( $cached_rates ) && isset( $cached_rates[ $product_id ] ) ) {
            return (int) $cached_rates[ $product_id ];
        }

        // Try per-product cache.
        $product_cache = get_transient( 'wsb_satisfaction_' . $product_id );

        if ( false !== $product_cache ) {
            return (int) $product_cache;
        }

        // Calculate live.
        $rate = $this->compute_rate( $product_id, $config['formula'] );

        if ( null !== $rate ) {
            // Cache for 6 hours (aligned with cron interval).
            set_transient( 'wsb_satisfaction_' . $product_id, $rate, 6 * HOUR_IN_SECONDS );
        }

        return $rate;
    }

    /**
     * Compute the satisfaction rate from review data.
     *
     * @param int    $product_id Product ID.
     * @param string $formula    Calculation formula identifier.
     * @return int|null Percentage (0-100) or null if no reviews.
     */
    private function compute_rate( $product_id, $formula ) {
        global $wpdb;

        switch ( $formula ) {
            case 'percentage_4plus':
                // Percentage of reviews with 4 or 5 stars.
                $results = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT
                            COUNT(*) AS total,
                            SUM( CASE WHEN cm.meta_value >= 4 THEN 1 ELSE 0 END ) AS positive
                        FROM {$wpdb->comments} c
                        INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
                        WHERE c.comment_post_ID = %d
                            AND c.comment_approved = '1'
                            AND c.comment_type = 'review'
                        LIMIT 1",
                        $product_id
                    )
                );

                if ( ! $results || (int) $results->total === 0 ) {
                    return null;
                }

                return (int) round( ( (int) $results->positive / (int) $results->total ) * 100 );

            case 'average_converted':
                // Convert average rating to percentage (e.g., 4.5/5 = 90%).
                $results = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT AVG( CAST( cm.meta_value AS DECIMAL(3,2) ) )
                        FROM {$wpdb->comments} c
                        INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
                        WHERE c.comment_post_ID = %d
                            AND c.comment_approved = '1'
                            AND c.comment_type = 'review'
                        LIMIT 1",
                        $product_id
                    )
                );

                if ( null === $results ) {
                    return null;
                }

                return (int) round( ( (float) $results / 5 ) * 100 );

            default:
                return null;
        }
    }
}
