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
     * Render the module on the frontend.
     *
     * This is a backend-only module — no frontend output.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     */
    public function render( $product, $config ) {
        // Backend-only module: no frontend render.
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

        $start_ts = strtotime( $start );
        $end_ts   = strtotime( $end );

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

        $end_ts = strtotime( $end );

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
            $end_ts = strtotime( $end );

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
            $start_ts = strtotime( $start );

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
