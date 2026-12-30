<?php
/**
 * Uninstall handler — removes all plugin data.
 *
 * @package WSB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove every trace of the plugin from the current site.
 */
function wsb_uninstall_site(): void {
	global $wpdb;

	// Custom tables.
	foreach ( array( 'wsb_analytics', 'wsb_waitlist', 'wsb_coupon_clips' ) as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$wpdb->query( "DROP TABLE IF EXISTS `{$wpdb->prefix}{$table}`" );
	}

	// Options. Scoped to the exact keys this plugin creates, so an option
	// belonging to another plugin that happens to share the prefix survives.
	foreach ( array( 'wsb_version', 'wsb_db_version', 'wsb_global_settings', 'wsb_bis_queue' ) as $option ) {
		delete_option( $option );
	}

	// Per-module configuration (wsb_module_*).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$module_options = $wpdb->get_col(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'wsb\_module\_%'"
	);
	foreach ( (array) $module_options as $option ) {
		delete_option( $option );
	}

	// Transients.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '\_transient\_wsb\_%'
		    OR option_name LIKE '\_transient\_timeout\_wsb\_%'"
	);

	// Post meta.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_wsb\_%'" );

	// Term meta (size guide category assignments) — previously left behind.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '\_wsb\_%'" );

	// Order lines (module whose button added the product).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DELETE FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = '_wsb_source'" );

	// Order meta on HPOS stores (conversion-attribution marker).
	$orders_meta = $wpdb->prefix . 'wc_orders_meta';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $orders_meta ) ) === $orders_meta ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$orders_meta} WHERE meta_key LIKE '\_wsb\_%'" );
	}

	// Custom post types, deleted in batches so a large install cannot exhaust
	// memory on a single unbounded query.
	$cpts = array( 'wsb_size_guide', 'wsb_faq_set', 'wsb_aplus_template', 'wsb_flash_sale' );
	foreach ( $cpts as $cpt ) {
		do {
			$posts = get_posts( array(
				'post_type'      => $cpt,
				'posts_per_page' => 100,
				'post_status'    => 'any',
				'fields'         => 'ids',
			) );
			foreach ( $posts as $post_id ) {
				wp_delete_post( $post_id, true );
			}
		} while ( count( $posts ) === 100 );
	}

	// Scheduled events.
	$crons = array(
		'wsb_recalculate_best_sellers',
		'wsb_recalculate_satisfaction',
		'wsb_cleanup_analytics',
		'wsb_cleanup_coupon_clips',
		'wsb_cleanup_waitlist',
		'wsb_check_flash_sales',
		'wsb_send_stock_notifications',
		'wsb_apply_flash_sale',
		'wsb_flash_sale_start',
		'wsb_flash_sale_end',
	);
	foreach ( $crons as $hook ) {
		wp_unschedule_hook( $hook ); // whatever its arguments
	}
}

// Multisite: clean every site, not only the one running the uninstall.
if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		wsb_uninstall_site();
		restore_current_blog();
	}
} else {
	wsb_uninstall_site();
}

// Cached files (critical CSS).
$wsb_up = wp_upload_dir( null, false );
if ( empty( $wsb_up['error'] ) ) {
	$wsb_dir = trailingslashit( $wsb_up['basedir'] ) . 'wsb-cache';
	if ( is_dir( $wsb_dir ) ) {
		foreach ( (array) glob( $wsb_dir . '/*' ) as $wsb_file ) {
			@unlink( $wsb_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		@rmdir( $wsb_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

