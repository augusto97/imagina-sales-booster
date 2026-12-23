<?php
/**
 * Plugin activator.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Activator {

    /**
     * Schema version. Bump whenever a table definition changes so existing
     * installs pick the change up on the next request instead of only on
     * a fresh activation.
     */
    const DB_VERSION = '3';

    /** Plugin tables, without the WordPress prefix. */
    const TABLES = array( 'wsb_analytics', 'wsb_waitlist', 'wsb_coupon_clips' );

    /**
     * Run activation tasks.
     */
    public static function activate(): void {
        self::create_tables();
        self::create_defaults();
        self::register_cpt();
        self::schedule_crons();

        update_option( 'wsb_version', WSB_VERSION );
        update_option( 'wsb_db_version', self::DB_VERSION );
    }

    /**
     * Run pending schema upgrades on normal requests.
     *
     * Activation hooks only fire once, so a plugin update that changes a table
     * would never reach sites that simply replaced the files. This runs
     * dbDelta again whenever the stored schema version is behind.
     */
    public static function maybe_upgrade(): void {
        // Keep the recorded plugin version in step even when the schema is
        // unchanged, so a file-replacement update does not leave it stale.
        if ( get_option( 'wsb_version' ) !== WSB_VERSION ) {
            $previous = (string) get_option( 'wsb_version' );
            update_option( 'wsb_version', WSB_VERSION );
            // New version: drop cached critical CSS (files, and the old
            // ~30 KB transients earlier versions kept in wp_options).
            if ( class_exists( 'WSB_Asset_Manager' ) ) {
                WSB_Asset_Manager::clear_cache_dir( $previous );
            }
            global $wpdb;
            $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wsb\\_ccss\\_%' OR option_name LIKE '\\_transient\\_timeout\\_wsb\\_ccss\\_%' LIMIT 1000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        }

        $installed = get_option( 'wsb_db_version', '0' );

        if ( version_compare( (string) $installed, self::DB_VERSION, '>=' ) && self::tables_exist() ) {
            return;
        }

        self::create_tables();
        self::schedule_crons();

        update_option( 'wsb_db_version', self::DB_VERSION );
        update_option( 'wsb_version', WSB_VERSION );
    }

    /**
     * Whether every plugin table is present.
     *
     * @return bool
     */
    public static function tables_exist(): bool {
        global $wpdb;

        foreach ( self::TABLES as $suffix ) {
            $table = $wpdb->prefix . $suffix;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
            if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create custom database tables.
     */
    private static function create_tables(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $sql = array();

        // Analytics table.
        $sql[] = "CREATE TABLE {$wpdb->prefix}wsb_analytics (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            module VARCHAR(50) NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            event_type ENUM('impression','click','conversion','direct','visit','order') NOT NULL,
            event_date DATE NOT NULL,
            count INT UNSIGNED DEFAULT 1,
            revenue DECIMAL(16,4) NOT NULL DEFAULT 0,
            UNIQUE KEY uq_module_product_event_date (module, product_id, event_type, event_date),
            KEY idx_event_date (event_date),
            KEY idx_product (product_id)
        ) ENGINE=InnoDB {$charset};";

        // Waitlist table.
        $sql[] = "CREATE TABLE {$wpdb->prefix}wsb_waitlist (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            product_id BIGINT UNSIGNED NOT NULL,
            email VARCHAR(200) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            notified_at DATETIME DEFAULT NULL,
            status ENUM('waiting','notified','purchased') DEFAULT 'waiting',
            UNIQUE KEY uq_product_email (product_id, email),
            KEY idx_product_status (product_id, status)
        ) ENGINE=InnoDB {$charset};";

        // Coupon clips table.
        $sql[] = "CREATE TABLE {$wpdb->prefix}wsb_coupon_clips (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            coupon_id BIGINT UNSIGNED NOT NULL,
            session_id VARCHAR(100) NOT NULL,
            user_id BIGINT UNSIGNED DEFAULT 0,
            clipped_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            used TINYINT(1) DEFAULT 0,
            KEY idx_session (session_id),
            KEY idx_coupon (coupon_id)
        ) ENGINE=InnoDB {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        foreach ( $sql as $query ) {
            dbDelta( $query );
        }
    }

    /**
     * Set default options.
     */
    private static function create_defaults(): void {
        $defaults = array(
            'license_key'       => '',
            'analytics_enabled' => true,
            'analytics_retention_days' => 90,
            'default_position'  => 'auto',
            'lazy_load'         => true,
            'object_cache'      => true,
            'debug_mode'        => false,
        );

        if ( false === get_option( 'wsb_global_settings' ) ) {
            add_option( 'wsb_global_settings', wp_json_encode( $defaults ), '', 'yes' );
        }
    }

    /**
     * Register custom post types (needed for rewrite rules flush).
     */
    private static function register_cpt(): void {
        $cpts = array(
            'wsb_size_guide'     => __( 'Size Guide', 'wsb-pro' ),
            'wsb_faq_set'        => __( 'FAQ Set', 'wsb-pro' ),
            'wsb_aplus_template' => __( 'A+ Template', 'wsb-pro' ),
            'wsb_flash_sale'     => __( 'Flash Sale', 'wsb-pro' ),
        );

        foreach ( $cpts as $slug => $label ) {
            if ( ! post_type_exists( $slug ) ) {
                register_post_type( $slug, array(
                    'labels'       => array( 'name' => $label ),
                    'public'       => false,
                    'show_ui'      => false,
                    'supports'     => array( 'title', 'editor' ),
                    'show_in_rest' => false,
                ) );
            }
        }
    }

    /** Cron hook => recurrence. */
    const CRONS = array(
        'wsb_recalculate_best_sellers' => 'six_hours',
        'wsb_recalculate_satisfaction' => 'six_hours',
        'wsb_cleanup_analytics'        => 'weekly',
        'wsb_cleanup_coupon_clips'     => 'daily',
        'wsb_cleanup_waitlist'         => 'monthly',
        'wsb_check_flash_sales'        => 'hourly',
    );

    /**
     * Custom cron intervals this plugin adds to WordPress.
     *
     * @return array
     */
    public static function custom_schedules(): array {
        return array(
            'six_hours' => array(
                'interval' => 6 * HOUR_IN_SECONDS,
                'display'  => __( 'Every Six Hours', 'wsb-pro' ),
            ),
            'monthly'   => array(
                'interval' => 30 * DAY_IN_SECONDS,
                'display'  => __( 'Monthly', 'wsb-pro' ),
            ),
        );
    }

    /**
     * Schedule cron jobs.
     *
     * The custom intervals are registered here as well as in the loader.
     * Activation runs after plugins_loaded has already fired for the request,
     * so the loader's cron_schedules filter is not attached yet — without this,
     * wp_schedule_event() silently rejected every "six_hours" job and the best
     * seller and satisfaction figures were never recalculated.
     */
    private static function schedule_crons(): void {
        $add_schedules = static function ( $schedules ) {
            return array_merge( is_array( $schedules ) ? $schedules : array(), self::custom_schedules() );
        };
        add_filter( 'cron_schedules', $add_schedules ); // phpcs:ignore WordPress.WP.CronInterval

        foreach ( self::CRONS as $hook => $recurrence ) {
            if ( ! wp_next_scheduled( $hook ) ) {
                wp_schedule_event( time(), $recurrence, $hook );
            }
        }

        remove_filter( 'cron_schedules', $add_schedules );
    }

    /**
     * Re-schedule any cron job that is missing.
     *
     * Runs on normal requests so installs created before this fix — where
     * "six_hours" jobs failed to schedule — repair themselves.
     */
    public static function verify_crons(): void {
        foreach ( self::CRONS as $hook => $recurrence ) {
            if ( ! wp_next_scheduled( $hook ) ) {
                wp_schedule_event( time(), $recurrence, $hook );
            }
        }
    }
}
