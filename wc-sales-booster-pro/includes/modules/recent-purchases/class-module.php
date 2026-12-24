<?php
/**
 * Recent Purchases Module
 *
 * Popup notifications showing real recent purchases from WooCommerce orders.
 * Reads settings from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Recent_Purchases {

    public function is_critical(): bool {
        return false;
    }

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'time_window'       => '86400',
            'max_per_session'   => 5,
            'rotation_interval' => 8,
            'display_duration'  => 5,
            'anonymize'         => true,
            'product_filter'    => 'current_category',
            'popup_position'    => 'bottom-left',
            'message_template'  => __( '{name} from {city} bought {product}', 'wsb-pro' ),
            'message_no_city'   => __( '{name} bought {product}', 'wsb-pro' ),
            'show_image'        => true,
            'show_time'         => true,
            'show_close'        => true,
            'link_product'      => true,
            'show_verified'     => true,
            'verified_text'     => __( 'Verified purchase', 'wsb-pro' ),
            'show_mobile'       => true,
            'initial_delay'     => 3,
            // Real orders only by default: simulated purchases shown as real
            // are deceptive advertising (EU UCPD, FTC). Demo is opt-in.
            'data_source'       => 'real_only',
            'demo_names'        => 'Maria, Carlos, Ana, Pedro, Sofia, Juan, Laura, Diego, Valentina, Luis',
            'demo_cities'       => 'Madrid, Barcelona, Buenos Aires, Mexico City, Bogota, Lima, Santiago, Miami',
            'time_seconds'      => __( '{n} seconds ago', 'wsb-pro' ),
            'time_minutes'      => __( '{n} minutes ago', 'wsb-pro' ),
            'time_minute'       => __( '1 minute ago', 'wsb-pro' ),
            'time_hour'         => __( '1 hour ago', 'wsb-pro' ),
            'time_day'          => __( '1 day ago', 'wsb-pro' ),
            'time_hours'        => __( '{n} hours ago', 'wsb-pro' ),
            'time_days'         => __( '{n} days ago', 'wsb-pro' ),
            'time_just_now'     => __( 'just now', 'wsb-pro' ),
        ) );
    }

    /**
     * Render the popup container with purchase data for JS.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Full module config from DB.
     */
    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'      => '#FFFFFF',
            'text_color'    => '#111827',
            'accent_color'  => '#0B7A4B',
            'border_color'  => '#E5E7EB',
            'shadow'        => 'medium',
            'border_radius' => WSB_UI::radius(),
            'font_size'     => '14',
            'max_width'     => '360',
        ) );

        // Get purchases: real orders, demo data, or auto (real first, demo fallback).
        if ( 'demo' === $s['data_source'] ) {
            $purchases = $this->get_demo_purchases( $product, $s );
        } else {
            $purchases = $this->get_recent_purchases( $product, $s );
            // Auto mode: fallback to demo if no real data.
            if ( empty( $purchases ) && 'real_only' !== $s['data_source'] ) {
                $purchases = $this->get_demo_purchases( $product, $s );
            }
        }
        if ( empty( $purchases ) ) {
            return;
        }

        // Shadow map.
        $shadow_map = array(
            'none'   => 'none',
            'small'  => '0 1px 2px rgba(17,24,39,.06),0 4px 12px -4px rgba(17,24,39,.14)',
            'medium' => '0 1px 2px rgba(17,24,39,.05),0 12px 32px -8px rgba(17,24,39,.2)',
            'large'  => '0 2px 4px rgba(17,24,39,.06),0 24px 56px -12px rgba(17,24,39,.34)',
        );
        $shadow = $shadow_map[ $d['shadow'] ] ?? $shadow_map['medium'];

        // Position map → CSS classes.
        $pos = in_array( $s['popup_position'], array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ), true ) ? $s['popup_position'] : 'bottom-left';

        // Build CSS vars.
        $css = WSB_UI::vars( 'wsb-rp', array( 'bg' => $d['bg_color'], 'text' => $d['text_color'], 'accent' => $d['accent_color'], 'border' => $d['border_color'] ) )
            . sprintf( '--wsb-rp-shadow:%s;--wsb-rp-radius:%dpx;--wsb-rp-font:%dpx;--wsb-rp-max-w:%dpx;', $shadow, absint( $d['border_radius'] ), absint( $d['font_size'] ) ?: 14, absint( $d['max_width'] ) ?: 360 );

        $container_data = wp_json_encode( array(
            'purchases'        => $purchases,
            'rotationInterval' => absint( $s['rotation_interval'] ) * 1000,
            'maxPerSession'    => absint( $s['max_per_session'] ),
            'displayDuration'  => absint( $s['display_duration'] ) * 1000,
            'initialDelay'     => absint( $s['initial_delay'] ) * 1000,
            'showImage'        => (bool) $s['show_image'],
            'showTime'         => (bool) $s['show_time'],
            'showClose'        => (bool) $s['show_close'],
            'linkProduct'      => (bool) $s['link_product'],
            'showMobile'       => (bool) $s['show_mobile'],
            'messageTemplate'  => $s['message_template'],
            'messageNoCity'    => $s['message_no_city'],
            'now'              => time(),
            'timeFormats'      => array(
                'just_now' => $s['time_just_now'],
                'seconds'  => $s['time_seconds'],
                'minutes'  => $s['time_minutes'],
                'minute'   => $s['time_minute'],
                'hour'     => $s['time_hour'],
                'day'      => $s['time_day'],
                'hours'    => $s['time_hours'],
                'days'     => $s['time_days'],
            ),
        ) );

        ?>
        <div class="wsb-recent-purchases wsb-recent-purchases--<?php echo esc_attr( $pos ); ?>"
             data-wsb-module="recent_purchases"
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-config="<?php echo esc_attr( $container_data ); ?>"
             style="<?php echo esc_attr( $css ); ?>display:none;"
             aria-live="polite"
             aria-label="<?php esc_attr_e( 'Recent purchase notifications', 'wsb-pro' ); ?>">
            <div class="wsb-recent-purchases__notification">
                <div class="wsb-recent-purchases__image">
                    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" class="wsb-recent-purchases__thumb" width="60" height="60" />
                </div>
                <div class="wsb-recent-purchases__content">
                    <p class="wsb-recent-purchases__text"></p>
                    <p class="wsb-recent-purchases__meta">
                        <span class="wsb-recent-purchases__time"></span>
                        <?php if ( $s['show_verified'] && '' !== trim( (string) $s['verified_text'] ) ) : // Hidden by the script on simulated entries. ?>
                        <span class="wsb-recent-purchases__verified" data-wsb-rp-verified><?php echo WSB_UI::icon( 'verified', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $s['verified_text'] ); ?></span>
                        <?php endif; ?>
                    </p>
                </div>
                <button class="wsb-recent-purchases__close" type="button" aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'close', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
            </div>
        </div>
        <?php
    }

    /** Purchases to show (demo ones only when the data source allows them). */
    public function has_content( $product, array $config ): bool {
        $s = $this->settings( $config );
        if ( 'demo' === $s['data_source'] || 'real_only' !== $s['data_source'] ) return true;
        return (bool) $this->get_recent_purchases( $product, $s );
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    /**
     * Fetch recent purchases.
     */
    private function get_recent_purchases( $product, array $s ): array {
        // Every setting that changes the result is part of the key; the
        // product only matters when the list is filtered by it.
        $scope     = 'all_store' === $s['product_filter'] || ! in_array( $s['product_filter'], array( 'current_product', 'current_category' ), true )
            ? 'all'
            : $product->get_id();
        $cache_key = 'rp_' . md5( wp_json_encode( array( 2, $scope, $s['product_filter'], absint( $s['time_window'] ), (bool) $s['anonymize'] ) ) );
        $cached    = get_transient( 'wsb_' . $cache_key );
        if ( false === $cached ) {
            $cached = $this->query_recent_purchases( $product, $s );
            set_transient( 'wsb_' . $cache_key, $cached, 5 * MINUTE_IN_SECONDS );
        }

        // "x minutes ago" is computed now, not when the list was cached.
        foreach ( $cached as &$row ) {
            $row['seconds_ago'] = max( 0, time() - (int) ( $row['ts'] ?? time() ) );
        }
        unset( $row );

        return $cached;
    }

    /**
     * Latest real purchases (one notification per order line, newest first),
     * matching the product filter, within the time window.
     *
     * One indexed query on WooCommerce's order-product lookup table finds the
     * matching orders across the whole window (previously only the 20 newest
     * orders of the store were examined, so a product filter rarely matched);
     * only the ≤ 10 orders shown are then loaded.
     */
    private function query_recent_purchases( $product, array $s ): array {
        global $wpdb;

        $since     = gmdate( 'Y-m-d H:i:s', time() - max( 3600, absint( $s['time_window'] ) ) );
        $anonymize = (bool) $s['anonymize'];
        $filter    = $s['product_filter'];
        $lookup    = $wpdb->prefix . 'wc_order_product_lookup';
        $stats     = $wpdb->prefix . 'wc_order_stats';
        $rows      = null;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup ) {
            $where  = '';
            $params = array( $since );
            if ( 'current_product' === $filter ) {
                $where    = ' AND l.product_id = %d';
                $params[] = $product->get_id();
            } elseif ( 'current_category' === $filter && $product->get_category_ids() ) {
                $cats     = array_map( 'intval', $product->get_category_ids() );
                $where    = " AND l.product_id IN (
                    SELECT tr.object_id FROM {$wpdb->term_relationships} tr
                    INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                    WHERE tt.taxonomy = 'product_cat' AND tt.term_id IN (" . implode( ',', array_fill( 0, count( $cats ), '%d' ) ) . ') )';
                $params   = array_merge( $params, $cats );
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT l.order_id, l.product_id
                 FROM {$lookup} l
                 INNER JOIN {$stats} st ON st.order_id = l.order_id
                 WHERE st.date_created_gmt >= %s
                   AND st.status IN ('wc-completed','wc-processing')
                   {$where}
                 ORDER BY st.date_created_gmt DESC
                 LIMIT 30",
                ...$params
            ) );
        }

        // No analytics tables: read recent orders through the CRUD.
        if ( null === $rows ) {
            $rows = array();
            foreach ( wc_get_orders( array(
                'status' => array( 'wc-completed', 'wc-processing' ), 'date_created' => '>' . $since,
                'limit' => 50, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects',
            ) ) as $order ) {
                foreach ( $order->get_items() as $item ) {
                    if ( $this->matches_filter( (int) $item->get_product_id(), $product, $filter ) ) {
                        $rows[] = (object) array( 'order_id' => $order->get_id(), 'product_id' => $item->get_product_id() );
                    }
                }
            }
        }

        $purchases = array();
        $seen      = array();
        foreach ( $rows as $row ) {
            if ( count( $purchases ) >= 10 ) break;
            if ( isset( $seen[ $row->order_id ] ) ) continue; // one per order
            $order = wc_get_order( $row->order_id );
            $p     = wc_get_product( $row->product_id );
            if ( ! $order || ! $p || ! $order->get_date_created() ) continue;
            $seen[ $row->order_id ] = true;

            $name = trim( (string) $order->get_billing_first_name() );
            if ( $anonymize || '' === $name ) {
                $name = '' !== $name ? self::initial( $name ) : __( 'Someone', 'wsb-pro' );
            }
            $img_id = $p->get_image_id();

            $purchases[] = array(
                'name'         => $name,
                'city'         => trim( (string) $order->get_billing_city() ),
                'product_name' => $p->get_name(),
                'pid'          => $p->get_id(),
                'url'          => $p->is_visible() ? $p->get_permalink() : '',
                'real'         => 1,
                'ts'           => $order->get_date_created()->getTimestamp(),
                'image_url'    => $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' ),
            );
        }

        return $purchases;
    }

    private function matches_filter( int $pid, $product, string $filter ): bool {
        if ( 'current_product' === $filter ) return $pid === $product->get_id();
        if ( 'current_category' === $filter ) {
            $p = wc_get_product( $pid );
            return $p && ! empty( array_intersect( $product->get_category_ids(), $p->get_category_ids() ) );
        }
        return true;
    }

    /** "Laura" → "L." */
    private static function initial( string $name ): string {
        return mb_strtoupper( mb_substr( $name, 0, 1 ) ) . '.';
    }

    /**
     * Generate demo/simulated purchase notifications.
     *
     * Uses admin-configured names and cities + real products from the store.
     */
    private function get_demo_purchases( $product, array $s ): array {
        $names  = array_map( 'trim', explode( ',', $s['demo_names'] ) );
        $cities = array_map( 'trim', explode( ',', $s['demo_cities'] ) );

        if ( empty( $names ) || empty( $cities ) ) {
            return array();
        }

        $anonymize = (bool) $s['anonymize'];

        // Get some real products to show (same category or all).
        $args = array(
            'limit'   => 10,
            'status'  => 'publish',
            'return'  => 'objects',
            'orderby' => 'rand',
        );

        if ( 'current_category' === $s['product_filter'] ) {
            $cats = $product->get_category_ids();
            if ( ! empty( $cats ) ) {
                $cat_slugs = array();
                foreach ( $cats as $cid ) {
                    $term = get_term( $cid, 'product_cat' );
                    if ( $term && ! is_wp_error( $term ) ) {
                        $cat_slugs[] = $term->slug;
                    }
                }
                if ( ! empty( $cat_slugs ) ) {
                    $args['category'] = $cat_slugs;
                }
            }
        } elseif ( 'current_product' === $s['product_filter'] ) {
            // Only current product for demo.
            $args['include'] = array( $product->get_id() );
        }

        $products = wc_get_products( $args );
        if ( empty( $products ) ) {
            $products = array( $product ); // Fallback to current product.
        }

        $purchases = array();
        $time_ranges = array( 120, 300, 600, 900, 1800, 2700, 3600, 5400, 7200, 10800 );

        for ( $i = 0; $i < min( 10, max( count( $names ), count( $products ) ) ); $i++ ) {
            $name = $names[ $i % count( $names ) ];
            $city = $cities[ $i % count( $cities ) ];
            $p    = $products[ $i % count( $products ) ];

            if ( $anonymize ) {
                $name = self::initial( $name );
            }

            $img_id = $p->get_image_id();
            $time   = $time_ranges[ $i % count( $time_ranges ) ];

            $purchases[] = array(
                'name'         => $name,
                'city'         => $city,
                'product_name' => $p->get_name(),
                'pid'          => $p->get_id(),
                'url'          => $p->get_permalink(),
                'seconds_ago'  => $time,
                'ts'           => time() - $time,
                'image_url'    => $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' ),
            );
        }

        // Shuffle for variety.
        shuffle( $purchases );

        return $purchases;
    }
}
