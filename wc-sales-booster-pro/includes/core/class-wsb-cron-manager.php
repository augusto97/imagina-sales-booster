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

        $end_ts = strtotime( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) );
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
        global $wpdb;

        $periods = array(
            'week'    => 7,
            'month'   => 30,
            'quarter' => 90,
            'year'    => 365,
        );

        $lookup = $wpdb->prefix . 'wc_order_product_lookup';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $has_lookup = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup;

        foreach ( $periods as $key => $days ) {
            $product_ids = $has_lookup
                ? $this->query_top_sellers( $lookup, $days )
                : $this->query_top_sellers_fallback();

            $this->cache->set( 'best_sellers_' . $key, $product_ids, 7 * HOUR_IN_SECONDS );
        }
    }

    /**
     * Top sellers for a period, using WooCommerce's order stats lookup table.
     *
     * The previous implementation ordered by lifetime `total_sales` while
     * filtering on the product's own publish date, so "best sellers this week"
     * actually meant "products created this week" — and returned nothing for a
     * store that had not added products recently.
     *
     * @param string $lookup Lookup table name.
     * @param int    $days   Period length in days.
     * @return int[]
     */
    private function query_top_sellers( string $lookup, int $days ): array {
        global $wpdb;

        $since = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT product_id
                 FROM {$lookup}
                 WHERE date_created >= %s
                 GROUP BY product_id
                 ORDER BY SUM(product_qty) DESC
                 LIMIT 50",
                $since
            )
        );

        return array_map( 'intval', (array) $rows );
    }

    /**
     * Fallback for stores without WooCommerce Analytics tables: lifetime sales.
     *
     * @return int[]
     */
    private function query_top_sellers_fallback(): array {
        $ids = wc_get_products( array(
            'limit'   => 50,
            'status'  => 'publish',
            'orderby' => 'popularity',
            'order'   => 'DESC',
            'return'  => 'ids',
        ) );

        return array_map( 'intval', (array) $ids );
    }

    /**
     * Recalculate satisfaction rates per product.
     */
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
