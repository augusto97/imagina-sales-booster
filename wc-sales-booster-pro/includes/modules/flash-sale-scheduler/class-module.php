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
            'badge_text'       => __( 'Flash Sale', 'wsb-pro' ),
            'icon'             => 'bolt',
            'show_title'       => true,
            'show_progress'    => true,
            'show_savings'     => true,
            'show_countdown'   => true,
            'countdown_label'  => __( 'Ends in:', 'wsb-pro' ),
            'savings_text'     => __( 'You save {percent}%', 'wsb-pro' ),
            'savings_upto'     => __( 'Save up to {percent}%', 'wsb-pro' ),
            'progress_text'    => __( '{claimed}% claimed', 'wsb-pro' ),
            'ended_text'       => __( 'This deal has ended!', 'wsb-pro' ),
            'claimed_mode'     => 'stock',
            'claimed_total'    => 0,
            'margin_top'       => 12,
            'margin_bottom'    => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'badge_bg'      => '#B42318',
            'badge_text'    => '#FFFFFF',
            'text_color'    => '#111827',
            'bar_color'     => '#B42318',
            'border_radius' => WSB_UI::radius(),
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
        $end_ts   = (int) WSB_Time::to_timestamp( $end_time );
        $title    = $sale['title'];

        // The campaign's prices are on this product (a large campaign is
        // applied in batches: a product still waiting is not discounted yet).
        // A real campaign (the preview passes a sample one without an ID).
        $is_real = ! empty( $sale['id'] );
        if ( ( $is_real && ! $product->is_on_sale() ) || ( $end_ts && $end_ts <= time() ) ) {
            return;
        }
        // …and the price on sale is the campaign's (a product already cheaper
        // through its own sale keeps that one and gets no flash banner).
        if ( $is_real ) {
            $origs   = (array) get_post_meta( $sale['id'], '_wsb_fs_original_prices', true );
            $targets = $product->is_type( 'variable' ) ? $product->get_children() : array( $product->get_id() );
            if ( ! array_intersect( array_map( 'intval', $targets ), array_map( 'intval', array_keys( $origs ) ) ) ) {
                return;
            }
        }

        // Savings: the best one across variations on variable products.
        // Each one's own figure lets the banner follow the chosen variation.
        $savings = 0;
        $each    = array();
        foreach ( $product->is_type( 'variable' ) ? array_map( 'wc_get_product', $product->get_children() ) : array( $product ) as $p ) {
            if ( ! $p ) continue;
            $each[ $p->get_id() ] = 0;
            if ( ! $p->is_on_sale() ) continue;
            $regular = (float) $p->get_regular_price();
            $current = (float) $p->get_sale_price();
            if ( $regular > 0 && $current > 0 ) {
                $each[ $p->get_id() ] = (int) round( ( $regular - $current ) / $regular * 100 );
                $savings              = max( $savings, $each[ $p->get_id() ] );
            }
        }

        if ( ! $savings && ! $is_real ) {
            $regular = (float) $product->get_regular_price();
            $current = (float) $product->get_price();
            $savings = $regular > 0 && $current > 0 && $current < $regular ? (int) round( ( $regular - $current ) / $regular * 100 ) : 0;
        }

        // Countdown printed with the real remaining time.
        $left = max( 0, $end_ts - time() );
        $cd   = array(
            'd' => intdiv( $left, DAY_IN_SECONDS ),
            'h' => intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ),
            'm' => intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ),
            's' => $left % MINUTE_IN_SECONDS,
        );
        $two  = static function ( $n ) { return str_pad( (string) $n, 2, '0', STR_PAD_LEFT ); };

        // Calculate claimed percentage.
        if ( 'sales' !== $s['claimed_mode'] ) {
            // Units sold since the campaign started: stock recorded when its
            // price was applied vs. stock now (summed over variations).
            $initial = 0;
            $stock   = null;
            $origs   = ! empty( $sale['id'] ) ? (array) get_post_meta( $sale['id'], '_wsb_fs_original_prices', true ) : array();
            foreach ( $product->is_type( 'variable' ) ? $product->get_children() : array( $product->get_id() ) as $tid ) {
                $t = wc_get_product( $tid );
                if ( isset( $origs[ $tid ]['stock'] ) && $t && $t->managing_stock() ) {
                    $initial += (int) $origs[ $tid ]['stock'];
                    $stock    = (int) $stock + (int) $t->get_stock_quantity();
                }
            }
            // A configured total (other than the old default 100) wins.
            $configured = absint( $s['claimed_total'] );
            $total = $configured && 100 !== $configured ? $configured : $initial;
            if ( null === $stock && $product->managing_stock() && $configured ) {
                $stock = (int) $product->get_stock_quantity();
                $total = $configured;
            }
            if ( null !== $stock && $total > 0 ) {
                $sold = max( 0, $total - $stock );
                $claimed = min( 99, round( ( $sold / $total ) * 100 ) );
            } else {
                $claimed = null; // stock not tracked (or per variation): nothing honest to show
            }
        } else {
            // 'sales' mode: based on total_sales.
            $total   = absint( $s['claimed_total'] ) ?: 100;
            $claimed = $total > 0 ? min( 99, round( ( $product->get_total_sales() / $total ) * 100 ) ) : 0;
        }

        // Replace merge tags in text templates.
        // Not every variation has the best discount: say "up to" until one is chosen.
        $varies        = count( array_unique( $each ) ) > 1;
        $savings_text  = str_replace( '{percent}', (string) $savings, $varies ? $s['savings_upto'] : $s['savings_text'] );
        $progress_text = str_replace( '{claimed}', (string) $claimed, $s['progress_text'] );

        // The icon is drawn apart: a badge saved with its own emoji keeps only the words.
        $badge = trim( preg_replace( '/^\x{26A1}\x{FE0F}?\s*/u', '', (string) $s['badge_text'] ) );
        $icon  = 'none' === $s['icon'] ? '' : ( WSB_UI::icon( (string) $s['icon'], '', 14 ) ?: WSB_UI::icon( 'bolt', '', 14 ) );

        $css = WSB_UI::vars( 'wsb-fs', array(
            'bg'         => $d['bg_color'],
            'border'     => $d['border_color'],
            'badge-bg'   => $d['badge_bg'],
            'badge-text' => $d['badge_text'],
            'text'       => $d['text_color'],
            'bar'        => $d['bar_color'],
        ) ) . sprintf( '--wsb-fs-radius:%dpx;margin-top:%dpx;margin-bottom:%dpx;', absint( $d['border_radius'] ), absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) );

        ?>
        <div class="wsb-flash-sale"
             data-wsb-module="flash_sale_scheduler"
             data-end-time="<?php echo esc_attr( WSB_Time::to_iso( $end_time ) ); ?>"
             <?php if ( $varies ) : ?>data-savings="<?php echo esc_attr( wp_json_encode( $each ) ); ?>" data-savings-text="<?php echo esc_attr( $s['savings_text'] ); ?>"<?php endif; ?>
             data-ended-text="<?php echo esc_attr( $s['ended_text'] ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <div class="wsb-flash-sale__top">
                <div class="wsb-flash-sale__header">
                    <?php if ( '' !== $badge ) : ?>
                    <span class="wsb-flash-sale__badge"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WSB_UI::icon(). ?><?php echo esc_html( $badge ); ?></span>
                    <?php endif; ?>
                    <?php if ( $s['show_title'] && $title && $title !== $badge ) : ?>
                    <span class="wsb-flash-sale__title"><?php echo esc_html( $title ); ?></span>
                    <?php endif; ?>
                </div>

                <?php if ( $s['show_countdown'] && $end_ts ) : ?>
                <div class="wsb-flash-sale__countdown" data-wsb-fs-countdown>
                    <span class="wsb-flash-sale__countdown-label"><?php echo esc_html( $s['countdown_label'] ); ?></span>
                    <span class="wsb-flash-sale__countdown-timer">
                        <span data-wsb-fs-days<?php echo $cd['d'] > 0 ? '' : ' style="display:none"'; ?>><b data-wsb-fs-days-num><?php echo esc_html( $cd['d'] ); ?></b>d</span>
                        <span><b data-wsb-fs-hours><?php echo esc_html( $two( $cd['h'] ) ); ?></b>h</span>
                        <span><b data-wsb-fs-minutes><?php echo esc_html( $two( $cd['m'] ) ); ?></b>m</span>
                        <span><b data-wsb-fs-seconds><?php echo esc_html( $two( $cd['s'] ) ); ?></b>s</span>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <?php $has_bar = $s['show_progress'] && null !== $claimed; ?>
            <?php if ( $has_bar ) : ?>
            <div class="wsb-flash-sale__progress-bar" role="presentation">
                <div class="wsb-flash-sale__progress-fill" style="width:<?php echo esc_attr( $claimed ); ?>%"></div>
            </div>
            <?php endif; ?>

            <?php if ( $has_bar || ( $s['show_savings'] && $savings > 0 ) ) : ?>
            <div class="wsb-flash-sale__foot">
                <?php if ( $s['show_savings'] && $savings > 0 ) : ?>
                <span class="wsb-flash-sale__savings" data-wsb-fs-savings><?php echo esc_html( $savings_text ); ?></span>
                <?php endif; ?>
                <?php if ( $has_bar ) : ?>
                <span class="wsb-flash-sale__progress-text"><?php echo esc_html( $progress_text ); ?></span>
                <?php endif; ?>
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
                    'key'     => '_wsb_fs_status',
                    'value'   => array( 'active', 'applying' ),
                    'compare' => 'IN',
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

    /* ════════════════════════════════════════════════════════════
       Campaign engine
       Status: scheduled → applying → active → restoring → expired | cancelled
       ════════════════════════════════════════════════════════════ */

    /** Prices written per run, so a large campaign never times out a request. */
    const BATCH = 25;

    const FINAL = array( 'expired', 'cancelled' );

    /**
     * Exact start/end events (plus the hourly wsb_check_flash_sales safety net).
     */
    public static function register_hooks(): void {
        add_action( 'wsb_flash_sale_start', static function ( $sale_id ) {
            ( new self() )->start( (int) $sale_id );
        } );
        add_action( 'wsb_flash_sale_end', static function ( $sale_id ) {
            ( new self() )->finish( (int) $sale_id, 'expired' );
        } );
    }

    /**
     * Create a campaign.
     *
     * @param array $args product_ids, rule ['type' => fixed|percent, 'value'], start, end, title.
     * @return array|WP_Error { id, skipped: int[] }
     */
    public function create( array $args ) {
        $start_ts = WSB_Time::to_timestamp( (string) ( $args['start'] ?? '' ) );
        $end_ts   = WSB_Time::to_timestamp( (string) ( $args['end'] ?? '' ) );
        if ( ! $start_ts || ! $end_ts || $end_ts <= $start_ts ) {
            return new WP_Error( 'wsb_invalid_dates', __( 'The end must be after the start.', 'wsb-pro' ) );
        }
        if ( $end_ts <= time() ) {
            return new WP_Error( 'wsb_invalid_dates', __( 'The end date is already in the past.', 'wsb-pro' ) );
        }
        $rule = self::sanitize_rule( $args['rule'] ?? array() );
        if ( is_wp_error( $rule ) ) {
            return $rule;
        }

        // Valid products not already in another campaign over the same period
        // (two campaigns on one product would restore each other's prices).
        $ids     = array();
        $skipped = array();
        foreach ( array_unique( array_map( 'absint', (array) ( $args['product_ids'] ?? array() ) ) ) as $pid ) {
            $product = wc_get_product( $pid );
            if ( ! $product || ! $product->is_type( array( 'simple', 'variable' ) ) || $this->overlaps( $pid, $start_ts, $end_ts ) ) {
                $skipped[] = $pid;
                continue;
            }
            $ids[] = $pid;
        }
        if ( ! $ids ) {
            return new WP_Error( 'wsb_no_valid_products', __( 'No product can join this flash sale (unsupported type, or already in another flash sale at that time).', 'wsb-pro' ) );
        }

        $sale_id = wp_insert_post( array(
            'post_type'   => 'wsb_flash_sale',
            'post_status' => 'publish',
            'post_title'  => ! empty( $args['title'] ) ? sanitize_text_field( $args['title'] ) : sprintf(
                /* translators: %1$s: start date, %2$s: end date */
                __( 'Flash Sale: %1$s to %2$s', 'wsb-pro' ),
                wp_date( 'Y-m-d H:i', $start_ts ),
                wp_date( 'Y-m-d H:i', $end_ts )
            ),
        ), true );
        if ( is_wp_error( $sale_id ) ) {
            return $sale_id;
        }

        update_post_meta( $sale_id, '_wsb_fs_product_ids', $ids );
        update_post_meta( $sale_id, '_wsb_fs_sale_price', self::rule_to_meta( $rule ) );
        update_post_meta( $sale_id, '_wsb_fs_start', sanitize_text_field( $args['start'] ) );
        update_post_meta( $sale_id, '_wsb_fs_end', sanitize_text_field( $args['end'] ) );
        update_post_meta( $sale_id, '_wsb_fs_status', 'scheduled' );

        $this->schedule_events( $sale_id );
        if ( $start_ts <= time() ) {
            $this->start( $sale_id );
        }

        return array( 'id' => $sale_id, 'skipped' => $skipped );
    }

    /**
     * Edit a campaign that has not ended. A running one is re-applied with
     * the new price/dates (its original prices are kept).
     *
     * @return true|WP_Error
     */
    public function update( int $sale_id, array $args ) {
        $status = $this->status( $sale_id );
        if ( ! $status || in_array( $status, self::FINAL, true ) || 'restoring' === $status ) {
            return new WP_Error( 'wsb_not_editable', __( 'This flash sale has ended and can no longer be edited.', 'wsb-pro' ) );
        }

        $start = isset( $args['start'] ) && '' !== $args['start'] ? sanitize_text_field( $args['start'] ) : (string) get_post_meta( $sale_id, '_wsb_fs_start', true );
        $end   = isset( $args['end'] ) && '' !== $args['end'] ? sanitize_text_field( $args['end'] ) : (string) get_post_meta( $sale_id, '_wsb_fs_end', true );
        $s_ts  = WSB_Time::to_timestamp( $start );
        $e_ts  = WSB_Time::to_timestamp( $end );
        if ( ! $s_ts || ! $e_ts || $e_ts <= $s_ts || $e_ts <= time() ) {
            return new WP_Error( 'wsb_invalid_dates', __( 'The end must be after the start and in the future.', 'wsb-pro' ) );
        }

        if ( isset( $args['rule'] ) ) {
            $rule = self::sanitize_rule( $args['rule'] );
            if ( is_wp_error( $rule ) ) {
                return $rule;
            }
            update_post_meta( $sale_id, '_wsb_fs_sale_price', self::rule_to_meta( $rule ) );
        }
        if ( ! empty( $args['title'] ) ) {
            wp_update_post( array( 'ID' => $sale_id, 'post_title' => sanitize_text_field( $args['title'] ) ) );
        }
        update_post_meta( $sale_id, '_wsb_fs_start', $start );
        update_post_meta( $sale_id, '_wsb_fs_end', $end );
        $this->schedule_events( $sale_id );

        if ( 'scheduled' === $status ) {
            if ( $s_ts <= time() ) {
                $this->start( $sale_id );
            }
        } else {
            // Running: write every price again with the new rule and end date.
            delete_post_meta( $sale_id, '_wsb_fs_applied_ids' );
            update_post_meta( $sale_id, '_wsb_fs_status', 'applying' );
            $this->process( $sale_id );
        }
        return true;
    }

    /** Start applying prices (first batch now, the rest in the background). */
    public function start( int $sale_id ): void {
        if ( 'scheduled' !== $this->status( $sale_id ) ) {
            return;
        }
        if ( WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) ) <= time() ) {
            update_post_meta( $sale_id, '_wsb_fs_status', 'expired' ); // never ran
            return;
        }
        update_post_meta( $sale_id, '_wsb_fs_status', 'applying' );
        $this->process( $sale_id );
    }

    /**
     * End a campaign: restore the prices it changed, then mark it $final.
     */
    public function finish( int $sale_id, string $final = 'expired' ): bool {
        $status = $this->status( $sale_id );
        if ( ! $status || in_array( $status, self::FINAL, true ) ) {
            return (bool) $status;
        }
        $this->unschedule_events( $sale_id );
        update_post_meta( $sale_id, '_wsb_fs_final', in_array( $final, self::FINAL, true ) ? $final : 'expired' );

        $applied = (array) get_post_meta( $sale_id, '_wsb_fs_original_prices', true );
        if ( ! array_filter( $applied ) ) {
            update_post_meta( $sale_id, '_wsb_fs_status', $final ); // nothing was changed
            return true;
        }
        update_post_meta( $sale_id, '_wsb_fs_status', 'restoring' );
        $this->process( $sale_id );
        return true;
    }

    /**
     * The plugin is being switched off: put back every price a campaign
     * changed, all in this request (nothing of ours runs afterwards).
     * Campaigns with time left go back to "scheduled", so they start again
     * by themselves if the plugin is switched on before their end.
     */
    public function pause_all(): void {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return;
        }
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
        }
        do {
            $ids = get_posts( array(
                'post_type'      => 'wsb_flash_sale',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_query'     => array(
                    array( 'key' => '_wsb_fs_status', 'value' => array( 'applying', 'active', 'restoring' ), 'compare' => 'IN' ),
                ),
            ) );
            foreach ( $ids as $sale_id ) {
                $ending = 'restoring' === $this->status( $sale_id );
                while ( array_filter( (array) get_post_meta( $sale_id, '_wsb_fs_original_prices', true ) ) ) {
                    $this->restore_batch( $sale_id );
                }
                wp_clear_scheduled_hook( 'wsb_apply_flash_sale', array( $sale_id ) );
                delete_post_meta( $sale_id, '_wsb_fs_applied_ids' );
                delete_post_meta( $sale_id, '_wsb_fs_original_prices' );
                update_post_meta( $sale_id, '_wsb_fs_status', $ending ? ( get_post_meta( $sale_id, '_wsb_fs_final', true ) ?: 'expired' ) : 'scheduled' );
            }
        } while ( count( $ids ) === 50 );
        delete_transient( self::ACTIVE_CACHE );
    }

    public function cancel_sale( $sale_id ) {
        return $this->finish( absint( $sale_id ), 'cancelled' );
    }

    /**
     * One batch of work for the campaign's current phase; re-queues itself
     * while work remains.
     */
    public function process( int $sale_id ): void {
        $status = $this->status( $sale_id );
        if ( 'applying' === $status ) {
            $this->apply_batch( $sale_id );
        } elseif ( 'restoring' === $status ) {
            $this->restore_batch( $sale_id );
        }
    }

    /** Hourly safety net: start/end campaigns whose exact event was missed. */
    public function check_expired_sales(): void {
        $ids = get_posts( array(
            'post_type'      => 'wsb_flash_sale',
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => array(
                array( 'key' => '_wsb_fs_status', 'value' => array( 'scheduled', 'applying', 'active', 'restoring' ), 'compare' => 'IN' ),
            ),
        ) );
        $now = time();
        foreach ( $ids as $sale_id ) {
            $status = $this->status( $sale_id );
            $start  = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_start', true ) );
            $end    = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) );
            if ( $end && $end <= $now && 'restoring' !== $status ) {
                $this->finish( $sale_id, 'expired' );
            } elseif ( 'scheduled' === $status && $start && $start <= $now ) {
                $this->start( $sale_id );
            } elseif ( in_array( $status, array( 'applying', 'restoring' ), true ) ) {
                $this->process( $sale_id ); // a background batch went missing
            }
        }
    }

    /* ── Batches ── */

    private function apply_batch( int $sale_id ): void {
        $rule      = self::rule_from_meta( get_post_meta( $sale_id, '_wsb_fs_sale_price', true ) );
        $start_ts  = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_start', true ) );
        $end_ts    = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) );
        $originals = (array) get_post_meta( $sale_id, '_wsb_fs_original_prices', true );
        $done      = (array) get_post_meta( $sale_id, '_wsb_fs_applied_ids', true );
        $pending   = array_values( array_diff( $this->targets( $sale_id ), $done ) );
        $parents   = array();

        foreach ( array_slice( $pending, 0, self::BATCH ) as $tid ) {
            $done[] = $tid;
            $t      = wc_get_product( $tid );
            // The product's own sale running at the time, from before the
            // campaign touched it.
            $own    = null;
            if ( $t ) {
                $prev = $originals[ $tid ] ?? array(
                    'sale_price'        => $t->get_sale_price( 'edit' ),
                    'date_on_sale_from' => $t->get_date_on_sale_from( 'edit' ) ? $t->get_date_on_sale_from( 'edit' )->getTimestamp() : '',
                    'date_on_sale_to'   => $t->get_date_on_sale_to( 'edit' ) ? $t->get_date_on_sale_to( 'edit' )->getTimestamp() : '',
                );
                $now  = time();
                if ( '' !== (string) $prev['sale_price']
                    && ( empty( $prev['date_on_sale_from'] ) || $prev['date_on_sale_from'] <= $now )
                    && ( empty( $prev['date_on_sale_to'] ) || $prev['date_on_sale_to'] > $now ) ) {
                    $own = (float) $prev['sale_price'];
                }
            }
            $price  = $t ? self::price_for( $t, $rule, $own ) : null;
            if ( null === $price ) {
                // Not a discount (no regular price, or a fixed price at/above
                // it). If an earlier rule had changed it, put it back now.
                if ( isset( $originals[ $tid ] ) ) {
                    $prev = $originals[ $tid ];
                    $t->set_sale_price( $prev['sale_price'] ?? '' );
                    $t->set_date_on_sale_from( $prev['date_on_sale_from'] ?: '' );
                    $t->set_date_on_sale_to( $prev['date_on_sale_to'] ?: '' );
                    $t->save();
                    unset( $originals[ $tid ] );
                    if ( $t->get_parent_id() ) $parents[ $t->get_parent_id() ] = true;
                }
                continue;
            }
            // The price before the campaign, captured when it is first changed
            // (not at creation: the store may edit prices in between).
            if ( ! isset( $originals[ $tid ] ) ) {
                $originals[ $tid ] = array(
                    'sale_price'        => $t->get_sale_price( 'edit' ),
                    'date_on_sale_from' => $t->get_date_on_sale_from( 'edit' ) ? $t->get_date_on_sale_from( 'edit' )->getTimestamp() : '',
                    'date_on_sale_to'   => $t->get_date_on_sale_to( 'edit' ) ? $t->get_date_on_sale_to( 'edit' )->getTimestamp() : '',
                    // Stock when the campaign started: base for "X% claimed".
                    'stock'             => $t->managing_stock() ? (int) $t->get_stock_quantity() : null,
                );
            }
            $t->set_sale_price( $price );
            $t->set_date_on_sale_from( min( $start_ts, time() ) );
            $t->set_date_on_sale_to( $end_ts );
            $t->save();
            if ( $t->get_parent_id() ) {
                $parents[ $t->get_parent_id() ] = true;
            }
        }

        update_post_meta( $sale_id, '_wsb_fs_original_prices', $originals );
        update_post_meta( $sale_id, '_wsb_fs_applied_ids', $done );
        $this->sync_parents( array_keys( $parents ) );

        if ( count( $pending ) > self::BATCH ) {
            wp_schedule_single_event( time() + 15, 'wsb_apply_flash_sale', array( $sale_id ) );
        } else {
            update_post_meta( $sale_id, '_wsb_fs_status', 'active' );
        }
    }

    private function restore_batch( int $sale_id ): void {
        $originals = (array) get_post_meta( $sale_id, '_wsb_fs_original_prices', true );
        $parents   = array();
        $batch     = array_slice( $originals, 0, self::BATCH, true );

        foreach ( $batch as $tid => $prev ) {
            unset( $originals[ $tid ] );
            $t = wc_get_product( $tid );
            if ( ! $t || ! is_array( $prev ) ) {
                continue;
            }
            $t->set_sale_price( $prev['sale_price'] ?? '' );
            $t->set_date_on_sale_from( ! empty( $prev['date_on_sale_from'] ) ? $prev['date_on_sale_from'] : '' );
            $t->set_date_on_sale_to( ! empty( $prev['date_on_sale_to'] ) ? $prev['date_on_sale_to'] : '' );
            $t->save();
            if ( $t->get_parent_id() ) {
                $parents[ $t->get_parent_id() ] = true;
            }
        }

        update_post_meta( $sale_id, '_wsb_fs_original_prices', $originals );
        $this->sync_parents( array_keys( $parents ) );

        if ( $originals ) {
            wp_schedule_single_event( time() + 15, 'wsb_apply_flash_sale', array( $sale_id ) );
        } else {
            update_post_meta( $sale_id, '_wsb_fs_status', get_post_meta( $sale_id, '_wsb_fs_final', true ) ?: 'expired' );
            delete_post_meta( $sale_id, '_wsb_fs_applied_ids' );
        }
    }

    /* ── Helpers ── */

    private function status( $sale_id ): string {
        $post = get_post( $sale_id );
        if ( ! $post || 'wsb_flash_sale' !== $post->post_type ) {
            return '';
        }
        return (string) get_post_meta( $sale_id, '_wsb_fs_status', true ) ?: 'scheduled';
    }

    /**
     * Products whose prices change: simple products, and every variation of
     * a variable product (prices live on the variations).
     *
     * @return int[]
     */
    private function targets( int $sale_id ): array {
        $out = array();
        foreach ( (array) get_post_meta( $sale_id, '_wsb_fs_product_ids', true ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( ! $p ) continue;
            if ( $p->is_type( 'variable' ) ) {
                foreach ( $p->get_children() as $cid ) $out[] = (int) $cid;
            } elseif ( $p->is_type( 'simple' ) ) {
                $out[] = (int) $pid;
            }
        }
        return $out;
    }

    private function sync_parents( array $parent_ids ): void {
        foreach ( $parent_ids as $pid ) {
            WC_Product_Variable::sync( $pid );
            wc_delete_product_transients( $pid );
        }
    }

    /** Is the product already in another live campaign overlapping this period? */
    private function overlaps( int $pid, int $start_ts, int $end_ts ): bool {
        $ids = get_posts( array(
            'post_type' => 'wsb_flash_sale', 'post_status' => 'publish', 'posts_per_page' => 100,
            'fields' => 'ids', 'no_found_rows' => true,
            'meta_query' => array( array( 'key' => '_wsb_fs_status', 'value' => array( 'scheduled', 'applying', 'active', 'restoring' ), 'compare' => 'IN' ) ),
        ) );
        foreach ( $ids as $sid ) {
            if ( ! in_array( $pid, array_map( 'intval', (array) get_post_meta( $sid, '_wsb_fs_product_ids', true ) ), true ) ) continue;
            $s = WSB_Time::to_timestamp( (string) get_post_meta( $sid, '_wsb_fs_start', true ) );
            $e = WSB_Time::to_timestamp( (string) get_post_meta( $sid, '_wsb_fs_end', true ) );
            if ( $s < $end_ts && $e > $start_ts ) return true;
        }
        return false;
    }

    private function schedule_events( int $sale_id ): void {
        $this->unschedule_events( $sale_id );
        $start = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_start', true ) );
        $end   = WSB_Time::to_timestamp( (string) get_post_meta( $sale_id, '_wsb_fs_end', true ) );
        if ( $start > time() ) wp_schedule_single_event( $start, 'wsb_flash_sale_start', array( $sale_id ) );
        if ( $end > time() ) wp_schedule_single_event( $end, 'wsb_flash_sale_end', array( $sale_id ) );
    }

    private function unschedule_events( int $sale_id ): void {
        wp_clear_scheduled_hook( 'wsb_flash_sale_start', array( $sale_id ) );
        wp_clear_scheduled_hook( 'wsb_flash_sale_end', array( $sale_id ) );
    }

    /** @return array|WP_Error ['type' => fixed|percent, 'value' => float] */
    private static function sanitize_rule( $rule ) {
        $type  = ( $rule['type'] ?? '' ) === 'percent' ? 'percent' : 'fixed';
        $value = floatval( $rule['value'] ?? 0 );
        if ( 'percent' === $type && ( $value <= 0 || $value >= 100 ) ) {
            return new WP_Error( 'wsb_invalid_price', __( 'The discount must be between 1 and 99%.', 'wsb-pro' ) );
        }
        if ( 'fixed' === $type && $value <= 0 ) {
            return new WP_Error( 'wsb_invalid_price', __( 'Sale price must be greater than zero.', 'wsb-pro' ) );
        }
        return array( 'type' => $type, 'value' => $value );
    }

    private static function rule_to_meta( array $rule ): string {
        return 'percent' === $rule['type'] ? 'percent:' . $rule['value'] : (string) $rule['value'];
    }

    public static function rule_from_meta( $meta ): array {
        $meta = (string) $meta;
        if ( 0 === strpos( $meta, 'percent:' ) ) {
            return array( 'type' => 'percent', 'value' => floatval( substr( $meta, 8 ) ) );
        }
        return array( 'type' => 'fixed', 'value' => floatval( $meta ) );
    }

    /**
     * Campaign price for one product/variation, or null when it would not be
     * a discount (no regular price, or a fixed price at/above it).
     */
    private static function price_for( WC_Product $t, array $rule, ?float $own_sale = null ): ?string {
        $regular = (float) $t->get_regular_price( 'edit' );
        if ( $regular <= 0 ) return null;
        $price = 'percent' === $rule['type']
            ? round( $regular * ( 1 - $rule['value'] / 100 ), wc_get_price_decimals() )
            : (float) $rule['value'];
        if ( $price <= 0 || $price >= $regular ) return null;
        // Never more expensive than the product's own running sale (the
        // campaign would raise its price). $current is ours on a re-apply,
        // so compare with the price captured before the campaign.
        if ( null !== $own_sale && $own_sale > 0 && $price >= $own_sale ) return null;
        return wc_format_decimal( $price, wc_get_price_decimals(), true );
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
