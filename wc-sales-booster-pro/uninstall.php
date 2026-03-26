<?php
/**
 * Uninstall handler — removes all plugin data.
 *
 * @package WSB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Remove custom tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wsb_analytics" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wsb_waitlist" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wsb_coupon_clips" );

// Remove options.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wsb\_%'" );

// Remove transients.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wsb\_%' OR option_name LIKE '_transient_timeout_wsb\_%'" );

// Remove post meta.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_wsb\_%'" );

// Remove custom post types and their data.
$cpts = array( 'wsb_size_guide', 'wsb_faq_set', 'wsb_aplus_template', 'wsb_flash_sale' );
foreach ( $cpts as $cpt ) {
    $posts = get_posts( array(
        'post_type'      => $cpt,
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids',
    ) );
    foreach ( $posts as $post_id ) {
        wp_delete_post( $post_id, true );
    }
}

// Clear scheduled crons.
$crons = array(
    'wsb_recalculate_best_sellers',
    'wsb_recalculate_satisfaction',
    'wsb_cleanup_analytics',
    'wsb_cleanup_coupon_clips',
    'wsb_cleanup_waitlist',
    'wsb_check_flash_sales',
);
foreach ( $crons as $hook ) {
    wp_clear_scheduled_hook( $hook );
}
