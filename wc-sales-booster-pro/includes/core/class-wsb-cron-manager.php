<?php
/**
 * Cron manager — background tasks scheduler.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Cron_Manager {

    /** @var WSB_Cache_Manager */
    private $cache;

    public function __construct( WSB_Cache_Manager $cache ) {
        $this->cache = $cache;
    }

    /**
     * Register cron hooks.
     */
    public function init(): void {
        add_action( 'wsb_recalculate_best_sellers', array( $this, 'recalculate_best_sellers' ) );
        add_action( 'wsb_recalculate_satisfaction', array( $this, 'recalculate_satisfaction' ) );
        add_action( 'wsb_cleanup_analytics', array( $this, 'cleanup_analytics' ) );
        add_action( 'wsb_cleanup_coupon_clips', array( $this, 'cleanup_coupon_clips' ) );
        add_action( 'wsb_cleanup_waitlist', array( $this, 'cleanup_waitlist' ) );
        add_action( 'wsb_check_flash_sales', array( $this, 'check_flash_sales' ) );
    }

    /**
     * Recalculate best seller products.
     */
    public function recalculate_best_sellers(): void {
        $periods = array(
            'week'    => '7 days',
            'month'   => '30 days',
            'quarter' => '90 days',
            'year'    => '365 days',
        );

        foreach ( $periods as $key => $interval ) {
            $args = array(
                'post_type'      => 'product',
                'posts_per_page' => 50,
                'meta_key'       => 'total_sales',
                'orderby'        => 'meta_value_num',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'date_query'     => array(
                    array(
                        'after' => $interval . ' ago',
                    ),
                ),
            );

            $product_ids = get_posts( $args );
            $this->cache->set( 'best_sellers_' . $key, $product_ids, 7 * HOUR_IN_SECONDS );
        }
    }

    /**
     * Recalculate satisfaction rates per product.
     */
    public function recalculate_satisfaction(): void {
        $products = wc_get_products( array(
            'limit'  => 500,
            'status' => 'publish',
            'return' => 'ids',
        ) );

        $rates = array();
        foreach ( $products as $product_id ) {
            $comments = get_comments( array(
                'post_id' => $product_id,
                'type'    => 'review',
                'status'  => 'approve',
                'count'   => true,
            ) );

            if ( $comments < 1 ) {
                continue;
            }

            $positive = get_comments( array(
                'post_id'    => $product_id,
                'type'       => 'review',
                'status'     => 'approve',
                'meta_query' => array(
                    array(
                        'key'     => 'rating',
                        'value'   => 4,
                        'compare' => '>=',
                        'type'    => 'NUMERIC',
                    ),
                ),
                'count'      => true,
            ) );

            $rates[ $product_id ] = round( ( $positive / $comments ) * 100 );
        }

        $this->cache->set( 'satisfaction_rates', $rates, 7 * HOUR_IN_SECONDS );
    }

    /**
     * Cleanup old analytics.
     */
    public function cleanup_analytics(): void {
        $settings = json_decode( get_option( 'wsb_global_settings', '{}' ), true );
        $days     = isset( $settings['analytics_retention_days'] ) ? (int) $settings['analytics_retention_days'] : 90;

        WSB_DB::cleanup_analytics( $days );
    }

    /**
     * Cleanup old coupon clips.
     */
    public function cleanup_coupon_clips(): void {
        WSB_DB::cleanup_coupon_clips( 30 );
    }

    /**
     * Cleanup old waitlist entries.
     */
    public function cleanup_waitlist(): void {
        WSB_DB::cleanup_waitlist( 6 );
    }

    /**
     * Check for expired flash sales and restore prices.
     */
    public function check_flash_sales(): void {
        $flash_sales = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'posts_per_page' => 50,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'     => '_wsb_flash_sale_end',
                    'value'   => current_time( 'mysql' ),
                    'compare' => '<',
                    'type'    => 'DATETIME',
                ),
                array(
                    'key'   => '_wsb_flash_sale_active',
                    'value' => '1',
                ),
            ),
        ) );

        foreach ( $flash_sales as $sale ) {
            $product_ids = get_post_meta( $sale->ID, '_wsb_flash_sale_products', true );
            if ( ! is_array( $product_ids ) ) {
                continue;
            }

            foreach ( $product_ids as $pid ) {
                $product = wc_get_product( $pid );
                if ( ! $product ) {
                    continue;
                }

                // Restore original price.
                $original = get_post_meta( $pid, '_wsb_original_sale_price', true );
                $product->set_sale_price( $original ?: '' );
                $product->set_date_on_sale_to( null );
                $product->save();

                delete_post_meta( $pid, '_wsb_original_sale_price' );
            }

            update_post_meta( $sale->ID, '_wsb_flash_sale_active', '0' );
        }
    }
}
