<?php
/**
 * Cache manager — wraps transients and object cache.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Cache_Manager {

    /** @var array In-memory runtime cache for the current request. */
    private $runtime = array();

    /** @var bool Whether the transient batch has been primed this request. */
    private $primed = false;

    /**
     * Get a cached value.
     *
     * @param string $key Cache key.
     * @return mixed|false Cached value or false.
     */
    public function get( string $key ) {
        // Check runtime cache first.
        if ( isset( $this->runtime[ $key ] ) ) {
            return $this->runtime[ $key ];
        }

        $value = get_transient( 'wsb_' . $key );
        if ( false !== $value ) {
            $this->runtime[ $key ] = $value;
        }

        return $value;
    }

    /**
     * Set a cached value.
     *
     * @param string $key        Cache key.
     * @param mixed  $value      Value to cache.
     * @param int    $expiration Expiration in seconds (default 1 hour).
     */
    public function set( string $key, $value, int $expiration = HOUR_IN_SECONDS ): void {
        $this->runtime[ $key ] = $value;

        // set_transient() already stores in the object cache when one is
        // active, so writing to both would double every write.
        set_transient( 'wsb_' . $key, $value, $expiration );
    }

    /**
     * Delete a cached value.
     *
     * @param string $key Cache key.
     */
    public function delete( string $key ): void {
        unset( $this->runtime[ $key ] );

        delete_transient( 'wsb_' . $key );
    }

    /**
     * Flush all WSB caches.
     */
    public function flush(): void {
        $this->runtime = array();

        if ( wp_using_ext_object_cache() ) {
            wp_cache_flush_group( 'wsb' );
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->query(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE '_transient_wsb\_%'
             OR option_name LIKE '_transient_timeout_wsb\_%'"
        );
    }

    /**
     * Warm the option cache with every WSB transient in a single query.
     *
     * Modules each call get_transient() for their own cached data. Without an
     * external object cache every one of those is a separate database read —
     * a dozen modules meant a dozen queries. Loading them all at once and
     * priming WordPress's option cache makes the subsequent get_transient()
     * calls free.
     *
     * No-op when an external object cache is active, since transients live
     * there already and never touch the options table.
     */
    public function prime(): void {
        if ( $this->primed || wp_using_ext_object_cache() ) {
            return;
        }
        $this->primed = true;

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                // Small shared values only: never large blobs or per-visitor
                // rate-limit counters (a store can have thousands of those).
                "SELECT option_name, option_value FROM {$wpdb->options}
                 WHERE ( option_name LIKE %s OR option_name LIKE %s )
                   AND option_name NOT LIKE %s AND option_name NOT LIKE %s
                   AND option_name NOT LIKE %s AND option_name NOT LIKE %s
                   AND option_name NOT LIKE %s AND option_name NOT LIKE %s
                   AND option_name NOT LIKE %s
                   AND LENGTH( option_value ) < 8192
                 LIMIT 200",
                $wpdb->esc_like( '_transient_wsb_' ) . '%',
                $wpdb->esc_like( '_transient_timeout_wsb_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_ccss_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_bis_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_vc_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_slc_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_recs_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_ctab_' ) . '%',
                '%' . $wpdb->esc_like( 'wsb_trk_' ) . '%'
            ),
            ARRAY_A
        );

        if ( empty( $rows ) ) {
            return;
        }

        $found = array();
        foreach ( $rows as $row ) {
            wp_cache_set( $row['option_name'], $row['option_value'], 'options' );
            $found[] = $row['option_name'];
        }

        // Mark this batch as resolved so WordPress does not re-query misses.
        $notoptions = wp_cache_get( 'notoptions', 'options' );
        if ( ! is_array( $notoptions ) ) {
            $notoptions = array();
        }
        wp_cache_set( 'notoptions', $notoptions, 'options' );

        unset( $found );
    }

    /**
     * Get or compute a cached value.
     *
     * @param string   $key        Cache key.
     * @param callable $callback   Callback that returns the value.
     * @param int      $expiration Expiration in seconds.
     * @return mixed
     */
    public function remember( string $key, callable $callback, int $expiration = HOUR_IN_SECONDS ) {
        $value = $this->get( $key );

        if ( false !== $value ) {
            return $value;
        }

        $value = $callback();
        $this->set( $key, $value, $expiration );

        return $value;
    }
}
