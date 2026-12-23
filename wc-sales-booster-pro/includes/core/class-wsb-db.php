<?php
/**
 * Database helper for custom tables.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_DB {

    /**
     * Record a single analytics event.
     *
     * @param string $module     Module ID.
     * @param int    $product_id Product ID.
     * @param string $event_type impression|click|conversion.
     * @return bool
     */
    public static function record_event( string $module, int $product_id, string $event_type ): bool {
        return self::record_events_batch( array(
            array(
                'module'     => $module,
                'product_id' => $product_id,
                'event_type' => $event_type,
            ),
        ) );
    }

    /**
     * Record many events in a single query.
     *
     * The frontend buffers impressions for the whole request and flushes them
     * here on shutdown, so a page showing 12 modules costs one INSERT rather
     * than twelve.
     *
     * @param array $events List of [module, product_id, event_type, amount?].
     * @return bool
     */
    public static function record_events_batch( array $events ): bool {
        global $wpdb;

        if ( empty( $events ) ) {
            return true;
        }

        $table = $wpdb->prefix . 'wsb_analytics';
        $date  = current_time( 'Y-m-d' );

        $rows        = array();
        $placeholders = array();

        foreach ( $events as $event ) {
            $module     = isset( $event['module'] ) ? (string) $event['module'] : '';
            $product_id = isset( $event['product_id'] ) ? (int) $event['product_id'] : 0;
            $type       = isset( $event['event_type'] ) ? (string) $event['event_type'] : 'impression';

            if ( '' === $module || ! in_array( $type, array( 'impression', 'click', 'conversion', 'direct', 'visit', 'order' ), true ) ) {
                continue;
            }

            $placeholders[] = '(%s, %d, %s, %s, 1, %f)';
            $rows[]         = $module;
            $rows[]         = $product_id;
            $rows[]         = $type;
            $rows[]         = $date;
            $rows[]         = (float) ( $event['amount'] ?? 0 );
        }

        if ( empty( $placeholders ) ) {
            return true;
        }

        $sql = "INSERT INTO {$table} (module, product_id, event_type, event_date, count, revenue) VALUES "
             . implode( ', ', $placeholders )
             . ' ON DUPLICATE KEY UPDATE count = count + 1, revenue = revenue + VALUES(revenue)';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        return false !== $wpdb->query( $wpdb->prepare( $sql, ...$rows ) );
    }

    /**
     * Get analytics data for a date range.
     *
     * @param string      $start_date Start date (Y-m-d).
     * @param string      $end_date   End date (Y-m-d).
     * @param string|null $module     Optional module filter.
     * @param int|null    $product_id Optional product filter.
     * @return array
     */
    public static function get_analytics( string $start_date, string $end_date, ?string $module = null, ?int $product_id = null ): array {
        global $wpdb;

        $table = $wpdb->prefix . 'wsb_analytics';
        $where = array( 'event_date BETWEEN %s AND %s', "event_type NOT IN ('visit','order')" );
        $args  = array( $start_date, $end_date );

        if ( $module ) {
            $where[] = 'module = %s';
            $args[]  = $module;
        }

        if ( $product_id ) {
            $where[] = 'product_id = %d';
            $args[]  = $product_id;
        }

        $where_sql = implode( ' AND ', $where );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT module, event_type, SUM(count) as total, SUM(revenue) as revenue, event_date
                 FROM {$table}
                 WHERE {$where_sql}
                 GROUP BY module, event_type, event_date
                 ORDER BY event_date ASC
                 LIMIT 10000",
                ...$args
            ),
            ARRAY_A
        );
    }

    /**
     * Add a waitlist subscriber.
     *
     * @param int    $product_id Product ID.
     * @param string $email      Email address.
     * @return bool|int False on failure, insert ID on success.
     */
    public static function add_to_waitlist( int $product_id, string $email ) {
        global $wpdb;

        $result = $wpdb->replace(
            $wpdb->prefix . 'wsb_waitlist',
            array(
                'product_id' => $product_id,
                'email'      => sanitize_email( $email ),
                'created_at' => current_time( 'mysql' ),
                'status'     => 'waiting',
            ),
            array( '%d', '%s', '%s', '%s' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get waitlist subscribers for a product.
     *
     * @param int    $product_id Product ID.
     * @param string $status     Status filter.
     * @return array
     */
    public static function get_waitlist( int $product_id, string $status = 'waiting' ): array {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}wsb_waitlist
                 WHERE product_id = %d AND status = %s
                 ORDER BY created_at ASC
                 LIMIT 1000",
                $product_id,
                $status
            ),
            ARRAY_A
        );
    }

    /**
     * Record a coupon clip.
     *
     * @param int    $coupon_id  Coupon ID.
     * @param string $session_id Session ID.
     * @param int    $user_id    User ID (0 for guest).
     * @return bool
     */
    public static function clip_coupon( int $coupon_id, string $session_id, int $user_id = 0 ): bool {
        global $wpdb;

        $result = $wpdb->insert(
            $wpdb->prefix . 'wsb_coupon_clips',
            array(
                'coupon_id'  => $coupon_id,
                'session_id' => $session_id,
                'user_id'    => $user_id,
                'clipped_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s' )
        );

        return false !== $result;
    }

    /**
     * Cleanup old analytics data.
     *
     * @param int $days Days to keep.
     */
    public static function cleanup_analytics( int $days = 90 ): void {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}wsb_analytics WHERE event_date < %s LIMIT 10000",
                gmdate( 'Y-m-d', strtotime( "-{$days} days" ) )
            )
        );
    }

    /**
     * Cleanup old coupon clips.
     *
     * @param int $days Days to keep.
     */
    public static function cleanup_coupon_clips( int $days = 30 ): void {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}wsb_coupon_clips WHERE clipped_at < %s LIMIT 10000",
                gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) )
            )
        );
    }

    /**
     * Cleanup old waitlist entries.
     *
     * @param int $months Months to keep.
     */
    public static function cleanup_waitlist( int $months = 6 ): void {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}wsb_waitlist
                 WHERE created_at < %s AND status != 'waiting'
                 LIMIT 10000",
                gmdate( 'Y-m-d H:i:s', strtotime( "-{$months} months" ) )
            )
        );
    }
}
