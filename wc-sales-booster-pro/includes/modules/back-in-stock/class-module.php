<?php
/**
 * Back in Stock Module
 *
 * Email notification form that appears when a product is out of stock.
 * Subscribers are saved to the wsb_waitlist table and notified when stock returns.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Back_In_Stock {

    const MODULE_ID = 'back_in_stock';

    public function render( $product, array $config ): void {
        if ( $product->is_in_stock() ) {
            return;
        }

        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'heading'             => __( 'Out of Stock', 'wsb-pro' ),
            'description'         => __( 'Enter your email to be notified when this product becomes available.', 'wsb-pro' ),
            'email_placeholder'   => __( 'your@email.com', 'wsb-pro' ),
            'button_text'         => __( 'Notify Me', 'wsb-pro' ),
            'success_message'     => __( "We'll email you when this product is back in stock!", 'wsb-pro' ),
            'error_message'       => __( 'An error occurred. Please try again.', 'wsb-pro' ),
            'already_message'     => __( 'You are already on the waitlist for this product.', 'wsb-pro' ),
            'show_waitlist_count' => false,
            'waitlist_text'       => __( '{count} people waiting', 'wsb-pro' ),
            'show_icon'           => true,
            'icon'                => 'bell',
            'layout'              => 'inline',
            // Email notification settings.
            'email_subject'       => __( '🔔 {product_name} is back in stock!', 'wsb-pro' ),
            'email_heading'       => __( 'Good news!', 'wsb-pro' ),
            'email_body'          => __( 'The product you were waiting for is back in stock. Don\'t miss it this time!', 'wsb-pro' ),
            'email_button_text'   => __( 'Buy Now', 'wsb-pro' ),
            'email_footer'        => __( 'You received this email because you subscribed to a back-in-stock notification.', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'          => 'card',
            'bg_color'       => '#FEF3C7',
            'border_color'   => '#F59E0B',
            'text_color'     => '#92400E',
            'button_bg'      => '#F59E0B',
            'button_text'    => '#FFFFFF',
            'button_hover'   => '#D97706',
            'input_bg'       => '#FFFFFF',
            'input_border'   => '#D1D5DB',
            'border_radius'  => '8',
            'button_radius'  => '6',
        ) );

        $product_id = $product->get_id();
        $style      = sanitize_html_class( $d['style'] );

        $icons = array(
            'bell'  => '🔔', 'email' => '📧', 'alert' => '⚠️',
            'clock' => '⏰', 'star'  => '⭐',
        );
        $icon = $s['show_icon'] ? ( $icons[ $s['icon'] ] ?? '🔔' ) : '';

        // Waitlist count.
        $waitlist_html = '';
        if ( $s['show_waitlist_count'] ) {
            global $wpdb;
            $table = $wpdb->prefix . 'wsb_waitlist';
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = 'waiting' LIMIT 1",
                    $product_id
                )
            );
            if ( $count > 0 ) {
                $waitlist_html = '<span class="wsb-bis__waitlist">' . esc_html( str_replace( '{count}', $count, $s['waitlist_text'] ) ) . '</span>';
            }
        }

        // CSS vars.
        $css = sprintf(
            '--wsb-bis-bg:%s;--wsb-bis-border:%s;--wsb-bis-text:%s;--wsb-bis-btn-bg:%s;--wsb-bis-btn-text:%s;--wsb-bis-btn-hover:%s;--wsb-bis-input-bg:%s;--wsb-bis-input-border:%s;--wsb-bis-radius:%spx;--wsb-bis-btn-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['button_bg'] ),
            esc_attr( $d['button_text'] ),
            esc_attr( $d['button_hover'] ),
            esc_attr( $d['input_bg'] ),
            esc_attr( $d['input_border'] ),
            (int) $d['border_radius'],
            (int) $d['button_radius']
        );

        $layout = in_array( $s['layout'], array( 'inline', 'stacked' ), true ) ? $s['layout'] : 'inline';
        $classes = array( 'wsb-bis', 'wsb-bis--' . $style, 'wsb-bis--' . $layout );

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="back_in_stock"
             data-wsb-bis-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-bis-success="<?php echo esc_attr( $s['success_message'] ); ?>"
             data-wsb-bis-error="<?php echo esc_attr( $s['error_message'] ); ?>"
             data-wsb-bis-already="<?php echo esc_attr( $s['already_message'] ); ?>"
             style="<?php echo $css; ?>">

            <div class="wsb-bis__header">
                <?php if ( $icon ) : ?>
                    <span class="wsb-bis__icon"><?php echo $icon; ?></span>
                <?php endif; ?>
                <div class="wsb-bis__titles">
                    <h4 class="wsb-bis__heading"><?php echo esc_html( $s['heading'] ); ?></h4>
                    <p class="wsb-bis__desc"><?php echo esc_html( $s['description'] ); ?></p>
                </div>
            </div>

            <form class="wsb-bis__form" data-wsb-bis-form>
                <?php wp_nonce_field( 'wsb_bis_subscribe', 'wsb_bis_nonce' ); ?>

                <input type="email"
                       id="wsb-bis-email-<?php echo esc_attr( $product_id ); ?>"
                       class="wsb-bis__input"
                       name="wsb_bis_email"
                       placeholder="<?php echo esc_attr( $s['email_placeholder'] ); ?>"
                       required
                       aria-label="<?php esc_attr_e( 'Email address', 'wsb-pro' ); ?>"
                       data-wsb-bis-email>

                <button type="submit" class="wsb-bis__btn" data-wsb-bis-submit>
                    <?php echo esc_html( $s['button_text'] ); ?>
                </button>
            </form>

            <?php echo $waitlist_html; // phpcs:ignore ?>

            <div class="wsb-bis__msg" data-wsb-bis-message aria-live="polite" style="display:none;"></div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        global $wpdb;
        $table = $wpdb->prefix . 'wsb_waitlist';
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = 'waiting' LIMIT 1",
                $product->get_id()
            )
        );
        return array( 'subscriber_count' => $count );
    }

    public function is_critical() {
        return true;
    }

    /* ─────────────────────────────────────────────────────────
       Subscription handling
       ───────────────────────────────────────────────────────── */

    /**
     * Register the subscribe endpoint and stock-change watchers.
     *
     * Called from the loader so it works even when the module class
     * has not been instantiated for rendering.
     */
    public static function register_hooks(): void {
        add_action( 'wp_ajax_wsb_bis_subscribe', array( __CLASS__, 'ajax_subscribe' ) );
        add_action( 'wp_ajax_nopriv_wsb_bis_subscribe', array( __CLASS__, 'ajax_subscribe' ) );

        // Watch for stock coming back.
        add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'maybe_queue_notifications' ) );
        add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'maybe_queue_notifications' ) );
        add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'on_stock_status_change' ), 10, 3 );

        // Cron worker that actually sends the emails.
        add_action( 'wsb_send_stock_notifications', array( __CLASS__, 'send_notifications' ) );
    }

    /**
     * AJAX: add an email to the waitlist.
     */
    public static function ajax_subscribe(): void {
        check_ajax_referer( 'wsb_bis_subscribe', 'nonce' );

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

        if ( ! $product_id || ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'wsb-pro' ) ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'wsb-pro' ) ) );
        }

        // Basic flood protection: max 5 stored subscriptions per IP per hour.
        // The counter is only incremented on a real insert below, so a visitor
        // re-submitting an address they already registered does not burn quota.
        $ip_key = 'wsb_bis_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
        $hits   = (int) get_transient( $ip_key );
        if ( $hits >= 5 ) {
            wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again later.', 'wsb-pro' ) ) );
        }

        global $wpdb;
        $table = $wpdb->prefix . 'wsb_waitlist';

        $existing = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT status FROM {$table} WHERE product_id = %d AND email = %s LIMIT 1",
                $product_id,
                $email
            )
        );

        if ( 'waiting' === $existing ) {
            wp_send_json_error( array(
                'code'    => 'already_subscribed',
                'message' => __( 'You are already on the waitlist for this product.', 'wsb-pro' ),
            ) );
        }

        $saved = WSB_DB::add_to_waitlist( $product_id, $email );

        if ( ! $saved ) {
            wp_send_json_error( array( 'message' => __( 'Could not save your subscription. Please try again.', 'wsb-pro' ) ) );
        }

        set_transient( $ip_key, $hits + 1, HOUR_IN_SECONDS );

        wp_send_json_success( array( 'message' => __( 'Subscribed!', 'wsb-pro' ) ) );
    }

    /**
     * Stock quantity changed — queue notifications if the product is back.
     *
     * @param WC_Product $product Product object.
     */
    public static function maybe_queue_notifications( $product ): void {
        if ( ! $product instanceof WC_Product ) {
            return;
        }
        if ( ! $product->is_in_stock() ) {
            return;
        }
        self::queue( $product->get_id() );

        // Variations notify against their parent too.
        $parent_id = $product->get_parent_id();
        if ( $parent_id ) {
            self::queue( $parent_id );
        }
    }

    /**
     * Stock status changed via the status setter.
     *
     * @param int    $product_id Product ID.
     * @param string $status     New stock status.
     * @param mixed  $product    Product object (unused).
     */
    public static function on_stock_status_change( $product_id, $status, $product = null ): void {
        if ( 'instock' !== $status ) {
            return;
        }
        self::queue( (int) $product_id );
    }

    /**
     * Schedule the notification worker for a product.
     *
     * Debounced: a product already queued is not queued twice.
     *
     * @param int $product_id Product ID.
     */
    private static function queue( int $product_id ): void {
        if ( ! $product_id ) {
            return;
        }

        // Only queue products somebody is actually waiting for. Every product
        // save touches this hook, so without the check the queue fills with
        // products that have no subscribers and the worker burns a cron cycle
        // on each one before reaching a real notification.
        if ( ! self::has_subscribers( $product_id ) ) {
            return;
        }

        $queue = get_option( 'wsb_bis_queue', array() );
        if ( ! is_array( $queue ) ) {
            $queue = array();
        }
        if ( in_array( $product_id, $queue, true ) ) {
            return;
        }

        $queue[] = $product_id;
        update_option( 'wsb_bis_queue', array_slice( $queue, -200 ), false );

        if ( ! wp_next_scheduled( 'wsb_send_stock_notifications' ) ) {
            wp_schedule_single_event( time() + 60, 'wsb_send_stock_notifications' );
        }
    }

    /**
     * Whether a product has anyone on its waitlist.
     *
     * @param int $product_id Product ID.
     * @return bool
     */
    private static function has_subscribers( int $product_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . 'wsb_waitlist';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
        return (bool) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT 1 FROM {$table} WHERE product_id = %d AND status = 'waiting' LIMIT 1",
                $product_id
            )
        );
    }

    /**
     * Cron worker: email waitlist subscribers for queued products.
     *
     * Processes one product per run (batched at 50 emails) and
     * re-schedules itself while work remains, so a large waitlist
     * never blocks a single request.
     */
    public static function send_notifications(): void {
        $queue = get_option( 'wsb_bis_queue', array() );
        if ( empty( $queue ) || ! is_array( $queue ) ) {
            return;
        }

        $settings = null;
        $sent     = 0;

        // Send up to 50 emails per run, but keep draining products that turn
        // out to have nothing to send (restocked with no subscribers, deleted,
        // or back out of stock) instead of spending a whole cron cycle on each.
        while ( ! empty( $queue ) && $sent < 50 ) {
            $product_id = (int) array_shift( $queue );
            update_option( 'wsb_bis_queue', $queue, false );

            $product = wc_get_product( $product_id );
            if ( ! $product || ! $product->is_in_stock() ) {
                continue;
            }

            $subscribers = array_slice( WSB_DB::get_waitlist( $product_id, 'waiting' ), 0, 50 - $sent );
            if ( empty( $subscribers ) ) {
                continue;
            }

            if ( null === $settings ) {
                $settings = self::get_email_settings();
            }

            foreach ( $subscribers as $row ) {
                if ( self::send_email( $row['email'], $product, $settings ) ) {
                    self::mark_notified( (int) $row['id'] );
                }
                $sent++;
            }

            // Still people waiting on this product? Finish it next run.
            if ( self::has_subscribers( $product_id ) ) {
                array_unshift( $queue, $product_id );
                update_option( 'wsb_bis_queue', $queue, false );
                break;
            }
        }

        self::reschedule_if_pending( $queue );
    }

    /**
     * Re-schedule the worker while items remain.
     *
     * @param array $queue Remaining queue.
     */
    private static function reschedule_if_pending( array $queue ): void {
        if ( ! empty( $queue ) && ! wp_next_scheduled( 'wsb_send_stock_notifications' ) ) {
            wp_schedule_single_event( time() + 120, 'wsb_send_stock_notifications' );
        }
    }

    /**
     * Mark a waitlist row as notified.
     *
     * @param int $row_id Waitlist row ID.
     */
    private static function mark_notified( int $row_id ): void {
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'wsb_waitlist',
            array( 'status' => 'notified', 'notified_at' => current_time( 'mysql' ) ),
            array( 'id' => $row_id ),
            array( '%s', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Read the admin-configured email copy from module settings.
     *
     * @return array
     */
    private static function get_email_settings(): array {
        $config   = json_decode( get_option( 'wsb_module_back_in_stock', '{}' ), true );
        $settings = is_array( $config ) && isset( $config['settings'] ) ? $config['settings'] : array();

        return wp_parse_args( $settings, array(
            'email_subject'     => __( '🔔 {product_name} is back in stock!', 'wsb-pro' ),
            'email_heading'     => __( 'Good news!', 'wsb-pro' ),
            'email_body'        => __( 'The product you were waiting for is back in stock. Don\'t miss it this time!', 'wsb-pro' ),
            'email_button_text' => __( 'Buy Now', 'wsb-pro' ),
            'email_footer'      => __( 'You received this email because you subscribed to a back-in-stock notification.', 'wsb-pro' ),
        ) );
    }

    /**
     * Send one back-in-stock email.
     *
     * @param string     $email    Recipient.
     * @param WC_Product $product  Product.
     * @param array      $settings Email copy.
     * @return bool
     */
    private static function send_email( string $email, $product, array $settings ): bool {
        $name    = $product->get_name();
        $url     = $product->get_permalink();
        $subject = str_replace( '{product_name}', $name, $settings['email_subject'] );

        $image_id  = $product->get_image_id();
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';

        ob_start();
        ?>
        <div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#111827;">
            <h1 style="font-size:22px;margin:0 0 12px;"><?php echo esc_html( $settings['email_heading'] ); ?></h1>
            <p style="font-size:15px;line-height:1.6;color:#374151;margin:0 0 20px;">
                <?php echo esc_html( $settings['email_body'] ); ?>
            </p>
            <div style="border:1px solid #E5E7EB;border-radius:12px;padding:16px;margin-bottom:20px;">
                <?php if ( $image_url ) : ?>
                    <img src="<?php echo esc_url( $image_url ); ?>" alt="" width="120"
                         style="max-width:120px;height:auto;border-radius:8px;display:block;margin-bottom:12px;" />
                <?php endif; ?>
                <div style="font-size:16px;font-weight:600;margin-bottom:6px;"><?php echo esc_html( $name ); ?></div>
                <div style="font-size:15px;color:#374151;"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
            </div>
            <p style="margin:0 0 24px;">
                <a href="<?php echo esc_url( $url ); ?>"
                   style="display:inline-block;background:#F59E0B;color:#fff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:600;font-size:15px;">
                    <?php echo esc_html( $settings['email_button_text'] ); ?>
                </a>
            </p>
            <p style="font-size:12px;color:#9CA3AF;line-height:1.5;margin:0;border-top:1px solid #E5E7EB;padding-top:16px;">
                <?php echo esc_html( $settings['email_footer'] ); ?>
            </p>
        </div>
        <?php
        $body = ob_get_clean();

        return wp_mail(
            $email,
            $subject,
            $body,
            array( 'Content-Type: text/html; charset=UTF-8' )
        );
    }
}
