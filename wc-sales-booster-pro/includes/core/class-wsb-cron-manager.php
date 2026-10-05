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
        add_action( 'wp_update_comment_count', array( $this, 'flush_product_satisfaction' ) );
        add_action( 'added_post_meta', array( $this, 'maybe_flush_flash_sales' ), 10, 3 );
        add_action( 'updated_post_meta', array( $this, 'maybe_flush_flash_sales' ), 10, 3 );
        add_action( 'deleted_post_meta', array( $this, 'maybe_flush_flash_sales' ), 10, 3 );
        add_action( 'deleted_post', array( $this, 'maybe_flush_flash_sales' ), 10, 0 );
        add_action( 'wsb_cleanup_analytics', array( $this, 'cleanup_analytics' ) );
        add_action( 'wsb_cleanup_coupon_clips', array( $this, 'cleanup_coupon_clips' ) );
        add_action( 'wsb_cleanup_waitlist', array( $this, 'cleanup_waitlist' ) );
        add_action( 'wsb_check_flash_sales', array( $this, 'check_flash_sales' ) );
        add_action( 'wsb_apply_flash_sale', array( $this, 'apply_flash_sale_batch' ) );
    }

    /**
     * Apply a flash sale's prices in batches.
     *
     * Processes 25 products per run and re-schedules itself while products
     * remain, so a 200-product sale never times out a single request.
     *
     * @param int $sale_id Flash sale post ID.
     */
    public function apply_flash_sale_batch( $sale_id ): void {
        $sale_id = (int) $sale_id;
        $post    = get_post( $sale_id );

        if ( ! $post || 'wsb_flash_sale' !== $post->post_type ) {
            return;
        }

        $original = get_post_meta( $sale_id, '_wsb_fs_original_prices', true );
        $done     = get_post_meta( $sale_id, '_wsb_fs_applied_ids', true );

        $original = is_array( $original ) ? $original : array();
        $done     = is_array( $done ) ? $done : array();

        $pending = array_diff( array_keys( $original ), $done );

        if ( empty( $pending ) ) {
            update_post_meta( $sale_id, '_wsb_fs_status', 'active' );
            return;
        }

        $end_ts = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) );
        $batch  = array_slice( $pending, 0, 25 );

        foreach ( $batch as $pid ) {
            $product = wc_get_product( $pid );
            if ( $product ) {
                $product->set_sale_price( $original[ $pid ]['computed_sale'] );
                $product->set_date_on_sale_from( time() );
                if ( $end_ts ) {
                    $product->set_date_on_sale_to( $end_ts );
                }
                $product->save();
            }
            $done[] = $pid;
        }

        update_post_meta( $sale_id, '_wsb_fs_applied_ids', $done );

        if ( count( $done ) < count( $original ) ) {
            wp_schedule_single_event( time() + 30, 'wsb_apply_flash_sale', array( $sale_id ) );
        } else {
            update_post_meta( $sale_id, '_wsb_fs_status', 'active' );
        }
    }

    /**
     * Recalculate best seller products.
     */
    public function recalculate_best_sellers(): void {
        $file = WSB_PLUGIN_DIR . 'includes/modules/best-seller-badge/class-module.php';
        if ( ! class_exists( 'WSB_Module_Best_Seller_Badge' ) && file_exists( $file ) ) {
            require_once $file;
        }
        if ( ! class_exists( 'WSB_Module_Best_Seller_Badge' ) ) {
            return;
        }

        // Same cache keys the badge reads, so visitors never pay for the query.
        $periods = array( 'week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365 );
        foreach ( $periods as $key => $days ) {
            set_transient( 'wsb_bsb_sales_' . $key, WSB_Module_Best_Seller_Badge::compute_period_sales( $days ), 7 * HOUR_IN_SECONDS );
        }
    }

    /**
     * A flash sale campaign changed: drop the cached list of active campaigns.
     *
     * @param mixed  $meta_id  Meta ID(s) — unused.
     * @param int    $post_id  Post ID.
     * @param string $meta_key Meta key.
     */
    public function maybe_flush_flash_sales( $meta_id = null, $post_id = 0, $meta_key = '' ): void {
        if ( null === $meta_id || 0 === strpos( (string) $meta_key, '_wsb_fs_' ) ) {
            delete_transient( 'wsb_fs_active' );
        }
    }

    /**
     * A review was approved, edited or removed: drop that product's cached rate.
     *
     * @param int $post_id Post whose comment count changed.
     */
    public function flush_product_satisfaction( $post_id ): void {
        delete_transient( 'wsb_satisfaction_' . (int) $post_id . '_pct' );
        delete_transient( 'wsb_satisfaction_' . (int) $post_id . '_avg' );
    }

    /**
     * Recalculate satisfaction rates for every reviewed product.
     *
     * Computed with a single aggregate query. The previous version ran two
     * get_comments() calls per product across 500 products — over a thousand
     * queries in one cron tick.
     */
    public function recalculate_satisfaction(): void {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $rows = $wpdb->get_results(
            "SELECT c.comment_post_ID AS product_id,
                    COUNT(*) AS total,
                    SUM(CASE WHEN CAST(cm.meta_value AS UNSIGNED) >= 4 THEN 1 ELSE 0 END) AS positive
             FROM {$wpdb->comments} c
             INNER JOIN {$wpdb->commentmeta} cm
                     ON cm.comment_id = c.comment_ID AND cm.meta_key = 'rating'
             WHERE c.comment_approved = '1'
               AND c.comment_type IN ('review', 'comment')
             GROUP BY c.comment_post_ID
             HAVING total > 0
             LIMIT 5000",
            ARRAY_A
        );

        $rates = array();
        foreach ( (array) $rows as $row ) {
            $total = (int) $row['total'];
            if ( $total < 1 ) {
                continue;
            }
            $rates[ (int) $row['product_id'] ] = (int) round( ( (int) $row['positive'] / $total ) * 100 );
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
