<?php
/**
 * Best Seller Badge Module
 *
 * Auto-badges top-selling products based on configurable period and criteria.
 * Displays on single product pages and catalog/archive pages.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Best_Seller_Badge {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'best_seller_badge';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'top_n'            => 10,
        'period'           => 'month',      // week | month | quarter | year
        'badge_text'       => '',            // Empty = use translatable default.
        'design'           => 'ribbon',      // ribbon | circle | pill | banner
        'position'         => 'top-left',    // top-left | top-right | bottom-left | bottom-right
        'show_on_catalog'  => true,
        'show_on_single'   => true,
        'colors'           => array(
            'background' => '#ef4444',
            'text'       => '#ffffff',
        ),
        'manual_override'  => array(),       // Product IDs always shown as best sellers.
    );

    /**
     * Render the best seller badge on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        if ( ! $this->is_best_seller( $product->get_id(), $config ) ) {
            return;
        }

        $this->render_badge( $product, $config );
    }

    /**
     * Render the badge on catalog/archive pages.
     *
     * Called via woocommerce_before_shop_loop_item_title hook.
     *
     * @param WC_Product|null $product  Optional product object; uses global if null.
     * @param array           $config   Module configuration.
     */
    public function render_catalog( $product = null, $config = array() ) {
        if ( ! $product ) {
            global $product;
        }

        if ( ! $product instanceof WC_Product ) {
            return;
        }

        $config = wp_parse_args( $config, $this->defaults );

        if ( ! $config['show_on_catalog'] ) {
            return;
        }

        if ( ! $this->is_best_seller( $product->get_id(), $config ) ) {
            return;
        }

        $this->render_badge( $product, $config );
    }

    /**
     * Output the badge HTML.
     *
     * @param WC_Product $product The product.
     * @param array      $config  Module configuration.
     */
    private function render_badge( $product, $config ) {
        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $design   = esc_attr( $config['design'] );
        $position = esc_attr( $config['position'] );

        $badge_text = ! empty( $config['badge_text'] )
            ? $config['badge_text']
            : __( 'Best Seller', 'wsb-pro' );

        $inline_style = sprintf(
            '--wsb-bsb-bg:%s;--wsb-bsb-text:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] )
        );

        ?>
        <div class="wsb-best-seller wsb-best-seller--<?php echo $design; ?> wsb-best-seller--<?php echo $position; ?>"
             data-wsb-module="best_seller_badge"
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             aria-label="<?php esc_attr_e( 'Best seller product', 'wsb-pro' ); ?>">
            <span class="wsb-best-seller__icon" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                </svg>
            </span>
            <span class="wsb-best-seller__text"><?php echo esc_html( $badge_text ); ?></span>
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
            get_option( 'wsb_module_best_seller_badge', array() ),
            $this->defaults
        );

        return array(
            'is_best_seller' => $this->is_best_seller( $product->get_id(), $config ),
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
     * Check if a product is a best seller.
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return bool
     */
    private function is_best_seller( $product_id, $config ) {
        // Check manual override list first (highest priority).
        $manual = isset( $config['manual_override'] ) ? (array) $config['manual_override'] : array();
        if ( ! empty( $manual ) && in_array( $product_id, array_map( 'absint', $manual ), true ) ) {
            return true;
        }

        // Get best sellers from transient cache.
        $best_sellers = $this->get_best_sellers( $config );

        return in_array( $product_id, $best_sellers, true );
    }

    /**
     * Get the list of best-selling product IDs from cache.
     *
     * This reads from a transient populated by the wsb_recalculate_best_sellers cron job.
     * If the transient is empty (first run), it calculates on-the-fly with a LIMIT.
     *
     * @param array $config Module configuration.
     * @return array Array of product IDs.
     */
    private function get_best_sellers( $config ) {
        $period        = sanitize_key( $config['period'] );
        $top_n         = absint( $config['top_n'] );
        $transient_key = 'wsb_best_sellers_' . $period;

        $cached = get_transient( $transient_key );

        if ( is_array( $cached ) ) {
            // Return only the top N from the cached list.
            return array_slice( $cached, 0, $top_n );
        }

        // Fallback: calculate on-the-fly (only on cache miss).
        $best_sellers = $this->calculate_best_sellers( $period, $top_n );

        // Cache for 6 hours (aligned with cron schedule).
        set_transient( $transient_key, $best_sellers, 6 * HOUR_IN_SECONDS );

        return $best_sellers;
    }

    /**
     * Calculate best-selling product IDs for a given period.
     *
     * Uses WooCommerce HPOS-compatible order queries.
     *
     * @param string $period Time period (week, month, quarter, year).
     * @param int    $top_n  Number of top products to return.
     * @return array Array of product IDs sorted by sales descending.
     */
    private function calculate_best_sellers( $period, $top_n ) {
        $date_after = $this->get_period_start_date( $period );

        $orders = wc_get_orders( array(
            'status'       => array( 'wc-completed', 'wc-processing' ),
            'date_created' => '>' . $date_after,
            'limit'        => 200,
            'orderby'      => 'date',
            'order'        => 'DESC',
            'return'       => 'objects',
        ) );

        $sales_count = array();

        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                $pid = $item->get_product_id();
                if ( ! isset( $sales_count[ $pid ] ) ) {
                    $sales_count[ $pid ] = 0;
                }
                $sales_count[ $pid ] += $item->get_quantity();
            }
        }

        // Sort by sales count descending.
        arsort( $sales_count );

        // Return top N product IDs.
        return array_slice( array_keys( $sales_count ), 0, $top_n );
    }

    /**
     * Get the start date string for a given period.
     *
     * @param string $period Time period identifier.
     * @return string Date string in Y-m-d H:i:s format.
     */
    private function get_period_start_date( $period ) {
        switch ( $period ) {
            case 'week':
                $seconds = 7 * DAY_IN_SECONDS;
                break;
            case 'quarter':
                $seconds = 90 * DAY_IN_SECONDS;
                break;
            case 'year':
                $seconds = 365 * DAY_IN_SECONDS;
                break;
            case 'month':
            default:
                $seconds = 30 * DAY_IN_SECONDS;
                break;
        }

        return gmdate( 'Y-m-d H:i:s', time() - $seconds );
    }
}
