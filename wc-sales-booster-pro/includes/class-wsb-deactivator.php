<?php
/**
 * Plugin deactivator.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Deactivator {

    /**
     * Run deactivation tasks.
     */
    public static function deactivate(): void {
        // Prices lowered by a running flash sale go back to normal.
        require_once WSB_PLUGIN_DIR . 'includes/core/class-wsb-time.php';
        require_once WSB_PLUGIN_DIR . 'includes/modules/flash-sale-scheduler/class-module.php';
        ( new WSB_Module_Flash_Sale_Scheduler() )->pause_all();

        // Unschedule all cron jobs.
        $crons = array(
            'wsb_recalculate_best_sellers',
            'wsb_recalculate_satisfaction',
            'wsb_cleanup_analytics',
            'wsb_cleanup_coupon_clips',
            'wsb_cleanup_waitlist',
            'wsb_check_flash_sales',
        );

        foreach ( $crons as $hook ) {
            $timestamp = wp_next_scheduled( $hook );
            if ( $timestamp ) {
                wp_unschedule_event( $timestamp, $hook );
            }
        }

        flush_rewrite_rules();
    }
}
