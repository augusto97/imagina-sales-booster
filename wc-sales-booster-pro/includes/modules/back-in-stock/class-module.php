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
        if ( ! $product instanceof WC_Product ) return;

        // Which items can be waited for: the product itself when it is out
        // of stock, or (variable product) its out-of-stock variations.
        $is_variable = $product->is_type( 'variable' );
        $waitable    = array();
        if ( $is_variable ) {
            foreach ( $product->get_children() as $vid ) {
                $v = wc_get_product( $vid );
                if ( $v && 'outofstock' === $v->get_stock_status() && $v->variation_is_visible() ) {
                    $waitable[] = (int) $vid;
                }
            }
            if ( ! $waitable ) return;
        } elseif ( 'outofstock' !== $product->get_stock_status() ) {
            return;
        }

        $s = wp_parse_args( $config['settings'] ?? array(), self::defaults() );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'          => 'card',
            'bg_color'       => '#FFFFFF',
            'border_color'   => '#E5E7EB',
            'text_color'     => '#111827',
            'button_bg'      => WSB_UI::accent(),
            'button_text'    => WSB_UI::on_accent(),
            'button_hover'   => WSB_UI::accent(),
            'input_bg'       => '#FFFFFF',
            'input_border'   => '#8A909C',
            'border_radius'  => WSB_UI::radius(),
            'button_radius'  => (int) round( WSB_UI::radius() * .6 ),
        ) );

        $product_id = $product->get_id();
        $style      = sanitize_html_class( $d['style'] ) ?: 'card';
        $icon       = ! empty( $s['show_icon'] ) ? ( WSB_UI::icon( (string) $s['icon'], '', 22 ) ?: WSB_UI::icon( 'bell', '', 22 ) ) : '';

        // Waitlist count (real subscribers; hidden when nobody is waiting).
        $waitlist_html = '';
        if ( ! empty( $s['show_waitlist_count'] ) && ! $is_variable ) {
            $count = self::waiting_count( $product_id );
            if ( $count > 0 ) {
                $waitlist_html = '<span class="wsb-bis__waitlist">' . esc_html( str_replace( '{count}', number_format_i18n( $count ), $s['waitlist_text'] ) ) . '</span>';
            }
        }

        // The outlined and banner styles need a colour that is seen: the
        // button's, while the border is still the neutral one.
        $edge = 0 === strcasecmp( (string) $d['border_color'], '#E5E7EB' ) ? $d['button_bg'] : $d['border_color'];
        $css  = WSB_UI::vars( 'wsb-bis', array(
            'bg' => $d['bg_color'], 'border' => $d['border_color'], 'edge' => $edge, 'text' => $d['text_color'], 'btn-bg' => $d['button_bg'], 'btn-text' => $d['button_text'],
            'btn-hover' => $d['button_hover'], 'input-bg' => $d['input_bg'], 'input-border' => $d['input_border'],
        ) ) . sprintf( '--wsb-bis-radius:%dpx;--wsb-bis-btn-radius:%dpx;', (int) $d['border_radius'], (int) $d['button_radius'] );

        $layout  = in_array( $s['layout'], array( 'inline', 'stacked' ), true ) ? $s['layout'] : 'inline';
        $classes = array( 'wsb-bis', 'wsb-bis--' . $style, 'wsb-bis--' . $layout );

        // Logged-in shoppers: their email, and a nonce (pages for logged-in
        // users are not page-cached, so it never goes stale).
        $user  = wp_get_current_user();
        $email = $user && $user->exists() ? $user->user_email : '';
        $input = 'wsb-bis-email-' . $product_id;
        $links = array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) );
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="back_in_stock"
             data-wsb-bis-product="<?php echo esc_attr( $product_id ); ?>"
             <?php if ( $is_variable ) : ?>data-wsb-bis-variations="<?php echo esc_attr( wp_json_encode( $waitable ) ); ?>" hidden<?php endif; ?>
             <?php if ( $s['hide_cart'] ) echo 'data-wsb-bis-hide-cart="1"'; ?>
             data-wsb-bis-success="<?php echo esc_attr( $s['success_message'] ); ?>"
             data-wsb-bis-error="<?php echo esc_attr( $s['error_message'] ); ?>"
             data-wsb-bis-already="<?php echo esc_attr( $s['already_message'] ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <div class="wsb-bis__header">
                <?php if ( $icon ) : ?>
                    <span class="wsb-bis__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
                <?php endif; ?>
                <div class="wsb-bis__titles">
                    <p class="wsb-bis__heading"><?php echo esc_html( $s['heading'] ); ?><?php if ( $is_variable && $s['show_variation'] ) : ?><span class="wsb-bis__variation" data-wsb-bis-variation hidden></span><?php endif; ?></p>
                    <?php if ( '' !== $s['description'] ) : ?><p class="wsb-bis__desc"><?php echo esc_html( $s['description'] ); ?></p><?php endif; ?>
                </div>
            </div>

            <form class="wsb-bis__form" data-wsb-bis-form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                <input type="hidden" name="action" value="wsb_bis_subscribe">
                <input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>" data-wsb-bis-target>
                <?php if ( $email ) : ?>
                    <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'wsb_bis_subscribe' ) ); ?>">
                <?php endif; ?>
                <label class="screen-reader-text" for="<?php echo esc_attr( $input ); ?>"><?php esc_html_e( 'Email address', 'wsb-pro' ); ?></label>
                <input type="email"
                       id="<?php echo esc_attr( $input ); ?>"
                       class="wsb-bis__input"
                       aria-describedby="<?php echo esc_attr( $input ); ?>-msg"
                       name="email"
                       value="<?php echo esc_attr( $email ); ?>"
                       placeholder="<?php echo esc_attr( $s['email_placeholder'] ); ?>"
                       autocomplete="email"
                       required
                       data-wsb-bis-email>
                <?php // Honeypot: real people never fill it. ?>
                <input type="text" name="wsb_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="wsb-bis__hp">

                <button type="submit" class="wsb-bis__btn" data-wsb-bis-submit><span><?php echo esc_html( $s['button_text'] ); ?></span></button>

                <?php if ( $s['show_consent'] && '' !== trim( (string) $s['consent_text'] ) ) : ?>
                <label class="wsb-bis__consent"><input type="checkbox" name="wsb_consent" value="1" required> <span><?php echo wp_kses( $s['consent_text'], $links ); ?></span></label>
                <?php endif; ?>
            </form>

            <div class="wsb-bis__msg" id="<?php echo esc_attr( $input ); ?>-msg" data-wsb-bis-message role="status"></div>
            <?php // Drawn here, copied by the script next to the answer. ?>
            <template data-wsb-bis-icons><?php echo WSB_UI::icon( 'check-circle', 'is-success', 20 ) . WSB_UI::icon( 'alert', 'is-error', 18 ) . WSB_UI::icon( 'info', 'is-info', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></template>

            <?php if ( '' !== trim( (string) $s['privacy_text'] ) ) : ?>
                <p class="wsb-bis__privacy"><?php echo wp_kses( $s['privacy_text'], $links ); ?></p>
            <?php endif; ?>

            <?php echo $waitlist_html; // phpcs:ignore -- escaped above. ?>
        </div>
        <?php
    }

    /** Something to wait for: out of stock, or an out-of-stock variation. */
    public function has_content( $product, array $config ): bool {
        if ( ! $product->is_type( 'variable' ) ) return 'outofstock' === $product->get_stock_status();
        foreach ( $product->get_children() as $vid ) {
            $v = wc_get_product( $vid );
            if ( $v && 'outofstock' === $v->get_stock_status() ) return true;
        }
        return false;
    }

    public static function defaults(): array {
        $privacy = get_privacy_policy_url();
        return array(
            'heading'             => __( 'Out of Stock', 'wsb-pro' ),
            'description'         => __( 'Enter your email to be notified when this product becomes available.', 'wsb-pro' ),
            'email_placeholder'   => __( 'your@email.com', 'wsb-pro' ),
            'button_text'         => __( 'Notify Me', 'wsb-pro' ),
            'success_message'     => __( "We'll email you when this product is back in stock!", 'wsb-pro' ),
            'error_message'       => __( 'An error occurred. Please try again.', 'wsb-pro' ),
            'already_message'     => __( 'You are already on the waitlist for this product.', 'wsb-pro' ),
            'privacy_text'        => $privacy
                /* translators: %s: privacy policy URL */
                ? sprintf( __( 'We will only use your email for this notification. <a href="%s">Privacy policy</a>', 'wsb-pro' ), esc_url( $privacy ) )
                : __( 'We will only use your email for this notification.', 'wsb-pro' ),
            'show_waitlist_count' => false,
            'waitlist_text'       => __( '{count} people waiting', 'wsb-pro' ),
            'show_icon'           => true,
            'icon'                => 'bell',
            'layout'              => 'inline',
            'show_variation'      => true,
            'hide_cart'           => true,
            'show_consent'        => false,
            'consent_text'        => __( 'I agree to receive an email when this product is available.', 'wsb-pro' ),
            'email_subject'       => __( '{product_name} is back in stock!', 'wsb-pro' ),
            'email_heading'       => __( 'Good news!', 'wsb-pro' ),
            'email_body'          => __( 'The product you were waiting for is back in stock.', 'wsb-pro' ),
            'email_button_text'   => __( 'Buy Now', 'wsb-pro' ),
            'email_footer'        => __( 'You received this one-time email because you asked to be notified when this product was available again.', 'wsb-pro' ),
        );
    }

    private static function waiting_count( int $product_id ): int {
        global $wpdb;
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}wsb_waitlist WHERE product_id = %d AND status = 'waiting'",
                $product_id
            )
        );
    }

    public function get_ajax_data( $product ) {
        return array( 'subscriber_count' => self::waiting_count( $product->get_id() ) );
    }

    public function is_critical() {
        return true;
    }

    /* ─────────────────────────────────────────────────────────
       Subscription handling
       ───────────────────────────────────────────────────────── */

    /**
     * Register the subscribe endpoint, stock-change watchers, purchase
     * tracking, privacy tools and the admin list.
     *
     * Called from the loader so it works even when the module class
     * has not been instantiated for rendering.
     */
    public static function register_hooks(): void {
        add_action( 'wp_ajax_wsb_bis_subscribe', array( __CLASS__, 'ajax_subscribe' ) );
        add_action( 'wp_ajax_nopriv_wsb_bis_subscribe', array( __CLASS__, 'ajax_subscribe' ) );

        // Watch for stock coming back (products and variations).
        add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'maybe_queue_notifications' ) );
        add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'maybe_queue_notifications' ) );
        add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'on_stock_status_change' ), 10, 3 );
        add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'on_stock_status_change' ), 10, 3 );

        // Cron worker that actually sends the emails.
        add_action( 'wsb_send_stock_notifications', array( __CLASS__, 'send_notifications' ) );

        // A notified subscriber who then buys the product counts as "purchased".
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'mark_purchased' ) );
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'mark_purchased' ) );

        // Personal data export / erasure (Tools → Export/Erase Personal Data).
        add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );

        add_action( 'rest_api_init', array( __CLASS__, 'register_rest' ) );
    }

    /**
     * AJAX: add an email to the waitlist.
     *
     * Logged-out shoppers are not asked for a nonce: their pages are often
     * served from a page cache, where a nonce goes stale and every signup
     * would fail. A honeypot and a per-IP limit stop bots instead; the
     * request can only add an address to a waitlist.
     */
    public static function ajax_subscribe(): void {
        if ( is_user_logged_in() && ! check_ajax_referer( 'wsb_bis_subscribe', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ) );
        }
        if ( ! empty( $_POST['wsb_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            wp_send_json_success( array( 'message' => '' ) ); // bot: pretend it worked
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
        $email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

        if ( ! $product_id || ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'wsb-pro' ) ) );
        }

        // Only an existing, published product (or variation) that is out of stock.
        $product = wc_get_product( $product_id );
        $parent  = $product && $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
        if ( ! $product || ! $parent || 'publish' !== $parent->get_status() || $product->is_type( 'variable' ) ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'wsb-pro' ) ) );
        }
        if ( 'outofstock' !== $product->get_stock_status() ) {
            wp_send_json_error( array( 'code' => 'in_stock', 'message' => __( 'Good news: this product is available now.', 'wsb-pro' ) ) );
        }

        // Basic flood protection: max 5 stored subscriptions per IP per hour.
        // The counter is only incremented on a real insert below, so a visitor
        // re-submitting an address they already registered does not burn quota.
        $ip_key = 'wsb_bis_' . md5( WSB_Ajax_Handler::client_ip() ); // real visitor IP behind Cloudflare too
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
        // "In stock" only: on backorder is not what the shopper waited for.
        if ( 'instock' !== $product->get_stock_status() ) {
            return;
        }
        self::queue( $product->get_id() );

        // Subscriptions made on the parent (older versions) follow any
        // variation coming back.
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
        $p = $product instanceof WC_Product ? $product : wc_get_product( $product_id );
        if ( $p && $p->get_parent_id() ) {
            self::queue( (int) $p->get_parent_id() );
        }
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
            if ( ! $product || ( ! $product->is_type( 'variable' ) && 'instock' !== $product->get_stock_status() ) || ( $product->is_type( 'variable' ) && ! $product->is_in_stock() ) ) {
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
        $config   = json_decode( (string) get_option( 'wsb_module_back_in_stock', '{}' ), true );
        $settings = is_array( $config ) && isset( $config['settings'] ) && is_array( $config['settings'] ) ? $config['settings'] : array();
        return wp_parse_args( $settings, self::defaults() );
    }

    /**
     * Send one back-in-stock email, through WooCommerce's mailer: the
     * store's "From" name/address and its email template (header, colours,
     * footer) — not WordPress's default wordpress@ sender.
     *
     * @param string     $email    Recipient.
     * @param WC_Product $product  Product (or variation).
     * @param array      $settings Email copy.
     * @return bool
     */
    public static function send_email( string $email, $product, array $settings ): bool {
        $name    = wp_strip_all_tags( $product->get_name() );
        $url     = $product->get_permalink(); // a variation's link preselects it
        $subject = str_replace( '{product_name}', $name, (string) $settings['email_subject'] );
        $heading = str_replace( '{product_name}', $name, (string) $settings['email_heading'] );

        $image_id  = $product->get_image_id();
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';

        ob_start();
        ?>
        <p><?php echo esc_html( str_replace( '{product_name}', $name, (string) $settings['email_body'] ) ); ?></p>
        <table cellspacing="0" cellpadding="0" border="0" style="width:100%;margin:16px 0;border:1px solid #e5e5e5;border-radius:6px;">
            <tr>
                <?php if ( $image_url ) : ?>
                <td style="padding:12px;width:96px;vertical-align:top;"><img src="<?php echo esc_url( $image_url ); ?>" alt="" width="96" style="max-width:96px;height:auto;display:block;border-radius:4px;"></td>
                <?php endif; ?>
                <td style="padding:12px;vertical-align:top;">
                    <strong><?php echo esc_html( $name ); ?></strong><br>
                    <?php echo wp_kses_post( $product->get_price_html() ); ?>
                </td>
            </tr>
        </table>
        <p><a href="<?php echo esc_url( $url ); ?>" style="display:inline-block;padding:12px 24px;border-radius:4px;text-decoration:none;font-weight:bold;background:<?php echo esc_attr( get_option( 'woocommerce_email_base_color', '#7f54b3' ) ); ?>;color:<?php echo esc_attr( WSB_UI::on( sanitize_hex_color( get_option( 'woocommerce_email_base_color', '#7f54b3' ) ) ?: '#7f54b3' ) ); ?>;"><?php echo esc_html( $settings['email_button_text'] ); ?></a></p>
        <p style="font-size:12px;color:#888;"><?php echo esc_html( $settings['email_footer'] ); ?></p>
        <?php
        $content = ob_get_clean();

        if ( function_exists( 'WC' ) && WC()->mailer() ) {
            $mailer = WC()->mailer();
            return (bool) $mailer->send( $email, $subject, $mailer->wrap_message( $heading, $content ), array( 'Content-Type: text/html; charset=UTF-8' ) );
        }
        return wp_mail( $email, $subject, '<h1>' . esc_html( $heading ) . '</h1>' . $content, array( 'Content-Type: text/html; charset=UTF-8' ) );
    }

    /**
     * A paid order from a notified subscriber marks their row "purchased".
     *
     * @param int $order_id Order ID.
     */
    public static function mark_purchased( $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order || ! $order->get_billing_email() ) return;

        $ids = array();
        foreach ( $order->get_items() as $item ) {
            if ( ! $item instanceof WC_Order_Item_Product ) continue;
            $ids[] = (int) $item->get_product_id();
            if ( $item->get_variation_id() ) $ids[] = (int) $item->get_variation_id();
        }
        $ids = array_values( array_unique( array_filter( $ids ) ) );
        if ( ! $ids ) return;

        global $wpdb;
        $in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
        // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.PreparedSQL
        $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}wsb_waitlist SET status = 'purchased' WHERE status = 'notified' AND email = %s AND product_id IN ($in) LIMIT 50", array_merge( array( $order->get_billing_email() ), $ids ) ) );
    }

    /* ── Privacy (GDPR) ─────────────────────────────────────── */

    public static function register_exporter( array $exporters ): array {
        $exporters['wsb-waitlist'] = array(
            'exporter_friendly_name' => __( 'Back-in-stock waitlist', 'wsb-pro' ),
            'callback'               => array( __CLASS__, 'export_personal_data' ),
        );
        return $exporters;
    }

    public static function register_eraser( array $erasers ): array {
        $erasers['wsb-waitlist'] = array(
            'eraser_friendly_name' => __( 'Back-in-stock waitlist', 'wsb-pro' ),
            'callback'             => array( __CLASS__, 'erase_personal_data' ),
        );
        return $erasers;
    }

    public static function export_personal_data( $email, $page = 1 ): array {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}wsb_waitlist WHERE email = %s LIMIT 500", $email ), ARRAY_A );
        $data = array();
        foreach ( (array) $rows as $r ) {
            $p      = wc_get_product( (int) $r['product_id'] );
            $data[] = array(
                'group_id'    => 'wsb-waitlist',
                'group_label' => __( 'Back-in-stock waitlist', 'wsb-pro' ),
                'item_id'     => 'wsb-waitlist-' . $r['id'],
                'data'        => array(
                    array( 'name' => __( 'Product', 'wsb-pro' ), 'value' => $p ? $p->get_name() : '#' . $r['product_id'] ),
                    array( 'name' => __( 'Email', 'wsb-pro' ), 'value' => $r['email'] ),
                    array( 'name' => __( 'Date', 'wsb-pro' ), 'value' => $r['created_at'] ),
                    array( 'name' => __( 'Status', 'wsb-pro' ), 'value' => $r['status'] ),
                ),
            );
        }
        return array( 'data' => $data, 'done' => true );
    }

    public static function erase_personal_data( $email, $page = 1 ): array {
        global $wpdb;
        $n = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wsb_waitlist WHERE email = %s LIMIT 500", $email ) );
        return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
    }

    /* ── Admin list ─────────────────────────────────────────── */

    public static function register_rest(): void {
        register_rest_route( 'wsb/v1', '/waitlist', array(
            array(
                'methods'             => 'GET',
                'callback'            => array( __CLASS__, 'rest_list' ),
                'permission_callback' => static function () { return current_user_can( 'manage_woocommerce' ); },
            ),
        ) );
        register_rest_route( 'wsb/v1', '/waitlist/(?P<id>\d+)', array(
            array(
                'methods'             => 'DELETE',
                'callback'            => array( __CLASS__, 'rest_delete' ),
                'permission_callback' => static function () { return current_user_can( 'manage_woocommerce' ); },
            ),
        ) );
    }

    /**
     * Per-product counts + the latest subscribers.
     */
    public static function rest_list( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $t = $wpdb->prefix . 'wsb_waitlist';

        $products = array();
        foreach ( (array) $wpdb->get_results( "SELECT product_id, status, COUNT(*) n FROM {$t} GROUP BY product_id, status ORDER BY product_id DESC LIMIT 600", ARRAY_A ) as $r ) {
            $pid = (int) $r['product_id'];
            if ( ! isset( $products[ $pid ] ) ) {
                $p = wc_get_product( $pid );
                $products[ $pid ] = array(
                    'id'       => $pid,
                    'name'     => $p ? wp_strip_all_tags( $p->get_name() ) : '#' . $pid,
                    'stock'    => $p ? $p->get_stock_status() : '',
                    'edit_url' => $p ? get_edit_post_link( $p->get_parent_id() ?: $pid, 'raw' ) : '',
                    'waiting'  => 0, 'notified' => 0, 'purchased' => 0,
                );
            }
            if ( isset( $products[ $pid ][ $r['status'] ] ) ) $products[ $pid ][ $r['status'] ] = (int) $r['n'];
        }

        $recent = array();
        foreach ( (array) $wpdb->get_results( "SELECT id, product_id, email, status, created_at, notified_at FROM {$t} ORDER BY id DESC LIMIT 100", ARRAY_A ) as $r ) {
            $r['product'] = $products[ (int) $r['product_id'] ]['name'] ?? '#' . $r['product_id'];
            $recent[]     = $r;
        }

        $products = array_values( $products );
        usort( $products, static function ( $a, $b ) { return $b['waiting'] <=> $a['waiting']; } );

        return new WP_REST_Response( array( 'products' => $products, 'recent' => $recent ), 200 );
    }

    public static function rest_delete( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $n = (int) $wpdb->delete( $wpdb->prefix . 'wsb_waitlist', array( 'id' => absint( $request['id'] ) ), array( '%d' ) );
        return new WP_REST_Response( array( 'deleted' => $n > 0 ), $n ? 200 : 404 );
    }
}
