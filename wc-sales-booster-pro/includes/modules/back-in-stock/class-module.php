<?php
/**
 * Back in Stock Module
 *
 * Email notification form that replaces the add-to-cart button
 * when a product is out of stock. Subscribers are saved to the
 * wsb_waitlist table and notified when stock returns.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Back_In_Stock {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'back_in_stock';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'button_text'     => '',
        'success_message' => '',
        'heading'         => '',
        'description'     => '',
        'form_fields'     => array( 'email' ),
        'colors'          => array(
            'background'  => '#fef3c7',
            'border'      => '#f59e0b',
            'button_bg'   => '#f59e0b',
            'button_text' => '#ffffff',
            'text'        => '#92400e',
        ),
    );

    /**
     * Render the back-in-stock notification form.
     *
     * Only renders when the product is out of stock.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        if ( $product->is_in_stock() ) {
            return;
        }

        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $button_text = ! empty( $config['button_text'] )
            ? $config['button_text']
            : __( 'Notify Me When Available', 'wsb-pro' );

        $success_message = ! empty( $config['success_message'] )
            ? $config['success_message']
            : __( "We'll email you when this product is back in stock!", 'wsb-pro' );

        $heading = ! empty( $config['heading'] )
            ? $config['heading']
            : __( 'Out of Stock', 'wsb-pro' );

        $description = ! empty( $config['description'] )
            ? $config['description']
            : __( 'Enter your email to be notified when this product becomes available.', 'wsb-pro' );

        $inline_style = sprintf(
            '--wsb-bis-bg:%s;--wsb-bis-border:%s;--wsb-bis-btn-bg:%s;--wsb-bis-btn-text:%s;--wsb-bis-text:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['button_bg'] ),
            esc_attr( $colors['button_text'] ),
            esc_attr( $colors['text'] )
        );

        ?>
        <div class="wsb-back-in-stock"
             data-wsb-module="back_in_stock"
             data-wsb-bis-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-bis-success="<?php echo esc_attr( $success_message ); ?>"
             style="<?php echo $inline_style; ?>">

            <h4 class="wsb-back-in-stock__heading">
                <?php echo esc_html( $heading ); ?>
            </h4>

            <p class="wsb-back-in-stock__description">
                <?php echo esc_html( $description ); ?>
            </p>

            <form class="wsb-back-in-stock__form" data-wsb-bis-form>
                <?php wp_nonce_field( 'wsb_bis_subscribe', 'wsb_bis_nonce' ); ?>

                <div class="wsb-back-in-stock__field">
                    <label class="wsb-back-in-stock__label" for="wsb-bis-email-<?php echo esc_attr( $product->get_id() ); ?>">
                        <?php esc_html_e( 'Email address', 'wsb-pro' ); ?>
                    </label>
                    <input type="email"
                           id="wsb-bis-email-<?php echo esc_attr( $product->get_id() ); ?>"
                           class="wsb-back-in-stock__input"
                           name="wsb_bis_email"
                           placeholder="<?php esc_attr_e( 'your@email.com', 'wsb-pro' ); ?>"
                           required
                           data-wsb-bis-email>
                </div>

                <button type="submit"
                        class="wsb-back-in-stock__button"
                        data-wsb-bis-submit>
                    <?php echo esc_html( $button_text ); ?>
                </button>
            </form>

            <div class="wsb-back-in-stock__message" data-wsb-bis-message aria-live="polite" style="display:none;"></div>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * Returns the subscriber count for the product.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        global $wpdb;

        $table = $wpdb->prefix . 'wsb_waitlist';
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = 'waiting' LIMIT 1",
                $product->get_id()
            )
        );

        return array(
            'subscriber_count' => $count,
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return true;
    }
}
