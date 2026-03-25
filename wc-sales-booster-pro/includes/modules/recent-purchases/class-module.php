<?php
/**
 * Module: Recent Purchases — popup notifications showing real recent purchases.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Recent_Purchases {

    /**
     * Default configuration.
     *
     * @return array
     */
    public static function defaults(): array {
        return array(
            'enabled'           => false,
            'time_window'       => 86400, // 24 hours in seconds.
            'max_per_session'   => 5,
            'rotation_interval' => 5000,  // ms.
            'anonymize'         => true,
            'position'          => 'popup', // popup | inline.
            'sound'             => false,
            'product_filter'    => 'current_category', // current_product | current_category | all.
            'display_duration'  => 5000,  // ms — how long each notification stays visible.
            'hook'              => 'wp_footer',
            'priority'          => 10,
        );
    }

    /**
     * Whether this module's CSS should be inlined as critical.
     *
     * @return bool
     */
    public function is_critical(): bool {
        return false;
    }

    /**
     * Render the module output.
     *
     * @param WC_Product $product Current product.
     * @param array      $config  Module configuration.
     */
    public function render( $product, array $config ): void {
        $config = wp_parse_args( $config, self::defaults() );

        $purchases = $this->get_recent_purchases( $product, $config );

        if ( empty( $purchases ) ) {
            return;
        }

        $container_data = wp_json_encode( array(
            'purchases'        => $purchases,
            'rotationInterval' => absint( $config['rotation_interval'] ),
            'maxPerSession'    => absint( $config['max_per_session'] ),
            'displayDuration'  => absint( $config['display_duration'] ),
            'sound'            => (bool) $config['sound'],
        ) );

        ?>
        <div class="wsb-recent-purchases"
             data-wsb-module="recent_purchases"
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-config="<?php echo esc_attr( $container_data ); ?>"
             aria-live="polite"
             aria-label="<?php esc_attr_e( 'Recent purchase notifications', 'wsb-pro' ); ?>"
             style="display:none;">
            <div class="wsb-recent-purchases__notification">
                <button class="wsb-recent-purchases__close" type="button" aria-label="<?php esc_attr_e( 'Close notification', 'wsb-pro' ); ?>">&times;</button>
                <div class="wsb-recent-purchases__image">
                    <img src="" alt="" class="wsb-recent-purchases__thumb" width="60" height="60" loading="lazy" />
                </div>
                <div class="wsb-recent-purchases__content">
                    <p class="wsb-recent-purchases__text"></p>
                    <span class="wsb-recent-purchases__time"></span>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get AJAX data for dynamic updates.
     *
     * @param WC_Product $product Current product.
     * @return array
     */
    public function get_ajax_data( $product ): array {
        $config = wp_parse_args(
            get_option( 'wsb_module_recent_purchases', array() ),
            self::defaults()
        );
        $config = is_string( $config ) ? json_decode( $config, true ) : $config;
        $config = wp_parse_args( $config, self::defaults() );

        return $this->get_recent_purchases( $product, $config );
    }

    /**
     * Fetch recent purchases from WooCommerce orders.
     *
     * @param WC_Product $product Current product.
     * @param array      $config  Module configuration.
     * @return array Array of purchase data.
     */
    private function get_recent_purchases( $product, array $config ): array {
        $cache_key = 'recent_purchases_' . $product->get_id() . '_' . $config['product_filter'];
        $cached    = get_transient( 'wsb_' . $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $time_window = absint( $config['time_window'] );
        $date_after  = gmdate( 'Y-m-d H:i:s', time() - $time_window );
        $anonymize   = (bool) $config['anonymize'];

        // Build order query args (HPOS compatible).
        $order_args = array(
            'status'       => array( 'wc-completed', 'wc-processing' ),
            'date_created' => '>' . $date_after,
            'limit'        => 20,
            'orderby'      => 'date',
            'order'        => 'DESC',
            'return'       => 'objects',
        );

        $orders    = wc_get_orders( $order_args );
        $purchases = array();
        $seen_ids  = array();

        foreach ( $orders as $order ) {
            if ( count( $purchases ) >= 10 ) {
                break;
            }

            foreach ( $order->get_items() as $item ) {
                if ( count( $purchases ) >= 10 ) {
                    break 2;
                }

                $item_product_id = $item->get_product_id();

                // Apply product filter.
                if ( ! $this->matches_filter( $item_product_id, $product, $config['product_filter'] ) ) {
                    continue;
                }

                // Avoid duplicate products.
                if ( isset( $seen_ids[ $item_product_id ] ) ) {
                    continue;
                }
                $seen_ids[ $item_product_id ] = true;

                $item_product = wc_get_product( $item_product_id );
                if ( ! $item_product ) {
                    continue;
                }

                $first_name = $order->get_billing_first_name();
                $city       = $order->get_billing_city();

                if ( $anonymize ) {
                    $first_name = $this->anonymize_name( $first_name );
                }

                $image_id  = $item_product->get_image_id();
                $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );

                $purchases[] = array(
                    'name'         => $first_name,
                    'city'         => $city ? $city : __( 'Unknown', 'wsb-pro' ),
                    'product_name' => $item_product->get_name(),
                    'time_ago'     => $this->human_time_diff( $order->get_date_created()->getTimestamp() ),
                    'image_url'    => $image_url ? $image_url : '',
                );
            }
        }

        // Cache for 5 minutes to avoid repeated heavy queries.
        set_transient( 'wsb_' . $cache_key, $purchases, 5 * MINUTE_IN_SECONDS );

        return $purchases;
    }

    /**
     * Check if a product matches the configured filter.
     *
     * @param int        $item_product_id The product ID from the order item.
     * @param WC_Product $current_product The current product being viewed.
     * @param string     $filter          Filter type.
     * @return bool
     */
    private function matches_filter( int $item_product_id, $current_product, string $filter ): bool {
        switch ( $filter ) {
            case 'current_product':
                return $item_product_id === $current_product->get_id();

            case 'current_category':
                $current_cats = $current_product->get_category_ids();
                $item_product = wc_get_product( $item_product_id );
                if ( ! $item_product ) {
                    return false;
                }
                $item_cats = $item_product->get_category_ids();
                return ! empty( array_intersect( $current_cats, $item_cats ) );

            case 'all':
            default:
                return true;
        }
    }

    /**
     * Anonymize a buyer's name.
     *
     * @param string $name First name.
     * @return string Anonymized name, e.g. "A***".
     */
    private function anonymize_name( string $name ): string {
        if ( empty( $name ) ) {
            return __( 'Someone', 'wsb-pro' );
        }

        $first_char = mb_substr( $name, 0, 1 );
        return $first_char . '***';
    }

    /**
     * Format a timestamp as a human-readable time-ago string.
     *
     * @param int $timestamp Unix timestamp.
     * @return string
     */
    private function human_time_diff( int $timestamp ): string {
        $diff = time() - $timestamp;

        if ( $diff < 60 ) {
            /* translators: %d: number of seconds */
            return sprintf( _n( '%d second ago', '%d seconds ago', $diff, 'wsb-pro' ), $diff );
        }

        $minutes = (int) floor( $diff / 60 );
        if ( $minutes < 60 ) {
            /* translators: %d: number of minutes */
            return sprintf( _n( '%d minute ago', '%d minutes ago', $minutes, 'wsb-pro' ), $minutes );
        }

        $hours = (int) floor( $diff / 3600 );
        if ( $hours < 24 ) {
            /* translators: %d: number of hours */
            return sprintf( _n( '%d hour ago', '%d hours ago', $hours, 'wsb-pro' ), $hours );
        }

        $days = (int) floor( $diff / 86400 );
        /* translators: %d: number of days */
        return sprintf( _n( '%d day ago', '%d days ago', $days, 'wsb-pro' ), $days );
    }
}
