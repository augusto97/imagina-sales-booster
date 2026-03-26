<?php
/**
 * Cart Reservation Module
 *
 * Shows "Item reserved for XX:XX minutes" timer after adding a product to cart.
 * Countdown persisted via cookie. On expiry: hide timer or optionally remove from cart via AJAX.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Cart_Reservation {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'cart_reservation';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'duration_minutes' => 15,
        'message'          => '',
        'expiry_action'    => 'hide',  // hide | remove_from_cart
        'colors'           => array(
            'background' => '#fef3c7',
            'text'       => '#92400e',
            'accent'     => '#d97706',
            'bar'        => '#f59e0b',
        ),
    );

    /**
     * Render the cart reservation timer on the frontend.
     *
     * Only displays when the current product is already in the cart.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $product_id = $product->get_id();

        // Check if the product is in the cart.
        if ( ! $this->is_product_in_cart( $product_id ) ) {
            // Render hidden container; JS will show it after add-to-cart event.
            $this->render_container( $product, $config, true );
            return;
        }

        $this->render_container( $product, $config, false );
    }

    /**
     * Render the reservation container markup.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @param bool       $hidden  Whether the container should be initially hidden.
     */
    private function render_container( $product, $config, $hidden ) {
        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $duration = absint( $config['duration_minutes'] );
        if ( $duration < 1 ) {
            $duration = 15;
        }

        $message = ! empty( $config['message'] )
            ? $config['message']
            : __( 'Item reserved for {time} — complete your purchase!', 'wsb-pro' );

        $inline_style = sprintf(
            '--wsb-cr-bg:%s;--wsb-cr-text:%s;--wsb-cr-accent:%s;--wsb-cr-bar:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['bar'] )
        );

        ?>
        <div class="wsb-cart-reservation"
             data-wsb-module="cart_reservation"
             data-wsb-cart-reservation
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             data-duration="<?php echo esc_attr( $duration ); ?>"
             data-message="<?php echo esc_attr( $message ); ?>"
             data-expiry-action="<?php echo esc_attr( $config['expiry_action'] ); ?>"
             style="<?php echo $inline_style; ?><?php echo $hidden ? 'display:none;' : ''; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Cart reservation timer', 'wsb-pro' ); ?>">

            <div class="wsb-cart-reservation__icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>

            <div class="wsb-cart-reservation__content">
                <span class="wsb-cart-reservation__message" data-wsb-cr-message></span>
                <div class="wsb-cart-reservation__bar">
                    <div class="wsb-cart-reservation__bar-fill" data-wsb-cr-bar></div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Check if product is in the WooCommerce cart.
     *
     * @param int $product_id Product ID.
     * @return bool
     */
    private function is_product_in_cart( $product_id ) {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            return false;
        }

        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( (int) $cart_item['product_id'] === (int) $product_id ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array(
            'in_cart' => $this->is_product_in_cart( $product->get_id() ),
        );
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
