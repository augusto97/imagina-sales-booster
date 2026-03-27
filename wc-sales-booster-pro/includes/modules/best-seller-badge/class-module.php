<?php
/**
 * Best Seller Badge Module
 *
 * Auto-badges top-selling products. Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Best_Seller_Badge {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'top_n'           => 10,
            'period'          => 'month',
            'badge_text'      => __( 'Best Seller', 'wsb-pro' ),
            'show_on_catalog' => true,
            'show_on_single'  => true,
            'manual_ids'      => '',
            'show_icon'       => true,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'design'        => 'ribbon',
            'position'      => 'top-left',
            'bg_color'      => '#EF4444',
            'text_color'    => '#FFFFFF',
            'font_size'     => '12',
            'border_radius' => '4',
        ) );

        if ( ! $this->is_best_seller( $product->get_id(), $s ) ) {
            return;
        }

        $design   = sanitize_html_class( $d['design'] );
        $position = sanitize_html_class( $d['position'] );

        $css = sprintf(
            '--wsb-bsb-bg:%s;--wsb-bsb-text:%s;font-size:%spx;border-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            absint( $d['font_size'] ),
            absint( $d['border_radius'] )
        );

        ?>
        <div class="wsb-best-seller wsb-best-seller--<?php echo $design; ?> wsb-best-seller--<?php echo $position; ?>"
             data-wsb-module="best_seller_badge"
             style="<?php echo $css; ?>"
             aria-label="<?php esc_attr_e( 'Best seller', 'wsb-pro' ); ?>">
            <?php if ( $s['show_icon'] ) : ?>
            <span class="wsb-best-seller__icon" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                </svg>
            </span>
            <?php endif; ?>
            <span class="wsb-best-seller__text"><?php echo esc_html( $s['badge_text'] ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return true;
    }

    private function is_best_seller( int $product_id, array $s ): bool {
        // Manual override.
        $manual = $s['manual_ids'] ?? '';
        if ( ! empty( $manual ) ) {
            $ids = array_map( 'absint', array_filter( explode( ',', $manual ) ) );
            if ( in_array( $product_id, $ids, true ) ) {
                return true;
            }
        }

        // From transient cache.
        $period = sanitize_key( $s['period'] ?? 'month' );
        $top_n  = absint( $s['top_n'] ?? 10 );
        $key    = 'wsb_best_sellers_' . $period;
        $cached = get_transient( $key );

        if ( is_array( $cached ) ) {
            return in_array( $product_id, array_slice( $cached, 0, $top_n ), true );
        }

        // Fallback: calculate on-the-fly.
        $best = $this->calculate( $period, $top_n );
        set_transient( $key, $best, 6 * HOUR_IN_SECONDS );

        return in_array( $product_id, $best, true );
    }

    private function calculate( string $period, int $top_n ): array {
        $seconds = array( 'week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365 );
        $days    = $seconds[ $period ] ?? 30;
        $after   = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

        $orders = wc_get_orders( array(
            'status'       => array( 'wc-completed', 'wc-processing' ),
            'date_created' => '>' . $after,
            'limit'        => 200,
            'orderby'      => 'date',
            'order'        => 'DESC',
            'return'       => 'objects',
        ) );

        $counts = array();
        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                $pid = $item->get_product_id();
                $counts[ $pid ] = ( $counts[ $pid ] ?? 0 ) + $item->get_quantity();
            }
        }

        arsort( $counts );
        return array_slice( array_keys( $counts ), 0, $top_n );
    }
}
