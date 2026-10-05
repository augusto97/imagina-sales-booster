<?php
/**
 * Flash Sale Scheduler Module
 *
 * Backend-only module that schedules automatic sale price changes
 * with start/end times. Stores original prices before applying sales
 * and restores them when campaigns end.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Flash_Sale_Scheduler {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'flash_sale_scheduler';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array();

    /**
     * Render the flash sale banner on the frontend.
     *
     * Shows a prominent banner when the current product is part of an active flash sale:
     * countdown timer, deal badge, savings display, and claimed progress bar.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     */
    public function render( $product, $config ) {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'badge_text'       => __( '⚡ Flash Sale', 'wsb-pro' ),
            'show_progress'    => true,
            'show_savings'     => true,
            'show_countdown'   => true,
            'countdown_label'  => __( 'Ends in:', 'wsb-pro' ),
            'savings_text'     => __( 'You save {percent}% on this deal!', 'wsb-pro' ),
            'progress_text'    => __( '{claimed}% claimed', 'wsb-pro' ),
            'ended_text'       => __( 'This deal has ended!', 'wsb-pro' ),
            'claimed_mode'     => 'stock',
            'claimed_total'    => 100,
            'claimed_sold'     => 0,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'     => '#FEF2F2',
            'border_color' => '#EF4444',
            'badge_bg'     => '#EF4444',
            'badge_text'   => '#FFFFFF',
            'text_color'   => '#991B1B',
            'bar_color'    => '#EF4444',
        ) );

        // Find active flash sale for this product.
        $sale = $this->get_active_sale_for_product( $product->get_id() );

        /**
         * Filter the active sale used for rendering.
         *
         * @param array|null $sale    Sale data, or null when none is running.
         * @param WC_Product $product Product being rendered.
         */
        $sale = apply_filters( 'wsb/flash_sale_scheduler/sale', $sale, $product );

        if ( ! $sale ) {
            return;
        }

        $end_time = $sale['end'];
        $end_ts   = WSB_Time::to_timestamp( $end_time );
        $title    = $sale['title'];

        // Calculate savings.
        $regular = (float) $product->get_regular_price();
        $current = (float) $product->get_price();
        $savings = $regular > 0 ? round( ( ( $regular - $current ) / $regular ) * 100 ) : 0;

        // Calculate claimed percentage.
        $claimed_mode = $s['claimed_mode'];
        if ( 'stock' === $claimed_mode ) {
            // Based on real stock: claimed = (original_stock - current_stock) / original_stock.
            $stock = $product->get_stock_quantity();
            $total = absint( $s['claimed_total'] ) ?: 100;
            if ( null !== $stock && $total > 0 ) {
                $sold = max( 0, $total - $stock );
                $claimed = min( 99, round( ( $sold / $total ) * 100 ) );
            } else {
                $claimed = 0;
            }
        } elseif ( 'manual' === $claimed_mode ) {
            $total  = absint( $s['claimed_total'] ) ?: 100;
            $sold   = absint( $s['claimed_sold'] ) ?: 0;
            $claimed = $total > 0 ? min( 99, round( ( $sold / $total ) * 100 ) ) : 0;
        } else {
            // 'sales' mode: based on total_sales.
            $total   = absint( $s['claimed_total'] ) ?: 100;
            $claimed = $total > 0 ? min( 99, round( ( $product->get_total_sales() / $total ) * 100 ) ) : 0;
        }

        // Replace merge tags in text templates.
        $savings_text  = str_replace( '{percent}', $savings, $s['savings_text'] );
        $progress_text = str_replace( '{claimed}', $claimed, $s['progress_text'] );

        $css = sprintf(
            '--wsb-fs-bg:%s;--wsb-fs-border:%s;--wsb-fs-badge-bg:%s;--wsb-fs-badge-text:%s;--wsb-fs-text:%s;--wsb-fs-bar:%s;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ),
            esc_attr( $d['badge_bg'] ),
            esc_attr( $d['badge_text'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['bar_color'] )
        );

        ?>
        <div class="wsb-flash-sale"
             data-wsb-module="flash_sale_scheduler"
             data-end-time="<?php echo esc_attr( WSB_Time::to_iso( $end_time ) ); ?>"
             data-ended-text="<?php echo esc_attr( $s['ended_text'] ); ?>"
             style="<?php echo $css; ?>">

            <div class="wsb-flash-sale__header">
                <span class="wsb-flash-sale__badge"><?php echo esc_html( $s['badge_text'] ); ?></span>
                <?php if ( $title ) : ?>
                    <span class="wsb-flash-sale__title"><?php echo esc_html( $title ); ?></span>
                <?php endif; ?>
            </div>

            <?php if ( $s['show_countdown'] && $end_ts ) : ?>
            <div class="wsb-flash-sale__countdown" data-wsb-fs-countdown>
                <span class="wsb-flash-sale__countdown-label"><?php echo esc_html( $s['countdown_label'] ); ?></span>
                <span class="wsb-flash-sale__countdown-timer">
                    <span class="wsb-flash-sale__countdown-unit" data-wsb-fs-days style="display:none"><span class="wsb-flash-sale__countdown-num" data-wsb-fs-days-num>0</span><span class="wsb-flash-sale__countdown-lbl">d</span></span>
                    <span class="wsb-flash-sale__countdown-unit"><span class="wsb-flash-sale__countdown-num" data-wsb-fs-hours>00</span><span class="wsb-flash-sale__countdown-lbl">h</span></span>
                    <span class="wsb-flash-sale__countdown-sep">:</span>
                    <span class="wsb-flash-sale__countdown-unit"><span class="wsb-flash-sale__countdown-num" data-wsb-fs-minutes>00</span><span class="wsb-flash-sale__countdown-lbl">m</span></span>
                    <span class="wsb-flash-sale__countdown-sep">:</span>
                    <span class="wsb-flash-sale__countdown-unit"><span class="wsb-flash-sale__countdown-num" data-wsb-fs-seconds>00</span><span class="wsb-flash-sale__countdown-lbl">s</span></span>
                </span>
            </div>
            <?php endif; ?>

            <?php if ( $s['show_savings'] && $savings > 0 ) : ?>
            <div class="wsb-flash-sale__savings">
                <?php echo esc_html( $savings_text ); ?>
            </div>
            <?php endif; ?>

            <?php if ( $s['show_progress'] ) : ?>
            <div class="wsb-flash-sale__progress">
                <div class="wsb-flash-sale__progress-bar">
                    <div class="wsb-flash-sale__progress-fill" style="width:<?php echo esc_attr( $claimed ); ?>%"></div>
                </div>
                <span class="wsb-flash-sale__progress-text">
                    <?php echo esc_html( $progress_text ); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Find an active flash sale that includes the given product.
     *
     * @param int $product_id Product ID.
     * @return array|null Sale data or null.
     */
    private function get_active_sale_for_product( int $product_id ): ?array {
        $now = time();
        foreach ( self::get_active_sales() as $sale ) {
            $end = $sale['end'] ? (int) WSB_Time::to_timestamp( $sale['end'] ) : 0;
            // Ended but the hourly cron has not restored prices yet: hide it.
            if ( $end && $end <= $now ) {
                continue;
            }
            if ( in_array( $product_id, $sale['product_ids'], true ) ) {
                return $sale;
            }
        }
        return null;
    }

    /** Transient holding the active campaigns (primed with the other wsb_ ones). */
    const ACTIVE_CACHE = 'wsb_fs_active';

    /**
     * Active campaigns, cached so product pages do not run a meta query.
     * Invalidated whenever a campaign's meta changes (see WSB_Cron_Manager).
     *
     * @return array[]
     */
    public static function get_active_sales(): array {
        $sales = get_transient( self::ACTIVE_CACHE );
        if ( is_array( $sales ) ) {
            return $sales;
        }

        $ids = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'posts_per_page' => 20,
            'meta_query'     => array(
                array(
                    'key'   => '_wsb_fs_status',
                    'value' => 'active',
                ),
            ),
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );

        $sales = array();
        foreach ( $ids as $sale_id ) {
            $pids = get_post_meta( $sale_id, '_wsb_fs_product_ids', true );
            $sales[] = array(
                'id'          => (int) $sale_id,
                'title'       => get_the_title( $sale_id ),
                'product_ids' => array_map( 'intval', is_array( $pids ) ? $pids : array() ),
                'end'         => get_post_meta( $sale_id, '_wsb_fs_end', true ),
            );
        }

        set_transient( self::ACTIVE_CACHE, $sales, HOUR_IN_SECONDS );
        return $sales;
    }

    /**
     * Schedule a flash sale for the given products.
     *
     * Stores the original prices in post meta before applying
     * the sale price so they can be restored on cancellation or expiry.
     *
     * @param int[]  $product_ids Array of product IDs.
     * @param float  $sale_price  The sale price to apply.
     * @param string $start       Start datetime (ISO 8601).
     * @param string $end         End datetime (ISO 8601).
     * @return int|WP_Error The flash sale post ID on success, WP_Error on failure.
     */
    public function schedule_sale( $product_ids, $sale_price, $start, $end ) {
        if ( empty( $product_ids ) || ! is_array( $product_ids ) ) {
            return new \WP_Error( 'wsb_invalid_products', __( 'No products provided.', 'wsb-pro' ) );
        }

        $start_ts = WSB_Time::to_timestamp( $start );
        $end_ts   = WSB_Time::to_timestamp( $end );

        if ( ! $start_ts || ! $end_ts || $end_ts <= $start_ts ) {
            return new \WP_Error( 'wsb_invalid_dates', __( 'Invalid start or end date.', 'wsb-pro' ) );
        }

        $sale_price = floatval( $sale_price );
        if ( $sale_price <= 0 ) {
            return new \WP_Error( 'wsb_invalid_price', __( 'Sale price must be greater than zero.', 'wsb-pro' ) );
        }

        // Store original prices for each product.
        $original_prices = array();
        foreach ( $product_ids as $pid ) {
            $product = wc_get_product( absint( $pid ) );
            if ( ! $product ) {
                continue;
            }
            $original_prices[ $pid ] = array(
                'regular_price'     => $product->get_regular_price(),
                'sale_price'        => $product->get_sale_price(),
                'date_on_sale_from' => $product->get_date_on_sale_from() ? $product->get_date_on_sale_from()->getTimestamp() : '',
                'date_on_sale_to'   => $product->get_date_on_sale_to() ? $product->get_date_on_sale_to()->getTimestamp() : '',
            );
        }

        if ( empty( $original_prices ) ) {
            return new \WP_Error( 'wsb_no_valid_products', __( 'No valid products found.', 'wsb-pro' ) );
        }

        // Create the flash sale CPT entry.
        $sale_id = wp_insert_post( array(
            'post_type'   => 'wsb_flash_sale',
            'post_status' => 'publish',
            'post_title'  => sprintf(
                /* translators: %1$s: start date, %2$s: end date */
                __( 'Flash Sale: %1$s to %2$s', 'wsb-pro' ),
                wp_date( 'Y-m-d H:i', $start_ts ),
                wp_date( 'Y-m-d H:i', $end_ts )
            ),
        ) );

        if ( is_wp_error( $sale_id ) ) {
            return $sale_id;
        }

        update_post_meta( $sale_id, '_wsb_fs_product_ids', array_keys( $original_prices ) );
        update_post_meta( $sale_id, '_wsb_fs_sale_price', $sale_price );
        update_post_meta( $sale_id, '_wsb_fs_start', $start );
        update_post_meta( $sale_id, '_wsb_fs_end', $end );
        update_post_meta( $sale_id, '_wsb_fs_original_prices', $original_prices );
        update_post_meta( $sale_id, '_wsb_fs_status', 'scheduled' );

        // If the sale should start now, apply immediately.
        if ( $start_ts <= time() ) {
            $this->apply_sale_prices( $sale_id );
        }

        return $sale_id;
    }

    /**
     * Cancel a scheduled or active flash sale and restore original prices.
     *
     * @param int $sale_id The flash sale post ID.
     * @return bool True on success, false on failure.
     */
    public function cancel_sale( $sale_id ) {
        $sale_id = absint( $sale_id );
        $status  = get_post_meta( $sale_id, '_wsb_fs_status', true );

        if ( ! $status ) {
            return false;
        }

        $this->restore_original_prices( $sale_id );

        update_post_meta( $sale_id, '_wsb_fs_status', 'cancelled' );

        return true;
    }

    /**
     * Apply sale prices to all products in a flash sale.
     *
     * @param int $sale_id The flash sale post ID.
     */
    public function apply_sale_prices( $sale_id ) {
        $product_ids = get_post_meta( $sale_id, '_wsb_fs_product_ids', true );
        $sale_price  = get_post_meta( $sale_id, '_wsb_fs_sale_price', true );
        $end         = get_post_meta( $sale_id, '_wsb_fs_end', true );

        if ( empty( $product_ids ) || ! is_array( $product_ids ) ) {
            return;
        }

        $end_ts = WSB_Time::to_timestamp( $end );

        foreach ( $product_ids as $pid ) {
            $product = wc_get_product( absint( $pid ) );
            if ( ! $product ) {
                continue;
            }

            $product->set_sale_price( $sale_price );
            $product->set_date_on_sale_from( time() );
            $product->set_date_on_sale_to( $end_ts );
            $product->save();
        }

        update_post_meta( $sale_id, '_wsb_fs_status', 'active' );
    }

    /**
     * Restore original prices for all products in a flash sale.
     *
     * @param int $sale_id The flash sale post ID.
     */
    public function restore_original_prices( $sale_id ) {
        $original_prices = get_post_meta( $sale_id, '_wsb_fs_original_prices', true );

        if ( empty( $original_prices ) || ! is_array( $original_prices ) ) {
            return;
        }

        foreach ( $original_prices as $pid => $prices ) {
            $product = wc_get_product( absint( $pid ) );
            if ( ! $product ) {
                continue;
            }

            $product->set_sale_price( $prices['sale_price'] );

            if ( ! empty( $prices['date_on_sale_from'] ) ) {
                $product->set_date_on_sale_from( $prices['date_on_sale_from'] );
            } else {
                $product->set_date_on_sale_from( '' );
            }

            if ( ! empty( $prices['date_on_sale_to'] ) ) {
                $product->set_date_on_sale_to( $prices['date_on_sale_to'] );
            } else {
                $product->set_date_on_sale_to( '' );
            }

            $product->save();
        }

        update_post_meta( $sale_id, '_wsb_fs_status', 'expired' );
    }

    /**
     * Check all active flash sales and expire those past their end date.
     *
     * Called by the wsb_check_flash_sales cron hook.
     */
    public function check_expired_sales() {
        $active_sales = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array(
                    'key'   => '_wsb_fs_status',
                    'value' => 'active',
                ),
            ),
            'fields'         => 'ids',
        ) );

        $now = time();

        foreach ( $active_sales as $sale_id ) {
            $end    = get_post_meta( $sale_id, '_wsb_fs_end', true );
            $end_ts = WSB_Time::to_timestamp( $end );

            if ( $end_ts && $end_ts <= $now ) {
                $this->restore_original_prices( $sale_id );
            }
        }

        // Also activate scheduled sales that should have started.
        $scheduled_sales = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array(
                    'key'   => '_wsb_fs_status',
                    'value' => 'scheduled',
                ),
            ),
            'fields'         => 'ids',
        ) );

        foreach ( $scheduled_sales as $sale_id ) {
            $start    = get_post_meta( $sale_id, '_wsb_fs_start', true );
            $start_ts = WSB_Time::to_timestamp( $start );

            if ( $start_ts && $start_ts <= $now ) {
                $this->apply_sale_prices( $sale_id );
            }
        }
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
