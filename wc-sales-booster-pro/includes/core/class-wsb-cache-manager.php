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

        // Try object cache if available.
        if ( wp_using_ext_object_cache() ) {
            $value = wp_cache_get( $key, 'wsb' );
            if ( false !== $value ) {
                $this->runtime[ $key ] = $value;
                return $value;
            }
        }

        // Fall back to transient.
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

        if ( wp_using_ext_object_cache() ) {
            wp_cache_set( $key, $value, 'wsb', $expiration );
        }

        set_transient( 'wsb_' . $key, $value, $expiration );
    }

    /**
     * Delete a cached value.
     *
     * @param string $key Cache key.
     */
    public function delete( string $key ): void {
        unset( $this->runtime[ $key ] );

        if ( wp_using_ext_object_cache() ) {
            wp_cache_delete( $key, 'wsb' );
        }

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
