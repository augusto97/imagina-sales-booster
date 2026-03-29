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
}
