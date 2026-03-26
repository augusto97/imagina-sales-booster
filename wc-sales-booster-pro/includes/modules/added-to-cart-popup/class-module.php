<?php
/**
 * Added to Cart Popup Module
 *
 * Modal displayed after adding a product to the cart, showing product info,
 * cart subtotal, Continue Shopping / Checkout buttons, and optional cross-sells.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Added_To_Cart_Popup {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'added_to_cart_popup';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'style'            => 'modal',
        'show_cross_sells' => true,
        'cross_sell_count' => 3,
        'auto_close'       => 5,
        'continue_text'    => 'Continue Shopping',
        'checkout_text'    => 'Checkout',
        'success_message'  => 'Added to cart!',
        'subtotal_label'   => 'Cart subtotal',
        'show_image'       => true,
        'show_subtotal'    => true,
        'show_auto_close'  => true,
        'colors'           => array(
            'overlay'        => 'rgba(0, 0, 0, 0.5)',
            'background'     => '#FFFFFF',
            'text'           => '#374151',
            'success'        => '#10B981',
            'continue_bg'    => '#F3F4F6',
            'continue_text'  => '#374151',
            'checkout_bg'    => '#4F46E5',
            'checkout_text'  => '#FFFFFF',
            'progress_bar'   => '#4F46E5',
        ),
    );

    /**
     * Render the hidden popup modal in the footer.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $product_id = $product->get_id();
        $style      = in_array( $config['style'], array( 'modal', 'slide-in', 'notification' ), true )
            ? $config['style'] : 'modal';

        $inline_style = sprintf(
            '--wsb-atc-overlay:%s;--wsb-atc-bg:%s;--wsb-atc-text:%s;--wsb-atc-success:%s;--wsb-atc-cont-bg:%s;--wsb-atc-cont-text:%s;--wsb-atc-check-bg:%s;--wsb-atc-check-text:%s;--wsb-atc-progress:%s;',
            esc_attr( $colors['overlay'] ),
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['success'] ),
            esc_attr( $colors['continue_bg'] ),
            esc_attr( $colors['continue_text'] ),
            esc_attr( $colors['checkout_bg'] ),
            esc_attr( $colors['checkout_text'] ),
            esc_attr( $colors['progress_bar'] )
        );

        // Get cross-sell products.
        $cross_sells = array();

        if ( $config['show_cross_sells'] ) {
            $cross_sells = $this->get_cross_sell_products( $product, absint( $config['cross_sell_count'] ) );
        }

        $popup_data = wp_json_encode( array(
            'productId'     => $product_id,
            'productName'   => $product->get_name(),
            'productImage'  => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ),
            'productPrice'  => $product->get_price(),
            'formattedPrice' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
            'autoClose'     => absint( $config['auto_close'] ),
            'style'         => $style,
            'checkoutUrl'   => wc_get_checkout_url(),
            'cartUrl'       => wc_get_cart_url(),
            'showAutoClose' => (bool) $config['show_auto_close'],
        ) );

        ?>
        <div class="wsb-atc-popup wsb-atc-popup--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="added_to_cart_popup"
             data-wsb-atc-popup
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-atc-config="<?php echo esc_attr( $popup_data ); ?>"
             style="<?php echo $inline_style; ?>"
             role="dialog"
             aria-modal="true"
             aria-label="<?php esc_attr_e( 'Product added to cart', 'wsb-pro' ); ?>"
             aria-hidden="true"
             hidden>

            <div class="wsb-atc-popup__overlay" data-wsb-atc-overlay></div>

            <div class="wsb-atc-popup__content">
                <?php if ( $config['show_auto_close'] && $config['auto_close'] > 0 ) : ?>
                    <div class="wsb-atc-popup__progress">
                        <div class="wsb-atc-popup__progress-bar" data-wsb-atc-progress></div>
                    </div>
                <?php endif; ?>

                <button class="wsb-atc-popup__close" data-wsb-atc-close
                        type="button"
                        aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>

                <div class="wsb-atc-popup__header">
                    <span class="wsb-atc-popup__check" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <span class="wsb-atc-popup__success-text">
                        <?php echo esc_html( $config['success_message'] ); ?>
                    </span>
                </div>

                <div class="wsb-atc-popup__product">
                    <?php if ( $config['show_image'] ) : ?>
                        <div class="wsb-atc-popup__image" data-wsb-atc-image>
                            <?php echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-atc-popup__img' ) ); ?>
                        </div>
                    <?php endif; ?>

                    <div class="wsb-atc-popup__details">
                        <h4 class="wsb-atc-popup__name" data-wsb-atc-name>
                            <?php echo esc_html( $product->get_name() ); ?>
                        </h4>
                        <span class="wsb-atc-popup__price" data-wsb-atc-price>
                            <?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?>
                        </span>
                    </div>
                </div>

                <?php if ( $config['show_subtotal'] ) : ?>
                    <div class="wsb-atc-popup__subtotal">
                        <span class="wsb-atc-popup__subtotal-label">
                            <?php echo esc_html( $config['subtotal_label'] ); ?>
                        </span>
                        <span class="wsb-atc-popup__subtotal-value" data-wsb-atc-subtotal>
                            <?php echo wp_kses_post( WC()->cart ? wc_price( WC()->cart->get_subtotal() ) : '' ); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $cross_sells ) ) : ?>
                    <div class="wsb-atc-popup__cross-sells">
                        <h5 class="wsb-atc-popup__cross-sells-title">
                            <?php esc_html_e( 'You might also like', 'wsb-pro' ); ?>
                        </h5>
                        <div class="wsb-atc-popup__cross-sells-grid">
                            <?php foreach ( $cross_sells as $cross_product ) : ?>
                                <a class="wsb-atc-popup__cross-sell"
                                   href="<?php echo esc_url( $cross_product->get_permalink() ); ?>">
                                    <div class="wsb-atc-popup__cross-sell-image">
                                        <?php echo $cross_product->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'wsb-atc-popup__cross-sell-img' ) ); ?>
                                    </div>
                                    <span class="wsb-atc-popup__cross-sell-name">
                                        <?php echo esc_html( $cross_product->get_name() ); ?>
                                    </span>
                                    <span class="wsb-atc-popup__cross-sell-price">
                                        <?php echo wp_kses_post( wc_price( $cross_product->get_price() ) ); ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="wsb-atc-popup__actions">
                    <button class="wsb-atc-popup__btn wsb-atc-popup__btn--continue" data-wsb-atc-continue type="button">
                        <?php echo esc_html( $config['continue_text'] ); ?>
                    </button>
                    <a class="wsb-atc-popup__btn wsb-atc-popup__btn--checkout" data-wsb-atc-checkout
                       href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
                        <?php echo esc_html( $config['checkout_text'] ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        $cart = WC()->cart;

        return array(
            'cart_subtotal'   => $cart ? wp_strip_all_tags( wc_price( $cart->get_subtotal() ) ) : '',
            'cart_item_count' => $cart ? $cart->get_cart_contents_count() : 0,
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

    /**
     * Get cross-sell or related products.
     *
     * First checks product cross-sells, then falls back to related products.
     *
     * @param WC_Product $product Product instance.
     * @param int        $count   Number of products to return.
     * @return WC_Product[] Array of product objects.
     */
    private function get_cross_sell_products( $product, $count ) {
        $cross_sell_ids = $product->get_cross_sell_ids();
        $products       = array();

        if ( ! empty( $cross_sell_ids ) ) {
            $cross_sell_ids = array_slice( $cross_sell_ids, 0, $count );

            foreach ( $cross_sell_ids as $id ) {
                $cross_product = wc_get_product( $id );

                if ( $cross_product && $cross_product->is_visible() && $cross_product->is_in_stock() ) {
                    $products[] = $cross_product;
                }
            }
        }

        // Fall back to related products if not enough cross-sells.
        if ( count( $products ) < $count ) {
            $remaining  = $count - count( $products );
            $exclude    = array_merge( array( $product->get_id() ), $cross_sell_ids );
            $related_ids = wc_get_related_products( $product->get_id(), $remaining, $exclude );

            foreach ( $related_ids as $id ) {
                $related_product = wc_get_product( $id );

                if ( $related_product && $related_product->is_visible() && $related_product->is_in_stock() ) {
                    $products[] = $related_product;
                }
            }
        }

        return array_slice( $products, 0, $count );
    }
}
